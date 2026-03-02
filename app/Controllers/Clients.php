<?php

namespace App\Controllers;

use App\Libraries\App_folders;
use App\Libraries\Excel_import;
use App\Libraries\Dropdown_list;
use App\Libraries\Client;

class Clients extends Security_Controller {
    use App_folders;
    use Excel_import;

    private $client_groups_id_by_title = array();

    function __construct() {
        parent::__construct();

        //check permission to access this module
        $this->init_permission_checker("client");
        $this->Users_model->ensure_requester_profile_fields();
    }

    private function _validate_client_manage_access($client_id = 0) {
        if (!$this->can_edit_clients($client_id)) {
            app_redirect("forbidden");
        }
    }

    private function _validate_client_view_access($client_id = 0) {
        if (!$this->can_view_clients($client_id)) {
            app_redirect("forbidden");
        }
    }

    /* load clients list view */

    function index($tab = "") {
        $this->access_only_allowed_members();

        $view_data = $this->make_access_permissions_view_data();

        $view_data['can_edit_clients'] = $this->can_edit_clients();
        $view_data["show_project_info"] = $this->can_manage_all_projects() && !$this->has_all_projects_restricted_role();

        $view_data["show_own_clients_only_user_id"] = $this->show_own_clients_only_user_id();
        $view_data["allowed_client_groups"] = $this->allowed_client_groups;

        $view_data['tab'] = clean_data($tab);

        return $this->template->rander("clients/index", $view_data);
    }

    private function _validate_view_file_access() {
        if ($this->login_user->user_type == "staff") {
            $this->access_only_allowed_members();
        } else {
            if (!get_setting("client_can_view_files")) {
                app_redirect("forbidden");
            }
        }
    }

    /* load client add/edit modal */

    function modal_form() {
        $client_id = $this->request->getPost('id');
        validate_numeric_value($client_id);
        $this->_validate_client_manage_access($client_id);

        $this->validate_submitted_data(array(
            "id" => "numeric"
        ));

        $view_data['label_column'] = "col-md-3";
        $view_data['field_column'] = "col-md-9";

        $view_data["view"] = $this->request->getPost('view'); //view='details' needed only when loading from the client's details view
        $view_data["ticket_id"] = $this->request->getPost('ticket_id'); //needed only when loading from the ticket's details view and created by unknown client
        $view_data['model_info'] = $this->Clients_model->get_one($client_id);
        $view_data["currency_dropdown"] = $this->_get_currency_dropdown_select2_data();

        $view_data['show_payment_related_fields'] = false;
        if ($this->permission_manager->can_manage_invoices()) {
            $view_data['show_payment_related_fields'] = true;
        }

        //prepare groups dropdown list
        $view_data['groups_dropdown'] = $this->Client_groups_model->get_id_and_text_dropdown(array("title"));

        $team_members_dropdown = $this->Users_model->get_id_and_text_dropdown(array("first_name", "last_name"), array("deleted" => 0, "status" => "active", "user_type" => "staff"));
        $view_data['team_members_dropdown'] = json_encode($team_members_dropdown);

        //prepare label suggestions
        $view_data['label_suggestions'] = $this->make_labels_dropdown("client", $view_data['model_info']->labels);

        //get custom fields
        $view_data["custom_fields"] = $this->Custom_fields_model->get_combined_details("clients", $client_id, $this->login_user->is_admin, $this->login_user->user_type)->getResult();

        return $this->template->view('clients/modal_form', $view_data);
    }

    /* insert or update a client */

    function save() {
        $data = array(
            "client_id" => $this->request->getPost('id'),
            "company_name" =>  $this->request->getPost('company_name'),
            "type" => $this->request->getPost('account_type'),
            "address" => $this->request->getPost('address'),
            "city" => $this->request->getPost('city'),
            "state" => $this->request->getPost('state'),
            "zip" => $this->request->getPost('zip'),
            "country" => $this->request->getPost('country'),
            "phone" => $this->request->getPost('phone'),
            "website" => $this->request->getPost('website'),
            "vat_number" => $this->request->getPost('vat_number'),
            "gst_number" => $this->request->getPost('gst_number'),
            "currency" => $this->request->getPost('currency'),
            "currency_symbol" => $this->request->getPost('currency_symbol'),
            "disable_online_payment" => $this->request->getPost('disable_online_payment'),
            "owner_id" => $this->request->getPost('owner_id'),
            "managers" => $this->request->getPost('managers'),
            "group_ids" => $this->request->getPost('group_ids'),
            "labels" => $this->request->getPost('labels'),
            "contact_email" => $this->request->getPost('contact_email'),
        );
        $client = new Client($this);
        return $client->save_client($data);
    }

    function delete() {
        $id = $this->request->getPost('id');
        $this->_validate_client_manage_access($id);

        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        if ($this->Clients_model->delete_client_and_sub_items($id)) {
            echo json_encode(array("success" => true, 'message' => app_lang('record_deleted')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('record_cannot_be_deleted')));
        }
    }

    /* list of clients, prepared for datatable  */

    function list_data() {
        $this->access_only_allowed_members();
        $custom_fields = $this->Custom_fields_model->get_available_fields_for_table("clients", $this->login_user->is_admin, $this->login_user->user_type);
        $options = array(
            "id" => get_only_numeric_value($this->request->getPost("id")),
            "custom_fields" => $custom_fields,
            "custom_field_filter" => $this->prepare_custom_field_filter_values("clients", $this->login_user->is_admin, $this->login_user->user_type),
            "group_id" => $this->request->getPost("group_id"),
            "show_own_clients_only_user_id" => $this->show_own_clients_only_user_id(),
            "quick_filter" => $this->request->getPost("quick_filter"),
            "created_by" => $this->request->getPost("created_by"),
            "client_groups" => $this->allowed_client_groups,
            "label_id" => $this->request->getPost('label_id')
        );

        $all_options = append_server_side_filtering_commmon_params($options);

        $result = $this->Clients_model->get_details($all_options);

        //by this, we can handel the server side or client side from the app table prams.
        if (get_array_value($all_options, "server_side")) {
            $list_data = get_array_value($result, "data");
        } else {
            $list_data = $result->getResult();
            $result = array();
        }

        $result_data = array();
        foreach ($list_data as $data) {
            $result_data[] = $this->_make_row($data, $custom_fields);
        }

        $result["data"] = $result_data;

        echo json_encode($result);
    }

    /* prepare a row of client list table */

    private function _make_row($data, $custom_fields) {


        $image_url = get_avatar($data->contact_avatar);
        $contact = "<span class='avatar avatar-xs mr10'><img src='$image_url' alt='...'></span> $data->primary_contact";
        $primary_contact = get_client_contact_profile_link($data->primary_contact_id, $contact);

        $group_list = "";
        if ($data->client_groups) {
            $groups = explode(",", $data->client_groups);
            foreach ($groups as $group) {
                if ($group) {
                    $group_list .= "<li>" . $group . "</li>";
                }
            }
        }

        if ($group_list) {
            $group_list = "<ul class='pl15'>" . $group_list . "</ul>";
        }


        $due = 0;
        if ($data->invoice_value) {
            $due = ignor_minor_value($data->invoice_value - $data->payment_received);
        }

        $client_labels = make_labels_view_data($data->labels_list, true);

        $row_data = array(
            $data->id,
            anchor(get_uri("clients/view/" . $data->id), $data->company_name, array("class" => "js-selection-id", "data-id" => $data->id)),
            $data->primary_contact ? $primary_contact : "",
            $data->phone,
            $group_list,
            $client_labels,
            to_decimal_format($data->total_projects),
            to_currency($data->invoice_value, $data->currency_symbol),
            to_currency($data->payment_received, $data->currency_symbol),
            to_currency($due, $data->currency_symbol)
        );

        foreach ($custom_fields as $field) {
            $cf_id = "cfv_" . $field->id;
            $row_data[] = $this->template->view("custom_fields/output_" . $field->field_type, array("value" => $data->$cf_id));
        }

        $row_data[] = modal_anchor(get_uri("clients/modal_form"), "<i data-feather='edit' class='icon-16'></i>", array("class" => "edit", "title" => app_lang('edit_client'), "data-post-id" => $data->id))
            . js_anchor("<i data-feather='x' class='icon-16'></i>", array('title' => app_lang('delete_client'), "class" => "delete", "data-id" => $data->id, "data-action-url" => get_uri("clients/delete"), "data-action" => "delete-confirmation"));

        return $row_data;
    }

    /* load client details view */

    function view($client_id = 0, $tab = "", $folder_id = 0) {
        validate_numeric_value($client_id);
        $this->_validate_client_view_access($client_id);
        $this->restrict_client_access();

        if ($client_id) {
            $options = array("id" => $client_id);
            $client_info = $this->Clients_model->get_details($options)->getRow();
            if ($client_info && !$client_info->is_lead) {

                $view_data = $this->make_access_permissions_view_data();

                $view_data["show_note_info"] = (get_setting("module_note")) ? true : false;
                $view_data["show_event_info"] = (get_setting("module_event")) ? true : false;

                $access_info = $this->get_access_info("expense");
                $view_data["show_expense_info"] = (get_setting("module_expense") && $access_info->access_type == "all") ? true : false;

                $view_data['client_info'] = $client_info;

                $view_data["is_starred"] = strpos($client_info->starred_by, ":" . $this->login_user->id . ":") ? true : false;

                $view_data["tab"] = clean_data($tab);

                $view_data["files_tab"] = "";
                $view_data["folder_id"] = $folder_id;
                if ($tab == "file_manager") {
                    $view_data["files_tab"] = "file_manager";
                }

                $view_data["view_type"] = "";

                //even it's hidden, admin can view all information of client
                $view_data['hidden_menu'] = array("");
                $view_data['show_payment_info'] = true;

                $view_data["can_edit_invoices"] = $this->can_edit_invoices();

                $view_data = array_merge($view_data, $this->_get_details_page_layout_setting());

                return $this->template->rander("clients/view", $view_data);
            } else {
                show_404();
            }
        } else {
            show_404();
        }
    }

    /* add-remove start mark from client */

    function add_remove_star($client_id, $type = "add") {
        validate_numeric_value($client_id);

        if ($client_id) {
            $view_data["client_id"] = clean_data($client_id);

            if ($type === "add") {
                $this->Clients_model->add_remove_star($client_id, $this->login_user->id, $type = "add");
                return $this->template->view('clients/star/starred', $view_data);
            } else {
                $this->Clients_model->add_remove_star($client_id, $this->login_user->id, $type = "remove");
                return $this->template->view('clients/star/not_starred', $view_data);
            }
        }
    }

    function show_my_starred_clients() {
        $view_data["clients"] = $this->Clients_model->get_starred_clients($this->login_user->id, $this->allowed_client_groups)->getResult();
        return $this->template->view('clients/star/clients_list', $view_data);
    }

    /* load projects tab  */

    function projects($client_id) {
        validate_numeric_value($client_id);
        $this->_validate_client_view_access($client_id);
        $this->restrict_client_access();

        $view_data['can_create_projects'] = $this->can_create_projects();
        $view_data["custom_field_headers"] = $this->Custom_fields_model->get_custom_field_headers_for_table("projects", $this->login_user->is_admin, $this->login_user->user_type);
        $view_data["custom_field_filters"] = $this->Custom_fields_model->get_custom_field_filters("projects", $this->login_user->is_admin, $this->login_user->user_type);

        $view_data['client_id'] = clean_data($client_id);
        $view_data['project_statuses'] = $this->Project_status_model->get_details()->getResult();
        return $this->template->view("clients/projects/index", $view_data);
    }

    /* load payments tab  */

    function payments($client_id) {
        validate_numeric_value($client_id);
        $this->_validate_client_view_access($client_id);

        if ($client_id) {
            $view_data["client_info"] = $this->Clients_model->get_one($client_id);
            $view_data['client_id'] = clean_data($client_id);

            $client_wallet_payment_method_info = $this->Payment_methods_model->get_one_with_settings_by_type("client_wallet");

            $view_data['show_client_wallet'] = false;
            if ($this->login_user->user_type === "staff" && $client_wallet_payment_method_info && $client_wallet_payment_method_info->enable_client_wallet) {
                $view_data['show_client_wallet'] = true;
            }

            $view_data["client_wallet_payment_method_info"] = $client_wallet_payment_method_info;
            $view_data['payment_methods_dropdown'] = $this->Payment_methods_model->get_payment_methods_dropdown();

            $can_edit_invoices = false;
            if ($this->can_edit_invoices()) {
                $can_edit_invoices = true;
            }
            $view_data["can_edit_invoices"] = $can_edit_invoices;

            return $this->template->view("clients/payments/index", $view_data);
        }
    }

    /* load invoices tab  */

    function invoices($client_id) {
        validate_numeric_value($client_id);
        $this->_validate_client_view_access($client_id);

        if ($client_id) {
            $view_data["client_info"] = $this->Clients_model->get_one($client_id);
            $view_data['client_id'] = clean_data($client_id);

            $view_data["custom_field_headers"] = $this->Custom_fields_model->get_custom_field_headers_for_table("invoices", $this->login_user->is_admin, $this->login_user->user_type);
            $view_data["custom_field_filters"] = $this->Custom_fields_model->get_custom_field_filters("invoices", $this->login_user->is_admin, $this->login_user->user_type);

            $view_data["can_edit_invoices"] = $this->can_edit_invoices();

            $type_suggestions = array(
                array("id" => "", "text" => "- " . app_lang('type') . " -"),
                array("id" => "invoice", "text" => app_lang("invoice")),
                array("id" => "credit_note", "text" => app_lang("credit_note"))
            );
            $view_data['types_dropdown'] = json_encode($type_suggestions);

            return $this->template->view("clients/invoices/index", $view_data);
        }
    }

    /* load estimates tab  */

    function estimates($client_id) {
        validate_numeric_value($client_id);
        $this->_validate_client_view_access($client_id);

        if ($client_id) {
            $view_data["client_info"] = $this->Clients_model->get_one($client_id);
            $view_data['client_id'] = clean_data($client_id);

            $view_data["custom_field_headers"] = $this->Custom_fields_model->get_custom_field_headers_for_table("estimates", $this->login_user->is_admin, $this->login_user->user_type);
            $view_data["custom_field_filters"] = $this->Custom_fields_model->get_custom_field_filters("estimates", $this->login_user->is_admin, $this->login_user->user_type);

            $access_estimate = $this->get_access_info("estimate");
            $view_data["show_estimate_request_info"] = (get_setting("module_estimate_request") && $access_estimate->access_type == "all") ? true : false;

            return $this->template->view("clients/estimates/estimates", $view_data);
        }
    }

    /* load orders tab  */

    function orders($client_id) {
        validate_numeric_value($client_id);
        $this->_validate_client_view_access($client_id);

        if ($client_id) {
            $view_data["client_info"] = $this->Clients_model->get_one($client_id);
            $view_data['client_id'] = clean_data($client_id);

            $view_data["custom_field_headers"] = $this->Custom_fields_model->get_custom_field_headers_for_table("orders", $this->login_user->is_admin, $this->login_user->user_type);
            $view_data["custom_field_filters"] = $this->Custom_fields_model->get_custom_field_filters("orders", $this->login_user->is_admin, $this->login_user->user_type);

            return $this->template->view("clients/orders/orders", $view_data);
        }
    }

    /* load estimate requests tab  */

    function estimate_requests($client_id) {
        validate_numeric_value($client_id);
        $this->_validate_client_view_access($client_id);

        if ($client_id) {
            $view_data['client_id'] = clean_data($client_id);
            return $this->template->view("clients/estimates/estimate_requests", $view_data);
        }
    }

    /* load files tab */

    function files($client_id, $view_type = "", $folder_id = 0) {
        validate_numeric_value($client_id);
        $this->_validate_view_file_access();

        if ($this->login_user->user_type == "client") {
            $client_id = $this->login_user->client_id;
        }

        $this->_validate_client_view_access($client_id);

        $view_data['client_id'] = clean_data($client_id);
        $view_data['page_view'] = false;

        $view_data['tab'] = "";
        $view_data['folder_id'] = $folder_id;
        if ($view_type == "file_manager") {
            $view_data['tab'] = "file_manager";
        }

        if ($view_type == "page_view") {
            $view_data['page_view'] = true;
            return $this->template->rander("clients/files/index", $view_data);
        } else {
            return $this->template->view("clients/files/index", $view_data);
        }
    }

    /* file upload modal */

    function file_modal_form() {

        $this->validate_submitted_data(array(
            "id" => "numeric",
            "client_id" => "numeric",
            "context_id" => "numeric",
            "folder_id" => "numeric",
        ));

        $view_data['model_info'] = $this->General_files_model->get_one($this->request->getPost('id'));
        $client_id = $this->request->getPost('client_id') ? $this->request->getPost('client_id') : $view_data['model_info']->client_id;

        if (!$client_id  && $this->request->getPost('context_id')) {
            $client_id = $this->request->getPost('context_id');
        }

        if (!$this->_can_upload_file(0, $client_id)) {
            app_redirect("forbidden");
        }

        $this->_validate_client_manage_access($client_id);

        $view_data['client_id'] = $client_id;
        $view_data['folder_id'] = $this->request->getPost('folder_id');
        return $this->template->view('clients/files/modal_form', $view_data);
    }

    /* save file data and move temp file to parmanent file directory */

    function save_file() {

        $this->validate_submitted_data(array(
            "id" => "numeric",
            "client_id" => "numeric|required",
            "folder_id" => "numeric"
        ));

        $client_id = $this->request->getPost('client_id');
        $folder_id = $this->request->getPost('folder_id');

        if (!$this->_can_upload_file($folder_id, $client_id)) {
            app_redirect("forbidden");
        }

        $files = $this->request->getPost("files");
        $success = false;
        $now = get_current_utc_time();

        $target_path = getcwd() . "/" . get_general_file_path("client", $client_id);

        //process the fiiles which has been uploaded by dropzone
        if ($files && get_array_value($files, 0)) {
            foreach ($files as $file) {
                $file_name = $this->request->getPost('file_name_' . $file);
                $file_info = move_temp_file($file_name, $target_path);
                if ($file_info) {
                    $data = array(
                        "client_id" => $client_id,
                        "file_name" => get_array_value($file_info, 'file_name'),
                        "file_id" => get_array_value($file_info, 'file_id'),
                        "service_type" => get_array_value($file_info, 'service_type'),
                        "description" => $this->request->getPost('description_' . $file),
                        "file_size" => $this->request->getPost('file_size_' . $file),
                        "created_at" => $now,
                        "uploaded_by" => $this->login_user->id,
                        "folder_id" => $folder_id,
                        "context" => "client",
                        "context_id" => $client_id
                    );
                    $success = $this->General_files_model->ci_save($data);
                } else {
                    $success = false;
                }
            }
        }


        if ($success) {
            echo json_encode(array("success" => true, 'message' => app_lang('record_saved')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    /* list of files, prepared for datatable  */

    function files_list_data($client_id = 0) {
        validate_numeric_value($client_id);
        $this->_validate_view_file_access();
        $this->_validate_client_view_access($client_id);

        $options = array("client_id" => $client_id, "context" => "client");
        $list_data = $this->General_files_model->get_details($options)->getResult();
        $result = array();
        foreach ($list_data as $data) {
            $result[] = $this->_make_file_row($data);
        }
        echo json_encode(array("data" => $result));
    }

    private function _make_file_row($data) {
        $file_icon = get_file_icon(strtolower(pathinfo($data->file_name, PATHINFO_EXTENSION)));

        $image_url = get_avatar($data->uploaded_by_user_image);
        $uploaded_by = "<span class='avatar avatar-xs mr10'><img src='$image_url' alt='...'></span> $data->uploaded_by_user_name";

        if ($data->uploaded_by_user_type == "staff") {
            $uploaded_by = get_team_member_profile_link($data->uploaded_by, $uploaded_by);
        } else {
            $uploaded_by = get_client_contact_profile_link($data->uploaded_by, $uploaded_by);
        }

        $description = "<div class='float-start'>" .
            js_anchor(remove_file_prefix($data->file_name), array('title' => "", "data-toggle" => "app-modal", "data-sidebar" => "0", "data-group" => "general_files", "data-url" => get_uri("clients/view_file/" . $data->id), "class" => "text-break-space"));

        if ($data->description) {
            $description .= "<div>" . $data->description . "</div></div>";
        } else {
            $description .= "</div>";
        }

        $options = anchor(get_uri("clients/download_file/" . $data->id), "<i data-feather='download-cloud' class='icon-16'></i>", array("title" => app_lang("download")));

        if ($this->login_user->user_type == "staff") {
            $options .= js_anchor("<i data-feather='x' class='icon-16'></i>", array('title' => app_lang('delete_file'), "class" => "delete", "data-id" => $data->id, "data-action-url" => get_uri("clients/delete_file"), "data-action" => "delete-confirmation"));
        }


        return array(
            $data->id,
            "<div data-feather='$file_icon' class='mr10 float-start'></div>" . $description,
            convert_file_size($data->file_size),
            $uploaded_by,
            format_to_datetime($data->created_at),
            $options
        );
    }

    function view_file($file_id = 0) {
        validate_numeric_value($file_id);

        $file_info = $this->_get_file_info($file_id);
        if ($file_info) {

            $view_data = get_file_preview_common_data($file_info, $this->_get_file_path($file_info));
            $view_data['can_comment_on_files'] = false;

            return $this->template->view("clients/files/view", $view_data);
        } else {
            show_404();
        }
    }

    /* download a file */

    function download_file($id) {
        validate_numeric_value($id);

        return $this->_download_file($id);
    }


    /* delete a file */

    function delete_file() {

        $this->validate_submitted_data(array(
            "id" => "numeric|required"
        ));

        $id = $this->request->getPost('id');

        if ($this->_delete_file($id)) {
            echo json_encode(array("success" => true, 'message' => app_lang('record_deleted')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('record_cannot_be_deleted')));
        }
    }

    function contact_profile($contact_id = 0, $tab = "") {
        validate_numeric_value($contact_id);
        $this->access_only_allowed_members_or_contact_personally($contact_id);

        $view_data['user_info'] = $this->Users_model->get_one($contact_id);
        $this->_validate_client_view_access($view_data['user_info']->client_id);
        $view_data['client_info'] = $this->Clients_model->get_one($view_data['user_info']->client_id);
        $view_data['tab'] = clean_data($tab);
        $view_data['can_edit_clients'] = $this->can_edit_clients();
        if ($view_data['user_info']->user_type === "client") {

            $view_data['show_cotact_info'] = true;
            $view_data['show_social_links'] = true;
            $view_data['social_link'] = $this->Social_links_model->get_one($contact_id);
            return $this->template->rander("clients/contacts/view", $view_data);
        } else {
            show_404();
        }
    }

    //show account settings of a user
    function account_settings($contact_id) {
        validate_numeric_value($contact_id);
        $this->access_only_allowed_members_or_contact_personally($contact_id);
        $view_data['user_info'] = $this->Users_model->get_one($contact_id);
        $view_data['can_edit_clients'] = $this->can_edit_clients();
        $this->_validate_client_view_access($view_data['user_info']->client_id);
        return $this->template->view("users/account_settings", $view_data);
    }

    private function _get_hidden_topbar_menus_dropdown() {
        //show following options, so that users can hide them
        $hidden_topbar_menus = array(
            "to_do",
            "favorite_projects",
            "dashboard_customization",
            "quick_add"
        );

        //custom language
        if (!get_setting("disable_language_selector_for_clients")) {
            array_push($hidden_topbar_menus, "language");
        }

        $hidden_topbar_menus_dropdown = array();
        foreach ($hidden_topbar_menus as $menu) {
            $hidden_topbar_menus_dropdown[] = array("id" => $menu, "text" => app_lang($menu));
        }

        return json_encode($hidden_topbar_menus_dropdown);
    }

    //show my preference settings of a team member
    function my_preferences() {
        $view_data["user_info"] = $this->Users_model->get_one($this->login_user->id);

        //language dropdown
        $view_data['language_dropdown'] = array();
        if (!get_setting("disable_language_selector_for_clients")) {
            $view_data['language_dropdown'] = get_language_list();
        }

        $view_data["hidden_topbar_menus_dropdown"] = $this->_get_hidden_topbar_menus_dropdown();

        return $this->template->view("clients/contacts/my_preferences", $view_data);
    }

    function save_my_preferences() {
        //setting preferences
        $settings = array("notification_sound_volume", "disable_push_notification", "disable_keyboard_shortcuts", "reminder_sound_volume", "reminder_snooze_length");

        if (!get_setting("disable_topbar_menu_customization")) {
            array_push($settings, "hidden_topbar_menus");
        }

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            $value = clean_data($value);

            $this->Settings_model->save_setting("user_" . $this->login_user->id . "_" . $setting, $value, "user");
        }

        //there was 3 settings in users table.
        //so, update the users table also

        $user_data = array(
            "enable_web_notification" => $this->request->getPost("enable_web_notification"),
            "enable_email_notification" => $this->request->getPost("enable_email_notification"),
        );

        if (!get_setting("disable_language_selector_for_clients")) {
            $user_data["language"] = $this->request->getPost("personal_language");
        }

        $user_data = clean_data($user_data);

        $this->Users_model->ci_save($user_data, $this->login_user->id);

        try {
            app_hooks()->do_action("app_hook_clients_my_preferences_save_data");
        } catch (\Exception $ex) {
            log_message('error', '[ERROR] {exception}', ['exception' => $ex]);
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function save_personal_language($language) {
        if (!get_setting("disable_language_selector_for_clients") && ($language || $language === "0")) {

            $language = clean_data($language);
            $data["language"] = strtolower($language);

            $this->Users_model->ci_save($data, $this->login_user->id);
        }
    }

    /* load contacts tab  */

    function contacts($client_id = 0) {
        validate_numeric_value($client_id);
        $this->_validate_client_view_access($client_id);
        $this->restrict_client_access();

        $view_data["custom_field_headers"] = $this->Custom_fields_model->get_custom_field_headers_for_table("client_contacts", $this->login_user->is_admin, $this->login_user->user_type);
        $view_data["custom_field_filters"] = $this->Custom_fields_model->get_custom_field_filters("client_contacts", $this->login_user->is_admin, $this->login_user->user_type);

        $view_data['can_edit_clients'] = $this->can_edit_clients();

        return $this->template->view("clients/contacts/index", $view_data);
    }

    /* contact add modal */

    function add_new_contact_modal_form() {
        $this->_validate_client_manage_access();

        $view_data['model_info'] = $this->Users_model->get_one(0);
        $view_data['model_info']->client_id = $this->request->getPost('client_id');

        $view_data['add_type'] = $this->request->getPost('add_type');

        $this->_validate_client_manage_access($view_data['model_info']->client_id);

        $view_data["available_menus"] = get_available_menus_for_clients_dropdown();

        $view_data["custom_fields"] = $this->Custom_fields_model->get_combined_details("client_contacts", $view_data['model_info']->id, $this->login_user->is_admin, $this->login_user->user_type)->getResult();
        return $this->template->view('clients/contacts/modal_form', $view_data);
    }

    /* load contact's general info tab view */

    function contact_general_info_tab($contact_id = 0) {
        validate_numeric_value($contact_id);

        if ($contact_id) {
            $this->access_only_allowed_members_or_contact_personally($contact_id);

            $view_data['model_info'] = $this->Users_model->get_one($contact_id);
            $this->_validate_client_view_access($view_data['model_info']->client_id);
            $view_data["custom_fields"] = $this->Custom_fields_model->get_combined_details("client_contacts", $contact_id, $this->login_user->is_admin, $this->login_user->user_type)->getResult();

            $view_data['label_column'] = "col-md-2";
            $view_data['field_column'] = "col-md-10";
            $view_data['can_edit_clients'] = $this->can_edit_clients($view_data['model_info']->client_id);
            return $this->template->view('clients/contacts/contact_general_info_tab', $view_data);
        }
    }

    /* load contact's company info tab view */

    function company_info_tab($client_id = 0) {
        validate_numeric_value($client_id);

        if ($client_id) {
            $this->_validate_client_view_access($client_id);

            $view_data['model_info'] = $this->Clients_model->get_one($client_id);
            $view_data['groups_dropdown'] = $this->Client_groups_model->get_id_and_text_dropdown(array("title"));

            $view_data["custom_fields"] = $this->Custom_fields_model->get_combined_details("clients", $client_id, $this->login_user->is_admin, $this->login_user->user_type)->getResult();

            $view_data['label_column'] = "col-md-2";
            $view_data['field_column'] = "col-md-10";
            $view_data['can_edit_clients'] = $this->can_edit_clients($client_id);

            $team_members_dropdown = $this->Users_model->get_id_and_text_dropdown(array("first_name", "last_name"), array("deleted" => 0, "status" => "active", "user_type" => "staff"));
            $view_data['team_members_dropdown'] = json_encode($team_members_dropdown);


            $view_data["currency_dropdown"] = $this->_get_currency_dropdown_select2_data();
            $view_data['label_suggestions'] = $this->make_labels_dropdown("client", $view_data['model_info']->labels);

            return $this->template->view('clients/contacts/company_info_tab', $view_data);
        }
    }

    /* load contact's social links tab view */

    function contact_social_links_tab($contact_id = 0) {
        validate_numeric_value($contact_id);

        if ($contact_id) {
            $this->access_only_allowed_members_or_contact_personally($contact_id);

            $contact_info = $this->Users_model->get_one($contact_id);
            $this->_validate_client_view_access($contact_info->client_id);

            $view_data['user_id'] = clean_data($contact_id);
            $view_data['user_type'] = "client";
            $view_data['model_info'] = $this->Social_links_model->get_one($contact_id);
            $view_data['can_edit_clients'] = $this->can_edit_clients();
            return $this->template->view('users/social_links', $view_data);
        }
    }

    /* insert/upadate a contact */

    function save_contact() {
        $data = array(
            "first_name" => $this->request->getPost('first_name'),
            "last_name" => $this->request->getPost('last_name'),
            "client_id" => $this->request->getPost('client_id'),
            "contact_id" => $this->request->getPost('contact_id'),
            "email" => $this->request->getPost('email'),
            "login_password" => $this->request->getPost('login_password'),
            "phone" => $this->request->getPost('phone'),
            "skype" => $this->request->getPost('skype'),
            "job_title" => $this->request->getPost('job_title'),
            "office365_upn" => $this->request->getPost('office365_upn'),
            "department" => $this->request->getPost('department'),
            "manager_name" => $this->request->getPost('manager_name'),
            "manager_email" => $this->request->getPost('manager_email'),
            "office_location" => $this->request->getPost('office_location'),
            "employee_id" => $this->request->getPost('employee_id'),
            "mobile_phone" => $this->request->getPost('mobile_phone'),
            "gender" => $this->request->getPost('gender'),
            "note" => $this->request->getPost('note'),
            "is_primary_contact" => $this->request->getPost('is_primary_contact'),
            "client_permissions" => $this->request->getPost('client_permissions'),
            "can_access_everything" => $this->request->getPost('can_access_everything'),
            "specific_permissions" => $this->request->getPost('specific_permissions'),
            "email_login_details" => $this->request->getPost('email_login_details'),
        );

        $client = new Client($this);
        $client->save_client_contact($data);
    }

    //save social links of a contact
    function save_contact_social_links($contact_id = 0) {
        $contact_id = clean_data($contact_id);

        $this->access_only_allowed_members_or_contact_personally($contact_id);

        $contact_info = $this->Users_model->get_one($contact_id);
        $this->_validate_client_manage_access($contact_info->client_id);

        $id = 0;

        //find out, the user has existing social link row or not? if found update the row otherwise add new row.
        $has_social_links = $this->Social_links_model->get_one($contact_id);
        if (isset($has_social_links->id)) {
            $id = $has_social_links->id;
        }

        $social_link_data = array(
            "facebook" => $this->request->getPost('facebook'),
            "twitter" => $this->request->getPost('twitter'),
            "linkedin" => $this->request->getPost('linkedin'),
            "digg" => $this->request->getPost('digg'),
            "youtube" => $this->request->getPost('youtube'),
            "pinterest" => $this->request->getPost('pinterest'),
            "instagram" => $this->request->getPost('instagram'),
            "github" => $this->request->getPost('github'),
            "tumblr" => $this->request->getPost('tumblr'),
            "vine" => $this->request->getPost('vine'),
            "whatsapp" => $this->request->getPost('whatsapp'),
            "user_id" => $contact_id,
            "id" => $id ? $id : $contact_id
        );

        $social_link_data = clean_data($social_link_data);

        $this->Social_links_model->ci_save($social_link_data, $id);
        echo json_encode(array("success" => true, 'message' => app_lang('record_updated')));
    }

    //save account settings of a client contact (user)
    function save_account_settings($user_id) {
        validate_numeric_value($user_id);
        $this->access_only_allowed_members_or_contact_personally($user_id);

        $contact_info = $this->Users_model->get_one($user_id);

        //user must be a client user
        if (!$contact_info || $contact_info->user_type != "client") {
            echo json_encode(array("success" => false, 'message' => app_lang('something_went_wrong')));
            exit();
        }

        $this->_validate_client_manage_access($contact_info->client_id);

        $account_data = array();

        $email = $this->request->getPost('email');
        $password = $this->request->getPost("password");
        $disable_login = $this->request->getPost('disable_login');

        $this->validate_submitted_data(array(
            "email" => "required|valid_email|max_length[100]"
        ));

        //don't update email if the email is same. 

        //client can't use any existing email address of any other user
        //allowed team members can updte email address if it is using by any other client user
        if ($email && trim(strtolower($contact_info->email)) != trim(strtolower($email))) {
            if ($this->Users_model->is_email_exists($email)) {
                if ($this->login_user->user_type == "client") {
                    echo json_encode(array("success" => false, 'message' => app_lang('something_went_wrong')));
                } else {
                    echo json_encode(array("success" => false, 'message' => app_lang('duplicate_email')));
                }
                exit();
            }
            $account_data['email'] = $email;
        }


        //only allowed members can disable login
        if ($this->login_user->user_type == "staff" && ($this->login_user->is_admin || $this->can_edit_clients())) {
            $account_data['disable_login'] = $disable_login;
        }

        $account_data = clean_data($account_data);

        $success = false;

        if (count($account_data) && $this->Users_model->ci_save($account_data, $user_id)) {
            $success = true;
        }

        if ($success || count($account_data) == 0) {
            $success = true;
        }


        //don't reset password if user doesn't entered any password
        if ($success && $email && $password) {
            $email_updated = $this->Users_model->update_password($email, password_hash($password, PASSWORD_DEFAULT));

            //only allowed members can send login details email
            if ($email_updated && $this->login_user->user_type == "staff" && $this->request->getPost('email_login_details') && !$disable_login) {
                $client = new Client($this);
                $client->email_login_details($user_id, $email, $password);
            }
        }


        if ($success) {
            echo json_encode(array("success" => true, 'message' => app_lang('record_updated')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    private function _email_login_details($user_id, $email, $password) {

        if (get_setting("disable_client_login") == "1") {
            return false;
        }

        $contact_info = $this->Users_model->get_one($user_id);
        if (!$contact_info || $contact_info->user_type != "client" || !$email || !$password) {
            return false;
        }

        $email_template = $this->Email_templates_model->get_final_template("login_info", true);

        $user_language = $contact_info->language;
        $parser_data["SIGNATURE"] = get_array_value($email_template, "signature_$user_language") ? get_array_value($email_template, "signature_$user_language") : get_array_value($email_template, "signature_default");
        $parser_data["USER_FIRST_NAME"] = clean_data($contact_info->first_name);
        $parser_data["USER_LAST_NAME"] = clean_data($contact_info->last_name);
        $parser_data["USER_LOGIN_EMAIL"] = $email;
        $parser_data["USER_LOGIN_PASSWORD"] = $password;
        $parser_data["DASHBOARD_URL"] = base_url();
        $parser_data["LOGO_URL"] = get_logo_url();

        $message = get_array_value($email_template, "message_$user_language") ? get_array_value($email_template, "message_$user_language") : get_array_value($email_template, "message_default");
        $subject = get_array_value($email_template, "subject_$user_language") ? get_array_value($email_template, "subject_$user_language") : get_array_value($email_template, "subject_default");

        $message = $this->parser->setData($parser_data)->renderString($message);
        $subject = $this->parser->setData($parser_data)->renderString($subject);
        send_app_mail($email, $subject, $message);
    }

    //save profile image of a contact
    function save_profile_image($user_id = 0) {
        validate_numeric_value($user_id);
        $this->access_only_allowed_members_or_contact_personally($user_id);
        $user_info = $this->Users_model->get_one($user_id);
        $this->_validate_client_manage_access($user_info->client_id);

        //process the the file which has uploaded by dropzone
        $profile_image = str_replace("~", ":", $this->request->getPost("profile_image"));

        if ($profile_image) {
            $profile_image = serialize(move_temp_file("avatar.png", get_setting("profile_image_path"), "", $profile_image));

            //delete old file
            delete_app_files(get_setting("profile_image_path"), array(@unserialize($user_info->image)));

            $image_data = array("image" => $profile_image);
            $this->Users_model->ci_save($image_data, $user_id);
            echo json_encode(array("success" => true, 'message' => app_lang('profile_image_changed')));
        }

        //process the the file which has uploaded using manual file submit
        if ($_FILES) {
            $profile_image_file = get_array_value($_FILES, "profile_image_file");
            $image_file_name = get_array_value($profile_image_file, "tmp_name");
            $image_file_size = get_array_value($profile_image_file, "size");
            if ($image_file_name) {
                if (!$this->check_profile_image_dimension($image_file_name)) {
                    echo json_encode(array("success" => false, 'message' => app_lang('profile_image_error_message')));
                    exit();
                }

                $profile_image = serialize(move_temp_file("avatar.png", get_setting("profile_image_path"), "", $image_file_name, "", "", false, $image_file_size));

                //delete old file
                if ($user_info->image) {
                    delete_app_files(get_setting("profile_image_path"), array(@unserialize($user_info->image)));
                }

                $image_data = array("image" => $profile_image);
                $this->Users_model->ci_save($image_data, $user_id);
                echo json_encode(array("success" => true, 'message' => app_lang('profile_image_changed'), "reload_page" => true));
            }
        }
    }

    /* delete or undo a contact */

    function delete_contact() {
        if (!$this->can_edit_clients()) {
            app_redirect("forbidden");
        }

        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $id = $this->request->getPost('id');

        $contact_info = $this->Users_model->get_one($id);
        $this->_validate_client_manage_access($contact_info->client_id);

        if ($this->Users_model->delete($id)) {
            echo json_encode(array("success" => true, 'message' => app_lang('record_deleted')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('record_cannot_be_deleted')));
        }
    }

    /* list of contacts, prepared for datatable  */

    function contacts_list_data($client_id = 0, $is_mobile = 0) {
        validate_numeric_value($client_id);
        $this->_validate_client_view_access($client_id);

        $custom_fields = $this->Custom_fields_model->get_available_fields_for_table("client_contacts", $this->login_user->is_admin, $this->login_user->user_type);

        $options = array(
            "user_type" => "client",
            "client_id" => $client_id,
            "custom_fields" => $custom_fields,
            "show_own_clients_only_user_id" => $this->show_own_clients_only_user_id(),
            "custom_field_filter" => $this->prepare_custom_field_filter_values("client_contacts", $this->login_user->is_admin, $this->login_user->user_type),
            "quick_filter" => $this->request->getPost("quick_filter"),
            "client_groups" => $this->allowed_client_groups
        );

        $all_options = append_server_side_filtering_commmon_params($options);

        $result = $this->Users_model->get_details($all_options);

        //by this, we can handel the server side or client side from the app table prams.
        if (get_array_value($all_options, "server_side")) {
            $list_data = get_array_value($result, "data");
        } else {
            $list_data = $result->getResult();
            $result = array();
        }

        $hide_primary_contact_label = false;
        if (!$client_id) {
            $hide_primary_contact_label = true;
        }

        $result_data = array();
        foreach ($list_data as $data) {
            $result_data[] = $this->_make_contact_row($data, $custom_fields, $hide_primary_contact_label, $is_mobile);
        }

        $result["data"] = $result_data;

        echo json_encode($result);
    }

    /* return a row of contact list table */

    private function _contact_row_data($id) {
        $custom_fields = $this->Custom_fields_model->get_available_fields_for_table("client_contacts", $this->login_user->is_admin, $this->login_user->user_type);
        $options = array(
            "id" => $id,
            "user_type" => "client",
            "custom_fields" => $custom_fields
        );
        $data = $this->Users_model->get_details($options)->getRow();
        return $this->_make_contact_row($data, $custom_fields);
    }

    /* prepare a row of contact list table */

    private function _make_contact_row($data, $custom_fields, $hide_primary_contact_label = false, $is_mobile = 0) {
        $full_name = $data->first_name . " " . $data->last_name . " ";
        $primary_contact = "";
        $primary_contact_class = "";
        if ($data->is_primary_contact == "1" && !$hide_primary_contact_label) {
            if ($is_mobile) {
                $primary_contact_class = "primary-contact";
            } else {
                $primary_contact = "<span class='bg-info badge text-white'>" . app_lang('primary_contact') . "</span>";
            }
        }

        $image_url = get_avatar($data->image);
        $user_avatar = "<span class='avatar avatar-xs $primary_contact_class'><img src='$image_url' alt='...'></span>";

        $removal_request_pending = "";
        if ($this->login_user->user_type == "staff" && $data->requested_account_removal) {
            $removal_request_pending = "<span class='bg-danger badge'>" . app_lang("removal_request_pending") . "</span>";
        }

        $contact_link = anchor(get_uri("clients/contact_profile/" . $data->id), $full_name . $primary_contact) . $removal_request_pending;
        if ($this->login_user->user_type === "client") {
            $contact_link = $full_name; //don't show clickable link to client
        }

        $client_info = $this->Clients_model->get_one($data->client_id);

        $contact_permissions = modal_anchor(get_uri("clients/contact_permissions_modal_form"), "<i data-feather='key' class='icon-16'></i>", array("class" => "edit", "title" => app_lang('user_permissions'), "data-post-id" => $data->id));

        $phone = '';
        if ($data->phone) {
            $phone = "
                <div class='mt5'>
                    <span class='text-off'>
                        <i data-feather='phone' class='icon-14 mr5 mt0'></i>
                    </span>
                    " . $data->phone . "
                </div>";
        }

        $email_and_phone = "";

        if ($is_mobile) {
            $user_avatar = "
                <div class='box-wrapper'>
                    <div class='box-avatar hover mr0'>" . $user_avatar . "</div>
                </div>";

            $contact_link =  "
                <div class='box-wrapper'>
                    <div class='box'>
                        <div class='box-content align-content-center'>
                            " . $contact_link . "
                            <div class='text-off'>" . $data->job_title . "</div>
                        </div>
                    </div>
                </div>";

            $email_and_phone = "<div class='box-wrapper'>
                <div class='box'>
                    <div class='box-content'>
                        <div>
                            <span class='text-off'>
                                <i data-feather='mail' class='icon-14 mr5 mt0'></i>
                            </span>
                            <span class='text-wrap'>" . $data->email . "</span>
                        </div>
                            " . $phone . "
                    </div>
                </div>
            </div>";
        }

        $row_data = array(
            $user_avatar,
            $contact_link,
            $email_and_phone,
            anchor(get_uri("clients/view/" . $data->client_id), $client_info->company_name),
            $data->job_title,
            $data->email,
            $data->phone ? $data->phone : "-",
            $data->skype ? $data->skype : "-",
            $contact_permissions,
            $data->last_online ? format_to_datetime($data->last_online) : "-",
        );

        foreach ($custom_fields as $field) {
            $cf_id = "cfv_" . $field->id;
            $row_data[] = $this->template->view("custom_fields/output_" . $field->field_type, array("value" => $data->$cf_id));
        }

        $send_message_button = "";
        $change_permission_button = "";
        if ($is_mobile) {
            // $send_message_button = modal_anchor(get_uri("messages/modal_form/" . $data->id), "<i data-feather='mail' class='icon-16'></i> ", array("title" => app_lang('send_message'), "class" => "edit"));
            $change_permission_button = $contact_permissions;
        }

        $row_data[] = $send_message_button . $change_permission_button . js_anchor("<i data-feather='x' class='icon-16'></i>", array('title' => app_lang('delete_contact'), "class" => "delete", "data-id" => "$data->id", "data-action-url" => get_uri("clients/delete_contact"), "data-action" => "delete", "data-action" => "delete-confirmation"));

        return $row_data;
    }

    /* open invitation modal */

    function invitation_modal() {
        if (get_setting("disable_user_invitation_option_by_clients") && $this->login_user->user_type == "client") {
            app_redirect("forbidden");
        }

        $this->validate_submitted_data(array(
            "client_id" => "required|numeric"
        ));

        $client_id = $this->request->getPost('client_id');
        $this->_validate_client_manage_access($client_id);

        $view_data["client_info"] = $this->Clients_model->get_one($client_id);

        $view_data["available_menus"] = get_available_menus_for_clients_dropdown();
        $view_data['label_column'] = "col-md-3";
        $view_data['field_column'] = "col-md-9";

        return $this->template->view('clients/contacts/invitation_modal', $view_data);
    }

    //send a client contact invitation to an email address
    function send_invitation() {
        if (get_setting("disable_user_invitation_option_by_clients") && $this->login_user->user_type == "client") {
            app_redirect("forbidden");
        }

        $this->validate_submitted_data(array(
            "client_id" => "required|numeric",
            "email" => "required|valid_email|max_length[100]"
        ));

        $client_id = $this->request->getPost('client_id');
        $this->_validate_client_manage_access($client_id);

        $email = clean_data(trim($this->request->getPost('email')));

        if ($this->Users_model->is_email_exists($email, $client_id)) {
            if ($this->login_user->user_type == "client") {
                echo json_encode(array("success" => false, 'message' => app_lang('something_went_wrong')));
            } else {
                echo json_encode(array("success" => false, 'message' => app_lang('duplicate_email')));
            }
            exit();
        }

        $can_access_everything = $this->request->getPost('can_access_everything');
        $specific_permissions = $this->request->getPost('specific_permissions');

        if ($can_access_everything == 1) {
            $client_permission = 'all';
        } else {
            $client_permission = clean_data($specific_permissions);
        }

        if (!$client_permission) {
            echo json_encode(array("success" => false, 'message' => app_lang('permission_is_required')));
            exit();
        }

        $code = make_random_string();

        $verification_data = array(
            "type" => "invitation",
            "code" => $code,
            "params" => serialize(array(
                "email" => $email,
                "type" => "client",
                "client_id" => $client_id,
                "expire_time" => time() + (24 * 60 * 60), //make the invitation url with 24hrs validity
                "client_permissions" => $client_permission
            ))
        );

        $save_id = $this->Verification_model->ci_save($verification_data);
        if (!$save_id) {
            echo json_encode(array('success' => false, 'message' => app_lang('error_occurred')));
            exit();
        }

        $email_template = $this->Email_templates_model->get_final_template("client_contact_invitation"); //use default template since sending new invitation

        $parser_data["INVITATION_SENT_BY"] =  clean_data($this->login_user->first_name . " " . $this->login_user->last_name);
        $parser_data["SIGNATURE"] = $email_template->signature;
        $parser_data["SITE_URL"] = get_uri();
        $parser_data["LOGO_URL"] = get_logo_url();
        $parser_data['INVITATION_URL'] = get_uri("signup/accept_invitation/" . $code);

        //send invitation email
        $message = $this->parser->setData($parser_data)->renderString($email_template->message);
        $subject = $this->parser->setData($parser_data)->renderString($email_template->subject);

        if (send_app_mail($email, $subject, $message)) {
            echo json_encode(array('success' => true, 'message' => app_lang("invitation_sent")));
        } else {
            echo json_encode(array('success' => false, 'message' => app_lang('error_occurred')));
        }
    }

    /* only visible to client  */

    function users() {
        if ($this->login_user->user_type === "client") {
            $view_data['client_id'] = $this->login_user->client_id;
            return $this->template->rander("clients/contacts/users", $view_data);
        }
    }

    /* show keyboard shortcut modal form */

    function keyboard_shortcut_modal_form() {
        return $this->template->view('team_members/keyboard_shortcut_modal_form');
    }


    /* import clients */

    private function _validate_excel_import_access() {
        return $this->_validate_client_manage_access();
    }

    private function _get_controller_slag() {
        return "clients";
    }

    private function _get_custom_field_context() {
        return "clients";
    }

    private function _get_headers_for_import() {
        return array(
            array("name" => "company_name", "required" => true, "required_message" => app_lang("import_client_error_company_name_field_required")),
            array("name" => "type", "required" => true, "required_message" => app_lang("import_error_type_field_required"), "custom_validation" => function ($type, $row_data) {
                $type = trim(strtolower($type));
                if ($type !== "person" && $type !== "organization") {
                    return array("error" => app_lang("import_error_invalid_type"));
                }
            }),
            array("name" => "contact_first_name", "custom_validation" => function ($contact_first_name, $row_data) {
                //if there is contact first name then the contact last name is required
                if (get_array_value($row_data, "3") && !$contact_first_name) {
                    return array("error" => app_lang("import_client_error_contact_name"));
                }
            }),
            array("name" => "contact_last_name", "custom_validation" => function ($contact_last_name, $row_data) {
                //if there is contact first name then the contact last name is required
                if (get_array_value($row_data, "2") && !$contact_last_name) {
                    return array("error" => app_lang("import_client_error_contact_name"));
                }
            }),
            array("name" => "contact_email", "required" => true, "required_message" => app_lang("import_client_error_contact_email"), "custom_validation" => function ($value, $row_data) {
                //checking duplicate email
                if ($this->Users_model->is_email_exists($value)) {
                    return array("error" => app_lang("duplicate_email"));
                }
            }),
            array("name" => "address"),
            array("name" => "city"),
            array("name" => "state"),
            array("name" => "zip"),
            array("name" => "country"),
            array("name" => "phone"),
            array("name" => "website"),
            array("name" => "vat_number"),
            array("name" => "client_groups"),
            array("name" => "currency"),
            array("name" => "currency_symbol")
        );
    }

    function download_sample_excel_file() {
        $this->access_only_allowed_members();
        return $this->download_app_files(get_setting("system_file_path"), serialize(array(array("file_name" => "import-clients-sample.xlsx"))));
    }

    private function _init_required_data_before_starting_import() {

        $client_groups = $this->Client_groups_model->get_details()->getResult();
        $client_groups_id_by_title = array();
        foreach ($client_groups as $group) {
            $client_groups_id_by_title[$group->title] = $group->id;
        }

        $this->client_groups_id_by_title = $client_groups_id_by_title;
    }

    private function _save_a_row_of_excel_data($row_data) {
        $now = get_current_utc_time();

        $client_data_array = $this->_prepare_client_data($row_data);
        $client_data = get_array_value($client_data_array, "client_data");
        $client_contact_data = get_array_value($client_data_array, "client_contact_data");
        $custom_field_values_array = get_array_value($client_data_array, "custom_field_values_array");

        //couldn't prepare valid data
        if (!($client_data && count($client_data) > 1)) {
            return false;
        }

        if (!isset($client_data["owner_id"])) {
            $client_data["owner_id"] = $this->login_user->id;
        }

        //found information about client, add some additional info
        $client_data["created_date"] = $now;
        $client_contact_data["created_at"] = $now;

        //save client data
        $saved_id = $this->Clients_model->ci_save($client_data);
        if (!$saved_id) {
            return false;
        }

        //save custom fields
        $this->_save_custom_fields($saved_id, $custom_field_values_array);

        //add client id to contact data
        $client_contact_data["client_id"] = $saved_id;
        $this->Users_model->ci_save($client_contact_data);
        return true;
    }

    private function _prepare_client_data($row_data) {

        $client_data = array();
        $client_contact_data = array("user_type" => "client", "is_primary_contact" => 1, "client_permissions" => "all");
        $custom_field_values_array = array();

        foreach ($row_data as $column_index => $value) {
            if (!$value) {
                continue;
            }

            $column_name = $this->_get_column_name($column_index);
            if ($column_name == "company_name") {
                $client_data["company_name"] = $value;
            } else if ($column_name == "type") {
                $type = strtolower(trim($value));
                $client_data["type"] = $type;
            } else if ($column_name == "contact_first_name") {
                $client_contact_data["first_name"] = $value;
            } else if ($column_name == "contact_last_name") {
                $client_contact_data["last_name"] = $value;
            } else if ($column_name == "contact_email") {
                $client_contact_data["email"] = $value;
            } else if ($column_name == "client_groups") {
                if ($value) {
                    $groups = "";
                    $groups_array = explode(",", $value);
                    foreach ($groups_array as $group) {
                        //get existing groups, if not create new one and add the id
                        $group_id = get_array_value($this->client_groups_id_by_title, trim($group));

                        if ($groups) {
                            $groups .= ",";
                        }

                        if ($group_id) {
                            $groups .= $group_id;
                        } else {
                            $data = array("title" => trim($group));
                            $client_group_id = $this->Client_groups_model->ci_save($data);
                            $groups .= $client_group_id;
                            $this->client_groups_id_by_title[trim($group)] = $client_group_id;
                        }
                    }

                    $client_data["group_ids"] = $groups;
                }
            } else if (strpos($column_name, 'cf') !== false) {
                $this->_prepare_custom_field_values_array($column_name, $value, $custom_field_values_array);
            } else {
                $client_data[$column_name] = $value;
            }
        }

        return array(
            "client_data" => $client_data,
            "client_contact_data" => $client_contact_data,
            "custom_field_values_array" => $custom_field_values_array
        );
    }

    function gdpr() {
        $view_data["user_info"] = $this->Users_model->get_one($this->login_user->id);
        return $this->template->view("clients/contacts/gdpr", $view_data);
    }

    function export_my_data() {
        if (get_setting("enable_gdpr") && get_setting("allow_clients_to_export_their_data")) {
            $user_info = $this->Users_model->get_one($this->login_user->id);

            $txt_file_name = $user_info->first_name . " " . $user_info->last_name . ".txt";

            $data = $this->_make_export_data($user_info);

            $handle = fopen($txt_file_name, "w");
            fwrite($handle, $data);
            fclose($handle);

            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename=' . basename($txt_file_name));
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($txt_file_name));
            readfile($txt_file_name);

            //delete local file
            if (file_exists($txt_file_name)) {
                unlink($txt_file_name);
            }

            exit;
        }
    }

    private function _make_export_data($user_info) {
        $required_general_info_array = array("first_name", "last_name", "email", "job_title", "phone", "gender", "skype", "created_at");

        $data = strtoupper(app_lang("general_info")) . "\n";

        //add general info
        foreach ($required_general_info_array as $field) {
            if ($user_info->$field) {
                if ($field == "created_at") {
                    $data .= app_lang("created") . ": " . format_to_datetime($user_info->$field) . "\n";
                } else if ($field == "gender") {
                    $data .= app_lang($field) . ": " . ucfirst($user_info->$field) . "\n";
                } else if ($field == "skype") {
                    $data .= "Skype: " . ucfirst($user_info->$field) . "\n";
                } else {
                    $data .= app_lang($field) . ": " . $user_info->$field . "\n";
                }
            }
        }

        $data .= "\n\n";
        $data .= strtoupper(app_lang("client_info")) . "\n";

        //add company info
        $client_info = $this->Clients_model->get_one($user_info->client_id);
        $required_client_info_array = array("company_name", "address", "city", "state", "zip", "country", "phone", "website", "vat_number");
        foreach ($required_client_info_array as $field) {
            if ($client_info->$field) {
                $data .= app_lang($field) . ": " . $client_info->$field . "\n";
            }
        }

        $data .= "\n\n";
        $data .= strtoupper(app_lang("social_links")) . "\n";

        //add social links
        $social_links = $this->Social_links_model->get_one($user_info->id);

        unset($social_links->id);
        unset($social_links->user_id);
        unset($social_links->deleted);

        foreach ($social_links as $key => $value) {
            if ($value) {
                $data .= ucfirst($key) . ": " . $value . "\n";
            }
        }

        return $data;
    }

    function request_my_account_removal() {
        if (get_setting("enable_gdpr") && get_setting("clients_can_request_account_removal")) {

            $user_id = $this->login_user->id;
            $data = array("requested_account_removal" => 1);
            $this->Users_model->ci_save($data, $user_id);

            $client_id = $this->Users_model->get_one($user_id)->client_id;
            log_notification("client_contact_requested_account_removal", array("client_id" => $client_id), $user_id);

            $this->session->setFlashdata("success_message", app_lang("estimate_submission_message"));
            app_redirect("clients/contact_profile/$user_id/gdpr");
        }
    }

    /* load expenses tab  */

    function expenses($client_id) {
        $this->can_access_expenses();
        $this->_validate_client_view_access($client_id);

        if ($client_id) {
            $view_data["client_info"] = $this->Clients_model->get_one($client_id);
            $view_data['client_id'] = clean_data($client_id);

            $view_data["custom_field_headers"] = $this->Custom_fields_model->get_custom_field_headers_for_table("expenses", $this->login_user->is_admin, $this->login_user->user_type);
            $view_data["custom_field_filters"] = $this->Custom_fields_model->get_custom_field_filters("expenses", $this->login_user->is_admin, $this->login_user->user_type);

            return $this->template->view("clients/expenses/index", $view_data);
        }
    }

    function contracts($client_id) {
        validate_numeric_value($client_id);
        $this->access_only_allowed_members();

        if ($client_id) {
            $view_data["client_info"] = $this->Clients_model->get_one($client_id);
            $view_data['client_id'] = $client_id;

            $view_data["custom_field_headers"] = $this->Custom_fields_model->get_custom_field_headers_for_table("contracts", $this->login_user->is_admin, $this->login_user->user_type);
            $view_data["custom_field_filters"] = $this->Custom_fields_model->get_custom_field_filters("contracts", $this->login_user->is_admin, $this->login_user->user_type);

            return $this->template->view("clients/contracts/contracts", $view_data);
        }
    }

    function clients_list() {
        $this->access_only_allowed_members();

        $view_data["custom_field_filters"] = $this->Custom_fields_model->get_custom_field_filters("clients", $this->login_user->is_admin, $this->login_user->user_type);

        $access_info = $this->get_access_info("invoice");
        $view_data["show_invoice_info"] = (get_setting("module_invoice") && $access_info->access_type == "all") ? true : false;
        $view_data["custom_field_headers"] = $this->Custom_fields_model->get_custom_field_headers_for_table("clients", $this->login_user->is_admin, $this->login_user->user_type);

        $groups_dropdown =  $this->Client_groups_model->get_id_and_text_dropdown(array("title"), array("deleted" => 0), "- " . app_lang("client_groups") . " -");
        $view_data['groups_dropdown'] = json_encode($groups_dropdown);

        $view_data['can_edit_clients'] = $this->can_edit_clients();

        $team_members_dropdown = $this->Users_model->get_id_and_text_dropdown(array("first_name", "last_name"), array("deleted" => 0, "status" => "active", "user_type" => "staff"),  "- " . app_lang("owner") . " -");
        $view_data['team_members_dropdown'] = json_encode($team_members_dropdown);

        $view_data['labels_dropdown'] = json_encode($this->make_labels_dropdown("client", "", true));

        return $this->template->view("clients/clients_list", $view_data);
    }

    private function make_access_permissions_view_data() {

        $access_invoice = $this->get_access_info("invoice");
        $view_data["show_invoice_info"] = (get_setting("module_invoice") && $access_invoice->access_type == "all") ? true : false;

        $access_estimate = $this->get_access_info("estimate");
        $view_data["show_estimate_info"] = (get_setting("module_estimate") && $access_estimate->access_type == "all") ? true : false;

        $view_data["show_estimate_request_info"] = (get_setting("module_estimate_request") && $access_estimate->access_type == "all") ? true : false;

        $access_order = $this->get_access_info("order");
        $view_data["show_order_info"] = (get_setting("module_order") && $access_order->access_type == "all") ? true : false;

        $access_proposal = $this->get_access_info("proposal");
        $view_data["show_proposal_info"] = (get_setting("module_proposal") && $access_proposal->access_type == "all") ? true : false;

        $access_ticket = $this->get_access_info("ticket");
        $view_data["show_ticket_info"] = (get_setting("module_ticket") && $access_ticket->access_type == "all") ? true : false;

        $access_contract = $this->get_access_info("contract");
        $view_data["show_contract_info"] = (get_setting("module_contract") && $access_contract->access_type == "all") ? true : false;
        $view_data["show_project_info"] = !$this->has_all_projects_restricted_role();

        $access_subscription = $this->get_access_info("subscription");
        $view_data["show_subscription_info"] = (get_setting("module_subscription") && $access_subscription->access_type == "all") ? true : false;

        return $view_data;
    }

    function proposals($client_id) {
        validate_numeric_value($client_id);
        $this->access_only_allowed_members();

        if ($client_id) {
            $view_data["client_info"] = $this->Clients_model->get_one($client_id);
            $view_data['client_id'] = $client_id;

            $view_data["custom_field_headers"] = $this->Custom_fields_model->get_custom_field_headers_for_table("proposals", $this->login_user->is_admin, $this->login_user->user_type);
            $view_data["custom_field_filters"] = $this->Custom_fields_model->get_custom_field_filters("proposals", $this->login_user->is_admin, $this->login_user->user_type);

            return $this->template->view("clients/proposals/proposals", $view_data);
        }
    }

    function switch_account($user_id) {
        validate_numeric_value($user_id);
        $this->access_only_clients();

        $options = array(
            'id' => $user_id,
            'email' => $this->login_user->email,
            'status' => 'active',
            'deleted' => 0,
            'disable_login' => 0,
            'user_type' => 'client'
        );

        $user_info = $this->Users_model->get_one_where($options);
        if (!$user_info->id) {
            show_404();
        }

        $session = \Config\Services::session();
        $session->set('user_id', $user_info->id);

        app_redirect('dashboard');
    }

    function subscriptions($client_id) {
        validate_numeric_value($client_id);
        $this->_validate_client_view_access($client_id);

        if ($client_id) {
            $view_data["client_info"] = $this->Clients_model->get_one($client_id);
            $view_data['client_id'] = $client_id;

            $view_data["can_edit_subscriptions"] = $this->can_edit_subscriptions();

            $view_data["custom_field_headers"] = $this->Custom_fields_model->get_custom_field_headers_for_table("subscriptions", $this->login_user->is_admin, $this->login_user->user_type);
            $view_data["custom_field_filters"] = $this->Custom_fields_model->get_custom_field_filters("subscriptions", $this->login_user->is_admin, $this->login_user->user_type);

            return $this->template->view("clients/subscriptions/index", $view_data);
        }
    }

    function contact_permissions($contact_id) {
        validate_numeric_value($contact_id);

        $user_info = $this->Users_model->get_one($contact_id);
        $this->_validate_client_manage_access($user_info->client_id);
        $view_data["available_menus"] = get_available_menus_for_clients_dropdown();
        $view_data["user_info"] = $user_info;
        $view_data['label_column'] = "col-md-2";
        $view_data['field_column'] = "col-md-10";
        return $this->template->view("clients/contacts/contact_permissions", $view_data);
    }

    function save_contact_permissions($contact_id) {
        validate_numeric_value($contact_id);

        $user_info = $this->Users_model->get_one($contact_id);
        $this->_validate_client_manage_access($user_info->client_id);

        $primary_contact = $this->Clients_model->get_primary_contact($user_info->client_id);

        //only admin can change existing primary contact
        $is_primary_contact = $this->request->getPost('is_primary_contact');
        if ($is_primary_contact && $this->login_user->is_admin) {
            $user_data['is_primary_contact'] = 1;
        }

        if (isset($user_data['is_primary_contact']) && $user_data['is_primary_contact'] == 1) {
            $user_data['client_permissions'] = "all";
        } else {
            $can_access_everything = $this->request->getPost('can_access_everything');
            $specific_permissions = $this->request->getPost('specific_permissions');

            if ($can_access_everything == 1) {
                $user_data['client_permissions'] = 'all';
            } else {
                $user_data['client_permissions'] = $specific_permissions;
            }
        }

        if (!$user_data['client_permissions']) {
            echo json_encode(array("success" => false, 'message' => app_lang('permission_is_required')));
            exit();
        }

        if ($this->Users_model->ci_save($user_data, $contact_id)) {
            //has changed the existing primary contact? updete previous primary contact and set is_primary_contact=0
            if ($is_primary_contact) {
                $user_data = array("is_primary_contact" => 0);
                $this->Users_model->ci_save($user_data, $primary_contact);
            }

            echo json_encode(array("success" => true, 'message' => app_lang('record_updated')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    function contact_permissions_modal_form() {
        $contact_id = $this->request->getPost('id');
        $user_info = $this->Users_model->get_one($contact_id);
        $this->_validate_client_manage_access($user_info->client_id);
        $view_data["available_menus"] = get_available_menus_for_clients_dropdown();
        $view_data["user_info"] = $user_info;
        $view_data['label_column'] = "col-md-3";
        $view_data['field_column'] = "col-md-9";

        return $this->template->view('clients/contacts/contact_permissions_modal_form', $view_data);
    }

    private function restrict_client_access() {
        if ($this->login_user->user_type === "client") {
            app_redirect("forbidden");
        }
    }

    //used by App_folders
    private function _folder_items($folder_id = "", $context_type = "", $context_id = 0) {
        $options = array(
            "folder_id" => $folder_id,
            "context_type" => $context_type,
            "is_admin" => $this->login_user->is_admin
        );

        $options["client_id"] = $context_id;
        return $this->General_files_model->get_details($options)->getResult();
    }

    //used by App_folders
    private function _folder_config() {
        $info = new \stdClass();
        $info->controller_slag = "clients";
        $info->add_files_modal_url = get_uri("clients/file_modal_form");

        $info->file_preview_url = get_uri("clients/view_file");
        $info->show_file_preview_sidebar = false;
        return $info;
    }

    //used by App_folders
    private function _shareable_options() {
        return array();
    }

    //used by App_folders
    private function _get_file_path($file_info) {
        if ($file_info->context == "global_files") {
            return get_general_file_path("global_files", "all");
        } else {
            return get_general_file_path("client", $file_info->client_id);
        }
    }

    //used by App_folders
    private function _get_file_info($file_id) {
        validate_numeric_value($file_id);
        $this->_validate_view_file_access();
        $file_info = $this->General_files_model->get_details(array("id" => $file_id))->getRow();

        if (!$file_info) {
            return false;
        }

        // If file is in a folder, check folder permissions
        if ($file_info->folder_id) {
            $folder_info = $this->get_folder_details($file_info->folder_id);
            if ($folder_info && ($folder_info->actual_permission_rank >= 1)) {
                return $file_info;
            }

            return false;
        }

        // For files not in a folder, check client access
        if (!$file_info->client_id) {
            app_redirect("forbidden");
            return false;
        }

        $this->_validate_client_view_access($file_info->client_id);
        return $file_info;
    }

    //used by App_folders
    private function _download_file($id) {
        validate_numeric_value($id);
        $file_info = $this->_get_file_info($id);

        if ($file_info) {
            //serilize the path
            $file_data = serialize(array(make_array_of_file($file_info)));
            return $this->download_app_files($this->_get_file_path($file_info), $file_data);
        }
    }

    //used by App_folders
    private function _delete_file($id) {
        validate_numeric_value($id);
        $info = $this->General_files_model->get_one($id);

        if (!$info || !$info->client_id || ($this->login_user->user_type == "client" && $info->uploaded_by !== $this->login_user->id)) {
            app_redirect("forbidden");
        }

        $this->_validate_client_manage_access($info->client_id);

        if ($this->General_files_model->delete($id)) {
            delete_app_files(get_general_file_path("client", $info->client_id), array(make_array_of_file($info)));
            return true;
        }
    }

    //used by App_folders
    private function _move_file_to_another_folder($file_id, $folder_id) {
        validate_numeric_value($file_id);
        validate_numeric_value($folder_id);

        $data = array("folder_id" => $folder_id);
        $data = clean_data($data);

        $save_id = $this->General_files_model->ci_save($data, $file_id);

        if ($save_id) {
            echo json_encode(array("success" => true, "data" => "", 'message' => app_lang('record_saved')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    //used by App_folders
    private function _get_all_files_of_folder($folder_id, $client_id) {
        validate_numeric_value($folder_id);
        validate_numeric_value($client_id);

        $this->_validate_view_file_access();

        if ($this->login_user->user_type == "client") {
            if ($this->login_user->client_id != $client_id) {
                app_redirect("forbidden");
            }
        } else {
            $this->_validate_client_view_access($client_id);
        }

        return $this->General_files_model->get_all_where(array("folder_id" => $folder_id, "client_id" => $client_id))->getResult();
    }

    //used by App_folders
    private function _can_create_folder($parent_folder_id = 0, $context_id = 0) {
        return $this->_can_upload_file($parent_folder_id, $context_id);
    }

    //used by App_folders

    private function _can_manage_folder($parent_folder_id = 0, $context_id = 0) {
        if ($this->login_user->is_admin) {
            return true;
        } else {
            if ($this->login_user->user_type == "client") {
                return false;
            } else if ($context_id && $this->login_user->user_type == "staff" && $this->can_edit_clients($context_id)) {
                return true;
            }
        }
    }

    //used by App_folders
    private function _can_upload_file($folder_id = 0, $context_id = 0) {
        validate_numeric_value($folder_id);
        validate_numeric_value($context_id);

        if ($this->login_user->is_admin) {
            return true;
        }

        // Check staff permission
        if ($this->login_user->user_type == "staff" && $context_id && $this->can_edit_clients($context_id)) {
            return true;
        }

        if ($folder_id && $context_id) {
            $folder_info = $this->get_folder_details($folder_id);

            // Client can upload files in their own folder
            if ($folder_info->context === "client" && $this->login_user->user_type === "client" && $this->login_user->client_id === $context_id && get_setting("client_can_add_files")) {
                return true;
            }
        } else if ($context_id) {
            // Client can create folder
            if ($this->login_user->user_type == "client" && $this->login_user->client_id == $context_id && get_setting("client_can_add_files")) {
                return true;
            }
        }

        return false;
    }

    /* batch update modal form */

    function batch_update_modal_form() {
        $this->access_only_allowed_members();
        $client_ids = $this->request->getPost("ids");
        $view_data["client_ids"] = clean_data($client_ids);

        $owners_dropdown = $this->Users_model->get_id_and_text_dropdown(array("first_name", "last_name"), array("deleted" => 0, "status" => "active", "user_type" => "staff"));
        $view_data['owners_dropdown'] = json_encode($owners_dropdown);

        $view_data['groups_dropdown'] = $this->Client_groups_model->get_id_and_text_dropdown(array("title"));
        $view_data['label_suggestions'] = $this->make_labels_dropdown("client");

        return $this->template->view('clients/batch_update_modal_form', $view_data);
    }

    /* save batch update */

    function save_batch_update() {
        $this->access_only_allowed_members();

        $batch_fields = $this->request->getPost("batch_fields");
        if ($batch_fields) {
            $allowed_fields = array("owner_id", "group_ids", "labels");

            $fields_array = explode('-', $batch_fields);

            $data = array();
            foreach ($fields_array as $field) {
                if (in_array($field, $allowed_fields)) {
                    $value = $this->request->getPost($field);
                    if ($field == "owner_id") {
                        validate_numeric_value($value);
                    } else if ($field == "group_ids") {
                        validate_list_of_numbers($value);
                    } else if ($field == "labels") {
                        validate_list_of_numbers($value);
                    }

                    $data[$field] = $value;
                }
            }

            $data = clean_data($data);

            $client_ids = $this->request->getPost("client_ids");
            if ($client_ids) {
                $client_ids_array = explode('-', $client_ids);

                foreach ($client_ids_array as $id) {
                    validate_numeric_value($id);
                    $this->_validate_client_manage_access($id);
                    $this->Clients_model->ci_save($data, $id);
                }

                echo json_encode(array("success" => true, 'message' => app_lang('record_saved')));
            }
        } else {
            echo json_encode(array('success' => false, 'message' => app_lang('no_field_has_selected')));
            return false;
        }
    }

    /* delete selected clients */

    function delete_selected_clients() {
        $this->access_only_allowed_members();
        $client_ids = $this->request->getPost("ids");
        if ($client_ids) {
            $client_ids_array = explode('-', $client_ids);

            foreach ($client_ids_array as $id) {
                $this->_validate_client_manage_access($id);
                if ($this->Clients_model->delete_client_and_sub_items($id)) {
                    $is_success = true;
                } else {
                    $is_success = false;
                }
            }

            if ($is_success) {
                echo json_encode(array("success" => true, 'message' => app_lang('record_deleted')));
            } else {
                echo json_encode(array("success" => false, 'message' => app_lang('record_cannot_be_deleted')));
            }
        }
    }

    function overview($client_id) {
        validate_numeric_value($client_id);
        $this->_validate_client_view_access($client_id);
        $this->restrict_client_access();

        $view_data = $this->make_access_permissions_view_data();

        $view_data['client_id'] = clean_data($client_id);
        $client_info = $this->Clients_model->get_details(array("id" => $client_id))->getRow();

        $view_data['client_info'] = $client_info;
        $view_data["can_create_tasks"] = $this->can_edit_clients();
        $view_data['can_edit_clients'] = $this->can_edit_clients();
        $view_data["custom_field_headers_of_task"] = $this->Custom_fields_model->get_custom_field_headers_for_table("tasks", $this->login_user->is_admin, $this->login_user->user_type);

        $view_data["show_note_info"] = (get_setting("module_note")) ? true : false;
        $view_data["show_event_info"] = (get_setting("module_event")) ? true : false;
        $view_data['calendar_filter_dropdown'] = $this->get_calendar_filter_dropdown("client");
        $view_data['event_labels_dropdown'] = json_encode($this->make_labels_dropdown("event", "", true, app_lang("event") . " " . strtolower(app_lang("label"))));

        $view_data['client_labels'] = make_labels_view_data($client_info->labels_list, false, false, "rounded-pill");
        $view_data["client_overview_info"] = $this->Clients_model->get_client_overview_info($client_id);

        $view_data["custom_field_headers_of_client_contacts"] = $this->Custom_fields_model->get_custom_field_headers_for_table("client_contacts", $this->login_user->is_admin, $this->login_user->user_type);

        $view_data['show_project_reference'] = get_setting('project_reference_in_tickets');
        $view_data["custom_field_headers_of_tickets"] = $this->Custom_fields_model->get_custom_field_headers_for_table("tickets", $this->login_user->is_admin, $this->login_user->user_type);
        $view_data["custom_field_filters_of_tickets"] = $this->Custom_fields_model->get_custom_field_filters("tickets", $this->login_user->is_admin, $this->login_user->user_type);
        $view_data['custom_fields_list'] = $this->Custom_fields_model->get_combined_details("clients", $client_info->id, $this->login_user->is_admin, $this->login_user->user_type)->getResult();

        $view_data['label_suggestions'] = $this->make_labels_dropdown("client");
        $view_data['groups_dropdown'] = $this->Client_groups_model->get_id_and_text_dropdown(array("title"));

        $view_data['team_members_dropdown'] = $this->Users_model->get_id_and_text_dropdown(array("first_name", "last_name"), array("deleted" => 0, "status" => "active", "user_type" => "staff"));

        $view_type = $this->request->getPost('view_type');

        $view_data["can_edit_clients"] = $this->can_edit_clients($client_id);
        $view_data['managers'] = render_user_list($client_info->manager_list, false);

        $view_data = array_merge($view_data, $this->_get_details_page_layout_setting());

        if ($view_type == "client_meta") {
            echo json_encode(array(
                "success" => true,
                "client_info" => $this->template->view("clients/client_info",  $view_data),
                "client_custom_fields_info" => $this->template->view("clients/client_custom_fields_info",  $view_data)
            ));
        } else {
            return $this->template->view("clients/overview", $view_data);
        }
    }

    function update_client_info($id = 0, $data_field = "") {
        if (!$id) {
            return false;
        }

        $this->restrict_client_access();

        validate_numeric_value($id);
        $this->_validate_client_manage_access($id);

        $value = $this->request->getPost('value');

        if ($data_field == "labels" || $data_field == "group_ids" || $data_field == "managers") {
            validate_list_of_numbers($value);
            $data = array(
                $data_field => $value
            );
        } else {
            $data = array(
                $data_field => $value
            );
        }

        $data = clean_data($data);

        $save_id = $this->Clients_model->ci_save($data, $id);
        if (!$save_id) {
            echo json_encode(array("success" => false, app_lang('error_occurred')));
            return false;
        }

        $success_array = array("success" => true, 'id' => $save_id, "message" => app_lang('record_saved'));

        echo json_encode($success_array);
    }


    function search_clients_id_and_text_dropdown() {
        $this->access_only_team_members();

        $options = array(
            "search" => $this->request->getPost('search'),
            "blank_option_text" => $this->request->getPost('blank_option_text'),
            "id" => $this->request->getPost('id'),
        );

        $dropdown_list = new Dropdown_list($this);
        return $dropdown_list->get_clients_id_and_text_dropdown($options);
    }

    function search_clients_and_leads_id_and_text_dropdown() {
        $this->access_only_team_members();

        $options = array(
            "search" => $this->request->getPost('search'),
            "blank_option_text" => $this->request->getPost('blank_option_text'),
            "id" => $this->request->getPost('id'),
        );

        $dropdown_list = new Dropdown_list($this);
        return $dropdown_list->get_clients_and_leads_id_and_text_dropdown($options);
    }

    /* load notes tab  */

    function notes($client_id) {
        validate_numeric_value($client_id);
        $this->_validate_client_view_access($client_id);
        $this->restrict_client_access();

        if ($client_id) {
            $view_data['client_id'] = clean_data($client_id);
            return $this->template->view("clients/notes/index", $view_data);
        }
    }

    /* load tasks tab  */

    function tasks($client_id) {
        validate_numeric_value($client_id);
        $this->_validate_client_view_access($client_id);
        $this->restrict_client_access();

        $view_data["custom_field_headers_of_task"] = $this->Custom_fields_model->get_custom_field_headers_for_table("tasks", $this->login_user->is_admin, $this->login_user->user_type);
        $view_data["can_create_tasks"] = $this->can_edit_clients();

        $view_data['client_id'] = clean_data($client_id);
        return $this->template->view("clients/tasks/index", $view_data);
    }

    /* load tickets tab  */

    function tickets($client_id) {
        validate_numeric_value($client_id);
        $this->_validate_client_view_access($client_id);

        if ($client_id) {

            $view_data['client_id'] = clean_data($client_id);
            $view_data["custom_field_headers_of_tickets"] = $this->Custom_fields_model->get_custom_field_headers_for_table("tickets", $this->login_user->is_admin, $this->login_user->user_type);
            $view_data["custom_field_filters_of_tickets"] = $this->Custom_fields_model->get_custom_field_filters("tickets", $this->login_user->is_admin, $this->login_user->user_type);

            $view_data['show_project_reference'] = get_setting('project_reference_in_tickets');

            return $this->template->view("clients/tickets/index", $view_data);
        }
    }

    function requesters($client_id) {
        validate_numeric_value($client_id);
        $this->_validate_client_view_access($client_id);
        $this->restrict_client_access();

        if ($client_id) {
            $view_data["client_id"] = clean_data($client_id);
            $view_data["can_edit_clients"] = $this->can_edit_clients($client_id);
            $view_data["custom_field_headers_of_client_contacts"] = $this->Custom_fields_model->get_custom_field_headers_for_table("client_contacts", $this->login_user->is_admin, $this->login_user->user_type);
            return $this->template->view("clients/requesters/index", $view_data);
        }
    }

    function client_mailboxes($client_id) {
        validate_numeric_value($client_id);
        $this->_validate_client_view_access($client_id);
        $this->restrict_client_access();

        if ($client_id) {
            $view_data["client_id"] = clean_data($client_id);
            return $this->template->view("clients/mailboxes/index", $view_data);
        }
    }

    function client_email_templates($client_id) {
        validate_numeric_value($client_id);
        $this->_validate_client_view_access($client_id);
        $this->restrict_client_access();

        if ($client_id) {
            $view_data["client_id"] = clean_data($client_id);
            return $this->template->view("clients/mailboxes/templates_index", $view_data);
        }
    }

    function superops_assets($client_id) {
        validate_numeric_value($client_id);
        $this->_validate_client_view_access($client_id);
        $this->restrict_client_access();

        if (!$client_id) {
            show_404();
        }

        $db = db_connect();
        if (!$db->tableExists($db->prefixTable("superops_assets")) || !$db->tableExists($db->prefixTable("superops_client_links")) || !$db->tableExists($db->prefixTable("superops_companies"))) {
            return "<div class='alert alert-warning m20'>Run SuperOps SQL migration first.</div>";
        }

        $link_info = null;
        $superops_companies_dropdown = array("" => "-");

        if (class_exists("\\App\\Models\\Superops_client_links_model")) {
            $Superops_client_links_model = model("App\Models\Superops_client_links_model");
            if ($Superops_client_links_model) {
                $link_info = $Superops_client_links_model->get_one_by_client($client_id);
            }
        }

        if (!$link_info) {
            $links_table = $db->prefixTable("superops_client_links");
            $link_info = $db->query("SELECT * FROM $links_table WHERE client_id=? AND deleted=0 LIMIT 1", array($client_id))->getRow();
        }

        if (class_exists("\\App\\Models\\Superops_companies_model")) {
            $Superops_companies_model = model("App\Models\Superops_companies_model");
            if ($Superops_companies_model) {
                $superops_companies_dropdown = $Superops_companies_model->get_dropdown_options();
            }
        }

        if (count($superops_companies_dropdown) <= 1) {
            $companies_table = $db->prefixTable("superops_companies");
            $companies = $db->query("SELECT superops_company_id, company_name FROM $companies_table WHERE deleted=0 ORDER BY company_name ASC")->getResult();
            foreach ($companies as $company) {
                $superops_companies_dropdown[$company->superops_company_id] = $company->company_name ? $company->company_name : $company->superops_company_id;
            }
        }

        $view_data = array(
            "client_id" => $client_id,
            "link_info" => $link_info,
            "superops_companies_dropdown" => $superops_companies_dropdown
        );

        return $this->template->view("clients/superops_assets/index", $view_data);
    }

    function save_superops_client_link() {
        $this->validate_submitted_data(array(
            "client_id" => "required|numeric"
        ));

        $client_id = $this->request->getPost("client_id");
        $this->_validate_client_manage_access($client_id);

        $db = db_connect();
        if (!$db->tableExists($db->prefixTable("superops_client_links"))) {
            echo json_encode(array("success" => false, "message" => "SuperOps tables are missing."));
            return;
        }

        $superops_company_id = trim((string) $this->request->getPost("superops_company_id"));
        $Superops_client_links_model = null;
        if (class_exists("\\App\\Models\\Superops_client_links_model")) {
            $Superops_client_links_model = model("App\Models\Superops_client_links_model");
        }

        $links_table = $db->prefixTable("superops_client_links");
        $existing = $Superops_client_links_model ? $Superops_client_links_model->get_one_by_client($client_id) : $db->query("SELECT * FROM $links_table WHERE client_id=? AND deleted=0 LIMIT 1", array($client_id))->getRow();

        if (!$superops_company_id) {
            if ($existing && $existing->id) {
                if ($Superops_client_links_model) {
                    $Superops_client_links_model->delete($existing->id);
                } else {
                    $db->query("UPDATE $links_table SET deleted=1 WHERE id=?", array($existing->id));
                }
            }

            $Superops_sync = new \App\Libraries\Superops_sync();
            $Superops_sync->remap_assets_for_client($client_id, "");

            echo json_encode(array("success" => true, "message" => "SuperOps link removed."));
            return;
        }

        $duplicate = $Superops_client_links_model ? $Superops_client_links_model->get_one_by_superops_company($superops_company_id) : $db->query("SELECT * FROM $links_table WHERE superops_company_id=? AND deleted=0 LIMIT 1", array($superops_company_id))->getRow();
        if ($duplicate && $duplicate->id && (int) $duplicate->client_id !== (int) $client_id) {
            echo json_encode(array("success" => false, "message" => "This SuperOps company is already linked to another client."));
            return;
        }

        $save_data = array(
            "client_id" => $client_id,
            "superops_company_id" => $superops_company_id,
            "mapping_source" => "manual",
            "updated_by" => $this->login_user->id,
            "updated_at" => get_current_utc_time()
        );

        if ($Superops_client_links_model) {
            $save_id = $Superops_client_links_model->ci_save($save_data, $existing && $existing->id ? $existing->id : 0);
        } else {
            if ($existing && $existing->id) {
                $db->table($links_table)->where("id", $existing->id)->update($save_data);
                $save_id = $existing->id;
            } else {
                $db->table($links_table)->insert($save_data);
                $save_id = $db->insertID();
            }
        }
        if ($save_id) {
            $Superops_sync = new \App\Libraries\Superops_sync();
            $Superops_sync->remap_assets_for_client($client_id, $superops_company_id);
            echo json_encode(array("success" => true, "message" => app_lang("record_saved")));
        } else {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
        }
    }

    function superops_assets_list_data($client_id = 0) {
        validate_numeric_value($client_id);
        $this->_validate_client_view_access($client_id);
        $this->restrict_client_access();

        $db = db_connect();
        if (!$db->tableExists($db->prefixTable("superops_assets"))) {
            echo json_encode(array("data" => array()));
            return;
        }

        $assets = array();
        if (class_exists("\\App\\Models\\Superops_assets_model")) {
            $Superops_assets_model = model("App\Models\Superops_assets_model");
            if ($Superops_assets_model) {
                $assets = $Superops_assets_model->get_details(array("client_id" => $client_id))->getResult();
            }
        }

        if (!$assets) {
            $assets_table = $db->prefixTable("superops_assets");
            $assets = $db->query("SELECT * FROM $assets_table WHERE deleted=0 AND client_id=? ORDER BY asset_name ASC", array($client_id))->getResult();
        }

        $result = array();
        foreach ($assets as $asset) {
            $asset_link = $asset->portal_url ? anchor($asset->portal_url, $asset->asset_name ? $asset->asset_name : "-", array("target" => "_blank")) : ($asset->asset_name ? $asset->asset_name : "-");

            $result[] = array(
                $asset_link,
                $asset->asset_type ? $asset->asset_type : "-",
                $asset->serial_number ? $asset->serial_number : "-",
                $asset->status ? $asset->status : "-",
                $asset->last_seen_at ? format_to_datetime($asset->last_seen_at, false) : "-",
                $asset->synced_at ? format_to_datetime($asset->synced_at, false) : "-"
            );
        }

        echo json_encode(array("data" => $result));
    }

    function trigger_superops_sync() {
        $this->validate_submitted_data(array(
            "client_id" => "required|numeric"
        ));

        $client_id = $this->request->getPost("client_id");
        $this->_validate_client_manage_access($client_id);

        $mode = strtolower(trim((string) $this->request->getPost("mode")));
        if ($mode !== "deep") {
            $mode = "quick";
        }

        $Superops_sync = new \App\Libraries\Superops_sync();
        $result = $Superops_sync->sync($this->login_user->id, "manual", array("mode" => $mode));
        echo json_encode($result);
    }

    function assets() {
        $this->access_only_allowed_members();

        $db = db_connect();
        if (!$db->tableExists($db->prefixTable("superops_assets"))) {
            return "<div class='card m20'><div class='card-body'><div class='alert alert-warning m0'>Run SuperOps SQL migration first.</div></div></div>";
        }

        if (!file_exists(APPPATH . "Views/clients/assets/index.php")) {
            return "<div class='card m20'><div class='card-body'><div class='alert alert-danger m0'>Assets view file is missing. Upload <code>app/Views/clients/assets/index.php</code>.</div></div></div>";
        }

        $assets = $this->_get_assets_dataset();

        $total_assets = count($assets);
        $online_assets = 0;
        $offline_assets = 0;
        $servers_assets = 0;
        $workstations_assets = 0;
        $fully_patched_assets = 0;
        $pending_reboot_assets = 0;
        $manual_assets = 0;

        $client_options = array(array("id" => "", "text" => "- " . app_lang("client") . " -"));
        $company_options = array(array("id" => "", "text" => "- SuperOps company -"));
        $source_options = array(
            array("id" => "", "text" => "- Source -"),
            array("id" => "superops", "text" => "Managed (SuperOps)"),
            array("id" => "manual", "text" => "Non-managed (Manual)")
        );
        $asset_category_options = array(
            array("id" => "", "text" => "- Category -"),
            array("id" => "server", "text" => "Servers"),
            array("id" => "workstation", "text" => "Workstations")
        );
        $patch_state_options = array(
            array("id" => "", "text" => "- Patch -"),
            array("id" => "fully_patched", "text" => "Fully Patched"),
            array("id" => "pending_reboot", "text" => "Pending Reboot")
        );
        $assignment_options = array(
            array("id" => "", "text" => "- Assignment -"),
            array("id" => "assigned", "text" => "Assigned"),
            array("id" => "unassigned", "text" => "Unassigned")
        );
        $requester_options = array(array("id" => "", "text" => "- Requester -"));
        $ticket_options = array(array("id" => "", "text" => "- Ticket -"));
        $client_seen = array();
        $company_seen = array();
        $requester_seen = array();
        $ticket_seen = array();

        foreach ($assets as $asset) {
            $status = strtoupper(trim((string) $asset->status));
            if ($status === "ONLINE") {
                $online_assets++;
            } else if ($status === "OFFLINE") {
                $offline_assets++;
            }

            $details = $this->_extract_asset_details($asset);
            $os_value = strtoupper(trim((string) $details["os"]));
            $type_value = strtoupper(trim((string) $asset->asset_type));
            $patch_status = strtoupper(trim((string) $details["patch_status"]));

            if (strpos($os_value, "SERVER") !== false || strpos($type_value, "SERVER") !== false) {
                $servers_assets++;
            } else if (strpos($os_value, "WINDOWS") !== false || strpos($type_value, "WORKSTATION") !== false || strpos($type_value, "DESKTOP") !== false || strpos($type_value, "LAPTOP") !== false) {
                $workstations_assets++;
            }

            if (strpos($patch_status, "FULLY PATCHED") !== false) {
                $fully_patched_assets++;
            }
            if (strpos($patch_status, "REBOOT") !== false) {
                $pending_reboot_assets++;
            }
            if (($asset->source_type ? $asset->source_type : "superops") === "manual") {
                $manual_assets++;
            }

            if ($asset->client_id && $asset->client_name && !isset($client_seen[$asset->client_id])) {
                $client_seen[$asset->client_id] = true;
                $client_options[] = array("id" => $asset->client_id, "text" => $asset->client_name);
            }

            $company_id = trim((string) $asset->superops_company_id);
            if ($company_id && !isset($company_seen[$company_id])) {
                $company_seen[$company_id] = true;
                $company_options[] = array("id" => $company_id, "text" => $company_id);
            }

            if ($asset->requester_id && $asset->requester_name && !isset($requester_seen[$asset->requester_id])) {
                $requester_seen[$asset->requester_id] = true;
                $requester_options[] = array("id" => $asset->requester_id, "text" => $asset->requester_name);
            }

            if ($asset->ticket_id && $asset->ticket_title && !isset($ticket_seen[$asset->ticket_id])) {
                $ticket_seen[$asset->ticket_id] = true;
                $ticket_options[] = array("id" => $asset->ticket_id, "text" => "#" . $asset->ticket_id . " - " . $asset->ticket_title);
            }
        }

        $view_data = array(
            "kpis" => array(
                "total" => $total_assets,
                "online" => $online_assets,
                "offline" => $offline_assets,
                "servers" => $servers_assets,
                "workstations" => $workstations_assets,
                "fully_patched" => $fully_patched_assets,
                "pending_reboot" => $pending_reboot_assets,
                "manual" => $manual_assets
            ),
            "client_filter_options" => json_encode($client_options),
            "company_filter_options" => json_encode($company_options),
            "source_filter_options" => json_encode($source_options),
            "asset_category_options" => json_encode($asset_category_options),
            "patch_state_options" => json_encode($patch_state_options),
            "assignment_options" => json_encode($assignment_options),
            "requester_filter_options" => json_encode($requester_options),
            "ticket_filter_options" => json_encode($ticket_options)
        );

        return $this->template->rander("clients/assets/index", $view_data);
    }

    function assets_list_data() {
        $this->access_only_allowed_members();

        $db = db_connect();
        if (!$db->tableExists($db->prefixTable("superops_assets"))) {
            echo json_encode(array("data" => array()));
            return;
        }

        $assets = $this->_get_assets_dataset(array(
            "status" => trim((string) $this->request->getPost("status")),
            "mapping_state" => trim((string) $this->request->getPost("mapping_state")),
            "filter_client_id" => trim((string) $this->request->getPost("filter_client_id")),
            "filter_superops_company_id" => trim((string) $this->request->getPost("filter_superops_company_id")),
            "asset_category" => trim((string) $this->request->getPost("asset_category")),
            "patch_state" => trim((string) $this->request->getPost("patch_state")),
            "source_type" => trim((string) $this->request->getPost("source_type")),
            "assignment_state" => trim((string) $this->request->getPost("assignment_state")),
            "requester_id" => trim((string) $this->request->getPost("requester_id")),
            "ticket_id" => trim((string) $this->request->getPost("ticket_id"))
        ));

        $result = array();
        foreach ($assets as $asset) {
            $asset_name = $asset->asset_name ? $asset->asset_name : "-";
            $asset_modal = modal_anchor(get_uri("clients/asset_details_modal_form"), $asset_name, array("class" => "strong", "title" => "Asset details", "data-post-id" => $asset->id));
            $asset_external = $asset->portal_url ? " " . anchor($asset->portal_url, "<i data-feather='external-link' class='icon-14'></i>", array("target" => "_blank", "title" => "Open in SuperOps")) : "";
            $asset_link = $asset_modal . $asset_external;
            $client_name = $asset->client_name ? anchor(get_uri("clients/view/" . $asset->client_id), $asset->client_name) : "<span class='text-off'>Unmapped</span>";
            $status = strtoupper((string) $asset->status);
            $status_label = "<span class='label label-default'>" . ($status ? $status : "-") . "</span>";
            if ($status === "ONLINE") {
                $status_label = "<span class='label label-success'>ONLINE</span>";
            } else if ($status === "OFFLINE") {
                $status_label = "<span class='label label-danger'>OFFLINE</span>";
            }

            $details = $this->_extract_asset_details($asset);
            $last_login_value = $details["last_login_time"] !== "-" ? $details["last_login_time"] : $details["last_logged_in_by"];
            $source_label = ($asset->source_type === "manual") ? "<span class='label label-warning'>MANUAL</span>" : "<span class='label label-info'>SUPEROPS</span>";
            $requester_link = "-";
            if ($asset->requester_id && $asset->requester_name) {
                if ($asset->client_id) {
                    $requester_link = anchor(get_uri("clients/view/" . $asset->client_id . "#requesters"), $asset->requester_name);
                } else {
                    $requester_link = $asset->requester_name;
                }
            }
            $ticket_link = "-";
            if ($asset->ticket_id) {
                $ticket_link = anchor(get_uri("tickets/view/" . $asset->ticket_id), "#" . $asset->ticket_id . ($asset->ticket_title ? " - " . $asset->ticket_title : ""));
            }

            $result[] = array(
                $asset_link,
                $client_name,
                $details["host_name"],
                $details["os"],
                $asset->serial_number ? $asset->serial_number : "-",
                $status_label,
                $details["patch_status"],
                $asset->synced_at ? format_to_datetime($asset->synced_at, false) : "-",
                $last_login_value,
                $asset->asset_type ? $asset->asset_type : "-",
                $source_label,
                $requester_link,
                $ticket_link,
                $asset->last_seen_at ? format_to_datetime($asset->last_seen_at, false) : "-",
                $asset->superops_company_id ? $asset->superops_company_id : "-"
            );
        }

        echo json_encode(array("data" => $result));
    }

    function asset_manual_modal_form() {
        $this->access_only_allowed_members();

        $clients_table = db_connect()->prefixTable("clients");
        $clients = db_connect()->query("SELECT id, company_name FROM $clients_table WHERE deleted=0 ORDER BY company_name ASC")->getResult();
        $clients_dropdown = array("" => "- Select client -");
        foreach ($clients as $client) {
            $clients_dropdown[$client->id] = $client->company_name;
        }

        $view_data = array(
            "clients_dropdown" => $clients_dropdown
        );

        return $this->template->view("clients/assets/manual_asset_modal", $view_data);
    }

    function save_manual_asset() {
        $this->access_only_allowed_members();

        $this->validate_submitted_data(array(
            "client_id" => "required|numeric",
            "asset_name" => "required",
            "requester_id" => "numeric",
            "ticket_id" => "numeric"
        ));

        $db = db_connect();
        $assets_table = $db->prefixTable("superops_assets");

        if (!$db->tableExists($assets_table)) {
            echo json_encode(array("success" => false, "message" => "Assets table missing."));
            return;
        }

        $client_id = (int) $this->request->getPost("client_id");
        $requester_id = (int) $this->request->getPost("requester_id");
        $ticket_id = (int) $this->request->getPost("ticket_id");
        $asset_name = trim((string) $this->request->getPost("asset_name"));
        $asset_type = trim((string) $this->request->getPost("asset_type"));
        $serial_number = trim((string) $this->request->getPost("serial_number"));
        $status = strtoupper(trim((string) $this->request->getPost("status")));
        if (!$status) {
            $status = "UNKNOWN";
        }

        $now = get_current_utc_time();
        $raw = array(
            "hostName" => trim((string) $this->request->getPost("host_name")),
            "platform" => trim((string) $this->request->getPost("os_name")),
            "patchStatus" => trim((string) $this->request->getPost("patch_status")),
            "lastLoggedInBy" => trim((string) $this->request->getPost("last_logged_in_by")),
            "lastLoginTime" => trim((string) $this->request->getPost("last_login_time")),
            "requesterName" => trim((string) $this->request->getPost("requester_name")),
            "registeredTime" => trim((string) $this->request->getPost("registered_time")),
            "site" => trim((string) $this->request->getPost("site_name")),
            "notes" => trim((string) $this->request->getPost("notes"))
        );

        $save_data = array(
            "superops_asset_id" => "manual_" . time() . "_" . mt_rand(1000, 99999),
            "superops_company_id" => "",
            "client_id" => $client_id,
            "source_type" => "manual",
            "asset_name" => $asset_name,
            "asset_type" => $asset_type,
            "serial_number" => $serial_number,
            "status" => $status,
            "last_seen_at" => trim((string) $this->request->getPost("last_seen_at")),
            "portal_url" => "",
            "requester_id" => $requester_id,
            "ticket_id" => $ticket_id,
            "notes" => trim((string) $this->request->getPost("notes")),
            "raw_json" => json_encode($raw),
            "synced_at" => $now
        );

        $db->table("superops_assets")->insert(clean_data($save_data));
        $asset_id = (int) $db->insertID();

        if ($ticket_id > 0) {
            $tickets_table = $db->prefixTable("tickets");
            if ($db->tableExists($tickets_table)) {
                $db->query("UPDATE $tickets_table SET asset_id=? WHERE id=? AND deleted=0", array($asset_id, $ticket_id));
            }
        }

        echo json_encode(array("success" => true, "message" => app_lang("record_saved")));
    }

    function save_asset_assignment() {
        $this->access_only_allowed_members();

        $this->validate_submitted_data(array(
            "asset_id" => "required|numeric",
            "requester_id" => "numeric",
            "ticket_id" => "numeric"
        ));

        $asset_id = (int) $this->request->getPost("asset_id");
        $requester_id = (int) $this->request->getPost("requester_id");
        $ticket_id = (int) $this->request->getPost("ticket_id");

        $db = db_connect();
        $assets_table = $db->prefixTable("superops_assets");
        $tickets_table = $db->prefixTable("tickets");

        if (!$db->tableExists($assets_table)) {
            echo json_encode(array("success" => false, "message" => "Assets table missing."));
            return;
        }

        $asset = $db->query("SELECT * FROM $assets_table WHERE id=? AND deleted=0 LIMIT 1", array($asset_id))->getRow();
        if (!$asset) {
            echo json_encode(array("success" => false, "message" => "Asset not found."));
            return;
        }

        $db->query("UPDATE $assets_table SET requester_id=?, ticket_id=? WHERE id=?", array($requester_id, $ticket_id, $asset_id));

        if ($db->tableExists($tickets_table)) {
            if ($ticket_id > 0) {
                $db->query("UPDATE $tickets_table SET asset_id=? WHERE id=? AND deleted=0", array($asset_id, $ticket_id));
            }
            if (!empty($asset->ticket_id) && (int) $asset->ticket_id !== $ticket_id) {
                $db->query("UPDATE $tickets_table SET asset_id=0 WHERE id=? AND asset_id=?", array((int) $asset->ticket_id, $asset_id));
            }
        }

        echo json_encode(array("success" => true, "message" => app_lang("record_saved")));
    }

    function assets_export_excel() {
        $this->access_only_allowed_members();
        $assets = $this->_get_assets_dataset($this->request->getGet());
        $filename = "assets_enterprise_" . date("Ymd_His") . ".xls";

        header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
        header("Content-Disposition: attachment; filename=\"$filename\"");

        echo "<html><head><meta charset='utf-8'></head><body>";
        echo "<table border='1' cellspacing='0' cellpadding='6'>";
        echo "<tr style='background:#0f3b66;color:#fff;font-weight:bold;'>
                <th>Asset Name</th><th>Client</th><th>Hostname</th><th>OS</th><th>Serial</th><th>Status</th>
                <th>Patch Status</th><th>Last Login</th><th>Synced</th><th>Last Seen</th><th>Type</th><th>Source</th>
                <th>Requester</th><th>Ticket</th><th>SuperOps Company</th>
              </tr>";
        foreach ($assets as $asset) {
            $details = $this->_extract_asset_details($asset);
            $last_login = $details["last_login_time"] !== "-" ? $details["last_login_time"] : $details["last_logged_in_by"];
            echo "<tr>";
            echo "<td>" . esc($asset->asset_name ? $asset->asset_name : "-") . "</td>";
            echo "<td>" . esc($asset->client_name ? $asset->client_name : "Unmapped") . "</td>";
            echo "<td>" . esc($details["host_name"]) . "</td>";
            echo "<td>" . esc($details["os"]) . "</td>";
            echo "<td>" . esc($asset->serial_number ? $asset->serial_number : "-") . "</td>";
            echo "<td>" . esc($asset->status ? strtoupper($asset->status) : "-") . "</td>";
            echo "<td>" . esc($details["patch_status"]) . "</td>";
            echo "<td>" . esc($last_login) . "</td>";
            echo "<td>" . esc($asset->synced_at ? format_to_datetime($asset->synced_at, false) : "-") . "</td>";
            echo "<td>" . esc($asset->last_seen_at ? format_to_datetime($asset->last_seen_at, false) : "-") . "</td>";
            echo "<td>" . esc($asset->asset_type ? $asset->asset_type : "-") . "</td>";
            echo "<td>" . esc($asset->source_type ? strtoupper($asset->source_type) : "SUPEROPS") . "</td>";
            echo "<td>" . esc($asset->requester_name ? $asset->requester_name : "-") . "</td>";
            echo "<td>" . esc($asset->ticket_id ? "#" . $asset->ticket_id : "-") . "</td>";
            echo "<td>" . esc($asset->superops_company_id ? $asset->superops_company_id : "-") . "</td>";
            echo "</tr>";
        }
        echo "</table></body></html>";
        exit;
    }

    function assets_export_pdf() {
        $this->access_only_allowed_members();
        $assets = $this->_get_assets_dataset($this->request->getGet());

        $html = "<h2 style='color:#15395b;'>SupportOps Asset Register</h2>";
        $html .= "<p style='color:#5c6f83;'>Generated: " . format_to_datetime(get_current_utc_time(), false) . "</p>";
        $html .= "<table border='1' cellspacing='0' cellpadding='5'>
                    <thead>
                        <tr style='background:#e9f0f7;color:#15395b;'>
                            <th>Asset</th><th>Client</th><th>Host</th><th>OS</th><th>Status</th><th>Patch</th><th>Last Login</th><th>Synced</th><th>Source</th>
                        </tr>
                    </thead><tbody>";
        foreach ($assets as $asset) {
            $details = $this->_extract_asset_details($asset);
            $last_login = $details["last_login_time"] !== "-" ? $details["last_login_time"] : $details["last_logged_in_by"];
            $html .= "<tr>
                        <td>" . esc($asset->asset_name ? $asset->asset_name : "-") . "</td>
                        <td>" . esc($asset->client_name ? $asset->client_name : "Unmapped") . "</td>
                        <td>" . esc($details["host_name"]) . "</td>
                        <td>" . esc($details["os"]) . "</td>
                        <td>" . esc($asset->status ? strtoupper($asset->status) : "-") . "</td>
                        <td>" . esc($details["patch_status"]) . "</td>
                        <td>" . esc($last_login) . "</td>
                        <td>" . esc($asset->synced_at ? format_to_datetime($asset->synced_at, false) : "-") . "</td>
                        <td>" . esc($asset->source_type ? strtoupper($asset->source_type) : "SUPEROPS") . "</td>
                    </tr>";
        }
        $html .= "</tbody></table>";

        $pdf = new \App\Libraries\Pdf();
        $pdf->PreparePDF($html, "supportops_assets_register", "download");
        exit;
    }

    function get_client_assets_suggestion($client_id = 0) {
        $this->access_only_allowed_members();
        validate_numeric_value($client_id);
        $assets = $this->_get_assets_dataset(array("filter_client_id" => $client_id));
        $suggestion = array(array("id" => "", "text" => "-"));
        foreach ($assets as $asset) {
            $suggestion[] = array("id" => $asset->id, "text" => ($asset->asset_name ? $asset->asset_name : "Asset #" . $asset->id));
        }
        echo json_encode($suggestion);
    }

    function get_client_requesters_suggestion($client_id = 0) {
        $this->access_only_allowed_members();
        validate_numeric_value($client_id);
        $suggestion = array(array("id" => "", "text" => "- Unassigned -"));
        $contacts = $this->Users_model->get_dropdown_list(array("first_name", "last_name"), "id", array(
            "deleted" => 0,
            "user_type" => "client",
            "client_id" => $client_id
        ));
        foreach ($contacts as $id => $name) {
            $suggestion[] = array("id" => $id, "text" => $name);
        }
        echo json_encode($suggestion);
    }

    function get_client_tickets_suggestion($client_id = 0) {
        $this->access_only_allowed_members();
        validate_numeric_value($client_id);
        $db = db_connect();
        $tickets_table = $db->prefixTable("tickets");
        $suggestion = array(array("id" => "", "text" => "- Unlinked -"));
        if ($db->tableExists($tickets_table)) {
            $tickets = $db->query("SELECT id, title FROM $tickets_table WHERE deleted=0 AND client_id=? ORDER BY id DESC LIMIT 200", array($client_id))->getResult();
            foreach ($tickets as $ticket) {
                $suggestion[] = array("id" => $ticket->id, "text" => "#" . $ticket->id . " - " . $ticket->title);
            }
        }
        echo json_encode($suggestion);
    }

    function trigger_superops_sync_all() {
        $this->access_only_allowed_members();

        $mode = strtolower(trim((string) $this->request->getPost("mode")));
        if ($mode !== "deep") {
            $mode = "quick";
        }

        $Superops_sync = new \App\Libraries\Superops_sync();
        $result = $Superops_sync->sync($this->login_user->id, "manual", array("mode" => $mode));
        echo json_encode($result);
    }

    function asset_details_modal_form() {
        $this->access_only_allowed_members();

        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $id = $this->request->getPost("id");
        $db = db_connect();
        if (!$db->tableExists($db->prefixTable("superops_assets"))) {
            return "<div class='p20'>SuperOps assets table missing.</div>";
        }

        $asset = null;
        if (class_exists("\\App\\Models\\Superops_assets_model")) {
            $Superops_assets_model = model("App\Models\Superops_assets_model");
            if ($Superops_assets_model) {
                $row = $Superops_assets_model->get_details(array("id" => $id))->getRow();
                if ($row && $row->id) {
                    $asset = $row;
                }
            }
        }

        if (!$asset) {
            $assets_table = $db->prefixTable("superops_assets");
            $clients_table = $db->prefixTable("clients");
            $asset = $db->query("SELECT $assets_table.*, $clients_table.company_name AS client_name FROM $assets_table LEFT JOIN $clients_table ON $clients_table.id=$assets_table.client_id WHERE $assets_table.id=? AND $assets_table.deleted=0 LIMIT 1", array($id))->getRow();
        }

        if (!$asset) {
            return "<div class='p20'>Asset not found.</div>";
        }

        $details = $this->_extract_asset_details($asset);
        $is_manual_asset = (isset($asset->source_type) && strtolower((string) $asset->source_type) === "manual");
        $modal_live_enrich = (int) get_setting("superops_modal_live_enrich") === 1;
        if ($modal_live_enrich && !$is_manual_asset && $asset->superops_asset_id && $this->_asset_details_need_enrichment($details)) {
            $Superops_sync = new \App\Libraries\Superops_sync();
            $enrich_result = $Superops_sync->enrich_asset_record($asset->id);
            if (get_array_value($enrich_result, "success")) {
                if (class_exists("\\App\\Models\\Superops_assets_model")) {
                    $Superops_assets_model = model("App\Models\Superops_assets_model");
                    if ($Superops_assets_model) {
                        $row = $Superops_assets_model->get_details(array("id" => $id))->getRow();
                        if ($row && $row->id) {
                            $asset = $row;
                        }
                    }
                }
                $details = $this->_extract_asset_details($asset);
            }
        }

        $view_data = array(
            "asset" => $asset,
            "details" => $details,
            "raw_json_pretty" => $this->_get_pretty_raw_json($asset),
            "requesters_dropdown" => $this->_get_client_requesters_dropdown($asset->client_id),
            "tickets_dropdown" => $this->_get_client_tickets_dropdown($asset->client_id)
        );

        return $this->template->view("clients/assets/asset_details_modal", $view_data);
    }

    private function _extract_asset_details($asset) {
        return array(
            "manufacturer" => $this->_read_asset_raw_value($asset, array("manufacturer", "vendor", "hardware.manufacturer", "superops_asset_detail.manufacturer", "superops_asset_detail.asset.manufacturer", "superops_summary.asset.manufacturer"), "-"),
            "model" => $this->_read_asset_raw_value($asset, array("model", "hardware.model", "superops_asset_detail.model", "superops_asset_detail.asset.model", "superops_summary.asset.model"), "-"),
            "host_name" => $this->_read_asset_raw_value($asset, array("hostName", "hostname", "name"), "-"),
            "public_ip" => $this->_read_asset_raw_value($asset, array("publicIp", "publicIP", "network.publicIp", "superops_summary.assetInterface.ipv4Address", "superops_summary.assetInterface.0.ipv4Address"), "-"),
            "private_ip" => $this->_read_asset_raw_value($asset, array("privateIp", "localIp", "network.privateIp", "superops_summary.assetInterface.privateIp", "superops_summary.assetInterface.0.privateIp"), "-"),
            "gateway" => $this->_read_asset_raw_value($asset, array("gateway", "network.gateway", "superops_summary.assetInterface.gateway", "superops_summary.assetInterface.0.gateway"), "-"),
            "mac_address" => $this->_read_asset_raw_value($asset, array("primaryMac", "macAddress", "mac", "network.macAddress", "superops_summary.assetInterface.mac", "superops_summary.assetInterface.0.mac"), "-"),
            "os" => $this->_read_asset_raw_value($asset, array("os", "operatingSystem", "platform", "os.name", "superops_asset_detail.platform", "superops_asset_detail.asset.platform"), "-"),
            "os_version" => $this->_read_asset_raw_value($asset, array("osVersion", "platformVersion", "os.version", "superops_asset_detail.osVersion", "superops_asset_detail.platformVersion", "superops_asset_detail.asset.osVersion", "superops_asset_detail.asset.platformVersion"), "-"),
            "domain" => $this->_read_asset_raw_value($asset, array("domain", "network.domain", "superops_asset_detail.domain", "superops_asset_detail.asset.domain"), "-"),
            "cpu" => $this->_read_asset_raw_value($asset, array("cpu", "hardware.cpu", "superops_summary.cpu.cpuName", "superops_summary.asset.cpu", "superops_asset_detail.cpu", "superops_asset_detail.asset.cpu"), "-"),
            "ram" => $this->_read_asset_raw_value($asset, array("ram", "memory", "hardware.ram", "superops_summary.memory.totalMemory", "superops_summary.memory.usedMemory", "superops_summary.asset.memory", "superops_asset_detail.ram", "superops_asset_detail.asset.ram"), "-"),
            "disk" => $this->_read_asset_raw_value($asset, array("disk", "storage", "hardware.disk", "superops_summary.disk.disks", "superops_summary.disk.disks.0.size", "superops_summary.asset.disk", "superops_asset_detail.disk", "superops_asset_detail.asset.disk"), "-"),
            "agent_version" => $this->_read_asset_raw_value($asset, array("agentVersion", "agent.version"), "-"),
            "system_uptime" => $this->_read_asset_raw_value($asset, array("sysUptime", "systemUptime", "uptime"), "-"),
            "patch_status" => $this->_read_asset_raw_value($asset, array("patchStatus", "superops_asset_detail.patchStatus", "superops_asset_detail.asset.patchStatus"), "-"),
            "bitlocker_status" => $this->_read_asset_raw_value($asset, array("bitlockerStatus", "encryptionStatus", "superops_asset_detail.bitLockerStatus", "superops_asset_detail.asset.bitLockerStatus"), "-"),
            "last_logged_in_by" => $this->_read_asset_raw_value($asset, array("loggedInUser", "lastLoggedInBy", "lastLoggedInUser", "requesterName", "superops_summary.lastUserLog.name", "superops_summary.lastUserLog.displayName", "superops_summary.lastUserLog.userName", "superops_users.0.name", "superops_users.0.displayName", "superops_users.0.userName"), "-"),
            "last_login_time" => $this->_read_asset_raw_value($asset, array("lastLoginTime", "superops_summary.lastUserLog.lastLoginTime", "superops_summary.lastUserLog.loginTime", "superops_users.0.lastLoginTime", "superops_users.0.loginTime"), "-"),
            "last_reported_time" => $this->_read_asset_raw_value($asset, array("lastReportedTime"), "-"),
            "last_communicated_time" => $this->_read_asset_raw_value($asset, array("lastCommunicatedTime"), "-"),
            "requester_name" => $this->_read_asset_raw_value($asset, array("requesterName", "requester.name", "superops_asset_detail.requester.name"), "-"),
            "asset_age" => $this->_read_asset_raw_value($asset, array("assetAge"), "-"),
            "registered_time" => $this->_read_asset_raw_value($asset, array("registeredTime"), "-"),
            "site" => $this->_read_asset_raw_value($asset, array("site", "clientSite"), "-"),
            "client_reference" => $this->_read_asset_raw_value($asset, array("client"), "-"),
            "superops_client_name" => $this->_read_asset_raw_value($asset, array("client.name", "superops_asset_detail.client.name", "superops_asset_detail.asset.client.name"), "-"),
            "superops_client_id" => $this->_read_asset_raw_value($asset, array("client.accountId", "superops_asset_detail.client.accountId", "superops_asset_detail.asset.client.accountId"), "-"),
            "superops_site_name" => $this->_read_asset_raw_value($asset, array("site.name", "superops_asset_detail.site.name", "superops_asset_detail.asset.site.name"), "-"),
            "superops_site_id" => $this->_read_asset_raw_value($asset, array("site.id", "superops_asset_detail.site.id", "superops_asset_detail.asset.site.id"), "-")
        );
    }

    private function _asset_details_need_enrichment($details = array()) {
        if (!is_array($details) || !count($details)) {
            return true;
        }

        $critical = array("manufacturer", "model", "cpu", "ram", "disk", "public_ip", "mac_address", "last_logged_in_by");
        $missing = 0;
        foreach ($critical as $key) {
            $value = get_array_value($details, $key);
            if ($value === "-" || $value === "" || $value === null) {
                $missing++;
            }
        }

        return $missing >= 4;
    }

    private function _read_asset_raw_value($asset, $keys = array(), $default = "") {
        $raw = isset($asset->raw_json) ? json_decode((string) $asset->raw_json, true) : array();
        if (!is_array($raw)) {
            return $default;
        }

        foreach ($keys as $key) {
            $value = "";

            if (strpos($key, ".") !== false) {
                $value = $this->_get_nested_value_from_array($raw, $key);
            } else if (array_key_exists($key, $raw)) {
                $value = $raw[$key];
            }

            if ($value !== "" && $value !== null) {
                if (is_array($value)) {
                    $flat = array();
                    foreach ($value as $v) {
                        if (is_scalar($v) || $v === null) {
                            $flat[] = (string) $v;
                        } else if (is_array($v)) {
                            $name = get_array_value($v, "name");
                            if ($name) {
                                $flat[] = (string) $name;
                            }
                        }
                    }
                    if (count($flat)) {
                        return implode(", ", $flat);
                    }
                    return json_encode($value);
                }
                return (string) $value;
            }
        }

        return $default;
    }

    private function _get_nested_value_from_array($source, $path = "") {
        if (!is_array($source) || !$path) {
            return "";
        }

        $parts = explode(".", $path);
        $cursor = $source;
        foreach ($parts as $part) {
            if (!is_array($cursor)) {
                return "";
            }

            if (array_key_exists($part, $cursor)) {
                $cursor = $cursor[$part];
                continue;
            }

            // If current cursor is a list and key not found directly, try each item recursively.
            if (isset($cursor[0]) && is_array($cursor[0])) {
                $remaining_parts = array_slice($parts, array_search($part, $parts, true));
                $remaining_path = implode(".", $remaining_parts);
                foreach ($cursor as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $value = $this->_get_nested_value_from_array($item, $remaining_path);
                    if ($value !== "" && $value !== null) {
                        return $value;
                    }
                }
            }
            return "";
        }
        return $cursor;
    }

    private function _get_pretty_raw_json($asset) {
        $raw = isset($asset->raw_json) ? json_decode((string) $asset->raw_json, true) : null;
        if (!is_array($raw)) {
            return "{}";
        }

        return json_encode($raw, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    private function _get_client_requesters_dropdown($client_id = 0) {
        $dropdown = array("" => "- Unassigned -");
        if (!$client_id) {
            return $dropdown;
        }

        $users = $this->Users_model->get_dropdown_list(array("first_name", "last_name"), "id", array(
            "deleted" => 0,
            "user_type" => "client",
            "client_id" => $client_id
        ));
        foreach ($users as $id => $name) {
            $dropdown[$id] = $name;
        }

        return $dropdown;
    }

    private function _get_client_tickets_dropdown($client_id = 0) {
        $dropdown = array("" => "- Unlinked -");
        if (!$client_id) {
            return $dropdown;
        }

        $db = db_connect();
        $tickets_table = $db->prefixTable("tickets");
        $tickets = $db->query("SELECT id, title FROM $tickets_table WHERE deleted=0 AND client_id=? ORDER BY id DESC LIMIT 200", array($client_id))->getResult();
        foreach ($tickets as $ticket) {
            $dropdown[$ticket->id] = "#" . $ticket->id . " - " . $ticket->title;
        }

        return $dropdown;
    }

    private function _get_assets_dataset($filters = array()) {
        $db = db_connect();
        $assets_table = $db->prefixTable("superops_assets");
        $clients_table = $db->prefixTable("clients");
        $users_table = $db->prefixTable("users");
        $tickets_table = $db->prefixTable("tickets");

        $where = "WHERE a.deleted=0";
        $bind = array();

        $status = strtoupper(trim((string) get_array_value($filters, "status")));
        if ($status) {
            $where .= " AND UPPER(a.status)=?";
            $bind[] = $status;
        }

        $mapping_state = trim((string) get_array_value($filters, "mapping_state"));
        if ($mapping_state === "mapped") {
            $where .= " AND a.client_id>0";
        } else if ($mapping_state === "unmapped") {
            $where .= " AND a.client_id=0";
        }

        $filter_client_id = (int) get_array_value($filters, "filter_client_id");
        if ($filter_client_id) {
            $where .= " AND a.client_id=?";
            $bind[] = $filter_client_id;
        }

        $filter_superops_company_id = trim((string) get_array_value($filters, "filter_superops_company_id"));
        if ($filter_superops_company_id) {
            $where .= " AND a.superops_company_id=?";
            $bind[] = $filter_superops_company_id;
        }

        $source_type = trim((string) get_array_value($filters, "source_type"));
        if ($source_type) {
            $where .= " AND a.source_type=?";
            $bind[] = $source_type;
        }

        $assignment_state = trim((string) get_array_value($filters, "assignment_state"));
        if ($assignment_state === "assigned") {
            $where .= " AND (a.requester_id>0 OR a.ticket_id>0)";
        } else if ($assignment_state === "unassigned") {
            $where .= " AND a.requester_id=0 AND a.ticket_id=0";
        }

        $requester_id = (int) get_array_value($filters, "requester_id");
        if ($requester_id) {
            $where .= " AND a.requester_id=?";
            $bind[] = $requester_id;
        }

        $ticket_id = (int) get_array_value($filters, "ticket_id");
        if ($ticket_id) {
            $where .= " AND a.ticket_id=?";
            $bind[] = $ticket_id;
        }

        $sql = "SELECT a.*,
                       c.company_name AS client_name,
                       CONCAT(r.first_name, ' ', r.last_name) AS requester_name,
                       t.title AS ticket_title
                FROM $assets_table a
                LEFT JOIN $clients_table c ON c.id=a.client_id
                LEFT JOIN $users_table r ON r.id=a.requester_id
                LEFT JOIN $tickets_table t ON t.id=a.ticket_id
                $where
                ORDER BY a.asset_name ASC";

        $assets = $db->query($sql, $bind)->getResult();
        $filtered = array();

        $asset_category = trim((string) get_array_value($filters, "asset_category"));
        $patch_state = trim((string) get_array_value($filters, "patch_state"));

        foreach ($assets as $asset) {
            $details = $this->_extract_asset_details($asset);
            $os_value = strtoupper(trim((string) $details["os"]));
            $type_value = strtoupper(trim((string) $asset->asset_type));
            $patch_value = strtoupper(trim((string) $details["patch_status"]));

            if ($asset_category === "server") {
                if (strpos($os_value, "SERVER") === false && strpos($type_value, "SERVER") === false) {
                    continue;
                }
            } else if ($asset_category === "workstation") {
                $is_workstation = (strpos($os_value, "WINDOWS") !== false || strpos($type_value, "WORKSTATION") !== false || strpos($type_value, "DESKTOP") !== false || strpos($type_value, "LAPTOP") !== false);
                if (!$is_workstation) {
                    continue;
                }
            }

            if ($patch_state === "fully_patched" && strpos($patch_value, "FULLY PATCHED") === false) {
                continue;
            }
            if ($patch_state === "pending_reboot" && strpos($patch_value, "REBOOT") === false) {
                continue;
            }

            $filtered[] = $asset;
        }

        return $filtered;
    }

    function operations($client_id) {
        validate_numeric_value($client_id);
        $this->_validate_client_view_access($client_id);
        $this->restrict_client_access();

        if (!$client_id) {
            show_404();
        }

        $db = db_connect();
        if (!$db->tableExists($db->prefixTable("client_ticket_policies"))) {
            return "<div class='alert alert-warning m20'>Run client operations SQL migration first.</div>";
        }

        $Client_ticket_policies_model = model("App\Models\Client_ticket_policies_model");
        $policy_info = $Client_ticket_policies_model->get_one_by_client($client_id);
        $policy_defaults = (object) array(
            "id" => 0,
            "client_id" => $client_id,
            "default_ticket_type_id" => 0,
            "default_assigned_to" => 0,
            "default_priority" => "medium",
            "apply_on_imap" => 1,
            "allowed_sender_domains" => "",
            "allowed_sender_emails" => "",
            "unknown_sender_action" => "reject",
            "fallback_contact_id" => 0,
            "notify_on_sla_breach" => 0,
            "escalation_user_id" => 0
        );
        if (!$policy_info) {
            $policy_info = $policy_defaults;
        } else {
            foreach ($policy_defaults as $key => $value) {
                if (!isset($policy_info->$key)) {
                    $policy_info->$key = $value;
                }
            }
        }

        $ticket_types_dropdown = array("" => "-");
        $ticket_types = $this->Ticket_types_model->get_details()->getResult();
        foreach ($ticket_types as $tt) {
            $ticket_types_dropdown[$tt->id] = $tt->title;
        }

        $assignees_dropdown = array("" => "- Unassigned -");
        $assignees = $this->Users_model->get_dropdown_list(array("first_name", "last_name"), "id", array("deleted" => 0, "status" => "active", "user_type" => "staff"));
        foreach ($assignees as $id => $name) {
            $assignees_dropdown[$id] = $name;
        }

        $priority_dropdown = array(
            "low" => app_lang("low"),
            "medium" => app_lang("medium"),
            "high" => app_lang("high"),
            "urgent" => app_lang("urgent")
        );

        $unknown_sender_action_dropdown = array(
            "reject" => "Reject",
            "create_unassigned" => "Create unassigned",
            "fallback_requester" => "Use fallback requester"
        );

        $client_contacts_dropdown = array("" => "-");
        $contacts = $this->Users_model->get_dropdown_list(array("first_name", "last_name"), "id", array("deleted" => 0, "user_type" => "client", "client_id" => $client_id));
        foreach ($contacts as $id => $name) {
            $client_contacts_dropdown[$id] = $name;
        }

        $tickets_table = $db->prefixTable("tickets");
        $open_row = $db->query("SELECT COUNT(id) AS total FROM $tickets_table WHERE deleted=0 AND client_id=? AND status!='closed'", array($client_id))->getRow();
        $open_tickets = $open_row ? (int) $open_row->total : 0;

        $new_row = $db->query("SELECT COUNT(id) AS total FROM $tickets_table WHERE deleted=0 AND client_id=? AND created_at>=DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)", array($client_id))->getRow();
        $new_tickets_24h = $new_row ? (int) $new_row->total : 0;

        $active_mailboxes = 0;
        if ($db->tableExists($db->prefixTable("client_mailboxes"))) {
            $mailboxes_table = $db->prefixTable("client_mailboxes");
            $active_row = $db->query("SELECT COUNT(id) AS total FROM $mailboxes_table WHERE deleted=0 AND client_id=? AND is_active=1", array($client_id))->getRow();
            $active_mailboxes = $active_row ? (int) $active_row->total : 0;
        }

        $mailbox_errors_24h = 0;
        $last_mailbox_run = "";
        if ($db->tableExists($db->prefixTable("client_mailbox_logs"))) {
            $logs_table = $db->prefixTable("client_mailbox_logs");
            $error_row = $db->query("SELECT COUNT(id) AS total FROM $logs_table WHERE deleted=0 AND client_id=? AND status='error' AND executed_at>=DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)", array($client_id))->getRow();
            $mailbox_errors_24h = $error_row ? (int) $error_row->total : 0;

            $last_run_row = $db->query("SELECT executed_at FROM $logs_table WHERE deleted=0 AND client_id=? ORDER BY id DESC LIMIT 1", array($client_id))->getRow();
            $last_mailbox_run = $last_run_row ? $last_run_row->executed_at : "";
        }

        $view_data = array(
            "client_id" => $client_id,
            "policy_info" => $policy_info,
            "ticket_types_dropdown" => $ticket_types_dropdown,
            "assignees_dropdown" => $assignees_dropdown,
            "priority_dropdown" => $priority_dropdown,
            "unknown_sender_action_dropdown" => $unknown_sender_action_dropdown,
            "client_contacts_dropdown" => $client_contacts_dropdown,
            "open_tickets" => $open_tickets,
            "new_tickets_24h" => $new_tickets_24h,
            "active_mailboxes" => $active_mailboxes,
            "mailbox_errors_24h" => $mailbox_errors_24h,
            "last_mailbox_run" => $last_mailbox_run
        );

        return $this->template->view("clients/operations/index", $view_data);
    }

    function save_ticket_policy() {
        $this->validate_submitted_data(array(
            "id" => "numeric",
            "client_id" => "required|numeric",
            "default_ticket_type_id" => "numeric",
            "default_assigned_to" => "numeric"
        ));

        $db = db_connect();
        if (!$db->tableExists($db->prefixTable("client_ticket_policies"))) {
            echo json_encode(array("success" => false, "message" => "Client operations table is missing."));
            return;
        }

        $client_id = $this->request->getPost("client_id");
        $this->_validate_client_manage_access($client_id);

        $default_priority = $this->request->getPost("default_priority");
        $allowed_priorities = array("low", "medium", "high", "urgent");
        if (!in_array($default_priority, $allowed_priorities)) {
            $default_priority = "medium";
        }

        $unknown_sender_action = $this->request->getPost("unknown_sender_action");
        $allowed_unknown_sender_actions = array("reject", "create_unassigned", "fallback_requester");
        if (!in_array($unknown_sender_action, $allowed_unknown_sender_actions)) {
            $unknown_sender_action = "reject";
        }

        $data = array(
            "client_id" => $client_id,
            "default_ticket_type_id" => $this->request->getPost("default_ticket_type_id") ? $this->request->getPost("default_ticket_type_id") : 0,
            "default_assigned_to" => $this->request->getPost("default_assigned_to") ? $this->request->getPost("default_assigned_to") : 0,
            "default_priority" => $default_priority,
            "apply_on_imap" => $this->request->getPost("apply_on_imap") ? 1 : 0,
            "allowed_sender_domains" => trim((string) $this->request->getPost("allowed_sender_domains")),
            "allowed_sender_emails" => trim((string) $this->request->getPost("allowed_sender_emails")),
            "unknown_sender_action" => $unknown_sender_action,
            "fallback_contact_id" => $this->request->getPost("fallback_contact_id") ? $this->request->getPost("fallback_contact_id") : 0,
            "notify_on_sla_breach" => $this->request->getPost("notify_on_sla_breach") ? 1 : 0,
            "escalation_user_id" => $this->request->getPost("escalation_user_id") ? $this->request->getPost("escalation_user_id") : 0,
            "updated_by" => $this->login_user->id,
            "updated_at" => get_current_utc_time()
        );

        // Keep save compatible with partially-migrated databases.
        $existing_columns = array_flip($db->getFieldNames($db->prefixTable("client_ticket_policies")));
        foreach (array_keys($data) as $field) {
            if (!isset($existing_columns[$field])) {
                unset($data[$field]);
            }
        }

        $Client_ticket_policies_model = model("App\Models\Client_ticket_policies_model");
        $existing = $Client_ticket_policies_model->get_one_by_client($client_id);
        $save_id = $Client_ticket_policies_model->ci_save($data, $existing ? $existing->id : 0);

        if ($save_id) {
            echo json_encode(array("success" => true, "message" => app_lang("record_saved")));
        } else {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
        }
    }

    function triage_rules_list_data($client_id = 0) {
        validate_numeric_value($client_id);
        $this->_validate_client_view_access($client_id);

        $db = db_connect();
        if (!$db->tableExists($db->prefixTable("client_ticket_triage_rules"))) {
            echo json_encode(array("data" => array()));
            return;
        }

        $Client_ticket_triage_rules_model = model("App\Models\Client_ticket_triage_rules_model");
        $list_data = $Client_ticket_triage_rules_model->get_details(array("client_id" => $client_id))->getResult();
        $result = array();
        foreach ($list_data as $data) {
            $result[] = array(
                $data->name,
                $data->sender_domain ? $data->sender_domain : "-",
                $data->subject_keyword ? $data->subject_keyword : "-",
                $data->ticket_type_title ? $data->ticket_type_title : "-",
                $data->assignee_name ? $data->assignee_name : "-",
                $data->priority ? ucfirst($data->priority) : "-",
                $data->labels ? $data->labels : "-",
                $data->is_active ? "<span class='badge bg-success'>Active</span>" : "<span class='badge bg-warning text-dark'>Inactive</span>",
                modal_anchor(get_uri("clients/triage_rule_modal_form"), "<i data-feather='edit' class='icon-16'></i>", array("class" => "edit", "title" => "Edit triage rule", "data-post-id" => $data->id, "data-post-client_id" => $client_id))
                    . js_anchor("<i data-feather='x' class='icon-16'></i>", array("title" => app_lang("delete"), "class" => "delete ml10", "data-id" => $data->id, "data-action-url" => get_uri("clients/delete_triage_rule"), "data-action" => "delete"))
            );
        }
        echo json_encode(array("data" => $result));
    }

    function triage_rule_modal_form() {
        $this->validate_submitted_data(array(
            "id" => "numeric",
            "client_id" => "required|numeric"
        ));

        $client_id = $this->request->getPost("client_id");
        $this->_validate_client_manage_access($client_id);

        $db = db_connect();
        if (!$db->tableExists($db->prefixTable("client_ticket_triage_rules"))) {
            app_redirect("forbidden");
        }

        $id = $this->request->getPost("id");
        $Client_ticket_triage_rules_model = model("App\Models\Client_ticket_triage_rules_model");
        $view_data["model_info"] = $Client_ticket_triage_rules_model->get_one($id);
        $view_data["client_id"] = $client_id;

        $view_data["ticket_types_dropdown"] = array("" => "-") + $this->Ticket_types_model->get_dropdown_list(array("title"), "id");
        $view_data["assignees_dropdown"] = array("" => "- Unassigned -") + $this->Users_model->get_dropdown_list(array("first_name", "last_name"), "id", array("deleted" => 0, "status" => "active", "user_type" => "staff"));
        $view_data["priority_dropdown"] = array(
            "low" => app_lang("low"),
            "medium" => app_lang("medium"),
            "high" => app_lang("high"),
            "urgent" => app_lang("urgent")
        );

        return $this->template->view("clients/operations/triage_rule_modal_form", $view_data);
    }

    function save_triage_rule() {
        $this->validate_submitted_data(array(
            "id" => "numeric",
            "client_id" => "required|numeric",
            "name" => "required"
        ));

        $client_id = $this->request->getPost("client_id");
        $this->_validate_client_manage_access($client_id);

        $db = db_connect();
        if (!$db->tableExists($db->prefixTable("client_ticket_triage_rules"))) {
            echo json_encode(array("success" => false, "message" => "Client triage rules table is missing."));
            return;
        }

        $priority = $this->request->getPost("priority");
        $allowed_priorities = array("low", "medium", "high", "urgent");
        if (!in_array($priority, $allowed_priorities)) {
            $priority = "medium";
        }

        $data = array(
            "client_id" => $client_id,
            "name" => $this->request->getPost("name"),
            "sender_domain" => trim((string) $this->request->getPost("sender_domain")),
            "subject_keyword" => trim((string) $this->request->getPost("subject_keyword")),
            "ticket_type_id" => $this->request->getPost("ticket_type_id") ? $this->request->getPost("ticket_type_id") : 0,
            "assigned_to" => $this->request->getPost("assigned_to") ? $this->request->getPost("assigned_to") : 0,
            "priority" => $priority,
            "labels" => trim((string) $this->request->getPost("labels")),
            "sort_order" => $this->request->getPost("sort_order") ? (int) $this->request->getPost("sort_order") : 0,
            "is_active" => $this->request->getPost("is_active") ? 1 : 0
        );

        $Client_ticket_triage_rules_model = model("App\Models\Client_ticket_triage_rules_model");
        $save_id = $Client_ticket_triage_rules_model->ci_save($data, $this->request->getPost("id"));

        if ($save_id) {
            echo json_encode(array("success" => true, "message" => app_lang("record_saved")));
        } else {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
        }
    }

    function delete_triage_rule() {
        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $id = $this->request->getPost("id");
        $Client_ticket_triage_rules_model = model("App\Models\Client_ticket_triage_rules_model");
        $rule = $Client_ticket_triage_rules_model->get_one($id);
        if (!$rule || !$rule->id) {
            echo json_encode(array("success" => false, "message" => app_lang("record_not_found")));
            return;
        }

        $this->_validate_client_manage_access($rule->client_id);

        if ($this->request->getPost("undo")) {
            $success = $Client_ticket_triage_rules_model->delete($id, true);
        } else {
            $success = $Client_ticket_triage_rules_model->delete($id);
        }

        if ($success) {
            echo json_encode(array("success" => true, "message" => app_lang("record_deleted")));
        } else {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
        }
    }

    function requester_import_dry_run_modal_form($client_id = 0) {
        if (!$client_id) {
            $client_id = (int) $this->request->getPost("client_id");
        }
        validate_numeric_value($client_id);
        $this->_validate_client_manage_access($client_id);

        $client_info = $this->Clients_model->get_one($client_id);
        if (!$client_info || !$client_info->id) {
            show_404();
        }

        return $this->template->view("clients/requesters/import_dry_run_modal", array(
            "client_id" => $client_id,
            "client_info" => $client_info
        ));
    }

    private function _read_csv_assoc_rows($file_path) {
        $rows = array();
        if (!is_file($file_path)) {
            return $rows;
        }

        $handle = fopen($file_path, "r");
        if (!$handle) {
            return $rows;
        }

        $headers = fgetcsv($handle);
        if (!$headers || !is_array($headers)) {
            fclose($handle);
            return $rows;
        }

        $headers = array_map(function ($header) {
            return trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $header));
        }, $headers);

        while (($data = fgetcsv($handle)) !== false) {
            $row = array();
            foreach ($headers as $index => $header) {
                $row[$header] = isset($data[$index]) ? trim((string) $data[$index]) : "";
            }
            $rows[] = $row;
        }

        fclose($handle);
        return $rows;
    }

    private function _normalize_phone_for_preview($value) {
        $value = trim((string) $value);
        if (strpos($value, "'") === 0) {
            $value = ltrim($value, "'");
        }
        return trim($value);
    }

    private function _find_contact_by_email($email) {
        $email = trim(strtolower((string) $email));
        if (!$email) {
            return null;
        }

        $db = db_connect();
        $users_table = $db->prefixTable("users");
        if (!$db->tableExists($users_table)) {
            return null;
        }

        return $db->query(
            "SELECT id, user_type, client_id, first_name, last_name, email FROM $users_table WHERE deleted=0 AND LOWER(email)=? LIMIT 1",
            array($email)
        )->getRow();
    }

    private function _get_csv_row_value($row, $keys = array()) {
        foreach ($keys as $key) {
            $value = trim((string) get_array_value($row, $key));
            if ($value !== "") {
                return $value;
            }
        }
        return "";
    }

    private function _derive_names_from_display_name($display_name) {
        $display_name = trim((string) $display_name);
        if (!$display_name) {
            return array("", "");
        }

        $parts = preg_split('/\s+/', $display_name);
        if (!$parts || !count($parts)) {
            return array("", "");
        }

        $first = trim((string) $parts[0]);
        $last = "";
        if (count($parts) > 1) {
            $last = trim((string) implode(" ", array_slice($parts, 1)));
        }
        return array($first, $last);
    }

    function requester_import_dry_run_preview($client_id = 0) {
        validate_numeric_value($client_id);
        $this->_validate_client_manage_access($client_id);

        if (!isset($_FILES["requester_csv_file"])) {
            echo json_encode(array("success" => false, "message" => "Select a CSV file."));
            return;
        }

        $file = $_FILES["requester_csv_file"];
        if (!(isset($file["tmp_name"]) && is_uploaded_file($file["tmp_name"]))) {
            echo json_encode(array("success" => false, "message" => "Unable to read uploaded file."));
            return;
        }

        $name = strtolower((string) ($file["name"] ?? ""));
        if (substr($name, -4) !== ".csv") {
            echo json_encode(array("success" => false, "message" => "Only CSV files are supported for this dry run."));
            return;
        }

        $rows = $this->_read_csv_assoc_rows($file["tmp_name"]);
        if (!count($rows)) {
            echo json_encode(array("success" => false, "message" => "No data rows found in file."));
            return;
        }

        $expected_headers = array(
            "Display name", "Email Address", "First name", "Last name", "Title", "Department", "CountryOrRegion",
            "Office", "Block credential", "Licenses", "Mobile Phone", "Phone number", "Postal code", "Street address"
        );
        $input_headers = array_keys($rows[0]);

        $summary = array(
            "rows_total" => count($rows),
            "create_count" => 0,
            "update_count" => 0,
            "skip_count" => 0,
            "warning_count" => 0
        );
        $preview_rows = array();

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $display_name = trim((string) get_array_value($row, "Display name"));
            $email = trim((string) get_array_value($row, "Email Address"));
            $first_name = trim((string) get_array_value($row, "First name"));
            $last_name = trim((string) get_array_value($row, "Last name"));
            $title = trim((string) get_array_value($row, "Title"));
            $department = trim((string) get_array_value($row, "Department"));
            $office = trim((string) get_array_value($row, "Office"));
            $mobile_phone = $this->_normalize_phone_for_preview(get_array_value($row, "Mobile Phone"));
            $phone = $this->_normalize_phone_for_preview(get_array_value($row, "Phone number"));
            $country = trim((string) get_array_value($row, "CountryOrRegion"));
            $postal_code = trim((string) get_array_value($row, "Postal code"));
            $street_address = trim((string) get_array_value($row, "Street address"));
            $licenses = trim((string) get_array_value($row, "Licenses"));
            $blocked = strtoupper(trim((string) get_array_value($row, "Block credential")));
            $line_manager = $this->_get_csv_row_value($row, array("Line Manager", "Manager", "Manager Name"));
            $line_manager_email = $this->_get_csv_row_value($row, array("Line Manager Email", "Manager Email"));

            $warnings = array();
            $action = "skip";
            $reason = "";

            if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $reason = "Missing or invalid email address";
            } else {
                if (!$first_name || !$last_name) {
                    list($derived_first, $derived_last) = $this->_derive_names_from_display_name($display_name);
                    if (!$first_name) {
                        $first_name = $derived_first;
                    }
                    if (!$last_name) {
                        $last_name = $derived_last;
                    }
                    $warnings[] = "Name completed from display name";
                }

                $existing = $this->_find_contact_by_email($email);
                if ($existing && $existing->id) {
                    if ((string) $existing->user_type !== "client") {
                        $reason = "Email belongs to a staff/internal user";
                    } else if ((int) $existing->client_id !== (int) $client_id) {
                        $reason = "Email already exists under another client";
                    } else {
                        $action = "update";
                        $reason = "Existing requester on this client";
                    }
                } else {
                    $action = "create";
                    $reason = "New requester";
                }
            }

            if ($blocked === "TRUE") {
                $warnings[] = "Account is blocked in Office365 export";
            }
            if (!$department) {
                $warnings[] = "Department is empty";
            }
            if (!$office) {
                $warnings[] = "Office is empty";
            }

            if ($action === "create") {
                $summary["create_count"]++;
            } else if ($action === "update") {
                $summary["update_count"]++;
            } else {
                $summary["skip_count"]++;
            }
            $summary["warning_count"] += count($warnings);

            $preview_rows[] = array(
                "line" => $line,
                "action" => $action,
                "reason" => $reason,
                "display_name" => $display_name,
                "email" => $email,
                "first_name" => $first_name,
                "last_name" => $last_name,
                "title" => $title,
                "department" => $department,
                "country" => $country,
                "office_location" => $office,
                "office365_upn" => $email,
                "mobile_phone" => $mobile_phone,
                "phone" => $phone,
                "postal_code" => $postal_code,
                "street_address" => $street_address,
                "licenses" => $licenses,
                "line_manager" => $line_manager,
                "line_manager_email" => $line_manager_email,
                "warnings" => $warnings
            );
        }

        $client_info = $this->Clients_model->get_one($client_id);
        $result_html = $this->template->view("clients/requesters/import_dry_run_result", array(
            "client_info" => $client_info,
            "summary" => $summary,
            "preview_rows" => $preview_rows,
            "expected_headers" => $expected_headers,
            "input_headers" => $input_headers
        ));

        echo json_encode(array(
            "success" => true,
            "message" => "Dry run complete. No records were imported.",
            "data" => $result_html
        ));
    }

    function requester_import_execute($client_id = 0) {
        validate_numeric_value($client_id);
        $this->_validate_client_manage_access($client_id);

        if (!isset($_FILES["requester_csv_file"])) {
            echo json_encode(array("success" => false, "message" => "Select a CSV file."));
            return;
        }

        $file = $_FILES["requester_csv_file"];
        if (!(isset($file["tmp_name"]) && is_uploaded_file($file["tmp_name"]))) {
            echo json_encode(array("success" => false, "message" => "Unable to read uploaded file."));
            return;
        }

        $name = strtolower((string) ($file["name"] ?? ""));
        if (substr($name, -4) !== ".csv") {
            echo json_encode(array("success" => false, "message" => "Only CSV files are supported."));
            return;
        }

        $rows = $this->_read_csv_assoc_rows($file["tmp_name"]);
        if (!count($rows)) {
            echo json_encode(array("success" => false, "message" => "No data rows found in file."));
            return;
        }

        $summary = array(
            "rows_total" => count($rows),
            "created" => 0,
            "updated" => 0,
            "skipped" => 0,
            "errors" => 0
        );

        foreach ($rows as $row) {
            $display_name = trim((string) get_array_value($row, "Display name"));
            $email = trim((string) get_array_value($row, "Email Address"));
            $first_name = trim((string) get_array_value($row, "First name"));
            $last_name = trim((string) get_array_value($row, "Last name"));
            $title = trim((string) get_array_value($row, "Title"));
            $department = trim((string) get_array_value($row, "Department"));
            $office = trim((string) get_array_value($row, "Office"));
            $mobile_phone = $this->_normalize_phone_for_preview(get_array_value($row, "Mobile Phone"));
            $phone = $this->_normalize_phone_for_preview(get_array_value($row, "Phone number"));
            $country = trim((string) get_array_value($row, "CountryOrRegion"));
            $postal_code = trim((string) get_array_value($row, "Postal code"));
            $street_address = trim((string) get_array_value($row, "Street address"));
            $licenses = trim((string) get_array_value($row, "Licenses"));
            $blocked = strtoupper(trim((string) get_array_value($row, "Block credential"))) === "TRUE" ? 1 : 0;
            $line_manager = $this->_get_csv_row_value($row, array("Line Manager", "Manager", "Manager Name"));
            $line_manager_email = $this->_get_csv_row_value($row, array("Line Manager Email", "Manager Email"));

            if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $summary["skipped"]++;
                continue;
            }

            if (!$first_name || !$last_name) {
                list($derived_first, $derived_last) = $this->_derive_names_from_display_name($display_name);
                if (!$first_name) {
                    $first_name = $derived_first;
                }
                if (!$last_name) {
                    $last_name = $derived_last;
                }
            }

            $existing = $this->_find_contact_by_email($email);
            if ($existing && $existing->id) {
                if ((string) $existing->user_type !== "client" || (int) $existing->client_id !== (int) $client_id) {
                    $summary["skipped"]++;
                    continue;
                }
                $save_data = array(
                    "first_name" => $first_name,
                    "last_name" => $last_name,
                    "job_title" => $title,
                    "office365_upn" => $email,
                    "department" => $department,
                    "manager_name" => $line_manager,
                    "manager_email" => $line_manager_email,
                    "office_location" => $office,
                    "mobile_phone" => $mobile_phone,
                    "phone" => $phone,
                    "country_or_region" => $country,
                    "office365_blocked" => $blocked,
                    "office365_licenses" => $licenses,
                    "postal_code" => $postal_code,
                    "street_address" => $street_address
                );
                $save_data = clean_data($save_data);
                $saved = $this->Users_model->ci_save($save_data, (int) $existing->id);
                if ($saved) {
                    $summary["updated"]++;
                } else {
                    $summary["errors"]++;
                }
            } else {
                $save_data = array(
                    "user_type" => "client",
                    "client_id" => (int) $client_id,
                    "client_permissions" => "all",
                    "first_name" => $first_name,
                    "last_name" => $last_name,
                    "email" => strtolower($email),
                    "password" => "",
                    "created_at" => get_current_utc_time(),
                    "job_title" => $title,
                    "office365_upn" => $email,
                    "department" => $department,
                    "manager_name" => $line_manager,
                    "manager_email" => $line_manager_email,
                    "office_location" => $office,
                    "mobile_phone" => $mobile_phone,
                    "phone" => $phone,
                    "country_or_region" => $country,
                    "office365_blocked" => $blocked,
                    "office365_licenses" => $licenses,
                    "postal_code" => $postal_code,
                    "street_address" => $street_address
                );
                $save_data = clean_data($save_data);
                $saved = $this->Users_model->ci_save($save_data);
                if ($saved) {
                    $summary["created"]++;
                } else {
                    $summary["errors"]++;
                }
            }
        }

        echo json_encode(array(
            "success" => true,
            "message" => "Import completed. Created: " . $summary["created"] . ", Updated: " . $summary["updated"] . ", Skipped: " . $summary["skipped"] . ", Errors: " . $summary["errors"] . ".",
            "summary" => $summary
        ));
    }

    /* load events tab  */

    function events($client_id) {
        validate_numeric_value($client_id);
        $this->_validate_client_view_access($client_id);
        $this->restrict_client_access();

        if ($client_id) {
            $view_data['client_id'] = clean_data($client_id);
            $view_data['calendar_filter_dropdown'] = $this->get_calendar_filter_dropdown("client");
            $view_data['event_labels_dropdown'] = json_encode($this->make_labels_dropdown("event", "", true, app_lang("event") . " " . strtolower(app_lang("label"))));
            $view_data['view_type'] = 'client_details_events_tab';
            return $this->template->view("events/index", $view_data);
        }
    }

    private function _get_details_page_layout_setting() {
        $details_page_layout = get_setting("details_page_layout");
        $layout_settings = array();
        if ($details_page_layout) {
            $layout_settings = unserialize($details_page_layout);
        }

        return [
            "note_card_layout" => isset($layout_settings['client_details_notes']) ? $layout_settings['client_details_notes'] : '',
            "task_card_layout" => isset($layout_settings['client_details_tasks']) ? $layout_settings['client_details_tasks'] : '',
            "event_card_layout" => isset($layout_settings['client_details_events']) ? $layout_settings['client_details_events'] : '',
            "ticket_card_layout" => isset($layout_settings['client_details_tickets']) ? $layout_settings['client_details_tickets'] : ''
        ];
    }

    /* -------------------------------------------------------
     * Save client portal logo URL (stored in settings table)
     * POST: client_id, logo_url
     * ------------------------------------------------------- */
    function save_client_logo($client_id = 0) {
        $this->access_only_allowed_members();
        validate_numeric_value($client_id);
        $this->_validate_client_manage_access($client_id);

        $logo_url = trim($this->request->getPost('logo_url'));

        // Basic URL validation — allow empty to clear the logo
        if ($logo_url && !filter_var($logo_url, FILTER_VALIDATE_URL)) {
            echo json_encode(array("success" => false, "message" => "Invalid URL format."));
            return;
        }

        $this->Settings_model->save_setting("client_logo_" . $client_id, $logo_url, "system");
        echo json_encode(array("success" => true, "message" => app_lang("record_saved")));
    }
}


/* End of file clients.php */
/* Location: ./app/controllers/clients.php */
