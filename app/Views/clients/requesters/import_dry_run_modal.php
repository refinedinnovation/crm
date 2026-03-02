<?php echo form_open("", array("id" => "requester-import-dry-run-form", "class" => "general-form", "role" => "form")); ?>
<div class="modal-body clearfix">
    <div class="container-fluid">
        <div class="alert alert-info">
            Dry run only. No requester records will be created or updated.
        </div>

        <div class="form-group mb15">
            <label class="mb5 fw-bold">Client</label>
            <div><?php echo esc($client_info->company_name); ?></div>
            <input type="hidden" id="requester-import-client-id" value="<?php echo (int) $client_id; ?>">
        </div>

        <div class="form-group mb15">
            <label for="requester_csv_file" class="mb5 fw-bold">Office365 CSV File</label>
            <input type="file" id="requester_csv_file" name="requester_csv_file" class="form-control" accept=".csv,text/csv">
            <div class="text-off small mt5">Supported format: Office365 user export CSV.</div>
        </div>

        <div id="requester-import-dry-run-result"></div>
    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang('close'); ?></button>
    <button type="button" class="btn btn-default" id="requester-import-execute-btn"><span data-feather="upload-cloud" class="icon-16"></span> Import</button>
    <button type="button" class="btn btn-primary" id="requester-dry-run-analyze-btn"><span data-feather="search" class="icon-16"></span> Analyze CSV</button>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
    $(document).ready(function() {
        $("#requester-dry-run-analyze-btn").on("click", function() {
            var fileInput = document.getElementById("requester_csv_file");
            if (!fileInput || !fileInput.files || !fileInput.files.length) {
                appAlert.error("Please select a CSV file.");
                return false;
            }

            var formData = new FormData();
            formData.append("requester_csv_file", fileInput.files[0]);

            var clientId = $("#requester-import-client-id").val();
            appLoader.show({container: "#requester-import-dry-run-result", css: "left:0;"});

            $.ajax({
                url: "<?php echo get_uri('clients/requester_import_dry_run_preview'); ?>/" + clientId,
                type: "POST",
                data: formData,
                processData: false,
                contentType: false,
                dataType: "json",
                success: function(result) {
                    appLoader.hide();
                    if (result && result.success) {
                        $("#requester-import-dry-run-result").html(result.data || "");
                        appAlert.success(result.message || "Dry run complete.");
                        feather.replace();
                    } else {
                        appAlert.error((result && result.message) ? result.message : "Unable to analyze CSV.");
                    }
                },
                error: function() {
                    appLoader.hide();
                    appAlert.error("Unable to analyze CSV.");
                }
            });

            return false;
        });

        $("#requester-import-execute-btn").on("click", function() {
            var fileInput = document.getElementById("requester_csv_file");
            if (!fileInput || !fileInput.files || !fileInput.files.length) {
                appAlert.error("Please select a CSV file.");
                return false;
            }

            if (!confirm("Proceed with import? This will create/update requesters for this client.")) {
                return false;
            }

            var formData = new FormData();
            formData.append("requester_csv_file", fileInput.files[0]);

            var clientId = $("#requester-import-client-id").val();
            appLoader.show({container: "#requester-import-dry-run-result", css: "left:0;"});

            $.ajax({
                url: "<?php echo get_uri('clients/requester_import_execute'); ?>/" + clientId,
                type: "POST",
                data: formData,
                processData: false,
                contentType: false,
                dataType: "json",
                success: function(result) {
                    appLoader.hide();
                    if (result && result.success) {
                        appAlert.success(result.message || "Import completed.");
                        if ($.fn.DataTable.isDataTable("#client-requesters-table")) {
                            $("#client-requesters-table").DataTable().ajax.reload();
                        }
                    } else {
                        appAlert.error((result && result.message) ? result.message : "Import failed.");
                    }
                },
                error: function() {
                    appLoader.hide();
                    appAlert.error("Import failed.");
                }
            });

            return false;
        });
    });
</script>
