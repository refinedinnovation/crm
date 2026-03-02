<?php
$selected_status = isset($status) ? $status : "";
$open_workload_statuses = isset($open_workload_statuses_csv) ? $open_workload_statuses_csv : "new,open,client_replied";
$closed_workload_statuses = isset($closed_statuses_csv) ? $closed_statuses_csv : "closed";
$default_kpi_status = $open_workload_statuses;
if ($selected_status == "all") {
    $default_kpi_status = "";
} else if ($selected_status == "open" || $selected_status == "closed") {
    $default_kpi_status = ($selected_status == "open") ? $open_workload_statuses : $closed_workload_statuses;
} else if ($selected_status) {
    $default_kpi_status = $selected_status;
}
?>

<div id="page-content" class="clearfix grid-button tickets-list-view page-wrapper">
    <div class="flex-shrink-0">
        <div class="tickets-list-section">
            <ul class=" nav nav-tabs bg-white title scrollable-tabs" role="tablist">
                <?php echo view("tickets/index", array("active_tab" => "tickets_list")); ?>

                <div class="tab-title clearfix no-border tickets-page-title">
                    <div class="title-button-group">
                        <?php
                        echo modal_anchor(get_uri("labels/modal_form"), "<i data-feather='tag' class='icon-16'></i> " . app_lang('manage_labels'), array("class" => "btn btn-default", "title" => app_lang('manage_labels'), "data-post-type" => "ticket"));
                        echo "<a class='btn btn-default' data-bs-toggle='collapse' href='#tickets-advanced-insights' role='button' aria-expanded='false' aria-controls='tickets-advanced-insights'><i data-feather='bar-chart-2' class='icon-16'></i> Advanced Insights</a>";
                        echo modal_anchor(get_uri("tickets/settings_modal_form"), "<i data-feather='settings' class='icon-16'></i> " . app_lang('settings'), array("class" => "btn btn-default", "title" => app_lang('settings')));
                        echo anchor(get_uri("ticket_types"), "<i data-feather='clock' class='icon-16'></i> Manage SLA", array("class" => "btn btn-default", "title" => "Manage SLA"));
                        echo anchor(get_uri("tickets/checklist_templates"), "<i data-feather='check-circle' class='icon-16'></i> Checklists", array("class" => "btn btn-default", "title" => "Manage ticket checklists"));
                        echo modal_anchor(get_uri("tickets/modal_form"), "<i data-feather='plus-circle' class='icon-16'></i> " . app_lang('add_ticket'), array("class" => "btn btn-default", "title" => app_lang('add_ticket')));
                        ?>
                    </div>
                </div>
            </ul>

            <div class="ticket-kpi-band card border-top-0 rounded-top-0 mb15">
                <div class="card-body pt10 pb10">
                    <div id="ticket-kpi-cards" class="ticket-kpi-cards">
                        <button class="ticket-kpi-card kpi-open <?php echo $default_kpi_status === $open_workload_statuses ? 'active' : ''; ?>" data-kpi-status="<?php echo $open_workload_statuses; ?>" data-kpi-priority="">
                            <span class="kpi-head"><i data-feather="inbox" class="icon-14"></i><span class="label">Open</span></span>
                            <span class="value" id="kpi-open">0</span>
                            <span class="desc">New, open, and client replied</span>
                        </button>
                        <button class="ticket-kpi-card kpi-closed <?php echo $default_kpi_status === $closed_workload_statuses ? 'active' : ''; ?>" data-kpi-status="<?php echo esc($closed_workload_statuses); ?>" data-kpi-priority="">
                            <span class="kpi-head"><i data-feather="check-circle" class="icon-14"></i><span class="label">Closed</span></span>
                            <span class="value" id="kpi-closed">0</span>
                            <span class="desc">Resolved and completed tickets</span>
                        </button>
                        <button class="ticket-kpi-card kpi-urgent" data-kpi-status="" data-kpi-priority="urgent">
                            <span class="kpi-head"><i data-feather="alert-triangle" class="icon-14"></i><span class="label">Urgent</span></span>
                            <span class="value" id="kpi-urgent">0</span>
                            <span class="desc">Highest-priority escalations</span>
                        </button>
                        <button class="ticket-kpi-card kpi-sla" data-kpi-status="" data-kpi-priority="" data-kpi-sla-breached="1">
                            <span class="kpi-head"><i data-feather="clock" class="icon-14"></i><span class="label">Breaching SLA</span></span>
                            <span class="value" id="kpi-sla-breached">0</span>
                            <span class="desc">Past due response/resolution</span>
                        </button>
                        <button class="ticket-kpi-card <?php echo $default_kpi_status === '' ? 'active' : ''; ?>" data-kpi-status="" data-kpi-priority="">
                            <span class="kpi-head"><i data-feather="layers" class="icon-14"></i><span class="label">All</span></span>
                            <span class="value" id="kpi-total">0</span>
                            <span class="desc">All tickets in current scope</span>
                        </button>
                    </div>
                </div>
            </div>

            <div id="tickets-advanced-insights" class="collapse">
                <div class="card mb15">
                    <div class="card-body p10">
                        <div class="ticket-mgmt-snapshot" id="ticket-mgmt-snapshot">
                            <div class="snapshot-col">
                                <div class="snapshot-title"><i data-feather="activity" class="icon-14"></i> By Status</div>
                                <div class="snapshot-list" id="snapshot-status"></div>
                            </div>
                            <div class="snapshot-col">
                                <div class="snapshot-title"><i data-feather="layers" class="icon-14"></i> By Triage</div>
                                <div class="snapshot-list" id="snapshot-triage"></div>
                            </div>
                            <div class="snapshot-col">
                                <div class="snapshot-title"><i data-feather="users" class="icon-14"></i> By Assignee</div>
                                <div class="snapshot-list" id="snapshot-assignee"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb15">
                    <div class="card-body p10">
                        <div class="d-flex align-items-center justify-content-between mb10">
                            <div class="fw-bold"><i data-feather="bar-chart-2" class="icon-14"></i> Management Metrics</div>
                            <div class="d-flex align-items-center gap-2">
                                <input type="text" id="saved-view-name" class="form-control form-control-sm" style="width:180px;" placeholder="View name">
                                <button type="button" class="btn btn-default btn-sm" id="save-current-view-btn"><i data-feather="save" class="icon-14"></i> Save View</button>
                                <select id="saved-views-dropdown" class="form-control form-control-sm" style="width:220px;">
                                    <option value="">- Saved views -</option>
                                </select>
                                <button type="button" class="btn btn-default btn-sm" id="delete-saved-view-btn"><i data-feather="trash-2" class="icon-14"></i></button>
                            </div>
                        </div>
                        <div class="ticket-metrics-grid">
                            <div class="ticket-metric-card"><div class="k">MTTA</div><div class="v" id="metric-mtta">-</div></div>
                            <div class="ticket-metric-card"><div class="k">MTTR</div><div class="v" id="metric-mttr">-</div></div>
                            <div class="ticket-metric-card"><div class="k">Reopened</div><div class="v" id="metric-reopened">-</div></div>
                            <div class="ticket-metric-card"><div class="k">Backlog Age</div><div class="v" id="metric-backlog-age">-</div></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="ticket-auto-refresh-hint text-off small mb10" id="ticket-auto-refresh-hint">
                Auto-refresh every 60s. Last updated: just now
            </div>

            <div class="card border-top-0 rounded-top-0 xs-no-bottom-margin">
                <div id="ticket-empty-state-hint" class="alert alert-warning m15 hide"></div>
                <div class="table-responsive scrollable-table">
                    <table id="ticket-table" class="display xs-hide-dtr-control no-title" cellspacing="0" width="100%">
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php

$statuses = array();
$ticket_statuses = isset($ticket_statuses_for_filter) && is_array($ticket_statuses_for_filter) && count($ticket_statuses_for_filter) ? $ticket_statuses_for_filter : array("new", "open", "client_replied", "closed");
$status_labels = isset($ticket_status_labels) && is_array($ticket_status_labels) ? $ticket_status_labels : array();

//Check the clickable links from dashboard
$ignore_saved_filter = false;

foreach ($ticket_statuses as $status) {
    $is_selected = false;

    if ($selected_status) {
        //if there is any specific status selected, select only the status.
        if ($selected_status == "all") {
            $is_selected = false;
            $ignore_saved_filter = true;
        } else if ($selected_status == $status) {
            $is_selected = true;
            $ignore_saved_filter = true;
        }
    }

    $status_text = get_array_value($status_labels, $status);
    if (!$status_text) {
        $status_text = app_lang($status);
        if ($status_text === "default_lang." . $status || $status_text === "custom_lang." . $status) {
            $status_text = ucwords(str_replace("_", " ", $status));
        }
    }

    $statuses[] = array("text" => $status_text, "value" => $status, "isChecked" => $is_selected);
}

$status_modifier_options = array();
foreach ($statuses as $status_item) {
    $status_modifier_options[] = array(
        "id" => get_array_value($status_item, "value"),
        "text" => get_array_value($status_item, "text")
    );
}

?>

<style>
    .tickets-list-view #ticket-kpi-cards {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 10px;
    }

    @media (max-width: 1400px) {
        .tickets-list-view #ticket-kpi-cards {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 900px) {
        .tickets-list-view #ticket-kpi-cards {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    .tickets-list-view .ticket-kpi-card {
        border: 1px solid #d8e1ef;
        border-radius: 10px;
        background: linear-gradient(180deg, #ffffff 0%, #f7faff 100%);
        min-width: 0;
        width: 100%;
        padding: 10px 12px;
        text-align: left;
        cursor: pointer;
    }

    .tickets-list-view .ticket-kpi-card.active {
        border-color: #1f4b7d;
        box-shadow: 0 0 0 2px rgba(31, 75, 125, .14);
    }

    .tickets-list-view .ticket-kpi-card .kpi-head {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 5px;
    }

    .tickets-list-view .ticket-kpi-card .label {
        display: inline-block;
        font-size: 11px;
        letter-spacing: .06em;
        text-transform: uppercase;
        color: #6f7f93;
    }

    .tickets-list-view .ticket-kpi-card .value {
        display: block;
        font-size: 22px;
        line-height: 1;
        font-weight: 700;
        color: #1a2d43;
        margin-bottom: 4px;
    }

    .tickets-list-view .ticket-kpi-card .desc {
        display: block;
        font-size: 11px;
        color: #6f7f93;
        line-height: 1.3;
    }

    .tickets-list-view .ticket-kpi-card.kpi-open { border-color: #f1c2cc; }
    .tickets-list-view .ticket-kpi-card.kpi-closed { border-color: #b7dfc0; }
    .tickets-list-view .ticket-kpi-card.kpi-urgent { border-color: #f3bcc6; }
    .tickets-list-view .ticket-kpi-card.kpi-sla { border-color: #ffcf9b; }
    .tickets-list-view .ticket-inline-edit {
        cursor: pointer;
        text-decoration: none !important;
        border-bottom: 1px dashed rgba(64, 98, 132, 0.25);
        padding-bottom: 1px;
    }
    .tickets-list-view .ticket-inline-edit:hover {
        border-bottom-color: rgba(64, 98, 132, 0.55);
    }
    .tickets-list-view .ticket-auto-refresh-hint {
        text-align: right;
        margin-top: -6px;
    }

    #ticket-table_wrapper .datatable-tools,
    #ticket-table_wrapper .dataTables_filter input,
    #ticket-table_wrapper table.dataTable th,
    #ticket-table_wrapper table.dataTable td,
    #ticket-table_wrapper .select2-selection__rendered,
    #ticket-table_wrapper .select2-results__option {
        font-size: 12px !important;
    }

    #ticket-table_wrapper table.dataTable td {
        padding-top: 4px;
        padding-bottom: 4px;
        vertical-align: middle;
        line-height: 1.2;
        font-size: 13px !important;
    }

    #ticket-table_wrapper table.dataTable th {
        font-size: 10px !important;
        text-transform: uppercase;
        letter-spacing: .05em;
        padding-top: 6px;
        padding-bottom: 6px;
    }

    #ticket-table .badge {
        font-size: 10px;
        padding: 2px 6px;
    }

    #ticket-table td .avatar.avatar-xs {
        width: 24px;
        height: 24px;
    }

    #ticket-table .ticket-cell-truncate {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        vertical-align: bottom;
    }
    #ticket-table .max-w260 { max-width: 260px; }
    #ticket-table .max-w220 { max-width: 220px; }
    #ticket-table .max-w180 { max-width: 180px; }

    #ticket-table .ticket-assignee-short {
        font-size: 11px;
        max-width: 72px;
        display: inline-block;
        overflow: hidden;
        text-overflow: ellipsis;
        vertical-align: middle;
    }

    #ticket-table .ticket-type-mini {
        font-weight: 600;
        max-width: 110px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    #ticket-table td {
        white-space: nowrap;
    }

    .ticket-hover-card {
        position: absolute;
        z-index: 1090;
        min-width: 320px;
        max-width: 420px;
        background: #fff;
        border: 1px solid #dce5f1;
        border-radius: 10px;
        box-shadow: 0 16px 32px rgba(27, 46, 75, .18);
        padding: 12px 14px;
        display: none;
    }

    .ticket-hover-card .thp-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 6px;
    }

    .ticket-hover-card .thp-head strong {
        font-size: 13px;
        color: #1a2d43;
        font-weight: 700;
    }

    .ticket-hover-card .thp-status {
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: .06em;
        color: #4b5f79;
        background: #edf2f9;
        border-radius: 999px;
        padding: 2px 8px;
        font-weight: 700;
    }

    .ticket-hover-card .thp-title {
        font-size: 13px;
        line-height: 1.35;
        color: #24364d;
        font-weight: 600;
        margin-bottom: 8px;
        word-break: break-word;
    }

    .ticket-hover-card .thp-row {
        display: grid;
        grid-template-columns: 92px 1fr;
        gap: 8px;
        padding: 2px 0;
    }

    .ticket-hover-card .thp-row .k {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: #7a8da5;
    }

    .ticket-hover-card .thp-row .v {
        font-size: 12px;
        color: #2c4058;
        font-weight: 500;
        word-break: break-word;
    }

    .ticket-mgmt-snapshot {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
    }

    @media (max-width: 1200px) {
        .ticket-mgmt-snapshot {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 768px) {
        .ticket-mgmt-snapshot {
            grid-template-columns: 1fr;
        }
    }

    .ticket-mgmt-snapshot .snapshot-col {
        border: 1px solid #dce5f1;
        border-radius: 10px;
        padding: 8px 10px;
        background: #fcfdff;
        min-height: 118px;
    }

    .ticket-mgmt-snapshot .snapshot-title {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: .06em;
        font-weight: 700;
        color: #667a92;
        margin-bottom: 6px;
    }

    .ticket-mgmt-snapshot .snapshot-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 3px 0;
        font-size: 12px;
        color: #2a3e57;
    }

    .ticket-mgmt-snapshot .snapshot-row .label {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        color: #2f435d;
        font-size: 12px;
        letter-spacing: 0;
        text-transform: none;
    }

    .ticket-mgmt-snapshot .snapshot-row .count {
        font-weight: 700;
        color: #1f4b7d;
        min-width: 20px;
        text-align: right;
    }

    .ticket-metrics-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
    }

    @media (max-width: 1100px) {
        .ticket-metrics-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    .ticket-metric-card {
        border: 1px solid #dce5f1;
        border-radius: 10px;
        background: #fcfdff;
        padding: 10px 12px;
    }

    .ticket-metric-card .k {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: #6f8198;
        margin-bottom: 2px;
    }

    .ticket-metric-card .v {
        font-size: 20px;
        font-weight: 700;
        color: #1e3550;
        line-height: 1.2;
    }
</style>

<script type="text/javascript">
    var compactViewId = 0;
    <?php if (isset($ticket_id) && $ticket_id) { ?>
        compactViewId = "<?php echo $ticket_id; ?>";
    <?php } ?>

    $(document).ready(function() {

        var ignoreSavedFilter = false;
        <?php if ($ignore_saved_filter) { ?>
            ignoreSavedFilter = true;
        <?php } ?>

        var clientId = "";
        <?php if (isset($selected_client_id) && $selected_client_id) { ?>
            clientId = "<?php echo $selected_client_id; ?>";
            ignoreSavedFilter = true;
        <?php } ?>

        var ticketCompactView = appCompactView.init({
            compactViewId: compactViewId,
            backButtonUrl: "<?php echo_uri('tickets'); ?>",
            backButtonText: "<?php echo app_lang('back'); ?>",
            dataSourceUrl: "<?php echo get_uri('tickets/view/' . $ticket_id . '/'); ?>" + clientId,
            compactViewBaseUrl: "<?php echo get_uri('tickets/compact_view/'); ?>",
        });

        var applyActiveRow = delayAction(function() {
            ticketCompactView.setActiveRow();
        }, 100);


        var optionsVisibility = false;
        if ("<?php
                if (isset($show_options_column) && $show_options_column) {
                    echo '1';
                }
                ?>" == "1") {
            optionsVisibility = true;
        }

        var projectVisibility = false;
        if ("<?php echo $show_project_reference; ?>" == "1") {
            projectVisibility = true;
        }

        var filterDropdowns = [];

        var clientAccessPermission = "<?php echo get_array_value($login_user->permissions, "client"); ?>";
        if (clientAccessPermission === "all" || <?php echo $login_user->is_admin ?>) {
            filterDropdowns.push({
                name: "client_id",
                class: "w200",
                options: <?php echo $clients_dropdown; ?>,
                value: clientId
            });
        }

        filterDropdowns.push({
            name: "ticket_type_id",
            class: "w200",
            options: <?php echo $ticket_types_dropdown; ?>
        });
        filterDropdowns.push({
            name: "ticket_label",
            class: "w200",
            options: <?php echo $ticket_labels_dropdown; ?>
        });
        filterDropdowns.push({
            name: "assigned_to",
            class: "w200",
            options: <?php echo $assigned_to_dropdown; ?>
        });
        filterDropdowns.push({
            name: "priority",
            class: "w150",
            options: [
                {id: "", text: "- <?php echo app_lang('priority'); ?> -"},
                {id: "low",    text: "<?php echo app_lang('low'); ?>"},
                {id: "medium", text: "<?php echo app_lang('medium'); ?>"},
                {id: "high",   text: "<?php echo app_lang('high'); ?>"},
                {id: "urgent", text: "<?php echo app_lang('urgent'); ?>"}
            ]
        });
        filterDropdowns.push(<?php echo $custom_field_filters; ?>);

        var batchUpdateUrl = "<?php echo get_uri("tickets/batch_update_modal_form"); ?>";

        var mobileView = 0,
            sortColumn = 11;
        if (isMobile() || compactViewId) {
            mobileView = 1,
                sortColumn = 11; //sort by created_at
        }

        var dynamicDates = getDynamicDates();
        var kpiFilters = {
            kpi_status: "<?php echo $default_kpi_status; ?>",
            kpi_priority: "",
            kpi_sla_breached: ""
        };
        var autoRefreshIntervalMs = 60000;
        var autoRefreshTimer = null;
        var suppressAutoRefreshUntil = 0;

        var updateAutoRefreshHint = function () {
            var $hint = $("#ticket-auto-refresh-hint");
            if (!$hint.length) {
                return;
            }
            var now = new Date();
            var pad = function (v) { return (v < 10 ? "0" : "") + v; };
            var timeText = pad(now.getHours()) + ":" + pad(now.getMinutes()) + ":" + pad(now.getSeconds());
            $hint.text("Auto-refresh every 60s. Last updated: " + timeText);
        };

        var loadKpis = function () {
            var postData = {
                // Keep KPI counts independent from the table's current status/priority filter,
                // so all KPI cards always show full-scope totals.
                status: [],
                ticket_type_id: $("[name='ticket_type_id']").val() || "",
                ticket_label: $("[name='ticket_label']").val() || "",
                assigned_to: $("[name='assigned_to']").val() || "",
                priority: "",
                client_id: $("[name='client_id']").val() || "",
                created_at: $("[name='created_at']").val() || "",
                kpi_status: kpiFilters.kpi_status || "",
                kpi_priority: kpiFilters.kpi_priority || "",
                kpi_sla_breached: kpiFilters.kpi_sla_breached || ""
            };

            appAjaxRequest({
                url: "<?php echo_uri('tickets/kpi_data'); ?>",
                type: "post",
                dataType: "json",
                data: postData,
                success: function (result) {
                    if (!result || !result.success || !result.kpi) {
                        return;
                    }

                    $("#kpi-total").text(result.kpi.total || 0);
                    $("#kpi-open").text(result.kpi.open || 0);
                    $("#kpi-closed").text(result.kpi.closed || 0);
                    $("#kpi-urgent").text(result.kpi.urgent || 0);
                    $("#kpi-sla-breached").text(result.kpi.sla_breached || 0);
                    refreshEmptyStateHint();
                }
            });
        };

        var renderSnapshotRows = function (selector, rows) {
            var $target = $(selector);
            $target.html("");
            if (!rows || !rows.length) {
                $target.html("<div class='snapshot-row'><span class='label text-off'>No data</span><span class='count'>0</span></div>");
                return;
            }
            $.each(rows, function (index, row) {
                var label = row.label ? row.label : "-";
                var count = row.count ? row.count : 0;
                var safeLabel = $("<div>").text(label).html();
                var html = "<div class='snapshot-row'><span class='label' title='" + safeLabel + "'>" + safeLabel + "</span><span class='count'>" + count + "</span></div>";
                $target.append(html);
            });
        };

        var loadManagementSnapshot = function () {
            var postData = {
                status: $("[name='status']").val() || [],
                ticket_type_id: $("[name='ticket_type_id']").val() || "",
                ticket_label: $("[name='ticket_label']").val() || "",
                assigned_to: $("[name='assigned_to']").val() || "",
                priority: $("[name='priority']").val() || "",
                client_id: $("[name='client_id']").val() || "",
                created_at: $("[name='created_at']").val() || "",
                kpi_status: kpiFilters.kpi_status || "",
                kpi_priority: kpiFilters.kpi_priority || "",
                kpi_sla_breached: kpiFilters.kpi_sla_breached || ""
            };

            appAjaxRequest({
                url: "<?php echo_uri('tickets/management_snapshot_data'); ?>",
                type: "post",
                dataType: "json",
                data: postData,
                success: function (result) {
                    if (!result || !result.success || !result.snapshot) {
                        return;
                    }
                    renderSnapshotRows("#snapshot-status", result.snapshot.status_top || []);
                    renderSnapshotRows("#snapshot-triage", result.snapshot.triage_top || []);
                    renderSnapshotRows("#snapshot-assignee", result.snapshot.assignee_top || []);
                }
            });
        };

        var loadManagementMetrics = function () {
            var postData = {
                status: $("[name='status']").val() || [],
                ticket_type_id: $("[name='ticket_type_id']").val() || "",
                ticket_label: $("[name='ticket_label']").val() || "",
                assigned_to: $("[name='assigned_to']").val() || "",
                priority: $("[name='priority']").val() || "",
                client_id: $("[name='client_id']").val() || "",
                created_at: $("[name='created_at']").val() || "",
                kpi_status: kpiFilters.kpi_status || "",
                kpi_priority: kpiFilters.kpi_priority || "",
                kpi_sla_breached: kpiFilters.kpi_sla_breached || ""
            };

            appAjaxRequest({
                url: "<?php echo_uri('tickets/management_metrics_data'); ?>",
                type: "post",
                dataType: "json",
                data: postData,
                success: function (result) {
                    if (!result || !result.success || !result.metrics) {
                        return;
                    }
                    $("#metric-mtta").text(result.metrics.mtta_hours + "h");
                    $("#metric-mttr").text(result.metrics.mttr_hours + "h");
                    $("#metric-reopened").text(result.metrics.reopened_rate + "%");
                    $("#metric-backlog-age").text(result.metrics.backlog_age_days + "d");
                }
            });
        };

        var applyKpiFilter = function (statusValue, priorityValue, slaBreachedValue) {
            kpiFilters.kpi_status = statusValue || "";
            kpiFilters.kpi_priority = priorityValue || "";
            kpiFilters.kpi_sla_breached = slaBreachedValue || "";
            $("#ticket-table").appTable({
                reload: true,
                filterParams: kpiFilters
            });
            loadKpis();
            loadManagementSnapshot();
            loadManagementMetrics();
            updateAutoRefreshHint();
        };

        var refreshEmptyStateHint = function () {
            var $hint = $("#ticket-empty-state-hint");
            var hasNoRows = $("#ticket-table tbody td.dataTables_empty").length > 0;
            var totalCount = parseInt($("#kpi-total").text(), 10) || 0;
            var closedCount = parseInt($("#kpi-closed").text(), 10) || 0;

            if (!hasNoRows) {
                $hint.addClass("hide").text("");
                return;
            }

            if (totalCount > 0) {
                if (closedCount === totalCount) {
                    $hint.removeClass("hide").text("No tickets match the current table filters. All current tickets are closed. Include the Closed status or click the Closed KPI card.");
                } else {
                    $hint.removeClass("hide").text("No tickets match the current filters. Clear or adjust filters to see results.");
                }
            } else {
                $hint.removeClass("hide").text("No tickets found for the selected filters.");
            }
        };

        $("#ticket-table").appTable({
            source: '<?php echo_uri("tickets/list_data/0/") ?>' + mobileView,
            serverSide: true,
            mobileMirror: mobileView,
            compactView: compactViewId ? true : false,
            filterParams: kpiFilters,
            order: [
                [sortColumn, "desc"]
            ],
            smartFilterIdentity: "tickets_list", //a to z and _ only. should be unique to avoid conflicts
            ignoreSavedFilter: ignoreSavedFilter,
            reloadHooks: [{
                    type: "app_form",
                    id: "ticket-form"
                },
                {
                    type: "app_form",
                    id: "comment-form",
                    mapPostData: {
                        id: "ticket_id"
                    }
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
            multiSelect: [{
                class: "w150",
                name: "status",
                text: "<?php echo app_lang('status'); ?>",
                options: <?php echo json_encode($statuses); ?>
            }],
            filterDropdown: filterDropdowns,
            selectionHandler: {
                batchUpdateUrl: batchUpdateUrl
            },
            singleDatepicker: [{
                name: "created_at",
                defaultText: "<?php echo app_lang('created') ?>",
                options: [{
                        value: dynamicDates.in_last_2_days,
                        text: "<?php echo sprintf(app_lang('in_last_number_of_days'), 2); ?>"
                    },
                    {
                        value: dynamicDates.in_last_7_days,
                        text: "<?php echo sprintf(app_lang('in_last_number_of_days'), 7); ?>"
                    },
                    {
                        value: dynamicDates.in_last_15_days,
                        text: "<?php echo sprintf(app_lang('in_last_number_of_days'), 15); ?>"
                    },
                    {
                        value: dynamicDates.in_last_1_month,
                        text: "<?php echo sprintf(app_lang('in_last_number_of_month'), 1); ?>"
                    },
                    {
                        value: dynamicDates.in_last_3_months,
                        text: "<?php echo sprintf(app_lang('in_last_number_of_months'), 3); ?>"
                    }
                ]
            }],
            columns: [{
                    visible: false,
                    searchable: false
                },
                {
                    visible: false,
                    searchable: false,
                    order_by: "id"
                },
                {
                    title: '<i data-feather="hash" class="icon-14"></i> ID',
                    "iDataSort": 1,
                    "class": "w5p",
                    order_by: "id"
                },
                {
                    title: '<i data-feather="file-text" class="icon-14"></i> Subject',
                    "class": "all w30p",
                    order_by: "title"
                },
                {
                    title: '<i data-feather="user" class="icon-14"></i> Requester',
                    "class": "w11p",
                    order_by: "requested_by"
                },
                {
                    title: '<i data-feather="briefcase" class="icon-14"></i> Client',
                    "class": "w12p",
                    order_by: "client"
                },
                {
                    title: '<i data-feather="tag" class="icon-14"></i> Type',
                    "class": "w8p",
                    order_by: "ticket_type"
                },
                {
                    title: '<i data-feather="flag" class="icon-14"></i> Priority',
                    "class": "w7p"
                },
                {
                    title: '<i data-feather="calendar" class="icon-14"></i> Created',
                    "iDataSort": 11,
                    "class": "w10p"
                },
                {
                    title: '<i data-feather="check-circle" class="icon-14"></i> Status',
                    "class": "w7p"
                },
                {
                    title: '<i data-feather="user-check" class="icon-14"></i> Assigned Tech',
                    "class": "w10p",
                    order_by: "assigned_to"
                },
                {
                    visible: false,
                    searchable: false,
                    order_by: "created"
                }
                <?php echo $custom_field_headers; ?>,
                {
                    title: '<i data-feather="menu" class="icon-16"></i>',
                    "class": "text-center w80",
                    visible: optionsVisibility
                }
            ],
            rowCallback: function(nRow, aData, iDisplayIndex, iDisplayIndexFull) {
                var colorRow = 'td:eq(0)';
                if (mobileView) {
                    colorRow = 'td:eq(1)';
                }

                $(colorRow, nRow).attr("style", "border-left-color:" + aData[0] + " !important;").addClass('list-status-border');
                if (compactViewId) {
                    applyActiveRow();
                }

            },
            onInitComplete: function() {
                if (compactViewId) {
                    $("#ticket-table").wrap("<div id='ticket-table-container'></div>");
                    var windowHeight = $(window).height();
                    var tickestListHeight = 388;
                    var heightDiff = windowHeight - tickestListHeight;
                    $("#ticket-table-container").attr('style', 'min-height: ' + heightDiff + 'px !important');
                }
                setTimeout(loadKpis, 100);
                setTimeout(loadManagementSnapshot, 120);
                setTimeout(loadManagementMetrics, 140);
                setTimeout(refreshEmptyStateHint, 200);
                setTimeout(updateAutoRefreshHint, 220);
            },
            printColumns: combineCustomFieldsColumns([2, 3, 4, 5, 6, 7, 8, 9, 10], '<?php echo $custom_field_headers; ?>'),
            xlsColumns: combineCustomFieldsColumns([2, 3, 4, 5, 6, 7, 8, 9, 10], '<?php echo $custom_field_headers; ?>')
        });

        $(document).on("change", "#ticket-table_wrapper .datatable-tools select, #ticket-table_wrapper .datatable-tools input", delayAction(function () {
            loadKpis();
            loadManagementSnapshot();
            loadManagementMetrics();
            updateAutoRefreshHint();
        }, 350));

        $(document).on("keydown input", "#ticket-table_wrapper .datatable-tools input, #ticket-table_wrapper .datatable-tools textarea", function () {
            suppressAutoRefreshUntil = Date.now() + 12000;
        });

        var savedViewsStorageKey = "tickets_saved_views_<?php echo esc($login_user->user_type); ?>_<?php echo (int) $login_user->id; ?>";
        var readSavedViews = function () {
            var raw = window.localStorage.getItem(savedViewsStorageKey);
            if (!raw) {
                return [];
            }
            try {
                return JSON.parse(raw) || [];
            } catch (e) {
                return [];
            }
        };
        var writeSavedViews = function (views) {
            window.localStorage.setItem(savedViewsStorageKey, JSON.stringify(views || []));
        };
        var refreshSavedViewsDropdown = function () {
            var views = readSavedViews();
            var $dd = $("#saved-views-dropdown");
            $dd.html('<option value="">- Saved views -</option>');
            $.each(views, function(i, v) {
                $dd.append('<option value="' + i + '">' + $("<div>").text(v.name || ("View " + (i + 1))).html() + '</option>');
            });
        };
        var currentFilterState = function () {
            return {
                status: $("[name='status']").val() || [],
                ticket_type_id: $("[name='ticket_type_id']").val() || "",
                ticket_label: $("[name='ticket_label']").val() || "",
                assigned_to: $("[name='assigned_to']").val() || "",
                priority: $("[name='priority']").val() || "",
                client_id: $("[name='client_id']").val() || "",
                created_at: $("[name='created_at']").val() || "",
                kpi_status: kpiFilters.kpi_status || "",
                kpi_priority: kpiFilters.kpi_priority || "",
                kpi_sla_breached: kpiFilters.kpi_sla_breached || ""
            };
        };

        $("#save-current-view-btn").on("click", function() {
            var name = $.trim($("#saved-view-name").val());
            if (!name) {
                appAlert.error("Enter a view name.");
                return false;
            }
            var views = readSavedViews();
            views.push({name: name, state: currentFilterState()});
            writeSavedViews(views);
            refreshSavedViewsDropdown();
            appAlert.success("Saved view added.");
            return false;
        });

        $("#saved-views-dropdown").on("change", function() {
            var idx = parseInt($(this).val(), 10);
            if (isNaN(idx)) {
                return;
            }
            var views = readSavedViews();
            if (!views[idx] || !views[idx].state) {
                return;
            }
            var s = views[idx].state;
            kpiFilters.kpi_status = s.kpi_status || "";
            kpiFilters.kpi_priority = s.kpi_priority || "";
            kpiFilters.kpi_sla_breached = s.kpi_sla_breached || "";
            applyKpiFilter(kpiFilters.kpi_status, kpiFilters.kpi_priority, kpiFilters.kpi_sla_breached);
        });

        $("#delete-saved-view-btn").on("click", function() {
            var idx = parseInt($("#saved-views-dropdown").val(), 10);
            if (isNaN(idx)) {
                return false;
            }
            var views = readSavedViews();
            views.splice(idx, 1);
            writeSavedViews(views);
            refreshSavedViewsDropdown();
            appAlert.success("Saved view removed.");
            return false;
        });

        refreshSavedViewsDropdown();

        $("#ticket-table").on("draw.dt", function () {
            refreshEmptyStateHint();
            updateAutoRefreshHint();
        });

        var runAutoRefreshTick = function () {
            if (Date.now() < suppressAutoRefreshUntil) {
                return;
            }
            if (document.hidden) {
                return;
            }
            $("#ticket-table").appTable({
                reload: true,
                filterParams: kpiFilters
            });
            loadKpis();
            loadManagementSnapshot();
            loadManagementMetrics();
            updateAutoRefreshHint();
        };

        autoRefreshTimer = setInterval(runAutoRefreshTick, autoRefreshIntervalMs);

        $("#ticket-kpi-cards .ticket-kpi-card").on("click", function () {
            var $card = $(this);
            $("#ticket-kpi-cards .ticket-kpi-card").removeClass("active");
            $card.addClass("active");

            var statusValue = $card.attr("data-kpi-status");
            var priorityValue = $card.attr("data-kpi-priority");
            var slaBreachedValue = $card.attr("data-kpi-sla-breached");
            applyKpiFilter(statusValue, priorityValue, slaBreachedValue);
        });

        $('body').on('click', '[data-act=ticket-modifier]', function(e) {
            $(this).appModifier({
                dropdownData: {
                    assigned_to: <?php echo $assigned_to_dropdown; ?>,
                    status: <?php echo json_encode($status_modifier_options); ?>,
                    priority: [
                        {id: "low", text: "<?php echo app_lang('low'); ?>"},
                        {id: "medium", text: "<?php echo app_lang('medium'); ?>"},
                        {id: "high", text: "<?php echo app_lang('high'); ?>"},
                        {id: "urgent", text: "<?php echo app_lang('urgent'); ?>"}
                    ]
                }
            });

            return false;
        });

        var getCloseCodeFromPrompt = function () {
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
        };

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
                        $("#ticket-table").appTable({reload: true});
                        loadKpis();
                    } else {
                        appAlert.error((result && result.message) ? result.message : "Unable to close ticket.");
                    }
                }
            });
            return false;
        });

        if (isMobile()) {
            $(document).on("click", "#ticket-table .box-label", function(e) {
                e.preventDefault();

                // Store the current scroll position in window object
                window.lastScrollPosition = $(window).scrollTop();
            });
        };

        // Ticket hover overview card on ticket number links.
        var hoverCache = {};
        var hoverLoadTimer = null;
        var hoverHideTimer = null;
        var $hoverCard = $("<div class='ticket-hover-card' id='ticket-hover-card'></div>").appendTo("body");

        var hideHoverCard = function () {
            $hoverCard.hide().empty();
        };

        var positionHoverCard = function ($target) {
            var offset = $target.offset();
            if (!offset) {
                return;
            }

            var targetLeft = offset.left;
            var targetTop = offset.top;
            var targetWidth = $target.outerWidth() || 0;
            var scrollTop = $(window).scrollTop();
            var viewportWidth = $(window).width();
            var cardWidth = $hoverCard.outerWidth() || 360;

            var left = targetLeft + targetWidth + 12;
            var top = targetTop - 8;

            if (left + cardWidth > viewportWidth - 16) {
                left = Math.max(16, targetLeft - cardWidth - 12);
            }
            if (top < scrollTop + 8) {
                top = scrollTop + 8;
            }

            $hoverCard.css({
                left: left + "px",
                top: top + "px"
            });
        };

        $(document).on("mouseenter", "a.ticket-hover-preview", function () {
            var $link = $(this);
            var ticketId = $link.attr("data-ticket-id");
            var url = $link.attr("data-hover-url");
            if (!ticketId || !url) {
                return;
            }

            clearTimeout(hoverHideTimer);
            clearTimeout(hoverLoadTimer);

            hoverLoadTimer = setTimeout(function () {
                if (hoverCache[ticketId]) {
                    $hoverCard.html(hoverCache[ticketId]).show();
                    positionHoverCard($link);
                    return;
                }

                appAjaxRequest({
                    url: url,
                    type: "GET",
                    dataType: "html",
                    success: function (html) {
                        hoverCache[ticketId] = html;
                        $hoverCard.html(html).show();
                        positionHoverCard($link);
                    },
                    error: function () {
                        $hoverCard.html("<div class='text-danger p5'>Unable to load ticket preview.</div>").show();
                        positionHoverCard($link);
                    }
                });
            }, 220);
        });

        $(document).on("mouseleave", "a.ticket-hover-preview", function () {
            clearTimeout(hoverLoadTimer);
            clearTimeout(hoverHideTimer);
            hoverHideTimer = setTimeout(hideHoverCard, 180);
        });

        $hoverCard.on("mouseenter", function () {
            clearTimeout(hoverHideTimer);
        });

        $hoverCard.on("mouseleave", function () {
            hideHoverCard();
        });

        $(window).on("scroll resize", function () {
            hideHoverCard();
        });
    });
</script>
