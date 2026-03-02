<div id="page-content" class="page-wrapper clearfix">
    <div class="row">
        <div class="col-sm-3 col-lg-2">
            <?php
            $tab_view['active_tab'] = "onboarding_settings";
            echo view("settings/tabs", $tab_view);
            ?>
        </div>

        <div class="col-sm-9 col-lg-10">
            <?php echo form_open(get_uri("settings/save_onboarding_settings"), array("id" => "onboarding-settings-form", "class" => "general-form dashed-row", "role" => "form")); ?>
            <div class="card">
                <div class="card-header">
                    <h4><i data-feather="clipboard" class="icon-16 me-2"></i> <?php echo app_lang('onboarding_settings'); ?></h4>
                </div>
                <div class="card-body">

                    <!-- Notify on completion -->
                    <div class="form-group">
                        <div class="row">
                            <label for="onboarding_notify_on_completion" class="col-md-4"><?php echo app_lang('notify_on_checklist_completion'); ?></label>
                            <div class="col-md-8">
                                <?php echo form_checkbox("onboarding_notify_on_completion", "1", get_setting("onboarding_notify_on_completion") ? true : false, "id='onboarding_notify_on_completion' class='form-check-input ml15'"); ?>
                                <span class="help text-muted ms-2"><?php echo app_lang('notify_on_checklist_completion_help'); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Reminder days -->
                    <div class="form-group">
                        <div class="row">
                            <label for="onboarding_reminder_days" class="col-md-4">
                                <?php echo app_lang('onboarding_reminder_days'); ?>
                                <span class="help" data-bs-toggle="tooltip" title="<?php echo app_lang('onboarding_reminder_days_help'); ?>">
                                    <i data-feather="help-circle" class="icon-16"></i>
                                </span>
                            </label>
                            <div class="col-md-8 d-flex align-items-center">
                                <?php echo form_input(array(
                                    "id" => "onboarding_reminder_days",
                                    "name" => "onboarding_reminder_days",
                                    "type" => "number",
                                    "value" => get_setting("onboarding_reminder_days") ?: "3",
                                    "class" => "form-control",
                                    "style" => "width:100px",
                                    "min" => 1,
                                    "max" => 90
                                )); ?>
                                <span class="ms-2 text-muted"><?php echo app_lang('days'); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Auto reminders -->
                    <div class="form-group">
                        <div class="row">
                            <label for="onboarding_auto_reminders" class="col-md-4">
                                <?php echo app_lang('onboarding_auto_reminders'); ?>
                                <span class="help" data-bs-toggle="tooltip" title="<?php echo app_lang('cron_job_required'); ?>">
                                    <i data-feather="help-circle" class="icon-16"></i>
                                </span>
                            </label>
                            <div class="col-md-8">
                                <?php echo form_checkbox("onboarding_auto_reminders", "1", get_setting("onboarding_auto_reminders") ? true : false, "id='onboarding_auto_reminders' class='form-check-input ml15'"); ?>
                            </div>
                        </div>
                    </div>

                    <!-- Allowed file types -->
                    <div class="form-group">
                        <div class="row">
                            <label for="onboarding_allowed_file_types" class="col-md-4"><?php echo app_lang('allowed_file_types'); ?></label>
                            <div class="col-md-8">
                                <?php echo form_input(array(
                                    "id" => "onboarding_allowed_file_types",
                                    "name" => "onboarding_allowed_file_types",
                                    "value" => get_setting("onboarding_allowed_file_types") ?: "jpg,jpeg,png,gif,pdf,doc,docx,xls,xlsx,zip",
                                    "class" => "form-control",
                                    "placeholder" => "jpg,jpeg,png,gif,pdf,doc,docx,xls,xlsx,zip"
                                )); ?>
                                <small class="text-muted"><?php echo app_lang('comma_separated_extensions'); ?></small>
                            </div>
                        </div>
                    </div>

                    <!-- Max file size -->
                    <div class="form-group">
                        <div class="row">
                            <label for="onboarding_file_max_size" class="col-md-4"><?php echo app_lang('max_file_size_kb'); ?></label>
                            <div class="col-md-8 d-flex align-items-center">
                                <?php echo form_input(array(
                                    "id" => "onboarding_file_max_size",
                                    "name" => "onboarding_file_max_size",
                                    "type" => "number",
                                    "value" => get_setting("onboarding_file_max_size") ?: "10240",
                                    "class" => "form-control",
                                    "style" => "width:120px",
                                    "min" => 100
                                )); ?>
                                <span class="ms-2 text-muted">KB (<?php echo round((get_setting("onboarding_file_max_size") ?: 10240) / 1024, 1); ?> MB)</span>
                            </div>
                        </div>
                    </div>

                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><i data-feather="check-circle" class="icon-16"></i> <?php echo app_lang('save'); ?></button>
                </div>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        $("#onboarding-settings-form").appForm({
            isModal: false,
            onSuccess: function (result) {
                appAlert.success(result.message, {duration: 10000});
            }
        });

        $('[data-bs-toggle="tooltip"]').tooltip();

        if (typeof feather !== 'undefined') feather.replace();
    });
</script>
