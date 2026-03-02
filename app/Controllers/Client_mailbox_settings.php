<?php

namespace App\Controllers;

use App\Libraries\Imap;

class Client_mailbox_settings extends Security_Controller {

    protected $Client_mailboxes_model;
    protected $Client_email_templates_model;
    protected $Client_mailbox_logs_model;

    function __construct() {
        parent::__construct();
        $this->access_only_admin_or_settings_admin();
        $this->Client_mailboxes_model = model("App\Models\Client_mailboxes_model");
        $this->Client_email_templates_model = model("App\Models\Client_email_templates_model");
        $this->Client_mailbox_logs_model = model("App\Models\Client_mailbox_logs_model");
    }

    private function _table_exists($table) {
        $db = db_connect();
        return $db->tableExists($db->prefixTable($table));
    }

    private function _required_tables_exist() {
        return $this->_table_exists("client_mailboxes") && $this->_table_exists("client_email_templates");
    }

    private function _migration_message() {
        return "Required tables are missing. Run /updates/version_4.0/client_mailboxes_and_templates.sql on your database.";
    }

    function mailboxes() {
        if (!$this->_table_exists("client_mailboxes")) {
            return "<div class='alert alert-warning m20'>" . $this->_migration_message() . "</div>";
        }

        return $this->template->view("settings/tickets/client_mailboxes/index");
    }

    function mailbox_list_data($client_id = 0) {
        if (!$this->_table_exists("client_mailboxes")) {
            echo json_encode(array("data" => array()));
            return;
        }

        $post_client_id = $this->request->getPost("client_id");
        $client_id = $post_client_id ? $post_client_id : $client_id;

        $list_data = $this->Client_mailboxes_model->get_details(array(
            "client_id" => $client_id
        ))->getResult();
        $result = array();
        foreach ($list_data as $data) {
            $result[] = $this->_make_mailbox_row($data);
        }

        echo json_encode(array("data" => $result));
    }

    function mailbox_modal_form() {
        $this->validate_submitted_data(array(
            "id" => "numeric"
        ));

        if (!$this->_table_exists("client_mailboxes")) {
            app_redirect("forbidden");
        }

        $id = $this->request->getPost("id");
        $selected_client_id = $this->request->getPost("client_id");
        $view_data["model_info"] = $this->Client_mailboxes_model->get_one($id);
        if (!$id && $selected_client_id) {
            $view_data["model_info"]->client_id = $selected_client_id;
        }

        $view_data["clients_dropdown"] = array("" => "- Select client -") + $this->Clients_model->get_dropdown_list(array("company_name"), "id", array("deleted" => 0));

        return $this->template->view("settings/tickets/client_mailboxes/modal_form", $view_data);
    }

    function save_mailbox() {
        if (!$this->_table_exists("client_mailboxes")) {
            echo json_encode(array("success" => false, "message" => $this->_migration_message()));
            return;
        }

        $this->validate_submitted_data(array(
            "id" => "numeric",
            "client_id" => "required|numeric",
            "title" => "required"
        ));

        $id = $this->request->getPost("id");
        $incoming_enabled = $this->request->getPost("incoming_enabled") ? 1 : 0;
        $outgoing_enabled = $this->request->getPost("outgoing_enabled") ? 1 : 0;

        $imap_password = $this->request->getPost("imap_password");
        if ($imap_password === "******") {
            $imap_password = $id ? $this->Client_mailboxes_model->get_one($id)->imap_password : "";
        } else if ($imap_password) {
            $imap_password = encode_id($imap_password, "client_imap_password");
        } else {
            $imap_password = "";
        }

        $smtp_pass = $this->request->getPost("smtp_pass");
        if ($smtp_pass === "******") {
            $smtp_pass = $id ? $this->Client_mailboxes_model->get_one($id)->smtp_pass : "";
        } else if ($smtp_pass) {
            $smtp_pass = encode_id($smtp_pass, "client_smtp_pass");
        } else {
            $smtp_pass = "";
        }

        if ($incoming_enabled) {
            $imap_host = trim((string) $this->request->getPost("imap_host"));
            $imap_port = trim((string) $this->request->getPost("imap_port"));
            $imap_email = trim((string) $this->request->getPost("imap_email"));
            if (!$imap_host || !$imap_port || !$imap_email || !$imap_password) {
                echo json_encode(array("success" => false, "message" => "Incoming mailbox requires host, port, email and password."));
                return;
            }
        }

        $email_protocol = $this->request->getPost("email_protocol") ? $this->request->getPost("email_protocol") : "smtp";
        if ($outgoing_enabled && $email_protocol === "smtp") {
            $smtp_host = trim((string) $this->request->getPost("smtp_host"));
            $smtp_port = trim((string) $this->request->getPost("smtp_port"));
            $smtp_user = trim((string) $this->request->getPost("smtp_user"));
            if (!$smtp_host || !$smtp_port || !$smtp_user || !$smtp_pass) {
                echo json_encode(array("success" => false, "message" => "Outgoing SMTP requires host, port, username and password."));
                return;
            }
        }

        $data = array(
            "client_id" => $this->request->getPost("client_id"),
            "title" => $this->request->getPost("title"),
            "imap_type" => "general_imap",
            "incoming_enabled" => $incoming_enabled,
            "imap_host" => $this->request->getPost("imap_host"),
            "imap_port" => $this->request->getPost("imap_port"),
            "imap_encryption" => $this->request->getPost("imap_encryption"),
            "imap_email" => $this->request->getPost("imap_email"),
            "imap_password" => $imap_password,
            "outgoing_enabled" => $outgoing_enabled,
            "email_protocol" => $email_protocol,
            "smtp_host" => $this->request->getPost("smtp_host"),
            "smtp_port" => $this->request->getPost("smtp_port"),
            "smtp_user" => $this->request->getPost("smtp_user"),
            "smtp_pass" => $smtp_pass,
            "smtp_security_type" => $this->request->getPost("smtp_security_type"),
            "from_name" => $this->request->getPost("from_name"),
            "from_email" => $this->request->getPost("from_email"),
            "reply_to" => $this->request->getPost("reply_to"),
            "is_default" => $this->request->getPost("is_default") ? 1 : 0,
            "is_active" => $this->request->getPost("is_active") ? 1 : 0
        );

        if (!$id) {
            $data["created_by"] = $this->login_user->id;
        }

        try {
            $save_id = $this->Client_mailboxes_model->ci_save($data, $id);
            if ($save_id) {
                echo json_encode(array("success" => true, "data" => $this->_mailbox_row_data($save_id), "id" => $save_id, "message" => app_lang("record_saved")));
            } else {
                echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            }
        } catch (\Throwable $e) {
            log_message("error", "Save client mailbox failed: " . $e->getMessage());
            echo json_encode(array("success" => false, "message" => "Save failed. Check logs for details."));
        }
    }

    function delete_mailbox() {
        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        if (!$this->_table_exists("client_mailboxes")) {
            echo json_encode(array("success" => false, "message" => $this->_migration_message()));
            return;
        }

        $id = $this->request->getPost("id");
        if ($this->request->getPost("undo")) {
            if ($this->Client_mailboxes_model->delete($id, true)) {
                echo json_encode(array("success" => true, "data" => $this->_mailbox_row_data($id), "message" => app_lang("record_undone")));
            } else {
                echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            }
        } else {
            if ($this->Client_mailboxes_model->delete($id)) {
                echo json_encode(array("success" => true, "message" => app_lang("record_deleted")));
            } else {
                echo json_encode(array("success" => false, "message" => app_lang("record_cannot_be_deleted")));
            }
        }
    }

    function test_mailbox() {
        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        if (!$this->_table_exists("client_mailboxes")) {
            echo json_encode(array("success" => false, "message" => $this->_migration_message()));
            return;
        }

        $mailbox = $this->Client_mailboxes_model->get_one($this->request->getPost("id"));
        if (!$mailbox || !$mailbox->id) {
            echo json_encode(array("success" => false, "message" => app_lang("record_not_found")));
            return;
        }

        if (!$mailbox->incoming_enabled) {
            echo json_encode(array("success" => false, "message" => "Incoming mailbox is disabled for this profile."));
            return;
        }

        try {
            $Imap = new Imap();
            $result = $Imap->test_connection(
                $mailbox->imap_host,
                $mailbox->imap_port,
                $mailbox->imap_encryption,
                $mailbox->imap_email,
                decode_password($mailbox->imap_password, "client_imap_password")
            );

            if ($result["success"]) {
                echo json_encode(array("success" => true, "message" => "Mailbox connection successful."));
            } else {
                echo json_encode(array("success" => false, "message" => $result["message"]));
            }
        } catch (\Throwable $e) {
            log_message("error", "Test client mailbox failed: " . $e->getMessage());
            echo json_encode(array("success" => false, "message" => "Connection test failed. Check logs for details."));
        }
    }

    function templates() {
        if (!$this->_table_exists("client_email_templates")) {
            return "<div class='alert alert-warning m20'>" . $this->_migration_message() . "</div>";
        }

        return $this->template->view("settings/tickets/client_mailboxes/templates_index");
    }

    function template_list_data($client_id = 0) {
        if (!$this->_table_exists("client_email_templates")) {
            echo json_encode(array("data" => array()));
            return;
        }

        $post_client_id = $this->request->getPost("client_id");
        $client_id = $post_client_id ? $post_client_id : $client_id;

        $list_data = $this->Client_email_templates_model->get_details(array(
            "client_id" => $client_id
        ))->getResult();
        $result = array();
        foreach ($list_data as $data) {
            $result[] = $this->_make_template_row($data);
        }

        echo json_encode(array("data" => $result));
    }

    function template_modal_form() {
        $this->validate_submitted_data(array(
            "id" => "numeric"
        ));

        if (!$this->_table_exists("client_email_templates")) {
            app_redirect("forbidden");
        }

        $id = $this->request->getPost("id");
        $selected_client_id = $this->request->getPost("client_id");
        $view_data["model_info"] = $this->Client_email_templates_model->get_one($id);
        if (!$id && $selected_client_id) {
            $view_data["model_info"]->client_id = $selected_client_id;
        }

        $view_data["clients_dropdown"] = array("" => "- Select client -") + $this->Clients_model->get_dropdown_list(array("company_name"), "id", array("deleted" => 0));

        $db = db_connect();
        $email_templates_table = $db->prefixTable("email_templates");
        $template_list = $db->query("SELECT DISTINCT template_name FROM $email_templates_table WHERE deleted=0")->getResult();
        $template_dropdown = array("" => "- Select template -");
        foreach ($template_list as $template) {
            $template_dropdown[$template->template_name] = $template->template_name;
        }
        $view_data["template_dropdown"] = $template_dropdown;

        $languages = get_language_list("list");
        $language_dropdown = array("" => "Default");
        foreach ($languages as $language) {
            $language_dropdown[$language] = ucfirst($language);
        }
        $view_data["language_dropdown"] = $language_dropdown;

        return $this->template->view("settings/tickets/client_mailboxes/template_modal_form", $view_data);
    }

    function save_template_override() {
        if (!$this->_table_exists("client_email_templates")) {
            echo json_encode(array("success" => false, "message" => $this->_migration_message()));
            return;
        }

        $this->validate_submitted_data(array(
            "id" => "numeric",
            "client_id" => "required|numeric",
            "template_name" => "required"
        ));

        $id = $this->request->getPost("id");
        $language = clean_data($this->request->getPost("language"));
        $client_id = $this->request->getPost("client_id");
        $template_name = clean_data($this->request->getPost("template_name"));

        $existing = $this->Client_email_templates_model->get_details(array(
            "client_id" => $client_id,
            "template_name" => $template_name,
            "language" => $language
        ))->getRow();

        if ($existing && (!$id || (int) $existing->id !== (int) $id)) {
            echo json_encode(array("success" => false, "message" => "An override already exists for this client/template/language."));
            return;
        }

        $data = array(
            "client_id" => $client_id,
            "template_name" => $template_name,
            "language" => $language,
            "email_subject" => $this->request->getPost("email_subject"),
            "message" => decode_ajax_post_data($this->request->getPost("message")),
            "signature" => decode_ajax_post_data($this->request->getPost("signature"))
        );

        try {
            $save_id = $this->Client_email_templates_model->ci_save($data, $id);
            if ($save_id) {
                echo json_encode(array("success" => true, "data" => $this->_template_row_data($save_id), "id" => $save_id, "message" => app_lang("record_saved")));
            } else {
                echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            }
        } catch (\Throwable $e) {
            log_message("error", "Save client template override failed: " . $e->getMessage());
            echo json_encode(array("success" => false, "message" => "Save failed. Check logs for details."));
        }
    }

    function delete_template_override() {
        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        if (!$this->_table_exists("client_email_templates")) {
            echo json_encode(array("success" => false, "message" => $this->_migration_message()));
            return;
        }

        $id = $this->request->getPost("id");
        if ($this->request->getPost("undo")) {
            if ($this->Client_email_templates_model->delete($id, true)) {
                echo json_encode(array("success" => true, "data" => $this->_template_row_data($id), "message" => app_lang("record_undone")));
            } else {
                echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            }
        } else {
            if ($this->Client_email_templates_model->delete($id)) {
                echo json_encode(array("success" => true, "message" => app_lang("record_deleted")));
            } else {
                echo json_encode(array("success" => false, "message" => app_lang("record_cannot_be_deleted")));
            }
        }
    }

    function logs() {
        if (!$this->_table_exists("client_mailbox_logs")) {
            return "<div class='alert alert-warning m20'>" . $this->_migration_message() . "</div>";
        }

        $dropdown_list = new \App\Libraries\Dropdown_list($this);
        $view_data["clients_dropdown"] = $dropdown_list->get_clients_id_and_text_dropdown(array("blank_option_text" => "- All clients -"));
        $view_data["status_dropdown"] = json_encode(array(
            array("id" => "", "text" => "- All statuses -"),
            array("id" => "success", "text" => "Success"),
            array("id" => "error", "text" => "Error")
        ));
        $view_data["time_window_dropdown"] = json_encode(array(
            array("id" => "", "text" => "All time"),
            array("id" => "24h", "text" => "Last 24 hours"),
            array("id" => "7d", "text" => "Last 7 days")
        ));

        return $this->template->view("settings/tickets/client_mailboxes/logs_index", $view_data);
    }

    function logs_list_data() {
        if (!$this->_table_exists("client_mailbox_logs")) {
            echo json_encode(array("data" => array()));
            return;
        }

        $client_id = $this->request->getPost("client_id");
        $status = $this->request->getPost("status");
        $time_window = $this->request->getPost("time_window");

        $list_data = $this->Client_mailbox_logs_model->get_details(array(
            "client_id" => $client_id,
            "status" => $status,
            "time_window" => $time_window
        ))->getResult();
        $result = array();

        foreach ($list_data as $data) {
            $status = $data->status === "success" ? "<span class='badge bg-success'>Success</span>" : "<span class='badge bg-danger'>Error</span>";
            $client_name = $data->company_name ? anchor(get_uri("clients/view/" . $data->client_id), $data->company_name) : "-";
            $mailbox_label = $data->mailbox_title ? $data->mailbox_title : $data->mailbox_email;
            $counts = $data->processed_messages . " processed / " . $data->unread_messages . " unread / " . $data->total_messages . " total";

            $result[] = array(
                format_to_datetime($data->executed_at, false),
                $data->run_type ? ucfirst($data->run_type) : "Cron",
                $client_name,
                $mailbox_label ? $mailbox_label : "-",
                $status,
                $counts,
                $data->error_message ? $data->error_message : "-"
            );
        }

        echo json_encode(array("data" => $result));
    }

    private function _mailbox_row_data($id) {
        $data = $this->Client_mailboxes_model->get_details(array("id" => $id))->getRow();
        return $this->_make_mailbox_row($data);
    }

    private function _make_mailbox_row($data) {
        if (!$data) {
            return array();
        }

        $client_info = $this->Clients_model->get_one($data->client_id);
        $client_name = $client_info->id ? anchor(get_uri("clients/view/" . $client_info->id), $client_info->company_name) : "-";

        return array(
            $data->title,
            $client_name,
            $data->imap_email ? $data->imap_email : "-",
            $data->incoming_enabled ? "<span class='badge bg-success'>On</span>" : "<span class='badge bg-secondary'>Off</span>",
            $data->outgoing_enabled ? "<span class='badge bg-success'>On</span>" : "<span class='badge bg-secondary'>Off</span>",
            $data->is_active ? "<span class='badge bg-success'>Active</span>" : "<span class='badge bg-warning text-dark'>Inactive</span>",
            modal_anchor(get_uri("client_mailbox_settings/mailbox_modal_form"), "<i data-feather='edit' class='icon-16'></i>", array("class" => "edit", "title" => "Edit mailbox profile", "data-post-id" => $data->id))
                . js_anchor("<i data-feather='wifi' class='icon-16'></i>", array("title" => "Test incoming connection", "class" => "mailbox-test ml10", "data-id" => $data->id))
                . js_anchor("<i data-feather='x' class='icon-16'></i>", array("title" => app_lang("delete"), "class" => "delete ml10", "data-id" => $data->id, "data-action-url" => get_uri("client_mailbox_settings/delete_mailbox"), "data-action" => "delete"))
        );
    }

    private function _template_row_data($id) {
        $data = $this->Client_email_templates_model->get_details(array("id" => $id))->getRow();
        return $this->_make_template_row($data);
    }

    private function _make_template_row($data) {
        if (!$data) {
            return array();
        }

        $client_info = $this->Clients_model->get_one($data->client_id);
        $client_name = $client_info->id ? anchor(get_uri("clients/view/" . $client_info->id), $client_info->company_name) : "-";
        $language = $data->language ? ucfirst($data->language) : "Default";
        $subject = $data->email_subject ? $data->email_subject : "-";

        return array(
            $client_name,
            $data->template_name,
            $language,
            $subject,
            modal_anchor(get_uri("client_mailbox_settings/template_modal_form"), "<i data-feather='edit' class='icon-16'></i>", array("class" => "edit", "title" => "Edit template override", "data-post-id" => $data->id))
                . js_anchor("<i data-feather='x' class='icon-16'></i>", array("title" => app_lang("delete"), "class" => "delete ml10", "data-id" => $data->id, "data-action-url" => get_uri("client_mailbox_settings/delete_template_override"), "data-action" => "delete"))
        );
    }
}
