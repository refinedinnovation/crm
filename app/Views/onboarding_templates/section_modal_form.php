<?php echo form_open(get_uri("onboarding_templates/save_section"), array("id" => "section-form", "class" => "general-form", "role" => "form")); ?>
<div class="modal-body clearfix">
    <div class="container-fluid">
        <input type="hidden" name="id" value="<?php echo $model_info->id; ?>" />
        <input type="hidden" name="template_id" value="<?php echo $template_id; ?>" />

        <!-- Title -->
        <div class="form-group">
            <div class="row">
                <label for="section_title" class="<?php echo $label_column; ?> col-form-label"><?php echo app_lang('title'); ?> <span class="text-danger">*</span></label>
                <div class="<?php echo $field_column; ?>">
                    <?php
                    echo form_input(array(
                        "id" => "section_title",
                        "name" => "title",
                        "value" => $model_info->title,
                        "class" => "form-control",
                        "placeholder" => app_lang('section_title'),
                        "autofocus" => true,
                        "data-rule-required" => "true",
                        "data-msg-required" => app_lang('field_required')
                    ));
                    ?>
                </div>
            </div>
        </div>

        <!-- Description -->
        <div class="form-group">
            <div class="row">
                <label for="section_description" class="<?php echo $label_column; ?> col-form-label"><?php echo app_lang('description'); ?></label>
                <div class="<?php echo $field_column; ?>">
                    <?php
                    echo form_textarea(array(
                        "id" => "section_description",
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

    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang('close'); ?></button>
    <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('save'); ?></button>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
    $(document).ready(function () {
        $("#section-form").appForm({
            onSuccess: function (result) {
                // Reload the page to show updated sections
                window.location.reload();
            }
        });
    });
</script>
