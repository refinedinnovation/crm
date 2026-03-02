<?php
$total_tasks = 0;
$completed_tasks = 0;
$in_progress_tasks = 0;
$overdue_tasks = 0;

$task_labels = array();
$task_counts = array();
$task_colors = array();

if (!empty($task_statuses)) {
    foreach ($task_statuses as $status) {
        $count = (int) ($status->total ?? 0);
        $key = $status->key_name ?? "";

        $total_tasks += $count;
        if ($key === "done" || (int) ($status->status_id ?? 0) === 3) {
            $completed_tasks += $count;
        }
        if ($key === "in_progress") {
            $in_progress_tasks += $count;
        }
        if ($key === "to_do") {
            $overdue_tasks += $count;
        }

        $task_labels[] = $key ? app_lang($key) : ($status->title ?? "-");
        $task_counts[] = $count;
        $task_colors[] = $status->color ?: "#6f7f92";
    }
}

$status_text = $project_info->title_language_key ? app_lang($project_info->title_language_key) : $project_info->status_title;
$project_type_text = $project_info->project_type === "client_project" ? "Client Project" : "Internal Project";
$start_date_text = is_date_exists($project_info->start_date) ? format_to_date($project_info->start_date, false) : "-";
$deadline_text = is_date_exists($project_info->deadline) ? format_to_date($project_info->deadline, false) : "-";

$deadline_risk = "On Track";
if (is_date_exists($project_info->deadline)) {
    $today = strtotime(get_my_local_time('Y-m-d'));
    $deadline = strtotime($project_info->deadline);
    $days_left = (int) floor(($deadline - $today) / 86400);

    if ($days_left < 0) {
        $deadline_risk = "Overdue";
    } elseif ($days_left <= 3) {
        $deadline_risk = "At Risk";
    }
}
?>

<style type="text/css">
    .overview-executive {
        --ex-ink: #21384f;
        --ex-muted: #678099;
        --ex-border: #dbe5f0;
        --ex-soft: #f6f9fc;
        --ex-blue-a: #0f2f55;
        --ex-blue-b: #24568f;
    }

    .overview-executive .ex-card {
        border: 1px solid var(--ex-border);
        border-radius: 12px;
        background: #fff;
        box-shadow: 0 2px 8px rgba(18, 37, 58, 0.07);
        margin-bottom: 14px;
    }

    .overview-executive .ex-card-head {
        padding: 12px 16px;
        border-bottom: 1px solid #e8eef5;
        background: #f8fbff;
        font-size: 12px;
        font-weight: 700;
        color: #4f687f;
        text-transform: uppercase;
        letter-spacing: 0.07em;
    }

    .overview-executive .ex-card-body {
        padding: 15px;
    }

    .overview-executive .ex-header {
        background: linear-gradient(135deg, var(--ex-blue-a), var(--ex-blue-b));
        border: 1px solid #1f4d81;
        color: #edf4fc;
        border-radius: 14px;
        padding: 20px;
        box-shadow: 0 10px 26px rgba(10, 34, 62, 0.2);
        margin-bottom: 14px;
    }

    .overview-executive .ex-header-title {
        font-size: 34px;
        font-weight: 700;
        line-height: 1.12;
        color: #fff;
        margin: 0 0 10px;
        letter-spacing: -0.01em;
    }

    .overview-executive .ex-header-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 14px;
    }

    .overview-executive .ex-chip {
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.22);
        border-radius: 18px;
        padding: 5px 10px;
        font-size: 12px;
        line-height: 1;
    }

    .overview-executive .ex-kpi-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 10px;
    }

    .overview-executive .ex-kpi {
        border: 1px solid rgba(255, 255, 255, 0.18);
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.1);
        padding: 11px 12px;
    }

    .overview-executive .ex-kpi-label {
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: rgba(236, 244, 255, 0.86);
        margin-bottom: 3px;
    }

    .overview-executive .ex-kpi-value {
        font-size: 22px;
        font-weight: 700;
        color: #fff;
        line-height: 1.1;
    }

    .overview-executive .ex-graph-card {
        border: 1px solid #e3ebf4;
        border-radius: 10px;
        background: #fbfdff;
        padding: 12px;
    }

    .overview-executive .ex-graphs-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }

    .overview-executive .ex-progress-panel {
        background: var(--ex-soft);
        border: 1px solid #e0e8f2;
        border-radius: 10px;
        padding: 12px;
        text-align: center;
    }

    .overview-executive .ex-progress-label {
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #5f7892;
        margin-bottom: 6px;
    }

    .overview-executive .ex-progress-chart-wrap {
        height: 170px;
        position: relative;
    }

    .overview-executive .ex-taskmix-panel {
        background: #fff;
        border: 1px solid #e0e8f2;
        border-radius: 10px;
        padding: 12px;
    }

    .overview-executive .ex-taskmix-chart-wrap {
        height: 170px;
        position: relative;
    }

    .overview-executive .ex-milestone-wrap {
        border: 1px solid #d7e3ef;
        background: linear-gradient(180deg, #f4f8fc, #ebf2f9);
        border-radius: 10px;
        padding: 12px;
    }

    .overview-executive .ex-members-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
    }

    .overview-executive .ex-member {
        border: 1px solid #e0e8f2;
        border-radius: 10px;
        background: #fbfdff;
        padding: 10px;
        display: flex;
        align-items: center;
        gap: 10px;
        min-height: 66px;
    }

    .overview-executive .ex-member .avatar {
        flex-shrink: 0;
    }

    .overview-executive .ex-member-name {
        font-size: 13px;
        font-weight: 600;
        line-height: 1.2;
        color: #24394f;
        margin-bottom: 2px;
    }

    .overview-executive .ex-member-role {
        font-size: 11px;
        color: #70879e;
        line-height: 1.2;
    }

    @media (max-width: 1199px) {
        .overview-executive .ex-kpi-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .overview-executive .ex-members-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 991px) {
        .overview-executive .ex-graphs-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .overview-executive .ex-members-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .overview-executive .ex-header-title {
            font-size: 28px;
        }
    }

    @media (max-width: 575px) {
        .overview-executive .ex-kpi-grid,
        .overview-executive .ex-graphs-grid,
        .overview-executive .ex-members-grid {
            grid-template-columns: 1fr;
        }

        .overview-executive .ex-header-title {
            font-size: 24px;
        }
    }
</style>

<div class="clearfix default-bg overview-executive">
    <div class="ex-header">
        <h2 class="ex-header-title"><?php echo htmlspecialchars($project_info->title); ?></h2>

        <div class="ex-header-meta">
            <span class="ex-chip"><?php echo app_lang('status'); ?>: <?php echo $status_text; ?></span>
            <span class="ex-chip"><?php echo app_lang('project_type'); ?>: <?php echo $project_type_text; ?></span>
            <?php if ($project_info->project_type === "client_project" && $project_info->company_name) { ?>
                <span class="ex-chip"><?php echo app_lang('client'); ?>: <?php echo htmlspecialchars($project_info->company_name); ?></span>
            <?php } ?>
        </div>

        <div class="ex-kpi-grid">
            <div class="ex-kpi">
                <div class="ex-kpi-label"><?php echo app_lang('progress'); ?></div>
                <div class="ex-kpi-value"><?php echo (int) $project_progress; ?>%</div>
            </div>
            <div class="ex-kpi">
                <div class="ex-kpi-label"><?php echo app_lang('tasks'); ?></div>
                <div class="ex-kpi-value"><?php echo $completed_tasks; ?> / <?php echo $total_tasks; ?></div>
            </div>
            <div class="ex-kpi">
                <div class="ex-kpi-label"><?php echo app_lang('start_date'); ?></div>
                <div class="ex-kpi-value"><?php echo $start_date_text; ?></div>
            </div>
            <div class="ex-kpi">
                <div class="ex-kpi-label"><?php echo app_lang('deadline'); ?></div>
                <div class="ex-kpi-value"><?php echo $deadline_text; ?></div>
            </div>
            <div class="ex-kpi">
                <div class="ex-kpi-label"><?php echo app_lang('hours'); ?></div>
                <div class="ex-kpi-value"><?php echo $total_project_hours; ?></div>
            </div>
        </div>
    </div>

    <div class="ex-card">
        <div class="ex-card-head"><?php echo app_lang('description'); ?></div>
        <div class="ex-card-body">
            <?php if ($project_info->description) { ?>
                <?php echo custom_nl2br(link_it(process_images_from_content($project_info->description))); ?>
            <?php } else { ?>
                <span class="text-muted"><?php echo app_lang('no_record_found'); ?></span>
            <?php } ?>
        </div>
    </div>

    <div class="ex-card">
        <div class="ex-card-head"><?php echo app_lang('milestones'); ?></div>
        <div class="ex-card-body">
            <div class="ex-milestone-wrap">
                <?php if (!empty($milestones)) {
                    echo view("projects/widgets/milestone_timeline");
                } else { ?>
                    <div class="text-muted p10"><?php echo app_lang('no_record_found'); ?></div>
                <?php } ?>
            </div>
        </div>
    </div>

    <div class="ex-card">
        <div class="ex-card-head">Performance Analytics</div>
        <div class="ex-card-body">
            <div class="ex-graphs-grid">
                <div class="ex-graph-card">
                    <div class="ex-progress-label"><?php echo app_lang('progress'); ?></div>
                    <div class="ex-progress-chart-wrap">
                        <canvas id="executive-progress-chart"></canvas>
                    </div>
                </div>

                <div class="ex-graph-card">
                    <div class="ex-progress-label">Task Mix</div>
                    <div class="ex-taskmix-chart-wrap">
                        <canvas id="executive-taskmix-chart"></canvas>
                    </div>
                </div>

                <div class="ex-graph-card">
                    <div class="ex-progress-label">Task Volume</div>
                    <div class="ex-taskmix-chart-wrap">
                        <canvas id="executive-taskvolume-chart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="ex-card">
        <div class="ex-card-head d-flex justify-content-between align-items-center">
            <span><?php echo app_lang('project_members'); ?></span>
            <?php
            if ($can_add_remove_project_members) {
                echo modal_anchor(
                    get_uri("projects/project_member_modal_form"),
                    "<i data-feather='plus-circle' class='icon-16'></i> " . app_lang('add_member'),
                    array("class" => "btn btn-default btn-sm", "title" => app_lang('add_member'), "data-post-project_id" => $project_id)
                );

                if ($can_access_clients) {
                    echo modal_anchor(
                        get_uri("projects/project_member_modal_form"),
                        "<i data-feather='user-plus' class='icon-16'></i> " . app_lang('add_contact'),
                        array(
                            "class" => "btn btn-default btn-sm ms-2",
                            "title" => app_lang('add_contact'),
                            "data-post-project_id" => $project_id,
                            "data-post-add_user_type" => "client_contacts"
                        )
                    );
                }
            }
            ?>
        </div>
        <div class="ex-card-body">
            <?php if (!empty($project_members)) { ?>
                <div class="ex-members-grid">
                    <?php foreach ($project_members as $member) { ?>
                        <div class="ex-member">
                            <span class="avatar avatar-sm"><img src="<?php echo get_avatar($member->member_image); ?>" alt="..."></span>
                            <div>
                                <div class="ex-member-name"><?php echo htmlspecialchars($member->member_name); ?></div>
                                <div class="ex-member-role"><?php echo $member->job_title ? htmlspecialchars($member->job_title) : ucfirst($member->user_type); ?></div>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            <?php } else { ?>
                <div class="text-muted p10"><?php echo app_lang('no_record_found'); ?></div>
            <?php } ?>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        var progress = <?php echo (int) $project_progress; ?>;
        var progressCtx = document.getElementById("executive-progress-chart");

        new Chart(progressCtx, {
            type: 'doughnut',
            data: {
                datasets: [{
                    data: [progress, 100 - progress],
                    backgroundColor: ['#84baf6', '#e2ecf7'],
                    borderWidth: 0
                }]
            },
            options: {
                maintainAspectRatio: false,
                cutoutPercentage: 84,
                legend: { display: false },
                tooltips: { enabled: false }
            },
            plugins: [{
                beforeDraw: function (chart) {
                    var width = chart.chart.width;
                    var height = chart.chart.height;
                    var ctx = chart.chart.ctx;
                    ctx.restore();
                    ctx.font = "700 28px sans-serif";
                    ctx.fillStyle = "#24415d";
                    ctx.textBaseline = "middle";
                    var text = progress + "%";
                    var textX = Math.round((width - ctx.measureText(text).width) / 2);
                    var textY = height / 2;
                    ctx.fillText(text, textX, textY);
                    ctx.save();
                }
            }]
        });

        var taskLabels = <?php echo json_encode($task_labels); ?>;
        var taskCounts = <?php echo json_encode($task_counts); ?>;
        var taskColors = <?php echo json_encode($task_colors); ?>;

        var taskCtx = document.getElementById("executive-taskmix-chart");
        new Chart(taskCtx, {
            type: 'doughnut',
            data: {
                labels: taskLabels,
                datasets: [{
                    data: taskCounts,
                    backgroundColor: taskColors,
                    borderWidth: 0
                }]
            },
            options: {
                maintainAspectRatio: false,
                cutoutPercentage: 72,
                legend: {
                    display: true,
                    position: 'right',
                    labels: {
                        boxWidth: 10,
                        fontColor: "#4f687f"
                    }
                }
            }
        });

        var taskVolumeCtx = document.getElementById("executive-taskvolume-chart");
        new Chart(taskVolumeCtx, {
            type: 'bar',
            data: {
                labels: taskLabels,
                datasets: [{
                    data: taskCounts,
                    backgroundColor: taskColors,
                    borderRadius: 6,
                    borderSkipped: false
                }]
            },
            options: {
                maintainAspectRatio: false,
                legend: { display: false },
                scales: {
                    yAxes: [{
                        ticks: {
                            beginAtZero: true,
                            precision: 0,
                            fontColor: "#58718a"
                        },
                        gridLines: {
                            color: "#edf2f8"
                        }
                    }],
                    xAxes: [{
                        ticks: {
                            fontColor: "#58718a"
                        },
                        gridLines: {
                            display: false
                        }
                    }]
                }
            }
        });

        feather.replace();
    });
</script>
