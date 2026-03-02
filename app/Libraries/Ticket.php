<?php

namespace App\Libraries;

use App\Libraries\Automations;

class Ticket {

    private $Users_model;
    private $Tickets_model;
    private $Ticket_comments_model;

    public function __construct() {
        $this->Users_model = model('App\Models\Users_model');
        $this->Tickets_model = model('App\Models\Tickets_model');
        $this->Ticket_comments_model = model('App\Models\Ticket_comments_model');
        $this->_ensure_ticket_comment_source_column();
    }

    function create_ticket_from_imap($data = array()) {
        if (!$data) {
            return array("processed" => false, "status" => "skipped", "reason" => "empty_payload");
        }

        $Automations = new Automations();
        $Automations->trigger_automations("imap_email_received", $data);
        if (!$data) { // the data could be updated on trigger_automations function, so need to check it again
            return array("processed" => false, "status" => "skipped", "reason" => "blocked_by_automation");
        }

        $email_address = strtolower(trim((string) get_array_value($data, "email_address")));
        $email_subject = get_array_value($data, "email_subject");
        $email_sender_name = get_array_value($data, "email_sender_name");
        $forced_client_id = (int) get_array_value($data, "client_id");

        // check if there has any client containing this email address
        // if so, go through with the client id
        $client_info = $this->Users_model->get_one_where(array("email" => $email_address, "user_type" => "client", "deleted" => 0));
        if (get_setting("create_tickets_only_by_registered_emails") && !$client_info->id && !$forced_client_id) {
            $this->_log_imap_skip("unregistered_sender_blocked", $email_address, 0, $email_subject);
            return array("processed" => false, "status" => "skipped", "reason" => "unregistered_sender_blocked");
        }

        $ticket_id = $this->_get_ticket_id_from_subject($email_subject);
        $replying_email = $ticket_id ? true : false; // if it's a replying email, we've to parse the message later

        if ($ticket_id) {
            // if the message have ticket id, we have to assume that, it's a reply of the specific ticket
            $ticket_comment_id = $this->_save_tickets_comment($ticket_id, $data, $client_info, $replying_email);

            if ($ticket_id && $ticket_comment_id) {
                log_notification("ticket_commented", array("ticket_id" => $ticket_id, "ticket_comment_id" => $ticket_comment_id, "exclude_ticket_creator" => true), $client_info->id ? $client_info->id : "0");
                return array("processed" => true, "status" => "replied", "ticket_id" => $ticket_id);
            }
            return array("processed" => false, "status" => "error", "reason" => "reply_save_failed", "ticket_id" => $ticket_id);
        } else {

            $now = get_current_utc_time();
            $ticket_client_id = $forced_client_id ? $forced_client_id : ($client_info->id ? $client_info->client_id : 0);
            $default_ticket_type_id = 0;
            $default_assigned_to = 0;
            $default_priority = "medium";
            $default_labels = "";
            $created_by = $client_info->id ? $client_info->id : 0;
            $requested_by = $client_info->id ? $client_info->id : 0;
            $policy_unknown_sender_action = "reject";
            $policy_fallback_contact_id = 0;

            // Apply per-client workflow defaults to IMAP-created tickets.
            if ($ticket_client_id) {
                try {
                    $db = db_connect();
                    if ($db->tableExists($db->prefixTable("client_ticket_policies"))) {
                        $Client_ticket_policies_model = model("App\Models\Client_ticket_policies_model");
                        $policy = $Client_ticket_policies_model->get_one_by_client($ticket_client_id);
                        if ($policy) {
                            $policy_unknown_sender_action = $policy->unknown_sender_action ? $policy->unknown_sender_action : "reject";
                            $policy_fallback_contact_id = (int) ($policy->fallback_contact_id ? $policy->fallback_contact_id : 0);
                        }

                        if ($policy && (int) $policy->apply_on_imap === 1) {
                            $default_ticket_type_id = (int) $policy->default_ticket_type_id;
                            $default_assigned_to = (int) $policy->default_assigned_to;

                            $allowed_priorities = array("low", "medium", "high", "urgent");
                            if ($policy->default_priority && in_array($policy->default_priority, $allowed_priorities)) {
                                $default_priority = $policy->default_priority;
                            }

                            $sender_is_allowed = $this->_is_allowed_sender_by_policy($email_address, $policy);
                            if (!$sender_is_allowed) {
                                if ($policy_unknown_sender_action === "create_unassigned") {
                                    $default_assigned_to = 0;
                                } else if ($policy_unknown_sender_action === "fallback_requester") {
                                    $fallback_contact = $this->Users_model->get_one_where(array("id" => $policy_fallback_contact_id, "deleted" => 0, "user_type" => "client", "client_id" => $ticket_client_id));
                                    if ($fallback_contact && $fallback_contact->id) {
                                        $created_by = (int) $fallback_contact->id;
                                        $requested_by = (int) $fallback_contact->id;
                                        log_message("notice", "IMAP fallback requester used. Sender: {$email_address}, client_id: {$ticket_client_id}, fallback_contact_id: {$fallback_contact->id}");
                                    } else {
                                        $this->_log_imap_skip("unknown_sender_no_valid_fallback", $email_address, $ticket_client_id, $email_subject, array("action" => $policy_unknown_sender_action));
                                        return array("processed" => false, "status" => "skipped", "reason" => "unknown_sender_no_valid_fallback");
                                    }
                                } else {
                                    $this->_log_imap_skip("sender_not_allowlisted", $email_address, $ticket_client_id, $email_subject, array("action" => $policy_unknown_sender_action));
                                    return array("processed" => false, "status" => "skipped", "reason" => "sender_not_allowlisted");
                                }
                            }
                        }

                        if ($db->tableExists($db->prefixTable("client_ticket_triage_rules"))) {
                            $matching_rule = $this->_find_matching_triage_rule($ticket_client_id, $email_address, $email_subject);
                            if ($matching_rule) {
                                if ((int) $matching_rule->ticket_type_id) {
                                    $default_ticket_type_id = (int) $matching_rule->ticket_type_id;
                                }
                                if ((int) $matching_rule->assigned_to) {
                                    $default_assigned_to = (int) $matching_rule->assigned_to;
                                }
                                if ($matching_rule->priority) {
                                    $allowed_priorities = array("low", "medium", "high", "urgent");
                                    if (in_array($matching_rule->priority, $allowed_priorities)) {
                                        $default_priority = $matching_rule->priority;
                                    }
                                }
                                if ($matching_rule->labels) {
                                    $default_labels = trim((string) $matching_rule->labels);
                                }
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    log_message("error", "Load client ticket policy failed: " . $e->getMessage());
                }
            }

            $ticket_data = array(
                "title" => $email_subject ? $email_subject : $email_address, // show creator's email as ticket's title, if there is no subject
                "created_at" => $now,
                "creator_name" => $email_sender_name ? $email_sender_name : "",
                "creator_email" => $email_address ? $email_address : "",
                "client_id" => $ticket_client_id,
                "created_by" => $created_by,
                "requested_by" => $requested_by,
                "last_activity_at" => $now,
                "ticket_type_id" => $default_ticket_type_id,
                "assigned_to" => $default_assigned_to,
                "priority" => $default_priority
            );
            if ($default_labels) {
                $ticket_data["labels"] = $default_labels;
            }

            $ticket_data = clean_data($ticket_data);

            $ticket_id = $this->Tickets_model->ci_save($ticket_data);

            if ($ticket_id) {
                // save email message as the ticket's comment
                $ticket_comment_id = $this->_save_tickets_comment($ticket_id, $data, $client_info, $replying_email);

                if ($ticket_id && $ticket_comment_id) {
                    log_notification("ticket_created", array("ticket_id" => $ticket_id, "ticket_comment_id" => $ticket_comment_id, "exclude_ticket_creator" => true), $client_info->id ? $client_info->id : "0");
                    return array("processed" => true, "status" => "created", "ticket_id" => $ticket_id);
                }
            }
        }

        return array("processed" => false, "status" => "error", "reason" => "ticket_save_failed");
    }

    // save tickets comment
    private function _save_tickets_comment($ticket_id, $data, $client_info, $is_reply = false) {
        $description = $is_reply ? get_array_value($data, "email_reply_content") : get_array_value($data, "email_content");

        $comment_data = array(
            "description" => $description,
            "ticket_id" => $ticket_id,
            "created_by" => $client_info->id ? $client_info->id : 0,
            "created_at" => get_current_utc_time(),
            "source" => "email"
        );

        $comment_data = clean_data($comment_data);

        $files_data = get_array_value($data, "email_attachments");
        $comment_data["files"] = $files_data ? serialize($files_data) : "";

        // add client_replied status when it's a reply
        if ($is_reply) {
            $ticket_data = array(
                "status" => "client_replied",
                "last_activity_at" => get_current_utc_time()
            );

            $this->Tickets_model->ci_save($ticket_data, $ticket_id);
        }

        $ticket_comment_id = $this->Ticket_comments_model->ci_save($comment_data);

        if (!$is_reply) {
            add_auto_reply_to_ticket($ticket_id);
        }

        return $ticket_comment_id;
    }

    private function _ensure_ticket_comment_source_column() {
        $db = db_connect();
        $table = $db->prefixTable("ticket_comments");
        if (!$db->tableExists($table)) {
            return;
        }
        $columns = array_flip($db->getFieldNames($table));
        if (!isset($columns["source"])) {
            $db->query("ALTER TABLE $table ADD COLUMN source VARCHAR(30) NOT NULL DEFAULT 'web' AFTER is_note");
        }
    }

    private function _get_ticket_id_from_subject($subject = "") {
        if (!$subject) {
            return false;
        }

        $find_hash = strpos($subject, "#");
        if (!$find_hash) {
            return false;
        }

        $rest_from_hash = substr($subject, $find_hash + 1); // get the rest text from ticket's #
        $ticket_id = (int) substr($rest_from_hash, 0, strpos($rest_from_hash, " "));

        if (!($ticket_id && is_int($ticket_id))) {
            return false;
        }

        // found a ticket id, check if the ticket is exists on the app
        // if not, that will be considered as a new ticket
        $existing_ticket_info = $this->Tickets_model->get_one_where(array("id" => $ticket_id, "deleted" => 0));
        if (!$existing_ticket_info->id) {
            return false;
        }

        return $ticket_id;
    }

    private function _is_allowed_sender_by_policy($email_address, $policy) {
        $allowed_domains = $this->_extract_value_list($policy->allowed_sender_domains ?? "");
        $allowed_emails = $this->_extract_value_list($policy->allowed_sender_emails ?? "");

        if (!count($allowed_domains) && !count($allowed_emails)) {
            return true;
        }

        $email_address = strtolower(trim((string) $email_address));
        if (!$email_address) {
            return false;
        }

        if (in_array($email_address, $allowed_emails)) {
            return true;
        }

        $domain = $this->_get_email_domain($email_address);
        if (!$domain) {
            return false;
        }

        return in_array($domain, $allowed_domains);
    }

    private function _find_matching_triage_rule($client_id, $email_address, $email_subject) {
        $Client_ticket_triage_rules_model = model("App\Models\Client_ticket_triage_rules_model");
        $rules = $Client_ticket_triage_rules_model->get_details(array("client_id" => $client_id, "is_active" => 1))->getResult();

        $domain = $this->_get_email_domain($email_address);
        $subject = strtolower(trim((string) $email_subject));

        foreach ($rules as $rule) {
            $domain_match = true;
            if ($rule->sender_domain) {
                $rule_domains = $this->_extract_value_list($rule->sender_domain);
                $domain_match = $domain && in_array($domain, $rule_domains);
            }

            $subject_match = true;
            if ($rule->subject_keyword) {
                $subject_match = false;
                $keywords = preg_split('/[\r\n,]+/', $rule->subject_keyword);
                foreach ($keywords as $keyword) {
                    $keyword = strtolower(trim((string) $keyword));
                    if ($keyword !== "" && stripos($subject, $keyword) !== false) {
                        $subject_match = true;
                        break;
                    }
                }
            }

            if ($domain_match && $subject_match) {
                return $rule;
            }
        }

        return null;
    }

    private function _extract_value_list($input) {
        $values = preg_split('/[\r\n,]+/', (string) $input);
        $cleaned = array();
        foreach ($values as $value) {
            $value = strtolower(trim((string) $value));
            if ($value !== "") {
                $cleaned[] = $value;
            }
        }
        return array_values(array_unique($cleaned));
    }

    private function _get_email_domain($email) {
        $email = strtolower(trim((string) $email));
        $parts = explode("@", $email);
        if (count($parts) < 2) {
            return "";
        }
        return trim((string) end($parts));
    }

    private function _log_imap_skip($reason, $email, $client_id = 0, $subject = "", $extra = array()) {
        $payload = array(
            "reason" => $reason,
            "sender" => $email,
            "client_id" => (int) $client_id,
            "subject" => (string) $subject
        );
        if ($extra && is_array($extra)) {
            $payload = array_merge($payload, $extra);
        }

        log_message("notice", "IMAP intake skipped: " . json_encode($payload));
    }
}
