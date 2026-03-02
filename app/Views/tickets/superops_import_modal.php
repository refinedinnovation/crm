<?php
$client_id = isset($client_id) ? (int) $client_id : 0;
?>
<?php echo form_open("", array("id" => "superops-ticket-import-form", "class" => "general-form", "role" => "form")); ?>
<div class="modal-body clearfix">
    <div class="container-fluid">
        <div class="alert alert-info">
            SuperOps ticket migration for client #<?php echo $client_id; ?>. Start with dry run to validate mapping before import.
        </div>
        <input type="hidden" id="superops_import_client_id" name="client_id" value="<?php echo $client_id; ?>">

        <div class="form-group mb15">
            <label for="superops_csv_file" class="mb5 fw-bold">SuperOps Tickets CSV</label>
            <input type="file" id="superops_csv_file" name="superops_csv_file" class="form-control" accept=".csv,text/csv">
            <div class="text-off small mt5">Required minimum fields: ticket id and title/subject. Client scope comes from the selected client.</div>
        </div>

        <div id="superops-ticket-import-result"></div>
    </div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang('close'); ?></button>
    <button type="button" class="btn btn-default" id="superops-ticket-import-execute-btn"><span data-feather="upload-cloud" class="icon-16"></span> Import</button>
    <button type="button" class="btn btn-primary" id="superops-ticket-import-dry-run-btn"><span data-feather="search" class="icon-16"></span> Dry Run</button>
</div>
<?php echo form_close(); ?>

<script>
    $(document).ready(function() {
        function getCsvFile() {
            var fileInput = document.getElementById("superops_csv_file");
            if (!fileInput || !fileInput.files || !fileInput.files.length) {
                appAlert.error("Please select a CSV file.");
                return null;
            }
            return fileInput.files[0];
        }

        function runSuperopsRequest(url, successMessage) {
            var file = getCsvFile();
            if (!file) {
                return false;
            }

            var formData = new FormData();
            formData.append("superops_csv_file", file);
            formData.append("client_id", $("#superops_import_client_id").val() || "0");
            appLoader.show({container: "#superops-ticket-import-result", css: "left:0;"});

            $.ajax({
                url: url,
                type: "POST",
                data: formData,
                processData: false,
                contentType: false,
                dataType: "json",
                success: function(result) {
                    appLoader.hide();
                    if (result && result.success) {
                        if (result.data) {
                            $("#superops-ticket-import-result").html(result.data);
                            feather.replace();
                        }
                        appAlert.success(result.message || successMessage);
                        if ($.fn.DataTable.isDataTable("#ticket-table")) {
                            $("#ticket-table").DataTable().ajax.reload(null, false);
                        }
                    } else {
                        appAlert.error((result && result.message) ? result.message : "Request failed.");
                    }
                },
                error: function() {
                    appLoader.hide();
                    appAlert.error("Request failed.");
                }
            });
            return false;
        }

        $("#superops-ticket-import-dry-run-btn").on("click", function() {
            return runSuperopsRequest("<?php echo get_uri('tickets/superops_import_dry_run_preview'); ?>/" + (<?php echo $client_id; ?>), "Dry run completed.");
        });

        $("#superops-ticket-import-execute-btn").on("click", function() {
            if (!confirm("Proceed with SuperOps ticket import?")) {
                return false;
            }
            return runSuperopsRequest("<?php echo get_uri('tickets/superops_import_execute'); ?>/" + (<?php echo $client_id; ?>), "Import completed.");
        });
    });
</script>
