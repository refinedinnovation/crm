<?php
$last_sync_log = null;
$db = db_connect();
if ($db->tableExists($db->prefixTable("superops_sync_logs"))) {
    if (class_exists("\\App\\Models\\Superops_sync_logs_model")) {
        $Superops_sync_logs_model = model("App\\Models\\Superops_sync_logs_model");
        if ($Superops_sync_logs_model) {
            $last_sync_log = $Superops_sync_logs_model->get_last_log();
        }
    }

    if (!$last_sync_log) {
        $logs_table = $db->prefixTable("superops_sync_logs");
        $last_sync_log = $db->query("SELECT * FROM $logs_table WHERE deleted=0 ORDER BY id DESC LIMIT 1")->getRow();
    }
}
?>

<?php echo form_open(get_uri("settings/save_superops_settings"), array("id" => "superops-settings-form", "class" => "general-form dashed-row", "role" => "form")); ?>
<div class="card-body">
    <div class="form-group">
        <div class="row">
            <label for="superops_enabled" class="col-md-3">Enable SuperOps sync</label>
            <div class="col-md-9">
                <?php echo form_checkbox("superops_enabled", "1", get_setting("superops_enabled") ? true : false, "id='superops_enabled' class='form-check-input'"); ?>
            </div>
        </div>
    </div>

    <div id="superops-config-area" class="<?php echo get_setting("superops_enabled") ? "" : "hide"; ?>">
        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Base URL</label>
                <div class="col-md-9">
                    <?php echo form_input(array("name" => "superops_base_url", "id" => "superops_base_url", "value" => get_setting("superops_base_url"), "class" => "form-control", "placeholder" => "https://euapi.superops.ai/msp")); ?>
                    <small class="text-off">For EU tenants use <code>https://euapi.superops.ai/msp</code>.</small>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">API token</label>
                <div class="col-md-9">
                    <?php echo form_password(array("name" => "superops_api_token", "id" => "superops_api_token", "value" => get_setting("superops_api_token") ? "******" : "", "class" => "form-control", "placeholder" => "API token")); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Customer subdomain</label>
                <div class="col-md-9">
                    <?php echo form_input(array("name" => "superops_subdomain", "id" => "superops_subdomain", "value" => get_setting("superops_subdomain"), "class" => "form-control", "placeholder" => "sodesk")); ?>
                    <small class="text-off">From your portal URL <code>https://sodesk.superops.ai</code>, enter <code>sodesk</code>.</small>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Companies endpoint</label>
                <div class="col-md-9">
                    <?php echo form_input(array("name" => "superops_companies_endpoint", "id" => "superops_companies_endpoint", "value" => get_setting("superops_companies_endpoint") ? get_setting("superops_companies_endpoint") : "/api/v1/companies", "class" => "form-control", "placeholder" => "/api/v1/companies")); ?>
                    <small class="text-off">Legacy REST fallback only.</small>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Assets endpoint</label>
                <div class="col-md-9">
                    <?php echo form_input(array("name" => "superops_assets_endpoint", "id" => "superops_assets_endpoint", "value" => get_setting("superops_assets_endpoint") ? get_setting("superops_assets_endpoint") : "/api/v1/assets", "class" => "form-control", "placeholder" => "/api/v1/assets")); ?>
                    <small class="text-off">Legacy REST fallback only.</small>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Companies GraphQL query</label>
                <div class="col-md-9">
                    <?php echo form_textarea(array("name" => "superops_companies_query", "id" => "superops_companies_query", "value" => get_setting("superops_companies_query") ? get_setting("superops_companies_query") : "query GetClients { getClientList(input: { page: 1, pageSize: 200 }) { clients { accountId name emailDomains } } }", "class" => "form-control", "rows" => 4)); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Assets GraphQL query</label>
                <div class="col-md-9">
                    <?php echo form_textarea(array("name" => "superops_assets_query", "id" => "superops_assets_query", "value" => get_setting("superops_assets_query") ? get_setting("superops_assets_query") : "query { getAssetList(input: { page: 1, pageSize: 200 }) { assets { assetId name hostName status platform patchStatus lastCommunicatedTime lastReportedTime client site } listInfo { page pageSize hasMore totalCount } } }", "class" => "form-control", "rows" => 4)); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Auth header name</label>
                <div class="col-md-9">
                    <?php echo form_input(array("name" => "superops_auth_header", "id" => "superops_auth_header", "value" => get_setting("superops_auth_header") ? get_setting("superops_auth_header") : "Authorization", "class" => "form-control", "placeholder" => "Authorization")); ?>
                    <small class="text-off">Use <code>Authorization</code> for Bearer token, or custom header name if your tenant requires it.</small>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Auth prefix</label>
                <div class="col-md-9">
                    <?php echo form_input(array("name" => "superops_auth_prefix", "id" => "superops_auth_prefix", "value" => get_setting("superops_auth_prefix") !== "" ? get_setting("superops_auth_prefix") : "Bearer", "class" => "form-control", "placeholder" => "Bearer")); ?>
                    <small class="text-off">Common values: <code>Bearer</code>, <code>Token</code>, or blank (token only).</small>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">GraphQL endpoint (optional)</label>
                <div class="col-md-9">
                    <?php echo form_input(array("name" => "superops_graphql_endpoint", "id" => "superops_graphql_endpoint", "value" => get_setting("superops_graphql_endpoint"), "class" => "form-control", "placeholder" => "/msp/graphql")); ?>
                    <small class="text-off">Leave blank to use Base URL directly. Enter only one path value.</small>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Timeout (seconds)</label>
                <div class="col-md-9">
                    <?php echo form_input(array("name" => "superops_timeout_seconds", "id" => "superops_timeout_seconds", "value" => get_setting("superops_timeout_seconds") ? get_setting("superops_timeout_seconds") : 30, "class" => "form-control", "type" => "number", "min" => 5)); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Assets page size</label>
                <div class="col-md-9">
                    <?php echo form_input(array("name" => "superops_assets_page_size", "id" => "superops_assets_page_size", "value" => get_setting("superops_assets_page_size") ? get_setting("superops_assets_page_size") : 100, "class" => "form-control", "type" => "number", "min" => 10, "max" => 200)); ?>
                    <small class="text-off">Assets fetched per GraphQL page (10-200).</small>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Max pages per sync</label>
                <div class="col-md-9">
                    <?php echo form_input(array("name" => "superops_assets_max_pages", "id" => "superops_assets_max_pages", "value" => get_setting("superops_assets_max_pages") ? get_setting("superops_assets_max_pages") : 30, "class" => "form-control", "type" => "number", "min" => 1, "max" => 200)); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Enable deep enrichment</label>
                <div class="col-md-9">
                    <?php echo form_checkbox("superops_enrich_enabled", "1", get_setting("superops_enrich_enabled") ? true : false, "id='superops_enrich_enabled' class='form-check-input'"); ?>
                    <small class="text-off">Adds per-asset summary/user log calls during sync.</small>
                </div>
            </div>
        </div>

        <div class="form-group" id="superops-enrichment-area">
            <div class="row">
                <label class="col-md-3">Enrichment max assets</label>
                <div class="col-md-9">
                    <?php echo form_input(array("name" => "superops_enrich_max_assets", "id" => "superops_enrich_max_assets", "value" => get_setting("superops_enrich_max_assets") ? get_setting("superops_enrich_max_assets") : 40, "class" => "form-control", "type" => "number", "min" => 1, "max" => 500)); ?>
                </div>
            </div>
        </div>

        <div class="form-group" id="superops-enrichment-budget-area">
            <div class="row">
                <label class="col-md-3">Enrichment time budget (sec)</label>
                <div class="col-md-9">
                    <?php echo form_input(array("name" => "superops_enrich_budget_seconds", "id" => "superops_enrich_budget_seconds", "value" => get_setting("superops_enrich_budget_seconds") ? get_setting("superops_enrich_budget_seconds") : 18, "class" => "form-control", "type" => "number", "min" => 5, "max" => 120)); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Auto sync on cron</label>
                <div class="col-md-9">
                    <?php echo form_checkbox("superops_auto_sync", "1", get_setting("superops_auto_sync") ? true : false, "id='superops_auto_sync' class='form-check-input'"); ?>
                </div>
            </div>
        </div>

        <div class="form-group" id="superops-sync-interval-area">
            <div class="row">
                <label class="col-md-3">Sync interval (minutes)</label>
                <div class="col-md-9">
                    <?php echo form_input(array("name" => "superops_sync_interval_minutes", "id" => "superops_sync_interval_minutes", "value" => get_setting("superops_sync_interval_minutes") ? get_setting("superops_sync_interval_minutes") : 30, "class" => "form-control", "type" => "number", "min" => 5)); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Connection status</label>
                <div class="col-md-9">
                    <?php if ($last_sync_log) { ?>
                        <span class="badge <?php echo $last_sync_log->status === "success" ? "bg-success" : "bg-danger"; ?>"><?php echo ucfirst($last_sync_log->status); ?></span>
                        <span class="ml10 text-off"><?php echo format_to_datetime($last_sync_log->executed_at, false); ?></span>
                        <div class="mt10"><?php echo $last_sync_log->message; ?></div>
                    <?php } else { ?>
                        <span class="badge bg-secondary">Not synced yet</span>
                    <?php } ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Query tester</label>
                <div class="col-md-9">
                    <?php echo form_textarea(array("id" => "superops_test_query", "class" => "form-control", "rows" => 5, "placeholder" => "Paste GraphQL query here")); ?>
                    <div class="mt10">
                        <?php echo form_textarea(array("id" => "superops_test_variables", "class" => "form-control", "rows" => 3, "placeholder" => "Variables JSON (optional), e.g. {\"input\":{\"page\":1,\"pageSize\":10}}")); ?>
                    </div>
                    <div class="mt10">
                        <button type="button" class="btn btn-default" id="superops-test-query-btn"><i data-feather='code' class='icon-16'></i> Run query test</button>
                        <button type="button" class="btn btn-default" id="superops-load-assets-query-btn">Load assets query</button>
                        <button type="button" class="btn btn-default" id="superops-load-companies-query-btn">Load companies query</button>
                    </div>
                    <pre id="superops-test-query-result" class="mt10 p10" style="display:none; max-height:260px; overflow:auto; background:#0f172a; color:#dbe5f3; border-radius:8px; border:1px solid #1f2e44;"></pre>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3"></label>
                <div class="col-md-9">
                    <button type="button" class="btn btn-default" id="superops-test-btn"><i data-feather='shield' class='icon-16'></i> Test connection</button>
                    <button type="button" class="btn btn-default" id="superops-sync-quick-btn"><i data-feather='refresh-cw' class='icon-16'></i> Quick sync</button>
                    <button type="button" class="btn btn-default" id="superops-sync-deep-btn"><i data-feather='layers' class='icon-16'></i> Deep sync</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card-footer">
    <button type="submit" class="btn btn-primary"><span data-feather='check-circle' class="icon-16"></span> <?php echo app_lang('save'); ?></button>
</div>
<?php echo form_close(); ?>

<div class="p20">
    <h4 class="mb15">Unmapped assets</h4>
    <div class="table-responsive">
        <table id="superops-unmapped-assets-table" class="display" cellspacing="0" width="100%"></table>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        var toggleSuperopsAreas = function () {
            if ($("#superops_enabled").is(":checked")) {
                $("#superops-config-area").removeClass("hide");
            } else {
                $("#superops-config-area").addClass("hide");
            }

            if ($("#superops_auto_sync").is(":checked")) {
                $("#superops-sync-interval-area").show();
            } else {
                $("#superops-sync-interval-area").hide();
            }

            if ($("#superops_enrich_enabled").is(":checked")) {
                $("#superops-enrichment-area, #superops-enrichment-budget-area").show();
            } else {
                $("#superops-enrichment-area, #superops-enrichment-budget-area").hide();
            }
        };

        toggleSuperopsAreas();

        $("#superops_enabled, #superops_auto_sync, #superops_enrich_enabled").on("change", toggleSuperopsAreas);

        $("#superops-settings-form").appForm({
            isModal: false,
            onSuccess: function (result) {
                appAlert.success(result.message, {duration: 10000});
            }
        });

        $("#superops-test-btn").on("click", function () {
            appAjaxRequest({
                url: '<?php echo_uri("settings/superops_test_connection"); ?>',
                type: "post",
                dataType: "json",
                data: $("#superops-settings-form").serialize(),
                success: function (result) {
                    if (result.success) {
                        appAlert.success(result.message, {duration: 10000});
                    } else {
                        appAlert.error(result.message, {duration: 12000});
                    }
                },
                error: function () {
                    appAlert.error('<?php echo app_lang("error_occurred"); ?>');
                }
            });
        });

        var runSync = function (mode, buttonSelector) {
            var $btn = $(buttonSelector);
            $btn.prop("disabled", true);
            appAjaxRequest({
                url: '<?php echo_uri("settings/superops_sync_now"); ?>',
                type: "post",
                dataType: "json",
                timeout: 240000,
                data: {mode: mode},
                success: function (result) {
                    if (result.success) {
                        appAlert.success(result.message, {duration: 12000});
                        $("#superops-unmapped-assets-table").appTable({reload: true});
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

        $("#superops-sync-quick-btn").on("click", function () {
            runSync("quick", "#superops-sync-quick-btn");
        });

        $("#superops-sync-deep-btn").on("click", function () {
            runSync("deep", "#superops-sync-deep-btn");
        });

        $("#superops-load-assets-query-btn").on("click", function () {
            $("#superops_test_query").val($("#superops_assets_query").val());
        });

        $("#superops-load-companies-query-btn").on("click", function () {
            $("#superops_test_query").val($("#superops_companies_query").val());
        });

        $("#superops-test-query-btn").on("click", function () {
            var queryText = $.trim($("#superops_test_query").val());
            if (!queryText) {
                appAlert.error("Query is required.");
                return;
            }

            appAjaxRequest({
                url: '<?php echo_uri("settings/superops_test_query"); ?>',
                type: "post",
                dataType: "json",
                timeout: 180000,
                data: {
                    query: queryText,
                    variables: $("#superops_test_variables").val(),
                    superops_base_url: $("#superops_base_url").val(),
                    superops_api_token: $("#superops_api_token").val(),
                    superops_subdomain: $("#superops_subdomain").val(),
                    superops_graphql_endpoint: $("#superops_graphql_endpoint").val(),
                    superops_auth_header: $("#superops_auth_header").val(),
                    superops_auth_prefix: $("#superops_auth_prefix").val(),
                    superops_timeout_seconds: $("#superops_timeout_seconds").val()
                },
                success: function (result) {
                    if (result.success) {
                        appAlert.success(result.message + " (HTTP " + (result.http_code || "-") + ")", {duration: 10000});
                        $("#superops-test-query-result").text(result.preview || "{}").show();
                    } else {
                        appAlert.error(result.message, {duration: 15000});
                        $("#superops-test-query-result").text(result.message || "Query failed").show();
                    }
                },
                error: function () {
                    appAlert.error('<?php echo app_lang("error_occurred"); ?>');
                }
            });
        });

        $("#superops-unmapped-assets-table").appTable({
            source: '<?php echo_uri("settings/superops_unmapped_assets_data"); ?>',
            columns: [
                {title: 'Asset'},
                {title: 'Type'},
                {title: 'Serial'},
                {title: 'SuperOps Company ID'},
                {title: 'Status'},
                {title: 'Synced'}
            ],
            printColumns: [0, 1, 2, 3, 4, 5]
        });
    });
</script>
