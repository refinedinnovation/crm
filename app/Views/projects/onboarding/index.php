<div class="card">
    <div class="tab-title clearfix">
        <h4><?php echo app_lang('onboarding'); ?></h4>
        <?php if ($can_create_checklists): ?>
            <div class="title-button-group">
                <?php echo modal_anchor(get_uri("client_onboarding/modal_form"), "<i data-feather='plus-circle' class='icon-16'></i> " . app_lang('add_checklist'), array(
                    "class" => "btn btn-default",
                    "title" => app_lang('add_checklist'),
                    "data-post-client_id" => $client_id,
                    "data-post-project_id" => $project_id
                )); ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="table-responsive">
        <table id="project-onboarding-table" class="display" cellspacing="0" width="100%">
        </table>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        $("#project-onboarding-table").appTable({
            source: '<?php echo_uri("client_onboarding/list_data_for_project/" . $project_id) ?>',
            columns: [
                {title: '<?php echo app_lang("checklist"); ?>'},
                {title: '<?php echo app_lang("progress"); ?>', "class": "w200"},
                {title: '<?php echo app_lang("status"); ?>', "class": "w100"},
                {title: '<?php echo app_lang("assigned_to"); ?>'},
                {title: '<i data-feather="menu" class="icon-16"></i>', "class": "text-center option w150"}
            ]
        });
    });
</script>
