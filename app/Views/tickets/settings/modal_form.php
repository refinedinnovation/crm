<?php
$user_id = $login_user->id;
echo form_open(get_uri("tickets/save_settings"), array("id" => "ticket-settings-form", "class" => "general-form", "role" => "form"));
?>
<div class="modal-body clearfix">
    <div class="container-fluid">
        <div class="form-group">
            <div class="row">
                <label for="signature" class=" col-md-3"><?php echo app_lang('signature'); ?></label>
                <div class=" col-md-9">
                    <?php
                    echo form_textarea(array(
                        "id" => "signature",
                        "name" => "signature",
                        "class" => "form-control",
                        "value" => process_images_from_content(get_setting('user_' . $user_id . '_signature'), false),
                        "placeholder" => app_lang('signature'),
                        "data-rich-text-editor" => true
                    ));
                    ?>
                </div>
            </div>
        </div>

        <?php if ($login_user->is_admin) { ?>
            <div class="form-group">
                <div class="row">
                    <label for="ticket_statuses" class="col-md-3">Ticket statuses</label>
                    <div class="col-md-9">
                        <?php
                        echo form_input(array(
                            "id" => "ticket_statuses",
                            "name" => "ticket_statuses",
                            "class" => "form-control",
                            "value" => isset($ticket_statuses) ? $ticket_statuses : "new, open, client_replied, closed",
                            "placeholder" => "new, open, pending_vendor, in_progress, closed"
                        ));
                        ?>
                        <small class="text-off">Comma-separated keys. Use letters, numbers, underscore.</small>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label for="ticket_closed_statuses" class="col-md-3">Closed statuses</label>
                    <div class="col-md-9">
                        <?php
                        echo form_input(array(
                            "id" => "ticket_closed_statuses",
                            "name" => "ticket_closed_statuses",
                            "class" => "form-control",
                            "value" => isset($ticket_closed_statuses) ? $ticket_closed_statuses : "closed",
                            "placeholder" => "closed, resolved"
                        ));
                        ?>
                        <small class="text-off">Any status here is treated as closed in filters and reporting.</small>
                    </div>
                </div>
            </div>

            <hr />
            <h5>SLA by Status</h5>

            <div class="form-group">
                <div class="row">
                    <label for="ticket_sla_pause_statuses" class="col-md-3">Pause SLA statuses</label>
                    <div class="col-md-9">
                        <?php
                        echo form_input(array(
                            "id" => "ticket_sla_pause_statuses",
                            "name" => "ticket_sla_pause_statuses",
                            "class" => "form-control",
                            "value" => isset($ticket_sla_pause_statuses) ? $ticket_sla_pause_statuses : "",
                            "placeholder" => "on_hold, with_client"
                        ));
                        ?>
                        <small class="text-off">SLA timers pause while ticket is in these statuses.</small>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label for="ticket_status_reason_required_statuses" class="col-md-3">Reason required statuses</label>
                    <div class="col-md-9">
                        <?php
                        echo form_input(array(
                            "id" => "ticket_status_reason_required_statuses",
                            "name" => "ticket_status_reason_required_statuses",
                            "class" => "form-control",
                            "value" => isset($ticket_status_reason_required_statuses) ? $ticket_status_reason_required_statuses : "",
                            "placeholder" => "on_hold, with_vendor, pending_change"
                        ));
                        ?>
                        <small class="text-off">Users must provide reason when changing to these statuses.</small>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label for="ticket_vendor_status" class="col-md-3">Vendor status key</label>
                    <div class="col-md-9">
                        <?php
                        echo form_input(array(
                            "id" => "ticket_vendor_status",
                            "name" => "ticket_vendor_status",
                            "class" => "form-control",
                            "value" => isset($ticket_vendor_status) ? $ticket_vendor_status : "with_vendor",
                            "placeholder" => "with_vendor"
                        ));
                        ?>
                        <small class="text-off">Used by quick action: Send &amp; With Vendor.</small>
                    </div>
                </div>
            </div>

            <hr />
            <h5>Status Rules</h5>

            <div class="form-group">
                <div class="row">
                    <label for="ticket_status_transition_rules" class="col-md-3">Transition rules</label>
                    <div class="col-md-9">
                        <?php
                        echo form_textarea(array(
                            "id" => "ticket_status_transition_rules",
                            "name" => "ticket_status_transition_rules",
                            "class" => "form-control",
                            "value" => isset($ticket_status_transition_rules) ? $ticket_status_transition_rules : "",
                            "placeholder" => "Microsoft Cloud|Office 365 / Microsoft 365|Teams=new,open,with_client,with_vendor,closed\n*|*|*=new,open,client_replied,closed"
                        ));
                        ?>
                        <small class="text-off">Per line: <code>L1|L2|L3=status1,status2,...</code>. Use <code>*</code> wildcard.</small>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label for="ticket_quality_gate_ticket_type_ids" class="col-md-3">Quality gate types</label>
                    <div class="col-md-9">
                        <?php
                        echo form_input(array(
                            "id" => "ticket_quality_gate_ticket_type_ids",
                            "name" => "ticket_quality_gate_ticket_type_ids",
                            "class" => "form-control",
                            "value" => isset($ticket_quality_gate_ticket_type_ids) ? $ticket_quality_gate_ticket_type_ids : "",
                            "placeholder" => "1,2,3"
                        ));
                        ?>
                        <small class="text-off">Ticket type IDs requiring Root cause + Fix + Prevention before close.</small>
                    </div>
                </div>
            </div>

            <hr />
            <h5>SLA Automation</h5>

            <div class="form-group">
                <div class="row">
                    <label for="ticket_sla_warning_minutes" class="col-md-3">Warning window (mins)</label>
                    <div class="col-md-9">
                        <?php
                        echo form_input(array(
                            "id" => "ticket_sla_warning_minutes",
                            "name" => "ticket_sla_warning_minutes",
                            "class" => "form-control",
                            "type" => "number",
                            "min" => "5",
                            "max" => "1440",
                            "value" => isset($ticket_sla_warning_minutes) ? $ticket_sla_warning_minutes : "60"
                        ));
                        ?>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label for="ticket_sla_auto_priority_on_breach" class="col-md-3">Priority on breach</label>
                    <div class="col-md-9">
                        <?php
                        echo form_dropdown("ticket_sla_auto_priority_on_breach", array(
                            "low" => app_lang("low"),
                            "medium" => app_lang("medium"),
                            "high" => app_lang("high"),
                            "urgent" => app_lang("urgent")
                        ), isset($ticket_sla_auto_priority_on_breach) ? $ticket_sla_auto_priority_on_breach : "urgent", "class='select2'");
                        ?>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label for="ticket_sla_auto_escalation_user_id" class="col-md-3">Escalation assignee</label>
                    <div class="col-md-9">
                        <?php
                        echo form_dropdown("ticket_sla_auto_escalation_user_id", $assignees_dropdown, array(isset($ticket_sla_auto_escalation_user_id) ? $ticket_sla_auto_escalation_user_id : 0), "class='select2'");
                        ?>
                    </div>
                </div>
            </div>

            <hr />
            <h5>Quick Assignment Rules</h5>
            <div class="form-group">
                <div class="row">
                    <label for="ticket_auto_assign_client_rules" class="col-md-3">Client rules</label>
                    <div class="col-md-9">
                        <?php
                        echo form_textarea(array(
                            "id" => "ticket_auto_assign_client_rules",
                            "name" => "ticket_auto_assign_client_rules",
                            "class" => "form-control",
                            "value" => isset($ticket_auto_assign_client_rules) ? $ticket_auto_assign_client_rules : "",
                            "placeholder" => "12=7\n23=5"
                        ));
                        ?>
                        <small class="text-off">Format per line: <code>client_id=user_id</code></small>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label for="ticket_auto_assign_triage_rules" class="col-md-3">Triage rules</label>
                    <div class="col-md-9">
                        <?php
                        echo form_textarea(array(
                            "id" => "ticket_auto_assign_triage_rules",
                            "name" => "ticket_auto_assign_triage_rules",
                            "class" => "form-control",
                            "value" => isset($ticket_auto_assign_triage_rules) ? $ticket_auto_assign_triage_rules : "",
                            "placeholder" => "Microsoft Cloud|Office 365 / Microsoft 365|Teams=7"
                        ));
                        ?>
                        <small class="text-off">Format per line: <code>L1|L2|L3=user_id</code>. Highest priority.</small>
                    </div>
                </div>
            </div>

            <hr />
            <h5>Automation Rules</h5>
            <div class="form-group">
                <div class="row">
                    <label for="ticket_automation_rules" class="col-md-3">Rule lines</label>
                    <div class="col-md-9">
                        <?php
                        echo form_textarea(array(
                            "id" => "ticket_automation_rules",
                            "name" => "ticket_automation_rules",
                            "class" => "form-control",
                            "value" => isset($ticket_automation_rules) ? $ticket_automation_rules : "",
                            "placeholder" => "match=backup;assign=7;priority=high;status=with_vendor;label=3\nmatch=high cpu;assign=5;priority=urgent"
                        ));
                        ?>
                        <small class="text-off">Supported keys: <code>match</code>, <code>assign</code>, <code>priority</code>, <code>status</code>, <code>label</code>.</small>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label class="col-md-3">Checklist templates</label>
                    <div class="col-md-9">
                        <?php echo anchor(get_uri("tickets/checklist_templates"), "<i data-feather='check-circle' class='icon-16'></i> Manage Ticket Checklists", array("class" => "btn btn-default", "target" => "_blank")); ?>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang('close'); ?></button>
    <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('save'); ?></button>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
    $(document).ready(function () {
        $("#ticket-settings-form .select2").select2();
        $("#ticket-settings-form").appForm({
        });
    });
</script>    
