<?php

namespace App\Models;

class Client_onboarding_responses_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'client_onboarding_responses';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $client_onboarding_responses_table = $this->db->prefixTable('client_onboarding_responses');
        $onboarding_template_items_table = $this->db->prefixTable('onboarding_template_items');
        $users_table = $this->db->prefixTable('users');

        $where = "";

        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where .= " AND $client_onboarding_responses_table.id=$id";
        }

        $onboarding_id = $this->_get_clean_value($options, "onboarding_id");
        if ($onboarding_id) {
            $where .= " AND $client_onboarding_responses_table.onboarding_id=$onboarding_id";
        }

        $template_item_id = $this->_get_clean_value($options, "template_item_id");
        if ($template_item_id) {
            $where .= " AND $client_onboarding_responses_table.template_item_id=$template_item_id";
        }

        $client_id = $this->_get_clean_value($options, "client_id");
        if ($client_id) {
            $where .= " AND $client_onboarding_responses_table.client_id=$client_id";
        }

        $sql = "SELECT $client_onboarding_responses_table.*,
                $onboarding_template_items_table.title AS item_title,
                $onboarding_template_items_table.field_type,
                $onboarding_template_items_table.is_required,
                CONCAT($users_table.first_name, ' ', $users_table.last_name) AS completed_by_user
        FROM $client_onboarding_responses_table
        LEFT JOIN $onboarding_template_items_table ON $onboarding_template_items_table.id = $client_onboarding_responses_table.template_item_id
        LEFT JOIN $users_table ON $users_table.id = $client_onboarding_responses_table.completed_by
        WHERE 1=1 $where
        ORDER BY $client_onboarding_responses_table.id ASC";

        return $this->db->query($sql);
    }

    function get_response($onboarding_id, $template_item_id) {
        $onboarding_id = $this->_get_clean_value($onboarding_id);
        $template_item_id = $this->_get_clean_value($template_item_id);

        $options = array(
            "onboarding_id" => $onboarding_id,
            "template_item_id" => $template_item_id
        );

        return $this->get_details($options)->getRow();
    }

    function save_response($onboarding_id, $template_item_id, $response_data) {
        $onboarding_id = $this->_get_clean_value($onboarding_id);
        $template_item_id = $this->_get_clean_value($template_item_id);

        // Get onboarding details
        $Client_onboarding_model = model('App\Models\Client_onboarding_model');
        $onboarding = $Client_onboarding_model->get_one($onboarding_id);

        if (!$onboarding) {
            return false;
        }

        // Check if response exists
        $existing_response = $this->get_response($onboarding_id, $template_item_id);

        $data = array(
            "onboarding_id" => $onboarding_id,
            "item_id" => $template_item_id,
            "template_item_id" => $template_item_id,
            "client_id" => $onboarding->client_id,
            "item_title" => "",
            "response" => get_array_value($response_data, "response_text"),
            "response_text" => get_array_value($response_data, "response_text"),
            "is_completed" => get_array_value($response_data, "is_completed") ? 1 : 0,
            "completed_by" => session()->get("user_id"),
            "completed_at" => get_current_utc_time(),
            "created_at" => get_current_utc_time(),
            "updated_at" => get_current_utc_time()
        );

        // Preserve existing response_files when not explicitly updating them
        $response_files = get_array_value($response_data, "response_files");
        if ($response_files !== null && $response_files !== false) {
            $data["response_files"] = $response_files;
        } elseif ($existing_response && $existing_response->response_files) {
            $data["response_files"] = $existing_response->response_files;
        }

        $response_id = $this->ci_save($data, $existing_response ? $existing_response->id : null);

        if ($response_id) {
            // Update onboarding progress
            $Client_onboarding_model->update_progress($onboarding_id);
        }

        return $response_id;
    }
}
