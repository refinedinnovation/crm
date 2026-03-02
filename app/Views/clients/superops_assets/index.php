<div class="card mb20">
    <div class="card-header">
        <h4 class="m0">SuperOps Asset Mapping</h4>
    </div>
    <div class="card-body">
        <?php echo form_open(get_uri("clients/save_superops_client_link"), array("id" => "client-superops-link-form", "class" => "general-form", "role" => "form")); ?>
        <input type="hidden" name="client_id" value="<?php echo $client_id; ?>" />

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Linked SuperOps company</label>
                <div class="col-md-9">
                    <?php echo form_dropdown("superops_company_id", $superops_companies_dropdown, array($link_info && $link_info->id ? $link_info->superops_company_id : ""), "class='select2' id='superops_company_id'"); ?>
                    <small class="text-off">Map this client to one SuperOps company to surface the correct assets.</small>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3"></label>
                <div class="col-md-9">
                    <button type="submit" class="btn btn-primary"><span data-feather='check-circle' class='icon-16'></span> Save mapping</button>
                    <button type="button" class="btn btn-default" id="sync-superops-assets-btn"><span data-feather='refresh-cw' class='icon-16'></span> Sync now</button>
                    <a href="<?php echo get_uri("settings/integration/superops"); ?>" class="btn btn-default">Open integration settings</a>
                </div>
            </div>
        </div>
        <?php echo form_close(); ?>
    </div>
</div>

<div class="card">
    <div class="tab-title clearfix">
        <h4>Client Assets</h4>
    </div>
    <div class="table-responsive">
        <table id="client-superops-assets-table" class="display" cellspacing="0" width="100%"></table>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        $("#superops_company_id").select2();

        $("#client-superops-link-form").appForm({
            isModal: false,
            onSuccess: function (result) {
                appAlert.success(result.message, {duration: 8000});
                $("#client-superops-assets-table").appTable({reload: true});
            }
        });

        $("#sync-superops-assets-btn").on("click", function () {
            appAjaxRequest({
                url: '<?php echo_uri("clients/trigger_superops_sync"); ?>',
                type: "post",
                dataType: "json",
                data: {client_id: <?php echo (int) $client_id; ?>},
                success: function (result) {
                    if (result.success) {
                        appAlert.success(result.message, {duration: 12000});
                        $("#client-superops-assets-table").appTable({reload: true});
                    } else {
                        appAlert.error(result.message, {duration: 12000});
                    }
                },
                error: function () {
                    appAlert.error('<?php echo app_lang("error_occurred"); ?>');
                }
            });
        });

        $("#client-superops-assets-table").appTable({
            source: '<?php echo_uri("clients/superops_assets_list_data/" . $client_id); ?>',
            columns: [
                {title: 'Asset'},
                {title: 'Type'},
                {title: 'Serial'},
                {title: 'Status'},
                {title: 'Last Seen'},
                {title: 'Synced'}
            ],
            printColumns: [0, 1, 2, 3, 4, 5]
        });
    });
</script>
