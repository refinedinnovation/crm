<?php echo form_open(get_uri("onboarding_templates/save"), array("id" => "onboarding-template-form", "class" => "general-form", "role" => "form")); ?>
<div class="modal-body clearfix">
    <div class="container-fluid">
        <input type="hidden" name="id" value="<?php echo $model_info->id; ?>" />

        <div class="form-group">
            <div class="row">
                <label for="title" class="<?php echo $label_column; ?> col-form-label"><?php echo app_lang('title'); ?></label>
                <div class="<?php echo $field_column; ?>">
                    <?php
                    echo form_input(array(
                        "id" => "title",
                        "name" => "title",
                        "value" => $model_info->title,
                        "class" => "form-control",
                        "placeholder" => app_lang('title'),
                        "autofocus" => true,
                        "data-rule-required" => true,
                        "data-msg-required" => app_lang("field_required"),
                    ));
                    ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label for="description" class="<?php echo $label_column; ?> col-form-label"><?php echo app_lang('description'); ?></label>
                <div class="<?php echo $field_column; ?>">
                    <?php
                    echo form_textarea(array(
                        "id" => "description",
                        "name" => "description",
                        "value" => $model_info->description,
                        "class" => "form-control",
                        "placeholder" => app_lang('description'),
                        "rows" => 3
                    ));
                    ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label for="icon" class="<?php echo $label_column; ?> col-form-label"><?php echo app_lang('icon'); ?></label>
                <div class="<?php echo $field_column; ?>">
                    <?php
                    echo form_input(array(
                        "id" => "icon",
                        "name" => "icon",
                        "value" => $model_info->icon ? $model_info->icon : 'check-square',
                        "class" => "form-control",
                        "placeholder" => "check-square"
                    ));
                    ?>
                    <small class="form-text text-muted"><?php echo app_lang('feather_icon_name'); ?></small>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label for="color" class="<?php echo $label_column; ?> col-form-label"><?php echo app_lang('color'); ?></label>
                <div class="<?php echo $field_column; ?>">
                    <?php
                    echo form_input(array(
                        "id" => "color",
                        "name" => "color",
                        "value" => $model_info->color ? $model_info->color : '#6690F4',
                        "class" => "form-control",
                        "type" => "color"
                    ));
                    ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label for="sort_order" class="<?php echo $label_column; ?> col-form-label"><?php echo app_lang('sort_order'); ?></label>
                <div class="<?php echo $field_column; ?>">
                    <?php
                    echo form_input(array(
                        "id" => "sort_order",
                        "name" => "sort_order",
                        "value" => $model_info->sort_order ? $model_info->sort_order : 0,
                        "class" => "form-control",
                        "type" => "number",
                        "min" => 0
                    ));
                    ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label for="is_active" class="<?php echo $label_column; ?> col-form-label"><?php echo app_lang('active'); ?></label>
                <div class="<?php echo $field_column; ?>">
                    <?php
                    echo form_checkbox("is_active", "1", $model_info->is_active ? true : false, "id='is_active' class='form-check-input'");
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
        $("#onboarding-template-form").appForm({
            onSuccess: function (result) {
                $("#onboarding-templates-table").appTable({newData: result.data, dataId: result.id});
            }
        });
    });
</script>
