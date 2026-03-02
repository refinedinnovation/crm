<?php

namespace App\Models;

class Onboarding_files_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'onboarding_files';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $onboarding_files_table = $this->db->prefixTable('onboarding_files');
        $users_table = $this->db->prefixTable('users');

        $where = "";

        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where .= " AND $onboarding_files_table.id=$id";
        }

        $onboarding_id = $this->_get_clean_value($options, "onboarding_id");
        if ($onboarding_id) {
            $where .= " AND $onboarding_files_table.onboarding_id=$onboarding_id";
        }

        // item_id is the actual column name (stores template_item_id value)
        $item_id = $this->_get_clean_value($options, "item_id");
        if (!$item_id) {
            $item_id = $this->_get_clean_value($options, "template_item_id");
        }
        if ($item_id) {
            $where .= " AND $onboarding_files_table.item_id=$item_id";
        }

        $sql = "SELECT $onboarding_files_table.*,
                CONCAT($users_table.first_name, ' ', $users_table.last_name) AS uploaded_by_user
        FROM $onboarding_files_table
        LEFT JOIN $users_table ON $users_table.id = $onboarding_files_table.uploaded_by
        WHERE $onboarding_files_table.deleted=0 $where
        ORDER BY $onboarding_files_table.uploaded_at DESC";

        return $this->db->query($sql);
    }
}
