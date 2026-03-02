<div class="container-fluid">
    <input type="hidden" name="contact_id" value="<?php echo $model_info->id; ?>" />
    <input type="hidden" name="client_id" value="<?php echo $model_info->client_id; ?>" />

    <style>
        .requester-section {
            border: 1px solid #e6edf5;
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 12px;
            background: #fbfdff;
        }

        .requester-section-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: #60748b;
            margin-bottom: 10px;
        }

        .requester-grid .form-group {
            margin-bottom: 10px;
        }
    </style>

    <div class="requester-section requester-grid">
        <div class="requester-section-title">Identity</div>
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="first_name"><?php echo app_lang('first_name'); ?></label>
                    <?php
                    echo form_input(array(
                        "id" => "first_name",
                        "name" => "first_name",
                        "value" => $model_info->first_name,
                        "class" => "form-control",
                        "placeholder" => app_lang('first_name'),
                        "data-rule-required" => true,
                        "data-msg-required" => app_lang("field_required"),
                    ));
                    ?>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="last_name"><?php echo app_lang('last_name'); ?></label>
                    <?php
                    echo form_input(array(
                        "id" => "last_name",
                        "name" => "last_name",
                        "value" => $model_info->last_name,
                        "class" => "form-control",
                        "placeholder" => app_lang('last_name'),
                        "data-rule-required" => true,
                        "data-msg-required" => app_lang("field_required"),
                    ));
                    ?>
                </div>
            </div>
        </div>

        <div class="row">
            <?php if (!$model_info->id) { ?>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="email"><?php echo app_lang('email'); ?></label>
                        <?php
                        echo form_input(array(
                            "id" => "email",
                            "name" => "email",
                            "value" => $model_info->email,
                            "class" => "form-control",
                            "placeholder" => app_lang('email'),
                            "data-rule-email" => true,
                            "data-msg-email" => app_lang("enter_valid_email"),
                            "data-rule-required" => true,
                            "data-msg-required" => app_lang("field_required"),
                            "autocomplete" => "off"
                        ));
                        ?>
                    </div>
                </div>
            <?php } ?>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="office365_upn">Office365 UPN</label>
                    <?php
                    echo form_input(array(
                        "id" => "office365_upn",
                        "name" => "office365_upn",
                        "value" => $model_info->office365_upn ? $model_info->office365_upn : "",
                        "class" => "form-control",
                        "placeholder" => "user@domain.com"
                    ));
                    ?>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="job_title"><?php echo app_lang('job_title'); ?></label>
                    <?php
                    echo form_input(array(
                        "id" => "job_title",
                        "name" => "job_title",
                        "value" => $model_info->job_title,
                        "class" => "form-control",
                        "placeholder" => app_lang('job_title')
                    ));
                    ?>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="department">Department</label>
                    <?php
                    echo form_input(array(
                        "id" => "department",
                        "name" => "department",
                        "value" => $model_info->department ? $model_info->department : "",
                        "class" => "form-control",
                        "placeholder" => "Department"
                    ));
                    ?>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="employee_id">Employee ID</label>
                    <?php
                    echo form_input(array(
                        "id" => "employee_id",
                        "name" => "employee_id",
                        "value" => $model_info->employee_id ? $model_info->employee_id : "",
                        "class" => "form-control",
                        "placeholder" => "Employee ID"
                    ));
                    ?>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="office_location">Office</label>
                    <?php
                    echo form_input(array(
                        "id" => "office_location",
                        "name" => "office_location",
                        "value" => $model_info->office_location ? $model_info->office_location : "",
                        "class" => "form-control",
                        "placeholder" => "Office/Location"
                    ));
                    ?>
                </div>
            </div>
        </div>
    </div>

    <div class="requester-section requester-grid">
        <div class="requester-section-title">Contact Channels</div>
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="phone"><?php echo app_lang('phone'); ?></label>
                    <?php
                    echo form_input(array(
                        "id" => "phone",
                        "name" => "phone",
                        "value" => $model_info->phone ? $model_info->phone : "",
                        "class" => "form-control",
                        "placeholder" => app_lang('phone')
                    ));
                    ?>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="mobile_phone">Mobile Phone</label>
                    <?php
                    echo form_input(array(
                        "id" => "mobile_phone",
                        "name" => "mobile_phone",
                        "value" => $model_info->mobile_phone ? $model_info->mobile_phone : "",
                        "class" => "form-control",
                        "placeholder" => "Mobile phone"
                    ));
                    ?>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="skype">Skype</label>
                    <?php
                    echo form_input(array(
                        "id" => "skype",
                        "name" => "skype",
                        "value" => $model_info->skype ? $model_info->skype : "",
                        "class" => "form-control",
                        "placeholder" => "Skype"
                    ));
                    ?>
                </div>
            </div>
        </div>
    </div>

    <div class="requester-section requester-grid">
        <div class="requester-section-title">Approvals and Reporting</div>
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="manager_name">Line Manager</label>
                    <?php
                    echo form_input(array(
                        "id" => "manager_name",
                        "name" => "manager_name",
                        "value" => $model_info->manager_name ? $model_info->manager_name : "",
                        "class" => "form-control",
                        "placeholder" => "Line manager name"
                    ));
                    ?>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="manager_email">Line Manager Email</label>
                    <?php
                    echo form_input(array(
                        "id" => "manager_email",
                        "name" => "manager_email",
                        "value" => $model_info->manager_email ? $model_info->manager_email : "",
                        "class" => "form-control",
                        "placeholder" => "manager@company.com",
                        "data-rule-email" => true,
                        "data-msg-email" => app_lang("enter_valid_email")
                    ));
                    ?>
                </div>
            </div>
        </div>
    </div>

    <div class="requester-section requester-grid">
        <div class="requester-section-title">Profile</div>
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="gender"><?php echo app_lang('gender'); ?></label>
                    <div class="pt5">
                        <?php
                        echo form_radio(array(
                            "id" => "gender_male",
                            "name" => "gender",
                            "class" => "form-check-input",
                        ), "male", ($model_info->gender == "male") ? true : false);
                        ?>
                        <label for="gender_male" class="mr15 p0"><?php echo app_lang('male'); ?></label>
                        <?php
                        echo form_radio(array(
                            "id" => "gender_female",
                            "name" => "gender",
                            "class" => "form-check-input",
                        ), "female", ($model_info->gender == "female") ? true : false);
                        ?>
                        <label for="gender_female" class="p0 mr15"><?php echo app_lang('female'); ?></label>
                        <?php
                        echo form_radio(array(
                            "id" => "gender_other",
                            "name" => "gender",
                            "class" => "form-check-input",
                        ), "other", ($model_info->gender == "other") ? true : false);
                        ?>
                        <label for="gender_other"><?php echo app_lang('other'); ?></label>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="note"><?php echo app_lang('note'); ?></label>
                    <?php
                    echo form_textarea(array(
                        "id" => "note",
                        "name" => "note",
                        "value" => $model_info->note ? $model_info->note : "",
                        "class" => "form-control",
                        "rows" => 2,
                        "placeholder" => app_lang('note')
                    ));
                    ?>
                </div>
            </div>
        </div>
    </div>

    <div class="requester-section requester-grid">
        <div class="requester-section-title">Custom Fields</div>
        <?php echo view("custom_fields/form/prepare_context_fields", array("custom_fields" => $custom_fields, "label_column" => "col-md-3", "field_column" => "col-md-9")); ?>
    </div>

    <?php
    //show these filds during new contact creation
    //also check the client login setting

    if (!$model_info->id && !get_setting("disable_client_login")) {
    ?>
        <div class="requester-section requester-grid">
            <div class="requester-section-title">Access</div>
            <div class="form-group">
                <div class="row">
                    <label for="login_password" class="col-md-3"><?php echo app_lang('password'); ?></label>
                    <div class=" col-md-8">
                        <div class="input-group">
                            <?php
                            $password_field = array(
                                "id" => "login_password",
                                "name" => "login_password",
                                "class" => "form-control",
                                "placeholder" => app_lang('password'),
                                "readonly" => "readonly",
                                "onfocus" => "this.removeAttribute('readonly');",
                                "style" => "z-index:auto;"
                            );
                            if (!$model_info->id) {
                                //this filed is required for new record
                                $password_field["data-rule-required"] = true;
                                $password_field["data-msg-required"] = app_lang("field_required");
                                $password_field["data-rule-minlength"] = 6;
                                $password_field["data-msg-minlength"] = app_lang("enter_minimum_6_characters");
                            }
                            echo form_password($password_field);
                            ?>
                            <label for="password" class="input-group-text mb-0 clickable" id="generate_password"><span data-feather="key" class="icon-16"></span> <?php echo app_lang('generate'); ?></label>
                        </div>
                    </div>
                    <div class="col-md-1 p0">
                        <a href="#" id="show_hide_password" class="btn btn-default" title="<?php echo app_lang('show_text'); ?>"><span data-feather="eye" class="icon-16"></span></a>
                    </div>
                </div>
            </div>

            <?php echo view("clients/contacts/contact_permission_fields"); ?>
        </div>

    <?php } ?>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        $("#generate_password").click(function() {
            $("#login_password").val(getRndomString(8));
        });
        $("#show_hide_password").click(function() {
            var $target = $("#login_password"),
                type = $target.attr("type");
            if (type === "password") {
                $(this).attr("title", "<?php echo app_lang("hide_text"); ?>");
                $(this).html("<span data-feather='eye-off' class='icon-16'></span>");
                feather.replace();
                $target.attr("type", "text");
            } else if (type === "text") {
                $(this).attr("title", "<?php echo app_lang("show_text"); ?>");
                $(this).html("<span data-feather='eye' class='icon-16'></span>");
                feather.replace();
                $target.attr("type", "password");
            }
        });

        setTimeout(function() {
            $("#generate_password").trigger("click");
        }, 200);
    });
</script>
