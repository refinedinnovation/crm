<?php

namespace App\Controllers;

use App\Libraries\Dropdown_list;
use App\Libraries\Clients;

class Tickets extends Security_Controller {

    protected $Ticket_templates_model;
    protected $Pin_comments_model;

    function __construct() {
        parent::__construct();
        $this->init_permission_checker("ticket");

        $this->Ticket_templates_model = model('App\Models\Ticket_templates_model');
        $this->Pin_comments_model = model('App\Models\Pin_comments_model');
    }

    private function _normalize_ticket_status_key($status) {
        $status = strtolower(trim((string) $status));
        $status = preg_replace('/[^a-z0-9_\\-\\s]/', '', $status);
        $status = str_replace(array("-", " "), "_", $status);
        $status = preg_replace('/_+/', '_', $status);
        return trim($status, "_");
    }

    private function _get_ticket_statuses() {
        $default_statuses = array("new", "open", "client_replied", "closed");
        $setting_value = (string) get_setting("ticket_statuses");
        if (!$setting_value) {
            return $default_statuses;
        }

        $statuses = array();
        foreach (explode(",", $setting_value) as $item) {
            $key = $this->_normalize_ticket_status_key($item);
            if ($key && !in_array($key, $statuses, true)) {
                $statuses[] = $key;
            }
        }

        foreach ($default_statuses as $must_have) {
            if (!in_array($must_have, $statuses, true)) {
                $statuses[] = $must_have;
            }
        }

        return $statuses;
    }

    private function _get_closed_ticket_statuses() {
        $all_statuses = $this->_get_ticket_statuses();
        $setting_value = (string) get_setting("ticket_closed_statuses");
        $closed = array();

        if ($setting_value) {
            foreach (explode(",", $setting_value) as $item) {
                $key = $this->_normalize_ticket_status_key($item);
                if ($key && in_array($key, $all_statuses, true) && !in_array($key, $closed, true)) {
                    $closed[] = $key;
                }
            }
        }

        if (!in_array("closed", $closed, true)) {
            $closed[] = "closed";
        }

        return $closed;
    }

    private function _get_open_ticket_statuses() {
        $all_statuses = $this->_get_ticket_statuses();
        $closed_statuses = $this->_get_closed_ticket_statuses();
        $open = array();
        foreach ($all_statuses as $status) {
            if (!in_array($status, $closed_statuses, true)) {
                $open[] = $status;
            }
        }
        if (!count($open)) {
            $open[] = "open";
        }
        return $open;
    }

    private function _get_default_open_ticket_status() {
        $open_statuses = $this->_get_open_ticket_statuses();
        if (in_array("open", $open_statuses, true)) {
            return "open";
        }
        return $open_statuses[0];
    }

    private function _is_closed_ticket_status($status) {
        return in_array($status, $this->_get_closed_ticket_statuses(), true);
    }

    private function _is_allowed_ticket_status($status) {
        return in_array($status, $this->_get_ticket_statuses(), true);
    }

    private function _get_ticket_status_label($status) {
        $lang_text = app_lang($status);
        if ($lang_text === "default_lang.$status" || $lang_text === "custom_lang.$status") {
            return ucwords(str_replace("_", " ", $status));
        }
        return $lang_text;
    }

    private function _get_ticket_status_badge_class($status) {
        if ($this->_is_closed_ticket_status($status)) {
            return "bg-success";
        }
        if ($status === "new" || $status === "client_replied") {
            return "bg-warning";
        }
        if ($status === "open") {
            return "bg-danger";
        }
        return "bg-info";
    }

    private function _get_sla_pause_statuses() {
        $statuses = array();
        $setting_value = (string) get_setting("ticket_sla_pause_statuses");
        foreach (explode(",", $setting_value) as $item) {
            $key = $this->_normalize_ticket_status_key($item);
            if ($key && !in_array($key, $statuses, true)) {
                $statuses[] = $key;
            }
        }
        if (!count($statuses) && $this->_is_allowed_ticket_status("on_hold")) {
            $statuses[] = "on_hold";
        }
        return $statuses;
    }

    private function _is_sla_pause_status($status) {
        return in_array($status, $this->_get_sla_pause_statuses(), true);
    }

    private function _get_status_reason_required_statuses() {
        $statuses = array();
        $setting_value = (string) get_setting("ticket_status_reason_required_statuses");
        foreach (explode(",", $setting_value) as $item) {
            $key = $this->_normalize_ticket_status_key($item);
            if ($key && !in_array($key, $statuses, true)) {
                $statuses[] = $key;
            }
        }
        return $statuses;
    }

    private function _is_status_reason_required($status) {
        return in_array($status, $this->_get_status_reason_required_statuses(), true);
    }

    private function _get_quality_gate_ticket_type_ids() {
        $ids = array();
        $raw = (string) get_setting("ticket_quality_gate_ticket_type_ids");
        foreach (explode(",", $raw) as $item) {
            $id = (int) trim($item);
            if ($id > 0 && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }
        return $ids;
    }

    private function _requires_quality_gate($ticket_type_id) {
        return in_array((int) $ticket_type_id, $this->_get_quality_gate_ticket_type_ids(), true);
    }

    private function _has_quality_gate_fields($ticket) {
        if (!$ticket) {
            return false;
        }
        return (bool) (trim((string) ($ticket->resolution_root_cause ?? "")) && trim((string) ($ticket->resolution_fix ?? "")) && trim((string) ($ticket->resolution_prevention ?? "")));
    }

    private function _get_approval_required_ticket_type_ids() {
        $ids = array();
        $raw = (string) get_setting("ticket_approval_required_ticket_type_ids");
        foreach (explode(",", $raw) as $item) {
            $id = (int) trim($item);
            if ($id > 0 && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }
        return $ids;
    }

    private function _requires_approval($ticket_type_id) {
        return in_array((int) $ticket_type_id, $this->_get_approval_required_ticket_type_ids(), true);
    }

    private function _has_approved_ticket_approval($ticket_id) {
        $db = db_connect();
        $table = $db->prefixTable("ticket_approvals");
        if (!$db->tableExists($table)) {
            return false;
        }
        $row = $db->query("SELECT id FROM $table WHERE deleted=0 AND ticket_id=? AND status='approved' ORDER BY id DESC LIMIT 1", array($ticket_id))->getRow();
        return (bool) ($row && $row->id);
    }

    private function _get_ticket_approvals($ticket_id) {
        $db = db_connect();
        $table = $db->prefixTable("ticket_approvals");
        $users_table = $db->prefixTable("users");
        if (!$db->tableExists($table)) {
            return array();
        }
        return $db->query("SELECT $table.*,
            CONCAT(req.first_name, ' ', req.last_name) AS requested_by_name,
            CONCAT(apr.first_name, ' ', apr.last_name) AS approver_name,
            CONCAT(decider.first_name, ' ', decider.last_name) AS decided_by_name
            FROM $table
            LEFT JOIN $users_table req ON req.id=$table.requested_by
            LEFT JOIN $users_table apr ON apr.id=$table.approver_id
            LEFT JOIN $users_table decider ON decider.id=$table.decided_by
            WHERE $table.deleted=0 AND $table.ticket_id=?
            ORDER BY $table.id DESC", array($ticket_id))->getResult();
    }

    private function _get_client_requester_approver_dropdown($client_id, $exclude_user_id = 0) {
        $exclude_user_id = (int) $exclude_user_id;
        $rows = $this->Users_model->get_details(array(
            "deleted" => 0,
            "status" => "active",
            "user_type" => "client",
            "client_id" => (int) $client_id
        ))->getResult();

        $dropdown = array();
        foreach ($rows as $row) {
            $user_id = (int) ($row->id ?? 0);
            if (!$user_id) {
                continue;
            }
            if ($exclude_user_id > 0 && $user_id === $exclude_user_id) {
                continue;
            }
            $dropdown[$user_id] = trim((string) (($row->first_name ?? "") . " " . ($row->last_name ?? "")));
        }
        return $dropdown;
    }

    private function _is_valid_client_requester_approver($client_id, $user_id, $exclude_user_id = 0) {
        $user_id = (int) $user_id;
        if ($user_id < 1) {
            return false;
        }
        $exclude_user_id = (int) $exclude_user_id;
        if ($exclude_user_id > 0 && $user_id === $exclude_user_id) {
            return false;
        }
        $user = $this->Users_model->get_one($user_id);
        if (!$user || !(int) ($user->id ?? 0)) {
            return false;
        }
        if ((int) ($user->deleted ?? 0) === 1) {
            return false;
        }
        if (strtolower((string) ($user->status ?? "")) !== "active") {
            return false;
        }
        if ((string) ($user->user_type ?? "") !== "client") {
            return false;
        }
        return ((int) ($user->client_id ?? 0) === (int) $client_id);
    }

    private function _parse_ticket_status_transition_rules() {
        $rules = array();
        $raw = (string) get_setting("ticket_status_transition_rules");
        foreach (preg_split('/\r\n|\r|\n/', $raw) as $line) {
            $line = trim($line);
            if (!$line || strpos($line, "=") === false) {
                continue;
            }

            list($path, $statuses_csv) = array_map("trim", explode("=", $line, 2));
            $parts = array_map("trim", explode("|", $path));
            if (count($parts) < 3) {
                continue;
            }
            $allowed_statuses = array();
            foreach (explode(",", $statuses_csv) as $status_item) {
                $status_key = $this->_normalize_ticket_status_key($status_item);
                if ($status_key && $this->_is_allowed_ticket_status($status_key) && !in_array($status_key, $allowed_statuses, true)) {
                    $allowed_statuses[] = $status_key;
                }
            }
            if (!count($allowed_statuses)) {
                continue;
            }
            $rules[] = array(
                "l1" => $parts[0] !== "" ? $parts[0] : "*",
                "l2" => $parts[1] !== "" ? $parts[1] : "*",
                "l3" => $parts[2] !== "" ? $parts[2] : "*",
                "allowed_statuses" => $allowed_statuses
            );
        }
        return $rules;
    }

    private function _is_status_transition_allowed($ticket, $target_status) {
        $rules = $this->_parse_ticket_status_transition_rules();
        if (!count($rules)) {
            return true;
        }
        $l1 = (string) ($ticket->triage_l1 ?? "");
        $l2 = (string) ($ticket->triage_l2 ?? "");
        $l3 = (string) ($ticket->triage_l3 ?? "");

        foreach ($rules as $rule) {
            $match = (($rule["l1"] === "*" || $rule["l1"] === $l1) && ($rule["l2"] === "*" || $rule["l2"] === $l2) && ($rule["l3"] === "*" || $rule["l3"] === $l3));
            if ($match) {
                return in_array($target_status, $rule["allowed_statuses"], true);
            }
        }

        return true;
    }

    private function _parse_ticket_automation_rules() {
        $rules = array();
        $raw = (string) get_setting("ticket_automation_rules");
        foreach (preg_split('/\r\n|\r|\n/', $raw) as $line) {
            $line = trim($line);
            if (!$line) {
                continue;
            }
            $rule = array();
            foreach (explode(";", $line) as $part) {
                if (strpos($part, "=") === false) {
                    continue;
                }
                list($k, $v) = array_map("trim", explode("=", $part, 2));
                if ($k !== "") {
                    $rule[strtolower($k)] = $v;
                }
            }
            if (get_array_value($rule, "match")) {
                $rules[] = $rule;
            }
        }
        return $rules;
    }

    private function _apply_ticket_automation_rules(&$ticket_data) {
        $title = strtolower((string) get_array_value($ticket_data, "title"));
        $triage_path = strtolower(trim((string) get_array_value($ticket_data, "triage_l1") . " / " . (string) get_array_value($ticket_data, "triage_l2") . " / " . (string) get_array_value($ticket_data, "triage_l3")));
        $haystack = $title . " " . $triage_path;

        foreach ($this->_parse_ticket_automation_rules() as $rule) {
            $match = strtolower((string) get_array_value($rule, "match"));
            if (!$match || strpos($haystack, $match) === false) {
                continue;
            }

            $assign = (int) get_array_value($rule, "assign");
            if ($assign > 0) {
                $ticket_data["assigned_to"] = $assign;
            }

            $priority = strtolower((string) get_array_value($rule, "priority"));
            if (in_array($priority, array("low", "medium", "high", "urgent"), true)) {
                $ticket_data["priority"] = $priority;
            }

            $status = $this->_normalize_ticket_status_key(get_array_value($rule, "status"));
            if ($status && $this->_is_allowed_ticket_status($status)) {
                $ticket_data["status"] = $status;
            }

            $label = trim((string) get_array_value($rule, "label"));
            if ($label) {
                $existing_labels = trim((string) get_array_value($ticket_data, "labels"));
                $ticket_data["labels"] = $existing_labels ? ($existing_labels . "," . $label) : $label;
            }
        }
    }

    private function _get_ticket_time_summary($ticket_id) {
        $db = db_connect();
        $table = $db->prefixTable("ticket_time_logs");
        $users_table = $db->prefixTable("users");
        if (!$db->tableExists($table)) {
            return array("total_seconds" => 0, "running" => false, "running_user_id" => 0, "running_started_at" => null, "running_started_ts" => 0, "running_user_name" => "");
        }

        $row = $db->query("SELECT COALESCE(SUM(duration_seconds),0) AS total_seconds FROM $table WHERE deleted=0 AND ticket_id=?", array($ticket_id))->getRow();
        $active = $db->query("SELECT $table.id, $table.user_id, $table.started_at,
            CONCAT($users_table.first_name, ' ', $users_table.last_name) AS running_user_name
            FROM $table
            LEFT JOIN $users_table ON $users_table.id=$table.user_id
            WHERE $table.deleted=0 AND $table.ticket_id=? AND $table.ended_at IS NULL
            ORDER BY $table.id DESC LIMIT 1", array($ticket_id))->getRow();

        return array(
            "total_seconds" => (int) ($row->total_seconds ?? 0),
            "running" => (bool) ($active && $active->id),
            "running_user_id" => (int) ($active->user_id ?? 0),
            "running_started_at" => $active->started_at ?? null,
            "running_started_ts" => ($active && $active->started_at) ? strtotime($active->started_at) : 0,
            "running_user_name" => $active->running_user_name ?? ""
        );
    }

    private function _get_ticket_time_logs($ticket_id, $limit = 10) {
        $db = db_connect();
        $table = $db->prefixTable("ticket_time_logs");
        $users_table = $db->prefixTable("users");
        if (!$db->tableExists($table)) {
            return array();
        }
        $limit = (int) $limit;
        if ($limit < 1) {
            $limit = 10;
        }
        if ($limit > 50) {
            $limit = 50;
        }
        return $db->query("SELECT $table.*,
            CONCAT($users_table.first_name, ' ', $users_table.last_name) AS user_name
            FROM $table
            LEFT JOIN $users_table ON $users_table.id=$table.user_id
            WHERE $table.deleted=0 AND $table.ticket_id=?
            ORDER BY $table.id DESC
            LIMIT $limit", array($ticket_id))->getResult();
    }

    private function _parse_auto_assign_client_rules() {
        $rules = array();
        $raw = (string) get_setting("ticket_auto_assign_client_rules");
        foreach (preg_split('/\r\n|\r|\n/', $raw) as $line) {
            $line = trim($line);
            if (!$line || strpos($line, "=") === false) {
                continue;
            }
            list($client_id, $user_id) = array_map("trim", explode("=", $line, 2));
            if (is_numeric($client_id) && is_numeric($user_id)) {
                $rules[(int) $client_id] = (int) $user_id;
            }
        }
        return $rules;
    }

    private function _parse_auto_assign_triage_rules() {
        $rules = array();
        $raw = (string) get_setting("ticket_auto_assign_triage_rules");
        foreach (preg_split('/\r\n|\r|\n/', $raw) as $line) {
            $line = trim($line);
            if (!$line || strpos($line, "=") === false) {
                continue;
            }
            list($path, $user_id) = array_map("trim", explode("=", $line, 2));
            if (!is_numeric($user_id)) {
                continue;
            }
            $parts = array_map("trim", explode("|", $path));
            if (count($parts) < 3 || !$parts[0] || !$parts[1] || !$parts[2]) {
                continue;
            }
            $rules[] = array(
                "l1" => $parts[0],
                "l2" => $parts[1],
                "l3" => $parts[2],
                "user_id" => (int) $user_id
            );
        }
        return $rules;
    }

    private function _apply_auto_assignment(&$ticket_data, $existing_assigned_to = 0) {
        $assigned_to = (int) get_array_value($ticket_data, "assigned_to");
        if ($assigned_to > 0 || (int) $existing_assigned_to > 0) {
            return;
        }

        $client_id = (int) get_array_value($ticket_data, "client_id");
        $triage_l1 = (string) get_array_value($ticket_data, "triage_l1");
        $triage_l2 = (string) get_array_value($ticket_data, "triage_l2");
        $triage_l3 = (string) get_array_value($ticket_data, "triage_l3");

        // 1) Triage mapping has highest precedence.
        foreach ($this->_parse_auto_assign_triage_rules() as $rule) {
            if ($triage_l1 === $rule["l1"] && $triage_l2 === $rule["l2"] && $triage_l3 === $rule["l3"]) {
                $ticket_data["assigned_to"] = $rule["user_id"];
                return;
            }
        }

        // 2) Client-specific mapping.
        $client_rules = $this->_parse_auto_assign_client_rules();
        if ($client_id > 0 && isset($client_rules[$client_id])) {
            $ticket_data["assigned_to"] = (int) $client_rules[$client_id];
            return;
        }

        // 3) Client operations default assignee.
        if ($client_id > 0) {
            $policies_model = model("App\Models\Client_ticket_policies_model");
            if (method_exists($policies_model, "get_one_by_client")) {
                $policy = $policies_model->get_one_by_client($client_id);
                if ($policy && (int) $policy->default_assigned_to > 0) {
                    $ticket_data["assigned_to"] = (int) $policy->default_assigned_to;
                }
            }
        }
    }

    private function _apply_sla_pause_resume($ticket_id, $old_status, $new_status, $change_time = "") {
        if (!$ticket_id || $old_status === $new_status) {
            return;
        }

        $change_time = $change_time ? $change_time : get_current_utc_time();
        $ticket = $this->Tickets_model->get_one($ticket_id);
        if (!$ticket || !$ticket->id) {
            return;
        }

        $was_paused = $this->_is_sla_pause_status($old_status);
        $is_paused = $this->_is_sla_pause_status($new_status);

        if (!$was_paused && $is_paused) {
            if (!($ticket->sla_paused_at ?? "")) {
                $this->Tickets_model->ci_save(array("sla_paused_at" => $change_time), $ticket_id);
            }
            return;
        }

        if ($was_paused && !$is_paused) {
            $paused_at = $ticket->sla_paused_at ? strtotime($ticket->sla_paused_at) : 0;
            $resume_at = strtotime($change_time);
            if ($paused_at && $resume_at && $resume_at > $paused_at) {
                $delta = $resume_at - $paused_at;
                $update = array("sla_paused_at" => null);
                if ($ticket->sla_first_response_due) {
                    $update["sla_first_response_due"] = date("Y-m-d H:i:s", strtotime($ticket->sla_first_response_due) + $delta);
                }
                if ($ticket->sla_resolution_due) {
                    $update["sla_resolution_due"] = date("Y-m-d H:i:s", strtotime($ticket->sla_resolution_due) + $delta);
                }
                $this->Tickets_model->ci_save($update, $ticket_id);
            } else {
                $this->Tickets_model->ci_save(array("sla_paused_at" => null), $ticket_id);
            }
        }
    }

    private function validate_ticket_access($ticket_id = 0) {
        if (!$this->can_access_tickets($ticket_id)) {
            app_redirect("forbidden");
        }
    }

    private function _validate_tickets_report_access() {
        if (!$this->login_user->is_admin && $this->access_type != "all") {
            app_redirect("forbidden");
        }
    }

    //only admin can delete tickets
    protected function can_delete_tickets() {
        return $this->login_user->is_admin;
    }

    // load ticket list view
    function index($status = "", $ticket_type_id = 0, $client_id = 0, $ticket_id = 0) {
        $this->check_module_availability("module_ticket");
        validate_numeric_value($client_id);
        validate_numeric_value($ticket_id);

        $view_data['show_project_reference'] = get_setting('project_reference_in_tickets');

        $view_data['status'] = clean_data($status);
        $view_data['ticket_statuses_for_filter'] = $this->_get_ticket_statuses();
        $view_data['open_workload_statuses_csv'] = implode(",", $this->_get_open_ticket_statuses());
        $view_data['closed_statuses_csv'] = implode(",", $this->_get_closed_ticket_statuses());
        $status_labels = array();
        foreach ($view_data['ticket_statuses_for_filter'] as $status_key) {
            $status_labels[$status_key] = $this->_get_ticket_status_label($status_key);
        }
        $view_data['ticket_status_labels'] = $status_labels;

        $view_data['ticket_id'] = $ticket_id;

        $custom_field_headers = $this->Custom_fields_model->get_custom_field_headers_for_table("tickets", $this->login_user->is_admin, $this->login_user->user_type);
        $custom_field_filters = $this->Custom_fields_model->get_custom_field_filters("tickets", $this->login_user->is_admin, $this->login_user->user_type);

        if ($this->login_user->user_type === "staff") {

            //prepare ticket label filter list
            $view_data['ticket_labels_dropdown'] = json_encode($this->make_labels_dropdown("ticket", "", true));

            $view_data['show_options_column'] = true; //team members can view the options column

            $view_data['assigned_to_dropdown'] = json_encode($this->_get_assiged_to_dropdown());

            $view_data['ticket_types_dropdown'] = json_encode($this->_get_ticket_types_dropdown_list_for_filter($ticket_type_id));

            $dropdown_list = new Dropdown_list($this);
            $view_data['clients_dropdown'] = $dropdown_list->get_clients_id_and_text_dropdown(array("blank_option_text" => "- " . app_lang("client") . " -"));
            $view_data['selected_client_id'] = $client_id;

            $view_data["custom_field_headers"] = $custom_field_headers;
            $view_data["custom_field_filters"] = $custom_field_filters;

            return $this->template->rander("tickets/tickets_list", $view_data);
        } else {
            if (!$this->can_client_access("ticket")) {
                app_redirect("forbidden");
            }

            $view_data['client_id'] = $this->login_user->client_id;
            $view_data['page_type'] = "full";

            $view_data["custom_field_headers_of_tickets"] = $custom_field_headers;
            $view_data["custom_field_filters_of_tickets"] = $custom_field_filters;

            return $this->template->rander("clients/tickets/index", $view_data);
        }
    }

    function compact_view($ticket_id = 0, $client_id = 0) {
        validate_numeric_value($ticket_id);
        validate_numeric_value($client_id);

        if ($this->login_user->user_type === "client") {
            app_redirect("tickets/view/$ticket_id");
        }

        return $this->index("", "", $client_id, $ticket_id);
    }

    private function _get_assiged_to_dropdown() {
        $options = array("status" => "active", "user_type" => "staff");
        if (get_array_value($this->login_user->permissions, "hide_team_members_list_from_dropdowns") == "1") {
            $options["id"] = $this->login_user->id;
        }

        $users_list = $this->Users_model->get_id_and_text_dropdown(
            array("first_name", "last_name"),
            $options
        );

        return array_merge(
            array(
                array("id" => "", "text" => "- " . app_lang("assigned_to") . " -"),
                array("id" => "unassigned", "text" => app_lang("unassigned"))
            ),
            $users_list
        );
    }

    private function _get_client_assets_dropdown($client_id = 0) {
        $dropdown = array();
        if (!$client_id) {
            return $dropdown;
        }

        $db = db_connect();
        $assets_table = $db->prefixTable("superops_assets");
        if (!$db->tableExists($assets_table)) {
            return $dropdown;
        }

        $assets = $db->query("SELECT id, asset_name, source_type FROM $assets_table WHERE deleted=0 AND client_id=? ORDER BY asset_name ASC", array($client_id))->getResult();
        foreach ($assets as $asset) {
            $name = $asset->asset_name ? $asset->asset_name : ("Asset #" . $asset->id);
            if ($asset->source_type === "manual") {
                $name .= " (Manual)";
            }
            $dropdown[$asset->id] = $name;
        }

        return $dropdown;
    }

    //load new tickt modal 
    function modal_form() {
        $this->_ensure_ticket_fields();

        $this->validate_submitted_data(array(
            "id" => "numeric",
            "project_id" => "numeric"
        ));

        $id = $this->request->getPost('id');
        $this->validate_ticket_access($id);

        //client should not be able to edit ticket
        if ($this->login_user->user_type === "client" && $id) {
            app_redirect("forbidden");
        }

        $client_id = $this->request->getPost('client_id');
        validate_numeric_value($client_id);

        $where = array();
        if ($this->login_user->user_type === "staff" && $this->access_type !== "all" && $this->access_type !== "assigned_only") {
            $where = array("where_in" => array("id" => $this->allowed_ticket_types));
        }

        $ticket_info = $this->Tickets_model->get_one($this->request->getPost("id"));

        if ($ticket_info->client_id) {
            $client_id = $ticket_info->client_id;
        }

        $projects = $this->Projects_model->get_dropdown_list(array("title"), "id", array("client_id" => $client_id, "project_type" => "client_project"));
        if ($this->login_user->user_type == "client") {
            $projects = $this->Projects_model->get_dropdown_list(array("title"), "id", array("client_id" => $this->login_user->client_id, "project_type" => "client_project"));
            $ticket_info->client_id = $this->login_user->client_id;
        }
        $suggestion = array(array("id" => "", "text" => "-"));
        foreach ($projects as $key => $value) {
            $suggestion[] = array("id" => $key, "text" => $value);
        }

        $model_info = $this->Tickets_model->get_one($id);
        if (!isset($model_info->asset_id)) {
            $model_info->asset_id = 0;
        }
        $project_id = $this->request->getPost('project_id');

        //here has a project id. now set the client from the project
        if ($project_id || $client_id) {
            if ($project_id) {
                $client_id = $this->Projects_model->get_one($project_id)->client_id;
                $model_info->client_id = $client_id;
            }

            $view_data['requested_by_dropdown'] = array("" => "-") + $this->Users_model->get_dropdown_list(array("first_name", "last_name"), "id", array("deleted" => 0, "client_id" => $client_id));
            $view_data['assets_dropdown'] = array("" => "-") + $this->_get_client_assets_dropdown($client_id);
        } else {
            $requested_by_suggestion = array(array("id" => "", "text" => "-"));
            $view_data['requested_by_dropdown'] = $requested_by_suggestion;
            $view_data['assets_dropdown'] = array("" => "-");
        }

        $view_data['projects_suggestion'] = $suggestion;

        $view_data['ticket_types_dropdown'] = $this->Ticket_types_model->get_dropdown_list(array("title"), "id", $where);

        $view_data['model_info'] = $model_info;
        $view_data['client_id'] = $client_id;
        $dropdown_list = new Dropdown_list($this);
        $view_data['clients_dropdown'] = $dropdown_list->get_clients_id_and_text_dropdown(array("blank_option_text" => "-"));

        $view_data['show_project_reference'] = get_setting('project_reference_in_tickets');

        $view_data['project_id'] = $this->request->getPost('project_id');

        $view_data['requested_by_id'] = $ticket_info->requested_by;

        if ($this->login_user->user_type == "client") {
            $view_data['project_id'] = $this->request->getPost('project_id');
        } else {
            $view_data['projects_dropdown'] = $this->Projects_model->get_dropdown_list(array("title"), "id", array("project_type" => "client_project"));
        }

        //prepare assign to list
        $options = array("status" => "active", "user_type" => "staff");
        if (get_array_value($this->login_user->permissions, "hide_team_members_list_from_dropdowns") == "1") {
            $options["id"] = $this->login_user->id;
        }

        $assigned_to_dropdown = array("" => "-") + $this->Users_model->get_dropdown_list(array("first_name", "last_name"), "id", $options);
        $view_data['assigned_to_dropdown'] = $assigned_to_dropdown;

        //prepare label suggestions
        $view_data['label_suggestions'] = $this->make_labels_dropdown("ticket", $view_data['model_info']->labels);
        $view_data['triage_taxonomy'] = $this->_get_triage_taxonomy();

        $view_data["custom_fields"] = $this->Custom_fields_model->get_combined_details("tickets", $view_data['model_info']->id, $this->login_user->is_admin, $this->login_user->user_type)->getResult();

        return $this->template->view('tickets/modal_form', $view_data);
    }

    //get project suggestion against client
    function get_project_suggestion($client_id = 0) {
        validate_numeric_value($client_id);
        $this->access_only_allowed_members();

        $projects = $this->Projects_model->get_dropdown_list(array("title"), "id", array("client_id" => $client_id, "project_type" => "client_project"));
        $suggestion = array(array("id" => "", "text" => "-"));
        foreach ($projects as $key => $value) {
            $suggestion[] = array("id" => $key, "text" => $value);
        }
        echo json_encode($suggestion);
    }

    function get_client_asset_suggestion($client_id = 0) {
        validate_numeric_value($client_id);
        $this->access_only_allowed_members();
        $assets = $this->_get_client_assets_dropdown($client_id);
        $suggestion = array(array("id" => "", "text" => "-"));
        foreach ($assets as $id => $name) {
            $suggestion[] = array("id" => $id, "text" => $name);
        }
        echo json_encode($suggestion);
    }

    // add a new ticket
    function save() {
        $this->_ensure_ticket_fields();

        $validation_array = array(
            "id" => "numeric",
            "client_id" => "numeric",
            "assigned_to" => "numeric",
            "requested_by_id" => "numeric",
            "asset_id" => "numeric",
            "ticket_type_id" => "required|numeric",
            "impact" => "required",
            "urgency" => "required"
        );

        $id = $this->request->getPost('id');
        if (!$id) {
            $validation_array["client_id"] = "required|numeric";
        }

        $this->validate_submitted_data($validation_array);
        $this->validate_ticket_access($id);

        $client_id = $this->request->getPost('client_id');

        $this->access_only_allowed_members_or_client_contact($client_id);

        $ticket_type_id = $this->request->getPost('ticket_type_id');
        $assigned_to = $this->request->getPost('assigned_to');

        $requested_by = $this->request->getPost('requested_by_id');

        //if this logged in user is a client then overwrite the client id
        if ($this->login_user->user_type === "client") {
            $client_id = $this->login_user->client_id;
            $assigned_to = 0;
        }

        //if this logged in user is a team member and there has a requested_by client contact, change the created_by field also
        $created_by = $this->login_user->id;
        if ($this->login_user->user_type === "staff" && $requested_by) {
            $created_by = $requested_by;
        }

        $now = get_current_utc_time();

        $labels = $this->request->getPost('labels');
        validate_list_of_numbers($labels);

        $impact = strtolower(trim((string) $this->request->getPost('impact')));
        $urgency = strtolower(trim((string) $this->request->getPost('urgency')));
        $priority = $this->_calculate_priority_from_matrix($impact, $urgency);

        $triage_l1 = trim((string) $this->request->getPost('triage_l1'));
        $triage_l2 = trim((string) $this->request->getPost('triage_l2'));
        $triage_l3 = trim((string) $this->request->getPost('triage_l3'));

        if ($this->login_user->user_type === "staff") {
            if (!$triage_l1 || !$triage_l2 || !$triage_l3) {
                echo json_encode(array("success" => false, "message" => "Triage Level 1, 2 and 3 are mandatory."));
                return;
            }
            if (!$this->_is_valid_triage_selection($triage_l1, $triage_l2, $triage_l3)) {
                echo json_encode(array("success" => false, "message" => "Invalid triage selection. Level 2 and 3 must match the selected parent."));
                return;
            }
        } else if ($triage_l1 && $triage_l2 && $triage_l3 && !$this->_is_valid_triage_selection($triage_l1, $triage_l2, $triage_l3)) {
            $triage_l1 = "";
            $triage_l2 = "";
            $triage_l3 = "";
        }

        $workflow_effective_at = trim((string) $this->request->getPost('workflow_effective_at'));
        if ($workflow_effective_at) {
            $workflow_effective_at = str_replace("T", " ", $workflow_effective_at);
            if (strlen($workflow_effective_at) === 16) {
                $workflow_effective_at .= ":00";
            }
        }
        $workflow_manager = trim((string) $this->request->getPost('workflow_manager'));
        $workflow_department = trim((string) $this->request->getPost('workflow_department'));
        $workflow_role_pack = trim((string) $this->request->getPost('workflow_role_pack'));
        $workflow_asset_handover = $this->request->getPost('workflow_asset_handover');
        $workflow_asset_handover = ($workflow_asset_handover === "1" || $workflow_asset_handover === "0") ? (int) $workflow_asset_handover : null;

        $workflow_required = $this->_is_workforce_lifecycle_path($triage_l1, $triage_l2);
        if ($workflow_required && $this->login_user->user_type === "staff") {
            if (!$workflow_effective_at || !$workflow_manager || !$workflow_department || !$workflow_role_pack || $workflow_asset_handover === null) {
                echo json_encode(array("success" => false, "message" => "Onboarding/Offboarding workflow fields are mandatory for Workforce Lifecycle tickets."));
                return;
            }
        }

        $ticket_data = array(
            "title" => $this->request->getPost('title'),
            "client_id" => $client_id,
            "project_id" => $this->request->getPost('project_id') ? $this->request->getPost('project_id') : 0,
            "ticket_type_id" => $ticket_type_id,
            "created_by" => $created_by,
            "created_at" => $now,
            "last_activity_at" => $now,
            "labels" => $labels,
            "assigned_to" => $assigned_to ? $assigned_to : 0,
            "requested_by" => $requested_by ? $requested_by : 0,
            "priority" => $priority,
            "impact" => $impact,
            "urgency" => $urgency,
            "triage_l1" => $triage_l1,
            "triage_l2" => $triage_l2,
            "triage_l3" => $triage_l3,
            "workflow_effective_at" => $workflow_effective_at ? $workflow_effective_at : null,
            "workflow_manager" => $workflow_manager ? $workflow_manager : null,
            "workflow_department" => $workflow_department ? $workflow_department : null,
            "workflow_role_pack" => $workflow_role_pack ? $workflow_role_pack : null,
            "workflow_asset_handover" => $workflow_asset_handover,
            "waiting_on" => trim((string) $this->request->getPost('waiting_on')),
            "next_action" => trim((string) $this->request->getPost('next_action')),
            "next_action_due_at" => ($this->request->getPost('next_action_due_at') ? str_replace("T", " ", (string) $this->request->getPost('next_action_due_at')) : null),
            "vendor_name" => trim((string) $this->request->getPost('vendor_name')),
            "vendor_reference" => trim((string) $this->request->getPost('vendor_reference')),
            "vendor_next_update_at" => ($this->request->getPost('vendor_next_update_at') ? str_replace("T", " ", (string) $this->request->getPost('vendor_next_update_at')) : null),
            "requester_upn" => trim((string) $this->request->getPost('requester_upn')),
            "requester_department" => trim((string) $this->request->getPost('requester_department')),
            "requester_title" => trim((string) $this->request->getPost('requester_title')),
            "requester_manager_name" => trim((string) $this->request->getPost('requester_manager_name')),
            "requester_manager_email" => trim((string) $this->request->getPost('requester_manager_email')),
            "requester_office_location" => trim((string) $this->request->getPost('requester_office_location')),
            "resolution_root_cause" => trim((string) $this->request->getPost('resolution_root_cause')),
            "resolution_fix" => trim((string) $this->request->getPost('resolution_fix')),
            "resolution_prevention" => trim((string) $this->request->getPost('resolution_prevention'))
        );

        $allowed_waiting_on = array("none", "client", "vendor", "internal");
        if (!in_array($ticket_data["waiting_on"], $allowed_waiting_on, true)) {
            $ticket_data["waiting_on"] = "none";
        }

        $existing_assigned_to = 0;
        if ($id) {
            $existing_assigned_to = (int) $this->Tickets_model->get_one($id)->assigned_to;
        }
        $this->_apply_auto_assignment($ticket_data, $existing_assigned_to);
        $this->_apply_ticket_automation_rules($ticket_data);

        $asset_id = (int) $this->request->getPost('asset_id');
        $db = db_connect();
        $tickets_table = $db->prefixTable("tickets");
        if ($db->tableExists($tickets_table)) {
            $ticket_columns = array_flip($db->getFieldNames($tickets_table));
            if (isset($ticket_columns["asset_id"])) {
                $ticket_data["asset_id"] = $asset_id;
            }
        }

        if (!$id) {
            $ticket_data["creator_name"] = "";
            $ticket_data["creator_email"] = "";
        }

        $ticket_data = clean_data($ticket_data);

        if ($id) {
            //client can't update ticket
            if ($this->login_user->user_type === "client") {
                app_redirect("forbidden");
            }

            //remove not updateable fields
            unset($ticket_data['client_id']);
            unset($ticket_data['created_by']);
            unset($ticket_data['created_at']);
            unset($ticket_data['last_activity_at']);
        }


        $ticket_id = $this->Tickets_model->ci_save($ticket_data, $id);

        if ($ticket_id) {
            $assets_table = $db->prefixTable("superops_assets");
            if ($db->tableExists($assets_table)) {
                if ($asset_id > 0) {
                    $db->query("UPDATE $assets_table SET ticket_id=? WHERE id=? AND deleted=0", array($ticket_id, $asset_id));
                }
                if ($id && $asset_id <= 0) {
                    $db->query("UPDATE $assets_table SET ticket_id=0 WHERE ticket_id=? AND deleted=0", array($ticket_id));
                }
            }

            $fresh_ticket = $this->Tickets_model->get_one($ticket_id);
            if ($fresh_ticket && $fresh_ticket->id) {
                $this->_auto_attach_ticket_checklists($ticket_id, $fresh_ticket);
            }
        }

        // Calculate and store SLA deadlines for new tickets
        if ($ticket_id && !$id) {
            $sla_deadlines = $this->_calculate_sla_deadlines($ticket_type_id, $now, $priority);
            if ($sla_deadlines['first_response_due'] || $sla_deadlines['resolution_due']) {
                $sla_data = array(
                    'sla_first_response_due' => $sla_deadlines['first_response_due'],
                    'sla_resolution_due' => $sla_deadlines['resolution_due'],
                );
                $this->Tickets_model->ci_save($sla_data, $ticket_id);
            }
        }

        $target_path = get_setting("timeline_file_path");
        $files_data = move_files_from_temp_dir_to_permanent_dir($target_path, "ticket");

        if ($ticket_id) {

            save_custom_fields("tickets", $ticket_id, $this->login_user->is_admin, $this->login_user->user_type);

            //ticket added. now add a comment in this ticket
            if (!$id) {
                $description = decode_ajax_post_data($this->request->getPost('description'));

                $comment_data = array(
                    "description" => $description,
                    "ticket_id" => $ticket_id,
                    "created_by" => $this->login_user->id,
                    "created_at" => $now,
                    "source" => "web"
                );

                $comment_data = clean_data($comment_data);

                $comment_data["files"] = $files_data; //don't clean serilized data

                $ticket_comment_id = $this->Ticket_comments_model->ci_save($comment_data);

                if ($ticket_comment_id) {
                    log_notification("ticket_created", array("ticket_id" => $ticket_id, "ticket_comment_id" => $ticket_comment_id));
                }

                if ($this->_is_workforce_lifecycle_path($triage_l1, $triage_l2)) {
                    $checklist_note = $this->_get_lifecycle_checklist_note($triage_l2, $triage_l3);
                    if ($checklist_note) {
                        $this->Ticket_comments_model->ci_save(array(
                            "description" => $checklist_note,
                            "ticket_id" => $ticket_id,
                            "created_by" => $this->login_user->id,
                            "created_at" => $now,
                            "is_note" => 1,
                            "source" => "system",
                            "files" => "a:0:{}"
                        ));
                    }
                }

                if ($this->login_user->user_type !== "staff") {
                    //don't add auto reply if it's created by team members
                    add_auto_reply_to_ticket($ticket_id);
                }
            } else if ($assigned_to) {
                log_notification("ticket_assigned", array("ticket_id" => $ticket_id, "to_user_id" => $assigned_to));
            }

            echo json_encode(array("success" => true, "id" => $ticket_id, 'message' => app_lang('record_saved')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }


    // list of tickets, prepared for datatable 
    private function _get_ticket_filter_inputs_from_request($apply_kpi_filters = true) {
        $status = $this->request->getPost("status");
        if ($status && is_array($status)) {
            $status = implode(",", $status);
        } else if (!$status) {
            $status = "";
        }

        $assigned_to = $this->request->getPost("assigned_to");
        if ($assigned_to && $assigned_to != "unassigned") {
            $assigned_to = get_only_numeric_value($assigned_to);
        }

        $priority = $this->request->getPost("priority");
        $kpi_status = trim((string) $this->request->getPost('kpi_status'));
        $kpi_priority = trim((string) $this->request->getPost('kpi_priority'));

        if ($apply_kpi_filters && $kpi_status) {
            $status = $kpi_status;
        }
        if ($apply_kpi_filters && $kpi_priority) {
            $priority = $kpi_priority;
        }

        return array(
            "statuses" => $status,
            "ticket_label" => $this->request->getPost("ticket_label"),
            "assigned_to" => $assigned_to,
            "created_at" => $this->request->getPost("created_at"),
            "ticket_type_id" => get_only_numeric_value($this->request->getPost("ticket_type_id")),
            "client_id" => get_only_numeric_value($this->request->getPost("client_id")),
            "id" => get_only_numeric_value($this->request->getPost("id")),
            "priority" => $priority,
            "sla_breached" => ($apply_kpi_filters && $this->request->getPost("kpi_sla_breached")) ? true : false
        );
    }

    function list_data($is_widget = 0, $is_mobile = 0) {
        $this->access_only_allowed_members();

        validate_numeric_value($is_widget);
        validate_numeric_value($is_mobile);

        $custom_fields = $this->Custom_fields_model->get_available_fields_for_table("tickets", $this->login_user->is_admin, $this->login_user->user_type);
        $filters = $this->_get_ticket_filter_inputs_from_request();

        $options = array(
            "id" => $filters["id"],
            "statuses" => $filters["statuses"],
            "ticket_types" => $this->allowed_ticket_types,
            "ticket_label" => $filters["ticket_label"],
            "assigned_to" => $filters["assigned_to"],
            "custom_fields" => $custom_fields,
            "created_at" => $filters["created_at"],
            "ticket_type_id" => $filters["ticket_type_id"],
            "show_assigned_tickets_only_user_id" => $this->show_assigned_tickets_only_user_id(),
            "client_id" => $filters["client_id"],
            "priority" => $filters["priority"],
            "sla_breached" => $filters["sla_breached"],
            "custom_field_filter" => $this->prepare_custom_field_filter_values("tickets", $this->login_user->is_admin, $this->login_user->user_type)
        );

        if ($is_widget) {
            $options = array(
                "status" => "open",
                "ticket_types" => $this->allowed_ticket_types,
                "custom_fields" => $custom_fields
            );
        }

        // if ($is_mobile) {
        //     $options["total_message_count"] = true;
        // }

        $all_options = append_server_side_filtering_commmon_params($options);

        $result = $this->Tickets_model->get_details($all_options);

        //by this, we can handel the server side or client side from the app table prams.
        if (get_array_value($all_options, "server_side")) {
            $list_data = get_array_value($result, "data");
        } else {
            $list_data = $result->getResult();
            $result = array();
        }

        $result_data = array();
        foreach ($list_data as $data) {
            $result_data[] = $this->_make_row($data, $custom_fields, $is_mobile);
        }

        $result["data"] = $result_data;

        echo json_encode($result);
    }

    function kpi_data() {
        $this->access_only_allowed_members();

        $custom_fields = array();
        // Keep KPI card totals global to current scope: ignore KPI card filters and
        // ignore table status/priority, but keep other scope filters (client/type/date/etc).
        $filters = $this->_get_ticket_filter_inputs_from_request(false);

        $options = array(
            "statuses" => "",
            "ticket_types" => $this->allowed_ticket_types,
            "ticket_label" => $filters["ticket_label"],
            "assigned_to" => $filters["assigned_to"],
            "custom_fields" => $custom_fields,
            "created_at" => $filters["created_at"],
            "ticket_type_id" => $filters["ticket_type_id"],
            "show_assigned_tickets_only_user_id" => $this->show_assigned_tickets_only_user_id(),
            "client_id" => $filters["client_id"],
            "priority" => "",
            "sla_breached" => false
        );

        $rows = $this->Tickets_model->get_details($options)->getResult();

        $kpi = array(
            "total" => 0,
            "open" => 0,
            "closed" => 0,
            "high" => 0,
            "urgent" => 0,
            "sla_breached" => 0
        );

        $now_ts = time();
        $open_statuses = $this->_get_open_ticket_statuses();
        $closed_statuses = $this->_get_closed_ticket_statuses();
        $open_workload_count = 0;
        $closed_count = 0;
        foreach ($rows as $row) {
            $kpi["total"]++;

            $status_key = $row->status ? $row->status : "";
            if (in_array($status_key, $open_statuses, true)) {
                $open_workload_count++;
            } else if (in_array($status_key, $closed_statuses, true)) {
                $closed_count++;
            }

            $priority_key = $row->priority ? $row->priority : "";
            if ($priority_key === "high") {
                $kpi["high"]++;
            } else if ($priority_key === "urgent") {
                $kpi["urgent"]++;
            }

            $breached = false;
            if (isset($row->sla_first_response_breached) && $row->sla_first_response_breached) {
                $breached = true;
            } else if (isset($row->sla_resolution_breached) && $row->sla_resolution_breached) {
                $breached = true;
            } else if (isset($row->sla_first_response_due) && $row->sla_first_response_due && !$row->first_response_at) {
                if (strtotime($row->sla_first_response_due) < $now_ts) {
                    $breached = true;
                }
            } else if (isset($row->sla_resolution_due) && $row->sla_resolution_due && !$this->_is_closed_ticket_status((string) ($row->status ?? ""))) {
                if (strtotime($row->sla_resolution_due) < $now_ts) {
                    $breached = true;
                }
            }

            if ($breached) {
                $kpi["sla_breached"]++;
            }
        }

        // Keep the "Open" KPI aligned with the table filter behavior (all non-closed statuses).
        $kpi["open"] = $open_workload_count;
        $kpi["closed"] = $closed_count;

        echo json_encode(array("success" => true, "kpi" => $kpi));
    }

    function management_snapshot_data() {
        $this->access_only_allowed_members();

        $filters = $this->_get_ticket_filter_inputs_from_request();

        $options = array(
            "statuses" => $filters["statuses"],
            "ticket_types" => $this->allowed_ticket_types,
            "ticket_label" => $filters["ticket_label"],
            "assigned_to" => $filters["assigned_to"],
            "custom_fields" => array(),
            "created_at" => $filters["created_at"],
            "ticket_type_id" => $filters["ticket_type_id"],
            "show_assigned_tickets_only_user_id" => $this->show_assigned_tickets_only_user_id(),
            "client_id" => $filters["client_id"],
            "priority" => $filters["priority"],
            "sla_breached" => $filters["sla_breached"]
        );

        $rows = $this->Tickets_model->get_details($options)->getResult();

        $status_counts = array();
        $triage_counts = array();
        $assignee_counts = array();

        foreach ($rows as $row) {
            $status_key = $row->status ? $row->status : "unknown";
            $status_counts[$status_key] = (int) get_array_value($status_counts, $status_key) + 1;

            $triage_parts = array(
                trim((string) ($row->triage_l1 ?? "")),
                trim((string) ($row->triage_l2 ?? "")),
                trim((string) ($row->triage_l3 ?? ""))
            );
            $triage_parts = array_values(array_filter($triage_parts));
            $triage_label = count($triage_parts) ? implode(" / ", $triage_parts) : "Untriaged";
            $triage_counts[$triage_label] = (int) get_array_value($triage_counts, $triage_label) + 1;

            $assignee_id = (int) ($row->assigned_to ?? 0);
            $assignee_name = trim((string) ($row->assigned_to_user ?? ""));
            $assignee_key = $assignee_id > 0 ? (string) $assignee_id : "0";
            $assignee_label = $assignee_id > 0 ? ($assignee_name ? $assignee_name : ("User #" . $assignee_id)) : "Unassigned";
            if (!isset($assignee_counts[$assignee_key])) {
                $assignee_counts[$assignee_key] = array("label" => $assignee_label, "count" => 0);
            }
            $assignee_counts[$assignee_key]["count"]++;
        }

        arsort($status_counts);
        arsort($triage_counts);
        uasort($assignee_counts, function ($a, $b) {
            return (int) $b["count"] <=> (int) $a["count"];
        });

        $status_top = array();
        foreach (array_slice($status_counts, 0, 5, true) as $status_key => $count) {
            $status_top[] = array(
                "label" => $this->_get_ticket_status_label($status_key),
                "count" => (int) $count
            );
        }

        $triage_top = array();
        foreach (array_slice($triage_counts, 0, 5, true) as $triage_label => $count) {
            $triage_top[] = array(
                "label" => $triage_label,
                "count" => (int) $count
            );
        }

        $assignee_top = array();
        foreach (array_slice($assignee_counts, 0, 5, true) as $assignee) {
            $assignee_top[] = array(
                "label" => $assignee["label"],
                "count" => (int) $assignee["count"]
            );
        }

        echo json_encode(array(
            "success" => true,
            "snapshot" => array(
                "total" => count($rows),
                "status_top" => $status_top,
                "triage_top" => $triage_top,
                "assignee_top" => $assignee_top
            )
        ));
    }

    function management_metrics_data() {
        $this->access_only_allowed_members();
        $filters = $this->_get_ticket_filter_inputs_from_request();

        $options = array(
            "statuses" => $filters["statuses"],
            "ticket_types" => $this->allowed_ticket_types,
            "ticket_label" => $filters["ticket_label"],
            "assigned_to" => $filters["assigned_to"],
            "custom_fields" => array(),
            "created_at" => $filters["created_at"],
            "ticket_type_id" => $filters["ticket_type_id"],
            "show_assigned_tickets_only_user_id" => $this->show_assigned_tickets_only_user_id(),
            "client_id" => $filters["client_id"],
            "priority" => $filters["priority"],
            "sla_breached" => $filters["sla_breached"]
        );
        $rows = $this->Tickets_model->get_details($options)->getResult();

        $now = time();
        $open_statuses = $this->_get_open_ticket_statuses();
        $mtta_sum = 0;
        $mtta_count = 0;
        $mttr_sum = 0;
        $mttr_count = 0;
        $reopened = 0;
        $closed_count = 0;
        $backlog_age_sum = 0;
        $backlog_age_count = 0;

        foreach ($rows as $row) {
            $created = strtotime((string) $row->created_at);
            if ($created && $row->first_response_at) {
                $resp = strtotime((string) $row->first_response_at);
                if ($resp && $resp >= $created) {
                    $mtta_sum += ($resp - $created);
                    $mtta_count++;
                }
            }
            if ($created && $row->closed_at) {
                $closed_at = strtotime((string) $row->closed_at);
                if ($closed_at && $closed_at >= $created) {
                    $mttr_sum += ($closed_at - $created);
                    $mttr_count++;
                    $closed_count++;
                }
            }
            if ($row->closed_at && in_array((string) $row->status, $open_statuses, true)) {
                $reopened++;
            }
            if ($created && in_array((string) $row->status, $open_statuses, true)) {
                $backlog_age_sum += max(0, $now - $created);
                $backlog_age_count++;
            }
        }

        $mtta_hours = $mtta_count ? round(($mtta_sum / $mtta_count) / 3600, 2) : 0;
        $mttr_hours = $mttr_count ? round(($mttr_sum / $mttr_count) / 3600, 2) : 0;
        $reopened_rate = $closed_count ? round(($reopened / $closed_count) * 100, 1) : 0;
        $backlog_age_days = $backlog_age_count ? round(($backlog_age_sum / $backlog_age_count) / 86400, 1) : 0;

        echo json_encode(array(
            "success" => true,
            "metrics" => array(
                "mtta_hours" => $mtta_hours,
                "mttr_hours" => $mttr_hours,
                "reopened_rate" => $reopened_rate,
                "backlog_age_days" => $backlog_age_days
            )
        ));
    }

    // list of tickets of a specific client, prepared for datatable 
    function ticket_list_data_of_client($client_id, $is_widget = 0, $is_mobile = 0, $view_type = "") {
        validate_numeric_value($client_id);
        $this->access_only_allowed_members_or_client_contact($client_id);

        $custom_fields = $this->Custom_fields_model->get_available_fields_for_table("tickets", $this->login_user->is_admin, $this->login_user->user_type);

        $options = array(
            "client_id" => $client_id,
            "access_type" => $this->access_type,
            "show_assigned_tickets_only_user_id" => $this->show_assigned_tickets_only_user_id(),
            "custom_fields" => $custom_fields,
            "status" => $this->request->getPost('status'),
            "custom_field_filter" => $this->prepare_custom_field_filter_values("tickets", $this->login_user->is_admin, $this->login_user->user_type)
        );

        if ($is_widget) {
            $options = array(
                "client_id" => $client_id,
                "access_type" => $this->access_type,
                "status" => "open",
                "custom_fields" => $custom_fields
            );
        }

        // if ($is_mobile) {
        //     $options["total_message_count"] = true;
        // }

        $list_data = $this->Tickets_model->get_details($options)->getResult();
        $result = array();
        foreach ($list_data as $data) {
            $result[] = $this->_make_row($data, $custom_fields, $is_mobile, $view_type);
        }
        echo json_encode(array("data" => $result));
    }

    // return a row of ticket list table 
    private function _row_data($id, $is_mobile = 0) {
        $custom_fields = $this->Custom_fields_model->get_available_fields_for_table("tickets", $this->login_user->is_admin, $this->login_user->user_type);

        $options = array(
            "id" => $id,
            "access_type" => $this->access_type,
            "show_assigned_tickets_only_user_id" => $this->show_assigned_tickets_only_user_id(),
            "custom_fields" => $custom_fields
        );

        $data = $this->Tickets_model->get_details($options)->getRow();

        if ($data) {
            return $this->_make_row($data, $custom_fields, $is_mobile);
        } else {
            return json_encode(array());
        }
    }

    function hover_preview($ticket_id = 0) {
        validate_numeric_value($ticket_id);
        $this->validate_ticket_access($ticket_id);

        $options = array(
            "id" => $ticket_id,
            "ticket_types" => $this->allowed_ticket_types,
            "access_type" => $this->access_type,
            "show_assigned_tickets_only_user_id" => $this->show_assigned_tickets_only_user_id()
        );
        $ticket = $this->Tickets_model->get_details($options)->getRow();

        if (!$ticket) {
            return "<div class='p10 text-danger'>Ticket not found.</div>";
        }

        return $this->template->view("tickets/hover_preview", array("ticket" => $ticket));
    }

    //prepare a row of ticket list table
    private function _make_row($data, $custom_fields, $is_mobile = 0, $view_type = "") {
        $ticket_status_class = $this->_get_ticket_status_badge_class($data->status);

        if ($data->status === "client_replied" && $this->login_user->user_type === "client") {
            $data->status = "open"; //don't show client_replied status to client
            $ticket_status_class = $this->_get_ticket_status_badge_class($data->status);
        }

        $ticket_status = "<span class='badge $ticket_status_class'>" . $this->_get_ticket_status_label($data->status) . "</span>";
        if ($this->login_user->user_type == "staff") {
            $ticket_status = js_anchor($ticket_status, array(
                "data-id" => $data->id,
                "data-value" => $data->status,
                "data-act" => "ticket-modifier",
                "data-modifier-group" => "ticket_info",
                "data-field" => "status",
                "data-action-url" => get_uri("tickets/update_ticket_info/$data->id/status"),
                "class" => "ticket-inline-edit ticket-inline-status",
                "title" => "Click to change status"
            ));
        }

        // Priority badge
        $priority_classes = array('low' => 'bg-secondary', 'medium' => 'bg-info', 'high' => 'bg-warning', 'urgent' => 'bg-danger');
        $priority_val = isset($data->priority) ? $data->priority : 'medium';
        $priority_class = isset($priority_classes[$priority_val]) ? $priority_classes[$priority_val] : 'bg-info';
        $ticket_priority = "<span class='badge $priority_class'>" . app_lang($priority_val) . "</span>";
        if ($this->login_user->user_type == "staff") {
            $ticket_priority = js_anchor($ticket_priority, array(
                "data-id" => $data->id,
                "data-value" => $priority_val,
                "data-act" => "ticket-modifier",
                "data-modifier-group" => "ticket_info",
                "data-field" => "priority",
                "data-action-url" => get_uri("tickets/update_ticket_info/$data->id/priority"),
                "class" => "ticket-inline-edit ticket-inline-priority",
                "title" => "Click to change priority"
            ));
        }

        // SLA status badge for list
        $sla_badge = "-";
        if (isset($data->sla_first_response_due) && $data->sla_first_response_due) {
            if (isset($data->sla_first_response_breached) && $data->sla_first_response_breached) {
                $sla_badge = "<span class='badge bg-danger'>" . app_lang('sla_breached') . "</span>";
            } else if (!isset($data->first_response_at) || !$data->first_response_at) {
                $due_ts = strtotime($data->sla_first_response_due);
                $now_ts = time();
                if ($due_ts > $now_ts) {
                    $diff_mins = round(($due_ts - $now_ts) / 60);
                    if ($diff_mins < 60) {
                        $sla_badge = "<span class='badge bg-warning'>" . $diff_mins . app_lang('minutes_abbr') . "</span>";
                    } else {
                        $diff_hours = round($diff_mins / 60, 1);
                        $sla_badge = "<span class='badge bg-warning'>" . $diff_hours . app_lang('hours_abbr') . "</span>";
                    }
                } else {
                    $sla_badge = "<span class='badge bg-danger'>" . app_lang('sla_breached') . "</span>";
                }
            } else {
                $sla_badge = "<span class='badge bg-success'>" . app_lang('sla_met') . "</span>";
            }
        }

        $company_name = $data->company_name ? $data->company_name : ($data->creator_name . " [" . app_lang("unknown_client") . "]");

        if ($is_mobile) {
            $avatar_url = get_avatar();
            $requested_by_name = $company_name;
            if ($data->requested_by) {
                $avatar_url = get_avatar($data->requested_by_avatar);
                $requested_by_name = $data->requested_by_name;
            }

            $avatar = "<span class='avatar avatar-xs'><img src='$avatar_url' alt='...'></span>";

            // $total_message_count_badge = "";
            // if (isset($data->total_message_count) && $data->total_message_count) {
            //     $total_message_count_badge = "<span class='badge badge-default'>" . $data->total_message_count . "</span>";
            // }

            $title_content = "<div class='text-default'><div class='clearfix'><span class='truncate-ellipsis w60p float-start'><span class='fw-bold'>" . $requested_by_name . "</span></span>
            <small class='text-off float-end'>" . format_to_relative_time($data->last_activity_at, true, true) . "</small></div>
            <div class='clearfix'><div class='float-start text-truncate max-w250'>" . $data->title . "</div><div class='float-end spinning-btn'></div></div>
            <div class='text-truncate'>" . "" . "</div>
            </div>";

            $link = js_anchor($title_content, array(
                "class" => "box-label",
                "data-action-url" => get_uri("tickets/view/" . $data->id),
                "data-action" => "load_compact_view",
                "data-compact_view_id" => $data->id
            ));

            $title = "<div class='box-wrapper mini-list-item'>
                <div class='box-avatar hover'>" . $avatar . "</div>" .
                $link .
                "</div>";

            if ($view_type === "widget") {
                $title = "
                    <div class='box-wrapper mini-list-item'>
                        <div class='box-avatar hover'>" . $avatar . "</div>" .
                    anchor(get_uri("tickets/view/" . $data->id), $title_content, array("class" => "box-label")) .
                    "</div>";
            }
        } else {
            $title_text = $data->title ? $data->title : "-";
            $title = anchor(get_uri("tickets/view/" . $data->id), "<span class='ticket-cell-truncate d-inline-block max-w260' title='" . esc($title_text) . "'>" . esc($title_text) . "</span>");
        }

        // Assigned tech
        $assigned_to = "<span class='text-off'>-</span>";
        if ($data->assigned_to && $data->assigned_to !== "0") {
            $image_url = get_avatar($data->assigned_to_avatar);
            $assignee_short = $data->assigned_to_user ? strtok($data->assigned_to_user, " ") : "-";
            $assigned_to = "<span class='avatar avatar-xs mr5'><img src='$image_url' alt='...'></span><span class='ticket-assignee-short' title='" . esc($data->assigned_to_user) . "'>" . esc($assignee_short) . "</span>";
        }
        if ($this->login_user->user_type == "staff") {
            $assigned_to = js_anchor($assigned_to, array(
                "data-id" => $data->id,
                "data-value" => $data->assigned_to,
                "data-act" => "ticket-modifier",
                "data-modifier-group" => "ticket_info",
                "data-field" => "assigned_to",
                "data-action-url" => get_uri("tickets/update_ticket_info/$data->id/assigned_to")
            ));
        }

        $status_color = "#5b6b80";
        if ($data->status == "new" || $data->status == "client_replied") {
            $status_color = "#FFC007";
        } else if ($data->status == "open") {
            $status_color = "#F4325B";
        } else if ($this->_is_closed_ticket_status($data->status)) {
            $status_color = "#485ABD";
        }

        $ticket_id_short = anchor(get_uri("tickets/view/" . $data->id), "#" . $data->id, array(
            "class" => "js-selection-id ticket-hover-preview mono",
            "data-id" => $data->id,
            "data-ticket-id" => $data->id,
            "data-hover-url" => get_uri("tickets/hover_preview/" . $data->id),
            "title" => get_ticket_id($data->id)
        ));

        $client_text = $data->company_name ? $data->company_name : ($data->creator_name . " [" . app_lang("unknown_client") . "]");
        $client_link = $data->company_name ? anchor(get_uri("clients/view/" . $data->client_id), "<span class='ticket-cell-truncate d-inline-block max-w220' title='" . esc($client_text) . "'>" . esc($client_text) . "</span>") : "<span class='ticket-cell-truncate d-inline-block max-w220'>" . esc($client_text) . "</span>";
        $ticket_type = $data->ticket_type ? "<span class='badge bg-light text-dark ticket-type-mini' title='" . esc($data->ticket_type) . "'>" . esc($data->ticket_type) . "</span>" : "-";
        $created_short = "<span title='" . format_to_datetime($data->created_at) . "'>" . format_to_date($data->created_at, false) . " " . format_to_time($data->created_at, false) . "</span>";
        $requester_text = $data->requested_by_name ? $data->requested_by_name : $company_name;
        $requester = "<span class='ticket-cell-truncate d-inline-block max-w220' title='" . esc($requester_text) . "'>" . esc($requester_text) . "</span>";
        if ($data->requested_by_avatar) {
            $requester = "<span class='avatar avatar-xs mr5'><img src='" . get_avatar($data->requested_by_avatar) . "' alt='...'></span>" . $requester;
        }

        $row_data = array(
            $status_color,
            $data->id,
            $ticket_id_short,
            $title,
            $requester,
            $client_link,
            $ticket_type,
            $ticket_priority,
            $created_short,
            $ticket_status,
            $assigned_to,
            $data->created_at
        );

        foreach ($custom_fields as $field) {
            $cf_id = "cfv_" . $field->id;
            $row_data[] = $this->template->view("custom_fields/output_" . $field->field_type, array("value" => $data->$cf_id));
        }

        if ($this->login_user->user_type == "staff") {
            $edit = '<li role="presentation">' . modal_anchor(get_uri("tickets/modal_form"), "<i data-feather='edit' class='icon-16'></i> " . app_lang('edit'), array("title" => app_lang('edit'), "data-post-view" => "details", "data-post-id" => $data->id, "class" => "dropdown-item")) . '</li>';

            //show option to close/open the tickets
            $status = "";
            if ($this->_is_closed_ticket_status($data->status)) {
                $status = '<li role="presentation">' . js_anchor("<i data-feather='check-circle' class='icon-16'></i> " . app_lang('mark_as_open'), array('title' => app_lang('mark_as_open'), "class" => "dropdown-item", "data-action-url" => get_uri("tickets/save_ticket_status/$data->id/open"), "data-action" => "update")) . '</li>';
            } else {
                $status = '<li role="presentation">' . js_anchor("<i data-feather='check-circle' class='icon-16'></i> " . app_lang('mark_as_closed'), array('title' => app_lang('mark_as_closed'), "class" => "dropdown-item js-ticket-close", "data-ticket-id" => $data->id)) . '</li>';
            }

            $assign_to_me = "";
            if ($data->assigned_to === "0") {
                $assign_to_me = '<li role="presentation">' . js_anchor("<i data-feather='user' class='icon-16'></i> " . app_lang('assign_to_me'), array('title' => app_lang('assign_myself_in_this_ticket'), "data-action-url" => get_uri("tickets/assign_to_me/$data->id"), "data-action" => "update", "class" => "dropdown-item")) . '</li>';
            }


            //show the delete menu if user has access to delete the tickets
            $delete_ticket = "";
            if ($this->can_delete_tickets()) {
                $delete_ticket = '<li role="presentation">' . js_anchor("<i data-feather='x' class='icon-16'></i>" . app_lang('delete'), array('title' => app_lang('delete'), "class" => "delete dropdown-item", "data-id" => $data->id, "data-action-url" => get_uri("tickets/delete"), "data-action" => "delete-confirmation")) . '</li>';
            }

            $actions = '
                        <span class="dropdown inline-block">
                            <button class="action-option dropdown-toggle mt0 mb0" type="button" data-bs-toggle="dropdown" aria-expanded="true" data-bs-display="static">
                                <i data-feather="more-horizontal" class="icon-16"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end" role="menu">' . $edit . $status . $assign_to_me . $delete_ticket . '</ul>
                        </span>';

            $modal_view = "";
            if (!$is_mobile) {
                $modal_view =  anchor(get_uri("tickets/compact_view/" . $data->id), "<i data-feather='sidebar' class='icon-16'></i>", array("title" => "", "class" => "action-option",));
            }

            $row_data[] = $modal_view . $actions;
        }

        return $row_data;
    }

    // load ticket details view 
    function view($ticket_id = 0, $client_id = 0) {
        $this->_ensure_ticket_fields();
        validate_numeric_value($ticket_id);
        validate_numeric_value($client_id);

        if (!$ticket_id) {
            $ticket_id = $this->request->getPost('id');
        }

        $view_type = $this->request->getPost('view_type');

        if ($ticket_id) {
            $this->validate_ticket_access($ticket_id);

            $sort_as_decending = get_setting("show_recent_ticket_comments_at_the_top");

            $options = array("id" => $ticket_id);
            $options["ticket_types"] = $this->allowed_ticket_types;

            $view_data["can_create_tasks"] = false;

            $ticket_info = $this->Tickets_model->get_details($options)->getRow();

            if ($ticket_info) {
                $this->access_only_allowed_members_or_client_contact($ticket_info->client_id);

                $view_data['ticket_info'] = $ticket_info;
                $view_data['ticket_time_summary'] = $this->_get_ticket_time_summary($ticket_info->id);
                $view_data['ticket_time_logs'] = $this->_get_ticket_time_logs($ticket_info->id, 8);
                $view_data["view_type"] = $view_type;

                $view_data["show_project_reference"] = get_setting('project_reference_in_tickets');

                $view_data['custom_fields_list'] = $this->Custom_fields_model->get_combined_details("tickets", $ticket_info->id, $this->login_user->is_admin, $this->login_user->user_type)->getResult();

                $can_edit_ticket = false;
                if ($this->login_user->user_type != "client" && $this->can_access_tickets($ticket_id)) {
                    $can_edit_ticket = true;
                }
                $view_data['can_edit_ticket'] = $can_edit_ticket;

                $view_data['ticket_labels'] = make_labels_view_data($ticket_info->labels_list, false, true, "rounded-pill");

                //get labels suggestion
                $view_data['label_suggestions'] = $this->make_labels_dropdown("ticket", "");

                //get assign to dropdown
                $assign_to_options = array("status" => "active", "user_type" => "staff");
                if (get_array_value($this->login_user->permissions, "hide_team_members_list_from_dropdowns") == "1") {
                    $assign_to_options["id"] = $this->login_user->id;
                }
                $view_data['assign_to_dropdown'] = $this->Users_model->get_id_and_text_dropdown(array("first_name", "last_name"), $assign_to_options, "-", "id");

                $contacts_options = array("user_type" => "client", "client_id" => $ticket_info->client_id);
                $contacts = $this->Users_model->get_details($contacts_options)->getResult();
                $cc_contacts_dropdown = array();
                foreach ($contacts as $contact) {
                    $cc_contacts_dropdown[] = array("id" => $contact->id, "text" => $contact->first_name . " " . $contact->last_name);
                }

                $view_data['cc_contacts_dropdown'] = $cc_contacts_dropdown;
                $cc_contacts_and_emails = $ticket_info->cc_contacts_and_emails;

                $cc_contacts_list = $ticket_info->cc_contacts_list;

                if ($cc_contacts_and_emails) {
                    $cc_items = array_map('trim', explode(',', $cc_contacts_and_emails));

                    // Filter only valid email addresses that are not numeric
                    $emails = array_filter($cc_items, function ($item) {
                        return !is_numeric($item) && filter_var($item, FILTER_VALIDATE_EMAIL);
                    });

                    if (!empty($emails)) {
                        $emails_string = implode(', ', $emails);
                        $cc_contacts_list = $cc_contacts_list ? $cc_contacts_list . ', ' . $emails_string : $emails_string;
                    }
                }

                $view_data['cc_contacts_list'] = $cc_contacts_list;

                $view_data["can_create_client"] = false;
                if ($this->login_user->is_admin || (get_array_value($this->login_user->permissions, "client") == "all")) {
                    $view_data["can_create_client"] = true;
                }

                $send_status_actions = array();
                $default_open_status = $this->_get_default_open_ticket_status();
                $closed_statuses = $this->_get_closed_ticket_statuses();
                foreach ($this->_get_ticket_statuses() as $status_key) {
                    if ($status_key === $default_open_status) {
                        continue;
                    }
                    $send_status_actions[] = array(
                        "id" => $status_key,
                        "label" => $this->_get_ticket_status_label($status_key),
                        "is_closed" => in_array($status_key, $closed_statuses, true) ? 1 : 0,
                        "requires_reason" => $this->_is_status_reason_required($status_key) ? 1 : 0
                    );
                }
                $vendor_status = $this->_normalize_ticket_status_key(get_setting("ticket_vendor_status") ? get_setting("ticket_vendor_status") : "with_vendor");
                if ($vendor_status && $this->_is_allowed_ticket_status($vendor_status)) {
                    $exists_vendor_action = false;
                    foreach ($send_status_actions as $existing_action) {
                        if (get_array_value($existing_action, "id") === $vendor_status) {
                            $exists_vendor_action = true;
                            break;
                        }
                    }
                    if (!$exists_vendor_action) {
                        array_unshift($send_status_actions, array(
                            "id" => $vendor_status,
                            "label" => $this->_get_ticket_status_label($vendor_status),
                            "is_closed" => in_array($vendor_status, $closed_statuses, true) ? 1 : 0,
                            "requires_reason" => $this->_is_status_reason_required($vendor_status) ? 1 : 0
                        ));
                    }
                }
                $view_data["send_status_actions"] = $send_status_actions;
                $this->_auto_attach_ticket_checklists($ticket_info->id, $ticket_info);
                $view_data["ticket_checklist_items"] = $this->_get_ticket_checklist_items($ticket_info->id);
                $view_data["ticket_checklist_summary"] = $this->_get_ticket_checklist_summary($ticket_info->id);
                $view_data["ticket_checklist_templates"] = $this->_get_available_ticket_checklist_templates($ticket_info);
                $view_data["approvals"] = $this->_get_ticket_approvals($ticket_info->id);
                $view_data["approvers_dropdown"] = $this->_get_client_requester_approver_dropdown((int) $ticket_info->client_id, (int) ($ticket_info->requested_by ?? 0));

                $status_dropdown = array(
                );
                foreach ($this->_get_ticket_statuses() as $status_key) {
                    $status_dropdown[] = array("id" => $status_key, "text" => $this->_get_ticket_status_label($status_key));
                }
                if (!count($status_dropdown)) {
                    $status_dropdown[] = array("id" => "open", "text" => app_lang("open"));
                    $status_dropdown[] = array("id" => "closed", "text" => app_lang("closed"));
                }

                $view_data['status_dropdown'] = $status_dropdown;

                //Don't load all data if view type is ticket meta
                if ($view_type != "ticket_meta") {

                    //For project related tickets, check task cration permission for the project
                    if ($ticket_info->project_id) {
                        $this->init_project_permission_checker($ticket_info->project_id);
                        $view_data["can_create_tasks"] = true; //since the user has permission to manage the tickets.
                    }

                    $comments_options = array(
                        "ticket_id" => $ticket_id,
                        "sort_as_decending" => $sort_as_decending,
                        "login_user_id" => $this->login_user->id
                    );

                    if ($this->login_user->user_type === "client") {
                        $comments_options["is_note"] = 0;
                    }

                    $view_data["sort_as_decending"] = $sort_as_decending;

                    $view_data['comments'] = $this->Ticket_comments_model->get_details($comments_options)->getResult();
                    $view_data['pinned_comments'] = $this->Pin_comments_model->get_details(array("ticket_id" => $ticket_id, "pinned_by" => $this->login_user->id))->getResult();

                    $view_data["custom_field_headers_of_task"] = $this->Custom_fields_model->get_custom_field_headers_for_table("tasks", $this->login_user->is_admin, $this->login_user->user_type);
                }

                if ($view_type == "modal_view") {
                    return $this->template->view("tickets/view", $view_data);
                } else if ($view_type == "compact_view") {
                    $view_data['selected_client_id'] = $client_id;

                    echo json_encode(array(
                        "success" => true,
                        "content" => $this->template->view("tickets/view",  $view_data)
                    ));
                } else if ($view_type == "inline_view") {
                    return $this->template->view("tickets/view", $view_data);
                } else if ($view_type == "ticket_meta") {

                    echo json_encode(array(
                        "success" => true,
                        "top_bar" => $this->template->view("tickets/top_bar",  $view_data),
                        "ticket_info" => $this->template->view("tickets/ticket_info",  $view_data),
                        "client_info" => $this->template->view("tickets/ticket_client_info",  $view_data),
                    ));
                } else {
                    return $this->template->rander("tickets/view", $view_data);
                }
            } else {
                show_404();
            }
        }
    }

    //delete ticket and sub comments

    function delete() {

        if (!$this->can_delete_tickets()) {
            app_redirect("forbidden");
        }

        $id = $this->request->getPost('id');
        $this->validate_ticket_access($id);

        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        if ($this->Tickets_model->delete_ticket_and_sub_items($id)) {
            echo json_encode(array("success" => true, 'message' => app_lang('record_deleted')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('record_cannot_be_deleted')));
        }
    }

    function save_comment() {

        $this->validate_submitted_data(array(
            "ticket_id" => "required|numeric"
        ));

        $ticket_id = $this->request->getPost('ticket_id');
        $description = decode_ajax_post_data($this->request->getPost('description'));
        $now = get_current_utc_time();
        $this->validate_ticket_access($ticket_id);
        $requested_send_status = $this->_normalize_ticket_status_key($this->request->getPost('send_ticket_status'));
        $requested_send_close_code = trim((string) $this->request->getPost('send_close_code'));
        $requested_send_status_reason = trim((string) $this->request->getPost('send_status_reason'));

        $target_path = get_setting("timeline_file_path");
        $files_data = move_files_from_temp_dir_to_permanent_dir($target_path, "ticket");
        $is_note = $this->request->getPost('is_note');
        $attachment_type = trim((string) $this->request->getPost('attachment_type'));
        $allowed_attachment_types = array("general", "evidence", "log", "screenshot", "document", "other");
        if (!in_array($attachment_type, $allowed_attachment_types, true)) {
            $attachment_type = "general";
        }

        if (!$is_note && $this->login_user->user_type === "staff" && $requested_send_status) {
            if (!$this->_is_allowed_ticket_status($requested_send_status)) {
                echo json_encode(array("success" => false, "message" => "Invalid send status."));
                exit();
            }
            $ticket_for_status_change = $this->Tickets_model->get_one($ticket_id);
            if (!$this->_has_complete_triage($ticket_for_status_change)) {
                echo json_encode(array("success" => false, "message" => "Complete triage Level 1/2/3 before changing ticket status."));
                exit();
            }
            if ($this->_is_workforce_lifecycle_path($ticket_for_status_change->triage_l1 ?? "", $ticket_for_status_change->triage_l2 ?? "") && !$this->_has_complete_workflow_fields($ticket_for_status_change)) {
                echo json_encode(array("success" => false, "message" => "Complete onboarding/offboarding workflow fields before changing ticket status."));
                exit();
            }
            if (!$this->_is_status_transition_allowed($ticket_for_status_change, $requested_send_status)) {
                echo json_encode(array("success" => false, "message" => "This status is not allowed for the ticket triage path."));
                exit();
            }
            if ($this->_is_closed_ticket_status($ticket_for_status_change->status ?? "") && $requested_send_status === "open") {
                if (!trim((string) $this->request->getPost("reopen_reason"))) {
                    echo json_encode(array("success" => false, "message" => "Reopen reason is required."));
                    exit();
                }
            }
            if ($this->_is_closed_ticket_status($requested_send_status) && !$this->_is_valid_close_code($requested_send_close_code)) {
                echo json_encode(array("success" => false, "message" => "Close code is required when using Send & Close."));
                exit();
            }
            if ($this->_is_closed_ticket_status($requested_send_status) && $this->_has_pending_required_ticket_checklists($ticket_id)) {
                echo json_encode(array("success" => false, "message" => "Complete required checklist items before closing this ticket."));
                exit();
            }
            if ($this->_is_closed_ticket_status($requested_send_status) && $this->_requires_quality_gate((int) ($ticket_for_status_change->ticket_type_id ?? 0)) && !$this->_has_quality_gate_fields($ticket_for_status_change)) {
                echo json_encode(array("success" => false, "message" => "Root cause, fix and prevention are required before closing this ticket."));
                exit();
            }
            if ($this->_is_closed_ticket_status($requested_send_status) && $this->_requires_approval((int) ($ticket_for_status_change->ticket_type_id ?? 0)) && !$this->_has_approved_ticket_approval($ticket_id)) {
                echo json_encode(array("success" => false, "message" => "Approval is required before closing this ticket."));
                exit();
            }
            if ($this->_is_status_reason_required($requested_send_status) && !$requested_send_status_reason) {
                echo json_encode(array("success" => false, "message" => "Status reason is required for this send action."));
                exit();
            }
        }

        $comment_data = array(
            "description" => $description,
            "ticket_id" => $ticket_id,
            "created_by" => $this->login_user->id,
            "created_at" => $now,
            "files" => $files_data,
            "is_note" => $is_note ? $is_note : 0,
            "source" => "web",
            "attachment_type" => $attachment_type
        );


        $comment_data = clean_data($comment_data);
        $comment_data["files"] = $files_data; //don't clean serialized data

        if (!$description && $files_data == "a:0:{}") {
            echo json_encode(array("success" => true, 'validation_error' => true, 'message' => app_lang("empty_comment_cannot_be_saved")));
            exit();
        }

        $comment_id = $this->Ticket_comments_model->ci_save($comment_data);
        if ($comment_id) {

            //update ticket status and last activity if it's not a note
            if (!$is_note) {
                $ticket_before_update = $this->Tickets_model->get_one($ticket_id);
                $previous_status = $ticket_before_update ? $ticket_before_update->status : "";
                if ($this->login_user->user_type === "client") {
                    $client_reply_status = $this->_is_allowed_ticket_status("client_replied") ? "client_replied" : $this->_get_default_open_ticket_status();
                    $ticket_data = array(
                        "status" => $client_reply_status,
                        "last_activity_at" => $now,
                        "client_last_activity_at" => $now
                    );
                } else {
                    $next_staff_status = $this->_get_default_open_ticket_status();
                    if ($requested_send_status && $this->_is_allowed_ticket_status($requested_send_status)) {
                        $next_staff_status = $requested_send_status;
                    }
                    $ticket_data = array(
                        "status" => $next_staff_status,
                        "last_activity_at" => $now
                    );
                    if ($requested_send_status) {
                        $ticket_data["status_reason"] = $requested_send_status_reason ? $requested_send_status_reason : null;
                    }
                    if (($previous_status ?? "") && $this->_is_closed_ticket_status($previous_status) && $next_staff_status === "open") {
                        $ticket_data["reopen_reason"] = trim((string) $this->request->getPost("reopen_reason"));
                    }

                    // Record first staff response time for SLA tracking
                    $current_ticket = $ticket_before_update;
                    if ($current_ticket && !$current_ticket->first_response_at) {
                        $ticket_data['first_response_at'] = $now;
                    }

                    if ($this->_is_closed_ticket_status($next_staff_status)) {
                        $ticket_data["close_code"] = $requested_send_close_code ? $requested_send_close_code : "resolved";
                        $ticket_data["closed_at"] = $now;
                        if ($current_ticket && $current_ticket->sla_resolution_due && strtotime($now) > strtotime($current_ticket->sla_resolution_due)) {
                            $ticket_data["sla_resolution_breached"] = 1;
                        }
                    } else {
                        $ticket_data["closed_at"] = null;
                    }
                }

                $ticket_data = clean_data($ticket_data);

                $this->Tickets_model->ci_save($ticket_data, $ticket_id);
                $this->_apply_sla_pause_resume($ticket_id, (string) $previous_status, (string) get_array_value($ticket_data, "status"), $now);

                if ($this->login_user->user_type === "staff") {
                    $new_status = get_array_value($ticket_data, "status");
                    if ($new_status && $new_status !== $previous_status) {
                        if ($new_status === "open") {
                            log_notification("ticket_reopened", array("ticket_id" => $ticket_id));
                        } else if ($this->_is_closed_ticket_status($new_status)) {
                            log_notification("ticket_closed", array("ticket_id" => $ticket_id));
                        }
                    }
                }
            }

            $comments_options = array("id" => $comment_id, "login_user_id" => $this->login_user->id);
            $view_data['comment'] = $this->Ticket_comments_model->get_details($comments_options)->getRow();
            $comment_view = $this->template->view("tickets/comment_row", $view_data);
            echo json_encode(array("success" => true, "data" => $comment_view, 'message' => app_lang('comment_submited')));

            if (!$is_note) {
                log_notification("ticket_commented", array("ticket_id" => $ticket_id, "ticket_comment_id" => $comment_id));
            }
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    function save_ticket_status($ticket_id = 0, $status = "closed") {
        $this->_ensure_ticket_fields();
        validate_numeric_value($ticket_id);
        $status = $this->_normalize_ticket_status_key($status);
        if (!$this->_is_allowed_ticket_status($status)) {
            echo json_encode(array("success" => false, "message" => "Invalid ticket status."));
            return;
        }
        if ($ticket_id) {
            $this->validate_ticket_access($ticket_id);
            $ticket = $this->Tickets_model->get_one($ticket_id);
            if (!$this->_has_complete_triage($ticket)) {
                echo json_encode(array("success" => false, "message" => "Complete triage Level 1/2/3 before changing ticket status."));
                return;
            }
            if ($this->_is_workforce_lifecycle_path($ticket->triage_l1 ?? "", $ticket->triage_l2 ?? "") && !$this->_has_complete_workflow_fields($ticket)) {
                echo json_encode(array("success" => false, "message" => "Complete onboarding/offboarding workflow fields before changing ticket status."));
                return;
            }
            if (!$this->_is_status_transition_allowed($ticket, $status)) {
                echo json_encode(array("success" => false, "message" => "This status is not allowed for the ticket triage path."));
                return;
            }
            $data = array(
                "status" => $status
            );
            if ($this->_is_closed_ticket_status((string) ($ticket->status ?? "")) && $status === "open") {
                $reopen_reason = trim((string) $this->request->getPost("reopen_reason"));
                if (!$reopen_reason) {
                    echo json_encode(array("success" => false, "message" => "Reopen reason is required."));
                    return;
                }
                $data["reopen_reason"] = $reopen_reason;
            }
            $old_status = (string) $ticket->status;
            $status_reason = trim((string) $this->request->getPost("status_reason"));

            if ($this->_is_status_reason_required($status) && !$status_reason) {
                echo json_encode(array("success" => false, "message" => "Status reason is required for this status."));
                return;
            }
            if ($status_reason) {
                $data["status_reason"] = $status_reason;
            } else if (!$this->_is_status_reason_required($status)) {
                $data["status_reason"] = null;
            }

            if ($this->_is_closed_ticket_status($status)) {
                $close_code = trim((string) $this->request->getPost("close_code"));
                if (!$this->_is_valid_close_code($close_code)) {
                    echo json_encode(array("success" => false, "message" => "Close code is required before closing a ticket."));
                    return;
                }
                if ($this->_has_pending_required_ticket_checklists($ticket_id)) {
                    echo json_encode(array("success" => false, "message" => "Complete required checklist items before closing this ticket."));
                    return;
                }
                if ($this->_requires_quality_gate((int) ($ticket->ticket_type_id ?? 0)) && !$this->_has_quality_gate_fields($ticket)) {
                    echo json_encode(array("success" => false, "message" => "Root cause, fix and prevention are required before closing this ticket."));
                    return;
                }
                if ($this->_requires_approval((int) ($ticket->ticket_type_id ?? 0)) && !$this->_has_approved_ticket_approval($ticket_id)) {
                    echo json_encode(array("success" => false, "message" => "Approval is required before closing this ticket."));
                    return;
                }
                $data["close_code"] = $close_code;
            }

            $save_id = $this->Tickets_model->ci_save($data, $ticket_id);
            if ($save_id) {
                $this->_apply_sla_pause_resume($ticket_id, $old_status, $status, get_current_utc_time());
                if ($status == "open") {
                    log_notification("ticket_reopened", array("ticket_id" => $ticket_id));
                } else if ($this->_is_closed_ticket_status($status)) {
                    log_notification("ticket_closed", array("ticket_id" => $ticket_id));

                    //save closing time
                    $closed_data = array("closed_at" => get_current_utc_time());
                    $this->Tickets_model->ci_save($closed_data, $ticket_id);
                }

                echo json_encode(array("success" => true, "id" => $ticket_id, "message" => ($this->_is_closed_ticket_status($status)) ? app_lang('ticket_closed') : app_lang('ticket_reopened')));
            } else {
                echo json_encode(array("success" => false, app_lang('error_occurred')));
            }
        }
    }

    function ticket_checklists_panel($ticket_id = 0) {
        $this->_ensure_ticket_fields();
        validate_numeric_value($ticket_id);
        $this->validate_ticket_access($ticket_id);

        $ticket_info = $this->Tickets_model->get_one($ticket_id);
        if (!$ticket_info || !$ticket_info->id) {
            echo "<div class='text-danger p10'>Ticket not found.</div>";
            return;
        }

        $this->_auto_attach_ticket_checklists($ticket_id, $ticket_info);

        $view_data = array(
            "ticket_info" => $ticket_info,
            "ticket_checklist_items" => $this->_get_ticket_checklist_items($ticket_id),
            "ticket_checklist_summary" => $this->_get_ticket_checklist_summary($ticket_id),
            "ticket_checklist_templates" => $this->_get_available_ticket_checklist_templates($ticket_info),
            "login_user" => $this->login_user
        );
        return $this->template->view("tickets/checklists", $view_data);
    }

    function add_ticket_checklist_template() {
        $this->_ensure_ticket_fields();
        $this->access_only_allowed_members();
        $ticket_id = (int) $this->request->getPost("ticket_id");
        $template_id = (int) $this->request->getPost("template_id");
        validate_numeric_value($ticket_id);
        validate_numeric_value($template_id);
        $this->validate_ticket_access($ticket_id);

        if (!$template_id) {
            echo json_encode(array("success" => false, "message" => "Select a checklist template."));
            return;
        }

        $added = $this->_apply_ticket_checklist_template($ticket_id, $template_id, true);
        if (!$added) {
            echo json_encode(array("success" => false, "message" => "Template is already applied or has no items."));
            return;
        }

        echo json_encode(array(
            "success" => true,
            "message" => "Checklist template applied.",
            "panel" => $this->ticket_checklists_panel($ticket_id)
        ));
    }

    function add_ticket_checklist_item() {
        $this->_ensure_ticket_fields();
        $this->access_only_allowed_members();
        $ticket_id = (int) $this->request->getPost("ticket_id");
        $title = trim((string) $this->request->getPost("title"));
        $is_required = (int) $this->request->getPost("is_required") === 1 ? 1 : 0;
        validate_numeric_value($ticket_id);
        $this->validate_ticket_access($ticket_id);

        if (!$title) {
            echo json_encode(array("success" => false, "message" => "Checklist title is required."));
            return;
        }

        $db = db_connect();
        $items_table = $db->prefixTable("ticket_checklist_items");
        $row = $db->query("SELECT COALESCE(MAX(sort), 0) AS max_sort FROM $items_table WHERE deleted=0 AND ticket_id=?", array($ticket_id))->getRow();
        $sort = ((int) ($row->max_sort ?? 0)) + 10;

        $db->table($items_table)->insert(array(
            "ticket_id" => $ticket_id,
            "template_id" => 0,
            "title" => $title,
            "is_required" => $is_required,
            "is_checked" => 0,
            "sort" => $sort,
            "created_at" => get_current_utc_time()
        ));

        echo json_encode(array(
            "success" => true,
            "message" => "Checklist item added.",
            "panel" => $this->ticket_checklists_panel($ticket_id)
        ));
    }

    function toggle_ticket_checklist_item($item_id = 0) {
        $this->_ensure_ticket_fields();
        $this->access_only_allowed_members();
        validate_numeric_value($item_id);

        $db = db_connect();
        $items_table = $db->prefixTable("ticket_checklist_items");
        $item = $db->query("SELECT * FROM $items_table WHERE id=? AND deleted=0 LIMIT 1", array($item_id))->getRow();
        if (!$item) {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            return;
        }
        $this->validate_ticket_access((int) $item->ticket_id);

        $next_value = (int) $this->request->getPost("value") === 1 ? 1 : 0;
        $data = array(
            "is_checked" => $next_value,
            "completed_by" => $next_value ? $this->login_user->id : 0,
            "completed_at" => $next_value ? get_current_utc_time() : null
        );
        $db->table($items_table)->where("id", $item_id)->update($data);

        echo json_encode(array(
            "success" => true,
            "message" => "Checklist updated.",
            "panel" => $this->ticket_checklists_panel((int) $item->ticket_id)
        ));
    }

    function delete_ticket_checklist_item($item_id = 0) {
        $this->_ensure_ticket_fields();
        $this->access_only_allowed_members();
        validate_numeric_value($item_id);

        $db = db_connect();
        $items_table = $db->prefixTable("ticket_checklist_items");
        $item = $db->query("SELECT * FROM $items_table WHERE id=? AND deleted=0 LIMIT 1", array($item_id))->getRow();
        if (!$item) {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            return;
        }
        $this->validate_ticket_access((int) $item->ticket_id);
        $db->table($items_table)->where("id", $item_id)->update(array("deleted" => 1));

        echo json_encode(array(
            "success" => true,
            "message" => "Checklist item deleted.",
            "panel" => $this->ticket_checklists_panel((int) $item->ticket_id)
        ));
    }

    function ticket_timer_start($ticket_id = 0) {
        $this->_ensure_ticket_fields();
        $this->access_only_allowed_members();
        validate_numeric_value($ticket_id);
        $this->validate_ticket_access($ticket_id);

        $db = db_connect();
        $table = $db->prefixTable("ticket_time_logs");
        $active_any = $db->query("SELECT id, user_id FROM $table WHERE deleted=0 AND ticket_id=? AND ended_at IS NULL LIMIT 1", array($ticket_id))->getRow();
        if ($active_any && (int) $active_any->user_id !== (int) $this->login_user->id) {
            echo json_encode(array("success" => false, "message" => "Timer is already running for this ticket by another team member."));
            return;
        }
        $active = $db->query("SELECT id FROM $table WHERE deleted=0 AND ticket_id=? AND user_id=? AND ended_at IS NULL LIMIT 1", array($ticket_id, $this->login_user->id))->getRow();
        if (!$active) {
            $db->table($table)->insert(array(
                "ticket_id" => $ticket_id,
                "user_id" => $this->login_user->id,
                "started_at" => get_current_utc_time(),
                "entry_type" => "timer",
                "created_at" => get_current_utc_time(),
                "deleted" => 0
            ));
        }

        echo json_encode(array("success" => true, "message" => "Timer started."));
    }

    function ticket_timer_stop($ticket_id = 0) {
        $this->_ensure_ticket_fields();
        $this->access_only_allowed_members();
        validate_numeric_value($ticket_id);
        $this->validate_ticket_access($ticket_id);

        $db = db_connect();
        $table = $db->prefixTable("ticket_time_logs");
        $active = $db->query("SELECT id, started_at FROM $table WHERE deleted=0 AND ticket_id=? AND user_id=? AND ended_at IS NULL ORDER BY id DESC LIMIT 1", array($ticket_id, $this->login_user->id))->getRow();
        if (!$active) {
            echo json_encode(array("success" => false, "message" => "No active timer found."));
            return;
        }

        $end = get_current_utc_time();
        $duration = max(0, strtotime($end) - strtotime($active->started_at));
        $db->table($table)->where("id", $active->id)->update(array(
            "ended_at" => $end,
            "duration_seconds" => $duration
        ));

        echo json_encode(array("success" => true, "message" => "Timer stopped."));
    }

    function ticket_time_add_manual($ticket_id = 0) {
        $this->_ensure_ticket_fields();
        $this->access_only_allowed_members();
        validate_numeric_value($ticket_id);
        $this->validate_ticket_access($ticket_id);

        $minutes = (int) $this->request->getPost("minutes");
        $note = trim((string) $this->request->getPost("note"));
        if ($minutes < 1 || $minutes > 1440) {
            echo json_encode(array("success" => false, "message" => "Enter minutes between 1 and 1440."));
            return;
        }

        $db = db_connect();
        $table = $db->prefixTable("ticket_time_logs");
        $end = get_current_utc_time();
        $duration_seconds = $minutes * 60;
        $start = date("Y-m-d H:i:s", strtotime($end) - $duration_seconds);

        $db->table($table)->insert(array(
            "ticket_id" => $ticket_id,
            "user_id" => $this->login_user->id,
            "started_at" => $start,
            "ended_at" => $end,
            "duration_seconds" => $duration_seconds,
            "entry_type" => "manual",
            "note" => $note ? $note : null,
            "created_at" => get_current_utc_time(),
            "deleted" => 0
        ));

        echo json_encode(array("success" => true, "message" => "Manual time entry saved."));
    }

    function approvals_panel($ticket_id = 0) {
        $this->_ensure_ticket_fields();
        validate_numeric_value($ticket_id);
        $this->validate_ticket_access($ticket_id);
        $ticket = $this->Tickets_model->get_one($ticket_id);
        return $this->template->view("tickets/approvals", array(
            "ticket_info" => $ticket,
            "approvals" => $this->_get_ticket_approvals($ticket_id),
            "approvers_dropdown" => $this->_get_client_requester_approver_dropdown((int) ($ticket->client_id ?? 0), (int) ($ticket->requested_by ?? 0)),
            "login_user" => $this->login_user
        ));
    }

    function request_approval($ticket_id = 0) {
        $this->_ensure_ticket_fields();
        $this->access_only_allowed_members();
        validate_numeric_value($ticket_id);
        $this->validate_ticket_access($ticket_id);

        $approver_id = (int) $this->request->getPost("approver_id");
        $request_note = trim((string) $this->request->getPost("request_note"));
        if ($approver_id < 1) {
            echo json_encode(array("success" => false, "message" => "Select an approver."));
            return;
        }
        $ticket = $this->Tickets_model->get_one($ticket_id);
        if (!$ticket || !(int) ($ticket->id ?? 0)) {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            return;
        }
        if (!$this->_is_valid_client_requester_approver((int) ($ticket->client_id ?? 0), $approver_id, (int) ($ticket->requested_by ?? 0))) {
            echo json_encode(array("success" => false, "message" => "Approver must be another active requester from this client."));
            return;
        }

        $db = db_connect();
        $table = $db->prefixTable("ticket_approvals");
        $existing = $db->query("SELECT id FROM $table WHERE deleted=0 AND ticket_id=? AND approver_id=? AND status='pending' LIMIT 1", array($ticket_id, $approver_id))->getRow();
        if ($existing && $existing->id) {
            echo json_encode(array("success" => false, "message" => "Pending approval already exists for this approver."));
            return;
        }

        $db->table($table)->insert(array(
            "ticket_id" => $ticket_id,
            "requested_by" => $this->login_user->id,
            "approver_id" => $approver_id,
            "status" => "pending",
            "request_note" => $request_note ? $request_note : null,
            "requested_at" => get_current_utc_time(),
            "created_at" => get_current_utc_time(),
            "deleted" => 0
        ));

        echo json_encode(array(
            "success" => true,
            "message" => "Approval requested.",
            "panel" => $this->approvals_panel($ticket_id)
        ));
    }

    function decide_approval($approval_id = 0) {
        $this->_ensure_ticket_fields();
        validate_numeric_value($approval_id);

        $decision = trim((string) $this->request->getPost("decision"));
        $decision_note = trim((string) $this->request->getPost("decision_note"));
        if (!in_array($decision, array("approved", "rejected"), true)) {
            echo json_encode(array("success" => false, "message" => "Invalid decision."));
            return;
        }

        $db = db_connect();
        $table = $db->prefixTable("ticket_approvals");
        $approval = $db->query("SELECT * FROM $table WHERE id=? AND deleted=0 LIMIT 1", array($approval_id))->getRow();
        if (!$approval) {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            return;
        }

        $this->validate_ticket_access((int) $approval->ticket_id);
        $ticket = $this->Tickets_model->get_one((int) $approval->ticket_id);
        if (!$ticket || !(int) ($ticket->id ?? 0)) {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            return;
        }
        if (!$this->_is_valid_client_requester_approver((int) ($ticket->client_id ?? 0), (int) $approval->approver_id, (int) ($ticket->requested_by ?? 0))) {
            echo json_encode(array("success" => false, "message" => "Approval requester is no longer valid for this client."));
            return;
        }
        if (!$this->login_user->is_admin && (int) $approval->approver_id !== (int) $this->login_user->id) {
            echo json_encode(array("success" => false, "message" => "Only the approver can decide this request."));
            return;
        }

        $db->table($table)->where("id", $approval_id)->update(array(
            "status" => $decision,
            "decision_note" => $decision_note ? $decision_note : null,
            "decided_by" => $this->login_user->id,
            "decided_at" => get_current_utc_time()
        ));

        echo json_encode(array(
            "success" => true,
            "message" => "Approval " . $decision . ".",
            "panel" => $this->approvals_panel((int) $approval->ticket_id)
        ));
    }

    /* download files by zip */

    function download_comment_files($id) {
        validate_numeric_value($id);
        $files = $this->Ticket_comments_model->get_one($id)->files;
        return $this->download_app_files(get_setting("timeline_file_path"), $files);
    }

    function assign_to_me($ticket_id = 0) {
        if ($ticket_id) {
            validate_numeric_value($ticket_id);

            $this->validate_ticket_access($ticket_id);
            $ticket = $this->Tickets_model->get_one($ticket_id);
            if (!$this->_has_complete_triage($ticket)) {
                echo json_encode(array("success" => false, "message" => "Complete triage Level 1/2/3 before assignment."));
                return;
            }
            if ($this->_is_workforce_lifecycle_path($ticket->triage_l1 ?? "", $ticket->triage_l2 ?? "") && !$this->_has_complete_workflow_fields($ticket)) {
                echo json_encode(array("success" => false, "message" => "Complete onboarding/offboarding workflow fields before assignment."));
                return;
            }

            $data = array(
                "assigned_to" => $this->login_user->id
            );

            $save_id = $this->Tickets_model->ci_save($data, $ticket_id);
            if ($save_id) {
                echo json_encode(array("success" => true, "data" => $this->_row_data($ticket_id), "id" => $ticket_id, "message" => app_lang("record_saved")));
            } else {
                echo json_encode(array("success" => false, app_lang('error_occurred')));
            }
        }
    }

    //load the ticket templates view of ticket template list
    function ticket_templates() {
        $this->access_only_team_members();
        return $this->template->rander("tickets/templates/index");
    }

    private function can_view_ticket_template($id = 0) {
        if ($id) {
            $template_info = $this->Ticket_templates_model->get_one($id);
            if ($template_info->private && $template_info->created_by !== $this->login_user->id) {
                app_redirect("forbidden");
            }
        }
    }

    private function can_edit_ticket_template($id = 0) {
        if ($id) {
            $template_info = $this->Ticket_templates_model->get_one($id);
            //admin could modify all public templates
            //team member could modify only own templates
            if ($this->login_user->is_admin && (!$template_info->private || $template_info->created_by !== $this->login_user->id)) {
                return true;
            } else if ($template_info->created_by == $this->login_user->id) {
                return true;
            } else {
                app_redirect("forbidden");
            }
        }
    }

    //add or edit form of ticket template form
    function ticket_template_modal_form() {
        $this->access_only_team_members();
        $where = array();
        if ($this->login_user->user_type === "staff" && $this->access_type !== "all" && $this->access_type !== "assigned_only") {
            $where = array("where_in" => array("id" => $this->allowed_ticket_types));
        }

        $view_data['ticket_types_dropdown'] = array("" => "-") + $this->Ticket_types_model->get_dropdown_list(array("title"), "id", $where);

        $this->validate_submitted_data(array(
            "id" => "numeric"
        ));

        $id = $this->request->getPost('id');
        $this->can_edit_ticket_template($id);

        $view_data['model_info'] = $this->Ticket_templates_model->get_one($id);

        return $this->template->view('tickets/templates/modal_form', $view_data);
    }

    // add a new ticket template
    function save_ticket_template() {
        $this->access_only_team_members();
        $this->validate_submitted_data(array(
            "id" => "numeric",
            "title" => "required",
            "description" => "required"
        ));

        $id = $this->request->getPost('id');
        $this->can_edit_ticket_template($id);

        $private = $this->request->getPost('private');

        if (is_null($private)) {
            $private = "";
        }

        $now = get_current_utc_time();

        $ticket_template_data = array(
            "title" => $this->request->getPost('title'),
            "description" => $this->request->getPost('description'),
            "ticket_type_id" => $this->request->getPost('ticket_type_id') ? $this->request->getPost('ticket_type_id') : 0,
            "private" => $private
        );

        if (!$id) {
            $ticket_template_data["created_by"] = $this->login_user->id;
            $ticket_template_data["created_at"] = $now;
        }

        $save_id = $this->Ticket_templates_model->ci_save($ticket_template_data, $id);

        if ($save_id) {
            echo json_encode(array("success" => true, 'id' => $save_id, "data" => $this->_row_data_for_ticket_templates($save_id), 'message' => app_lang('record_saved')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    function delete_ticket_template() {
        $id = $this->request->getPost('id');
        $this->can_edit_ticket_template($id);

        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        if ($this->Ticket_templates_model->delete($id)) {
            echo json_encode(array("success" => true, 'message' => app_lang('record_deleted')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('record_cannot_be_deleted')));
        }
    }

    function ticket_template_list_data($view_type = "", $ticket_type_id = 0) {
        validate_numeric_value($ticket_type_id);
        $options = array("created_by" => $this->login_user->id, "ticket_type_id" => $ticket_type_id);
        if ($this->login_user->user_type === "staff" && $this->access_type !== "all" && $this->access_type !== "assigned_only") {
            $options["allowed_ticket_types"] = $this->allowed_ticket_types;
        }

        $list_data = $this->Ticket_templates_model->get_details($options)->getResult();

        $result = array();
        foreach ($list_data as $data) {
            $result[] = $this->_make_row_for_ticket_templates($data, $view_type);
        }

        echo json_encode(array("data" => $result));
    }

    // return a row of ticket template table 
    private function _row_data_for_ticket_templates($id) {
        $options = array(
            "id" => $id
        );

        $data = $this->Ticket_templates_model->get_details($options)->getRow();
        return $this->_make_row_for_ticket_templates($data);
    }

    private function _make_row_for_ticket_templates($data, $view_type = "") {

        if ($view_type == "modal") {
            $title = $data->title;
            $ticket_type = "";
        } else {
            $title = modal_anchor(get_uri("tickets/ticket_template_view/" . $data->id), $data->title, array("class" => "edit", "title" => app_lang('ticket_template'), "data-post-id" => $data->id));
            $ticket_type = $data->ticket_type ? $data->ticket_type : "-";
        }

        $private = "";
        if ($data->private) {
            $private = app_lang("yes");
        } else {
            $private = app_lang("no");
        }

        //only creator and admin can edit/delete templates
        $actions = modal_anchor(get_uri("tickets/ticket_template_view/" . $data->id), "<i data-feather='cloud-lightning' class='icon-16'></i>", array("class" => "edit", "title" => app_lang('template_details'), "data-modal-title" => app_lang('template'), "data-post-id" => $data->id));
        if ($data->created_by == $this->login_user->id || $this->login_user->is_admin) {
            $actions = modal_anchor(get_uri("tickets/ticket_template_modal_form"), "<i data-feather='edit' class='icon-16'></i>", array("class" => "edit", "title" => app_lang('edit_template'), "data-post-id" => $data->id))
                . js_anchor("<i data-feather='x' class='icon-16'></i>", array('title' => app_lang('delete'), "class" => "delete", "data-id" => $data->id, "data-action-url" => get_uri("tickets/delete_ticket_template"), "data-action" => "delete-confirmation"));
        }

        if ($view_type == "modal") {
            return array(
                "<div class='media-body template-row'>
                        <div class='truncate-ellipsis'>
                            <strong class='truncate-ellipsis'><span>$title</span></strong>
                        </div>
                        <div class='truncate-ellipsis js-description'><span>$data->description</span></div>
                    </div></div>"
            );
        } else {
            return array(
                "<div class='truncate-ellipsis'><span>$title</span></div>",
                "<div class='truncate-ellipsis js-description'><span>$data->description</span></div>",
                $ticket_type,
                $private,
                $actions
            );
        }
    }

    function ticket_template_view($id) {
        validate_numeric_value($id);
        $this->can_view_ticket_template($id);
        $view_data['model_info'] = $this->Ticket_templates_model->get_one($id);

        return $this->template->view('tickets/templates/view', $view_data);
    }

    //show a modal to choose a template for comment a ticket
    function insert_template_modal_form() {
        $this->access_only_team_members();
        $view_data['ticket_type_id'] = $this->request->getPost('ticket_type_id');

        return $this->template->view("tickets/templates/insert_template_modal_form", $view_data);
    }

    //add client when there has unknown client
    function add_client_modal_form($ticket_id = 0) {
        if ($ticket_id) {
            validate_numeric_value($ticket_id);
            $this->access_only_allowed_members();

            $dropdown_list = new Dropdown_list($this);
            $view_data['clients_dropdown'] = $dropdown_list->get_clients_id_and_text_dropdown(array("blank_option_text"));

            $view_data['ticket_id'] = $ticket_id;

            return $this->template->view("tickets/add_client_modal_form", $view_data);
        }
    }

    function checklist_templates() {
        $this->_ensure_ticket_fields();
        $this->access_only_admin_or_settings_admin();
        return $this->template->view("tickets/checklist_templates/index");
    }

    function checklist_template_list_data() {
        $this->_ensure_ticket_fields();
        $this->access_only_admin_or_settings_admin();
        $db = db_connect();
        $table = $db->prefixTable("ticket_checklist_templates");
        $rows = $db->query("SELECT * FROM $table WHERE deleted=0 ORDER BY sort ASC, id DESC")->getResult();
        $result = array();
        foreach ($rows as $row) {
            $triage = trim((string) $row->triage_l1 . " / " . (string) $row->triage_l2 . " / " . (string) $row->triage_l3, " /");
            $result[] = array(
                esc($row->title),
                $triage ? esc($triage) : "-",
                esc($row->trigger_keywords ? $row->trigger_keywords : "-"),
                ((int) $row->mandatory_on_close === 1 ? "<span class='badge bg-danger'>Required on close</span>" : "<span class='badge bg-secondary'>Optional</span>"),
                modal_anchor(get_uri("tickets/checklist_template_modal_form"), "<i data-feather='edit' class='icon-16'></i>", array("class" => "edit", "title" => "Edit checklist template", "data-post-id" => $row->id))
                    . js_anchor("<i data-feather='x' class='icon-16'></i>", array("class" => "delete", "title" => app_lang("delete"), "data-id" => $row->id, "data-action-url" => get_uri("tickets/delete_checklist_template"), "data-action" => "delete"))
            );
        }
        echo json_encode(array("data" => $result));
    }

    function checklist_template_modal_form() {
        $this->_ensure_ticket_fields();
        $this->access_only_admin_or_settings_admin();
        $id = (int) $this->request->getPost("id");
        $db = db_connect();
        $template_table = $db->prefixTable("ticket_checklist_templates");
        $item_table = $db->prefixTable("ticket_checklist_template_items");

        $template = null;
        $items = array();
        if ($id > 0) {
            $template = $db->query("SELECT * FROM $template_table WHERE id=? AND deleted=0 LIMIT 1", array($id))->getRow();
            if ($template) {
                $items = $db->query("SELECT title FROM $item_table WHERE template_id=? AND deleted=0 ORDER BY sort ASC, id ASC", array($id))->getResult();
            }
        }

        return $this->template->view("tickets/checklist_templates/modal_form", array(
            "model_info" => $template,
            "template_items" => $items
        ));
    }

    function save_checklist_template() {
        $this->_ensure_ticket_fields();
        $this->access_only_admin_or_settings_admin();

        $id = (int) $this->request->getPost("id");
        $title = trim((string) $this->request->getPost("title"));
        if (!$title) {
            echo json_encode(array("success" => false, "message" => app_lang("field_required")));
            return;
        }

        $db = db_connect();
        $template_table = $db->prefixTable("ticket_checklist_templates");
        $item_table = $db->prefixTable("ticket_checklist_template_items");

        $data = array(
            "title" => $title,
            "trigger_keywords" => trim((string) $this->request->getPost("trigger_keywords")),
            "triage_l1" => trim((string) $this->request->getPost("triage_l1")),
            "triage_l2" => trim((string) $this->request->getPost("triage_l2")),
            "triage_l3" => trim((string) $this->request->getPost("triage_l3")),
            "mandatory_on_close" => ((int) $this->request->getPost("mandatory_on_close") === 1 ? 1 : 0),
            "is_active" => ((int) $this->request->getPost("is_active") === 1 ? 1 : 0)
        );

        if ($id > 0) {
            $db->table($template_table)->where("id", $id)->update($data);
            $template_id = $id;
            $db->table($item_table)->where("template_id", $template_id)->update(array("deleted" => 1));
        } else {
            $data["created_at"] = get_current_utc_time();
            $data["sort"] = 1000;
            $data["deleted"] = 0;
            $db->table($template_table)->insert($data);
            $template_id = (int) $db->insertID();
        }

        $lines = preg_split('/\r\n|\r|\n/', (string) $this->request->getPost("template_items"));
        $sort = 10;
        foreach ($lines as $line) {
            $line = trim($line);
            if (!$line) {
                continue;
            }
            $is_required = 1;
            if (stripos($line, "[optional]") !== false) {
                $is_required = 0;
                $line = trim(str_ireplace("[optional]", "", $line));
            }
            $db->table($item_table)->insert(array(
                "template_id" => $template_id,
                "title" => $line,
                "is_required" => $is_required,
                "sort" => $sort,
                "created_at" => get_current_utc_time(),
                "deleted" => 0
            ));
            $sort += 10;
        }

        echo json_encode(array("success" => true, "message" => app_lang("record_saved")));
    }

    function delete_checklist_template() {
        $this->_ensure_ticket_fields();
        $this->access_only_admin_or_settings_admin();
        $id = (int) $this->request->getPost("id");
        $db = db_connect();
        $table = $db->prefixTable("ticket_checklist_templates");
        $db->table($table)->where("id", $id)->update(array("deleted" => 1));
        echo json_encode(array("success" => true, "message" => app_lang("record_deleted")));
    }

    /* load tickets settings modal */

    function settings_modal_form() {
        $view_data = array(
            "ticket_statuses" => implode(", ", $this->_get_ticket_statuses()),
            "ticket_closed_statuses" => implode(", ", $this->_get_closed_ticket_statuses()),
            "ticket_sla_pause_statuses" => (string) get_setting("ticket_sla_pause_statuses"),
            "ticket_status_reason_required_statuses" => (string) get_setting("ticket_status_reason_required_statuses"),
            "ticket_vendor_status" => (string) (get_setting("ticket_vendor_status") ? get_setting("ticket_vendor_status") : "with_vendor"),
            "ticket_status_transition_rules" => (string) get_setting("ticket_status_transition_rules"),
            "ticket_quality_gate_ticket_type_ids" => (string) get_setting("ticket_quality_gate_ticket_type_ids"),
            "ticket_approval_required_ticket_type_ids" => (string) get_setting("ticket_approval_required_ticket_type_ids"),
            "ticket_automation_rules" => (string) get_setting("ticket_automation_rules"),
            "ticket_sla_warning_minutes" => get_setting("ticket_sla_warning_minutes") ? get_setting("ticket_sla_warning_minutes") : "60",
            "ticket_sla_auto_priority_on_breach" => get_setting("ticket_sla_auto_priority_on_breach") ? get_setting("ticket_sla_auto_priority_on_breach") : "urgent",
            "ticket_sla_auto_escalation_user_id" => get_setting("ticket_sla_auto_escalation_user_id"),
            "ticket_auto_assign_client_rules" => (string) get_setting("ticket_auto_assign_client_rules"),
            "ticket_auto_assign_triage_rules" => (string) get_setting("ticket_auto_assign_triage_rules"),
            "assignees_dropdown" => array("" => "-") + $this->Users_model->get_dropdown_list(array("first_name", "last_name"), "id", array("deleted" => 0, "status" => "active", "user_type" => "staff")),
            "ticket_types_dropdown_map" => $this->Ticket_types_model->get_dropdown_list(array("title"), "id", array("deleted" => 0))
        );
        return $this->template->view('tickets/settings/modal_form', $view_data);
    }

    /* save tickets settings */

    function save_settings() {
        $settings = array("signature");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            $value = clean_data($value);

            $this->Settings_model->save_setting("user_" . $this->login_user->id . "_" . $setting, $value, "user");
        }

        if ($this->login_user->is_admin) {
            $ticket_statuses_raw = (string) $this->request->getPost("ticket_statuses");
            $ticket_closed_statuses_raw = (string) $this->request->getPost("ticket_closed_statuses");

            $normalized_statuses = array();
            foreach (explode(",", $ticket_statuses_raw) as $item) {
                $status_key = $this->_normalize_ticket_status_key($item);
                if ($status_key && !in_array($status_key, $normalized_statuses, true)) {
                    $normalized_statuses[] = $status_key;
                }
            }

            foreach (array("new", "open", "client_replied", "closed") as $core_status) {
                if (!in_array($core_status, $normalized_statuses, true)) {
                    $normalized_statuses[] = $core_status;
                }
            }

            $normalized_closed = array();
            foreach (explode(",", $ticket_closed_statuses_raw) as $item) {
                $status_key = $this->_normalize_ticket_status_key($item);
                if ($status_key && in_array($status_key, $normalized_statuses, true) && !in_array($status_key, $normalized_closed, true)) {
                    $normalized_closed[] = $status_key;
                }
            }
            if (!in_array("closed", $normalized_closed, true)) {
                $normalized_closed[] = "closed";
            }

            $this->Settings_model->save_setting("ticket_statuses", implode(",", $normalized_statuses));
            $this->Settings_model->save_setting("ticket_closed_statuses", implode(",", $normalized_closed));
            $this->Settings_model->save_setting("ticket_sla_pause_statuses", trim((string) $this->request->getPost("ticket_sla_pause_statuses")));
            $this->Settings_model->save_setting("ticket_status_reason_required_statuses", trim((string) $this->request->getPost("ticket_status_reason_required_statuses")));
            $this->Settings_model->save_setting("ticket_vendor_status", $this->_normalize_ticket_status_key((string) $this->request->getPost("ticket_vendor_status")));

            $warning_minutes = (int) $this->request->getPost("ticket_sla_warning_minutes");
            if ($warning_minutes < 5) {
                $warning_minutes = 5;
            }
            if ($warning_minutes > 1440) {
                $warning_minutes = 1440;
            }
            $this->Settings_model->save_setting("ticket_sla_warning_minutes", (string) $warning_minutes);

            $priority_on_breach = $this->_normalize_ticket_status_key($this->request->getPost("ticket_sla_auto_priority_on_breach"));
            if (!in_array($priority_on_breach, array("low", "medium", "high", "urgent"), true)) {
                $priority_on_breach = "urgent";
            }
            $this->Settings_model->save_setting("ticket_sla_auto_priority_on_breach", $priority_on_breach);

            $escalation_user_id = (int) $this->request->getPost("ticket_sla_auto_escalation_user_id");
            $this->Settings_model->save_setting("ticket_sla_auto_escalation_user_id", (string) $escalation_user_id);
            $this->Settings_model->save_setting("ticket_auto_assign_client_rules", trim((string) $this->request->getPost("ticket_auto_assign_client_rules")));
            $this->Settings_model->save_setting("ticket_auto_assign_triage_rules", trim((string) $this->request->getPost("ticket_auto_assign_triage_rules")));
            $this->Settings_model->save_setting("ticket_status_transition_rules", trim((string) $this->request->getPost("ticket_status_transition_rules")));
            $quality_type_ids = trim((string) $this->request->getPost("ticket_quality_gate_ticket_type_ids"));
            $quality_type_ids_clean = array();
            foreach (explode(",", $quality_type_ids) as $item) {
                $id = (int) trim($item);
                if ($id > 0 && !in_array($id, $quality_type_ids_clean, true)) {
                    $quality_type_ids_clean[] = $id;
                }
            }
            $this->Settings_model->save_setting("ticket_quality_gate_ticket_type_ids", implode(",", $quality_type_ids_clean));
            $approval_type_ids = trim((string) $this->request->getPost("ticket_approval_required_ticket_type_ids"));
            $approval_type_ids_clean = array();
            foreach (explode(",", $approval_type_ids) as $item) {
                $id = (int) trim($item);
                if ($id > 0 && !in_array($id, $approval_type_ids_clean, true)) {
                    $approval_type_ids_clean[] = $id;
                }
            }
            $this->Settings_model->save_setting("ticket_approval_required_ticket_type_ids", implode(",", $approval_type_ids_clean));
            $this->Settings_model->save_setting("ticket_automation_rules", trim((string) $this->request->getPost("ticket_automation_rules")));
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    /* prepare client contact dropdown based on this suggestion */

    function get_client_contact_suggestion($client_id = 0) {
        validate_numeric_value($client_id);
        $this->access_only_allowed_members();

        $clients = $this->Users_model->get_dropdown_list(array("first_name", "last_name"), "id", array("deleted" => 0, "client_id" => $client_id));
        $suggestion = array(array("id" => "", "text" => "-"));
        foreach ($clients as $key => $value) {
            $suggestion[] = array("id" => $key, "text" => $value);
        }
        echo json_encode($suggestion);
    }

    private function _get_ticket_types_dropdown_list_for_filter($ticket_type_id = 0) {

        $where = array();
        if ($this->login_user->user_type === "staff" && $this->access_type !== "all" && $this->access_type !== "assigned_only") {
            $where = array("where_in" => array("id" => $this->allowed_ticket_types));
        }

        $ticket_type = $this->Ticket_types_model->get_dropdown_list(array("title"), "id", $where);
        $ticket_type_dropdown = array(array("id" => "", "text" => "- " . app_lang("ticket_type") . " -"));

        foreach ($ticket_type as $id => $name) {
            $selected_status = false;
            if (isset($ticket_type_id) && $ticket_type_id) {
                if ($id == $ticket_type_id) {
                    $selected_status = true;
                } else {
                    $selected_status = false;
                }
            }

            $ticket_type_dropdown[] = array("id" => $id, "text" => $name, "isSelected" => $selected_status);
        }
        return $ticket_type_dropdown;
    }

    /* list of ticket of a specific project, prepared for datatable  */

    function ticket_list_data_of_project($project_id) {
        validate_numeric_value($project_id);

        $this->validate_ticket_access();

        $custom_fields = $this->Custom_fields_model->get_available_fields_for_table("tickets", $this->login_user->is_admin, $this->login_user->user_type);

        $options = array(
            "project_id" => $project_id,
            "status" => "open",
            "custom_fields" => $custom_fields
        );

        $list_data = $this->Tickets_model->get_details($options)->getResult();
        $result = array();
        foreach ($list_data as $data) {
            $result[] = $this->_make_row($data, $custom_fields);
        }
        echo json_encode(array("data" => $result));
    }

    /* batch update modal form */

    function batch_update_modal_form() {
        $this->access_only_allowed_members();
        $ticket_ids = $this->request->getPost("ids");
        $view_data["ticket_ids"] = clean_data($ticket_ids);

        $where = array();
        if ($this->login_user->user_type === "staff" && $this->access_type !== "all" && $this->access_type !== "assigned_only") {
            $where = array("where_in" => array("id" => $this->allowed_ticket_types));
        }
        $view_data['ticket_types_dropdown'] = array("" => "-") + $this->Ticket_types_model->get_dropdown_list(array("title"), "id", $where);

        //prepare assign to list
        $options = array("user_type" => "staff");
        if (get_array_value($this->login_user->permissions, "hide_team_members_list_from_dropdowns") == "1") {
            $options["id"] = $this->login_user->id;
        }

        $assigned_to_dropdown = array("" => "-") + $this->Users_model->get_dropdown_list(array("first_name", "last_name"), "id", $options);
        $view_data['assigned_to_dropdown'] = $assigned_to_dropdown;

        //prepare label suggestions
        $view_data['label_suggestions'] = $this->make_labels_dropdown("ticket", "");
        $status_dropdown = array();
        foreach ($this->_get_ticket_statuses() as $status_key) {
            $status_dropdown[$status_key] = $this->_get_ticket_status_label($status_key);
        }
        $view_data["status_dropdown"] = $status_dropdown;

        return $this->template->view("tickets/batch_update/modal_form", $view_data);
    }

    /* save batch update */

    function save_batch_update() {
        $this->access_only_allowed_members();

        $batch_fields = $this->request->getPost("batch_fields");
        if ($batch_fields) {
            $allowed_fields = array("ticket_type_id", "assigned_to", "labels", "status");

            $fields_array = explode('-', $batch_fields);

            $data = array();
            foreach ($fields_array as $field) {
                if (in_array($field, $allowed_fields)) {

                    $value = $this->request->getPost($field);
                    if ($field === "status") {
                        $value = $this->_normalize_ticket_status_key($value);
                        if (!$this->_is_allowed_ticket_status($value)) {
                            continue;
                        }
                    }
                    $data[$field] = $value;

                    if ($field == "labels") {
                        validate_list_of_numbers($value);
                    }
                }
            }

            $data = clean_data($data);

            $ticket_ids = $this->request->getPost("ticket_ids");
            if ($ticket_ids) {
                $tickets_ids_array = explode('-', $ticket_ids);

                foreach ($tickets_ids_array as $id) {
                    validate_numeric_value($id);
                    $this->validate_ticket_access($id);
                    $this->Tickets_model->ci_save($data, $id);
                }

                echo json_encode(array("success" => true, 'message' => app_lang('record_saved')));
            }
        } else {
            echo json_encode(array('success' => false, 'message' => app_lang('no_field_has_selected')));
            return false;
        }
    }

    function delete_comment($id = 0) {
        if (!$id) {
            exit();
        }

        validate_numeric_value($id);

        $comment_info = $this->Ticket_comments_model->get_one($id);

        //client can't delete the comment
        if ($this->login_user->user_type === "client") {
            app_redirect("forbidden");
        }

        //delete the comment and files
        if ($this->Ticket_comments_model->delete($id) && $comment_info->files) {

            //delete the files
            $file_path = get_setting("timeline_file_path");
            $files = unserialize($comment_info->files);

            foreach ($files as $file) {
                delete_app_files($file_path, array($file));
            }
        }
    }

    //load merge tickt modal 
    function merge_ticket_modal_form() {
        $this->validate_submitted_data(array(
            "ticket_id" => "numeric"
        ));

        $ticket_id = $this->request->getPost('ticket_id');
        $this->validate_ticket_access($ticket_id);

        $ticket_info = $this->Tickets_model->get_one($ticket_id);

        $options = $options = array(
            "status" => "open",
            "ticket_types" => $this->allowed_ticket_types,
            "exclude_ticket_id" => $ticket_id
        );

        if (!$ticket_info->client_id) {
            $options["creator_email"] = $ticket_info->creator_email;
        } else {
            $options["client_id"] = $ticket_info->client_id;
        }

        $tickets = $this->Tickets_model->get_details($options)->getResult();

        $ticket_dropdown = array();
        foreach ($tickets as $ticket) {
            $ticket_dropdown[] = array("id" => $ticket->id, "text" => $ticket->title);
        }

        $view_data['tickets_dropdown'] = $ticket_dropdown;
        $view_data['model_info'] = $ticket_info;

        return $this->template->view('tickets/merge_ticket_modal_form', $view_data);
    }

    function save_merge_ticket() {
        $ticket_id = $this->request->getPost('ticket_id');
        $this->validate_ticket_access($ticket_id);

        //client should not be able to merge ticket
        if ($this->login_user->user_type === "client") {
            app_redirect("forbidden");
        }

        $this->validate_submitted_data(array(
            "ticket_id" => "required|numeric",
            "merge_with_ticket_id" => "required|numeric",
        ));

        $merge_with_ticket_id = $this->request->getPost('merge_with_ticket_id');
        $now = get_current_utc_time();
        $ticket_data = array(
            "merged_with_ticket_id" => $ticket_id,
            "last_activity_at" => $now
        );

        $save_id = $this->Tickets_model->ci_save($ticket_data, $merge_with_ticket_id);

        if ($save_id) {
            $comments = $this->Ticket_comments_model->get_all_where(array("ticket_id" => $merge_with_ticket_id))->getResult();
            foreach ($comments as $comment) {
                $comment_data["ticket_id"] = $ticket_id;

                $this->Ticket_comments_model->ci_save($comment_data, $comment->id);
            }

            $merged_ticket_data["status"] = "closed";
            $this->Tickets_model->ci_save($merged_ticket_data, $merge_with_ticket_id);

            echo json_encode(array("success" => true, 'id' => $ticket_id, 'message' => app_lang('record_saved')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    function tickets_chart_report() {
        $this->_validate_tickets_report_access();

        $view_data['ticket_labels_dropdown'] = json_encode($this->make_labels_dropdown("ticket", "", true));
        $view_data['assigned_to_dropdown'] = json_encode($this->_get_assiged_to_dropdown());
        $view_data['ticket_types_dropdown'] = json_encode($this->_get_ticket_types_dropdown_list_for_filter());
        $view_data['team_members_dropdown'] = json_encode($this->_get_assiged_to_dropdown());

        return $this->template->rander("tickets/reports/chart_report_container", $view_data);
    }

    function tickets_chart_report_data() {
        $this->_validate_tickets_report_access();

        $start_date = $this->request->getPost("start_date");
        $options = array(
            "start_date" => $start_date,
            "end_date" => $this->request->getPost("end_date"),
            "ticket_type_id" => $this->request->getPost("ticket_type_id"),
            "assigned_to" => $this->request->getPost("assigned_to"),
            "ticket_label" => $this->request->getPost("ticket_label")
        );

        $view_data["month"] = strtolower(date("F", strtotime($start_date)));
        $days_of_month = date("t", strtotime($start_date));

        $open_data_array = array();
        $closed_data_array = array();
        $labels = array();
        $open_tickets_array = array();
        $closed_tickets_array = array();

        $options["group_by"] = "created_date";
        $options["status"] = "open";
        $open_tickets_list = $this->Tickets_model->get_ticket_statistics($options)->getResult();

        for ($i = 1; $i <= $days_of_month; $i++) {
            $open_tickets_array[$i] = 0;
            $closed_tickets_array[$i] = 0;
        }

        foreach ($open_tickets_list as $value) {
            $open_tickets_array[$value->day * 1] = $value->total ? $value->total : 0;
        }

        foreach ($open_tickets_array as $value) {
            $open_data_array[] = $value;
        }


        $options["group_by"] = "created_date";
        $options["status"] = "closed";
        $closed_tickets_list = $this->Tickets_model->get_ticket_statistics($options)->getResult();

        foreach ($closed_tickets_list as $value) {
            $closed_tickets_array[$value->day * 1] = $value->total ? $value->total : 0;
        }

        foreach ($closed_tickets_array as $value) {
            $closed_data_array[] = $value;
        }


        for ($i = 1; $i <= $days_of_month; $i++) {
            $labels[] = $i;
        }

        $view_data["labels"] = json_encode($labels);
        $view_data["open_data"] = json_encode($open_data_array);
        $view_data["closed_data"] = json_encode($closed_data_array);

        return $this->template->view("tickets/reports/chart_report_view", $view_data);
    }

    function tickets_engineer_time_summary() {
        $this->_validate_tickets_report_access();
        $view_data["team_members_dropdown"] = json_encode($this->_get_assiged_to_dropdown());
        return $this->template->view("tickets/reports/engineer_time_summary", $view_data);
    }

    function tickets_engineer_time_summary_data() {
        $this->_validate_tickets_report_access();

        $db = db_connect();
        $users_table = $db->prefixTable("users");
        $attendance_table = $db->prefixTable("attendance");
        $ticket_time_logs_table = $db->prefixTable("ticket_time_logs");
        $ticket_comments_table = $db->prefixTable("ticket_comments");

        $work_date = trim((string) $this->request->getPost("work_date"));
        if (!$work_date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $work_date)) {
            $work_date = get_my_local_time("Y-m-d");
        }

        $start_utc = convert_date_local_to_utc($work_date . " 00:00:00");
        $end_utc = convert_date_local_to_utc($work_date . " 23:59:59");

        $member_id = (int) $this->request->getPost("member_id");
        $member_where = "";
        $member_bind = array();
        if ($member_id > 0) {
            $member_where = " AND u.id=?";
            $member_bind[] = $member_id;
        }

        $sql = "SELECT
                    u.id,
                    CONCAT(u.first_name, ' ', u.last_name) AS engineer_name,
                    COALESCE(att.worked_seconds, 0) AS worked_seconds,
                    COALESCE(tt.logged_seconds, 0) AS logged_seconds,
                    COALESCE(tch.tickets_touched, 0) AS tickets_touched
                FROM $users_table u
                LEFT JOIN (
                    SELECT
                        a.user_id,
                        SUM(
                            GREATEST(
                                0,
                                TIMESTAMPDIFF(
                                    SECOND,
                                    GREATEST(a.in_time, ?),
                                    LEAST(a.out_time, ?)
                                )
                            )
                        ) AS worked_seconds
                    FROM $attendance_table a
                    WHERE a.deleted=0
                      AND a.out_time IS NOT NULL
                      AND a.status!='rejected'
                      AND a.status!='deleted'
                      AND a.in_time < ?
                      AND a.out_time > ?
                    GROUP BY a.user_id
                ) AS att ON att.user_id=u.id
                LEFT JOIN (
                    SELECT
                        l.user_id,
                        SUM(
                            GREATEST(
                                0,
                                TIMESTAMPDIFF(
                                    SECOND,
                                    GREATEST(l.started_at, ?),
                                    LEAST(l.ended_at, ?)
                                )
                            )
                        ) AS logged_seconds
                    FROM $ticket_time_logs_table l
                    WHERE l.deleted=0
                      AND l.ended_at IS NOT NULL
                      AND l.started_at < ?
                      AND l.ended_at > ?
                    GROUP BY l.user_id
                ) AS tt ON tt.user_id=u.id
                LEFT JOIN (
                    SELECT t.user_id, COUNT(DISTINCT t.ticket_id) AS tickets_touched
                    FROM (
                        SELECT l.user_id, l.ticket_id
                        FROM $ticket_time_logs_table l
                        WHERE l.deleted=0
                          AND l.started_at < ?
                          AND COALESCE(l.ended_at, ?) > ?
                        UNION ALL
                        SELECT c.created_by AS user_id, c.ticket_id
                        FROM $ticket_comments_table c
                        WHERE c.deleted=0
                          AND c.created_at >= ?
                          AND c.created_at <= ?
                    ) AS t
                    GROUP BY t.user_id
                ) AS tch ON tch.user_id=u.id
                WHERE u.deleted=0
                  AND u.user_type='staff'
                  AND u.status='active'
                  $member_where
                ORDER BY engineer_name ASC";

        $bind = array(
            $start_utc, $end_utc, $end_utc, $start_utc,
            $start_utc, $end_utc, $end_utc, $start_utc,
            $end_utc, $end_utc, $start_utc,
            $start_utc, $end_utc
        );
        foreach ($member_bind as $mb) {
            $bind[] = $mb;
        }

        $rows = $db->query($sql, $bind)->getResult();

        $result = array();
        foreach ($rows as $row) {
            $worked_seconds = (int) ($row->worked_seconds ?? 0);
            $logged_seconds = (int) ($row->logged_seconds ?? 0);
            $tickets_touched = (int) ($row->tickets_touched ?? 0);
            $avg_seconds = $tickets_touched > 0 ? (int) round($logged_seconds / $tickets_touched) : 0;
            $unlogged_seconds = max(0, $worked_seconds - $logged_seconds);
            $compliance_flag = ($worked_seconds >= 28800 && $logged_seconds < 10800) ? "<span class='badge bg-danger'>Low logging</span>" : "<span class='badge bg-success'>OK</span>";

            $result[] = array(
                esc($row->engineer_name),
                convert_seconds_to_time_format($logged_seconds),
                $tickets_touched,
                convert_seconds_to_time_format($avg_seconds),
                convert_seconds_to_time_format($unlogged_seconds),
                $compliance_flag
            );
        }

        echo json_encode(array("data" => $result));
    }

    // pin/unpin comments
    function pin_comment($comment_id = 0, $ticket_id = 0) {
        if ($comment_id) {
            validate_numeric_value($comment_id);

            $data = array(
                "ticket_comment_id" => $comment_id,
                "pinned_by" => $this->login_user->id
            );

            $existing = $this->Pin_comments_model->get_one_where(array_merge($data, array("deleted" => 0)));

            $save_id = "";
            if ($existing->id) {
                //pinned already, unpin now
                $save_id = $this->Pin_comments_model->delete($existing->id);
            } else {
                //not pinned, pin now
                $data["created_at"] = get_current_utc_time();
                $save_id = $this->Pin_comments_model->ci_save($data);
            }

            if ($save_id) {
                $pinned_comments = $this->Pin_comments_model->get_details(array("id" => $save_id, "ticket_id" => $ticket_id, "pinned_by" => $this->login_user->id))->getResult();

                $save_data = $this->template->view("lib/pin_comments/comments_list", array("pinned_comments" => $pinned_comments));

                echo json_encode(array("success" => true, "data" => $save_data, "status" => "pinned"));
            } else {
                echo json_encode(array("success" => false));
            }
        }
    }

    function update_ticket_info($id = 0, $data_field = "") {
        $this->_ensure_ticket_fields();
        if (!$id) {
            return false;
        }

        validate_numeric_value($id);
        $this->validate_ticket_access($id);

        //client should not be able to edit ticket
        if ($this->login_user->user_type === "client" && $id) {
            app_redirect("forbidden");
        }

        $value = $this->request->getPost('value');
        $ticket = $this->Tickets_model->get_one($id);

        if ($data_field == "priority") {
            $allowed_priorities = array('low', 'medium', 'high', 'urgent');
            if (!in_array($value, $allowed_priorities)) {
                echo json_encode(array("success" => false, "message" => app_lang('error_occurred')));
                return false;
            }
            $data = array("priority" => $value);
        } else if ($data_field == "impact") {
            $allowed_impacts = array("low", "medium", "high");
            if (!in_array($value, $allowed_impacts)) {
                echo json_encode(array("success" => false, "message" => app_lang('error_occurred')));
                return false;
            }
            $urgency = $ticket && isset($ticket->urgency) ? $ticket->urgency : "medium";
            $data = array(
                "impact" => $value,
                "priority" => $this->_calculate_priority_from_matrix($value, $urgency)
            );
        } else if ($data_field == "urgency") {
            $allowed_urgencies = array("low", "medium", "high");
            if (!in_array($value, $allowed_urgencies)) {
                echo json_encode(array("success" => false, "message" => app_lang('error_occurred')));
                return false;
            }
            $impact = $ticket && isset($ticket->impact) ? $ticket->impact : "medium";
            $data = array(
                "urgency" => $value,
                "priority" => $this->_calculate_priority_from_matrix($impact, $value)
            );
        } else if ($data_field == "labels") {
            validate_list_of_numbers($value);
            $data = array(
                $data_field => $value
            );
        } else if ($data_field == "cc_contacts_and_emails") {
            $cc_contacts_and_emails = explode(',', $value);
            $valid_cc_values = array();

            foreach ($cc_contacts_and_emails as $cc_value) {
                $cc_value = trim($cc_value);
                if (empty($cc_value)) {
                    continue;
                }

                if (is_numeric($cc_value)) {
                    validate_numeric_value($cc_value);
                    $valid_cc_values[] = $cc_value;
                } else {
                    if (filter_var($cc_value, FILTER_VALIDATE_EMAIL)) {
                        $valid_cc_values[] = $cc_value;
                    }
                }
            }

            $data = array(
                $data_field => implode(',', $valid_cc_values)
            );
        } else if ($data_field == "status") {
            $value = $this->_normalize_ticket_status_key($value);
            if (!$this->_is_allowed_ticket_status($value)) {
                echo json_encode(array("success" => false, "message" => "Invalid ticket status."));
                return false;
            }
            if (!$this->_is_status_transition_allowed($ticket, $value)) {
                echo json_encode(array("success" => false, "message" => "This status is not allowed for the ticket triage path."));
                return false;
            }
            if ($this->_is_closed_ticket_status((string) ($ticket->status ?? "")) && $value === "open") {
                $reopen_reason = trim((string) $this->request->getPost("reopen_reason"));
                if (!$reopen_reason) {
                    echo json_encode(array("success" => false, "message" => "Reopen reason is required."));
                    return false;
                }
            }
            if ($this->_is_closed_ticket_status($value) && $this->_has_pending_required_ticket_checklists($id)) {
                echo json_encode(array("success" => false, "message" => "Complete required checklist items before closing this ticket."));
                return false;
            }
            if ($this->_is_closed_ticket_status($value) && $this->_requires_quality_gate((int) ($ticket->ticket_type_id ?? 0)) && !$this->_has_quality_gate_fields($ticket)) {
                echo json_encode(array("success" => false, "message" => "Root cause, fix and prevention are required before closing this ticket."));
                return false;
            }
            if ($this->_is_closed_ticket_status($value) && $this->_requires_approval((int) ($ticket->ticket_type_id ?? 0)) && !$this->_has_approved_ticket_approval($id)) {
                echo json_encode(array("success" => false, "message" => "Approval is required before closing this ticket."));
                return false;
            }
            $status_reason = trim((string) $this->request->getPost("status_reason"));
            if ($this->_is_status_reason_required($value) && !$status_reason) {
                echo json_encode(array("success" => false, "message" => "Status reason is required for this status."));
                return false;
            }
            $data = array(
                "status" => $value,
                "status_reason" => $status_reason ? $status_reason : null
            );
            if ($this->_is_closed_ticket_status((string) ($ticket->status ?? "")) && $value === "open") {
                $data["reopen_reason"] = trim((string) $this->request->getPost("reopen_reason"));
            }
        } else {
            $data = array(
                $data_field => $value
            );
        }

        if (($data_field == "assigned_to" || $data_field == "status") && !$this->_has_complete_triage($ticket)) {
            echo json_encode(array("success" => false, "message" => "Complete triage Level 1/2/3 before assigning or changing status."));
            return false;
        }

        if (($data_field == "assigned_to" || $data_field == "status") && $this->_is_workforce_lifecycle_path($ticket->triage_l1 ?? "", $ticket->triage_l2 ?? "") && !$this->_has_complete_workflow_fields($ticket)) {
            echo json_encode(array("success" => false, "message" => "Complete onboarding/offboarding workflow fields before assigning or changing status."));
            return false;
        }

        $data = clean_data($data);

        $save_id = $this->Tickets_model->ci_save($data, $id);
        if (!$save_id) {
            echo json_encode(array("success" => false, app_lang('error_occurred')));
            return false;
        }

        if ($data_field == "assigned_to") {
            log_notification("ticket_assigned", array("ticket_id" => $id, "to_user_id" => $value));
        } else if ($data_field == "status") {
            $this->_apply_sla_pause_resume($id, (string) $ticket->status, $value, get_current_utc_time());
            if ($value == "open") {
                log_notification("ticket_reopened", array("ticket_id" => $id));
            } else if ($this->_is_closed_ticket_status($value)) {
                $ticket_for_close = $this->Tickets_model->get_one($id);
                if (!$ticket_for_close || !$this->_is_valid_close_code($ticket_for_close->close_code ?? "")) {
                    echo json_encode(array("success" => false, "message" => "Close code is required before closing a ticket. Use Mark as Closed."));
                    return false;
                }
                log_notification("ticket_closed", array("ticket_id" => $id));

                //save closing time and check SLA resolution breach
                $close_now = get_current_utc_time();
                $closed_data = array("closed_at" => $close_now);
                $ticket_for_sla = $this->Tickets_model->get_one($id);
                if ($ticket_for_sla && $ticket_for_sla->sla_resolution_due && strtotime($close_now) > strtotime($ticket_for_sla->sla_resolution_due)) {
                    $closed_data['sla_resolution_breached'] = 1;
                }
                $this->Tickets_model->ci_save($closed_data, $id);
            }
        }

        $success_array = array("success" => true, 'id' => $save_id, "message" => app_lang('record_saved'));

        echo json_encode($success_array);
    }

    private function _ensure_ticket_checklist_tables($db) {
        $templates_table = $db->prefixTable("ticket_checklist_templates");
        $template_items_table = $db->prefixTable("ticket_checklist_template_items");
        $items_table = $db->prefixTable("ticket_checklist_items");

        if (!$db->tableExists($templates_table)) {
            $db->query("CREATE TABLE $templates_table (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                title VARCHAR(191) NOT NULL,
                trigger_keywords TEXT NULL,
                triage_l1 VARCHAR(120) NULL,
                triage_l2 VARCHAR(120) NULL,
                triage_l3 VARCHAR(120) NULL,
                ticket_type_id INT UNSIGNED NOT NULL DEFAULT 0,
                mandatory_on_close TINYINT(1) NOT NULL DEFAULT 1,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                sort INT NOT NULL DEFAULT 0,
                created_at DATETIME NULL,
                deleted TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        if (!$db->tableExists($template_items_table)) {
            $db->query("CREATE TABLE $template_items_table (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                template_id INT UNSIGNED NOT NULL,
                title VARCHAR(191) NOT NULL,
                is_required TINYINT(1) NOT NULL DEFAULT 1,
                sort INT NOT NULL DEFAULT 0,
                created_at DATETIME NULL,
                deleted TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (id),
                INDEX idx_template_id (template_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        if (!$db->tableExists($items_table)) {
            $db->query("CREATE TABLE $items_table (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                ticket_id INT UNSIGNED NOT NULL,
                template_id INT UNSIGNED NOT NULL DEFAULT 0,
                title VARCHAR(191) NOT NULL,
                is_required TINYINT(1) NOT NULL DEFAULT 1,
                is_checked TINYINT(1) NOT NULL DEFAULT 0,
                completed_by INT UNSIGNED NOT NULL DEFAULT 0,
                completed_at DATETIME NULL,
                sort INT NOT NULL DEFAULT 0,
                created_at DATETIME NULL,
                deleted TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (id),
                INDEX idx_ticket_id (ticket_id),
                INDEX idx_template_id (template_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    private function _ensure_ticket_engine_tables($db) {
        $time_logs_table = $db->prefixTable("ticket_time_logs");
        $approvals_table = $db->prefixTable("ticket_approvals");
        if (!$db->tableExists($time_logs_table)) {
            $db->query("CREATE TABLE $time_logs_table (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                ticket_id INT UNSIGNED NOT NULL,
                user_id INT UNSIGNED NOT NULL,
                started_at DATETIME NOT NULL,
                ended_at DATETIME NULL,
                duration_seconds INT NOT NULL DEFAULT 0,
                entry_type VARCHAR(20) NOT NULL DEFAULT 'timer',
                note VARCHAR(255) NULL,
                created_at DATETIME NULL,
                deleted TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (id),
                INDEX idx_ticket_user (ticket_id, user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } else {
            $columns = array_flip($db->getFieldNames($time_logs_table));
            if (!isset($columns["entry_type"])) {
                $db->query("ALTER TABLE $time_logs_table ADD COLUMN entry_type VARCHAR(20) NOT NULL DEFAULT 'timer' AFTER duration_seconds");
            }
            if (!isset($columns["note"])) {
                $db->query("ALTER TABLE $time_logs_table ADD COLUMN note VARCHAR(255) NULL AFTER entry_type");
            }
        }

        if (!$db->tableExists($approvals_table)) {
            $db->query("CREATE TABLE $approvals_table (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                ticket_id INT UNSIGNED NOT NULL,
                requested_by INT UNSIGNED NOT NULL,
                approver_id INT UNSIGNED NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                request_note VARCHAR(255) NULL,
                decision_note VARCHAR(255) NULL,
                requested_at DATETIME NULL,
                decided_at DATETIME NULL,
                decided_by INT UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NULL,
                deleted TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (id),
                INDEX idx_ticket (ticket_id),
                INDEX idx_approver (approver_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    private function _seed_default_ticket_checklist_templates($db) {
        if (get_setting("ticket_checklist_seed_v1_done") === "1") {
            return;
        }

        $templates_table = $db->prefixTable("ticket_checklist_templates");
        $template_items_table = $db->prefixTable("ticket_checklist_template_items");
        if (!$db->tableExists($templates_table) || !$db->tableExists($template_items_table)) {
            return;
        }

        $seed_templates = array(
            array(
                "title" => "Backup Health Check",
                "trigger_keywords" => "backup,restore,veeam,retention,replication",
                "mandatory_on_close" => 1,
                "items" => array(
                    "Confirm backup job status for the last 24 hours",
                    "Check failed jobs and capture error details",
                    "Validate backup repository capacity and retention",
                    "Verify offsite/replication copy status",
                    "Run test restore validation for impacted workload",
                    "Document root cause and remediation action"
                )
            ),
            array(
                "title" => "High CPU Troubleshooting",
                "trigger_keywords" => "high cpu,cpu,processor,performance slow",
                "mandatory_on_close" => 1,
                "items" => array(
                    "Capture CPU utilization trend (15m/1h)",
                    "Identify top process/service by CPU",
                    "Check recent changes (patches, deployments, AV scans)",
                    "Verify scheduled tasks or backup overlap",
                    "Apply mitigation (restart/throttle/configuration)",
                    "Confirm CPU returns to normal baseline"
                )
            ),
            array(
                "title" => "High Memory Troubleshooting",
                "trigger_keywords" => "high memory,memory,ram,out of memory",
                "mandatory_on_close" => 1,
                "items" => array(
                    "Capture memory utilization trend (15m/1h)",
                    "Identify top process/service by memory",
                    "Check for memory leaks or runaway sessions",
                    "Review swap/pagefile behavior",
                    "Apply mitigation and monitor stability",
                    "Confirm memory baseline and document outcome"
                )
            ),
            array(
                "title" => "Low Disk Space Troubleshooting",
                "trigger_keywords" => "low disk,disk space,storage full,drive full",
                "mandatory_on_close" => 1,
                "items" => array(
                    "Capture volume usage and free space by drive",
                    "Identify top folders/files consuming space",
                    "Check log growth, temp files, dump files, backups",
                    "Perform approved cleanup/archive/expand action",
                    "Set or verify disk alert thresholds",
                    "Confirm free space restored and stable"
                )
            )
        );

        foreach ($seed_templates as $index => $template) {
            $existing = $db->query("SELECT id FROM $templates_table WHERE deleted=0 AND title=? LIMIT 1", array($template["title"]))->getRow();
            if ($existing && $existing->id) {
                continue;
            }

            $db->table($templates_table)->insert(array(
                "title" => $template["title"],
                "trigger_keywords" => $template["trigger_keywords"],
                "mandatory_on_close" => (int) $template["mandatory_on_close"],
                "is_active" => 1,
                "sort" => ($index + 1) * 10,
                "created_at" => get_current_utc_time(),
                "deleted" => 0
            ));
            $template_id = (int) $db->insertID();
            if (!$template_id) {
                continue;
            }

            $sort = 10;
            foreach ($template["items"] as $item_title) {
                $db->table($template_items_table)->insert(array(
                    "template_id" => $template_id,
                    "title" => $item_title,
                    "is_required" => 1,
                    "sort" => $sort,
                    "created_at" => get_current_utc_time(),
                    "deleted" => 0
                ));
                $sort += 10;
            }
        }

        $this->Settings_model->save_setting("ticket_checklist_seed_v1_done", "1");
    }

    private function _get_available_ticket_checklist_templates($ticket) {
        $db = db_connect();
        $templates_table = $db->prefixTable("ticket_checklist_templates");
        if (!$db->tableExists($templates_table)) {
            return array();
        }

        return $db->query("SELECT id, title FROM $templates_table WHERE deleted=0 AND is_active=1 ORDER BY sort ASC, id ASC")->getResult();
    }

    private function _apply_ticket_checklist_template($ticket_id, $template_id, $skip_if_exists = false) {
        $db = db_connect();
        $templates_table = $db->prefixTable("ticket_checklist_templates");
        $template_items_table = $db->prefixTable("ticket_checklist_template_items");
        $items_table = $db->prefixTable("ticket_checklist_items");

        if (!$db->tableExists($templates_table) || !$db->tableExists($template_items_table) || !$db->tableExists($items_table)) {
            return false;
        }

        $template = $db->query("SELECT * FROM $templates_table WHERE id=? AND deleted=0 AND is_active=1 LIMIT 1", array($template_id))->getRow();
        if (!$template) {
            return false;
        }

        if ($skip_if_exists) {
            $exists = $db->query("SELECT id FROM $items_table WHERE deleted=0 AND ticket_id=? AND template_id=? LIMIT 1", array($ticket_id, $template_id))->getRow();
            if ($exists && $exists->id) {
                return false;
            }
        }

        $template_items = $db->query("SELECT * FROM $template_items_table WHERE deleted=0 AND template_id=? ORDER BY sort ASC, id ASC", array($template_id))->getResult();
        if (!count($template_items)) {
            return false;
        }

        $row = $db->query("SELECT COALESCE(MAX(sort), 0) AS max_sort FROM $items_table WHERE deleted=0 AND ticket_id=?", array($ticket_id))->getRow();
        $sort = ((int) ($row->max_sort ?? 0)) + 10;

        foreach ($template_items as $template_item) {
            $db->table($items_table)->insert(array(
                "ticket_id" => $ticket_id,
                "template_id" => (int) $template_id,
                "title" => $template_item->title,
                "is_required" => (int) $template_item->is_required,
                "is_checked" => 0,
                "sort" => $sort,
                "created_at" => get_current_utc_time(),
                "deleted" => 0
            ));
            $sort += 10;
        }

        return true;
    }

    private function _auto_attach_ticket_checklists($ticket_id, $ticket = null) {
        $db = db_connect();
        $templates_table = $db->prefixTable("ticket_checklist_templates");
        if (!$db->tableExists($templates_table)) {
            return;
        }

        if (!$ticket) {
            $ticket = $this->Tickets_model->get_one($ticket_id);
        }
        if (!$ticket || !$ticket->id) {
            return;
        }

        $templates = $db->query("SELECT * FROM $templates_table WHERE deleted=0 AND is_active=1 ORDER BY sort ASC, id ASC")->getResult();
        if (!count($templates)) {
            return;
        }

        $text_source = strtolower(trim((string) ($ticket->title . " " . ($ticket->description ?? ""))));

        foreach ($templates as $template) {
            $matches_triage = false;
            if ($template->triage_l1 || $template->triage_l2 || $template->triage_l3) {
                $matches_triage = (
                    (!$template->triage_l1 || $template->triage_l1 === ($ticket->triage_l1 ?? "")) &&
                    (!$template->triage_l2 || $template->triage_l2 === ($ticket->triage_l2 ?? "")) &&
                    (!$template->triage_l3 || $template->triage_l3 === ($ticket->triage_l3 ?? ""))
                );
            }

            $matches_keyword = false;
            if ($template->trigger_keywords) {
                $keywords = array_filter(array_map("trim", explode(",", strtolower((string) $template->trigger_keywords))));
                foreach ($keywords as $keyword) {
                    if ($keyword && strpos($text_source, $keyword) !== false) {
                        $matches_keyword = true;
                        break;
                    }
                }
            }

            if ($matches_triage || $matches_keyword) {
                $this->_apply_ticket_checklist_template($ticket_id, (int) $template->id, true);
            }
        }
    }

    private function _get_ticket_checklist_items($ticket_id) {
        $db = db_connect();
        $items_table = $db->prefixTable("ticket_checklist_items");
        $users_table = $db->prefixTable("users");
        if (!$db->tableExists($items_table)) {
            return array();
        }

        return $db->query("SELECT $items_table.*,
            CONCAT($users_table.first_name, ' ', $users_table.last_name) AS completed_by_name
            FROM $items_table
            LEFT JOIN $users_table ON $users_table.id=$items_table.completed_by
            WHERE $items_table.deleted=0 AND $items_table.ticket_id=?
            ORDER BY $items_table.sort ASC, $items_table.id ASC", array($ticket_id))->getResult();
    }

    private function _get_ticket_checklist_summary($ticket_id) {
        $items = $this->_get_ticket_checklist_items($ticket_id);
        $summary = array(
            "total" => 0,
            "completed" => 0,
            "required_total" => 0,
            "required_completed" => 0,
            "percent" => 0
        );

        foreach ($items as $item) {
            $summary["total"]++;
            if ((int) $item->is_checked === 1) {
                $summary["completed"]++;
            }
            if ((int) $item->is_required === 1) {
                $summary["required_total"]++;
                if ((int) $item->is_checked === 1) {
                    $summary["required_completed"]++;
                }
            }
        }

        if ($summary["total"] > 0) {
            $summary["percent"] = (int) round(($summary["completed"] / $summary["total"]) * 100);
        }

        return $summary;
    }

    private function _has_pending_required_ticket_checklists($ticket_id) {
        $db = db_connect();
        $items_table = $db->prefixTable("ticket_checklist_items");
        $templates_table = $db->prefixTable("ticket_checklist_templates");
        if (!$db->tableExists($items_table) || !$db->tableExists($templates_table)) {
            return false;
        }

        $row = $db->query("SELECT COUNT($items_table.id) AS total
            FROM $items_table
            LEFT JOIN $templates_table ON $templates_table.id=$items_table.template_id
            WHERE $items_table.deleted=0
            AND $items_table.ticket_id=?
            AND $items_table.is_checked=0
            AND (
                $items_table.is_required=1
                OR ($templates_table.id IS NOT NULL AND $templates_table.mandatory_on_close=1)
            )", array($ticket_id))->getRow();

        return (int) ($row->total ?? 0) > 0;
    }

    private function _read_csv_assoc_rows($file_path) {
        $rows = array();
        if (!is_file($file_path)) {
            return $rows;
        }

        $handle = fopen($file_path, "r");
        if (!$handle) {
            return $rows;
        }

        $headers = fgetcsv($handle);
        if (!$headers || !is_array($headers)) {
            fclose($handle);
            return $rows;
        }

        $headers = array_map(function ($header) {
            return trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $header));
        }, $headers);

        while (($data = fgetcsv($handle)) !== false) {
            $row = array();
            foreach ($headers as $index => $header) {
                $row[$header] = isset($data[$index]) ? trim((string) $data[$index]) : "";
            }
            $rows[] = $row;
        }
        fclose($handle);
        return $rows;
    }

    private function _csv_value($row, $keys = array()) {
        foreach ($keys as $key) {
            $value = trim((string) get_array_value($row, $key));
            if ($value !== "") {
                return $value;
            }
        }
        return "";
    }

    private function _parse_csv_datetime($value) {
        $value = trim((string) $value);
        if (!$value) {
            return null;
        }
        $ts = strtotime($value);
        if ($ts === false || $ts <= 0) {
            return null;
        }
        return date("Y-m-d H:i:s", $ts);
    }

    private function _map_superops_status_to_local($status) {
        $status = $this->_normalize_ticket_status_key($status);
        if (!$status) {
            return "new";
        }
        $allowed = $this->_get_ticket_statuses();
        if (in_array($status, $allowed, true)) {
            return $status;
        }

        $status_map = array(
            "resolved" => "closed",
            "done" => "closed",
            "completed" => "closed",
            "cancelled" => "closed",
            "closed" => "closed",
            "in_progress" => "open",
            "inprogress" => "open",
            "open" => "open",
            "new" => "new",
            "pending" => "open",
            "waiting_on_customer" => "client_replied"
        );

        $mapped = get_array_value($status_map, $status);
        if ($mapped && in_array($mapped, $allowed, true)) {
            return $mapped;
        }
        return in_array("new", $allowed, true) ? "new" : $this->_get_default_open_ticket_status();
    }

    private function _map_superops_priority_to_local($priority) {
        $p = strtolower(trim((string) $priority));
        if (!$p) {
            return "medium";
        }
        if (in_array($p, array("urgent", "critical", "sev1", "p1"), true)) {
            return "urgent";
        }
        if (in_array($p, array("high", "sev2", "p2"), true)) {
            return "high";
        }
        if (in_array($p, array("low", "minor", "sev4", "p4"), true)) {
            return "low";
        }
        return "medium";
    }

    private function _find_ticket_by_source($source_system, $source_ticket_id) {
        $source_system = trim((string) $source_system);
        $source_ticket_id = trim((string) $source_ticket_id);
        if (!$source_system || !$source_ticket_id) {
            return null;
        }

        $db = db_connect();
        $tickets_table = $db->prefixTable("tickets");
        if (!$db->tableExists($tickets_table)) {
            return null;
        }
        $columns = array_flip($db->getFieldNames($tickets_table));
        if (!isset($columns["source_system"]) || !isset($columns["source_ticket_id"])) {
            return null;
        }

        return $db->query(
            "SELECT id, client_id FROM $tickets_table WHERE deleted=0 AND source_system=? AND source_ticket_id=? LIMIT 1",
            array($source_system, $source_ticket_id)
        )->getRow();
    }

    private function _find_client_id_for_superops_row($row) {
        $db = db_connect();
        $links_table = $db->prefixTable("superops_client_links");
        $clients_table = $db->prefixTable("clients");

        $superops_company_id = $this->_csv_value($row, array("Company ID", "Client ID", "Account ID", "superops_company_id", "company_id", "client_id"));
        if ($superops_company_id && $db->tableExists($links_table)) {
            $link = $db->query("SELECT client_id FROM $links_table WHERE deleted=0 AND superops_company_id=? LIMIT 1", array($superops_company_id))->getRow();
            if ($link && (int) ($link->client_id ?? 0) > 0) {
                return (int) $link->client_id;
            }
        }

        $company_name = $this->_csv_value($row, array("Company Name", "Client Name", "Company", "Client"));
        if ($company_name && $db->tableExists($clients_table)) {
            $match = $db->query("SELECT id FROM $clients_table WHERE deleted=0 AND LOWER(company_name)=LOWER(?) LIMIT 1", array($company_name))->getRow();
            if ($match && (int) ($match->id ?? 0) > 0) {
                return (int) $match->id;
            }
        }

        return 0;
    }

    private function _find_requester_by_email_for_client($email, $client_id) {
        $email = trim(strtolower((string) $email));
        $client_id = (int) $client_id;
        if (!$email || $client_id < 1) {
            return 0;
        }
        $db = db_connect();
        $users_table = $db->prefixTable("users");
        if (!$db->tableExists($users_table)) {
            return 0;
        }
        $row = $db->query("SELECT id FROM $users_table WHERE deleted=0 AND user_type='client' AND client_id=? AND LOWER(email)=? LIMIT 1", array($client_id, $email))->getRow();
        return (int) ($row->id ?? 0);
    }

    private function _ensure_ticket_fields() {
        $db = db_connect();
        $table = $db->prefixTable("tickets");
        if (!$db->tableExists($table)) {
            return;
        }

        $columns = array_flip($db->getFieldNames($table));
        if (!isset($columns["impact"])) {
            $db->query("ALTER TABLE $table ADD COLUMN impact VARCHAR(20) NOT NULL DEFAULT 'medium' AFTER priority");
        }
        if (!isset($columns["urgency"])) {
            $db->query("ALTER TABLE $table ADD COLUMN urgency VARCHAR(20) NOT NULL DEFAULT 'medium' AFTER impact");
        }
        if (!isset($columns["close_code"])) {
            $db->query("ALTER TABLE $table ADD COLUMN close_code VARCHAR(40) NULL AFTER closed_at");
        }
        if (!isset($columns["status_reason"])) {
            $db->query("ALTER TABLE $table ADD COLUMN status_reason VARCHAR(255) NULL AFTER close_code");
        }
        if (!isset($columns["sla_paused_at"])) {
            $db->query("ALTER TABLE $table ADD COLUMN sla_paused_at DATETIME NULL AFTER sla_resolution_due");
        }
        if (!isset($columns["triage_l1"])) {
            $db->query("ALTER TABLE $table ADD COLUMN triage_l1 VARCHAR(120) NULL AFTER urgency");
        }
        if (!isset($columns["triage_l2"])) {
            $db->query("ALTER TABLE $table ADD COLUMN triage_l2 VARCHAR(120) NULL AFTER triage_l1");
        }
        if (!isset($columns["triage_l3"])) {
            $db->query("ALTER TABLE $table ADD COLUMN triage_l3 VARCHAR(120) NULL AFTER triage_l2");
        }
        if (!isset($columns["workflow_effective_at"])) {
            $db->query("ALTER TABLE $table ADD COLUMN workflow_effective_at DATETIME NULL AFTER triage_l3");
        }
        if (!isset($columns["workflow_manager"])) {
            $db->query("ALTER TABLE $table ADD COLUMN workflow_manager VARCHAR(120) NULL AFTER workflow_effective_at");
        }
        if (!isset($columns["workflow_department"])) {
            $db->query("ALTER TABLE $table ADD COLUMN workflow_department VARCHAR(120) NULL AFTER workflow_manager");
        }
        if (!isset($columns["workflow_role_pack"])) {
            $db->query("ALTER TABLE $table ADD COLUMN workflow_role_pack VARCHAR(120) NULL AFTER workflow_department");
        }
        if (!isset($columns["workflow_asset_handover"])) {
            $db->query("ALTER TABLE $table ADD COLUMN workflow_asset_handover TINYINT(1) NULL AFTER workflow_role_pack");
        }
        if (!isset($columns["vendor_name"])) {
            $db->query("ALTER TABLE $table ADD COLUMN vendor_name VARCHAR(191) NULL AFTER workflow_asset_handover");
        }
        if (!isset($columns["vendor_reference"])) {
            $db->query("ALTER TABLE $table ADD COLUMN vendor_reference VARCHAR(191) NULL AFTER vendor_name");
        }
        if (!isset($columns["vendor_next_update_at"])) {
            $db->query("ALTER TABLE $table ADD COLUMN vendor_next_update_at DATETIME NULL AFTER vendor_reference");
        }
        if (!isset($columns["resolution_root_cause"])) {
            $db->query("ALTER TABLE $table ADD COLUMN resolution_root_cause TEXT NULL AFTER vendor_next_update_at");
        }
        if (!isset($columns["resolution_fix"])) {
            $db->query("ALTER TABLE $table ADD COLUMN resolution_fix TEXT NULL AFTER resolution_root_cause");
        }
        if (!isset($columns["resolution_prevention"])) {
            $db->query("ALTER TABLE $table ADD COLUMN resolution_prevention TEXT NULL AFTER resolution_fix");
        }
        if (!isset($columns["waiting_on"])) {
            $db->query("ALTER TABLE $table ADD COLUMN waiting_on VARCHAR(20) NOT NULL DEFAULT 'none' AFTER resolution_prevention");
        }
        if (!isset($columns["next_action"])) {
            $db->query("ALTER TABLE $table ADD COLUMN next_action VARCHAR(255) NULL AFTER waiting_on");
        }
        if (!isset($columns["next_action_due_at"])) {
            $db->query("ALTER TABLE $table ADD COLUMN next_action_due_at DATETIME NULL AFTER next_action");
        }
        if (!isset($columns["reopen_reason"])) {
            $db->query("ALTER TABLE $table ADD COLUMN reopen_reason VARCHAR(255) NULL AFTER next_action_due_at");
        }
        if (!isset($columns["requester_upn"])) {
            $db->query("ALTER TABLE $table ADD COLUMN requester_upn VARCHAR(191) NULL AFTER reopen_reason");
        }
        if (!isset($columns["requester_department"])) {
            $db->query("ALTER TABLE $table ADD COLUMN requester_department VARCHAR(191) NULL AFTER requester_upn");
        }
        if (!isset($columns["requester_title"])) {
            $db->query("ALTER TABLE $table ADD COLUMN requester_title VARCHAR(191) NULL AFTER requester_department");
        }
        if (!isset($columns["requester_manager_name"])) {
            $db->query("ALTER TABLE $table ADD COLUMN requester_manager_name VARCHAR(191) NULL AFTER requester_title");
        }
        if (!isset($columns["requester_manager_email"])) {
            $db->query("ALTER TABLE $table ADD COLUMN requester_manager_email VARCHAR(191) NULL AFTER requester_manager_name");
        }
        if (!isset($columns["requester_office_location"])) {
            $db->query("ALTER TABLE $table ADD COLUMN requester_office_location VARCHAR(191) NULL AFTER requester_manager_email");
        }
        if (!isset($columns["source_system"])) {
            $db->query("ALTER TABLE $table ADD COLUMN source_system VARCHAR(40) NULL AFTER requester_office_location");
        }
        if (!isset($columns["source_ticket_id"])) {
            $db->query("ALTER TABLE $table ADD COLUMN source_ticket_id VARCHAR(120) NULL AFTER source_system");
        }
        if (!isset($columns["source_payload"])) {
            $db->query("ALTER TABLE $table ADD COLUMN source_payload LONGTEXT NULL AFTER source_ticket_id");
        }

        $this->_ensure_ticket_checklist_tables($db);
        $this->_ensure_ticket_engine_tables($db);
        $this->_ensure_ticket_comment_fields($db);
        $this->_seed_default_ticket_checklist_templates($db);
    }

    private function _ensure_ticket_comment_fields($db) {
        $comments_table = $db->prefixTable("ticket_comments");
        if (!$db->tableExists($comments_table)) {
            return;
        }
        $columns = array_flip($db->getFieldNames($comments_table));
        if (!isset($columns["source"])) {
            $db->query("ALTER TABLE $comments_table ADD COLUMN source VARCHAR(30) NOT NULL DEFAULT 'web' AFTER is_note");
        }
        if (!isset($columns["attachment_type"])) {
            $db->query("ALTER TABLE $comments_table ADD COLUMN attachment_type VARCHAR(20) NOT NULL DEFAULT 'general' AFTER source");
        }
    }

    private function _calculate_priority_from_matrix($impact, $urgency) {
        $impact = in_array($impact, array("low", "medium", "high"), true) ? $impact : "medium";
        $urgency = in_array($urgency, array("low", "medium", "high"), true) ? $urgency : "medium";

        $scores = array("low" => 1, "medium" => 2, "high" => 3);
        $total = $scores[$impact] + $scores[$urgency];

        if ($impact === "high" && $urgency === "high") {
            return "urgent";
        } else if ($total >= 5) {
            return "high";
        } else if ($total >= 3) {
            return "medium";
        }
        return "low";
    }

    private function _is_valid_close_code($close_code) {
        $allowed_close_codes = array(
            "resolved",
            "duplicate",
            "not_reproducible",
            "cancelled",
            "request_completed",
            "won_t_fix"
        );
        return in_array($close_code, $allowed_close_codes, true);
    }

    private function _has_complete_triage($ticket) {
        if (!$ticket) {
            return false;
        }
        return (bool) (($ticket->triage_l1 ?? "") && ($ticket->triage_l2 ?? "") && ($ticket->triage_l3 ?? ""));
    }

    private function _has_complete_workflow_fields($ticket) {
        if (!$ticket) {
            return false;
        }
        return (bool) (($ticket->workflow_effective_at ?? "") && ($ticket->workflow_manager ?? "") && ($ticket->workflow_department ?? "") && ($ticket->workflow_role_pack ?? "") && (($ticket->workflow_asset_handover ?? "") !== ""));
    }

    private function _is_workforce_lifecycle_path($l1, $l2) {
        return ($l1 === "Workforce Lifecycle" && ($l2 === "Onboarding" || $l2 === "Offboarding"));
    }

    private function _is_valid_triage_selection($l1, $l2, $l3) {
        $taxonomy = $this->_get_triage_taxonomy();
        if (!isset($taxonomy[$l1])) {
            return false;
        }
        if (!isset($taxonomy[$l1][$l2])) {
            return false;
        }
        return in_array($l3, $taxonomy[$l1][$l2], true);
    }

    private function _get_lifecycle_checklist_note($l2, $l3) {
        if ($l2 === "Onboarding") {
            return "<strong>Onboarding Checklist ($l3)</strong><br>- Create account and enforce MFA<br>- Assign M365 licenses and groups<br>- Configure mailbox, Teams, SharePoint/OneDrive access<br>- Configure signatures (Exclaimer/CodeTwo)<br>- Grant app access (SAP/Sybiz/Autodesk/Coresuite)<br>- Prepare endpoint and security baseline<br>- Validate access with manager";
        }
        if ($l2 === "Offboarding") {
            return "<strong>Offboarding Checklist ($l3)</strong><br>- Disable sign-in and revoke active sessions<br>- Remove licenses and access groups<br>- Remove app access (SAP/Sybiz/Autodesk/Coresuite)<br>- Configure mailbox handover/archive<br>- Block external shares and tokens<br>- Recover assets and confirm handover<br>- Record completion evidence";
        }
        return "";
    }

    private function _get_triage_taxonomy() {
        return array(
            "Microsoft Cloud" => array(
                "Office 365 / Microsoft 365" => array("Exchange Online", "Teams", "SharePoint", "OneDrive", "Entra ID", "Intune", "Defender")
            ),
            "Microsoft Endpoint/Server" => array(
                "Windows" => array("Windows 10/11", "Windows Server", "Active Directory", "Group Policy", "Printing")
            ),
            "ERP / Finance" => array(
                "SAP" => array("FI/CO", "MM", "SD", "Basis", "User Access", "Reporting"),
                "Sybiz" => array("Accounting", "Payroll", "Inventory", "Reporting", "Integrations")
            ),
            "Email Branding" => array(
                "Exclaimer" => array("Signature Rules", "Transport Connector", "Branding Templates", "Directory Sync"),
                "CodeTwo" => array("Signature Rules", "Microsoft 365 Connector", "Client-side Signatures", "Branding")
            ),
            "Design & CAD" => array(
                "Autodesk" => array("AutoCAD", "Revit", "Licensing", "SSO", "File Collaboration")
            ),
            "Integrations & Add-ons" => array(
                "Coresuite" => array("Master Data Sync", "Workflow", "Reporting", "Integration Jobs")
            ),
            "Workforce Lifecycle" => array(
                "Onboarding" => array("New Starter", "Rehire", "Role Change (Mover)"),
                "Offboarding" => array("Standard Leaver", "Immediate Termination", "Contractor End")
            )
        );
    }

    // Calculate SLA deadlines based on ticket type's SLA hours
    private function _calculate_sla_deadlines($ticket_type_id, $created_at, $priority = "medium") {
        $result = array('first_response_due' => null, 'resolution_due' => null);
        if (!$ticket_type_id) {
            return $result;
        }
        $ticket_type = $this->Ticket_types_model->get_one($ticket_type_id);
        if (!$ticket_type) {
            return $result;
        }

        $sla_hours = $this->_resolve_sla_hours_by_priority($ticket_type, $priority);

        if (get_array_value($sla_hours, "first_response_hours")) {
            $result['first_response_due'] = $this->_calculate_due_time($created_at, (float) $sla_hours["first_response_hours"], $ticket_type);
        }
        if (get_array_value($sla_hours, "resolution_hours")) {
            $result['resolution_due'] = $this->_calculate_due_time($created_at, (float) $sla_hours["resolution_hours"], $ticket_type);
        }
        return $result;
    }

    private function _resolve_sla_hours_by_priority($ticket_type, $priority) {
        $resolved = array(
            "first_response_hours" => $ticket_type->first_response_hours ? (float) $ticket_type->first_response_hours : null,
            "resolution_hours" => $ticket_type->resolution_hours ? (float) $ticket_type->resolution_hours : null
        );

        if (!isset($ticket_type->priority_sla) || !$ticket_type->priority_sla) {
            return $resolved;
        }

        $priority_sla = json_decode($ticket_type->priority_sla, true);
        if (!is_array($priority_sla)) {
            return $resolved;
        }

        $priority_settings = get_array_value($priority_sla, $priority);
        if (!is_array($priority_settings)) {
            return $resolved;
        }

        $pr_first = get_array_value($priority_settings, "first_response_hours");
        if ($pr_first !== null && $pr_first !== "") {
            $resolved["first_response_hours"] = (float) $pr_first;
        }

        $pr_resolution = get_array_value($priority_settings, "resolution_hours");
        if ($pr_resolution !== null && $pr_resolution !== "") {
            $resolved["resolution_hours"] = (float) $pr_resolution;
        }

        return $resolved;
    }

    private function _calculate_due_time($created_at_utc, $hours, $ticket_type) {
        if (!$hours || $hours <= 0) {
            return null;
        }

        $seconds = (int) round($hours * 3600);
        if (!isset($ticket_type->use_business_hours) || !$ticket_type->use_business_hours) {
            return date('Y-m-d H:i:s', strtotime($created_at_utc) + $seconds);
        }

        return $this->_add_business_seconds($created_at_utc, $seconds, $ticket_type);
    }

    private function _add_business_seconds($created_at_utc, $seconds, $ticket_type) {
        $timezone = new \DateTimeZone(get_setting("timezone"));
        $utc = new \DateTimeZone("UTC");
        $current = new \DateTime($created_at_utc, $utc);
        $current->setTimezone($timezone);

        $start = isset($ticket_type->business_start_time) && $ticket_type->business_start_time ? $ticket_type->business_start_time : "09:00";
        $end = isset($ticket_type->business_end_time) && $ticket_type->business_end_time ? $ticket_type->business_end_time : "17:00";

        if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $start) || !preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $end)) {
            return date('Y-m-d H:i:s', strtotime($created_at_utc) + $seconds);
        }

        if (strtotime($end) <= strtotime($start)) {
            return date('Y-m-d H:i:s', strtotime($created_at_utc) + $seconds);
        }

        $workdays = isset($ticket_type->business_workdays) && $ticket_type->business_workdays ? explode(",", $ticket_type->business_workdays) : array(1, 2, 3, 4, 5);
        $workdays = array_values(array_unique(array_filter(array_map('intval', $workdays), function ($day) {
            return $day >= 1 && $day <= 7;
        })));
        if (!count($workdays)) {
            $workdays = array(1, 2, 3, 4, 5);
        }

        $remaining = (int) $seconds;
        $guard = 0;
        while ($remaining > 0 && $guard < 3000) {
            $guard++;
            $weekday = (int) $current->format("N");
            $date = $current->format("Y-m-d");
            $day_start = new \DateTime($date . " " . $start . ":00", $timezone);
            $day_end = new \DateTime($date . " " . $end . ":00", $timezone);

            if (!in_array($weekday, $workdays, true)) {
                $current->modify("+1 day")->setTime((int) substr($start, 0, 2), (int) substr($start, 3, 2), 0);
                continue;
            }

            if ($current < $day_start) {
                $current = clone $day_start;
            }

            if ($current >= $day_end) {
                $current->modify("+1 day")->setTime((int) substr($start, 0, 2), (int) substr($start, 3, 2), 0);
                continue;
            }

            $available = $day_end->getTimestamp() - $current->getTimestamp();
            $consume = min($remaining, $available);
            $current->modify("+$consume seconds");
            $remaining -= $consume;

            if ($remaining > 0 && $current >= $day_end) {
                $current->modify("+1 day")->setTime((int) substr($start, 0, 2), (int) substr($start, 3, 2), 0);
            }
        }

        $current->setTimezone($utc);
        return $current->format("Y-m-d H:i:s");
    }

    function superops_import_modal_form($client_id = 0) {
        $this->access_only_allowed_members();
        $posted_client_id = (int) $this->request->getPost("client_id");
        $client_id = (int) $client_id;
        if ($posted_client_id > 0) {
            $client_id = $posted_client_id;
        }

        if ($client_id < 1) {
            show_404();
        }

        return $this->template->view("tickets/superops_import_modal", array(
            "client_id" => $client_id
        ));
    }

    function superops_import_dry_run_preview($client_id = 0) {
        $this->access_only_allowed_members();
        $this->_ensure_ticket_fields();
        $posted_client_id = (int) $this->request->getPost("client_id");
        $client_id = (int) $client_id;
        if ($posted_client_id > 0) {
            $client_id = $posted_client_id;
        }
        if ($client_id < 1) {
            echo json_encode(array("success" => false, "message" => "Client is required for import."));
            return;
        }

        if (!isset($_FILES["superops_csv_file"])) {
            echo json_encode(array("success" => false, "message" => "Select a CSV file."));
            return;
        }
        $file = $_FILES["superops_csv_file"];
        if (!(isset($file["tmp_name"]) && is_uploaded_file($file["tmp_name"]))) {
            echo json_encode(array("success" => false, "message" => "Unable to read uploaded file."));
            return;
        }
        $name = strtolower((string) ($file["name"] ?? ""));
        if (substr($name, -4) !== ".csv") {
            echo json_encode(array("success" => false, "message" => "Only CSV files are supported."));
            return;
        }

        $rows = $this->_read_csv_assoc_rows($file["tmp_name"]);
        if (!count($rows)) {
            echo json_encode(array("success" => false, "message" => "No data rows found in file."));
            return;
        }

        $summary = array("rows_total" => count($rows), "create_count" => 0, "update_count" => 0, "skip_count" => 0, "warning_count" => 0);
        $preview_rows = array();

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $source_ticket_id = $this->_csv_value($row, array("Ticket ID", "TicketId", "ticket_id", "ID", "Id"));
            $title = $this->_csv_value($row, array("Subject", "Title", "Summary", "Ticket Title"));
            $description = $this->_csv_value($row, array("Description", "Details", "Issue", "Body"));
            $status_raw = $this->_csv_value($row, array("Status", "Ticket Status"));
            $priority_raw = $this->_csv_value($row, array("Priority", "Severity"));
            $requester_email = $this->_csv_value($row, array("Requester Email", "Contact Email", "Email", "Requester"));
            $requester_name = $this->_csv_value($row, array("Requester Name", "Contact Name", "Requester"));
            $created_at = $this->_parse_csv_datetime($this->_csv_value($row, array("Created At", "Created", "Created Time")));
            $updated_at = $this->_parse_csv_datetime($this->_csv_value($row, array("Updated At", "Modified At", "Updated")));
            $closed_at = $this->_parse_csv_datetime($this->_csv_value($row, array("Closed At", "Resolved At", "Completed At")));

            $warnings = array();
            $action = "skip";
            $reason = "";
            $row_client_id = $this->_find_client_id_for_superops_row($row);
            $resolved_client_id = $client_id;
            if ($row_client_id && $row_client_id !== $client_id) {
                $reason = "Row mapped to different client (#" . $row_client_id . ")";
            } else if (!$source_ticket_id) {
                $reason = "Missing source ticket id";
            } else if (!$title) {
                $reason = "Missing ticket title";
            } else {
                $existing = $this->_find_ticket_by_source("superops", $source_ticket_id);
                if ($existing && (int) ($existing->client_id ?? 0) !== $client_id) {
                    $action = "skip";
                    $reason = "Ticket already linked to another client";
                } else {
                    $action = ($existing && $existing->id) ? "update" : "create";
                    $reason = ($action === "update") ? "Existing mapped ticket" : "New ticket";
                }
            }

            if (!$row_client_id) {
                $warnings[] = "No row mapping found; using selected client";
            }
            if (!$requester_email) {
                $warnings[] = "Requester email missing";
            }
            if (!$created_at) {
                $warnings[] = "Created date missing/invalid";
            }

            if ($action === "create") {
                $summary["create_count"]++;
            } else if ($action === "update") {
                $summary["update_count"]++;
            } else {
                $summary["skip_count"]++;
            }
            $summary["warning_count"] += count($warnings);

            $preview_rows[] = array(
                "line" => $line,
                "action" => $action,
                "reason" => $reason,
                "source_ticket_id" => $source_ticket_id,
                "title" => $title,
                "client_id" => $resolved_client_id,
                "status" => $this->_map_superops_status_to_local($status_raw),
                "priority" => $this->_map_superops_priority_to_local($priority_raw),
                "requester_email" => $requester_email,
                "requester_name" => $requester_name,
                "created_at" => $created_at,
                "updated_at" => $updated_at,
                "closed_at" => $closed_at,
                "description" => $description,
                "warnings" => $warnings
            );
        }

        $result_html = $this->template->view("tickets/superops_import_result", array(
            "summary" => $summary,
            "preview_rows" => $preview_rows,
            "client_id" => $client_id
        ));

        echo json_encode(array("success" => true, "message" => "Dry run complete. No tickets were imported.", "data" => $result_html));
    }

    function superops_import_execute($client_id = 0) {
        $this->access_only_allowed_members();
        $this->_ensure_ticket_fields();
        $posted_client_id = (int) $this->request->getPost("client_id");
        $client_id = (int) $client_id;
        if ($posted_client_id > 0) {
            $client_id = $posted_client_id;
        }
        if ($client_id < 1) {
            echo json_encode(array("success" => false, "message" => "Client is required for import."));
            return;
        }

        if (!isset($_FILES["superops_csv_file"])) {
            echo json_encode(array("success" => false, "message" => "Select a CSV file."));
            return;
        }
        $file = $_FILES["superops_csv_file"];
        if (!(isset($file["tmp_name"]) && is_uploaded_file($file["tmp_name"]))) {
            echo json_encode(array("success" => false, "message" => "Unable to read uploaded file."));
            return;
        }
        $name = strtolower((string) ($file["name"] ?? ""));
        if (substr($name, -4) !== ".csv") {
            echo json_encode(array("success" => false, "message" => "Only CSV files are supported."));
            return;
        }

        $rows = $this->_read_csv_assoc_rows($file["tmp_name"]);
        if (!count($rows)) {
            echo json_encode(array("success" => false, "message" => "No data rows found in file."));
            return;
        }

        $default_ticket_type_id = (int) get_setting("ticket_default_ticket_type");
        if (!$default_ticket_type_id) {
            $first_type = $this->Ticket_types_model->get_details(array("limit" => 1))->getRow();
            $default_ticket_type_id = (int) ($first_type->id ?? 0);
        }
        if ($default_ticket_type_id < 1) {
            echo json_encode(array("success" => false, "message" => "No ticket type configured. Please create at least one ticket type."));
            return;
        }

        $summary = array("rows_total" => count($rows), "created" => 0, "updated" => 0, "skipped" => 0, "errors" => 0);
        foreach ($rows as $row) {
            $source_ticket_id = $this->_csv_value($row, array("Ticket ID", "TicketId", "ticket_id", "ID", "Id"));
            $title = $this->_csv_value($row, array("Subject", "Title", "Summary", "Ticket Title"));
            $description = $this->_csv_value($row, array("Description", "Details", "Issue", "Body"));
            $status_raw = $this->_csv_value($row, array("Status", "Ticket Status"));
            $priority_raw = $this->_csv_value($row, array("Priority", "Severity"));
            $requester_email = $this->_csv_value($row, array("Requester Email", "Contact Email", "Email", "Requester"));
            $created_at = $this->_parse_csv_datetime($this->_csv_value($row, array("Created At", "Created", "Created Time")));
            $updated_at = $this->_parse_csv_datetime($this->_csv_value($row, array("Updated At", "Modified At", "Updated")));
            $closed_at = $this->_parse_csv_datetime($this->_csv_value($row, array("Closed At", "Resolved At", "Completed At")));

            $row_client_id = $this->_find_client_id_for_superops_row($row);
            if ($row_client_id && $row_client_id !== $client_id) {
                $summary["skipped"]++;
                continue;
            }

            $resolved_client_id = $client_id;
            if (!$source_ticket_id || !$title) {
                $summary["skipped"]++;
                continue;
            }

            $status = $this->_map_superops_status_to_local($status_raw);
            $priority = $this->_map_superops_priority_to_local($priority_raw);
            $impact = $priority === "urgent" || $priority === "high" ? "high" : ($priority === "low" ? "low" : "medium");
            $urgency = $impact;
            $requested_by = $this->_find_requester_by_email_for_client($requester_email, $resolved_client_id);

            $ticket_data = array(
                "title" => $title,
                "client_id" => $resolved_client_id,
                "ticket_type_id" => $default_ticket_type_id,
                "created_by" => $requested_by ? $requested_by : 0,
                "requested_by" => $requested_by ? $requested_by : 0,
                "created_at" => $created_at ? $created_at : get_current_utc_time(),
                "last_activity_at" => $updated_at ? $updated_at : ($created_at ? $created_at : get_current_utc_time()),
                "status" => $status,
                "priority" => $priority,
                "impact" => $impact,
                "urgency" => $urgency,
                "source_system" => "superops",
                "source_ticket_id" => $source_ticket_id,
                "source_payload" => json_encode($row),
                "closed_at" => $closed_at
            );

            $existing = $this->_find_ticket_by_source("superops", $source_ticket_id);
            if ($existing && $existing->id) {
                if ((int) $existing->client_id !== $resolved_client_id) {
                    $summary["skipped"]++;
                    continue;
                }
                $saved = $this->Tickets_model->ci_save(clean_data($ticket_data), (int) $existing->id);
                if ($saved) {
                    if ($description) {
                        $this->Ticket_comments_model->ci_save(array(
                            "ticket_id" => (int) $existing->id,
                            "description" => $description,
                            "created_by" => $requested_by ? $requested_by : 0,
                            "created_at" => $updated_at ? $updated_at : get_current_utc_time(),
                            "is_note" => 1,
                            "source" => "api"
                        ));
                    }
                    $summary["updated"]++;
                } else {
                    $summary["errors"]++;
                }
            } else {
                $saved = $this->Tickets_model->ci_save(clean_data($ticket_data));
                if ($saved) {
                    if ($description) {
                        $this->Ticket_comments_model->ci_save(array(
                            "ticket_id" => (int) $saved,
                            "description" => $description,
                            "created_by" => $requested_by ? $requested_by : 0,
                            "created_at" => $created_at ? $created_at : get_current_utc_time(),
                            "is_note" => 1,
                            "source" => "api"
                        ));
                    }
                    $summary["created"]++;
                } else {
                    $summary["errors"]++;
                }
            }
        }

        echo json_encode(array(
            "success" => true,
            "message" => "SuperOps import complete. Created: " . $summary["created"] . ", Updated: " . $summary["updated"] . ", Skipped: " . $summary["skipped"] . ", Errors: " . $summary["errors"] . ".",
            "summary" => $summary
        ));
    }

    function link_client_to_ticket() {

        $ticket_id = $this->request->getPost('ticket_id');
        $client_id = $this->request->getPost('client_id');
        $contact_id = $this->request->getPost('contact_id');

        $validation_array = array(
            "ticket_id" => "required|numeric",
            "client_id" => "required|numeric",
            "contact_id" => "numeric"
        );

        $this->validate_submitted_data($validation_array);

        $this->validate_ticket_access($ticket_id);

        $ticket_data = array(
            "client_id" => $client_id,
            "created_by" => $contact_id ? $contact_id : 0,
            "requested_by" => $contact_id ? $contact_id : 0
        );

        $ticket_data = clean_data($ticket_data);

        $save_id = $this->Tickets_model->ci_save($ticket_data, $ticket_id);

        if ($save_id) {
            echo json_encode(array('success' => true, 'message' => app_lang('record_saved')));

            if ($contact_id) {
                $ticket_comments = $this->Ticket_comments_model->get_details(array("ticket_id" => $ticket_id, "created_by" => 0))->getResult(); // get comments created by unknown client
                foreach ($ticket_comments as $comment) {
                    $comment_data["created_by"] = $contact_id;
                    $this->Ticket_comments_model->ci_save($comment_data, $comment->id);
                }
            }
        } else {
            echo json_encode(array('success' => false, 'message' => app_lang('error_occurred')));
        }
    }
}

/* End of file tickets.php */
/* Location: ./app/controllers/tickets.php */
