<?php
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
?>
<div class="card-header fw-bold ticket-info ticket-properties-header">
    <span class="d-inline-block mt-1">
        <i data-feather="sliders" class="icon-16"></i> &nbsp;<?php echo app_lang("ticket_info"); ?>
    </span>

    <div class="float-end">
        <div class="action-option" data-bs-toggle="dropdown" aria-expanded="true">
            <i data-feather="more-horizontal" class="icon-16"></i>
        </div>
        <ul class="dropdown-menu" role="menu">
            <?php if ($login_user->user_type == "staff") { ?>
                <li role="presentation"><?php echo modal_anchor(get_uri("tickets/modal_form"), "<i data-feather='edit' class='icon-16'></i> " . app_lang('edit'), array("title" => app_lang('ticket'), "data-post-view" => "details", "data-post-id" => $ticket_info->id, "class" => "dropdown-item")); ?></li>
                <li role="presentation"><?php echo modal_anchor(get_uri("tickets/merge_ticket_modal_form"), "<i data-feather='git-merge' class='icon-16'></i> " . app_lang('merge'), array("title" => app_lang('merge'), "data-post-ticket_id" => $ticket_info->id, "class" => "dropdown-item")); ?></li>
            <?php } ?>

            <?php if ($ticket_info->assigned_to === "0" && $login_user->user_type == "staff") { ?>
                <li role="presentation"><?php echo ajax_anchor(get_uri("tickets/assign_to_me/$ticket_info->id"), "<i data-feather='user' class='icon-16'></i> " . app_lang('assign_to_me'), array("class" => "dropdown-item", "title" => app_lang('assign_myself_in_this_ticket'), "data-reload-on-success" => "1")); ?></li>
            <?php } ?>
        </ul>
    </div>
</div>

<?php if ($login_user->user_type === "staff") { ?>
    <?php
    $timer_summary = isset($ticket_time_summary) ? $ticket_time_summary : array("total_seconds" => 0, "running" => false, "running_user_id" => 0, "running_started_at" => null, "running_started_ts" => 0, "running_user_name" => "");
    $timer_logs = isset($ticket_time_logs) ? $ticket_time_logs : array();
    $running = (bool) get_array_value($timer_summary, "running");
    $running_started_ts = (int) get_array_value($timer_summary, "running_started_ts");
    $running_user_id = (int) get_array_value($timer_summary, "running_user_id");
    $running_user_name = trim((string) get_array_value($timer_summary, "running_user_name"));
    $can_stop = $running && $running_user_id === (int) $login_user->id;
    $total_seconds = (int) get_array_value($timer_summary, "total_seconds");
    ?>
    <div class="mt15 mb5"><strong><i data-feather="activity" class="icon-14 mr5"></i>Time Tracker</strong></div>
    <div id="ticket-time-widget" class="b-a rounded p10 mb10"
         data-ticket-id="<?php echo (int) $ticket_info->id; ?>"
         data-running="<?php echo $running ? 1 : 0; ?>"
         data-running-started-ts="<?php echo $running_started_ts; ?>"
         data-total-seconds="<?php echo $total_seconds; ?>">
        <div class="d-flex align-items-center justify-content-between mb5">
            <div class="text-off small">Digital Timer</div>
            <div class="badge <?php echo $running ? "bg-success" : "bg-secondary"; ?>"><?php echo $running ? "Running" : "Stopped"; ?></div>
        </div>
        <div id="ticket-time-display" class="fw-bold mb8" style="font-size:24px; letter-spacing: .04em;">00:00:00</div>
        <div class="d-flex gap-1 mb8">
            <?php if (!$running) { ?>
                <button type="button" class="btn btn-default btn-sm js-ticket-timer-start" data-ticket-id="<?php echo (int) $ticket_info->id; ?>"><i data-feather="play" class="icon-14"></i> Start</button>
            <?php } ?>
            <?php if ($can_stop) { ?>
                <button type="button" class="btn btn-danger btn-sm js-ticket-timer-stop" data-ticket-id="<?php echo (int) $ticket_info->id; ?>"><i data-feather="square" class="icon-14"></i> Stop</button>
            <?php } ?>
            <button type="button" class="btn btn-default btn-sm js-ticket-time-manual" data-ticket-id="<?php echo (int) $ticket_info->id; ?>"><i data-feather="edit-3" class="icon-14"></i> Add Manual</button>
        </div>
        <?php if ($running && !$can_stop) { ?>
            <div class="text-warning small mb5">Running by <?php echo $running_user_name ? esc($running_user_name) : ("User #" . $running_user_id); ?></div>
        <?php } ?>
        <div class="text-off small">Saved total: <strong><?php echo round($total_seconds / 3600, 2); ?>h</strong></div>
        <?php if (count($timer_logs)) { ?>
            <div class="mt8">
                <div class="text-off small mb5">Recent entries</div>
                <ul class="list-unstyled mb0">
                    <?php foreach ($timer_logs as $log) { ?>
                        <li class="small mb3">
                            <span class="badge bg-light text-dark"><?php echo esc(ucfirst($log->entry_type ? $log->entry_type : "timer")); ?></span>
                            <?php echo round(((int) $log->duration_seconds) / 3600, 2); ?>h
                            <?php if ($log->user_name) { ?> by <?php echo esc($log->user_name); ?><?php } ?>
                            <span class="text-off">(<?php echo format_to_relative_time($log->ended_at ? $log->ended_at : $log->started_at); ?>)</span>
                            <?php if ($log->note) { ?>
                                <div class="text-off">Note: <?php echo esc($log->note); ?></div>
                            <?php } ?>
                        </li>
                    <?php } ?>
                </ul>
            </div>
        <?php } ?>
    </div>
<?php } ?>

<div class="card-body ticket-properties-body">
    <?php if ($ticket_info->ticket_type) { ?>
        <div class="support-type-label">
            <?php echo $ticket_info->ticket_type; ?>
        </div>
    <?php }
    $in_message_count = $ticket_info->in_message_count ? $ticket_info->in_message_count : 0;
    $out_message_count = $ticket_info->out_message_count ? $ticket_info->out_message_count : 0;

    if ($login_user->user_type == "client") {
        $in_message_count = $out_message_count;
        $out_message_count = $ticket_info->in_message_count ? $ticket_info->in_message_count : 0;
    }

    ?>

    <div class="box mb15">
        <div class="box-content">
            <div class="pt-3 pb-3 text-center">
                <div class=" b-r">
                    <h4 class="mt-0 strong mb5 text-danger"><?php echo $in_message_count; ?></h4>
                    <div><?php echo app_lang("in_messages"); ?></div>
                </div>
            </div>
        </div>

        <div class="box-content">
            <div class="p-3 text-center">
                <h4 class="mt-0 strong mb5 text-primary"><?php echo $out_message_count; ?></h4>
                <div><?php echo app_lang("out_messages"); ?></div>
            </div>
        </div>
    </div>

    <?php if (isset($ticket_time_summary)) { ?>
        <div class="list-group-item mb10">
            <span><i data-feather="activity" class="icon-16 mr5"></i> Logged time: <?php echo round(((int) get_array_value($ticket_time_summary, "total_seconds")) / 3600, 2); ?>h</span>
        </div>
    <?php } ?>

    <ul class="list-group info-list ticket-property-list">
        <li class="list-group-item d-md-none">
            <?php
            $last_activity_at = format_since_then($ticket_info->last_activity_at, false);
            echo "<span> <i data-feather='clock' class='icon-16 mr5'></i>" . $last_activity_at . " <span class='text-off'>(" . app_lang("last_activity") . ")</span></span>";
            ?>
        </li>

        <li class="list-group-item mt0">
            <span title="<?php echo app_lang("created_at") . ": " . format_to_relative_time($ticket_info->created_at); ?>"><i data-feather="calendar" class="icon-16 mr5"></i> <?php echo format_to_relative_time($ticket_info->created_at); ?></span>
        </li>

        <?php if ($ticket_info->closed_at && in_array($ticket_info->status, $closed_statuses, true)) { ?>
            <div class="list-group-item">
                <span title="<?php echo app_lang("closed") . ": " . format_to_relative_time($ticket_info->closed_at); ?>"><i data-feather="check-square" class="icon-16 mr5"></i> <?php echo format_to_relative_time($ticket_info->closed_at); ?></span>
            </div>
        <?php } ?>

        <?php if ($ticket_info->project_id != "0" && $show_project_reference == "1") { ?>
            <div class="list-group-item">
                <span><i data-feather="command" class="icon-16 mr5"></i> <?php echo $ticket_info->project_title ? anchor(get_uri("projects/view/" . $ticket_info->project_id), $ticket_info->project_title, array("class" => "dark")) : "-"; ?></span>
            </div>
        <?php } ?>

        <?php
        if (isset($ticket_info->asset_id) && $ticket_info->asset_id) {
            $db = db_connect();
            $assets_table = $db->prefixTable("superops_assets");
            if ($db->tableExists($assets_table)) {
                $asset = $db->query("SELECT id, asset_name FROM $assets_table WHERE id=? AND deleted=0 LIMIT 1", array($ticket_info->asset_id))->getRow();
                if ($asset) {
                    ?>
                    <div class="list-group-item">
                        <span>
                            <i data-feather="hard-drive" class="icon-16 mr5"></i>
                            <?php echo modal_anchor(get_uri("clients/asset_details_modal_form"), ($asset->asset_name ? $asset->asset_name : ("Asset #" . $asset->id)), array("title" => "Asset details", "data-post-id" => $asset->id, "class" => "dark")); ?>
                        </span>
                    </div>
                    <?php
                }
            }
        }
        ?>

        <?php if ($ticket_info->merged_with_ticket_id) { ?>
            <div class="list-group-item">
                <span title="<?php echo app_lang("moved_to"); ?>"><i data-feather="git-merge" class="icon-16 mr5"></i> <?php echo anchor(get_uri("tickets/view/" . $ticket_info->merged_with_ticket_id), get_ticket_id($ticket_info->merged_with_ticket_id), array()); ?></span>
            </div>
        <?php } ?>

        <div class="list-group-item">
            <span><i data-feather="activity" class="icon-16 mr5"></i> Impact: <?php echo ucfirst((isset($ticket_info->impact) && $ticket_info->impact) ? $ticket_info->impact : "medium"); ?></span>
        </div>

        <div class="list-group-item">
            <span><i data-feather="zap" class="icon-16 mr5"></i> Urgency: <?php echo ucfirst((isset($ticket_info->urgency) && $ticket_info->urgency) ? $ticket_info->urgency : "medium"); ?></span>
        </div>

        <?php if (isset($ticket_info->triage_l1) && $ticket_info->triage_l1) { ?>
            <div class="list-group-item">
                <span><i data-feather="layers" class="icon-16 mr5"></i> Triage: <?php echo esc($ticket_info->triage_l1 . " / " . $ticket_info->triage_l2 . " / " . $ticket_info->triage_l3); ?></span>
            </div>
        <?php } ?>

        <?php if (isset($ticket_info->vendor_name) && $ticket_info->vendor_name) { ?>
            <div class="list-group-item">
                <span><i data-feather="briefcase" class="icon-16 mr5"></i> Vendor: <?php echo esc($ticket_info->vendor_name); ?></span>
            </div>
        <?php } ?>
        <?php if (isset($ticket_info->vendor_reference) && $ticket_info->vendor_reference) { ?>
            <div class="list-group-item">
                <span><i data-feather="hash" class="icon-16 mr5"></i> Vendor Ref: <?php echo esc($ticket_info->vendor_reference); ?></span>
            </div>
        <?php } ?>
        <?php if (isset($ticket_info->vendor_next_update_at) && $ticket_info->vendor_next_update_at) { ?>
            <div class="list-group-item">
                <span><i data-feather="calendar" class="icon-16 mr5"></i> Next Vendor Update: <?php echo format_to_datetime($ticket_info->vendor_next_update_at); ?></span>
            </div>
        <?php } ?>

        <?php if (in_array($ticket_info->status, $closed_statuses, true) && isset($ticket_info->close_code) && $ticket_info->close_code) { ?>
            <div class="list-group-item">
                <span><i data-feather="check-square" class="icon-16 mr5"></i> Close code: <?php echo esc(str_replace("_", " ", $ticket_info->close_code)); ?></span>
            </div>
        <?php } ?>

        <?php if (isset($ticket_info->triage_l1) && $ticket_info->triage_l1 === "Workforce Lifecycle") { ?>
            <?php if (isset($ticket_info->workflow_effective_at) && $ticket_info->workflow_effective_at) { ?>
                <div class="list-group-item">
                    <span><i data-feather="calendar" class="icon-16 mr5"></i> Effective: <?php echo format_to_datetime($ticket_info->workflow_effective_at); ?></span>
                </div>
            <?php } ?>
            <?php if (isset($ticket_info->workflow_manager) && $ticket_info->workflow_manager) { ?>
                <div class="list-group-item">
                    <span><i data-feather="user-check" class="icon-16 mr5"></i> Manager: <?php echo esc($ticket_info->workflow_manager); ?></span>
                </div>
            <?php } ?>
            <?php if (isset($ticket_info->workflow_department) && $ticket_info->workflow_department) { ?>
                <div class="list-group-item">
                    <span><i data-feather="map-pin" class="icon-16 mr5"></i> Department/Location: <?php echo esc($ticket_info->workflow_department); ?></span>
                </div>
            <?php } ?>
            <?php if (isset($ticket_info->workflow_role_pack) && $ticket_info->workflow_role_pack) { ?>
                <div class="list-group-item">
                    <span><i data-feather="shield" class="icon-16 mr5"></i> Role pack: <?php echo esc($ticket_info->workflow_role_pack); ?></span>
                </div>
            <?php } ?>
            <?php if (isset($ticket_info->workflow_asset_handover) && $ticket_info->workflow_asset_handover !== null && $ticket_info->workflow_asset_handover !== "") { ?>
                <div class="list-group-item">
                    <span><i data-feather="hard-drive" class="icon-16 mr5"></i> Asset handover: <?php echo ((string) $ticket_info->workflow_asset_handover === "1") ? "Yes" : "No"; ?></span>
                </div>
            <?php } ?>
        <?php } ?>

        <?php
        if (count($custom_fields_list)) {
            $fields = "";
            foreach ($custom_fields_list as $data) {
                if ($data->value) {
                    $fields .= "<div class='list-group-item'>$data->title: " . view("custom_fields/output_" . $data->field_type, array("value" => $data->value)) . "</div>";
                }
            }
            if ($fields) {
                echo $fields;
            }
        }
        ?>
    </ul>

    <?php
    // SLA Status section (staff only)
    if ($login_user->user_type === "staff" && (isset($ticket_info->sla_first_response_due) || isset($ticket_info->sla_resolution_due))) {
        $has_sla = ($ticket_info->sla_first_response_due || $ticket_info->sla_resolution_due);
        if ($has_sla) {
            $now_ts = time();

            // First response SLA
            $fr_status_html = "<span class='text-muted'>-</span>";
            if ($ticket_info->sla_first_response_due) {
                if ($ticket_info->sla_first_response_breached) {
                    $fr_status_html = "<span class='badge bg-danger'>" . app_lang('sla_breached') . "</span>";
                } else if ($ticket_info->first_response_at) {
                    $fr_status_html = "<span class='badge bg-success'>" . app_lang('sla_met') . "</span>";
                } else {
                    $due_ts = strtotime($ticket_info->sla_first_response_due);
                    if ($due_ts > $now_ts) {
                        $diff_mins = round(($due_ts - $now_ts) / 60);
                        if ($diff_mins < 60) {
                            $fr_status_html = "<span class='badge bg-warning'>" . app_lang('sla_due_in') . " " . $diff_mins . app_lang('minutes_abbr') . "</span>";
                        } else {
                            $diff_hours = round($diff_mins / 60, 1);
                            $fr_status_html = "<span class='badge bg-warning'>" . app_lang('sla_due_in') . " " . $diff_hours . app_lang('hours_abbr') . "</span>";
                        }
                    } else {
                        $fr_status_html = "<span class='badge bg-danger'>" . app_lang('sla_breached') . "</span>";
                    }
                }
            }

            // Resolution SLA
            $res_status_html = "<span class='text-muted'>-</span>";
            if ($ticket_info->sla_resolution_due) {
                if ($ticket_info->sla_resolution_breached) {
                    $res_status_html = "<span class='badge bg-danger'>" . app_lang('sla_breached') . "</span>";
                } else if (in_array($ticket_info->status, $closed_statuses, true)) {
                    $res_status_html = "<span class='badge bg-success'>" . app_lang('sla_met') . "</span>";
                } else {
                    $due_ts = strtotime($ticket_info->sla_resolution_due);
                    if ($due_ts > $now_ts) {
                        $diff_mins = round(($due_ts - $now_ts) / 60);
                        if ($diff_mins < 60) {
                            $res_status_html = "<span class='badge bg-warning'>" . app_lang('sla_due_in') . " " . $diff_mins . app_lang('minutes_abbr') . "</span>";
                        } else {
                            $diff_hours = round($diff_mins / 60, 1);
                            $res_status_html = "<span class='badge bg-warning'>" . app_lang('sla_due_in') . " " . $diff_hours . app_lang('hours_abbr') . "</span>";
                        }
                    } else {
                        $res_status_html = "<span class='badge bg-danger'>" . app_lang('sla_breached') . "</span>";
                    }
                }
            }
            ?>
            <div class="mt15 mb5"><strong><i data-feather="clock" class="icon-14 mr5"></i><?php echo app_lang('sla_status'); ?></strong></div>
            <ul class="list-group info-list">
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <span><?php echo app_lang('sla_first_response'); ?></span>
                    <?php echo $fr_status_html; ?>
                </li>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <span><?php echo app_lang('sla_resolution'); ?></span>
                    <?php echo $res_status_html; ?>
                </li>
            </ul>
        <?php }
    }
    ?>
</div>
