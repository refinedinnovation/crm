<div class="card enterprise-assets-page">
    <div class="page-title clearfix">
        <h1><?php echo app_lang('assets'); ?></h1>
        <div class="title-button-group">
            <button type="button" class="btn btn-default" id="add-manual-asset-btn"><i data-feather='plus-circle' class='icon-16'></i> Add non-managed asset</button>
            <button type="button" class="btn btn-default" id="export-assets-excel-btn"><i data-feather='file-text' class='icon-16'></i> Enterprise Excel</button>
            <button type="button" class="btn btn-default" id="export-assets-pdf-btn"><i data-feather='file' class='icon-16'></i> Enterprise PDF</button>
            <button type="button" class="btn btn-default" id="sync-superops-global-assets-quick-btn"><i data-feather='refresh-cw' class='icon-16'></i> Quick sync</button>
            <button type="button" class="btn btn-default" id="sync-superops-global-assets-deep-btn"><i data-feather='layers' class='icon-16'></i> Deep sync</button>
            <a href="<?php echo get_uri('settings/integration/superops'); ?>" class="btn btn-default">Integration settings</a>
        </div>
    </div>

    <div class="card-body pb0">
        <div id="assets-kpi-band">
            <button class="kpi-card" data-kpi-filter="total"><span class="kpi-label">Total Assets</span><span class="kpi-value"><?php echo $kpis['total']; ?></span></button>
            <button class="kpi-card kpi-online" data-kpi-filter="online"><span class="kpi-label">Online</span><span class="kpi-value"><?php echo $kpis['online']; ?></span></button>
            <button class="kpi-card kpi-offline" data-kpi-filter="offline"><span class="kpi-label">Offline</span><span class="kpi-value"><?php echo $kpis['offline']; ?></span></button>
            <button class="kpi-card" data-kpi-filter="servers"><span class="kpi-label">Servers</span><span class="kpi-value"><?php echo $kpis['servers']; ?></span></button>
            <button class="kpi-card" data-kpi-filter="workstations"><span class="kpi-label">Workstations</span><span class="kpi-value"><?php echo $kpis['workstations']; ?></span></button>
            <button class="kpi-card kpi-online" data-kpi-filter="fully_patched"><span class="kpi-label">Fully Patched</span><span class="kpi-value"><?php echo $kpis['fully_patched']; ?></span></button>
            <button class="kpi-card kpi-warning" data-kpi-filter="pending_reboot"><span class="kpi-label">Pending Reboot</span><span class="kpi-value"><?php echo $kpis['pending_reboot']; ?></span></button>
            <button class="kpi-card kpi-manual" data-kpi-filter="manual"><span class="kpi-label">Manual Assets</span><span class="kpi-value"><?php echo $kpis['manual']; ?></span></button>
        </div>
    </div>

    <div class="table-responsive">
        <table id="superops-global-assets-table" class="display" cellspacing="0" width="100%"></table>
    </div>
</div>

<style>
    .enterprise-assets-page #assets-kpi-band {
        display: flex;
        flex-wrap: nowrap;
        gap: 10px;
        overflow-x: auto;
        padding-bottom: 10px;
    }

    .enterprise-assets-page #assets-kpi-band .kpi-card {
        border: 1px solid #dbe3ef;
        border-radius: 10px;
        padding: 10px 12px;
        background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
        min-height: 78px;
        min-width: 160px;
        flex: 1 0 160px;
        text-align: left;
        cursor: pointer;
    }

    .enterprise-assets-page #assets-kpi-band .kpi-card.active {
        border-color: #0f4c81;
        box-shadow: 0 0 0 2px rgba(15, 76, 129, .14);
    }

    .enterprise-assets-page #assets-kpi-band .kpi-label {
        display: block;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: .06em;
        color: #7b8797;
        margin-bottom: 4px;
    }

    .enterprise-assets-page #assets-kpi-band .kpi-value {
        display: block;
        font-size: 24px;
        line-height: 1;
        font-weight: 700;
        color: #1d2a3b;
    }

    .enterprise-assets-page .kpi-online { border-color: #c6eed6; }
    .enterprise-assets-page .kpi-offline { border-color: #f0c2c2; }
    .enterprise-assets-page .kpi-warning { border-color: #f6dfb0; }
    .enterprise-assets-page .kpi-manual { border-color: #dbcdf7; }

    #superops-global-assets-table_wrapper .datatable-tools,
    #superops-global-assets-table_wrapper .dataTables_filter input,
    #superops-global-assets-table_wrapper .select2-selection__rendered,
    #superops-global-assets-table_wrapper table.dataTable td,
    #superops-global-assets-table_wrapper table.dataTable th {
        font-size: 12px !important;
    }

    #superops-global-assets-table_wrapper table.dataTable td {
        padding-top: 7px;
        padding-bottom: 7px;
        vertical-align: top;
    }

    #superops-global-assets-table_wrapper table.dataTable th {
        font-size: 11px !important;
        text-transform: uppercase;
        letter-spacing: .05em;
    }
</style>

<script type="text/javascript">
    $(document).ready(function () {
        var $table = $("#superops-global-assets-table");

        var statusOptions = [
            {id: "", text: "- Status -"},
            {id: "ONLINE", text: "ONLINE"},
            {id: "OFFLINE", text: "OFFLINE"}
        ];

        var mappingOptions = [
            {id: "", text: "- Mapping -"},
            {id: "mapped", text: "Mapped"},
            {id: "unmapped", text: "Unmapped"}
        ];

        var getFilterData = function () {
            return {
                status: $("select[name='status']").val() || "",
                mapping_state: $("select[name='mapping_state']").val() || "",
                filter_client_id: $("select[name='filter_client_id']").val() || "",
                filter_superops_company_id: $("select[name='filter_superops_company_id']").val() || "",
                asset_category: $("select[name='asset_category']").val() || "",
                patch_state: $("select[name='patch_state']").val() || "",
                source_type: $("select[name='source_type']").val() || "",
                assignment_state: $("select[name='assignment_state']").val() || "",
                requester_id: $("select[name='requester_id']").val() || "",
                ticket_id: $("select[name='ticket_id']").val() || ""
            };
        };

        var getExportUrl = function (endpoint) {
            return "<?php echo get_uri('clients/'); ?>" + endpoint + "?" + $.param(getFilterData());
        };

        var runGlobalSync = function (mode, buttonSelector) {
            var $btn = $(buttonSelector);
            $btn.prop("disabled", true);
            appAjaxRequest({
                url: '<?php echo_uri("clients/trigger_superops_sync_all"); ?>',
                type: "post",
                dataType: "json",
                timeout: 240000,
                data: {mode: mode},
                success: function (result) {
                    if (result.success) {
                        appAlert.success(result.message, {duration: 12000});
                        $table.appTable({reload: true});
                    } else {
                        appAlert.error(result.message, {duration: 12000});
                    }
                },
                complete: function () {
                    $btn.prop("disabled", false);
                },
                error: function () {
                    appAlert.error('<?php echo app_lang("error_occurred"); ?>');
                }
            });
        };

        var applyKpiFilter = function (name) {
            var setVal = function (selector, value) {
                if ($(selector).length) {
                    $(selector).val(value).trigger("change");
                }
            };

            setVal("select[name='status']", "");
            setVal("select[name='asset_category']", "");
            setVal("select[name='patch_state']", "");
            setVal("select[name='source_type']", "");

            if (name === "online") {
                setVal("select[name='status']", "ONLINE");
            } else if (name === "offline") {
                setVal("select[name='status']", "OFFLINE");
            } else if (name === "servers") {
                setVal("select[name='asset_category']", "server");
            } else if (name === "workstations") {
                setVal("select[name='asset_category']", "workstation");
            } else if (name === "fully_patched") {
                setVal("select[name='patch_state']", "fully_patched");
            } else if (name === "pending_reboot") {
                setVal("select[name='patch_state']", "pending_reboot");
            } else if (name === "manual") {
                setVal("select[name='source_type']", "manual");
            }

            $("#assets-kpi-band .kpi-card").removeClass("active");
            $("#assets-kpi-band .kpi-card[data-kpi-filter='" + name + "']").addClass("active");
            $table.appTable({reload: true});
        };

        $("#sync-superops-global-assets-quick-btn").on("click", function () {
            runGlobalSync("quick", "#sync-superops-global-assets-quick-btn");
        });

        $("#sync-superops-global-assets-deep-btn").on("click", function () {
            runGlobalSync("deep", "#sync-superops-global-assets-deep-btn");
        });

        $("#add-manual-asset-btn").on("click", function () {
            var $opener = $("<a>", {
                href: "#",
                "data-act": "ajax-modal",
                "data-title": "Add non-managed asset",
                "data-action-url": "<?php echo_uri('clients/asset_manual_modal_form'); ?>"
            });
            $("body").append($opener);
            $opener.trigger("click");
            $opener.remove();
        });

        $("#export-assets-excel-btn").on("click", function () {
            window.open(getExportUrl("assets_export_excel"), "_blank");
        });

        $("#export-assets-pdf-btn").on("click", function () {
            window.open(getExportUrl("assets_export_pdf"), "_blank");
        });

        $("#assets-kpi-band .kpi-card").on("click", function () {
            applyKpiFilter($(this).attr("data-kpi-filter"));
        });

        $table.appTable({
            source: '<?php echo_uri("clients/assets_list_data"); ?>',
            order: [[7, "desc"]],
            filterDropdown: [
                {name: "status", class: "w150", options: statusOptions},
                {name: "mapping_state", class: "w150", options: mappingOptions},
                {name: "filter_client_id", class: "w220", options: <?php echo $client_filter_options; ?>},
                {name: "filter_superops_company_id", class: "w220", options: <?php echo $company_filter_options; ?>},
                {name: "asset_category", class: "w170", options: <?php echo $asset_category_options; ?>},
                {name: "patch_state", class: "w170", options: <?php echo $patch_state_options; ?>},
                {name: "source_type", class: "w170", options: <?php echo $source_filter_options; ?>},
                {name: "assignment_state", class: "w170", options: <?php echo $assignment_options; ?>},
                {name: "requester_id", class: "w220", options: <?php echo $requester_filter_options; ?>},
                {name: "ticket_id", class: "w220", options: <?php echo $ticket_filter_options; ?>}
            ],
            columns: [
                {title: 'Asset Name', order_by: 'asset_name'},
                {title: 'Client', order_by: 'client_name'},
                {title: 'Hostname'},
                {title: 'OS'},
                {title: 'Serial'},
                {title: 'Online'},
                {title: 'Patch Status'},
                {title: 'Synced'},
                {title: 'Last Login'},
                {title: 'Type'},
                {title: 'Source'},
                {title: 'Requester'},
                {title: 'Ticket'},
                {title: 'Last Seen'},
                {title: 'SuperOps Company'}
            ],
            printColumns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14],
            xlsColumns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14]
        });
    });
</script>
