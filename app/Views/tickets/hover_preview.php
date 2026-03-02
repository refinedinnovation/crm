<?php
$status = $ticket->status ? strtoupper($ticket->status) : "-";
$priority = $ticket->priority ? strtoupper($ticket->priority) : "-";
$assigned_to = $ticket->assigned_to_user ? $ticket->assigned_to_user : "Unassigned";
$requested_by = $ticket->requested_by_name ? $ticket->requested_by_name : ($ticket->creator_name ? $ticket->creator_name : "-");
$client_name = $ticket->company_name ? $ticket->company_name : ($ticket->creator_name ? $ticket->creator_name : "-");
?>
<div class="ticket-hover-preview-content">
    <div class="thp-head">
        <strong><?php echo get_ticket_id($ticket->id); ?></strong>
        <span class="thp-status"><?php echo $status; ?></span>
    </div>
    <div class="thp-title"><?php echo esc($ticket->title); ?></div>
    <div class="thp-row"><span class="k">Client</span><span class="v"><?php echo esc($client_name); ?></span></div>
    <div class="thp-row"><span class="k">Priority</span><span class="v"><?php echo esc($priority); ?></span></div>
    <div class="thp-row"><span class="k">Assigned</span><span class="v"><?php echo esc($assigned_to); ?></span></div>
    <div class="thp-row"><span class="k">Requester</span><span class="v"><?php echo esc($requested_by); ?></span></div>
    <div class="thp-row"><span class="k">Last activity</span><span class="v"><?php echo format_to_relative_time($ticket->last_activity_at, true, false, true); ?></span></div>
</div>
