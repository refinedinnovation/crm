<div class="clearfix">
    <div class="row">
        <div class="col-md-12">
            <div class="row">
                <?php if ($show_overview) { ?>

                    <!-- Project Summary Banner (KPI stats + milestone timeline in one card) -->
                    <?php echo view("projects/widgets/project_kpi_bar"); ?>

                    <div class="col-md-6 col-sm-12">
                        <div class="row">
                            <div class="col-md-6 col-sm-12">
                                <?php echo view("projects/project_progress_chart_info"); ?>
                            </div>
                            <div class="col-md-6 col-sm-12">
                                <?php echo view("projects/project_task_pie_chart"); ?>
                            </div>

                            <?php if ($show_timesheet_info) { ?>
                                <div class="col-md-12 col-sm-12">
                                    <?php echo view("projects/widgets/total_hours_worked_widget"); ?>
                                </div>
                            <?php } ?>

                            <?php if ($show_milestone_summary && count($milestones)) { ?>
                                <div class="col-md-12 col-sm-12">
                                    <div class="card">
                                        <div class="tab-title clearfix">
                                            <h4><?php echo app_lang('milestones'); ?>
                                                <span class="badge bg-secondary ml5"><?php echo count($milestones); ?></span>
                                            </h4>
                                        </div>
                                        <div class="card-body p0">
                                            <?php
                                            $today = get_my_local_time("Y-m-d");
                                            foreach ($milestones as $milestone):
                                                $progress = $milestone->total_points
                                                    ? round(($milestone->completed_points / $milestone->total_points) * 100)
                                                    : 0;
                                                if ($progress == 100) {
                                                    $bar_class = "bg-success"; $badge_class = "bg-success";
                                                } elseif ($today > $milestone->due_date) {
                                                    $bar_class = "bg-danger"; $badge_class = "bg-danger";
                                                } elseif ($today == $milestone->due_date) {
                                                    $bar_class = "bg-warning"; $badge_class = "bg-warning";
                                                } else {
                                                    $bar_class = "bg-primary"; $badge_class = "bg-primary";
                                                }
                                                $total_tasks = $milestone->total_tasks ?: 0;
                                                $completed_tasks = $milestone->completed_tasks ?: 0;
                                            ?>
                                            <div class="p15 border-bottom">
                                                <div class="clearfix mb5">
                                                    <span class="float-start fw-bold"><?php echo htmlspecialchars($milestone->title); ?></span>
                                                    <span class="float-end">
                                                        <span class="badge <?php echo $badge_class; ?>"><?php echo format_to_date($milestone->due_date, false); ?></span>
                                                    </span>
                                                </div>
                                                <div class="clearfix mb5 text-muted small">
                                                    <?php echo $completed_tasks . "/" . $total_tasks . " " . app_lang("tasks"); ?> &nbsp;|&nbsp; <?php echo $progress; ?>%
                                                </div>
                                                <div class="progress mt0" style="height:6px;" title="<?php echo $progress; ?>%">
                                                    <div class="progress-bar <?php echo $bar_class; ?>" role="progressbar"
                                                         style="width: <?php echo $progress; ?>%"
                                                         aria-valuenow="<?php echo $progress; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>

                            <?php if ($show_activity) { ?>
                                <div class="col-md-12 col-sm-12">
                                    <?php echo view('projects/custom_fields_list', array("custom_fields_list" => $custom_fields_list)); ?>
                                </div>

                                <div class="col-md-12 col-sm-12">
                                    <?php echo view("projects/project_description"); ?>
                                </div>
                            <?php } ?>
                        </div>
                    </div>

                    <?php if (!$show_activity) { ?>
                        <div class="col-md-6 col-sm-12">
                            <?php echo view('projects/custom_fields_list', array("custom_fields_list" => $custom_fields_list)); ?>
                        </div>

                        <div class="col-md-6 col-sm-12">
                            <?php echo view("projects/project_description"); ?>
                        </div>
                    <?php } ?>

                    <?php if ($show_activity) { ?>
                        <div class="col-md-6 col-sm-12">
                            <div class="card">
                                <div class="tab-title clearfix">
                                    <h4><?php echo app_lang('activity'); ?></h4>
                                </div>
                                <?php echo view("projects/history/index"); ?>
                            </div>
                        </div>
                    <?php } ?>

                <?php } else { ?>
                    <div class="col-md-12">
                        <?php echo view('projects/custom_fields_list', array("custom_fields_list" => $custom_fields_list)); ?>
                    </div>

                    <div class="col-md-12">
                        <?php echo view("projects/project_description"); ?>
                    </div>

                    <?php if ($show_timesheet_info) { ?>
                        <div class="col-md-12 col-sm-12">
                            <?php echo view("projects/widgets/total_hours_worked_widget"); ?>
                        </div>
                    <?php } ?>

                <?php } ?>

            </div>
        </div>
    </div>
</div>