<?php echo form_open(get_uri("clients/save_ticket_policy"), array("id" => "client-ticket-policy-form", "class" => "general-form dashed-row", "role" => "form")); ?>
<input type="hidden" name="id" value="<?php echo $policy_info ? $policy_info->id : 0; ?>" />
<input type="hidden" name="client_id" value="<?php echo $client_id; ?>" />

<div class="row">
    <div class="col-md-12">
        <div class="card mb20">
            <div class="card-header">
                <h4 class="m0">Client Operations Dashboard</h4>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-3 col-6 mb15">
                        <h5 class="text-off">Open Tickets</h5>
                        <h3><?php echo $open_tickets; ?></h3>
                    </div>
                    <div class="col-md-3 col-6 mb15">
                        <h5 class="text-off">New (24h)</h5>
                        <h3><?php echo $new_tickets_24h; ?></h3>
                    </div>
                    <div class="col-md-3 col-6 mb15">
                        <h5 class="text-off">Active Mailboxes</h5>
                        <h3><?php echo $active_mailboxes; ?></h3>
                    </div>
                    <div class="col-md-3 col-6 mb15">
                        <h5 class="text-off">Mailbox Errors (24h)</h5>
                        <h3 class="<?php echo $mailbox_errors_24h ? "text-danger" : "text-success"; ?>"><?php echo $mailbox_errors_24h; ?></h3>
                    </div>
                </div>
                <div class="text-off">
                    Last mailbox run:
                    <?php echo $last_mailbox_run ? format_to_datetime($last_mailbox_run, false) : "-"; ?>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h4 class="m0">Workflow Defaults</h4>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <div class="row">
                        <label class="col-md-3">Default ticket type</label>
                        <div class="col-md-9">
                            <?php echo form_dropdown("default_ticket_type_id", $ticket_types_dropdown, array($policy_info ? $policy_info->default_ticket_type_id : 0), "class='select2' id='default_ticket_type_id'"); ?>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <div class="row">
                        <label class="col-md-3">Default assignee</label>
                        <div class="col-md-9">
                            <?php echo form_dropdown("default_assigned_to", $assignees_dropdown, array($policy_info ? $policy_info->default_assigned_to : 0), "class='select2' id='default_assigned_to'"); ?>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <div class="row">
                        <label class="col-md-3">Default priority</label>
                        <div class="col-md-9">
                            <?php echo form_dropdown("default_priority", $priority_dropdown, array($policy_info ? $policy_info->default_priority : "medium"), "class='select2' id='default_priority'"); ?>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <div class="row">
                        <label class="col-md-3">Apply defaults on IMAP tickets</label>
                        <div class="col-md-9">
                            <?php echo form_checkbox("apply_on_imap", "1", ($policy_info ? (bool) $policy_info->apply_on_imap : true), "class='form-check-input' id='apply_on_imap'"); ?>
                        </div>
                    </div>
                </div>

                <hr />
                <h5>Intake Governance</h5>

                <div class="form-group">
                    <div class="row">
                        <label class="col-md-3">Allowed sender domains</label>
                        <div class="col-md-9">
                            <?php echo form_textarea(array("name" => "allowed_sender_domains", "id" => "allowed_sender_domains", "value" => $policy_info ? $policy_info->allowed_sender_domains : "", "class" => "form-control", "placeholder" => "one domain per line, e.g. medraygroup.com")); ?>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <div class="row">
                        <label class="col-md-3">Allowed sender emails</label>
                        <div class="col-md-9">
                            <?php echo form_textarea(array("name" => "allowed_sender_emails", "id" => "allowed_sender_emails", "value" => $policy_info ? $policy_info->allowed_sender_emails : "", "class" => "form-control", "placeholder" => "one email per line, e.g. user@medraygroup.com")); ?>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <div class="row">
                        <label class="col-md-3">Unknown sender action</label>
                        <div class="col-md-9">
                            <?php echo form_dropdown("unknown_sender_action", $unknown_sender_action_dropdown, array($policy_info ? $policy_info->unknown_sender_action : "reject"), "class='select2' id='unknown_sender_action'"); ?>
                        </div>
                    </div>
                </div>

                <div class="form-group" id="fallback-requester-area">
                    <div class="row">
                        <label class="col-md-3">Fallback requester</label>
                        <div class="col-md-9">
                            <?php echo form_dropdown("fallback_contact_id", $client_contacts_dropdown, array($policy_info ? $policy_info->fallback_contact_id : 0), "class='select2' id='fallback_contact_id'"); ?>
                        </div>
                    </div>
                </div>

                <hr />
                <h5>SLA Escalation</h5>

                <div class="form-group">
                    <div class="row">
                        <label class="col-md-3">Notify on SLA breach</label>
                        <div class="col-md-9">
                            <?php echo form_checkbox("notify_on_sla_breach", "1", ($policy_info ? (bool) $policy_info->notify_on_sla_breach : false), "class='form-check-input' id='notify_on_sla_breach'"); ?>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <div class="row">
                        <label class="col-md-3">Escalation assignee</label>
                        <div class="col-md-9">
                            <?php echo form_dropdown("escalation_user_id", $assignees_dropdown, array($policy_info ? $policy_info->escalation_user_id : 0), "class='select2' id='escalation_user_id'"); ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary"><span data-feather='check-circle' class="icon-16"></span> <?php echo app_lang('save'); ?></button>
            </div>
        </div>

        <div class="card mt20">
            <div class="tab-title clearfix">
                <h4>Email Triage Rules</h4>
                <div class="title-button-group">
                    <?php echo modal_anchor(get_uri("clients/triage_rule_modal_form"), "<i data-feather='plus-circle' class='icon-16'></i> Add rule", array("class" => "btn btn-default", "title" => "Add triage rule", "data-post-client_id" => $client_id)); ?>
                </div>
            </div>
            <div class="table-responsive">
                <table id="client-triage-rules-table" class="display" cellspacing="0" width="100%"></table>
            </div>
        </div>
    </div>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
    $(document).ready(function () {
        $("#client-ticket-policy-form .select2").select2();
        $("#client-ticket-policy-form").appForm({
            isModal: false,
            onSuccess: function (result) {
                appAlert.success(result.message, {duration: 6000});
            }
        });

        var toggleFallback = function () {
            if ($("#unknown_sender_action").val() === "fallback_requester") {
                $("#fallback-requester-area").show();
            } else {
                $("#fallback-requester-area").hide();
            }
        };

        $("#unknown_sender_action").on("change", toggleFallback);
        toggleFallback();

        $("#client-triage-rules-table").appTable({
            source: '<?php echo_uri("clients/triage_rules_list_data/" . $client_id); ?>',
            columns: [
                {title: 'Rule'},
                {title: 'Sender domain'},
                {title: 'Subject contains'},
                {title: 'Type'},
                {title: 'Assignee'},
                {title: 'Priority'},
                {title: 'Labels'},
                {title: '<?php echo app_lang("status"); ?>'},
                {title: '<i data-feather="menu" class="icon-16"></i>', "class": "text-center option w100"}
            ]
        });
    });
</script>
