<?php

namespace App\Models;

class Onboarding_templates_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'onboarding_templates';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $onboarding_templates_table = $this->db->prefixTable('onboarding_templates');
        $users_table = $this->db->prefixTable('users');

        $where = "";

        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where .= " AND $onboarding_templates_table.id=$id";
        }

        $is_active = $this->_get_clean_value($options, "is_active");
        if ($is_active !== null) {
            $where .= " AND $onboarding_templates_table.is_active=$is_active";
        }

        $sql = "SELECT $onboarding_templates_table.*,
                CONCAT($users_table.first_name, ' ', $users_table.last_name) AS created_by_user
        FROM $onboarding_templates_table
        LEFT JOIN $users_table ON $users_table.id = $onboarding_templates_table.created_by
        WHERE $onboarding_templates_table.deleted=0 $where
        ORDER BY $onboarding_templates_table.sort_order ASC, $onboarding_templates_table.title ASC";

        return $this->db->query($sql);
    }

    function get_templates_dropdown() {
        $templates = $this->get_all_where(array("deleted" => 0, "is_active" => 1), 0, 0, "sort_order")->getResult();
        $dropdown = array();

        foreach ($templates as $template) {
            $dropdown[] = array("id" => $template->id, "text" => $template->title);
        }

        return $dropdown;
    }

    function clone_template($template_id) {
        $template_id = $this->_get_clean_value($template_id);

        // Get original template
        $template = $this->get_one($template_id);
        if (!$template) {
            return false;
        }

        // Clone template
        $new_template_data = array(
            "title" => $template->title . " (Copy)",
            "description" => $template->description,
            "icon" => $template->icon,
            "color" => $template->color,
            "is_active" => 0, // Inactive by default
            "sort_order" => $template->sort_order,
            "created_by" => session()->get("user_id"),
            "created_at" => get_current_utc_time()
        );

        $new_template_id = $this->ci_save($new_template_data);

        if ($new_template_id) {
            // Clone sections and items
            $Onboarding_template_sections_model = model('App\Models\Onboarding_template_sections_model');
            $Onboarding_template_items_model = model('App\Models\Onboarding_template_items_model');

            $sections = $Onboarding_template_sections_model->get_all_where(array(
                "template_id" => $template_id,
                "deleted" => 0
            ))->getResult();

            foreach ($sections as $section) {
                $new_section_data = array(
                    "template_id" => $new_template_id,
                    "title" => $section->title,
                    "description" => $section->description,
                    "sort_order" => $section->sort_order,
                    "is_collapsible" => $section->is_collapsible
                );

                $new_section_id = $Onboarding_template_sections_model->ci_save($new_section_data);

                if ($new_section_id) {
                    // Clone items for this section
                    $items = $Onboarding_template_items_model->get_all_where(array(
                        "section_id" => $section->id,
                        "deleted" => 0
                    ))->getResult();

                    foreach ($items as $item) {
                        $new_item_data = array(
                            "section_id" => $new_section_id,
                            "template_id" => $new_template_id,
                            "title" => $item->title,
                            "description" => $item->description,
                            "field_type" => $item->field_type,
                            "field_options" => $item->field_options,
                            "is_required" => $item->is_required,
                            "placeholder" => $item->placeholder,
                            "validation_rules" => $item->validation_rules,
                            "allowed_file_types" => $item->allowed_file_types,
                            "max_file_size" => $item->max_file_size,
                            "sort_order" => $item->sort_order
                        );

                        $Onboarding_template_items_model->ci_save($new_item_data);
                    }
                }
            }

            return $new_template_id;
        }

        return false;
    }
}
