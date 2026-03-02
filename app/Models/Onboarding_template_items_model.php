<?php

namespace App\Models;

class Onboarding_template_items_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'onboarding_template_items';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $onboarding_template_items_table = $this->db->prefixTable('onboarding_template_items');
        $onboarding_template_sections_table = $this->db->prefixTable('onboarding_template_sections');

        $where = "";

        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where .= " AND $onboarding_template_items_table.id=$id";
        }

        $section_id = $this->_get_clean_value($options, "section_id");
        if ($section_id) {
            $where .= " AND $onboarding_template_items_table.section_id=$section_id";
        }

        $template_id = $this->_get_clean_value($options, "template_id");
        if ($template_id) {
            $where .= " AND $onboarding_template_items_table.template_id=$template_id";
        }

        $sql = "SELECT $onboarding_template_items_table.*,
                $onboarding_template_sections_table.title AS section_title
        FROM $onboarding_template_items_table
        LEFT JOIN $onboarding_template_sections_table ON $onboarding_template_sections_table.id = $onboarding_template_items_table.section_id
        WHERE $onboarding_template_items_table.deleted=0 $where
        ORDER BY $onboarding_template_items_table.sort_order ASC, $onboarding_template_items_table.id ASC";

        return $this->db->query($sql);
    }

    function get_next_sort_value($section_id) {
        $section_id = $this->_get_clean_value($section_id);

        $onboarding_template_items_table = $this->db->prefixTable('onboarding_template_items');

        $sql = "SELECT $onboarding_template_items_table.sort_order
        FROM $onboarding_template_items_table
        WHERE $onboarding_template_items_table.deleted=0 AND $onboarding_template_items_table.section_id = $section_id
        ORDER BY $onboarding_template_items_table.sort_order DESC LIMIT 1";

        $row = $this->db->query($sql)->getRow();

        if ($row) {
            return $row->sort_order + 1;
        } else {
            return 1000; // Default starting value
        }
    }

    function get_required_items_count($template_id) {
        $template_id = $this->_get_clean_value($template_id);

        $onboarding_template_items_table = $this->db->prefixTable('onboarding_template_items');

        $sql = "SELECT COUNT($onboarding_template_items_table.id) AS total
        FROM $onboarding_template_items_table
        WHERE $onboarding_template_items_table.deleted=0
        AND $onboarding_template_items_table.template_id=$template_id
        AND $onboarding_template_items_table.is_required=1";

        $result = $this->db->query($sql)->getRow();
        return $result ? $result->total : 0;
    }

    function get_total_items_count($template_id) {
        $template_id = $this->_get_clean_value($template_id);

        $onboarding_template_items_table = $this->db->prefixTable('onboarding_template_items');

        $sql = "SELECT COUNT($onboarding_template_items_table.id) AS total
        FROM $onboarding_template_items_table
        WHERE $onboarding_template_items_table.deleted=0
        AND $onboarding_template_items_table.template_id=$template_id";

        $result = $this->db->query($sql)->getRow();
        return $result ? $result->total : 0;
    }
}
