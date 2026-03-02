<div id="page-content" class="page-wrapper clearfix">
    <div class="card grid-button">
        <div class="page-title clearfix projects-page">
            <h1><?php echo app_lang('projects'); ?></h1>
            <div class="title-button-group">
                <?php
                if ($can_create_projects) {
                    if ($can_edit_projects) {
                        echo modal_anchor(get_uri("labels/modal_form"), "<i data-feather='tag' class='icon-16'></i> " . app_lang('manage_labels'), array("class" => "btn btn-default", "title" => app_lang('manage_labels'), "data-post-type" => "project"));
                    }
                    
                    echo modal_anchor(get_uri("projects/import_modal_form"), "<i data-feather='upload' class='icon-16'></i> " . app_lang('import_projects'), array("class" => "btn btn-default", "title" => app_lang('import_projects')));

                    echo modal_anchor(get_uri("projects/modal_form"), "<i data-feather='plus-circle' class='icon-16'></i> " . app_lang('add_project'), array("class" => "btn btn-default", "title" => app_lang('add_project')));
                }
                ?>
            </div>
        </div>
        <div class="table-responsive">
            <table id="project-table" class="display" cellspacing="0" width="100%">            
            </table>
        </div>
    </div>
</div>

<style>
    #page-content .card.grid-button {
        border: 1px solid #d8e1ee;
        border-radius: 14px;
        box-shadow: 0 10px 26px rgba(18, 42, 76, 0.06);
        overflow: hidden;
    }

    #page-content .projects-page {
        padding: 18px 22px;
        border-bottom: 1px solid #e3ebf5;
        background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
    }

    #page-content .projects-page h1 {
        color: #1f3d60;
        font-weight: 650;
        font-size: 24px;
        letter-spacing: 0;
    }

    #page-content .projects-page .title-button-group .btn {
        border-radius: 10px;
        border-color: #d3dfef;
        color: #345b83;
        font-weight: 500;
        transition: all 0.18s ease;
    }

    #page-content .projects-page .title-button-group .btn:hover {
        background: #eef5ff;
        border-color: #b8cbe5;
        color: #1c3f66;
    }

    #project-table_wrapper .table_tools {
        padding: 12px 22px;
        border-bottom: 1px solid #e9eff7;
        background: #f9fbfe;
    }

    #project-table_wrapper .dataTables_filter input[type="search"] {
        border: 1px solid #d4e0ef;
        border-radius: 10px;
        height: 40px;
        padding-left: 14px;
        min-width: 220px;
        background: #ffffff;
    }

    #project-table_wrapper .dt-button,
    #project-table_wrapper .btn-default {
        border-radius: 10px;
    }

    #project-table thead th {
        border-top: 0;
        border-bottom: 1px solid #dfe8f4;
        background: #f7faff;
        color: #4a6280;
        font-weight: 600;
        letter-spacing: 0.05em;
        font-size: 12px;
        text-transform: none;
    }

    #project-table tbody td {
        padding-top: 13px;
        padding-bottom: 13px;
        border-top-color: #eef2f7;
        color: #5a6f88;
        font-size: 15px;
        font-weight: 450;
        vertical-align: middle;
    }

    #project-table tbody tr:hover {
        background: #f9fcff;
    }

    #project-table tbody td a {
        color: #3576a9;
        font-weight: 470;
        font-size: 14px;
    }

    #project-table tbody td:first-child,
    #project-table tbody td:nth-child(3),
    #project-table tbody td:nth-child(5),
    #project-table tbody td:nth-child(7) {
        color: #6f8096;
        font-weight: 500;
    }

    #project-table .progress {
        height: 9px;
        border-radius: 999px;
        background: #edf2f8;
        margin-bottom: 0;
        overflow: hidden;
    }

    #project-table .progress .progress-bar {
        border-radius: 999px;
        box-shadow: inset 0 -1px 0 rgba(0, 0, 0, 0.08);
    }

    #project-table td.option a {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        border: 1px solid #d8e2ef;
        background: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.18s ease;
    }

    #project-table td.option a:hover {
        border-color: #b4c8e0;
        background: #f2f7ff;
    }

    #project-table td.option a.delete:hover {
        border-color: #f2c2c2;
        background: #fff4f4;
    }

    #project-table tbody td:nth-child(10) {
        color: #49627f;
        font-weight: 500;
    }

    #project-table tbody td:nth-child(10):not(:empty) {
        position: relative;
    }

    #project-table tbody td:nth-child(10)::before {
        content: "";
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #9cb0c8;
        margin-right: 8px;
        vertical-align: middle;
    }
</style>

<script type="text/javascript">
    $(document).ready(function () {
        var optionVisibility = false;
        if ("<?php echo ($can_edit_projects || $can_delete_projects); ?>") {
            optionVisibility = true;
        }


        var ignoreSavedFilter = false;
<?php if (isset($selected_status_id) && $selected_status_id) { ?>
            ignoreSavedFilter = true;
<?php } ?>

        var dynamicDates = getDynamicDates();
        $("#project-table").appTable({
            source: '<?php echo_uri("projects/list_data") ?>',
            serverSide: true,
            smartFilterIdentity: "all_projects_list", //a to z and _ only. should be unique to avoid conflicts 
            ignoreSavedFilter: ignoreSavedFilter,
            multiSelect: [
                {
                    name: "status_id",
                    text: "<?php echo app_lang('status'); ?>",
                    options: <?php echo view("project_status/project_status_dropdown", array("project_statuses" => $project_statuses, "selected_status_id" => $selected_status_id, "exclude_completed_by_default" => true)); ?>
                }
            ],
            filterDropdown: [{name: "project_label", class: "w200", options: <?php echo $project_labels_dropdown; ?>}, <?php echo $custom_field_filters; ?>],
            rangeDatepicker: [{startDate: {name: "start_date_from", value: ""}, endDate: {name: "start_date_to", value: ""}, showClearButton: true, label: "<?php echo app_lang('start_date'); ?>", ranges: ['this_month', 'last_month', 'this_year', 'last_year', 'next_7_days', 'next_month']}],
            singleDatepicker: [{name: "deadline", defaultText: "<?php echo app_lang('deadline') ?>",
                    options: [
                        {value: "expired", text: "<?php echo app_lang('expired') ?>"},
                        {value: dynamicDates.today, text: "<?php echo app_lang('today') ?>"},
                        {value: dynamicDates.tomorrow, text: "<?php echo app_lang('tomorrow') ?>"},
                        {value: dynamicDates.in_next_7_days, text: "<?php echo sprintf(app_lang('in_number_of_days'), 7); ?>"},
                        {value: dynamicDates.in_next_15_days, text: "<?php echo sprintf(app_lang('in_number_of_days'), 15); ?>"}
                    ]}],
            columns: [
                {title: '<?php echo app_lang("id") ?>', "class": "w50", order_by: "id"},
                {title: '<?php echo app_lang("title") ?>', "class": "all", order_by: "title"},
                {title: '<?php echo app_lang("client") ?>', "class": "w10p", order_by: "company_name"},
                {visible: optionVisibility, title: '<?php echo app_lang("price") ?>', "class": "w10p text-right", order_by: "price"},
                {visible: false, searchable: false, order_by: "start_date"},
                {title: '<?php echo app_lang("start_date") ?>', "class": "w10p", "iDataSort": 4},
                {visible: false, searchable: false, order_by: "deadline"},
                {title: '<?php echo app_lang("deadline") ?>', "class": "w10p", "iDataSort": 6},
                {title: '<?php echo app_lang("progress") ?>', "class": "w10p"},
                {title: '<?php echo app_lang("status") ?>', "class": "w10p", order_by: "status"}
<?php echo $custom_field_headers; ?>,
                {visible: optionVisibility, title: '<i data-feather="menu" class="icon-16"></i>', "class": "text-center option w100"}
            ],
            order: [[1, "desc"]],
            printColumns: combineCustomFieldsColumns([0, 1, 2, 3, 5, 7, 8, 9], '<?php echo $custom_field_headers; ?>'),
            xlsColumns: combineCustomFieldsColumns([0, 1, 2, 3, 5, 7, 8, 9], '<?php echo $custom_field_headers; ?>')
        });
    });
</script>
