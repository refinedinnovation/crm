<?php echo form_open(get_uri("client_onboarding/save"), array("id" => "client-onboarding-form", "class" => "general-form", "role" => "form")); ?>
<div class="modal-body clearfix">
    <div class="container-fluid">
        <input type="hidden" name="id" value="<?php echo $model_info->id; ?>" />
        <input type="hidden" name="project_id" value="<?php echo isset($project_id) ? $project_id : (isset($model_info->project_id) ? $model_info->project_id : ''); ?>" />

        <?php if (!$model_info->id): ?>
            <!-- Client Selection (only for new checklists) -->
            <?php if (isset($clients_dropdown)): ?>
                <div class="form-group">
                    <div class="row">
                        <label for="client_id" class="<?php echo $label_column; ?> col-form-label"><?php echo app_lang('client'); ?></label>
                        <div class="<?php echo $field_column; ?>">
                            <?php
                            echo form_dropdown("client_id", $clients_dropdown, array($model_info->client_id), "class='select2 validate-hidden' id='client_id' data-rule-required='true' data-msg-required='" . app_lang('field_required') . "'");
                            ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <input type="hidden" name="client_id" value="<?php echo $model_info->client_id; ?>" />
            <?php endif; ?>

            <!-- Template Selection (only for new checklists) -->
            <div class="form-group">
                <div class="row">
                    <label for="template_id" class="<?php echo $label_column; ?> col-form-label"><?php echo app_lang('template'); ?></label>
                    <div class="<?php echo $field_column; ?>">
                        <?php
                        echo form_dropdown("template_id", $templates_dropdown, array(), "class='select2 validate-hidden' id='template_id' data-rule-required='true' data-msg-required='" . app_lang('field_required') . "'");
                        ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Title -->
        <div class="form-group">
            <div class="row">
                <label for="title" class="<?php echo $label_column; ?> col-form-label"><?php echo app_lang('title'); ?></label>
                <div class="<?php echo $field_column; ?>">
                    <?php
                    echo form_input(array(
                        "id" => "title",
                        "name" => "title",
                        "value" => isset($model_info->title) ? $model_info->title : (isset($model_info->template_title) ? $model_info->template_title : ''),
                        "class" => "form-control",
                        "placeholder" => app_lang('title'),
                        "autofocus" => true
                    ));
                    ?>
                    <small class="form-text text-muted"><?php echo app_lang('leave_blank_to_use_template_name'); ?></small>
                </div>
            </div>
        </div>

        <!-- Assigned To -->
        <div class="form-group">
            <div class="row">
                <label for="assigned_to" class="<?php echo $label_column; ?> col-form-label"><?php echo app_lang('assign_to'); ?></label>
                <div class="<?php echo $field_column; ?>">
                    <?php
                    echo form_dropdown("assigned_to", $team_members_dropdown, array($model_info->assigned_to), "class='select2' id='assigned_to'");
                    ?>
                </div>
            </div>
        </div>

        <!-- Due Date -->
        <div class="form-group">
            <div class="row">
                <label for="due_date" class="<?php echo $label_column; ?> col-form-label"><?php echo app_lang('due_date'); ?></label>
                <div class="<?php echo $field_column; ?>">
                    <?php
                    echo form_input(array(
                        "id" => "due_date",
                        "name" => "due_date",
                        "value" => $model_info->due_date,
                        "class" => "form-control",
                        "placeholder" => app_lang('due_date'),
                        "autocomplete" => "off"
                    ));
                    ?>
                </div>
            </div>
        </div>

    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang('close'); ?></button>
    <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('save'); ?></button>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
    $(document).ready(function () {
        $("#client-onboarding-form").appForm({
            onSuccess: function (result) {
                $("#client-onboarding-table").appTable({newData: result.data, dataId: result.id});
            }
        });

        // Initialize date picker
        setDatePicker("#due_date");
    });
</script>
