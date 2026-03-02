<?php

namespace App\Models;

class Client_mailboxes_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'client_mailboxes';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $table = $this->db->prefixTable('client_mailboxes');
        $where = "";

        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where .= " AND $table.id=$id";
        }

        $client_id = $this->_get_clean_value($options, "client_id");
        if ($client_id) {
            $where .= " AND $table.client_id=$client_id";
        }

        $incoming_enabled = $this->_get_clean_value($options, "incoming_enabled");
        if ($incoming_enabled !== null && $incoming_enabled !== "") {
            $where .= " AND $table.incoming_enabled=" . (int) $incoming_enabled;
        }

        $outgoing_enabled = $this->_get_clean_value($options, "outgoing_enabled");
        if ($outgoing_enabled !== null && $outgoing_enabled !== "") {
            $where .= " AND $table.outgoing_enabled=" . (int) $outgoing_enabled;
        }

        $is_active = $this->_get_clean_value($options, "is_active");
        if ($is_active !== null && $is_active !== "") {
            $where .= " AND $table.is_active=" . (int) $is_active;
        }

        $sql = "SELECT $table.*
        FROM $table
        WHERE $table.deleted=0 $where
        ORDER BY $table.is_default DESC, $table.id ASC";

        return $this->db->query($sql);
    }

    function get_active_outgoing_profile($client_id = 0) {
        if (!$client_id) {
            return null;
        }

        return $this->get_details(array(
            "client_id" => $client_id,
            "outgoing_enabled" => 1,
            "is_active" => 1
        ))->getRow();
    }

    function get_active_incoming_profiles() {
        return $this->get_details(array(
            "incoming_enabled" => 1,
            "is_active" => 1
        ))->getResult();
    }
}

