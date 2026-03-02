<?php

namespace App\Controllers;

class Ticket_types extends Security_Controller {

    function __construct() {
        parent::__construct();
        $this->access_only_admin_or_settings_admin();
    }

    function index($tab = "") {
        $this->_ensure_sla_columns();
        $view_data["tab"] = clean_data($tab);
        return $this->template->rander("ticket_types/index", $view_data);
    }

    function modal_form() {
        $this->_ensure_sla_columns();

        $this->validate_submitted_data(array(
            "id" => "numeric"
        ));

        $view_data['model_info'] = $this->Ticket_types_model->get_one($this->request->getPost('id'));
        $view_data['staff_dropdown'] = array("" => "- " . app_lang("assigned_to") . " -") + $this->Users_model->get_dropdown_list(array("first_name", "last_name"), "id", array(
            "deleted" => 0,
            "status" => "active",
            "user_type" => "staff"
        ));
        $view_data['ticket_labels_dropdown'] = array("" => "- " . app_lang("label") . " -") + $this->Labels_model->get_dropdown_list(array("title"), "id", array("context" => "ticket"));
        return $this->template->view('ticket_types/modal_form', $view_data);
    }

    function save() {
        $this->_ensure_sla_columns();

        $this->validate_submitted_data(array(
            "id" => "numeric",
            "title" => "required"
        ));


        $id = $this->request->getPost('id');

        $first_response_hours = $this->_nullable_float($this->request->getPost('first_response_hours'));
        $resolution_hours = $this->_nullable_float($this->request->getPost('resolution_hours'));

        $warning_threshold_1 = (int) $this->request->getPost('warning_threshold_1');
        $warning_threshold_2 = (int) $this->request->getPost('warning_threshold_2');

        if ($warning_threshold_1 < 1 || $warning_threshold_1 > 99) {
            $warning_threshold_1 = 75;
        }
        if ($warning_threshold_2 < 1 || $warning_threshold_2 > 99) {
            $warning_threshold_2 = 90;
        }
        if ($warning_threshold_1 >= $warning_threshold_2) {
            echo json_encode(array("success" => false, "message" => "Warning level 1 must be lower than warning level 2."));
            return;
        }

        $use_business_hours = $this->request->getPost('use_business_hours') ? 1 : 0;
        $business_start_time = trim((string) $this->request->getPost('business_start_time'));
        $business_end_time = trim((string) $this->request->getPost('business_end_time'));
        if (!$this->_is_valid_time_string($business_start_time)) {
            $business_start_time = "09:00";
        }
        if (!$this->_is_valid_time_string($business_end_time)) {
            $business_end_time = "17:00";
        }
        if (strtotime($business_end_time) <= strtotime($business_start_time)) {
            echo json_encode(array("success" => false, "message" => "Business end time must be after start time."));
            return;
        }

        $business_workdays = $this->request->getPost('business_workdays');
        if (!is_array($business_workdays)) {
            $business_workdays = array(1, 2, 3, 4, 5);
        }
        $business_workdays = array_values(array_unique(array_filter(array_map(function ($value) {
            $day = (int) $value;
            return ($day >= 1 && $day <= 7) ? $day : 0;
        }, $business_workdays))));
        if (!count($business_workdays)) {
            $business_workdays = array(1, 2, 3, 4, 5);
        }

        $priority_sla = array();
        $priorities = array("low", "medium", "high", "urgent");
        foreach ($priorities as $priority) {
            $pr_first = $this->_nullable_float($this->request->getPost("priority_{$priority}_first_response_hours"));
            $pr_resolution = $this->_nullable_float($this->request->getPost("priority_{$priority}_resolution_hours"));
            $priority_sla[$priority] = array(
                "first_response_hours" => $pr_first,
                "resolution_hours" => $pr_resolution
            );
        }

        $escalation_enabled = $this->request->getPost('escalation_enabled') ? 1 : 0;
        $escalation_assignee_id = (int) $this->request->getPost('escalation_assignee_id');
        $escalation_team_lead_id = (int) $this->request->getPost('escalation_team_lead_id');
        $escalation_notify_team_lead = $this->request->getPost('escalation_notify_team_lead') ? 1 : 0;
        $escalation_label_id = (int) $this->request->getPost('escalation_label_id');

        if (!$escalation_enabled) {
            $escalation_assignee_id = 0;
            $escalation_team_lead_id = 0;
            $escalation_notify_team_lead = 0;
            $escalation_label_id = 0;
        }

        $data = array(
            "title" => $this->request->getPost('title'),
            "first_response_hours" => $first_response_hours,
            "resolution_hours" => $resolution_hours,
            "warning_threshold_1" => $warning_threshold_1,
            "warning_threshold_2" => $warning_threshold_2,
            "use_business_hours" => $use_business_hours,
            "business_start_time" => $business_start_time,
            "business_end_time" => $business_end_time,
            "business_workdays" => implode(",", $business_workdays),
            "priority_sla" => json_encode($priority_sla),
            "escalation_enabled" => $escalation_enabled,
            "escalation_assignee_id" => $escalation_assignee_id,
            "escalation_team_lead_id" => $escalation_team_lead_id,
            "escalation_notify_team_lead" => $escalation_notify_team_lead,
            "escalation_label_id" => $escalation_label_id
        );
        $save_id = $this->Ticket_types_model->ci_save($data, $id);
        if ($save_id) {
            echo json_encode(array("success" => true, "data" => $this->_row_data($save_id), 'id' => $save_id, 'message' => app_lang('record_saved')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    function delete() {
        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $id = $this->request->getPost('id');
        if ($this->request->getPost('undo')) {
            if ($this->Ticket_types_model->delete($id, true)) {
                echo json_encode(array("success" => true, "data" => $this->_row_data($id), "message" => app_lang('record_undone')));
            } else {
                echo json_encode(array("success" => false, app_lang('error_occurred')));
            }
        } else {
            if ($this->Ticket_types_model->delete($id)) {
                echo json_encode(array("success" => true, 'message' => app_lang('record_deleted')));
            } else {
                echo json_encode(array("success" => false, 'message' => app_lang('record_cannot_be_deleted')));
            }
        }
    }

    function list_data() {
        $this->_ensure_sla_columns();
        $list_data = $this->Ticket_types_model->get_details()->getResult();
        $result = array();
        foreach ($list_data as $data) {
            $result[] = $this->_make_row($data);
        }
        echo json_encode(array("data" => $result));
    }

    function sla_preview() {
        $this->validate_submitted_data(array(
            "created_at" => "required"
        ));

        $created_at = $this->request->getPost("created_at");
        $priority = $this->request->getPost("priority") ? $this->request->getPost("priority") : "medium";
        $settings = $this->_get_posted_sla_settings();

        $first_response_due = $this->_calculate_due_preview($created_at, $settings, $priority, "first_response_hours");
        $resolution_due = $this->_calculate_due_preview($created_at, $settings, $priority, "resolution_hours");

        $warning1 = null;
        $warning2 = null;
        if ($resolution_due && $settings["warning_threshold_1"] > 0) {
            $start_ts = strtotime($created_at);
            $res_ts = strtotime($resolution_due);
            $warning1 = date("Y-m-d H:i:s", (int) round($start_ts + (($res_ts - $start_ts) * ($settings["warning_threshold_1"] / 100))));
        }
        if ($resolution_due && $settings["warning_threshold_2"] > 0) {
            $start_ts = strtotime($created_at);
            $res_ts = strtotime($resolution_due);
            $warning2 = date("Y-m-d H:i:s", (int) round($start_ts + (($res_ts - $start_ts) * ($settings["warning_threshold_2"] / 100))));
        }

        echo json_encode(array(
            "success" => true,
            "preview" => array(
                "first_response_due" => $first_response_due,
                "resolution_due" => $resolution_due,
                "warning_1_at" => $warning1,
                "warning_2_at" => $warning2
            )
        ));
    }

    private function _row_data($id) {
        $options = array("id" => $id);
        $data = $this->Ticket_types_model->get_details($options)->getRow();
        return $this->_make_row($data);
    }

    private function _make_row($data) {
        return array($data->title,
            modal_anchor(get_uri("ticket_types/modal_form"), "<i data-feather='edit' class='icon-16'></i>", array("class" => "edit", "title" => app_lang('edit_ticket_type'), "data-post-id" => $data->id))
            . js_anchor("<i data-feather='x' class='icon-16'></i>", array('title' => app_lang('delete_ticket_type'), "class" => "delete", "data-id" => $data->id, "data-action-url" => get_uri("ticket_types/delete"), "data-action" => "delete"))
        );
    }

    private function _nullable_float($value) {
        if ($value === "" || $value === null) {
            return null;
        }
        return (float) $value;
    }

    private function _is_valid_time_string($time) {
        return (bool) preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', (string) $time);
    }

    private function _ensure_sla_columns() {
        $db = db_connect();
        $table = $db->prefixTable("ticket_types");
        if (!$db->tableExists($table)) {
            return;
        }

        $columns = array_flip($db->getFieldNames($table));
        $queries = array();

        if (!isset($columns["warning_threshold_1"])) {
            $queries[] = "ALTER TABLE $table ADD COLUMN warning_threshold_1 TINYINT(3) NOT NULL DEFAULT 75 AFTER resolution_hours";
        }
        if (!isset($columns["warning_threshold_2"])) {
            $queries[] = "ALTER TABLE $table ADD COLUMN warning_threshold_2 TINYINT(3) NOT NULL DEFAULT 90 AFTER warning_threshold_1";
        }
        if (!isset($columns["use_business_hours"])) {
            $queries[] = "ALTER TABLE $table ADD COLUMN use_business_hours TINYINT(1) NOT NULL DEFAULT 0 AFTER warning_threshold_2";
        }
        if (!isset($columns["business_start_time"])) {
            $queries[] = "ALTER TABLE $table ADD COLUMN business_start_time VARCHAR(5) NOT NULL DEFAULT '09:00' AFTER use_business_hours";
        }
        if (!isset($columns["business_end_time"])) {
            $queries[] = "ALTER TABLE $table ADD COLUMN business_end_time VARCHAR(5) NOT NULL DEFAULT '17:00' AFTER business_start_time";
        }
        if (!isset($columns["business_workdays"])) {
            $queries[] = "ALTER TABLE $table ADD COLUMN business_workdays VARCHAR(20) NOT NULL DEFAULT '1,2,3,4,5' AFTER business_end_time";
        }
        if (!isset($columns["priority_sla"])) {
            $queries[] = "ALTER TABLE $table ADD COLUMN priority_sla LONGTEXT NULL AFTER business_workdays";
        }
        if (!isset($columns["escalation_enabled"])) {
            $queries[] = "ALTER TABLE $table ADD COLUMN escalation_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER priority_sla";
        }
        if (!isset($columns["escalation_assignee_id"])) {
            $queries[] = "ALTER TABLE $table ADD COLUMN escalation_assignee_id INT(11) NOT NULL DEFAULT 0 AFTER escalation_enabled";
        }
        if (!isset($columns["escalation_team_lead_id"])) {
            $queries[] = "ALTER TABLE $table ADD COLUMN escalation_team_lead_id INT(11) NOT NULL DEFAULT 0 AFTER escalation_assignee_id";
        }
        if (!isset($columns["escalation_notify_team_lead"])) {
            $queries[] = "ALTER TABLE $table ADD COLUMN escalation_notify_team_lead TINYINT(1) NOT NULL DEFAULT 0 AFTER escalation_team_lead_id";
        }
        if (!isset($columns["escalation_label_id"])) {
            $queries[] = "ALTER TABLE $table ADD COLUMN escalation_label_id INT(11) NOT NULL DEFAULT 0 AFTER escalation_notify_team_lead";
        }

        foreach ($queries as $query) {
            $db->query($query);
        }

        $tickets_table = $db->prefixTable("tickets");
        if ($db->tableExists($tickets_table)) {
            $ticket_columns = array_flip($db->getFieldNames($tickets_table));
            if (!isset($ticket_columns["sla_warning_level"])) {
                $db->query("ALTER TABLE $tickets_table ADD COLUMN sla_warning_level TINYINT(1) NOT NULL DEFAULT 0 AFTER sla_resolution_breached");
            }
            if (!isset($ticket_columns["sla_escalated"])) {
                $db->query("ALTER TABLE $tickets_table ADD COLUMN sla_escalated TINYINT(1) NOT NULL DEFAULT 0 AFTER sla_warning_level");
            }
        }
    }

    private function _get_posted_sla_settings() {
        $priority_sla = array();
        $priorities = array("low", "medium", "high", "urgent");
        foreach ($priorities as $priority) {
            $priority_sla[$priority] = array(
                "first_response_hours" => $this->_nullable_float($this->request->getPost("priority_{$priority}_first_response_hours")),
                "resolution_hours" => $this->_nullable_float($this->request->getPost("priority_{$priority}_resolution_hours"))
            );
        }

        $workdays = $this->request->getPost("business_workdays");
        if (!is_array($workdays) || !count($workdays)) {
            $workdays = array(1, 2, 3, 4, 5);
        }

        return array(
            "first_response_hours" => $this->_nullable_float($this->request->getPost("first_response_hours")),
            "resolution_hours" => $this->_nullable_float($this->request->getPost("resolution_hours")),
            "warning_threshold_1" => (int) $this->request->getPost("warning_threshold_1"),
            "warning_threshold_2" => (int) $this->request->getPost("warning_threshold_2"),
            "use_business_hours" => $this->request->getPost("use_business_hours") ? 1 : 0,
            "business_start_time" => $this->_is_valid_time_string($this->request->getPost("business_start_time")) ? $this->request->getPost("business_start_time") : "09:00",
            "business_end_time" => $this->_is_valid_time_string($this->request->getPost("business_end_time")) ? $this->request->getPost("business_end_time") : "17:00",
            "business_workdays" => implode(",", array_map('intval', $workdays)),
            "priority_sla" => json_encode($priority_sla)
        );
    }

    private function _calculate_due_preview($created_at, $ticket_type_like, $priority, $field_name) {
        $priority_sla = json_decode(get_array_value($ticket_type_like, "priority_sla"), true);
        $hours = get_array_value($ticket_type_like, $field_name);
        $priority_hours = get_array_value(get_array_value($priority_sla, $priority), $field_name);
        if ($priority_hours !== null && $priority_hours !== "") {
            $hours = (float) $priority_hours;
        }

        if (!$hours) {
            return null;
        }

        $seconds = (float) $hours * 3600;
        if (!get_array_value($ticket_type_like, "use_business_hours")) {
            return date('Y-m-d H:i:s', strtotime($created_at) + $seconds);
        }

        $timezone = new \DateTimeZone(get_setting("timezone"));
        $utc = new \DateTimeZone("UTC");
        $current = new \DateTime($created_at, $utc);
        $current->setTimezone($timezone);

        $start = get_array_value($ticket_type_like, "business_start_time") . ":00";
        $end = get_array_value($ticket_type_like, "business_end_time") . ":00";
        $workdays = explode(",", get_array_value($ticket_type_like, "business_workdays"));
        $workdays = array_map('intval', array_filter($workdays));
        if (!count($workdays)) {
            $workdays = array(1, 2, 3, 4, 5);
        }

        $remaining = (int) round($seconds);
        $guard = 0;
        while ($remaining > 0 && $guard < 3000) {
            $guard++;

            $weekday = (int) $current->format("N");
            $date = $current->format("Y-m-d");
            $dayStart = new \DateTime($date . " " . $start, $timezone);
            $dayEnd = new \DateTime($date . " " . $end, $timezone);

            if (!in_array($weekday, $workdays, true)) {
                $current->modify("+1 day")->setTime((int) substr($start, 0, 2), (int) substr($start, 3, 2), 0);
                continue;
            }
            if ($current < $dayStart) {
                $current = clone $dayStart;
            }
            if ($current >= $dayEnd) {
                $current->modify("+1 day")->setTime((int) substr($start, 0, 2), (int) substr($start, 3, 2), 0);
                continue;
            }

            $available = $dayEnd->getTimestamp() - $current->getTimestamp();
            $consume = min($remaining, $available);
            $current->modify("+$consume seconds");
            $remaining -= $consume;

            if ($remaining > 0 && $current >= $dayEnd) {
                $current->modify("+1 day")->setTime((int) substr($start, 0, 2), (int) substr($start, 3, 2), 0);
            }
        }

        $current->setTimezone($utc);
        return $current->format("Y-m-d H:i:s");
    }

}

/* End of file ticket_types.php */
/* Location: ./app/controllers/ticket_types.php */
