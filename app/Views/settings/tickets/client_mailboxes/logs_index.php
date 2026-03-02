<div class="p20">
    <div class="d-flex justify-content-between align-items-center mb15">
        <h4 class="m0">Mailbox Processing Logs</h4>
    </div>
    <div class="table-responsive">
        <table id="client-mailbox-logs-table" class="display" cellspacing="0" width="100%"></table>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        var logsFilterDropdown = [
            {name: "client_id", class: "w250", options: <?php echo $clients_dropdown; ?>},
            {name: "status", class: "w200", options: <?php echo $status_dropdown; ?>},
            {name: "time_window", class: "w200", options: <?php echo $time_window_dropdown; ?>}
        ];

        $("#client-mailbox-logs-table").appTable({
            source: '<?php echo_uri("client_mailbox_settings/logs_list_data"); ?>',
            filterDropdown: logsFilterDropdown,
            columns: [
                {title: '<?php echo app_lang("date"); ?>'},
                {title: 'Run type'},
                {title: '<?php echo app_lang("client"); ?>'},
                {title: 'Mailbox'},
                {title: '<?php echo app_lang("status"); ?>'},
                {title: 'Counts'},
                {title: 'Error details'}
            ],
            order: [[0, "desc"]],
            printColumns: [0, 1, 2, 3, 4, 5, 6]
        });
    });
</script>
