<div class="card">
    <div class="card-header">
        <div class="row">
            <div class="col-md-9">
                <h4><i data-feather="clipboard" class="icon-16"></i> <?php echo app_lang('client_onboarding'); ?></h4>
            </div>
            <?php if (isset($can_create_checklists) && $can_create_checklists): ?>
            <div class="col-md-3">
                <div class="float-end">
                    <?php echo modal_anchor(get_uri("client_onboarding/modal_form"), "<i data-feather='plus-circle' class='icon-16'></i> " . app_lang('add_checklist'), array("class" => "btn btn-primary", "title" => app_lang('add_checklist'))); ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="table-responsive">
        <table id="client-onboarding-table" class="display" cellspacing="0" width="100%">
        </table>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        $("#client-onboarding-table").appTable({
            source: '<?php echo_uri("client_onboarding/list_data") ?>',
            filterDropdown: [
                {name: "status", class: "w200", options: <?php echo json_encode([
                    ["id" => "", "text" => "- " . app_lang('status') . " -"],
                    ["id" => "not_started", "text" => app_lang('not_started')],
                    ["id" => "in_progress", "text" => app_lang('in_progress')],
                    ["id" => "completed", "text" => app_lang('completed')]
                ]); ?>}
            ],
            columns: [
                {title: '<?php echo app_lang("client"); ?>'},
                {title: '<?php echo app_lang("checklist"); ?>'},
                {title: '<?php echo app_lang("progress"); ?>', "class": "w200"},
                {title: '<?php echo app_lang("status"); ?>', "class": "w100"},
                {title: '<?php echo app_lang("assigned_to"); ?>'},
                {title: '<?php echo app_lang("due_date"); ?>', "class": "w120"},
                {title: '<i data-feather="menu" class="icon-16"></i>', "class": "text-center option w150"}
            ],
            printColumns: [0, 1, 3, 4, 5],
            xlsColumns: [0, 1, 3, 4, 5]
        });
    });
</script>
