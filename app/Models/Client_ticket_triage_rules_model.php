<?php

namespace App\Models;

class Client_ticket_triage_rules_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = "client_ticket_triage_rules";
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $rules_table = $this->db->prefixTable("client_ticket_triage_rules");
        $users_table = $this->db->prefixTable("users");
        $ticket_types_table = $this->db->prefixTable("ticket_types");

        $where = "";

        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where .= " AND $rules_table.id=$id";
        }

        $client_id = $this->_get_clean_value($options, "client_id");
        if ($client_id) {
            $where .= " AND $rules_table.client_id=$client_id";
        }

        $is_active = $this->_get_clean_value($options, "is_active");
        if ($is_active !== null && $is_active !== "") {
            $where .= " AND $rules_table.is_active=" . (int) $is_active;
        }

        $sql = "SELECT $rules_table.*,
            $ticket_types_table.title AS ticket_type_title,
            CONCAT($users_table.first_name, ' ', $users_table.last_name) AS assignee_name
        FROM $rules_table
        LEFT JOIN $ticket_types_table ON $ticket_types_table.id=$rules_table.ticket_type_id
        LEFT JOIN $users_table ON $users_table.id=$rules_table.assigned_to
        WHERE $rules_table.deleted=0 $where
        ORDER BY $rules_table.sort_order ASC, $rules_table.id ASC";

        return $this->db->query($sql);
    }
}

