<div class="card">
    <div class="tab-title clearfix">
        <h4>Client Mailboxes</h4>
        <div class="title-button-group">
            <?php echo modal_anchor(get_uri("client_mailbox_settings/mailbox_modal_form"), "<i data-feather='plus-circle' class='icon-16'></i> Add mailbox profile", array("class" => "btn btn-default", "title" => "Add mailbox profile", "data-post-client_id" => $client_id)); ?>
        </div>
    </div>
    <div class="table-responsive">
        <table id="client-mailboxes-scoped-table" class="display" cellspacing="0" width="100%"></table>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        $("#client-mailboxes-scoped-table").appTable({
            source: '<?php echo_uri("client_mailbox_settings/mailbox_list_data/" . $client_id); ?>',
            columns: [
                {title: 'Profile'},
                {title: '<?php echo app_lang("client"); ?>'},
                {title: 'Incoming email'},
                {title: 'Incoming'},
                {title: 'Outgoing'},
                {title: '<?php echo app_lang("status"); ?>'},
                {title: '<i data-feather="menu" class="icon-16"></i>', "class": "text-center option w150"}
            ],
            printColumns: [0, 1, 2, 3, 4, 5]
        });

        $(document).on("click", ".mailbox-test", function() {
            var mailboxId = $(this).attr("data-id");
            appAjaxRequest({
                url: '<?php echo get_uri("client_mailbox_settings/test_mailbox"); ?>',
                type: "post",
                dataType: "json",
                data: {id: mailboxId},
                success: function(result) {
                    if (result.success) {
                        appAlert.success(result.message);
                    } else {
                        appAlert.error(result.message);
                    }
                },
                error: function() {
                    appAlert.error('<?php echo app_lang("error_occurred"); ?>');
                }
            });
        });
    });
</script>

