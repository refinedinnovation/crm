<?php echo form_open(get_uri("client_mailbox_settings/save_mailbox"), array("id" => "client-mailbox-form", "class" => "general-form", "role" => "form")); ?>
<div class="modal-body clearfix">
    <div class="container-fluid">
        <input type="hidden" name="id" value="<?php echo $model_info->id; ?>" />

        <div class="form-group">
            <div class="row">
                <label class="col-md-3"><?php echo app_lang("client"); ?></label>
                <div class="col-md-9">
                    <?php
                    echo form_dropdown("client_id", $clients_dropdown, array($model_info->client_id), "class='select2 validate-hidden' id='mailbox_client_id' data-rule-required='true' data-msg-required='" . app_lang("field_required") . "'");
                    ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Profile title</label>
                <div class="col-md-9">
                    <?php
                    echo form_input(array(
                        "id" => "title",
                        "name" => "title",
                        "value" => $model_info->title,
                        "class" => "form-control",
                        "placeholder" => "Client mailbox profile",
                        "data-rule-required" => true,
                        "data-msg-required" => app_lang("field_required")
                    ));
                    ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Incoming mailbox</label>
                <div class="col-md-9">
                    <?php echo form_checkbox("incoming_enabled", "1", $model_info->incoming_enabled ? true : false, "class='form-check-input' id='incoming_enabled'"); ?>
                </div>
            </div>
        </div>

        <div id="incoming-area" class="<?php echo $model_info->incoming_enabled ? "" : "hide"; ?>">
            <div class="form-group">
                <div class="row">
                    <label class="col-md-3">Encryption</label>
                    <div class="col-md-9">
                        <?php
                        echo form_dropdown(
                            "imap_encryption",
                            array(
                                "imap/ssl/validate-cert" => "imap/ssl/validate-cert",
                                "novalidate-cert" => "novalidate-cert",
                                "ssl/validate-cert" => "ssl/validate-cert",
                                "ssl/novalidate-cert" => "ssl/novalidate-cert",
                                "validate-cert" => "validate-cert"
                            ),
                            $model_info->imap_encryption ? $model_info->imap_encryption : "imap/ssl/validate-cert",
                            "class='select2 mini' id='imap_encryption'"
                        );
                        ?>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label class="col-md-3"><?php echo app_lang("imap_host"); ?></label>
                    <div class="col-md-9">
                        <?php echo form_input(array("name" => "imap_host", "id" => "imap_host", "value" => $model_info->imap_host, "class" => "form-control", "placeholder" => app_lang("imap_host"))); ?>
                    </div>
                </div>
            </div>
            <div class="form-group">
                <div class="row">
                    <label class="col-md-3"><?php echo app_lang("imap_port"); ?></label>
                    <div class="col-md-9">
                        <?php echo form_input(array("name" => "imap_port", "id" => "imap_port", "value" => $model_info->imap_port, "class" => "form-control", "placeholder" => app_lang("imap_port"))); ?>
                    </div>
                </div>
            </div>
            <div class="form-group">
                <div class="row">
                    <label class="col-md-3"><?php echo app_lang("email"); ?></label>
                    <div class="col-md-9">
                        <?php echo form_input(array("name" => "imap_email", "id" => "imap_email", "value" => $model_info->imap_email, "class" => "form-control", "placeholder" => app_lang("email"))); ?>
                    </div>
                </div>
            </div>
            <div class="form-group">
                <div class="row">
                    <label class="col-md-3"><?php echo app_lang("password"); ?></label>
                    <div class="col-md-9">
                        <?php echo form_password(array("name" => "imap_password", "id" => "imap_password", "value" => $model_info->imap_password ? "******" : "", "class" => "form-control", "placeholder" => app_lang("password"))); ?>
                    </div>
                </div>
            </div>
        </div>

        <hr />

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Outgoing mailbox</label>
                <div class="col-md-9">
                    <?php echo form_checkbox("outgoing_enabled", "1", $model_info->outgoing_enabled ? true : false, "class='form-check-input' id='outgoing_enabled'"); ?>
                </div>
            </div>
        </div>

        <div id="outgoing-area" class="<?php echo $model_info->outgoing_enabled ? "" : "hide"; ?>">
            <div class="form-group">
                <div class="row">
                    <label class="col-md-3">Protocol</label>
                    <div class="col-md-9">
                        <?php
                        echo form_dropdown(
                            "email_protocol",
                            array("smtp" => "SMTP", "mail" => "Mail"),
                            $model_info->email_protocol ? $model_info->email_protocol : "smtp",
                            "class='select2 mini' id='email_protocol'"
                        );
                        ?>
                    </div>
                </div>
            </div>

            <div id="smtp-area" class="<?php echo ($model_info->email_protocol === "mail") ? "hide" : ""; ?>">
                <div class="form-group">
                    <div class="row">
                        <label class="col-md-3">SMTP Host</label>
                        <div class="col-md-9">
                            <?php echo form_input(array("name" => "smtp_host", "id" => "smtp_host", "value" => $model_info->smtp_host, "class" => "form-control", "placeholder" => "smtp.example.com")); ?>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <div class="row">
                        <label class="col-md-3">SMTP Port</label>
                        <div class="col-md-9">
                            <?php echo form_input(array("name" => "smtp_port", "id" => "smtp_port", "value" => $model_info->smtp_port, "class" => "form-control", "placeholder" => "587")); ?>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <div class="row">
                        <label class="col-md-3">SMTP Username</label>
                        <div class="col-md-9">
                            <?php echo form_input(array("name" => "smtp_user", "id" => "smtp_user", "value" => $model_info->smtp_user, "class" => "form-control", "placeholder" => app_lang("username"))); ?>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <div class="row">
                        <label class="col-md-3">SMTP Password</label>
                        <div class="col-md-9">
                            <?php echo form_password(array("name" => "smtp_pass", "id" => "smtp_pass", "value" => $model_info->smtp_pass ? "******" : "", "class" => "form-control", "placeholder" => app_lang("password"))); ?>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <div class="row">
                        <label class="col-md-3">Security</label>
                        <div class="col-md-9">
                            <?php
                            echo form_dropdown(
                                "smtp_security_type",
                                array("none" => "None", "tls" => "TLS", "ssl" => "SSL"),
                                $model_info->smtp_security_type ? $model_info->smtp_security_type : "tls",
                                "class='select2 mini' id='smtp_security_type'"
                            );
                            ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label class="col-md-3">From name</label>
                    <div class="col-md-9">
                        <?php echo form_input(array("name" => "from_name", "id" => "from_name", "value" => $model_info->from_name, "class" => "form-control", "placeholder" => "SupportOps Client Services")); ?>
                    </div>
                </div>
            </div>
            <div class="form-group">
                <div class="row">
                    <label class="col-md-3">From email</label>
                    <div class="col-md-9">
                        <?php echo form_input(array("name" => "from_email", "id" => "from_email", "value" => $model_info->from_email, "class" => "form-control", "placeholder" => "support@yourdomain.com")); ?>
                    </div>
                </div>
            </div>
            <div class="form-group">
                <div class="row">
                    <label class="col-md-3">Reply-to</label>
                    <div class="col-md-9">
                        <?php echo form_input(array("name" => "reply_to", "id" => "reply_to", "value" => $model_info->reply_to, "class" => "form-control", "placeholder" => "support@yourdomain.com")); ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Default profile</label>
                <div class="col-md-9">
                    <?php echo form_checkbox("is_default", "1", $model_info->is_default ? true : false, "class='form-check-input'"); ?>
                </div>
            </div>
        </div>
        <div class="form-group">
            <div class="row">
                <label class="col-md-3"><?php echo app_lang("status"); ?></label>
                <div class="col-md-9">
                    <?php echo form_checkbox("is_active", "1", ($model_info->id ? (bool) $model_info->is_active : true), "class='form-check-input'"); ?>
                </div>
            </div>
        </div>

    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang("close"); ?></button>
    <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang("save"); ?></button>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
    $(document).ready(function() {
        $("#client-mailbox-form .select2").select2();

        $("#client-mailbox-form").appForm({
            onSuccess: function(result) {
                $("#client-mailboxes-table").appTable({
                    newData: result.data,
                    dataId: result.id
                });
            }
        });

        $("#incoming_enabled").on("change", function() {
            if ($(this).is(":checked")) {
                $("#incoming-area").removeClass("hide");
            } else {
                $("#incoming-area").addClass("hide");
            }
        });

        $("#outgoing_enabled").on("change", function() {
            if ($(this).is(":checked")) {
                $("#outgoing-area").removeClass("hide");
            } else {
                $("#outgoing-area").addClass("hide");
            }
        });

        $("#email_protocol").on("change", function() {
            if ($(this).val() === "smtp") {
                $("#smtp-area").removeClass("hide");
            } else {
                $("#smtp-area").addClass("hide");
            }
        });
    });
</script>

