<div class="table-responsive">
    <table id="engineer-time-summary-table" class="display" cellspacing="0" width="100%"></table>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        var dynamicDates = getDynamicDates();

        $("#engineer-time-summary-table").appTable({
            source: '<?php echo_uri("tickets/tickets_engineer_time_summary_data"); ?>',
            order: [[0, "asc"]],
            filterDropdown: [
                {name: "member_id", class: "w220", options: <?php echo $team_members_dropdown; ?>}
            ],
            singleDatepicker: [{
                name: "work_date",
                defaultText: "Work date",
                options: [
                    {value: dynamicDates.today, text: "Today"},
                    {value: dynamicDates.yesterday, text: "Yesterday"}
                ]
            }],
            columns: [
                {title: "Engineer"},
                {title: "Total hours logged", "class": "w15p text-right"},
                {title: "Tickets touched", "class": "w12p text-right"},
                {title: "Avg time per ticket", "class": "w15p text-right"},
                {title: "Unlogged working hours", "class": "w16p text-right"},
                {title: "Flag", "class": "w12p"}
            ],
            printColumns: [0, 1, 2, 3, 4, 5],
            xlsColumns: [0, 1, 2, 3, 4, 5]
        });
    });
</script>
