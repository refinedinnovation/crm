<?php echo form_open(get_uri("clients/save_triage_rule"), array("id" => "client-triage-rule-form", "class" => "general-form", "role" => "form")); ?>
<div class="modal-body clearfix">
    <div class="container-fluid">
        <input type="hidden" name="id" value="<?php echo $model_info->id; ?>" />
        <input type="hidden" name="client_id" value="<?php echo $client_id; ?>" />

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Rule name</label>
                <div class="col-md-9">
                    <?php echo form_input(array("name" => "name", "id" => "name", "value" => $model_info->name, "class" => "form-control", "placeholder" => "Critical sender routing", "data-rule-required" => true, "data-msg-required" => app_lang("field_required"))); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Sender domain</label>
                <div class="col-md-9">
                    <?php echo form_input(array("name" => "sender_domain", "id" => "sender_domain", "value" => $model_info->sender_domain, "class" => "form-control", "placeholder" => "medraygroup.com")); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Subject contains</label>
                <div class="col-md-9">
                    <?php echo form_input(array("name" => "subject_keyword", "id" => "subject_keyword", "value" => $model_info->subject_keyword, "class" => "form-control", "placeholder" => "urgent, outage, failure")); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Ticket type</label>
                <div class="col-md-9">
                    <?php echo form_dropdown("ticket_type_id", $ticket_types_dropdown, array($model_info->ticket_type_id), "class='select2' id='ticket_type_id'"); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Assignee</label>
                <div class="col-md-9">
                    <?php echo form_dropdown("assigned_to", $assignees_dropdown, array($model_info->assigned_to), "class='select2' id='assigned_to'"); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Priority</label>
                <div class="col-md-9">
                    <?php echo form_dropdown("priority", $priority_dropdown, array($model_info->priority ? $model_info->priority : "medium"), "class='select2' id='priority'"); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Labels (IDs CSV)</label>
                <div class="col-md-9">
                    <?php echo form_input(array("name" => "labels", "id" => "labels", "value" => $model_info->labels, "class" => "form-control", "placeholder" => "1,2,7")); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Sort order</label>
                <div class="col-md-9">
                    <?php echo form_input(array("name" => "sort_order", "id" => "sort_order", "value" => $model_info->sort_order, "class" => "form-control", "type" => "number", "min" => "0")); ?>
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
    $(document).ready(function () {
        $("#client-triage-rule-form .select2").select2();
        $("#client-triage-rule-form").appForm({
            onSuccess: function () {
                $("#client-triage-rules-table").appTable({reload: true});
            }
        });
    });
</script>

