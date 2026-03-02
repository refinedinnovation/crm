<div class="card">
    <div class="tab-title clearfix">
        <h4>Client Email Template Overrides</h4>
        <div class="title-button-group">
            <?php echo modal_anchor(get_uri("client_mailbox_settings/template_modal_form"), "<i data-feather='plus-circle' class='icon-16'></i> Add override", array("class" => "btn btn-default", "title" => "Add template override", "data-post-client_id" => $client_id)); ?>
        </div>
    </div>
    <div class="table-responsive">
        <table id="client-email-template-scoped-table" class="display" cellspacing="0" width="100%"></table>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        $("#client-email-template-scoped-table").appTable({
            source: '<?php echo_uri("client_mailbox_settings/template_list_data/" . $client_id); ?>',
            columns: [
                {title: '<?php echo app_lang("client"); ?>'},
                {title: 'Template'},
                {title: '<?php echo app_lang("language"); ?>'},
                {title: '<?php echo app_lang("subject"); ?>'},
                {title: '<i data-feather="menu" class="icon-16"></i>', "class": "text-center option w100"}
            ],
            printColumns: [0, 1, 2, 3]
        });
    });
</script>

