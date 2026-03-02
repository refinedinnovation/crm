<?php echo form_open(get_uri("clients/save_manual_asset"), array("id" => "manual-asset-form", "class" => "general-form", "role" => "form")); ?>
<div class="modal-body clearfix">
    <div class="container-fluid">
        <div class="form-group">
            <div class="row">
                <label class="col-md-3"><?php echo app_lang("client"); ?></label>
                <div class="col-md-9">
                    <?php echo form_dropdown("client_id", $clients_dropdown, "", "class='select2' data-rule-required='true' data-msg-required='" . app_lang("field_required") . "'"); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Asset name</label>
                <div class="col-md-9"><?php echo form_input(array("name" => "asset_name", "class" => "form-control", "data-rule-required" => true)); ?></div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Hostname</label>
                <div class="col-md-9"><?php echo form_input(array("name" => "host_name", "class" => "form-control")); ?></div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">OS</label>
                <div class="col-md-9"><?php echo form_input(array("name" => "os_name", "class" => "form-control")); ?></div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Type</label>
                <div class="col-md-9"><?php echo form_input(array("name" => "asset_type", "class" => "form-control", "placeholder" => "Server, Laptop, Network Device")); ?></div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Serial</label>
                <div class="col-md-9"><?php echo form_input(array("name" => "serial_number", "class" => "form-control")); ?></div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Status</label>
                <div class="col-md-9"><?php echo form_dropdown("status", array("ONLINE" => "ONLINE", "OFFLINE" => "OFFLINE", "UNKNOWN" => "UNKNOWN"), "UNKNOWN", "class='select2'"); ?></div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Patch status</label>
                <div class="col-md-9"><?php echo form_input(array("name" => "patch_status", "class" => "form-control", "placeholder" => "Fully Patched / Pending Reboot / Install Pending")); ?></div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Last login user</label>
                <div class="col-md-9"><?php echo form_input(array("name" => "last_logged_in_by", "class" => "form-control")); ?></div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Last seen</label>
                <div class="col-md-9"><?php echo form_input(array("name" => "last_seen_at", "class" => "form-control", "placeholder" => "YYYY-MM-DD HH:MM:SS")); ?></div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Requester</label>
                <div class="col-md-9" id="manual-requester-wrap">
                    <?php echo form_dropdown("requester_id", array("" => "- Unassigned -"), "", "id='manual_requester_id' class='select2'"); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Ticket</label>
                <div class="col-md-9" id="manual-ticket-wrap">
                    <?php echo form_dropdown("ticket_id", array("" => "- Unlinked -"), "", "id='manual_ticket_id' class='select2'"); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Notes</label>
                <div class="col-md-9"><?php echo form_textarea(array("name" => "notes", "class" => "form-control", "rows" => 3)); ?></div>
            </div>
        </div>
    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather='x' class='icon-16'></span> <?php echo app_lang('close'); ?></button>
    <button type="submit" class="btn btn-primary"><span data-feather='check-circle' class='icon-16'></span> <?php echo app_lang('save'); ?></button>
</div>
<?php echo form_close(); ?>

<script>
    $(document).ready(function () {
        $("#manual-asset-form .select2").select2();
        $("select[name='client_id']").on("change", function () {
            var clientId = $(this).val();
            if (!clientId) {
                $("#manual_requester_id").html("<option value=''>- Unassigned -</option>").trigger("change");
                $("#manual_ticket_id").html("<option value=''>- Unlinked -</option>").trigger("change");
                return;
            }

            appAjaxRequest({
                url: "<?php echo_uri('clients/get_client_requesters_suggestion'); ?>/" + clientId,
                dataType: "json",
                success: function (result) {
                    var html = "";
                    $.each(result, function (i, item) {
                        html += "<option value='" + item.id + "'>" + item.text + "</option>";
                    });
                    $("#manual_requester_id").html(html).trigger("change");
                }
            });

            appAjaxRequest({
                url: "<?php echo_uri('clients/get_client_tickets_suggestion'); ?>/" + clientId,
                dataType: "json",
                success: function (result) {
                    var html = "";
                    $.each(result, function (i, item) {
                        html += "<option value='" + item.id + "'>" + item.text + "</option>";
                    });
                    $("#manual_ticket_id").html(html).trigger("change");
                }
            });
        });

        $("#manual-asset-form").appForm({
            onSuccess: function (result) {
                appAlert.success(result.message, {duration: 8000});
                $("#superops-global-assets-table").appTable({reload: true});
            }
        });
    });
</script>
