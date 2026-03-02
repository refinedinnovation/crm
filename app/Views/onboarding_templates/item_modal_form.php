<?php echo form_open(get_uri("onboarding_templates/save_item"), array("id" => "item-form", "class" => "general-form", "role" => "form")); ?>
<div class="modal-body clearfix">
    <div class="container-fluid">
        <input type="hidden" name="id" value="<?php echo $model_info->id; ?>" />
        <input type="hidden" name="section_id" value="<?php echo $section_id; ?>" />
        <input type="hidden" name="template_id" value="<?php echo $template_id; ?>" />

        <!-- Title -->
        <div class="form-group">
            <div class="row">
                <label for="item_title" class="<?php echo $label_column; ?> col-form-label"><?php echo app_lang('title'); ?> <span class="text-danger">*</span></label>
                <div class="<?php echo $field_column; ?>">
                    <?php
                    echo form_input(array(
                        "id" => "item_title",
                        "name" => "title",
                        "value" => $model_info->title,
                        "class" => "form-control",
                        "placeholder" => app_lang('item_title'),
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
                <label for="item_description" class="<?php echo $label_column; ?> col-form-label"><?php echo app_lang('description'); ?></label>
                <div class="<?php echo $field_column; ?>">
                    <?php
                    echo form_textarea(array(
                        "id" => "item_description",
                        "name" => "description",
                        "value" => $model_info->description,
                        "class" => "form-control",
                        "placeholder" => app_lang('helper_text_or_instructions'),
                        "rows" => 3
                    ));
                    ?>
                </div>
            </div>
        </div>

        <!-- Field Type -->
        <div class="form-group">
            <div class="row">
                <label for="field_type" class="<?php echo $label_column; ?> col-form-label"><?php echo app_lang('field_type'); ?></label>
                <div class="<?php echo $field_column; ?>">
                    <?php
                    $field_types = array(
                        "text"      => app_lang('text_input'),
                        "textarea"  => app_lang('textarea'),
                        "email"     => app_lang('email'),
                        "url"       => app_lang('url'),
                        "number"    => app_lang('number'),
                        "date"      => app_lang('date'),
                        "select"    => app_lang('dropdown_select'),
                        "radio"     => app_lang('radio_buttons'),
                        "checkbox"  => app_lang('checkboxes'),
                        "file"      => app_lang('file_upload'),
                        "multifile" => app_lang('multiple_file_upload'),
                        "heading"   => app_lang('heading_text_only'),
                        "paragraph" => app_lang('paragraph_text_only'),
                    );
                    $current_type = $model_info->field_type ?: 'text';
                    echo form_dropdown("field_type", $field_types, array($current_type), "class='select2' id='field_type'");
                    ?>
                </div>
            </div>
        </div>

        <!-- Placeholder -->
        <div class="form-group" id="placeholder-group">
            <div class="row">
                <label for="item_placeholder" class="<?php echo $label_column; ?> col-form-label"><?php echo app_lang('placeholder'); ?></label>
                <div class="<?php echo $field_column; ?>">
                    <?php
                    echo form_input(array(
                        "id" => "item_placeholder",
                        "name" => "placeholder",
                        "value" => $model_info->placeholder,
                        "class" => "form-control",
                        "placeholder" => app_lang('placeholder_text')
                    ));
                    ?>
                </div>
            </div>
        </div>

        <!-- Field Options (for select/radio/checkbox) -->
        <div class="form-group" id="field-options-group" style="display:none;">
            <div class="row">
                <label for="field_options" class="<?php echo $label_column; ?> col-form-label"><?php echo app_lang('options'); ?></label>
                <div class="<?php echo $field_column; ?>">
                    <?php
                    echo form_textarea(array(
                        "id" => "field_options",
                        "name" => "field_options",
                        "value" => $model_info->field_options,
                        "class" => "form-control",
                        "placeholder" => "Option 1\nOption 2\nOption 3",
                        "rows" => 5
                    ));
                    ?>
                    <small class="form-text text-muted"><?php echo app_lang('one_option_per_line'); ?></small>
                </div>
            </div>
        </div>

        <!-- File upload options -->
        <div class="form-group" id="file-options-group" style="display:none;">
            <div class="row">
                <label for="allowed_file_types" class="<?php echo $label_column; ?> col-form-label"><?php echo app_lang('allowed_file_types'); ?></label>
                <div class="<?php echo $field_column; ?>">
                    <?php
                    echo form_input(array(
                        "id" => "allowed_file_types",
                        "name" => "allowed_file_types",
                        "value" => $model_info->allowed_file_types ?: 'jpg,jpeg,png,gif,pdf,doc,docx,xls,xlsx,zip',
                        "class" => "form-control",
                        "placeholder" => "jpg,pdf,doc,xls"
                    ));
                    ?>
                    <small class="form-text text-muted"><?php echo app_lang('comma_separated_extensions'); ?></small>
                </div>
            </div>
            <div class="row mt-2">
                <label for="max_file_size" class="<?php echo $label_column; ?> col-form-label"><?php echo app_lang('max_file_size_kb'); ?></label>
                <div class="<?php echo $field_column; ?>">
                    <?php
                    echo form_input(array(
                        "id" => "max_file_size",
                        "name" => "max_file_size",
                        "value" => $model_info->max_file_size ?: '10240',
                        "class" => "form-control",
                        "placeholder" => "10240"
                    ));
                    ?>
                </div>
            </div>
        </div>

        <!-- Required -->
        <div class="form-group" id="required-group">
            <div class="row">
                <label class="<?php echo $label_column; ?> col-form-label"><?php echo app_lang('required'); ?></label>
                <div class="<?php echo $field_column; ?>">
                    <div class="form-check mt-2">
                        <input type="checkbox" name="is_required" id="is_required" class="form-check-input" value="1" <?php echo ($model_info->is_required ? 'checked' : ''); ?> />
                        <label class="form-check-label" for="is_required"><?php echo app_lang('this_field_is_required'); ?></label>
                    </div>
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
        function toggleFieldOptions() {
            var fieldType = $("#field_type").val();
            var optionTypes = ["select", "radio", "checkbox"];
            var fileTypes = ["file", "multifile"];
            var noPlaceholderTypes = ["heading", "paragraph", "file", "multifile", "checkbox", "radio"];
            var noRequiredTypes = ["heading", "paragraph"];

            if (optionTypes.indexOf(fieldType) >= 0) {
                $("#field-options-group").show();
            } else {
                $("#field-options-group").hide();
            }

            if (fileTypes.indexOf(fieldType) >= 0) {
                $("#file-options-group").show();
            } else {
                $("#file-options-group").hide();
            }

            if (noPlaceholderTypes.indexOf(fieldType) >= 0) {
                $("#placeholder-group").hide();
            } else {
                $("#placeholder-group").show();
            }

            if (noRequiredTypes.indexOf(fieldType) >= 0) {
                $("#required-group").hide();
            } else {
                $("#required-group").show();
            }
        }

        // Run on load
        toggleFieldOptions();

        // Run on change
        $("#field_type").on("change", function () {
            toggleFieldOptions();
        });

        $("#item-form").appForm({
            onSuccess: function (result) {
                // Reload the page to show updated items
                window.location.reload();
            }
        });
    });
</script>
