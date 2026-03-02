<?php

namespace App\Models;

class Client_onboarding_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'client_onboarding';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $client_onboarding_table = $this->db->prefixTable('client_onboarding');
        $clients_table = $this->db->prefixTable('clients');
        $onboarding_templates_table = $this->db->prefixTable('onboarding_templates');
        $users_table = $this->db->prefixTable('users');

        $where = "";

        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where .= " AND $client_onboarding_table.id=$id";
        }

        $client_id = $this->_get_clean_value($options, "client_id");
        if ($client_id) {
            $where .= " AND $client_onboarding_table.client_id=$client_id";
        }

        $template_id = $this->_get_clean_value($options, "template_id");
        if ($template_id) {
            $where .= " AND $client_onboarding_table.template_id=$template_id";
        }

        $status = $this->_get_clean_value($options, "status");
        if ($status) {
            $where .= " AND $client_onboarding_table.status='$status'";
        }

        $assigned_to = $this->_get_clean_value($options, "assigned_to");
        if ($assigned_to) {
            $where .= " AND $client_onboarding_table.assigned_to=$assigned_to";
        }

        $project_id = $this->_get_clean_value($options, "project_id");
        if ($project_id) {
            $where .= " AND $client_onboarding_table.project_id=$project_id";
        }

        $sql = "SELECT $client_onboarding_table.*,
                $clients_table.company_name,
                $onboarding_templates_table.title AS template_title,
                $onboarding_templates_table.icon AS template_icon,
                $onboarding_templates_table.color AS template_color,
                CONCAT($users_table.first_name, ' ', $users_table.last_name) AS assigned_to_user
        FROM $client_onboarding_table
        LEFT JOIN $clients_table ON $clients_table.id = $client_onboarding_table.client_id
        LEFT JOIN $onboarding_templates_table ON $onboarding_templates_table.id = $client_onboarding_table.template_id
        LEFT JOIN $users_table ON $users_table.id = $client_onboarding_table.assigned_to
        WHERE $client_onboarding_table.deleted=0 $where
        ORDER BY $client_onboarding_table.created_at DESC";

        return $this->db->query($sql);
    }

    function create_from_template($client_id, $template_id, $data = array()) {
        $client_id = $this->_get_clean_value($client_id);
        $template_id = $this->_get_clean_value($template_id);

        // Get template
        $Onboarding_templates_model = model('App\Models\Onboarding_templates_model');
        $template = $Onboarding_templates_model->get_one($template_id);

        if (!$template) {
            return false;
        }

        // Get counts
        $Onboarding_template_items_model = model('App\Models\Onboarding_template_items_model');
        $total_items = $Onboarding_template_items_model->get_total_items_count($template_id);
        $required_items = $Onboarding_template_items_model->get_required_items_count($template_id);

        // Create onboarding instance
        $onboarding_data = array(
            "client_id" => $client_id,
            "project_id" => get_array_value($data, "project_id") ?: null,
            "template_id" => $template_id,
            "title" => get_array_value($data, "title") ?: $template->title,
            "status" => "not_started",
            "progress_percentage" => 0.00,
            "total_items" => $total_items,
            "completed_items" => 0,
            "required_items" => $required_items,
            "completed_required_items" => 0,
            "assigned_to" => get_array_value($data, "assigned_to"),
            "due_date" => get_array_value($data, "due_date"),
            "created_by" => session()->get("user_id"),
            "created_at" => get_current_utc_time()
        );

        $onboarding_id = $this->ci_save($onboarding_data);

        if ($onboarding_id) {
            // Log activity
            $this->_log_activity($onboarding_id, $client_id, "created", "Onboarding checklist created");

            return $onboarding_id;
        }

        return false;
    }

    function update_progress($onboarding_id) {
        $onboarding_id = $this->_get_clean_value($onboarding_id);

        // Get onboarding instance
        $onboarding = $this->get_one($onboarding_id);
        if (!$onboarding) {
            return false;
        }

        // Count completed responses
        $Client_onboarding_responses_model = model('App\Models\Client_onboarding_responses_model');
        $responses = $Client_onboarding_responses_model->get_all_where(array(
            "onboarding_id" => $onboarding_id,
            "deleted" => 0
        ))->getResult();

        $completed_items = 0;
        $completed_required_items = 0;

        // Get template items to check which are required
        $Onboarding_template_items_model = model('App\Models\Onboarding_template_items_model');

        foreach ($responses as $response) {
            if ($response->is_completed) {
                $completed_items++;

                // Check if this item is required
                $template_item = $Onboarding_template_items_model->get_one($response->template_item_id);
                if ($template_item && $template_item->is_required) {
                    $completed_required_items++;
                }
            }
        }

        // Calculate progress
        $progress_percentage = 0;
        if ($onboarding->total_items > 0) {
            $progress_percentage = round(($completed_items / $onboarding->total_items) * 100, 2);
        }

        // Determine status
        $status = "not_started";
        if ($completed_items > 0 && $completed_items < $onboarding->total_items) {
            $status = "in_progress";
        } elseif ($completed_items == $onboarding->total_items) {
            $status = "completed";
        }

        // Update onboarding
        $update_data = array(
            "completed_items" => $completed_items,
            "completed_required_items" => $completed_required_items,
            "progress_percentage" => $progress_percentage,
            "status" => $status,
            "updated_at" => get_current_utc_time()
        );

        // Set started_at if first item completed
        if ($completed_items > 0 && !$onboarding->started_at) {
            $update_data["started_at"] = get_current_utc_time();
        }

        // Set completed_at if 100% done
        if ($status == "completed" && !$onboarding->completed_at) {
            $update_data["completed_at"] = get_current_utc_time();
            $this->_log_activity($onboarding_id, $onboarding->client_id, "completed", "Onboarding checklist completed 100%");
        }

        return $this->ci_save($update_data, $onboarding_id);
    }

    private function _log_activity($onboarding_id, $client_id, $action_type, $description, $action_data = array()) {
        $Onboarding_activity_log_model = model('App\Models\Onboarding_activity_log_model');

        $log_data = array(
            "onboarding_id" => $onboarding_id,
            "client_id" => $client_id,
            "user_id" => session()->get("user_id"),
            "action" => $action_type,
            "action_type" => $action_type,
            "action_description" => $description,
            "description" => $description,
            "action_data" => !empty($action_data) ? json_encode($action_data) : null,
            "created_at" => get_current_utc_time()
        );

        return $Onboarding_activity_log_model->ci_save($log_data);
    }

    function get_incomplete_checklists_for_reminder() {
        $client_onboarding_table = $this->db->prefixTable('client_onboarding');
        $clients_table = $this->db->prefixTable('clients');

        $reminder_days = get_setting('onboarding_reminder_days') ?: 3;
        $date_threshold = date('Y-m-d H:i:s', strtotime("-$reminder_days days"));

        $sql = "SELECT $client_onboarding_table.*,
                $clients_table.company_name
        FROM $client_onboarding_table
        LEFT JOIN $clients_table ON $clients_table.id = $client_onboarding_table.client_id
        WHERE $client_onboarding_table.deleted=0
        AND $client_onboarding_table.status IN ('not_started', 'in_progress')
        AND $client_onboarding_table.updated_at < '$date_threshold'
        ORDER BY $client_onboarding_table.created_at ASC";

        return $this->db->query($sql);
    }
}
