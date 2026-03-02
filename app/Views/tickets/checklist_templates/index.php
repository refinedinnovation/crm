<div id="page-content" class="page-wrapper clearfix">
    <div class="card">
        <div class="page-title clearfix">
            <h1>Ticket Checklist Templates</h1>
            <div class="title-button-group">
                <?php echo modal_anchor(get_uri("tickets/checklist_template_modal_form"), "<i data-feather='plus-circle' class='icon-16'></i> Add template", array("class" => "btn btn-default", "title" => "Add checklist template")); ?>
            </div>
        </div>
        <div class="table-responsive">
            <table id="ticket-checklist-template-table" class="display" width="100%"></table>
        </div>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function () {
        $("#ticket-checklist-template-table").appTable({
            source: '<?php echo_uri("tickets/checklist_template_list_data"); ?>',
            columns: [
                {title: "Title"},
                {title: "Triage Scope"},
                {title: "Keywords"},
                {title: "Close Gate", class: "w20p"},
                {title: "<i data-feather='menu' class='icon-16'></i>", class: "text-center option w120"}
            ]
        });
    });
</script>
