<div class="p20">
    <div class="d-flex justify-content-between align-items-center mb15">
        <h4 class="m0">Client Email Template Overrides</h4>
        <?php echo modal_anchor(get_uri("client_mailbox_settings/template_modal_form"), "<i data-feather='plus-circle' class='icon-16'></i> Add override", array("class" => "btn btn-default", "title" => "Add template override")); ?>
    </div>
    <div class="table-responsive">
        <table id="client-email-template-table" class="display" cellspacing="0" width="100%"></table>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        $("#client-email-template-table").appTable({
            source: '<?php echo_uri("client_mailbox_settings/template_list_data"); ?>',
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

