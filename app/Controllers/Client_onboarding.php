<?php

namespace App\Controllers;

class Client_onboarding extends Security_Controller {

    protected $Client_onboarding_model;
    protected $Client_onboarding_responses_model;
    protected $Onboarding_templates_model;
    protected $Onboarding_template_sections_model;
    protected $Onboarding_template_items_model;
    protected $Onboarding_files_model;
    protected $Onboarding_activity_log_model;

    function __construct() {
        parent::__construct();

        $this->Client_onboarding_model = model('App\Models\Client_onboarding_model');
        $this->Client_onboarding_responses_model = model('App\Models\Client_onboarding_responses_model');
        $this->Onboarding_templates_model = model('App\Models\Onboarding_templates_model');
        $this->Onboarding_template_sections_model = model('App\Models\Onboarding_template_sections_model');
        $this->Onboarding_template_items_model = model('App\Models\Onboarding_template_items_model');
        $this->Onboarding_files_model = model('App\Models\Onboarding_files_model');
        $this->Onboarding_activity_log_model = model('App\Models\Onboarding_activity_log_model');
    }

    // Admin view - all client onboarding checklists
    function index() {
        $this->access_only_team_members();

        $view_data['can_create_checklists'] = $this->login_user->is_admin ? true : false;
        return $this->template->rander("client_onboarding/all_checklists", $view_data);
    }

    // All checklists view (alias for index)
    function all_checklists() {
        return $this->index();
    }

    // Client portal: My Onboarding - shows only the client's own checklists
    function my_onboarding() {
        if ($this->login_user->user_type !== "client") {
            // Staff/admin: redirect to full admin view
            return $this->index();
        }

        $view_data['client_id'] = $this->login_user->client_id;
        return $this->template->rander("client_onboarding/my_onboarding", $view_data);
    }

    // AJAX: list data for client portal (only their own checklists)
    function list_data_for_client() {
        if ($this->login_user->user_type !== "client") {
            echo json_encode(array("data" => array()));
            return;
        }

        $client_id = $this->login_user->client_id;
        $options = array(
            "client_id" => $client_id,
            "status" => $this->request->getPost('status')
        );

        $list_data = $this->Client_onboarding_model->get_details($options)->getResult();
        $result = array();

        foreach ($list_data as $data) {
            $result[] = $this->_make_client_row($data);
        }

        echo json_encode(array("data" => $result));
    }

    // Row for client portal view (no client column, no delete)
    private function _make_client_row($data) {
        $title = "<div class='d-flex align-items-center'>";
        $title .= "<i data-feather='" . $data->template_icon . "' class='icon-16 me-2' style='color: " . $data->template_color . "'></i>";
        $title .= anchor(get_uri("client_onboarding/view/" . $data->id), $data->title);
        $title .= "</div>";

        $progress_class = $data->progress_percentage < 30 ? "bg-danger" : ($data->progress_percentage < 70 ? "bg-warning" : "bg-success");
        $progress = "<div class='progress' style='height:18px;'><div class='progress-bar $progress_class' role='progressbar' style='width:" . $data->progress_percentage . "%'>" . round($data->progress_percentage) . "%</div></div>";
        $progress .= "<small class='text-muted'>" . $data->completed_items . " / " . $data->total_items . " " . app_lang('items_completed') . "</small>";

        if ($data->status == "not_started") { $status_badge = "<span class='badge bg-secondary'>" . app_lang('not_started') . "</span>"; }
        elseif ($data->status == "in_progress") { $status_badge = "<span class='badge bg-info'>" . app_lang('in_progress') . "</span>"; }
        else { $status_badge = "<span class='badge bg-success'>" . app_lang('completed') . "</span>"; }

        $due_date = "-";
        if ($data->due_date && $data->due_date != '0000-00-00') {
            $due_date = format_to_date($data->due_date, false);
            if ($data->status != 'completed' && strtotime($data->due_date) < time()) {
                $due_date = "<span class='text-danger'><i data-feather='alert-circle' class='icon-14 me-1'></i>" . $due_date . "</span>";
            }
        }

        $actions = anchor(get_uri("client_onboarding/view/" . $data->id), "<i data-feather='eye' class='icon-16'></i> " . app_lang('view'), array("class" => "btn btn-primary btn-sm", "title" => app_lang('view')));

        return array($title, $progress, $status_badge, $due_date, $actions);
    }

    // Create new checklist modal
    function modal_form() {
        $this->access_only_admin_or_settings_admin();

        $this->validate_submitted_data(array(
            "id" => "numeric",
            "client_id" => "numeric"
        ));

        $view_data['label_column'] = "col-md-3";
        $view_data['field_column'] = "col-md-9";

        $id = $this->request->getPost('id');
        $client_id = $this->request->getPost('client_id');
        $project_id = $this->request->getPost('project_id');

        if ($id) {
            $view_data['model_info'] = $this->Client_onboarding_model->get_one($id);
        } else {
            $view_data['model_info'] = $this->Client_onboarding_model->get_one(0);
            $view_data['model_info']->client_id = $client_id;
            $view_data['model_info']->project_id = $project_id;
        }

        $view_data['project_id'] = $project_id;

        // Get templates dropdown
        $view_data['templates_dropdown'] = $this->_get_templates_dropdown();

        // Get team members for assignment
        $view_data['team_members_dropdown'] = $this->_get_team_members_dropdown();

        // Get clients dropdown if no client_id
        if (!$client_id) {
            $view_data['clients_dropdown'] = $this->_get_clients_dropdown();
        }

        return $this->template->view('client_onboarding/modal_form', $view_data);
    }

    // Save checklist
    function save() {
        $this->access_only_admin_or_settings_admin();

        $this->validate_submitted_data(array(
            "id" => "numeric",
            "client_id" => "required|numeric",
            "template_id" => "required|numeric"
        ));

        $id = $this->request->getPost('id');
        $client_id = $this->request->getPost('client_id');
        $template_id = $this->request->getPost('template_id');
        $project_id = $this->request->getPost('project_id') ?: null;

        if ($id) {
            // Update existing
            $data = array(
                "title" => $this->request->getPost('title'),
                "assigned_to" => $this->request->getPost('assigned_to'),
                "due_date" => $this->request->getPost('due_date'),
                "updated_at" => get_current_utc_time()
            );

            $save_id = $this->Client_onboarding_model->ci_save($data, $id);
        } else {
            // Create from template
            $template_data = array(
                "title" => $this->request->getPost('title'),
                "assigned_to" => $this->request->getPost('assigned_to'),
                "due_date" => $this->request->getPost('due_date'),
                "project_id" => $project_id
            );

            $save_id = $this->Client_onboarding_model->create_from_template($client_id, $template_id, $template_data);
        }

        if ($save_id) {
            // Send notification email on new checklist creation
            if (!$id) {
                $this->_send_assigned_notification($save_id);
            }
            echo json_encode(array("success" => true, "data" => $this->_row_data($save_id), 'id' => $save_id, 'message' => app_lang('record_saved')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    // Delete checklist
    function delete() {
        $this->access_only_admin_or_settings_admin();

        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $id = $this->request->getPost('id');

        if ($this->request->getPost('undo')) {
            if ($this->Client_onboarding_model->delete($id, true)) {
                echo json_encode(array("success" => true, "data" => $this->_row_data($id), "message" => app_lang('record_undone')));
            } else {
                echo json_encode(array("success" => false, app_lang('error_occurred')));
            }
        } else {
            if ($this->Client_onboarding_model->delete($id)) {
                echo json_encode(array("success" => true, 'message' => app_lang('record_deleted')));
            } else {
                echo json_encode(array("success" => false, 'message' => app_lang('record_cannot_be_deleted')));
            }
        }
    }

    // List all checklists
    function list_data() {
        $this->access_only_team_members();

        $options = array(
            "status" => $this->request->getPost('status'),
            "client_id" => $this->request->getPost('client_id'),
            "assigned_to" => $this->request->getPost('assigned_to')
        );

        $list_data = $this->Client_onboarding_model->get_details($options)->getResult();
        $result = array();

        foreach ($list_data as $data) {
            $result[] = $this->_make_row($data);
        }

        echo json_encode(array("data" => $result));
    }

    // List checklists for a specific project (used in project tab)
    function list_data_for_project($project_id = 0) {
        $this->access_only_team_members();
        validate_numeric_value($project_id);

        $options = array("project_id" => $project_id);
        $list_data = $this->Client_onboarding_model->get_details($options)->getResult();
        $result = array();

        foreach ($list_data as $data) {
            $result[] = $this->_make_project_row($data);
        }

        echo json_encode(array("data" => $result));
    }

    private function _row_data($id) {
        $options = array("id" => $id);
        $data = $this->Client_onboarding_model->get_details($options)->getRow();
        return $this->_make_row($data);
    }

    private function _make_row($data) {
        $client_link = anchor(get_uri("clients/view/" . $data->client_id), $data->company_name);

        $title = "<div class='d-flex align-items-center'>";
        $title .= "<i data-feather='" . $data->template_icon . "' class='icon-16 me-2' style='color: " . $data->template_color . "'></i>";
        $title .= $data->title;
        $title .= "</div>";

        // Progress bar
        $progress_class = "";
        if ($data->progress_percentage < 30) {
            $progress_class = "bg-danger";
        } elseif ($data->progress_percentage < 70) {
            $progress_class = "bg-warning";
        } else {
            $progress_class = "bg-success";
        }

        $progress = "<div class='progress' style='height: 20px;'>";
        $progress .= "<div class='progress-bar $progress_class' role='progressbar' style='width: " . $data->progress_percentage . "%' aria-valuenow='" . $data->progress_percentage . "' aria-valuemin='0' aria-valuemax='100'>";
        $progress .= round($data->progress_percentage) . "%";
        $progress .= "</div>";
        $progress .= "</div>";
        $progress .= "<small class='text-muted mt-1'>" . $data->completed_items . " / " . $data->total_items . " " . app_lang('items_completed') . "</small>";

        // Status badge
        $status_class = "";
        $status_text = "";
        if ($data->status == "not_started") {
            $status_class = "bg-secondary";
            $status_text = app_lang('not_started');
        } elseif ($data->status == "in_progress") {
            $status_class = "bg-info";
            $status_text = app_lang('in_progress');
        } else {
            $status_class = "bg-success";
            $status_text = app_lang('completed');
        }

        $status_badge = "<span class='badge $status_class'>$status_text</span>";

        $assigned_to = $data->assigned_to_user ? $data->assigned_to_user : "-";

        // Due date with overdue indicator
        $due_date = "-";
        if ($data->due_date && $data->due_date != '0000-00-00') {
            $due_date = format_to_date($data->due_date, false);
            if ($data->status != 'completed' && strtotime($data->due_date) < time()) {
                $due_date = "<span class='text-danger'><i data-feather='alert-circle' class='icon-14 me-1'></i>" . $due_date . "</span>";
            }
        }

        $actions = anchor(get_uri("client_onboarding/view/" . $data->id), "<i data-feather='eye' class='icon-16'></i>", array("class" => "btn btn-default btn-sm", "title" => app_lang('view')))
            . " " . modal_anchor(get_uri("client_onboarding/modal_form"), "<i data-feather='edit' class='icon-16'></i>", array("class" => "btn btn-default btn-sm edit", "title" => app_lang('edit'), "data-post-id" => $data->id))
            . " " . js_anchor("<i data-feather='x' class='icon-16'></i>", array('class' => 'btn btn-default btn-sm delete', 'title' => app_lang('delete'), "data-id" => $data->id, "data-action-url" => get_uri("client_onboarding/delete"), "data-action" => "delete"));

        return array(
            $client_link,
            $title,
            $progress,
            $status_badge,
            $assigned_to,
            $due_date,
            $actions
        );
    }

    // Simplified row for project tab (no client column)
    private function _make_project_row($data) {
        $title = "<div class='d-flex align-items-center'>";
        $title .= "<i data-feather='" . $data->template_icon . "' class='icon-16 me-2' style='color: " . $data->template_color . "'></i>";
        $title .= $data->title;
        $title .= "</div>";

        $progress_class = $data->progress_percentage < 30 ? "bg-danger" : ($data->progress_percentage < 70 ? "bg-warning" : "bg-success");
        $progress = "<div class='progress' style='height: 20px;'><div class='progress-bar $progress_class' role='progressbar' style='width: " . $data->progress_percentage . "%'>" . round($data->progress_percentage) . "%</div></div>";
        $progress .= "<small class='text-muted'>" . $data->completed_items . " / " . $data->total_items . " " . app_lang('items_completed') . "</small>";

        if ($data->status == "not_started") {
            $status_badge = "<span class='badge bg-secondary'>" . app_lang('not_started') . "</span>";
        } elseif ($data->status == "in_progress") {
            $status_badge = "<span class='badge bg-info'>" . app_lang('in_progress') . "</span>";
        } else {
            $status_badge = "<span class='badge bg-success'>" . app_lang('completed') . "</span>";
        }

        $assigned_to = $data->assigned_to_user ? $data->assigned_to_user : "-";

        $actions = anchor(get_uri("client_onboarding/view/" . $data->id), "<i data-feather='eye' class='icon-16'></i>", array("class" => "btn btn-default btn-sm", "title" => app_lang('view')))
            . " " . modal_anchor(get_uri("client_onboarding/modal_form"), "<i data-feather='edit' class='icon-16'></i>", array("class" => "btn btn-default btn-sm edit", "title" => app_lang('edit'), "data-post-id" => $data->id))
            . " " . js_anchor("<i data-feather='x' class='icon-16'></i>", array('class' => 'btn btn-default btn-sm delete', 'title' => app_lang('delete'), "data-id" => $data->id, "data-action-url" => get_uri("client_onboarding/delete"), "data-action" => "delete"));

        return array($title, $progress, $status_badge, $assigned_to, $actions);
    }

    // View checklist (for client portal and admin)
    function view($onboarding_id = 0) {
        if (!$onboarding_id) {
            show_404();
        }

        $onboarding = $this->Client_onboarding_model->get_details(array("id" => $onboarding_id))->getRow();
        if (!$onboarding) {
            show_404();
        }

        // Check permissions
        if ($this->login_user->user_type == "client") {
            // Client can only view their own checklists
            if ($onboarding->client_id != $this->login_user->client_id) {
                app_redirect("forbidden");
            }
        } else {
            // All staff can view checklists
            $this->access_only_team_members();
        }

        $view_data['onboarding'] = $onboarding;
        $view_data['is_client'] = $this->login_user->user_type == "client";

        // Get template sections and items
        $view_data['sections'] = $this->Onboarding_template_sections_model->get_details(array(
            "template_id" => $onboarding->template_id
        ))->getResult();

        // Get all items
        $view_data['items'] = $this->Onboarding_template_items_model->get_details(array(
            "template_id" => $onboarding->template_id
        ))->getResult();

        // Get responses
        $view_data['responses'] = $this->Client_onboarding_responses_model->get_details(array(
            "onboarding_id" => $onboarding_id
        ))->getResult();

        // Get activity log
        $view_data['activity_log'] = $this->Onboarding_activity_log_model->get_details(array(
            "onboarding_id" => $onboarding_id,
            "limit" => 20
        ))->getResult();

        return $this->template->rander('client_onboarding/view', $view_data);
    }

    // Save response (for clients filling out checklist)
    function save_response() {
        $this->validate_submitted_data(array(
            "onboarding_id" => "required|numeric",
            "template_item_id" => "required|numeric"
        ));

        $onboarding_id = $this->request->getPost('onboarding_id');
        $template_item_id = $this->request->getPost('template_item_id');

        // Check permission
        $onboarding = $this->Client_onboarding_model->get_one($onboarding_id);
        if ($this->login_user->user_type == "client" && $onboarding->client_id != $this->login_user->client_id) {
            echo json_encode(array("success" => false, 'message' => app_lang('access_denied')));
            return;
        }

        $response_data = array(
            "response_text" => $this->request->getPost('response_text'),
            "is_completed" => $this->request->getPost('is_completed') ? 1 : 0
        );

        $save_id = $this->Client_onboarding_responses_model->save_response($onboarding_id, $template_item_id, $response_data);

        if ($save_id) {
            $updated = $this->Client_onboarding_model->get_one($onboarding_id);

            // Log item completion in activity log
            $is_completed = $this->request->getPost('is_completed');
            $item = $this->Onboarding_template_items_model->get_one($template_item_id);
            $item_title = $item ? $item->title : "Item #$template_item_id";
            $action_desc = $is_completed
                ? "Completed: $item_title"
                : "Unchecked: $item_title";
            $this->_log_activity_item($onboarding_id, $updated->client_id, "item_updated", $action_desc);

            // If checklist just reached 100%, send completion notification
            if ($updated->status == 'completed') {
                $this->_send_completion_notification($onboarding_id);
            }

            echo json_encode(array(
                "success" => true,
                "message" => app_lang('record_saved'),
                "progress" => $updated->progress_percentage,
                "completed_items" => $updated->completed_items,
                "completed_required_items" => $updated->completed_required_items,
                "total_items" => $updated->total_items,
                "status" => $updated->status
            ));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    // Upload file for a checklist item
    function upload_file() {
        $this->validate_submitted_data(array(
            "onboarding_id" => "required|numeric",
            "template_item_id" => "required|numeric"
        ));

        $onboarding_id = $this->request->getPost('onboarding_id');
        $template_item_id = $this->request->getPost('template_item_id');

        $onboarding = $this->Client_onboarding_model->get_one($onboarding_id);
        if (!$onboarding) {
            echo json_encode(array("success" => false, 'message' => app_lang('no_record_found')));
            return;
        }

        // Permission check
        if ($this->login_user->user_type == "client" && $onboarding->client_id != $this->login_user->client_id) {
            echo json_encode(array("success" => false, 'message' => app_lang('access_denied')));
            return;
        }

        $files = $this->request->getFiles();
        if (empty($files) || empty($files['files'])) {
            echo json_encode(array("success" => false, 'message' => app_lang('please_select_a_file')));
            return;
        }

        $file_path = get_setting("onboarding_files_path") ?: "files/onboarding/";
        $upload_dir = getcwd() . '/' . $file_path;
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $uploaded_files = array();
        $file_list = $files['files'];
        if (!is_array($file_list)) {
            $file_list = array($file_list);
        }

        foreach ($file_list as $file) {
            if (!$file->isValid()) continue;

            $original_name = $file->getName();
            $ext = strtolower($file->getExtension());
            $new_name = "onboarding_" . $onboarding_id . "_" . $template_item_id . "_" . uniqid() . "." . $ext;

            if (!is_valid_file_to_upload($original_name)) {
                echo json_encode(array("success" => false, 'message' => app_lang('invalid_file_type')));
                return;
            }

            $file->move($upload_dir, $new_name);

            // Save to onboarding_files table
            $file_data = array(
                "onboarding_id" => $onboarding_id,
                "item_id" => $template_item_id,
                "file_name" => $original_name,
                "file_path" => $file_path . $new_name,
                "file_size" => $file->getSize(),
                "file_type" => $file->getMimeType(),
                "uploaded_by" => $this->login_user->id,
                "uploaded_at" => get_current_utc_time(),
                "deleted" => 0
            );
            $file_id = $this->Onboarding_files_model->ci_save($file_data);

            $uploaded_files[] = array(
                "id" => $file_id,
                "name" => $original_name,
                "size" => $file->getSize()
            );
        }

        if (empty($uploaded_files)) {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
            return;
        }

        // Update response with file info and mark complete
        $existing = $this->Client_onboarding_responses_model->get_response($onboarding_id, $template_item_id);
        $existing_files = ($existing && $existing->response_files) ? json_decode($existing->response_files, true) : array();
        if (!is_array($existing_files)) $existing_files = array();
        $all_files = array_merge($existing_files, $uploaded_files);

        $response_data = array(
            "response_text" => "file_uploaded",
            "is_completed" => 1,
            "response_files" => json_encode($all_files)
        );

        $this->Client_onboarding_responses_model->save_response($onboarding_id, $template_item_id, $response_data);
        $updated = $this->Client_onboarding_model->get_one($onboarding_id);

        // Log activity
        $item = $this->Onboarding_template_items_model->get_one($template_item_id);
        $item_title = $item ? $item->title : "Item #$template_item_id";
        $this->_log_activity_item($onboarding_id, $onboarding->client_id, "file_uploaded", "Uploaded " . count($uploaded_files) . " file(s) for: $item_title");

        if ($updated->status == 'completed') {
            $this->_send_completion_notification($onboarding_id);
        }

        echo json_encode(array(
            "success" => true,
            "message" => app_lang('file_uploaded'),
            "files" => $uploaded_files,
            "progress" => $updated->progress_percentage,
            "completed_items" => $updated->completed_items,
            "completed_required_items" => $updated->completed_required_items,
            "total_items" => $updated->total_items,
            "status" => $updated->status
        ));
    }

    // Download a file by its ID
    function download_file($file_id = 0) {
        validate_numeric_value($file_id);

        $file = $this->Onboarding_files_model->get_one($file_id);
        if (!$file || $file->deleted) {
            show_404();
        }

        // Permission: client can only download their own files
        if ($this->login_user->user_type == "client") {
            $onboarding = $this->Client_onboarding_model->get_one($file->onboarding_id);
            if (!$onboarding || $onboarding->client_id != $this->login_user->client_id) {
                app_redirect("forbidden");
            }
        }

        $file_path = getcwd() . '/' . $file->file_path;
        if (!file_exists($file_path)) {
            show_404();
        }

        helper('download');
        return $this->response->download($file_path, null)->setFileName($file->file_name);
    }

    // Helper functions - return key=>value arrays for form_dropdown()
    private function _get_team_members_dropdown() {
        $team_members = $this->Users_model->get_all_where(array("deleted" => 0, "user_type" => "staff"))->getResult();
        $dropdown = array("" => "- " . app_lang('assign_to') . " -");
        foreach ($team_members as $member) {
            $dropdown[$member->id] = $member->first_name . " " . $member->last_name;
        }
        return $dropdown;
    }

    private function _get_clients_dropdown() {
        $clients = $this->Clients_model->get_all_where(array("deleted" => 0, "is_lead" => 0))->getResult();
        $dropdown = array("" => "- " . app_lang('client') . " -");
        foreach ($clients as $client) {
            $dropdown[$client->id] = $client->company_name;
        }
        return $dropdown;
    }

    private function _get_templates_dropdown() {
        $templates = $this->Onboarding_templates_model->get_all_where(array("deleted" => 0, "is_active" => 1))->getResult();
        $dropdown = array("" => "- " . app_lang('template') . " -");
        foreach ($templates as $template) {
            $dropdown[$template->id] = $template->title;
        }
        return $dropdown;
    }

    // Log activity for item-level events
    private function _log_activity_item($onboarding_id, $client_id, $action_type, $description) {
        $log_data = array(
            "onboarding_id" => $onboarding_id,
            "client_id" => $client_id,
            "user_id" => $this->login_user->id,
            "action" => $action_type,
            "action_type" => $action_type,
            "action_description" => $description,
            "description" => $description,
            "created_at" => get_current_utc_time()
        );
        $this->Onboarding_activity_log_model->ci_save($log_data);
    }

    // Send email notification when checklist is assigned
    private function _send_assigned_notification($onboarding_id) {
        $onboarding = $this->Client_onboarding_model->get_details(array("id" => $onboarding_id))->getRow();
        if (!$onboarding) return;

        // Get primary contact of client
        $contact = $this->Users_model->get_all_where(array(
            "client_id" => $onboarding->client_id,
            "deleted" => 0,
            "user_type" => "client"
        ))->getRow();

        if (!$contact || !$contact->email) return;

        $checklist_url = get_uri("client_onboarding/view/" . $onboarding_id);

        $message  = "<p>Hello " . $contact->first_name . ",</p>";
        $message .= "<p>A new onboarding checklist has been assigned to you: <strong>" . $onboarding->title . "</strong></p>";
        if ($onboarding->due_date && $onboarding->due_date != '0000-00-00') {
            $message .= "<p>Due date: <strong>" . format_to_date($onboarding->due_date, false) . "</strong></p>";
        }
        $message .= "<p><a href='" . $checklist_url . "' style='background:#6690F4;color:#fff;padding:10px 20px;border-radius:4px;text-decoration:none;display:inline-block;'>View Checklist</a></p>";
        $message .= "<p>Please complete this checklist at your earliest convenience.</p>";

        send_app_mail($contact->email, app_lang('onboarding_checklist_assigned') . ": " . $onboarding->title, $message);
    }

    // Send email notification when checklist is 100% complete
    private function _send_completion_notification($onboarding_id) {
        $onboarding = $this->Client_onboarding_model->get_details(array("id" => $onboarding_id))->getRow();
        if (!$onboarding || !get_setting('onboarding_notify_on_completion')) return;

        // Notify the assigned staff member (or admin)
        $notify_user = null;
        if ($onboarding->assigned_to) {
            $notify_user = $this->Users_model->get_one($onboarding->assigned_to);
        }

        // Also notify admins
        $admins = $this->Users_model->get_all_where(array("deleted" => 0, "user_type" => "staff", "is_admin" => 1))->getResult();

        $recipients = array();
        if ($notify_user && $notify_user->email) $recipients[] = $notify_user->email;
        foreach ($admins as $admin) {
            if ($admin->email && !in_array($admin->email, $recipients)) {
                $recipients[] = $admin->email;
            }
        }

        if (empty($recipients)) return;

        $checklist_url = get_uri("client_onboarding/view/" . $onboarding_id);
        $message  = "<p>The onboarding checklist <strong>" . $onboarding->title . "</strong> for <strong>" . $onboarding->company_name . "</strong> has been completed (100%).</p>";
        $message .= "<p><a href='" . $checklist_url . "' style='background:#28a745;color:#fff;padding:10px 20px;border-radius:4px;text-decoration:none;display:inline-block;'>View Checklist</a></p>";

        $subject = app_lang('onboarding_checklist_completed') . ": " . $onboarding->title;
        foreach ($recipients as $email) {
            send_app_mail($email, $subject, $message);
        }
    }
}
