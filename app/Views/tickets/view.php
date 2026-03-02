<?php
$user_id = $login_user->id;
?>

<div class="ticket-top-button clearfix">
    <?php
    echo view("includes/back_button", array("button_url" => "", "button_text" => app_lang("tickets"), "extra_class" => "float-start dark"));

    echo "<a href='javascript:;' class='ticket-reply-button dark d-sm-none pe-auto'><i data-feather='corner-up-left' class='icon-22 mr5 pe-auto'></i> " . app_lang('reply') . "</a>";
    ?>
</div>

<div class="page-content ticket-details-view xs-full-width clearfix hide-under-modal">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div id="ticket-details-top-bar"><?php echo view("tickets/top_bar"); ?></div>
                <?php echo view("tickets/details"); ?>
            </div>
        </div>
    </div>
</div>

<?php echo view("tickets/bottom_menu_bar"); ?>

<textarea id="signature-text" class="hide"><?php echo get_setting('user_' . $user_id . '_signature'); ?></textarea>
<style type="text/css">
    #mobile-bottom-menu {
        pointer-events: auto;
        will-change: transform;
        -webkit-transform: translate3d(0, 0, 0);
        touch-action: manipulation;
        overscroll-behavior: contain;
    }

    .ticket-details-view .ticket-header .card-body {
        padding: 14px 16px;
    }

    .ticket-details-view .ticket-id-line {
        font-size: 12px;
        font-weight: 700;
        letter-spacing: .04em;
        text-transform: uppercase;
        color: #5e6e82;
        margin-bottom: 2px;
    }

    .ticket-details-view .ticket-title {
        font-size: 30px;
        line-height: 1.15;
        margin: 0;
        color: #1f2d3d;
    }

    .ticket-details-view .ticket-header-main {
        gap: 10px;
    }

    .ticket-details-view .ticket-meta-line {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        color: #5e6e82;
        font-size: 12px;
        margin-top: 4px;
    }

    .ticket-details-view .ticket-meta-line .icon-14 {
        width: 13px;
        height: 13px;
        margin-right: 3px;
    }

    .ticket-details-view .ticket-meta-divider {
        color: #a5b2c2;
    }

    .ticket-details-view .ticket-header-actions .btn {
        border-radius: 8px;
        font-weight: 600;
        padding: 6px 10px;
        font-size: 13px;
        line-height: 1.2;
    }

    .ticket-details-view .ticket-header-actions .btn .icon-16 {
        width: 14px;
        height: 14px;
    }

    .ticket-details-view .ticket-header-actions {
        gap: 6px !important;
    }

    .ticket-details-view .ticket-header-chips {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }

    .ticket-details-view .ticket-chip-link,
    .ticket-details-view .ticket-time-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: 1px solid #dce3ee;
        border-radius: 999px;
        padding: 3px 9px;
        background: #f8fafc;
        font-size: 12px;
        line-height: 1.3;
    }

    .ticket-details-view .ticket-chip-link .badge {
        margin: 0;
    }

    .ticket-details-view .ticket-label-chip .badge {
        margin-right: 4px;
    }

    .ticket-details-view .ticket-workspace-tabs-card .card-body {
        padding: 0;
    }

    .ticket-details-view .ticket-workspace-tabs {
        display: flex;
        align-items: center;
        flex-wrap: nowrap;
        gap: 6px;
        padding: 6px 8px;
        overflow-x: auto;
        white-space: nowrap;
    }

    .ticket-details-view .ticket-tab-link {
        display: inline-flex;
        align-items: center;
        flex: 0 0 auto;
        gap: 5px;
        color: #55657a;
        padding: 7px 10px;
        border-radius: 8px;
        font-weight: 600;
        font-size: 13px;
    }

    .ticket-details-view .ticket-tab-link.active {
        color: #0d6efd;
        background: #eaf2ff;
    }

    .ticket-details-view .ticket-workspace-grid {
        gap: 12px;
        align-items: flex-start;
    }

    .ticket-details-view .ticket-main-column {
        min-width: 0;
    }

    .ticket-details-view .ticket-side-column {
        width: 360px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .ticket-details-view .ticket-workspace-panel {
        display: none;
    }

    .ticket-details-view .ticket-workspace-panel.is-active {
        display: block;
    }

    .ticket-details-view .ticket-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .ticket-details-view .ticket-details-layout {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .ticket-details-view .ticket-details-block {
        border: 1px solid #e7edf6;
        border-radius: 10px;
        background: #fbfdff;
        padding: 12px;
    }

    .ticket-details-view .ticket-details-block-wide {
        grid-column: 1 / -1;
    }

    .ticket-details-view .ticket-details-block-title {
        font-size: 11px;
        font-weight: 700;
        color: #6d7e92;
        text-transform: uppercase;
        letter-spacing: .05em;
        margin-bottom: 9px;
    }

    .ticket-details-view .ticket-kv-list {
        display: grid;
        gap: 8px;
    }

    .ticket-details-view .ticket-kv-item {
        display: grid;
        grid-template-columns: 130px 1fr;
        gap: 8px;
        align-items: baseline;
        border-bottom: 1px dashed #e5ecf5;
        padding-bottom: 7px;
    }

    .ticket-details-view .ticket-kv-item:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }

    .ticket-details-view .ticket-kv-label {
        font-size: 12px;
        color: #6d7e92;
        font-weight: 600;
    }

    .ticket-details-view .ticket-kv-value {
        font-size: 14px;
        color: #1f2d3d;
        line-height: 1.3;
    }

    .ticket-details-view .ticket-pill {
        display: inline-block;
        padding: 2px 9px;
        border-radius: 999px;
        border: 1px solid #dce5f2;
        background: #f5f8fd;
        font-size: 12px;
        font-weight: 600;
    }

    .ticket-details-view .ticket-triage-path {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        font-size: 14px;
        color: #2f3f52;
    }

    .ticket-details-view .ticket-triage-path .icon-14 {
        width: 13px;
        height: 13px;
        color: #8da0b7;
    }

    .ticket-details-view .ticket-detail-item {
        border: 1px solid #e8edf5;
        border-radius: 8px;
        padding: 10px;
        background: #fbfcfe;
    }

    .ticket-details-view .ticket-detail-item-wide {
        grid-column: 1 / -1;
    }

    .ticket-details-view .ticket-detail-label {
        font-size: 11px;
        font-weight: 700;
        color: #6f7f92;
        text-transform: uppercase;
        letter-spacing: .03em;
        margin-bottom: 4px;
    }

    .ticket-details-view .ticket-detail-value {
        font-size: 14px;
        color: #1f2d3d;
        line-height: 1.35;
        word-break: break-word;
    }

    .ticket-details-view .ticket-conversation-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 8px;
        border-bottom: 1px solid #e4e9f1;
        padding-bottom: 8px;
    }

    .ticket-details-view .ticket-conversation-title {
        font-size: 24px;
        font-weight: 700;
        color: #1f2d3d;
        line-height: 1.15;
    }

    .ticket-details-view .ticket-conversation-filters {
        display: flex;
        align-items: center;
        gap: 14px;
        font-size: 12px;
        color: #5e6e82;
    }

    .ticket-details-view .ticket-filter-option {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        margin: 0;
    }

    .ticket-details-view .ticket-comment-type-badge {
        margin-left: 6px;
        background: #edf2f7;
        border-radius: 999px;
        padding: 2px 6px;
        font-size: 10px;
        font-weight: 600;
        color: #506074;
    }

    .ticket-details-view .ticket-comments-section .comment-container {
        border-radius: 10px;
        border: 1px solid #e9edf4;
        padding: 0 !important;
    }

    .ticket-details-view .ticket-comments-section #ticket-comments-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .ticket-details-view .ticket-comments-section #ticket-comments-list .ticket-comment-item {
        margin-bottom: 0 !important;
    }

    .ticket-details-view .ticket-comments-section .ticket-comment-item.ticket-comment-staff {
        background: #ffffff;
        border-color: #e6edf6;
    }

    .ticket-details-view .ticket-comments-section .ticket-comment-item.ticket-comment-requester {
        background: #fff8dc;
        border-color: #f2e6ad;
    }

    .ticket-details-view .ticket-comments-section .ticket-comment-item.ticket-comment-note {
        background: #eef4ff;
        border-color: #cdddf9;
    }

    .ticket-details-view .ticket-comments-section .ticket-comment-item.ticket-comment-system {
        background: #f5f7fb;
        border-color: #dce4ef;
    }

    .ticket-details-view .ticket-comments-section .ticket-comment-row {
        align-items: flex-start;
        gap: 0;
    }

    .ticket-details-view .ticket-comments-section .ticket-comment-avatar-col {
        width: 52px;
        min-width: 52px;
        padding: 12px 0 12px 12px;
    }

    .ticket-details-view .ticket-comments-section .ticket-comment-content {
        padding: 12px 14px 12px 6px;
    }

    .ticket-details-view .ticket-comments-section .ticket-comment-header {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 6px;
    }

    .ticket-details-view .ticket-comments-section .ticket-comment-header .strong {
        font-size: 16px;
        font-weight: 700;
        line-height: 1.2;
    }

    .ticket-details-view .ticket-comments-section .ticket-comment-time {
        font-size: 13px;
    }

    .ticket-details-view .ticket-comments-section .ticket-comment-body {
        margin: 0 0 6px;
        font-size: 15px;
        line-height: 1.45;
        color: #2d3f54;
    }

    .ticket-details-view .ticket-role-avatar {
        width: 36px;
        height: 36px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #cfd9e6;
        background: #f6f9ff;
        color: #4f6b8d;
    }

    .ticket-details-view .ticket-comment-avatar-image.avatar-sm {
        width: 36px;
        height: 36px;
    }

    .ticket-details-view .ticket-role-badge {
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        border: 1px solid #d2dceb;
        padding: 2px 8px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .02em;
        line-height: 1.2;
    }

    .ticket-details-view .ticket-source-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        border-radius: 999px;
        border: 1px solid #d6deea;
        background: #f6f8fc;
        color: #55697f;
        padding: 2px 7px;
        font-size: 11px;
        font-weight: 600;
        line-height: 1.2;
    }

    .ticket-details-view .ticket-role-engineer {
        background: #eef5ff;
        border-color: #cfe0fb;
        color: #25538a;
    }

    .ticket-details-view .ticket-role-admin {
        background: #e9f1ff;
        border-color: #c7d8fb;
        color: #1d3f70;
    }

    .ticket-details-view .ticket-role-requester {
        background: #fff2c2;
        border-color: #efd68f;
        color: #6e4f07;
    }

    .ticket-details-view .ticket-role-note {
        background: #e8efff;
        border-color: #c6d5ff;
        color: #314f8a;
    }

    .ticket-details-view .ticket-role-system {
        background: #edf1f7;
        border-color: #d6dee9;
        color: #4e5f77;
    }

    .ticket-details-view .ticket-comments-section .note-editor.note-frame .note-editing-area .note-editable {
        min-height: 135px;
    }

    .ticket-details-view .ticket-comments-section #comment-form-container > .p15.d-flex {
        padding: 12px !important;
    }

    .ticket-details-view .ticket-comments-section #comment-form-container .avatar.avatar-xs {
        width: 36px;
        height: 36px;
        margin-right: 12px !important;
    }

    .ticket-details-view #comment-attachment-type {
        width: 145px;
        min-width: 145px;
        height: 36px;
        border-radius: 999px;
    }

    .ticket-details-view .ticket-properties-header {
        background: #f8fafd;
    }

    .ticket-details-view .ticket-property-list .list-group-item {
        padding: 8px 10px;
        font-size: 13px;
        line-height: 1.35;
    }

    .ticket-details-view .card-header {
        padding: 10px 12px;
    }

    .ticket-details-view .card-body {
        padding: 12px;
    }

    .ticket-details-view .ticket-side-column {
        gap: 14px;
    }

    .ticket-details-view .ticket-side-column .card {
        border-radius: 12px;
        overflow: hidden;
        border-color: #e3e9f2;
    }

    .ticket-details-view #ticket-details-ticket-info .card-header {
        padding: 14px 14px;
    }

    .ticket-details-view #ticket-details-ticket-info .ticket-properties-body {
        padding: 14px;
    }

    .ticket-details-view #ticket-details-ticket-info .support-type-label {
        margin-bottom: 12px;
    }

    .ticket-details-view #ticket-details-ticket-info #ticket-time-widget {
        margin-top: 8px;
        margin-bottom: 14px !important;
        padding: 12px !important;
        border-radius: 10px;
        border-color: #e2eaf5 !important;
        background: #f8fbff;
    }

    .ticket-details-view #ticket-details-ticket-info #ticket-time-display {
        line-height: 1.1;
    }

    .ticket-details-view #ticket-details-ticket-info .ticket-property-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .ticket-details-view #ticket-details-ticket-info .ticket-property-list .list-group-item {
        border: 1px solid #e6ebf3;
        border-radius: 8px;
        padding: 10px 12px;
        margin: 0;
    }

    .ticket-details-view #ticket-details-ticket-info .box {
        border: 1px solid #e6ebf3;
        border-radius: 10px;
        overflow: hidden;
        margin-bottom: 12px !important;
    }

    .ticket-details-view .ticket-comments-section .card-footer {
        padding: 8px 10px;
    }

    .ticket-details-view .ticket-header-actions .btn-default {
        border: 1px solid #d8e1ed;
        background: #fff;
    }

    .ticket-details-view .empty-ticket-panel .card-body .icon-24 {
        width: 24px;
        height: 24px;
    }

    @media (max-width: 1199px) {
        .ticket-details-view .ticket-title {
            font-size: 24px;
        }

        .ticket-details-view .ticket-conversation-title {
            font-size: 20px;
        }
    }

    @media (max-width: 991px) {
        .ticket-details-view .ticket-side-column {
            width: 100%;
        }

        .ticket-details-view .ticket-workspace-grid {
            flex-direction: column;
        }

        .ticket-details-view .ticket-grid-2 {
            grid-template-columns: 1fr;
        }

        .ticket-details-view .ticket-details-layout {
            grid-template-columns: 1fr;
        }

        .ticket-details-view .ticket-kv-item {
            grid-template-columns: 1fr;
            gap: 3px;
        }
    }
</style>
<script type="text/javascript">
    $(document).ready(function() {

        function activateTicketPanel(panelName) {
            var $tabs = $(".ticket-tab-link");
            var $panels = $(".ticket-workspace-panel");
            $tabs.removeClass("active");
            $tabs.filter("[data-ticket-panel='" + panelName + "']").addClass("active");
            $panels.removeClass("is-active");
            $("#ticket-workspace-panel-" + panelName).addClass("is-active");

            if (panelName === "tasks" && $("#ticket-details-page-task-table").length && $("#ticket-details-page-task-table").DataTable) {
                try {
                    $("#ticket-details-page-task-table").DataTable().columns.adjust().responsive.recalc();
                } catch (e) {
                    // Ignore if table isn't fully initialized yet.
                }
            }
        }

        function applyTicketCommentFilters() {
            var enabled = {};
            $(".ticket-comment-filter").each(function() {
                enabled[$(this).data("filter-type")] = $(this).is(":checked");
            });

            $(".ticket-comment-item").each(function() {
                var type = $(this).data("comment-type");
                var visible = enabled[type] !== false;
                $(this).toggleClass("hide", !visible);
            });
        }

        appContentBuilder.init("<?php echo get_uri('tickets/view/' . $ticket_info->id); ?>", {
            id: "ticket-details-page-builder",
            data: {
                view_type: "ticket_meta"
            },
            reloadHooks: [{
                    type: "app_form",
                    id: "ticket-form"
                },
                {
                    type: "app_form",
                    id: "comment-form"
                },
                {
                    type: "ajax_request",
                    group: "ticket_status"
                },
                {
                    type: "app_modifier",
                    group: "ticket_info"
                },
                {
                    type: "app_table_row_update",
                    tableId: "ticket-table"
                }
            ],
            reload: function(bind, result) {
                bind("#ticket-details-top-bar", result.top_bar);
                bind("#ticket-details-ticket-info", result.ticket_info);
                bind("#ticket-details-client-info", result.client_info);
                feather.replace();
            }
        });

        function refreshTicketMetaPanels() {
            appAjaxRequest({
                url: "<?php echo get_uri('tickets/view/' . $ticket_info->id); ?>",
                type: "post",
                dataType: "json",
                data: {view_type: "ticket_meta"},
                success: function(result) {
                    if (!result || !result.success) {
                        return;
                    }
                    $("#ticket-details-top-bar").html(result.top_bar);
                    $("#ticket-details-ticket-info").html(result.ticket_info);
                    $("#ticket-details-client-info").html(result.client_info);
                    feather.replace();
                    initTicketDigitalClock();
                }
            });
        }

        function formatHms(totalSeconds) {
            var seconds = Math.max(0, parseInt(totalSeconds, 10) || 0);
            var h = Math.floor(seconds / 3600);
            var m = Math.floor((seconds % 3600) / 60);
            var s = seconds % 60;
            return (h < 10 ? "0" + h : "" + h) + ":" + (m < 10 ? "0" + m : "" + m) + ":" + (s < 10 ? "0" + s : "" + s);
        }

        var ticketClockInterval = null;
        function initTicketDigitalClock() {
            if (ticketClockInterval) {
                clearInterval(ticketClockInterval);
            }

            var $widget = $("#ticket-time-widget");
            if (!$widget.length) {
                return;
            }

            var renderClock = function() {
                var baseSeconds = parseInt($widget.attr("data-total-seconds"), 10) || 0;
                var isRunning = (parseInt($widget.attr("data-running"), 10) || 0) === 1;
                var startedTs = parseInt($widget.attr("data-running-started-ts"), 10) || 0;
                var currentSeconds = baseSeconds;
                if (isRunning && startedTs > 0) {
                    var nowTs = Math.floor(Date.now() / 1000);
                    currentSeconds = baseSeconds + Math.max(0, nowTs - startedTs);
                }
                $("#ticket-time-display").text(formatHms(currentSeconds));
            };

            renderClock();
            ticketClockInterval = setInterval(renderClock, 1000);
        }

        function reloadTicketChecklistsPanel() {
            appAjaxRequest({
                url: "<?php echo get_uri('tickets/ticket_checklists_panel/' . $ticket_info->id); ?>",
                type: "post",
                dataType: "html",
                success: function(html) {
                    $("#ticket-checklists-panel").html(html);
                    feather.replace();
                }
            });
        }

        function reloadTicketApprovalsPanel() {
            appAjaxRequest({
                url: "<?php echo get_uri('tickets/approvals_panel/' . $ticket_info->id); ?>",
                type: "post",
                dataType: "html",
                success: function(html) {
                    $("#ticket-approvals-panel").html(html);
                    feather.replace();
                    if ($("#approval-approver-id").length) {
                        $("#approval-approver-id").select2();
                    }
                }
            });
        }

        function getCloseCodeFromPrompt() {
            var options = "resolved, duplicate, not_reproducible, cancelled, request_completed, won_t_fix";
            var value = window.prompt("Enter close code (" + options + "):", "resolved");
            if (value === null) {
                return null;
            }
            value = $.trim(value).toLowerCase();
            var allowed = ["resolved", "duplicate", "not_reproducible", "cancelled", "request_completed", "won_t_fix"];
            if (allowed.indexOf(value) === -1) {
                appAlert.error("Invalid close code.");
                return false;
            }
            return value;
        }

        function getRequiredReasonFromPrompt(label) {
            var value = window.prompt(label, "");
            if (value === null) {
                return null;
            }
            value = $.trim(value);
            if (!value) {
                appAlert.error("Reason is required.");
                return false;
            }
            return value;
        }

        $("body").on("click", ".ticket-tab-link", function(e) {
            e.preventDefault();
            var panelName = $(this).attr("data-ticket-panel");
            if (panelName) {
                activateTicketPanel(panelName);
            }
        });

        $("body").on("change", ".ticket-comment-filter", function() {
            applyTicketCommentFilters();
        });

        $("body").on("click", ".js-ticket-timer-start", function(e) {
            e.preventDefault();
            var ticketId = $(this).attr("data-ticket-id");
            appAjaxRequest({
                url: "<?php echo get_uri('tickets/ticket_timer_start'); ?>/" + ticketId,
                type: "post",
                dataType: "json",
                success: function(result) {
                    if (result && result.success) {
                        appAlert.success(result.message || "Timer started.");
                        refreshTicketMetaPanels();
                    } else {
                        appAlert.error((result && result.message) ? result.message : "Unable to start timer.");
                    }
                }
            });
            return false;
        });

        $("body").on("click", ".js-ticket-timer-stop", function(e) {
            e.preventDefault();
            var ticketId = $(this).attr("data-ticket-id");
            appAjaxRequest({
                url: "<?php echo get_uri('tickets/ticket_timer_stop'); ?>/" + ticketId,
                type: "post",
                dataType: "json",
                success: function(result) {
                    if (result && result.success) {
                        appAlert.success(result.message || "Timer stopped.");
                        refreshTicketMetaPanels();
                    } else {
                        appAlert.error((result && result.message) ? result.message : "Unable to stop timer.");
                    }
                }
            });
            return false;
        });

        $("body").on("click", ".js-ticket-time-manual", function(e) {
            e.preventDefault();
            var ticketId = $(this).attr("data-ticket-id");
            var minutes = window.prompt("Enter minutes to log:", "30");
            if (minutes === null) {
                return false;
            }
            minutes = $.trim(minutes);
            if (!minutes || isNaN(minutes)) {
                appAlert.error("Please enter a valid number of minutes.");
                return false;
            }
            var note = window.prompt("Optional note for this time entry:", "");
            if (note === null) {
                note = "";
            }

            appAjaxRequest({
                url: "<?php echo get_uri('tickets/ticket_time_add_manual'); ?>/" + ticketId,
                type: "post",
                dataType: "json",
                data: {minutes: minutes, note: note},
                success: function(result) {
                    if (result && result.success) {
                        appAlert.success(result.message || "Manual time entry saved.");
                        refreshTicketMetaPanels();
                    } else {
                        appAlert.error((result && result.message) ? result.message : "Unable to save manual time entry.");
                    }
                }
            });
            return false;
        });

        $("body").on("click", "#ticket-add-template-checklist-btn", function() {
            var templateId = $("#ticket-checklist-template-select").val();
            if (!templateId) {
                appAlert.error("Select a checklist template.");
                return false;
            }

            appAjaxRequest({
                url: "<?php echo get_uri('tickets/add_ticket_checklist_template'); ?>",
                type: "post",
                dataType: "json",
                data: {
                    ticket_id: "<?php echo $ticket_info->id; ?>",
                    template_id: templateId
                },
                success: function(result) {
                    if (result && result.success) {
                        $("#ticket-checklists-panel").html(result.panel);
                        appAlert.success(result.message || "Checklist template applied.");
                        feather.replace();
                    } else {
                        appAlert.error((result && result.message) ? result.message : "Unable to apply checklist template.");
                    }
                }
            });
            return false;
        });

        $("body").on("click", "#ticket-add-custom-checklist-btn", function() {
            var title = $.trim($("#ticket-checklist-custom-title").val());
            if (!title) {
                appAlert.error("Checklist title is required.");
                return false;
            }

            appAjaxRequest({
                url: "<?php echo get_uri('tickets/add_ticket_checklist_item'); ?>",
                type: "post",
                dataType: "json",
                data: {
                    ticket_id: "<?php echo $ticket_info->id; ?>",
                    title: title,
                    is_required: $("#ticket-checklist-custom-required").is(":checked") ? 1 : 0
                },
                success: function(result) {
                    if (result && result.success) {
                        $("#ticket-checklists-panel").html(result.panel);
                        appAlert.success(result.message || "Checklist item added.");
                        feather.replace();
                    } else {
                        appAlert.error((result && result.message) ? result.message : "Unable to add checklist item.");
                    }
                }
            });
            return false;
        });

        $("body").on("click", ".ticket-checklist-toggle", function() {
            var id = $(this).attr("data-id");
            var value = $(this).attr("data-value");
            appAjaxRequest({
                url: "<?php echo get_uri('tickets/toggle_ticket_checklist_item'); ?>/" + id,
                type: "post",
                dataType: "json",
                data: {value: value},
                success: function(result) {
                    if (result && result.success) {
                        $("#ticket-checklists-panel").html(result.panel);
                        feather.replace();
                    } else {
                        appAlert.error((result && result.message) ? result.message : "Unable to update checklist.");
                    }
                }
            });
            return false;
        });

        $("body").on("click", ".ticket-checklist-delete", function() {
            var id = $(this).attr("data-id");
            appAjaxRequest({
                url: "<?php echo get_uri('tickets/delete_ticket_checklist_item'); ?>/" + id,
                type: "post",
                dataType: "json",
                success: function(result) {
                    if (result && result.success) {
                        $("#ticket-checklists-panel").html(result.panel);
                        appAlert.success(result.message || "Checklist item deleted.");
                        feather.replace();
                    } else {
                        appAlert.error((result && result.message) ? result.message : "Unable to delete checklist item.");
                    }
                }
            });
            return false;
        });

        activateTicketPanel("conversation");
        applyTicketCommentFilters();
        initTicketDigitalClock();

        var decending = "<?php echo $sort_as_decending; ?>";

        $("#comment-form").appForm({
            isModal: false,
            onSuccess: function(result) {

                if (decending) {
                    $(result.data).insertAfter("#comment-form-container");
                } else {
                    $(result.data).insertBefore("#comment-form-container");
                }
                feather.replace();

                applyTicketCommentFilters();

                appAlert.success(result.message, {
                    duration: 10000
                });

                if (result.validation_error) {
                    appAlert.error(result.message, {
                        duration: 10000
                    });
                }

                if (window.formDropzone) {
                    window.formDropzone['ticket-comment-dropzone'].removeAllFiles();
                }

                $("#send-ticket-status").val("");
                $("#send-close-code").val("");
                $("#send-status-reason").val("");
                $("#send-reopen-reason").val("");

                if (AppHelper.settings.enableRichTextEditor === "1") {
                    setTimeout(function() {
                        $("#description").val($("#signature-text").val());
                        initWYSIWYGEditor("#description");
                    }, 200);
                } else {
                    $("#description").val($("#signature-text").val() || "");
                }
                $("#comment-attachment-type").val("general");
            }
        });

        if (!$("#signature-text").val()) {
            $("#description").text() ? $("#description").text("\n" + $("#description").text()) : "";
            $("#description").focus();
        }

        if (AppHelper.settings.enableRichTextEditor === "1") {
            initWYSIWYGEditor("#description");
        }

        var $inputField = $("#description"),
            $lastFocused;


        $inputField.focus(function() {
            $lastFocused = document.activeElement;
        });

        function insertTemplate(text) {

            if (AppHelper.settings.enableRichTextEditor === "1") {
                insertHTMLintoWYSIWYGEditor($inputField, text);
            } else {
                if ($lastFocused === undefined) {
                    return;
                }

                var scrollPos = $lastFocused.scrollTop;
                var pos = 0;
                var browser = (($lastFocused.selectionStart || $lastFocused.selectionStart === "0") ? "ff" : (document.selection ? "ie" : false));

                if (browser === "ff") {
                    pos = $lastFocused.selectionStart;
                }

                var front = ($lastFocused.value).substring(0, pos);
                var back = ($lastFocused.value).substring(pos, $lastFocused.value.length);
                $lastFocused.value = front + text + back;
                pos = pos + text.length;

                $lastFocused.scrollTop = scrollPos;
            }

            //close the modal
            $("#close-template-modal-btn").trigger("click");
        }

        // Common function for inserting template
        function insertTemplateIntoEditor(template) {
            if (AppHelper.settings.enableRichTextEditor !== "1") {
                //insert only text when rich editor isn't enabled
                template = $("<div>").html(template).text();
            }

            if ($lastFocused === undefined) {
                if (AppHelper.settings.enableRichTextEditor === "1") {
                    insertTemplate(template);
                } else {
                    $("#description").text(template);
                }
            } else {
                insertTemplate(template);
            }

            // Close modal if exists
            $("#close-template-modal-btn").trigger("click");
        }

        // When clicking on the ticket template table row
        $("body").on("click", "#ticket-template-table tr", function() {
            var template = $(this).find(".js-description").html();
            insertTemplateIntoEditor(template);
        });

        $("body").on("click", ".insert-into-editor-button", function() {
            var template = $(this).closest(".ticket-comment-container").find("#ticket-comment-description").val();
            insertTemplateIntoEditor(template);
        });

        //set value 1, when click save as button
        $("#save-as-note-button").click(function() {
            $("#is-note").val('1');
            $("#send-ticket-status").val("");
            $("#send-close-code").val("");
            $("#send-status-reason").val("");
            $("#send-reopen-reason").val("");
            $(this).trigger("submit");
            setTimeout(function() {
                $("#is-note").val('0');
            }, 300);
        });

        //set value 0, when click post comment button
        $("#save-ticket-comment-button").click(function() {
            $("#is-note").val('0');
            $("#send-ticket-status").val("");
            $("#send-close-code").val("");
            $("#send-status-reason").val("");
            $("#send-reopen-reason").val("");
        });

        $("body").on("click", ".send-with-status-option", function(e) {
            e.preventDefault();
            $("#is-note").val('0');

            var statusValue = $(this).attr("data-send-status") || "";
            var isClosed = $(this).attr("data-is-closed") === "1";
            var requiresReason = $(this).attr("data-requires-reason") === "1";
            var closeCode = "";
            var statusReason = "";
            var reopenReason = "";
            var isCurrentClosed = $("#ticket-current-is-closed").val() === "1";

            if (isClosed) {
                var promptValue = getCloseCodeFromPrompt();
                if (promptValue === null || promptValue === false) {
                    return false;
                }
                closeCode = promptValue;
            }

            if (requiresReason) {
                var reasonPromptValue = getRequiredReasonFromPrompt("Enter reason for this status change:");
                if (reasonPromptValue === null || reasonPromptValue === false) {
                    return false;
                }
                statusReason = reasonPromptValue;
            }

            if (isCurrentClosed && statusValue === "open") {
                var reopenPromptValue = getRequiredReasonFromPrompt("Enter reopen reason:");
                if (reopenPromptValue === null || reopenPromptValue === false) {
                    return false;
                }
                reopenReason = reopenPromptValue;
            }

            $("#send-ticket-status").val(statusValue);
            $("#send-close-code").val(closeCode);
            $("#send-status-reason").val(statusReason);
            $("#send-reopen-reason").val(reopenReason);
            $("#comment-form").submit();
        });

        $("body").on("click", "#ticket-request-approval-btn", function(e) {
            e.preventDefault();
            var ticketId = $(this).attr("data-ticket-id");
            var approverId = $("#approval-approver-id").val();
            if (!approverId) {
                appAlert.error("Select an approver.");
                return false;
            }
            appAjaxRequest({
                url: "<?php echo get_uri('tickets/request_approval'); ?>/" + ticketId,
                type: "post",
                dataType: "json",
                data: {
                    approver_id: approverId,
                    request_note: $("#approval-request-note").val()
                },
                success: function(result) {
                    if (result && result.success) {
                        appAlert.success(result.message || "Approval requested.");
                        if (result.panel) {
                            $("#ticket-approvals-panel").html(result.panel);
                            feather.replace();
                            if ($("#approval-approver-id").length) {
                                $("#approval-approver-id").select2();
                            }
                        } else {
                            reloadTicketApprovalsPanel();
                        }
                    } else {
                        appAlert.error((result && result.message) ? result.message : "Unable to request approval.");
                    }
                }
            });
            return false;
        });

        $("body").on("click", ".js-ticket-approve, .js-ticket-reject", function(e) {
            e.preventDefault();
            var approvalId = $(this).attr("data-approval-id");
            var isApprove = $(this).hasClass("js-ticket-approve");
            var decision = isApprove ? "approved" : "rejected";
            var note = window.prompt("Decision note (optional):", "");
            if (note === null) {
                note = "";
            }
            appAjaxRequest({
                url: "<?php echo get_uri('tickets/decide_approval'); ?>/" + approvalId,
                type: "post",
                dataType: "json",
                data: {
                    decision: decision,
                    decision_note: $.trim(note)
                },
                success: function(result) {
                    if (result && result.success) {
                        appAlert.success(result.message || "Approval updated.");
                        if (result.panel) {
                            $("#ticket-approvals-panel").html(result.panel);
                            feather.replace();
                            if ($("#approval-approver-id").length) {
                                $("#approval-approver-id").select2();
                            }
                        } else {
                            reloadTicketApprovalsPanel();
                        }
                    } else {
                        appAlert.error((result && result.message) ? result.message : "Unable to update approval.");
                    }
                }
            });
            return false;
        });

        $('[data-bs-toggle="tooltip"]').tooltip();

        $(".pin-comment-button").click(function() {
            var comment_id = $(this).attr('data-pin-comment-id');
            var ticketId = "<?php echo $ticket_info->id; ?>";

            appLoader.show();
            appAjaxRequest({
                url: "<?php echo get_uri("tickets/pin_comment/"); ?>/" + comment_id + "/" + ticketId,
                type: 'POST',
                dataType: "json",
                success: function(result) {
                    if (result.success) {
                        $("#ticket-pinned-comments").find(".card-body").append(result.data);
                        appLoader.hide();
                    } else {
                        appAlert.error(result.message);
                    }

                    if (result.status) {
                        $("#pin-comment-button-" + comment_id).addClass("hide");
                        $("#unpin-comment-button-" + comment_id).removeClass("hide");
                        $("#ticket-pinned-comments").removeClass("hide");
                    }
                }
            });
        });

        $(".unpin-comment-button").click(function() {
            var comment_id = $(this).attr('data-pin-comment-id');
            $("#pin-comment-button-" + comment_id).removeClass("hide");
            $("#unpin-comment-button-" + comment_id).addClass("hide");
        });

        //remove comment link from url
        var commentHash = window.location.hash;
        if (commentHash.indexOf('#ticket-comment') > -1) {
            history.replaceState("", "", window.location.pathname);
        }

        function highlightSpecificComment(commentId) {
            $(".comment-highlight-section").removeClass("comment-highlight");
            var $comment = $("#ticket-comment-" + commentId);
            $comment.addClass("comment-highlight");

            if (isMobile()) {
                // For mobile, manually scroll to the element with offset
                $('html, body').animate({
                    scrollTop: $comment.offset().top - 70
                }, 200);
            } else {
                // Default behavior for desktop
                window.location.hash = "";
                window.location.hash = "#ticket-comment-" + commentId;
            }
        }

        $(".pinned-comment-highlight-link").click(function(e) {
            var comment_id = $(this).attr('data-original-comment-link-id');
            highlightSpecificComment(comment_id);
        });

        // In mobile view, when navigate back button is clicked, slide out the details page to the right
        $(".navigate-back").on("click", function(event) {
            event.stopPropagation();
            event.preventDefault();

            var ticketListSection = $(".tickets-list-section"),
                compactDetailsPage = $("#compact-details-page"),
                ticketBottomMenu = $("#ticket-bottom-menu"),
                mobileBottomMenu = $("#mobile-bottom-menu");

            if (!ticketListSection.length) {
                window.location.href = "<?php echo get_uri('tickets/index'); ?>"
            }
            if (!compactDetailsPage.length) {
                return;
            }

            // Slide out the details page to the right
            compactDetailsPage.removeClass("slide-in-right").addClass("slide-out-right");
            ticketBottomMenu.removeClass("slide-in-right").addClass("slide-out-right");

            setTimeout(function() {
                compactDetailsPage.addClass("hide");
                ticketBottomMenu.addClass("hide");
            }, 50);

            // After animation completes, show the list 
            setTimeout(function() {
                ticketListSection.removeClass("hide").removeClass("slide-out-left").addClass("slide-in-left");
                mobileBottomMenu.removeClass("slide-out-left").addClass("in-out-left");
                $(".navbar").removeClass("hide");
                $(".navbar-custom").removeClass("hide");

                compactDetailsPage.addClass("hide").removeClass("slide-out-right");
                ticketBottomMenu.addClass("hide").removeClass("slide-out-right");

                window.scrollTo({
                    top: window.lastScrollPosition,
                    behavior: "instant" // default, instant scroll with no animation
                });

            }, 250);
        });

        <?php if ($can_edit_ticket) { ?>

            $('body').on('click', '[data-act=ticket-modifier]', function(e) {
                $(this).appModifier({
                    dropdownData: {
                        labels: <?php echo json_encode($label_suggestions); ?>,
                        assigned_to: <?php echo json_encode($assign_to_dropdown); ?>,
                        cc_contacts_and_emails: <?php echo json_encode($cc_contacts_dropdown); ?>,
                        status: <?php echo json_encode($status_dropdown); ?>
                    }
                });

                return false;
            });

            $('body').on('click', '.js-ticket-close', function(e) {
                e.preventDefault();
                var ticketId = $(this).attr("data-ticket-id");
                if (!ticketId) {
                    return false;
                }

                var closeCode = getCloseCodeFromPrompt();
                if (closeCode === null || closeCode === false) {
                    return false;
                }

                appAjaxRequest({
                    url: "<?php echo get_uri('tickets/save_ticket_status'); ?>/" + ticketId + "/closed",
                    type: "post",
                    dataType: "json",
                    data: {close_code: closeCode},
                    success: function(result) {
                        if (result && result.success) {
                            appAlert.success(result.message || "Ticket closed.");
                            location.reload();
                        } else {
                            appAlert.error((result && result.message) ? result.message : "Unable to close ticket.");
                        }
                    }
                });
                return false;
            });

            $('body').on('click', '.js-ticket-open', function(e) {
                e.preventDefault();
                var ticketId = $(this).attr("data-ticket-id");
                if (!ticketId) {
                    return false;
                }
                var reopenReason = getRequiredReasonFromPrompt("Enter reopen reason:");
                if (reopenReason === null || reopenReason === false) {
                    return false;
                }
                appAjaxRequest({
                    url: "<?php echo get_uri('tickets/save_ticket_status'); ?>/" + ticketId + "/open",
                    type: "post",
                    dataType: "json",
                    data: {reopen_reason: reopenReason},
                    success: function(result) {
                        if (result && result.success) {
                            appAlert.success(result.message || "Ticket reopened.");
                            location.reload();
                        } else {
                            appAlert.error((result && result.message) ? result.message : "Unable to reopen ticket.");
                        }
                    }
                });
                return false;
            });

        <?php } ?>

        var ticketTopButton = $(".ticket-top-button");
        var initialOffsetTop = ticketTopButton.offset().top;

        var scrollHandler = function() {
            var scrollTop = $(window).scrollTop();

            if ($("#compact-details-page").length) {
                initialOffsetTop = 20;
            }

            if (scrollTop > initialOffsetTop) {
                ticketTopButton.addClass("position-fixed-top");
            } else {
                ticketTopButton.removeClass("position-fixed-top");
            }
        };

        // Handle both touch and scroll events for better mobile support
        $(window).on('scroll touchmove', scrollHandler);

        $(".ticket-reply-button").click(function(event) {
            event.stopPropagation();
            event.preventDefault();

            $("#comment-form-container").removeClass("hidden-xs");
            setTimeout(function() {
                window.scrollTo({
                    top: 0,
                    behavior: "instant" // default, instant scroll with no animation
                });
                setTimeout(function() {
                    if ($(".note-editable").length) {
                        $(".note-editable").focus();
                    } else {
                        $("#description").focus();
                    }
                });
            }, 200);
        });

        $('#ticket-bottom-menu .menu-item').on('touchend', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var target = $(this).attr('data-target'),
                $target = $('#' + target),
                isCompactView = $("#compact-details-page").length,
                isFixedTopBtn = $(".ticket-top-button").hasClass("position-fixed-top");

            if (target === "ticket-tasks-section") {
                activateTicketPanel("tasks");
                $target = $('#' + target);
            } else if (target === "ticket-comments-list") {
                activateTicketPanel("conversation");
                $target = $('#' + target);
            }

            if ($target.length) {
                var headerOffset = isCompactView ? 75 : 115;
                if (isFixedTopBtn && !isCompactView) {
                    headerOffset -= 42;
                }

                if (!isFixedTopBtn && isCompactView) {
                    headerOffset += 42;
                }

                var scrollPosition = $target.offset().top - headerOffset;
                requestAnimationFrame(() => {
                    window.scrollTo({
                        top: scrollPosition,
                        behavior: 'smooth'
                    });
                });
            }
            return false;
        });

        if (isMobile() && $("#compact-details-page").length) {
            var $ticketListSection = $(".tickets-list-section"),
                $compactDetailsPage = $("#compact-details-page"),
                $ticketBottomMenu = $("#ticket-bottom-menu"),
                $mobileBottomMenu = $("#mobile-bottom-menu");

            $ticketListSection.addClass("hide");

            $(".navbar").addClass("hide");
            $(".navbar-custom").addClass("hide");
            $ticketListSection.removeClass("slide-in-left").addClass("slide-out-left");
            $mobileBottomMenu.removeClass("slide-in-left").addClass("slide-out-left");

            setTimeout(function() {
                $ticketListSection.addClass("hide");
                $compactDetailsPage.addClass("fixed-details");
            }, 50);

            setTimeout(function() {
                $compactDetailsPage.removeClass("hide").addClass("slide-in-right");
                $ticketBottomMenu.addClass("slide-in-right");
            }, 50);

            setTimeout(function() {
                $compactDetailsPage.removeClass("slide-in-right");
                $ticketBottomMenu.removeClass("slide-in-right");
            }, 250);
        }
    });
</script>
