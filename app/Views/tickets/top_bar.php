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

$ticket_status_class = "bg-info";
if ($ticket_info->status === "new" || $ticket_info->status === "client_replied") {
    $ticket_status_class = "bg-warning";
} else if ($ticket_info->status === "open") {
    $ticket_status_class = "bg-danger";
} else if (in_array($ticket_info->status, $closed_statuses, true)) {
    $ticket_status_class = "bg-success";
}

if ($ticket_info->status === "client_replied" && $login_user->user_type === "client") {
    $ticket_info->status = "open"; //don't show client_replied status to client
}

$status_label = app_lang($ticket_info->status);
if ($status_label === "default_lang." . $ticket_info->status || $status_label === "custom_lang." . $ticket_info->status) {
    $status_label = ucwords(str_replace("_", " ", $ticket_info->status));
}
$status_badge = "<span class='badge rounded-pill large " . $ticket_status_class . "'>" . $status_label . "</span>";

$priority_classes = array('low' => 'bg-secondary', 'medium' => 'bg-info', 'high' => 'bg-warning', 'urgent' => 'bg-danger');
$priority_val = isset($ticket_info->priority) && $ticket_info->priority ? $ticket_info->priority : 'medium';
$priority_class = isset($priority_classes[$priority_val]) ? $priority_classes[$priority_val] : 'bg-info';
$priority_badge = "<span class='badge rounded-pill large $priority_class'>" . app_lang($priority_val) . "</span>";

$requester_label = $ticket_info->requested_by_name ? $ticket_info->requested_by_name : ($ticket_info->creator_name ? $ticket_info->creator_name : app_lang("unknown"));
$created_label = format_to_datetime($ticket_info->created_at);
$time_summary = isset($ticket_time_summary) ? $ticket_time_summary : array("total_seconds" => 0, "running" => false, "running_user_id" => 0, "running_started_at" => null);
$hours = round(((int) get_array_value($time_summary, "total_seconds")) / 3600, 2);
?>

<div class="ticket-header card mb20">
    <div class="card-body">
        <div class="ticket-header-main d-flex justify-content-between align-items-start gap-3">
            <div class="ticket-header-title">
                <div class="ticket-id-line"><?php echo get_ticket_id($ticket_info->id); ?></div>
                <h1 class="ticket-title mb5"><?php echo esc($ticket_info->title); ?></h1>
                <div class="ticket-meta-line">
                    <span><i data-feather="user" class="icon-14"></i> <?php echo esc($requester_label); ?></span>
                    <span class="ticket-meta-divider">|</span>
                    <span><i data-feather="calendar" class="icon-14"></i> <?php echo $created_label; ?></span>
                    <?php if ($ticket_info->ticket_type) { ?>
                        <span class="ticket-meta-divider">|</span>
                        <span><i data-feather="tag" class="icon-14"></i> <?php echo esc($ticket_info->ticket_type); ?></span>
                    <?php } ?>
                </div>
            </div>

            <?php if ($can_edit_ticket) { ?>
                <div class="ticket-header-actions d-flex flex-wrap justify-content-end gap-2">
                    <?php echo modal_anchor(get_uri("tickets/modal_form"), "<i data-feather='edit-2' class='icon-16'></i> " . app_lang('edit'), array("title" => app_lang('ticket'), "data-post-view" => "details", "data-post-id" => $ticket_info->id, "class" => "btn btn-default")); ?>

                    <?php if ($ticket_info->assigned_to === "0" && $login_user->user_type === "staff") { ?>
                        <?php echo ajax_anchor(get_uri("tickets/assign_to_me/$ticket_info->id"), "<i data-feather='user-check' class='icon-16'></i> " . app_lang('pick_up'), array("class" => "btn btn-default", "title" => app_lang('assign_myself_in_this_ticket'), "data-reload-on-success" => "1")); ?>
                    <?php } ?>

                    <?php if (in_array($ticket_info->status, $closed_statuses, true)) { ?>
                        <?php echo js_anchor("<i data-feather='rotate-ccw' class='icon-16'></i> " . app_lang('mark_as_open'), array("class" => "btn btn-danger spinning-btn js-ticket-open", "title" => app_lang('mark_as_open'), "data-ticket-id" => $ticket_info->id)); ?>
                    <?php } else { ?>
                        <?php echo js_anchor("<i data-feather='check-circle' class='icon-16'></i> " . app_lang('mark_as_closed'), array("class" => "btn btn-primary spinning-btn js-ticket-close", "title" => app_lang('mark_as_closed'), "data-ticket-id" => $ticket_info->id)); ?>
                    <?php } ?>

                    <?php echo js_anchor("<i data-feather='printer' class='icon-16'></i> " . app_lang('print'), array("class" => "btn btn-default", "onclick" => "window.print(); return false;")); ?>

                    <?php if ($login_user->user_type === "staff") { ?>
                        <div class="dropdown">
                            <button class="btn btn-default dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i data-feather="more-horizontal" class="icon-16"></i> <?php echo app_lang("actions"); ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><?php echo modal_anchor(get_uri("tickets/merge_ticket_modal_form"), "<i data-feather='git-merge' class='icon-16'></i> " . app_lang('merge'), array("title" => app_lang('merge'), "data-post-ticket_id" => $ticket_info->id, "class" => "dropdown-item")); ?></li>
                            </ul>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>

        <div class="ticket-header-chips mt15">
            <?php
            if ($can_edit_ticket) {
                echo js_anchor($status_badge, array(
                    'title' => "",
                    "class" => "ticket-chip-link",
                    "data-id" => $ticket_info->id,
                    "data-value" => $ticket_info->status,
                    "data-act" => "ticket-modifier",
                    "data-modifier-group" => "ticket_info",
                    "data-field" => "status",
                    "data-action-url" => get_uri("tickets/update_ticket_info/$ticket_info->id/status")
                ));
            } else {
                echo $status_badge;
            }

            if ($login_user->user_type === "staff") {
                if ($can_edit_ticket) {
                    $priority_options_json = json_encode(array(
                        array("id" => "low", "text" => app_lang("low")),
                        array("id" => "medium", "text" => app_lang("medium")),
                        array("id" => "high", "text" => app_lang("high")),
                        array("id" => "urgent", "text" => app_lang("urgent")),
                    ));
                    echo js_anchor($priority_badge, array(
                        'title' => app_lang('priority'),
                        "class" => "ticket-chip-link",
                        "data-id" => $ticket_info->id,
                        "data-value" => $priority_val,
                        "data-act" => "ticket-modifier",
                        "data-modifier-group" => "ticket_info",
                        "data-field" => "priority",
                        "data-dropdown-values" => $priority_options_json,
                        "data-action-url" => get_uri("tickets/update_ticket_info/$ticket_info->id/priority")
                    ));
                } else {
                    echo $priority_badge;
                }

                $labels = $can_edit_ticket ? "<span class='text-off'>" . app_lang("add") . " " . app_lang("label") . "</span>" : "";
                if (isset($ticket_labels) && $ticket_labels) {
                    $labels = $ticket_labels;
                }

                if ($can_edit_ticket) {
                    echo js_anchor($labels, array(
                        'title' => "",
                        "class" => "ticket-chip-link ticket-label-chip",
                        "data-id" => $ticket_info->id,
                        "data-value" => $ticket_info->labels,
                        "data-act" => "ticket-modifier",
                        "data-modifier-group" => "ticket_info",
                        "data-field" => "labels",
                        "data-multiple-tags" => "1",
                        "data-action-url" => get_uri("tickets/update_ticket_info/$ticket_info->id/labels")
                    ));
                } else {
                    echo $labels;
                }

                $image_url = get_avatar($ticket_info->assigned_to_avatar);
                $assignee_label = $ticket_info->assigned_to_user ? "<span class='avatar avatar-xxs mr5'><img id='ticket-assigned-to-avatar' src='$image_url' alt='...'></span>" . "<span>" . esc($ticket_info->assigned_to_user) . "</span>" : "<span class='text-off'>" . app_lang("add") . " " . app_lang("assignee") . "</span>";

                if ($can_edit_ticket) {
                    echo js_anchor($assignee_label, array(
                        'title' => "",
                        "class" => "ticket-chip-link ticket-assigned-to",
                        "data-id" => $ticket_info->id,
                        "data-value" => $ticket_info->assigned_to,
                        "data-act" => "ticket-modifier",
                        "data-modifier-group" => "ticket_info",
                        "data-field" => "assigned_to",
                        "data-action-url" => get_uri("tickets/update_ticket_info/$ticket_info->id/assigned_to")
                    ));
                } else {
                    echo $assignee_label;
                }
            }

            $last_activity_at = format_since_then($ticket_info->last_activity_at, false);
            echo "<span class='ticket-time-chip' title='" . format_to_datetime($ticket_info->last_activity_at) . "'><i data-feather='clock' class='icon-14'></i> " . $last_activity_at . "</span>";
            echo "<span class='ticket-time-chip' title='Total logged hours'><i data-feather='activity' class='icon-14'></i> " . $hours . "h</span>";
            if (isset($ticket_info->vendor_name) && $ticket_info->vendor_name) {
                echo "<span class='ticket-time-chip'><i data-feather='briefcase' class='icon-14'></i> " . esc($ticket_info->vendor_name) . "</span>";
            }
            ?>
        </div>
    </div>
</div>
