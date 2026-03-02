<?php

namespace App\Models;

class Client_email_templates_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'client_email_templates';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $table = $this->db->prefixTable('client_email_templates');
        $where = "";

        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where .= " AND $table.id=$id";
        }

        $client_id = $this->_get_clean_value($options, "client_id");
        if ($client_id) {
            $where .= " AND $table.client_id=$client_id";
        }

        $template_name = $this->_get_clean_value($options, "template_name");
        if ($template_name) {
            $where .= " AND $table.template_name='$template_name'";
        }

        $language = $this->_get_clean_value($options, "language");
        if ($language !== null && $language !== "") {
            $where .= " AND $table.language='$language'";
        }

        $sql = "SELECT $table.*
        FROM $table
        WHERE $table.deleted=0 $where
        ORDER BY $table.id ASC";

        return $this->db->query($sql);
    }
}

