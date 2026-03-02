<?php

namespace App\Models;

class Client_ticket_policies_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = "client_ticket_policies";
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $table = $this->db->prefixTable("client_ticket_policies");
        $where = "";

        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where .= " AND $table.id=$id";
        }

        $client_id = $this->_get_clean_value($options, "client_id");
        if ($client_id) {
            $where .= " AND $table.client_id=$client_id";
        }

        $sql = "SELECT $table.*
        FROM $table
        WHERE $table.deleted=0 $where
        ORDER BY $table.id DESC";

        return $this->db->query($sql);
    }

    function get_one_by_client($client_id = 0) {
        if (!$client_id) {
            return null;
        }

        return $this->get_details(array("client_id" => $client_id))->getRow();
    }
}

