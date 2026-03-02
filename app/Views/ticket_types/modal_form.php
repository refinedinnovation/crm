<?php
$priority_sla = array(
    "low" => array("first_response_hours" => "", "resolution_hours" => ""),
    "medium" => array("first_response_hours" => "", "resolution_hours" => ""),
    "high" => array("first_response_hours" => "", "resolution_hours" => ""),
    "urgent" => array("first_response_hours" => "", "resolution_hours" => "")
);

if (isset($model_info->priority_sla) && $model_info->priority_sla) {
    $decoded = json_decode($model_info->priority_sla, true);
    if (is_array($decoded)) {
        $priority_sla = array_merge($priority_sla, $decoded);
    }
}

$selected_workdays = array(1, 2, 3, 4, 5);
if (isset($model_info->business_workdays) && $model_info->business_workdays) {
    $selected_workdays = array_map('intval', explode(",", $model_info->business_workdays));
}
?>

<?php echo form_open(get_uri("ticket_types/save"), array("id" => "ticket-type-form", "class" => "general-form", "role" => "form")); ?>
<div class="modal-body clearfix">
    <div class="container-fluid">
        <input type="hidden" name="id" value="<?php echo $model_info->id; ?>" />

        <div class="form-group">
            <div class="row">
                <label for="title" class="col-md-3"><?php echo app_lang('title'); ?></label>
                <div class="col-md-9">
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
                <label for="first_response_hours" class="col-md-3">First response target (hours)</label>
                <div class="col-md-4">
                    <?php
                    echo form_input(array(
                        "id" => "first_response_hours",
                        "name" => "first_response_hours",
                        "value" => isset($model_info->first_response_hours) ? $model_info->first_response_hours : "",
                        "class" => "form-control",
                        "type" => "number",
                        "step" => "0.5",
                        "min" => "0",
                    ));
                    ?>
                </div>
                <label for="resolution_hours" class="col-md-2">Resolution target (hours)</label>
                <div class="col-md-3">
                    <?php
                    echo form_input(array(
                        "id" => "resolution_hours",
                        "name" => "resolution_hours",
                        "value" => isset($model_info->resolution_hours) ? $model_info->resolution_hours : "",
                        "class" => "form-control",
                        "type" => "number",
                        "step" => "0.5",
                        "min" => "0",
                    ));
                    ?>
                </div>
            </div>
            <div class="row mt5">
                <div class="col-md-9 col-md-offset-3">
                    <small class="text-muted">Leave blank to disable SLA timers for this ticket type.</small>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Warning thresholds</label>
                <div class="col-md-4">
                    <?php
                    echo form_input(array(
                        "id" => "warning_threshold_1",
                        "name" => "warning_threshold_1",
                        "value" => isset($model_info->warning_threshold_1) ? $model_info->warning_threshold_1 : 75,
                        "class" => "form-control",
                        "type" => "number",
                        "min" => "1",
                        "max" => "99",
                    ));
                    ?>
                    <small class="text-muted">Warning level 1 (%)</small>
                </div>
                <div class="col-md-4">
                    <?php
                    echo form_input(array(
                        "id" => "warning_threshold_2",
                        "name" => "warning_threshold_2",
                        "value" => isset($model_info->warning_threshold_2) ? $model_info->warning_threshold_2 : 90,
                        "class" => "form-control",
                        "type" => "number",
                        "min" => "1",
                        "max" => "99",
                    ));
                    ?>
                    <small class="text-muted">Warning level 2 (%)</small>
                </div>
            </div>
        </div>

        <hr />
        <h5 class="mb15">Per-priority SLA overrides</h5>
        <div class="table-responsive mb10">
            <table class="table table-bordered" style="margin-bottom:0;">
                <thead>
                    <tr>
                        <th>Priority</th>
                        <th>First response (hours)</th>
                        <th>Resolution (hours)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array("low", "medium", "high", "urgent") as $priority) { ?>
                        <tr>
                            <td class="text-capitalize"><?php echo app_lang($priority); ?></td>
                            <td>
                                <?php
                                echo form_input(array(
                                    "name" => "priority_{$priority}_first_response_hours",
                                    "value" => get_array_value(get_array_value($priority_sla, $priority), "first_response_hours"),
                                    "class" => "form-control",
                                    "type" => "number",
                                    "step" => "0.5",
                                    "min" => "0"
                                ));
                                ?>
                            </td>
                            <td>
                                <?php
                                echo form_input(array(
                                    "name" => "priority_{$priority}_resolution_hours",
                                    "value" => get_array_value(get_array_value($priority_sla, $priority), "resolution_hours"),
                                    "class" => "form-control",
                                    "type" => "number",
                                    "step" => "0.5",
                                    "min" => "0"
                                ));
                                ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        <small class="text-muted">Blank values inherit from base SLA timers above.</small>

        <hr />
        <h5 class="mb15">Business-hours SLA mode</h5>
        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Use business hours</label>
                <div class="col-md-9 pt5">
                    <?php echo form_checkbox("use_business_hours", "1", isset($model_info->use_business_hours) ? (bool) $model_info->use_business_hours : false, "class='form-check-input' id='use_business_hours'"); ?>
                </div>
            </div>
        </div>

        <div id="business-hours-fields" class="<?php echo (isset($model_info->use_business_hours) && $model_info->use_business_hours) ? "" : "hide"; ?>">
            <div class="form-group">
                <div class="row">
                    <label for="business_start_time" class="col-md-3">Working day starts</label>
                    <div class="col-md-3">
                        <?php
                        echo form_input(array(
                            "id" => "business_start_time",
                            "name" => "business_start_time",
                            "value" => isset($model_info->business_start_time) && $model_info->business_start_time ? $model_info->business_start_time : "09:00",
                            "class" => "form-control",
                            "type" => "time"
                        ));
                        ?>
                    </div>
                    <label for="business_end_time" class="col-md-3">Working day ends</label>
                    <div class="col-md-3">
                        <?php
                        echo form_input(array(
                            "id" => "business_end_time",
                            "name" => "business_end_time",
                            "value" => isset($model_info->business_end_time) && $model_info->business_end_time ? $model_info->business_end_time : "17:00",
                            "class" => "form-control",
                            "type" => "time"
                        ));
                        ?>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label class="col-md-3">Working days</label>
                    <div class="col-md-9">
                        <?php
                        $day_options = array(
                            1 => "Mon",
                            2 => "Tue",
                            3 => "Wed",
                            4 => "Thu",
                            5 => "Fri",
                            6 => "Sat",
                            7 => "Sun"
                        );
                        foreach ($day_options as $value => $text) {
                            $checked = in_array($value, $selected_workdays, true);
                            echo '<label class="me15"><input type="checkbox" class="form-check-input me5 business-workday" name="business_workdays[]" value="' . $value . '" ' . ($checked ? "checked" : "") . '> ' . $text . '</label>';
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>

        <hr />
        <h5 class="mb15">Escalation rules</h5>
        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Enable escalation</label>
                <div class="col-md-9 pt5">
                    <?php echo form_checkbox("escalation_enabled", "1", isset($model_info->escalation_enabled) ? (bool) $model_info->escalation_enabled : false, "class='form-check-input' id='escalation_enabled'"); ?>
                </div>
            </div>
        </div>

        <div id="escalation-fields" class="<?php echo (isset($model_info->escalation_enabled) && $model_info->escalation_enabled) ? "" : "hide"; ?>">
            <div class="form-group">
                <div class="row">
                    <label class="col-md-3" for="escalation_assignee_id">Auto reassign to</label>
                    <div class="col-md-9">
                        <?php echo form_dropdown("escalation_assignee_id", $staff_dropdown, isset($model_info->escalation_assignee_id) ? $model_info->escalation_assignee_id : "", "class='select2' id='escalation_assignee_id'"); ?>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label class="col-md-3" for="escalation_label_id">Tag as escalated</label>
                    <div class="col-md-9">
                        <?php echo form_dropdown("escalation_label_id", $ticket_labels_dropdown, isset($model_info->escalation_label_id) ? $model_info->escalation_label_id : "", "class='select2' id='escalation_label_id'"); ?>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label class="col-md-3" for="escalation_team_lead_id">Team lead notify target</label>
                    <div class="col-md-9">
                        <?php echo form_dropdown("escalation_team_lead_id", $staff_dropdown, isset($model_info->escalation_team_lead_id) ? $model_info->escalation_team_lead_id : "", "class='select2' id='escalation_team_lead_id'"); ?>
                        <div class="mt5">
                            <label><input type="checkbox" class="form-check-input me5" name="escalation_notify_team_lead" value="1" <?php echo (isset($model_info->escalation_notify_team_lead) && $model_info->escalation_notify_team_lead) ? "checked" : ""; ?>> Send notification to team lead when breached</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <hr />
        <h5 class="mb10">SLA preview</h5>
        <div class="row">
            <div class="col-md-4">
                <?php echo form_input(array("id" => "preview_created_at", "class" => "form-control", "type" => "datetime-local")); ?>
                <small class="text-muted">Created time</small>
            </div>
            <div class="col-md-3">
                <?php echo form_dropdown("preview_priority", array("low" => app_lang("low"), "medium" => app_lang("medium"), "high" => app_lang("high"), "urgent" => app_lang("urgent")), "medium", "class='select2' id='preview_priority'"); ?>
                <small class="text-muted">Priority to simulate</small>
            </div>
            <div class="col-md-5 pt25">
                <button type="button" class="btn btn-default" id="run-sla-preview"><i data-feather="play" class="icon-16"></i> Run preview</button>
            </div>
        </div>
        <div id="sla-preview-result" class="well mt10 hide"></div>
    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang('close'); ?></button>
    <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('save'); ?></button>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
    $(document).ready(function () {
        $("#ticket-type-form").appForm({
            onSubmit: function () {
                var warn1 = parseInt($("#warning_threshold_1").val(), 10) || 0;
                var warn2 = parseInt($("#warning_threshold_2").val(), 10) || 0;
                if (warn1 <= 0 || warn2 <= 0 || warn1 >= warn2) {
                    appAlert.error("Warning level 1 must be lower than warning level 2.");
                    return false;
                }

                var start = $("#business_start_time").val();
                var end = $("#business_end_time").val();
                if ($("#use_business_hours").is(":checked") && start && end && start >= end) {
                    appAlert.error("Business end time must be after start time.");
                    return false;
                }

                return true;
            },
            onSuccess: function (result) {
                $("#ticket-type-table").appTable({newData: result.data, dataId: result.id});
            }
        });

        $(".select2").select2();

        var toggleBusinessFields = function () {
            if ($("#use_business_hours").is(":checked")) {
                $("#business-hours-fields").removeClass("hide");
            } else {
                $("#business-hours-fields").addClass("hide");
            }
        };

        var toggleEscalationFields = function () {
            if ($("#escalation_enabled").is(":checked")) {
                $("#escalation-fields").removeClass("hide");
            } else {
                $("#escalation-fields").addClass("hide");
            }
        };

        $("#use_business_hours").on("change", toggleBusinessFields);
        $("#escalation_enabled").on("change", toggleEscalationFields);
        toggleBusinessFields();
        toggleEscalationFields();

        $("#run-sla-preview").on("click", function () {
            var createdAtInput = $("#preview_created_at").val();
            if (!createdAtInput) {
                appAlert.error("Select a created time for preview.");
                return;
            }

            var createdAt = createdAtInput.replace("T", " ") + ":00";
            var formData = $("#ticket-type-form").serializeArray();
            formData.push({name: "created_at", value: createdAt});
            formData.push({name: "priority", value: $("#preview_priority").val()});

            appAjaxRequest({
                url: "<?php echo_uri('ticket_types/sla_preview'); ?>",
                type: "post",
                dataType: "json",
                data: formData,
                success: function (result) {
                    if (!result || !result.success || !result.preview) {
                        appAlert.error("Unable to generate SLA preview.");
                        return;
                    }

                    var p = result.preview;
                    var html = "<div><strong>First response due:</strong> " + (p.first_response_due || "-") + "</div>";
                    html += "<div><strong>Resolution due:</strong> " + (p.resolution_due || "-") + "</div>";
                    html += "<div><strong>Warning level 1 triggers at:</strong> " + (p.warning_1_at || "-") + "</div>";
                    html += "<div><strong>Warning level 2 triggers at:</strong> " + (p.warning_2_at || "-") + "</div>";
                    $("#sla-preview-result").removeClass("hide").html(html);
                }
            });
        });

        setTimeout(function () {
            $("#title").focus();
        }, 200);
    });
</script>
