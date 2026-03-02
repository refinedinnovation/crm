<?php

namespace App\Models;

class Onboarding_template_sections_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'onboarding_template_sections';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $onboarding_template_sections_table = $this->db->prefixTable('onboarding_template_sections');

        $where = "";

        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where .= " AND $onboarding_template_sections_table.id=$id";
        }

        $template_id = $this->_get_clean_value($options, "template_id");
        if ($template_id) {
            $where .= " AND $onboarding_template_sections_table.template_id=$template_id";
        }

        $sql = "SELECT $onboarding_template_sections_table.*
        FROM $onboarding_template_sections_table
        WHERE $onboarding_template_sections_table.deleted=0 $where
        ORDER BY $onboarding_template_sections_table.sort_order ASC, $onboarding_template_sections_table.id ASC";

        return $this->db->query($sql);
    }

    function get_next_sort_value($template_id) {
        $template_id = $this->_get_clean_value($template_id);

        $onboarding_template_sections_table = $this->db->prefixTable('onboarding_template_sections');

        $sql = "SELECT $onboarding_template_sections_table.sort_order
        FROM $onboarding_template_sections_table
        WHERE $onboarding_template_sections_table.deleted=0 AND $onboarding_template_sections_table.template_id = $template_id
        ORDER BY $onboarding_template_sections_table.sort_order DESC LIMIT 1";

        $row = $this->db->query($sql)->getRow();

        if ($row) {
            return $row->sort_order + 1;
        } else {
            return 1000; // Default starting value
        }
    }
}
