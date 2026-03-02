<?php
$pinned_status = "hide";
if (count($pinned_comments)) {
    $pinned_status = "";
}
$closed_statuses = array("closed");
$closed_statuses_setting = trim((string) get_setting("ticket_closed_statuses"));
if ($closed_statuses_setting) {
    $closed_statuses = array();
    foreach (explode(",", $closed_statuses_setting) as $status_item) {
        $status_item = trim(strtolower(str_replace(array(" ", "-"), "_", $status_item)));
        if ($status_item) {
            $closed_statuses[] = $status_item;
        }
    }
    if (!in_array("closed", $closed_statuses, true)) {
        $closed_statuses[] = "closed";
    }
}
$status_label = app_lang($ticket_info->status);
if ($status_label === "default_lang." . $ticket_info->status || $status_label === "custom_lang." . $ticket_info->status) {
    $status_label = ucwords(str_replace("_", " ", $ticket_info->status));
}
?>

<div class="clearfix">
    <div class="card mb15">
        <div class="card-body pt10 pb10">
            <div class="ticket-health-strip d-flex flex-wrap gap-2">
                <?php
                $age_hours = round((time() - strtotime($ticket_info->created_at)) / 3600, 1);
                $check_percent = isset($ticket_checklist_summary["percent"]) ? (int) $ticket_checklist_summary["percent"] : 0;
                $waiting_on = ucfirst((string) ($ticket_info->waiting_on ? $ticket_info->waiting_on : "none"));
                ?>
                <span class="badge bg-light text-dark"><i data-feather="clock" class="icon-14"></i> Age: <?php echo $age_hours; ?>h</span>
                <span class="badge bg-light text-dark"><i data-feather="user-check" class="icon-14"></i> Waiting: <?php echo esc($waiting_on); ?></span>
                <span class="badge bg-light text-dark"><i data-feather="check-circle" class="icon-14"></i> Checklist: <?php echo $check_percent; ?>%</span>
                <?php if ($ticket_info->next_action_due_at) { ?>
                    <span class="badge bg-light text-dark"><i data-feather="calendar" class="icon-14"></i> Next due: <?php echo format_to_datetime($ticket_info->next_action_due_at); ?></span>
                <?php } ?>
            </div>
        </div>
    </div>

    <div class="card ticket-workspace-tabs-card mb15">
        <div class="card-body p-0">
            <div class="ticket-workspace-tabs nav nav-tabs border-0" role="tablist">
                <a href="javascript:;" class="ticket-tab-link active" data-ticket-panel="conversation">
                    <i data-feather="message-square" class="icon-16"></i>
                    <span>Conversations</span>
                </a>
                <a href="javascript:;" class="ticket-tab-link" data-ticket-panel="details">
                    <i data-feather="file-text" class="icon-16"></i>
                    <span>Details</span>
                </a>
                <?php if ($login_user->user_type === "staff") { ?>
                    <a href="javascript:;" class="ticket-tab-link" data-ticket-panel="tasks">
                        <i data-feather="check-square" class="icon-16"></i>
                        <span><?php echo app_lang("tasks"); ?></span>
                    </a>
                    <a href="javascript:;" class="ticket-tab-link" data-ticket-panel="checklists">
                        <i data-feather="check-circle" class="icon-16"></i>
                        <span><?php echo app_lang("checklists"); ?></span>
                    </a>
                <?php } ?>
                <a href="javascript:;" class="ticket-tab-link" data-ticket-panel="resolution">
                    <i data-feather="check-circle" class="icon-16"></i>
                    <span>Resolution</span>
                </a>
                <?php if (can_access_reminders_module()) { ?>
                    <a href="javascript:;" class="ticket-tab-link" data-ticket-panel="reminders">
                        <i data-feather="clock" class="icon-16"></i>
                        <span><?php echo app_lang("reminders"); ?></span>
                    </a>
                <?php } ?>
                <a href="javascript:;" class="ticket-tab-link" data-ticket-panel="pinned">
                    <i data-feather="map-pin" class="icon-16"></i>
                    <span><?php echo app_lang("pinned_comments"); ?></span>
                </a>
                <a href="javascript:;" class="ticket-tab-link" data-ticket-panel="worklog">
                    <i data-feather="activity" class="icon-16"></i>
                    <span>Worklog</span>
                </a>
                <a href="javascript:;" class="ticket-tab-link" data-ticket-panel="approvals">
                    <i data-feather="thumbs-up" class="icon-16"></i>
                    <span>Approvals</span>
                </a>
            </div>
        </div>
    </div>

    <div class="details-view-wrapper ticket-details-container d-flex ticket-workspace-grid">
        <div class="w-100 ticket-main-column">
            <div class="ticket-workspace-panel is-active" id="ticket-workspace-panel-conversation">
                <div class="card p15 b-t w-100 ticket-comments-section" id="ticket-comments-section">
                    <?php echo view("tickets/ticket_comments"); ?>
                </div>
            </div>

            <div class="ticket-workspace-panel" id="ticket-workspace-panel-details">
                <div class="card">
                    <div class="card-header fw-bold">
                        <i data-feather="file-text" class="icon-16"></i> &nbsp;Details
                    </div>
                    <div class="card-body">
                        <div class="ticket-details-layout">
                            <div class="ticket-details-block">
                                <div class="ticket-details-block-title">Classification</div>
                                <div class="ticket-kv-list">
                                    <div class="ticket-kv-item">
                                        <div class="ticket-kv-label"><?php echo app_lang("ticket_type"); ?></div>
                                        <div class="ticket-kv-value"><?php echo $ticket_info->ticket_type ? esc($ticket_info->ticket_type) : "-"; ?></div>
                                    </div>
                                    <div class="ticket-kv-item">
                                        <div class="ticket-kv-label"><?php echo app_lang("status"); ?></div>
                                        <div class="ticket-kv-value"><span class="ticket-pill"><?php echo $status_label; ?></span></div>
                                    </div>
                                    <div class="ticket-kv-item">
                                        <div class="ticket-kv-label"><?php echo app_lang("priority"); ?></div>
                                        <div class="ticket-kv-value"><span class="ticket-pill"><?php echo $ticket_info->priority ? ucfirst($ticket_info->priority) : "-"; ?></span></div>
                                    </div>
                                    <div class="ticket-kv-item">
                                        <div class="ticket-kv-label">Impact / Urgency</div>
                                        <div class="ticket-kv-value"><?php echo ucfirst($ticket_info->impact ? $ticket_info->impact : "medium"); ?> / <?php echo ucfirst($ticket_info->urgency ? $ticket_info->urgency : "medium"); ?></div>
                                    </div>
                                </div>
                            </div>

                            <div class="ticket-details-block">
                                <div class="ticket-details-block-title">Timeline</div>
                                <div class="ticket-kv-list">
                                    <div class="ticket-kv-item">
                                        <div class="ticket-kv-label"><?php echo app_lang("created_at"); ?></div>
                                        <div class="ticket-kv-value"><?php echo format_to_datetime($ticket_info->created_at); ?></div>
                                    </div>
                                    <div class="ticket-kv-item">
                                        <div class="ticket-kv-label"><?php echo app_lang("last_activity"); ?></div>
                                        <div class="ticket-kv-value"><?php echo format_to_datetime($ticket_info->last_activity_at); ?></div>
                                    </div>
                                    <?php if ($ticket_info->closed_at && in_array($ticket_info->status, $closed_statuses, true)) { ?>
                                        <div class="ticket-kv-item">
                                            <div class="ticket-kv-label"><?php echo app_lang("closed"); ?></div>
                                            <div class="ticket-kv-value"><?php echo format_to_datetime($ticket_info->closed_at); ?></div>
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>

                            <div class="ticket-details-block ticket-details-block-wide">
                                <div class="ticket-details-block-title">Triage Path</div>
                                <div class="ticket-triage-path">
                                    <?php if ($ticket_info->triage_l1) { ?>
                                        <span><?php echo esc($ticket_info->triage_l1); ?></span>
                                        <i data-feather="chevron-right" class="icon-14"></i>
                                        <span><?php echo esc($ticket_info->triage_l2); ?></span>
                                        <i data-feather="chevron-right" class="icon-14"></i>
                                        <span><?php echo esc($ticket_info->triage_l3); ?></span>
                                    <?php } else { ?>
                                        <span class="text-off">Not set</span>
                                    <?php } ?>
                                </div>
                            </div>

                            <div class="ticket-details-block ticket-details-block-wide">
                                <div class="ticket-details-block-title">Next Action</div>
                                <div class="ticket-kv-list">
                                    <div class="ticket-kv-item">
                                        <div class="ticket-kv-label">Waiting On</div>
                                        <div class="ticket-kv-value"><?php echo esc(ucfirst((string) ($ticket_info->waiting_on ? $ticket_info->waiting_on : "none"))); ?></div>
                                    </div>
                                    <div class="ticket-kv-item">
                                        <div class="ticket-kv-label">Action</div>
                                        <div class="ticket-kv-value"><?php echo $ticket_info->next_action ? esc($ticket_info->next_action) : "-"; ?></div>
                                    </div>
                                    <div class="ticket-kv-item">
                                        <div class="ticket-kv-label">Due</div>
                                        <div class="ticket-kv-value"><?php echo $ticket_info->next_action_due_at ? format_to_datetime($ticket_info->next_action_due_at) : "-"; ?></div>
                                    </div>
                                </div>
                            </div>

                            <div class="ticket-details-block ticket-details-block-wide">
                                <div class="ticket-details-block-title">Requester Profile</div>
                                <div class="ticket-kv-list">
                                    <div class="ticket-kv-item">
                                        <div class="ticket-kv-label">UPN</div>
                                        <div class="ticket-kv-value"><?php echo $ticket_info->requester_upn ? esc($ticket_info->requester_upn) : "-"; ?></div>
                                    </div>
                                    <div class="ticket-kv-item">
                                        <div class="ticket-kv-label">Department</div>
                                        <div class="ticket-kv-value"><?php echo $ticket_info->requester_department ? esc($ticket_info->requester_department) : "-"; ?></div>
                                    </div>
                                    <div class="ticket-kv-item">
                                        <div class="ticket-kv-label">Title</div>
                                        <div class="ticket-kv-value"><?php echo $ticket_info->requester_title ? esc($ticket_info->requester_title) : "-"; ?></div>
                                    </div>
                                    <div class="ticket-kv-item">
                                        <div class="ticket-kv-label">Manager</div>
                                        <div class="ticket-kv-value"><?php echo $ticket_info->requester_manager_name ? esc($ticket_info->requester_manager_name) : "-"; ?></div>
                                    </div>
                                    <div class="ticket-kv-item">
                                        <div class="ticket-kv-label">Manager Email</div>
                                        <div class="ticket-kv-value"><?php echo $ticket_info->requester_manager_email ? esc($ticket_info->requester_manager_email) : "-"; ?></div>
                                    </div>
                                    <div class="ticket-kv-item">
                                        <div class="ticket-kv-label">Office</div>
                                        <div class="ticket-kv-value"><?php echo $ticket_info->requester_office_location ? esc($ticket_info->requester_office_location) : "-"; ?></div>
                                    </div>
                                </div>
                            </div>

                            <?php if ($ticket_info->project_id && $show_project_reference == "1") { ?>
                                <div class="ticket-details-block ticket-details-block-wide">
                                    <div class="ticket-details-block-title"><?php echo app_lang("project"); ?></div>
                                    <div class="ticket-kv-value">
                                        <?php echo $ticket_info->project_title ? anchor(get_uri("projects/view/" . $ticket_info->project_id), $ticket_info->project_title, array("class" => "dark")) : "-"; ?>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($login_user->user_type === "staff") { ?>
                <div class="ticket-workspace-panel" id="ticket-workspace-panel-tasks">
                    <div id="ticket-tasks-section"><?php echo view("tickets/tasks/index", array("ticket_info" => $ticket_info)); ?></div>
                </div>
                <div class="ticket-workspace-panel" id="ticket-workspace-panel-checklists">
                    <div id="ticket-checklists-panel"><?php echo view("tickets/checklists", array("ticket_info" => $ticket_info, "ticket_checklist_items" => $ticket_checklist_items, "ticket_checklist_summary" => $ticket_checklist_summary, "ticket_checklist_templates" => $ticket_checklist_templates, "login_user" => $login_user)); ?></div>
                </div>
            <?php } ?>

            <?php if (can_access_reminders_module()) { ?>
                <div class="ticket-workspace-panel" id="ticket-workspace-panel-reminders">
                    <div class="card reminders-card" id="ticket-reminders">
                        <div class="card-header fw-bold">
                            <i data-feather="clock" class="icon-16"></i> &nbsp;<?php echo app_lang("reminders") . " (" . app_lang('private') . ")"; ?>
                        </div>
                        <div class="card-body">
                            <?php echo view("reminders/reminders_view_data", array("ticket_id" => $ticket_info->id, "hide_form" => true, "reminder_view_type" => "ticket")); ?>
                        </div>
                    </div>
                </div>
            <?php } ?>

            <div class="ticket-workspace-panel" id="ticket-workspace-panel-pinned">
                <div class="card <?php echo $pinned_status; ?>" id="ticket-pinned-comments">
                    <div class="card-header fw-bold">
                        <i data-feather="map-pin" class="icon-16"></i> &nbsp;<?php echo app_lang("pinned_comments"); ?>
                    </div>
                    <div class="card-body">
                        <?php echo view("lib/pin_comments/comments_list"); ?>
                    </div>
                </div>
                <div class="card empty-ticket-panel <?php echo count($pinned_comments) ? "hide" : ""; ?>" id="ticket-pinned-empty-state">
                    <div class="card-body text-center text-off p30">
                        <i data-feather="map-pin" class="icon-24 mb10"></i>
                        <div><?php echo app_lang("no_record_found"); ?></div>
                    </div>
                </div>
            </div>

            <div class="ticket-workspace-panel" id="ticket-workspace-panel-resolution">
                <div class="card">
                    <div class="card-header fw-bold">
                        <i data-feather="check-circle" class="icon-16"></i> &nbsp;Resolution
                    </div>
                    <div class="card-body">
                        <div class="ticket-grid-2">
                            <div class="ticket-detail-item">
                                <div class="ticket-detail-label"><?php echo app_lang("status"); ?></div>
                                <div class="ticket-detail-value"><?php echo $status_label; ?></div>
                            </div>
                            <div class="ticket-detail-item">
                                <div class="ticket-detail-label">Close code</div>
                                <div class="ticket-detail-value"><?php echo (isset($ticket_info->close_code) && $ticket_info->close_code) ? esc(str_replace("_", " ", $ticket_info->close_code)) : "Not set"; ?></div>
                            </div>
                            <div class="ticket-detail-item">
                                <div class="ticket-detail-label">First response SLA</div>
                                <div class="ticket-detail-value"><?php echo $ticket_info->sla_first_response_due ? format_to_datetime($ticket_info->sla_first_response_due) : "Not configured"; ?></div>
                            </div>
                            <div class="ticket-detail-item">
                                <div class="ticket-detail-label">Resolution SLA</div>
                                <div class="ticket-detail-value"><?php echo $ticket_info->sla_resolution_due ? format_to_datetime($ticket_info->sla_resolution_due) : "Not configured"; ?></div>
                            </div>
                            <div class="ticket-detail-item ticket-detail-item-wide">
                                <div class="ticket-detail-label">Root Cause</div>
                                <div class="ticket-detail-value"><?php echo ($ticket_info->resolution_root_cause ? esc($ticket_info->resolution_root_cause) : "Not set"); ?></div>
                            </div>
                            <div class="ticket-detail-item ticket-detail-item-wide">
                                <div class="ticket-detail-label">Fix Applied</div>
                                <div class="ticket-detail-value"><?php echo ($ticket_info->resolution_fix ? esc($ticket_info->resolution_fix) : "Not set"); ?></div>
                            </div>
                            <div class="ticket-detail-item ticket-detail-item-wide">
                                <div class="ticket-detail-label">Prevention</div>
                                <div class="ticket-detail-value"><?php echo ($ticket_info->resolution_prevention ? esc($ticket_info->resolution_prevention) : "Not set"); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="ticket-workspace-panel" id="ticket-workspace-panel-worklog">
                <div class="card">
                    <div class="card-header fw-bold">
                        <i data-feather="activity" class="icon-16"></i> &nbsp;Worklog
                    </div>
                    <div class="card-body">
                        <div class="ticket-grid-2">
                            <div class="ticket-detail-item">
                                <div class="ticket-detail-label"><?php echo app_lang("in_messages"); ?></div>
                                <div class="ticket-detail-value"><?php echo $ticket_info->in_message_count ? $ticket_info->in_message_count : 0; ?></div>
                            </div>
                            <div class="ticket-detail-item">
                                <div class="ticket-detail-label"><?php echo app_lang("out_messages"); ?></div>
                                <div class="ticket-detail-value"><?php echo $ticket_info->out_message_count ? $ticket_info->out_message_count : 0; ?></div>
                            </div>
                            <div class="ticket-detail-item">
                                <div class="ticket-detail-label"><?php echo app_lang("created_at"); ?></div>
                                <div class="ticket-detail-value"><?php echo format_to_datetime($ticket_info->created_at); ?></div>
                            </div>
                            <div class="ticket-detail-item">
                                <div class="ticket-detail-label"><?php echo app_lang("last_activity"); ?></div>
                                <div class="ticket-detail-value"><?php echo format_to_datetime($ticket_info->last_activity_at); ?></div>
                            </div>
                            <?php if ($ticket_info->closed_at && in_array($ticket_info->status, $closed_statuses, true)) { ?>
                                <div class="ticket-detail-item ticket-detail-item-wide">
                                    <div class="ticket-detail-label"><?php echo app_lang("closed"); ?></div>
                                    <div class="ticket-detail-value"><?php echo format_to_datetime($ticket_info->closed_at); ?></div>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="ticket-workspace-panel" id="ticket-workspace-panel-approvals">
                <div id="ticket-approvals-panel"><?php echo view("tickets/approvals", array("ticket_info" => $ticket_info, "approvals" => $approvals, "approvers_dropdown" => $approvers_dropdown, "login_user" => $login_user)); ?></div>
            </div>
        </div>

        <div class="flex-shrink-0 details-view-right-section ticket-side-column">
            <div class="card" id="ticket-details-ticket-info"><?php echo view("tickets/ticket_info"); ?></div>

            <?php if ($login_user->user_type === "staff") { ?>
                <div id="ticket-details-client-info"><?php echo view("tickets/ticket_client_info"); ?></div>
            <?php } ?>
        </div>
    </div>
</div>
