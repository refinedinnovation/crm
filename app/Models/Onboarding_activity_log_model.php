<?php

namespace App\Models;

class Onboarding_activity_log_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'onboarding_activity_log';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $onboarding_activity_log_table = $this->db->prefixTable('onboarding_activity_log');
        $users_table = $this->db->prefixTable('users');

        $where = "";

        $onboarding_id = $this->_get_clean_value($options, "onboarding_id");
        if ($onboarding_id) {
            $where .= " AND $onboarding_activity_log_table.onboarding_id=$onboarding_id";
        }

        $client_id = $this->_get_clean_value($options, "client_id");
        if ($client_id) {
            $where .= " AND $onboarding_activity_log_table.client_id=$client_id";
        }

        $limit_offset = "";
        $limit = $this->_get_clean_value($options, "limit");
        if ($limit) {
            $skip = $this->_get_clean_value($options, "skip");
            $skip = $skip ? $skip : 0;
            $limit_offset = " LIMIT $limit OFFSET $skip ";
        }

        $sql = "SELECT $onboarding_activity_log_table.*,
                CONCAT($users_table.first_name, ' ', $users_table.last_name) AS user_name,
                $users_table.image AS user_avatar
        FROM $onboarding_activity_log_table
        LEFT JOIN $users_table ON $users_table.id = $onboarding_activity_log_table.user_id
        WHERE 1=1 $where
        ORDER BY $onboarding_activity_log_table.created_at DESC
        $limit_offset";

        return $this->db->query($sql);
    }
}
