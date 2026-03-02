<div id="page-content" class="page-wrapper clearfix">
    <div class="card">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h4><i data-feather="clipboard" class="icon-16 me-2"></i> <?php echo app_lang('my_onboarding'); ?></h4>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table id="client-my-onboarding-table" class="display" cellspacing="0" width="100%">
            </table>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        $("#client-my-onboarding-table").appTable({
            source: '<?php echo_uri("client_onboarding/list_data_for_client") ?>',
            filterDropdown: [
                {name: "status", class: "w200", options: <?php echo json_encode([
                    ["id" => "", "text" => "- " . app_lang('status') . " -"],
                    ["id" => "not_started", "text" => app_lang('not_started')],
                    ["id" => "in_progress", "text" => app_lang('in_progress')],
                    ["id" => "completed", "text" => app_lang('completed')]
                ]); ?>}
            ],
            columns: [
                {title: '<?php echo app_lang("checklist"); ?>'},
                {title: '<?php echo app_lang("progress"); ?>', "class": "w200"},
                {title: '<?php echo app_lang("status"); ?>', "class": "w120"},
                {title: '<?php echo app_lang("due_date"); ?>', "class": "w120"},
                {title: '<i data-feather="menu" class="icon-16"></i>', "class": "text-center option w100"}
            ]
        });
    });
</script>
