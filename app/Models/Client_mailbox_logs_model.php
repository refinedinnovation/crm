<?php

namespace App\Models;

class Client_mailbox_logs_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = "client_mailbox_logs";
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $logs_table = $this->db->prefixTable("client_mailbox_logs");
        $mailboxes_table = $this->db->prefixTable("client_mailboxes");
        $clients_table = $this->db->prefixTable("clients");

        $where = "";

        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where .= " AND $logs_table.id=$id";
        }

        $client_id = $this->_get_clean_value($options, "client_id");
        if ($client_id) {
            $where .= " AND $logs_table.client_id=$client_id";
        }

        $mailbox_id = $this->_get_clean_value($options, "client_mailbox_id");
        if ($mailbox_id) {
            $where .= " AND $logs_table.client_mailbox_id=$mailbox_id";
        }

        $status = $this->_get_clean_value($options, "status");
        if ($status) {
            $where .= " AND $logs_table.status='$status'";
        }

        $time_window = $this->_get_clean_value($options, "time_window");
        if ($time_window === "24h") {
            $where .= " AND $logs_table.executed_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)";
        } else if ($time_window === "7d") {
            $where .= " AND $logs_table.executed_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 7 DAY)";
        }

        $sql = "SELECT $logs_table.*, $mailboxes_table.title AS mailbox_title, $clients_table.company_name
        FROM $logs_table
        LEFT JOIN $mailboxes_table ON $mailboxes_table.id=$logs_table.client_mailbox_id
        LEFT JOIN $clients_table ON $clients_table.id=$logs_table.client_id
        WHERE $logs_table.deleted=0 $where
        ORDER BY $logs_table.id DESC";

        return $this->db->query($sql);
    }
}
