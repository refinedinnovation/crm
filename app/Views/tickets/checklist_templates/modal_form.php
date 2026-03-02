<?php
$model_info = isset($model_info) && $model_info ? $model_info : new stdClass();
$template_items_text = "";
if (isset($template_items) && is_array($template_items)) {
    $lines = array();
    foreach ($template_items as $item) {
        $lines[] = $item->title;
    }
    $template_items_text = implode("\n", $lines);
}
echo form_open(get_uri("tickets/save_checklist_template"), array("id" => "ticket-checklist-template-form", "class" => "general-form", "role" => "form"));
?>
<div class="modal-body clearfix">
    <input type="hidden" name="id" value="<?php echo isset($model_info->id) ? (int) $model_info->id : 0; ?>" />

    <div class="form-group">
        <label>Title</label>
        <?php echo form_input(array("name" => "title", "class" => "form-control", "value" => isset($model_info->title) ? $model_info->title : "", "data-rule-required" => true, "data-msg-required" => app_lang("field_required"))); ?>
    </div>

    <div class="form-group">
        <label>Trigger keywords</label>
        <?php echo form_input(array("name" => "trigger_keywords", "class" => "form-control", "value" => isset($model_info->trigger_keywords) ? $model_info->trigger_keywords : "", "placeholder" => "backup,high cpu,low disk")); ?>
    </div>

    <div class="form-group">
        <div class="row">
            <div class="col-md-4">
                <label>Triage L1</label>
                <?php echo form_input(array("name" => "triage_l1", "class" => "form-control", "value" => isset($model_info->triage_l1) ? $model_info->triage_l1 : "", "placeholder" => "* or exact")); ?>
            </div>
            <div class="col-md-4">
                <label>Triage L2</label>
                <?php echo form_input(array("name" => "triage_l2", "class" => "form-control", "value" => isset($model_info->triage_l2) ? $model_info->triage_l2 : "", "placeholder" => "* or exact")); ?>
            </div>
            <div class="col-md-4">
                <label>Triage L3</label>
                <?php echo form_input(array("name" => "triage_l3", "class" => "form-control", "value" => isset($model_info->triage_l3) ? $model_info->triage_l3 : "", "placeholder" => "* or exact")); ?>
            </div>
        </div>
    </div>

    <div class="form-group">
        <label>Checklist items (one per line)</label>
        <?php echo form_textarea(array("name" => "template_items", "class" => "form-control", "rows" => 8, "value" => $template_items_text)); ?>
    </div>

    <div class="form-group">
        <label class="checkbox-inline mr15"><?php echo form_checkbox("mandatory_on_close", "1", (isset($model_info->mandatory_on_close) ? (int) $model_info->mandatory_on_close : 1) === 1); ?> Mandatory on close</label>
        <label class="checkbox-inline"><?php echo form_checkbox("is_active", "1", (isset($model_info->is_active) ? (int) $model_info->is_active : 1) === 1); ?> Active</label>
    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang("close"); ?></button>
    <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang("save"); ?></button>
</div>
<?php echo form_close(); ?>
<script type="text/javascript">
    $(document).ready(function () {
        $("#ticket-checklist-template-form").appForm({
            onSuccess: function (result) {
                appAlert.success(result.message || "<?php echo app_lang('record_saved'); ?>");
                $("#ticket-checklist-template-table").appTable({reload: true});
            }
        });
    });
</script>
