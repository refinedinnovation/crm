<?php

namespace App\Controllers;

class Onboarding_templates extends Security_Controller {

    protected $Onboarding_templates_model;
    protected $Onboarding_template_sections_model;
    protected $Onboarding_template_items_model;

    function __construct() {
        parent::__construct();
        $this->access_only_admin_or_settings_admin();

        $this->Onboarding_templates_model = model('App\Models\Onboarding_templates_model');
        $this->Onboarding_template_sections_model = model('App\Models\Onboarding_template_sections_model');
        $this->Onboarding_template_items_model = model('App\Models\Onboarding_template_items_model');
    }

    // Load onboarding templates list view
    function index() {
        $view_data['can_create_templates'] = true;
        return $this->template->rander("onboarding_templates/templates", $view_data);
    }

    // Templates tab (alias)
    function templates() {
        return $this->index();
    }

    // Load template add/edit modal form (header settings only)
    function modal_form() {
        $this->validate_submitted_data(array(
            "id" => "numeric"
        ));

        $view_data['label_column'] = "col-md-3";
        $view_data['field_column'] = "col-md-9";

        $id = $this->request->getPost('id');
        $view_data['model_info'] = $this->Onboarding_templates_model->get_one($id);

        return $this->template->view('onboarding_templates/modal_form', $view_data);
    }

    // Save template header
    function save() {
        $this->validate_submitted_data(array(
            "id" => "numeric",
            "title" => "required"
        ));

        $id = $this->request->getPost('id');

        $data = array(
            "title" => $this->request->getPost('title'),
            "description" => $this->request->getPost('description'),
            "icon" => $this->request->getPost('icon') ?: 'check-square',
            "color" => $this->request->getPost('color') ?: '#6690F4',
            "is_active" => $this->request->getPost('is_active') ? 1 : 0,
            "sort_order" => $this->request->getPost('sort_order') ?: 0
        );

        if (!$id) {
            $data["created_by"] = $this->login_user->id;
            $data["created_at"] = get_current_utc_time();
        } else {
            $data["updated_at"] = get_current_utc_time();
        }

        $save_id = $this->Onboarding_templates_model->ci_save($data, $id);

        if ($save_id) {
            echo json_encode(array("success" => true, "data" => $this->_row_data($save_id), 'id' => $save_id, 'message' => app_lang('record_saved')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    // Delete/undo template
    function delete() {
        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $id = $this->request->getPost('id');

        if ($this->request->getPost('undo')) {
            if ($this->Onboarding_templates_model->delete($id, true)) {
                echo json_encode(array("success" => true, "data" => $this->_row_data($id), "message" => app_lang('record_undone')));
            } else {
                echo json_encode(array("success" => false, app_lang('error_occurred')));
            }
        } else {
            if ($this->Onboarding_templates_model->delete($id)) {
                echo json_encode(array("success" => true, 'message' => app_lang('record_deleted')));
            } else {
                echo json_encode(array("success" => false, 'message' => app_lang('record_cannot_be_deleted')));
            }
        }
    }

    // Get data for templates list
    function list_data() {
        $list_data = $this->Onboarding_templates_model->get_details()->getResult();
        $result = array();

        foreach ($list_data as $data) {
            $result[] = $this->_make_row($data);
        }

        echo json_encode(array("data" => $result));
    }

    // Get template list row
    private function _row_data($id) {
        $options = array("id" => $id);
        $data = $this->Onboarding_templates_model->get_details($options)->getRow();
        return $this->_make_row($data);
    }

    // Prepare template list row
    private function _make_row($data) {
        $title = "<div class='d-flex align-items-center'>";
        $title .= "<i data-feather='" . $data->icon . "' class='icon-16 me-2' style='color: " . $data->color . "'></i>";
        $title .= $data->title;
        $title .= "</div>";

        $status_badge = $data->is_active
            ? "<span class='badge badge-light'><i data-feather='check' class='icon-14'></i> " . app_lang('active') . "</span>"
            : "<span class='badge bg-secondary'><i data-feather='x' class='icon-14'></i> " . app_lang('inactive') . "</span>";

        // Count sections and items
        $sections = $this->Onboarding_template_sections_model->get_all_where(array(
            "template_id" => $data->id,
            "deleted" => 0
        ))->getResultArray();

        $items = $this->Onboarding_template_items_model->get_all_where(array(
            "template_id" => $data->id,
            "deleted" => 0
        ))->getResultArray();

        $stats = "<span class='badge badge-light me-2'>" . count($sections) . " " . app_lang('sections') . "</span>";
        $stats .= "<span class='badge badge-light'>" . count($items) . " " . app_lang('items') . "</span>";

        // Edit goes to full page editor; View opens the read-only modal preview
        $actions = anchor(get_uri("onboarding_templates/edit/" . $data->id), "<i data-feather='edit' class='icon-16'></i>", array("class" => "btn btn-default btn-sm", "title" => app_lang('edit')))
            . " " . modal_anchor(get_uri("onboarding_templates/view/" . $data->id), "<i data-feather='eye' class='icon-16'></i>", array("class" => "btn btn-default btn-sm", "title" => app_lang('view'), "data-modal-lg" => "1"))
            . " " . js_anchor("<i data-feather='copy' class='icon-16'></i>", array('class' => 'btn btn-default btn-sm', 'title' => app_lang('clone'), "data-id" => $data->id, "data-action-url" => get_uri("onboarding_templates/clone_template"), "data-action" => "delete-confirmation"))
            . " " . js_anchor("<i data-feather='x' class='icon-16'></i>", array('class' => 'btn btn-default btn-sm delete', 'title' => app_lang('delete'), "data-id" => $data->id, "data-action-url" => get_uri("onboarding_templates/delete"), "data-action" => "delete"));

        return array(
            $title,
            $data->description ?: "-",
            $stats,
            $status_badge,
            $actions
        );
    }

    // -------------------------------------------------------
    // Full-page template editor (sections + items)
    // -------------------------------------------------------
    function edit($template_id = 0) {
        if (!$template_id) {
            show_404();
        }

        $template = $this->Onboarding_templates_model->get_one($template_id);
        if (!$template) {
            show_404();
        }

        $view_data['template'] = $template;
        $view_data['sections'] = $this->Onboarding_template_sections_model->get_details(array("template_id" => $template_id))->getResult();
        $view_data['items'] = $this->Onboarding_template_items_model->get_details(array("template_id" => $template_id))->getResult();

        return $this->template->rander('onboarding_templates/edit', $view_data);
    }

    // -------------------------------------------------------
    // SECTION CRUD
    // -------------------------------------------------------

    // Section modal form
    function section_modal_form() {
        $this->validate_submitted_data(array(
            "id" => "numeric",
            "template_id" => "required|numeric"
        ));

        $view_data['label_column'] = "col-md-3";
        $view_data['field_column'] = "col-md-9";

        $id = $this->request->getPost('id');
        $view_data['template_id'] = $this->request->getPost('template_id');

        if ($id) {
            $view_data['model_info'] = $this->Onboarding_template_sections_model->get_one($id);
        } else {
            $view_data['model_info'] = $this->Onboarding_template_sections_model->get_one(0);
        }

        return $this->template->view('onboarding_templates/section_modal_form', $view_data);
    }

    // Save section
    function save_section() {
        $this->validate_submitted_data(array(
            "id" => "numeric",
            "template_id" => "required|numeric",
            "title" => "required"
        ));

        $id = $this->request->getPost('id');
        $template_id = $this->request->getPost('template_id');

        $data = array(
            "template_id" => $template_id,
            "title" => $this->request->getPost('title'),
            "description" => $this->request->getPost('description')
        );

        if (!$id) {
            $data["sort_order"] = $this->Onboarding_template_sections_model->get_next_sort_value($template_id);
        }

        $save_id = $this->Onboarding_template_sections_model->ci_save($data, $id);

        if ($save_id) {
            echo json_encode(array("success" => true, 'id' => $save_id, 'message' => app_lang('record_saved')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    // Delete section
    function delete_section() {
        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $id = $this->request->getPost('id');

        if ($this->request->getPost('undo')) {
            if ($this->Onboarding_template_sections_model->delete($id, true)) {
                echo json_encode(array("success" => true, "message" => app_lang('record_undone')));
            } else {
                echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
            }
        } else {
            if ($this->Onboarding_template_sections_model->delete($id)) {
                // Also delete all items in this section
                $items = $this->Onboarding_template_items_model->get_all_where(array("section_id" => $id))->getResult();
                foreach ($items as $item) {
                    $this->Onboarding_template_items_model->delete($item->id);
                }
                echo json_encode(array("success" => true, 'message' => app_lang('record_deleted')));
            } else {
                echo json_encode(array("success" => false, 'message' => app_lang('record_cannot_be_deleted')));
            }
        }
    }

    // -------------------------------------------------------
    // ITEM CRUD
    // -------------------------------------------------------

    // Item modal form
    function item_modal_form() {
        $this->validate_submitted_data(array(
            "id" => "numeric",
            "section_id" => "required|numeric",
            "template_id" => "required|numeric"
        ));

        $view_data['label_column'] = "col-md-3";
        $view_data['field_column'] = "col-md-9";

        $id = $this->request->getPost('id');
        $view_data['section_id'] = $this->request->getPost('section_id');
        $view_data['template_id'] = $this->request->getPost('template_id');

        if ($id) {
            $view_data['model_info'] = $this->Onboarding_template_items_model->get_one($id);
        } else {
            $view_data['model_info'] = $this->Onboarding_template_items_model->get_one(0);
        }

        return $this->template->view('onboarding_templates/item_modal_form', $view_data);
    }

    // Save item
    function save_item() {
        $this->validate_submitted_data(array(
            "id" => "numeric",
            "section_id" => "required|numeric",
            "template_id" => "required|numeric",
            "title" => "required"
        ));

        $id = $this->request->getPost('id');
        $section_id = $this->request->getPost('section_id');
        $template_id = $this->request->getPost('template_id');
        $field_type = $this->request->getPost('field_type') ?: 'text';

        $data = array(
            "section_id" => $section_id,
            "template_id" => $template_id,
            "title" => $this->request->getPost('title'),
            "description" => $this->request->getPost('description'),
            "field_type" => $field_type,
            "field_options" => $this->request->getPost('field_options'),
            "is_required" => $this->request->getPost('is_required') ? 1 : 0,
            "placeholder" => $this->request->getPost('placeholder'),
            "allowed_file_types" => $this->request->getPost('allowed_file_types'),
            "max_file_size" => $this->request->getPost('max_file_size') ?: 10240
        );

        if (!$id) {
            $data["sort_order"] = $this->Onboarding_template_items_model->get_next_sort_value($section_id);
        }

        $save_id = $this->Onboarding_template_items_model->ci_save($data, $id);

        if ($save_id) {
            echo json_encode(array("success" => true, 'id' => $save_id, 'message' => app_lang('record_saved')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    // Delete item
    function delete_item() {
        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $id = $this->request->getPost('id');

        if ($this->request->getPost('undo')) {
            if ($this->Onboarding_template_items_model->delete($id, true)) {
                echo json_encode(array("success" => true, "message" => app_lang('record_undone')));
            } else {
                echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
            }
        } else {
            if ($this->Onboarding_template_items_model->delete($id)) {
                echo json_encode(array("success" => true, 'message' => app_lang('record_deleted')));
            } else {
                echo json_encode(array("success" => false, 'message' => app_lang('record_cannot_be_deleted')));
            }
        }
    }

    // -------------------------------------------------------
    // View template details (read-only modal preview)
    // -------------------------------------------------------
    function view($template_id = 0) {
        if ($template_id) {
            $view_data['template'] = $this->Onboarding_templates_model->get_one($template_id);
            $view_data['sections'] = $this->Onboarding_template_sections_model->get_details(array("template_id" => $template_id))->getResult();
            $view_data['items'] = $this->Onboarding_template_items_model->get_details(array("template_id" => $template_id))->getResult();

            return $this->template->view('onboarding_templates/view', $view_data);
        }
    }

    // Clone template
    function clone_template() {
        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $template_id = $this->request->getPost('id');

        $new_template_id = $this->Onboarding_templates_model->clone_template($template_id);

        if ($new_template_id) {
            echo json_encode(array("success" => true, "data" => $this->_row_data($new_template_id), 'id' => $new_template_id, 'message' => app_lang('template_cloned_successfully')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    // Get templates dropdown for AJAX
    function get_templates_dropdown() {
        $dropdown = $this->Onboarding_templates_model->get_templates_dropdown();
        echo json_encode($dropdown);
    }
}
