<?php

namespace App\Libraries;

use App\Libraries\Ticket;

class Imap {

    private $Settings_model;
    private $Client_mailboxes_model;
    private $Client_mailbox_logs_model;

    public function __construct() {
        $this->Settings_model = model('App\Models\Settings_model');
        $this->Client_mailboxes_model = model('App\Models\Client_mailboxes_model');
        $this->Client_mailbox_logs_model = model('App\Models\Client_mailbox_logs_model');

        try {
            require_once(APPPATH . "ThirdParty/Imap/EmailReplyParser/vendor/autoload.php"); //load EmailReplyParser resources
            require_once(APPPATH . "ThirdParty/Imap/mail-mime-parser/autoload.php"); //load mail-mime-parser resources

            if (version_compare(PHP_VERSION, '8.3.0') >= 0) { // for php 8.3 and above
                require_once(APPPATH . "ThirdParty/Imap/ddeboer-imap-v1-21-0/autoload.php");
            } else { // for php 8.2 and below
                require_once(APPPATH . "ThirdParty/Imap/ddeboer-imap-php8/vendor/autoload.php");
            }
        } catch (\Throwable $e) {
            log_message('error', 'IMAP library load error: ' . $e->getMessage());
        }
    }

    function authorize_imap_and_get_inbox($is_cron = false) {
        if (!function_exists('imap_open')) {
            log_message('error', 'IMAP: PHP imap extension is not enabled on this server.');
            return false;
        }

        $host = get_setting("imap_host");
        $port = get_setting("imap_port");
        $encryption = get_setting('imap_encryption');
        $email_address = get_setting("imap_email");
        $password = decode_password(get_setting('imap_password'), "imap_password");

        return $this->authorize_imap_by_credentials($host, $port, $encryption, $email_address, $password, $is_cron);
    }

    private function authorize_imap_by_credentials($host, $port, $encryption, $email_address, $password, $is_cron = false) {
        if (!function_exists('imap_open')) {
            log_message('error', 'IMAP: PHP imap extension is not enabled on this server.');
            return false;
        }

        $server = new \Ddeboer\Imap\Server($host, $port, $encryption);

        //reset failed login attempts count after running from settings page
        if (!$is_cron) {
            $this->Settings_model->save_setting("imap_failed_login_attempts_count", 0);
        }

        //try to login 10 times and save the count on each load of cron job
        //after a success login, reset the count to 0
        try {
            $connection = $server->authenticate($email_address, $password);

            //the credentials is valid. store to settings that it's authorized
            $this->Settings_model->save_setting("imap_authorized", 1);

            //reset failed login attempts count
            $this->Settings_model->save_setting("imap_failed_login_attempts_count", 0);

            return $connection;
        } catch (\Exception $exc) {
            //the credentials is invalid, increase attempt count and store
            $attempts_count = get_setting("imap_failed_login_attempts_count");
            if ($is_cron) {
                $attempts_count = $attempts_count ? ($attempts_count * 1 + 1) : 1;
                $this->Settings_model->save_setting("imap_failed_login_attempts_count", $attempts_count);
            }

            //log error for every exception
            log_message('error', $exc);

            if ($attempts_count === 10 || !$is_cron) {
                //flag it's unauthorized, only after 10 failed attempts
                $this->Settings_model->save_setting("imap_authorized", 0);
            }

            return false;
        }
    }

    public function test_connection($host, $port, $encryption, $email_address, $password) {
        try {
            $connection = $this->authorize_imap_by_credentials($host, $port, $encryption, $email_address, $password, false);
            if ($connection) {
                return array("success" => true, "message" => "Authorized");
            }
        } catch (\Throwable $e) {
            log_message('error', 'IMAP connection test failed: ' . $e->getMessage());
            return array("success" => false, "message" => $e->getMessage());
        }

        return array("success" => false, "message" => "Authorization failed.");
    }

    public function run_imap($run_type = "cron", $triggered_by = 0) {
        //process global mailbox first for backward compatibility
        $connection = $this->authorize_imap_and_get_inbox(true);
        if (!$connection) {
            //continue to client mailboxes even if global mailbox is unavailable
            log_message('error', 'IMAP: global mailbox authorization failed.');
            $this->save_mailbox_log(array(
                "client_mailbox_id" => 0,
                "client_id" => 0,
                "mailbox_email" => get_setting("imap_email"),
                "mailbox_title" => "Global IMAP",
                "run_type" => $run_type,
                "status" => "error",
                "error_message" => "Global mailbox authorization failed.",
                "triggered_by" => (int) $triggered_by,
                "executed_at" => get_current_utc_time()
            ));
        } else {
            $stats = $this->process_inbox_messages($connection, get_setting("imap_email"), 0);
            $this->save_mailbox_log(array(
                "client_mailbox_id" => 0,
                "client_id" => 0,
                "mailbox_email" => get_setting("imap_email"),
                "mailbox_title" => "Global IMAP",
                "run_type" => $run_type,
                "status" => $stats["status"],
                "total_messages" => $stats["total_messages"],
                "unread_messages" => $stats["unread_messages"],
                "processed_messages" => $stats["processed_messages"],
                "error_message" => $stats["error_message"],
                "triggered_by" => (int) $triggered_by,
                "executed_at" => get_current_utc_time()
            ));
        }

        //process client-specific incoming mailboxes (if configured)
        $this->run_client_mailboxes($run_type, $triggered_by);
    }

    private function run_client_mailboxes($run_type = "cron", $triggered_by = 0) {
        try {
            $db = db_connect();
            if (!$db->tableExists($db->prefixTable('client_mailboxes'))) {
                return;
            }

            $mailboxes = $this->Client_mailboxes_model->get_active_incoming_profiles();
            if (!$mailboxes || !count($mailboxes)) {
                return;
            }

            foreach ($mailboxes as $mailbox_profile) {
                //for phase 1, we support general IMAP credentials per client mailbox
                $imap_type = $mailbox_profile->imap_type ? $mailbox_profile->imap_type : "general_imap";
                if ($imap_type !== "general_imap") {
                    continue;
                }

                $host = $mailbox_profile->imap_host;
                $port = $mailbox_profile->imap_port;
                $encryption = $mailbox_profile->imap_encryption;
                $email = $mailbox_profile->imap_email;
                $password = decode_password($mailbox_profile->imap_password, "client_imap_password");

                if (!($host && $port && $email && $password)) {
                    continue;
                }

                $connection = $this->authorize_imap_by_credentials($host, $port, $encryption, $email, $password, true);
                if (!$connection) {
                    $this->save_mailbox_log(array(
                        "client_mailbox_id" => (int) $mailbox_profile->id,
                        "client_id" => (int) $mailbox_profile->client_id,
                        "mailbox_email" => $email,
                        "mailbox_title" => $mailbox_profile->title,
                        "run_type" => $run_type,
                        "status" => "error",
                        "error_message" => "Authorization failed.",
                        "triggered_by" => (int) $triggered_by,
                        "executed_at" => get_current_utc_time()
                    ));
                    continue;
                }

                $stats = $this->process_inbox_messages($connection, $email, $mailbox_profile->client_id);
                $this->save_mailbox_log(array(
                    "client_mailbox_id" => (int) $mailbox_profile->id,
                    "client_id" => (int) $mailbox_profile->client_id,
                    "mailbox_email" => $email,
                    "mailbox_title" => $mailbox_profile->title,
                    "run_type" => $run_type,
                    "status" => $stats["status"],
                    "total_messages" => $stats["total_messages"],
                    "unread_messages" => $stats["unread_messages"],
                    "processed_messages" => $stats["processed_messages"],
                    "error_message" => $stats["error_message"],
                    "triggered_by" => (int) $triggered_by,
                    "executed_at" => get_current_utc_time()
                ));
            }
        } catch (\Throwable $e) {
            log_message('error', 'IMAP client mailboxes run failed: ' . $e->getMessage());
            $this->save_mailbox_log(array(
                "status" => "error",
                "run_type" => $run_type,
                "error_message" => "Client mailbox runner exception: " . $e->getMessage(),
                "triggered_by" => (int) $triggered_by,
                "executed_at" => get_current_utc_time()
            ));
        }
    }

    private function process_inbox_messages($connection, $email_address = "", $client_id = 0) {
        $mailbox_name = "";

        if ($connection->hasMailbox("INBOX")) {
            $mailbox_name = "INBOX";
        } else if ($connection->hasMailbox("Inbox")) {
            $mailbox_name = "Inbox";
        } else if ($connection->hasMailbox("inbox")) {
            $mailbox_name = "inbox";
        }

        if (!$mailbox_name) {
            log_message('error', 'IMAP integration will not work since there is no mailbox named INBOX');
            return array(
                "status" => "error",
                "total_messages" => 0,
                "unread_messages" => 0,
                "processed_messages" => 0,
                "error_message" => "No mailbox named INBOX."
            );
        }

        $mailbox = $connection->getMailbox($mailbox_name); //get mails of inbox only

        $messages = $mailbox->getMessages();

        $email_address = $email_address ? $email_address : get_setting("imap_email");
        $last_seen_settings_name = "last_seen_imap_message_number_" . $email_address;
        $saved_last_message = get_setting($last_seen_settings_name);
        $saved_last_message = $saved_last_message ? $saved_last_message : 0;

        $last_number = 0;
        $total_messages = 0;
        $unread_messages = 0;
        $processed_messages = 0;
        $skipped_messages = 0;
        $error_message = "";
        $status = "success";
        foreach ($messages as $key => $message) {
            $total_messages++;

            $last_number = $messages[$key];
            if ($saved_last_message > $last_number) {
                continue; //Skip already seen messages Nothing to do there.
            }

            if ($message->isSeen()) {
                continue; //create tickets for unread mails only
            }

            $unread_messages++;

            try {
                $Ticket = new Ticket();
                $data = $this->_prepare_data($message, $client_id);
                $ticket_result = $Ticket->create_ticket_from_imap($data);

                //mark the mail as read
                $message->markAsSeen();
                if (is_array($ticket_result) && get_array_value($ticket_result, "status") === "skipped") {
                    $skipped_messages++;
                } else {
                    $processed_messages++;
                }
            } catch (\Throwable $e) {
                $status = "error";
                $error_message = $e->getMessage();
                log_message('error', 'IMAP message process failed: ' . $e->getMessage());
            }
        }

        if ($skipped_messages && !$error_message) {
            $error_message = "Skipped by policy: " . $skipped_messages;
        }

        $this->Settings_model->save_setting($last_seen_settings_name, $last_number);
        return array(
            "status" => $status,
            "total_messages" => $total_messages,
            "unread_messages" => $unread_messages,
            "processed_messages" => $processed_messages,
            "error_message" => $error_message
        );
    }

    private function save_mailbox_log($data = array()) {
        try {
            $db = db_connect();
            if (!$db->tableExists($db->prefixTable('client_mailbox_logs'))) {
                return;
            }

            $this->Client_mailbox_logs_model->ci_save($data);
        } catch (\Throwable $e) {
            log_message('error', 'Save mailbox log failed: ' . $e->getMessage());
        }
    }

    private function _prepare_data($message_info, $client_id = 0) {
        $data = array();
        $raw_content = $this->_prepare_email_content($message_info);
        $reply_content = $this->_prepare_replying_message($raw_content);

        // Prefer parsed reply content for cleaner tickets; fallback to cleaned raw body.
        $clean_reply_content = $this->_clean_email_content($reply_content);
        $clean_raw_content = $this->_clean_email_content($raw_content);
        $final_content = $clean_reply_content ? $clean_reply_content : $clean_raw_content;

        $data["email_address"] = $message_info->getFrom()->getAddress();
        $data["email_subject"] = $message_info->getSubject();
        $data["email_sender_name"] = $message_info->getFrom()->getName();
        $data["email_content"] = $final_content;
        $data["email_reply_content"] = $final_content;
        $data["email_attachments"] = $this->_prepare_attachment_data_of_mail($message_info);
        $data["client_id"] = (int) $client_id;

        return $data;
    }

    private function _prepare_email_content($message_info) {
        $email_content = $message_info->getBodyText();
        if ($email_content) {
            return $email_content;
        }

        //parse email content if the predefined method returns empty
        $encoding_type = $message_info->getEncoding();
        $raw_content = $message_info->getRawMessage();

        //parse with another library
        try {
            $mail_mime_parser = \ZBateson\MailMimeParser\Message::from($raw_content, false);
            $email_content = $mail_mime_parser->getHtmlContent();

            //get content inside body tag only if it exists
            if ($email_content) {
                preg_match("/<body[^>]*>(.*?)<\/body>/is", $email_content, $body_matches);
                $email_content = isset($body_matches[1]) ? $body_matches[1] : $email_content;
            }
        } catch (\Exception $ex) {
        }

        if (!$email_content) {
            //get content after X-Yandex-Forward: random strings (32) + new lines
            $email_content = substr($raw_content, strpos($raw_content, "X-Yandex-Forward") + 52);

            //parse for different encoding types
            if ($encoding_type == "7bit") {
                $email_content = quoted_printable_decode($email_content);
            } else if ($encoding_type == "base64") {
                $email_content = imap_base64($email_content);
            } else if ($encoding_type == "quoted-printable") {
                $email_content = imap_qprint($email_content);
            }
        }

        return $email_content;
    }

    private function _prepare_replying_message($email_content = "") {
        try {
            $reply_parser = new \EmailReplyParser\EmailReplyParser();
            return $reply_parser->parseReply($email_content);
        } catch (\Exception $ex) {
            return "";
        }
    }

    private function _clean_email_content($content = "") {
        if (!$content) {
            return "";
        }

        $content = trim((string) $content);

        // If HTML was parsed, reduce noisy tags and normalize line breaks for parser cleanup.
        $content = preg_replace('/<br\s*\/?>/i', "\n", $content);
        $content = preg_replace('/<\/p>/i', "\n", $content);
        $content = strip_tags($content);
        $content = html_entity_decode($content, ENT_QUOTES | ENT_HTML5, "UTF-8");

        // Remove inline CID placeholders from signature images.
        $content = preg_replace('/^\s*\[cid:[^\]]+\]\s*$/mi', '', $content);
        $content = preg_replace('/\s*\[cid:[^\]]+\]\s*/mi', "\n", $content);

        // Stop at common forwarded/reply separators.
        $separators = array(
            '/^\s*From:\s+/mi',
            '/^\s*Sent:\s+/mi',
            '/^\s*To:\s+/mi',
            '/^\s*Subject:\s+/mi',
            '/^\s*On .+ wrote:\s*$/mi',
            '/^\s*-----Original Message-----\s*$/mi'
        );
        foreach ($separators as $pattern) {
            if (preg_match($pattern, $content, $m, PREG_OFFSET_CAPTURE)) {
                $offset = $m[0][1];
                $content = substr($content, 0, $offset);
                break;
            }
        }

        // Stop at typical confidentiality disclaimer starts.
        $disclaimer_starts = array(
            "The information in this email is intended only",
            "If you are not the intended recipient",
            "This message and any attachments are confidential",
            "This email and any attachments are confidential"
        );
        foreach ($disclaimer_starts as $needle) {
            $pos = stripos($content, $needle);
            if ($pos !== false) {
                $content = substr($content, 0, $pos);
                break;
            }
        }

        // Trim at common signature starters.
        $signature_patterns = array(
            '/^\s*--\s*$/mi',
            '/^\s*regards[,]?\s*$/mi',
            '/^\s*best regards[,]?\s*$/mi',
            '/^\s*kind regards[,]?\s*$/mi',
            '/^\s*thanks[,]?\s*$/mi',
            '/^\s*thank you[,]?\s*$/mi'
        );
        foreach ($signature_patterns as $pattern) {
            if (preg_match($pattern, $content, $m, PREG_OFFSET_CAPTURE)) {
                $offset = $m[0][1];
                // Keep very short content safe from over-trimming.
                if ($offset > 20) {
                    $content = substr($content, 0, $offset);
                    break;
                }
            }
        }

        // Heuristic: strip dense signature/contact blocks from the tail.
        $lines = preg_split("/\n/", $content);
        if (is_array($lines) && count($lines) > 3) {
            $signature_start = -1;
            $tail_hits = 0;

            for ($i = 0; $i < count($lines); $i++) {
                $line = trim($lines[$i]);
                if ($line === "") {
                    continue;
                }

                $is_contact_line = false;
                if (preg_match('/https?:\/\/|www\./i', $line)) {
                    $is_contact_line = true;
                } else if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $line)) {
                    $is_contact_line = true;
                } else if (preg_match('/\+?\d[\d\-\s()]{6,}/', $line)) {
                    $is_contact_line = true;
                } else if (preg_match('/\b(ltd|limited|inc|llc|group|street|road|park|dublin|suite|unit)\b/i', $line)) {
                    $is_contact_line = true;
                }

                if ($is_contact_line) {
                    if ($signature_start < 0) {
                        $signature_start = $i;
                    }
                    $tail_hits++;
                } else if ($signature_start >= 0) {
                    // reset if block isn't continuous enough
                    if ($tail_hits < 2) {
                        $signature_start = -1;
                        $tail_hits = 0;
                    }
                }
            }

            // Only trim when signature block is clearly detected near the end.
            if ($signature_start > 0 && $tail_hits >= 3) {
                $content = implode("\n", array_slice($lines, 0, $signature_start));
            }
        }

        // Collapse excessive blank lines.
        $content = preg_replace("/\r\n|\r/", "\n", $content);
        $content = preg_replace("/\n{3,}/", "\n\n", $content);

        return trim($content);
    }

    //download attached files to local
    private function _prepare_attachment_data_of_mail($message_info = null) {
        if (!$message_info) {
            return false;
        }

        $files_data = array();
        $attachments = $message_info->getAttachments();

        foreach ($attachments as $attachment) {
            //move files to the directory
            $file_data = move_temp_file($attachment->getFilename(), get_setting("timeline_file_path"), "imap_ticket", NULL, "", $attachment->getDecodedContent());
            if (!$file_data) {
                continue;
            }

            array_push($files_data, $file_data);
        }

        return $files_data;
    }
}
