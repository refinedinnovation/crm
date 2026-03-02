<?php
// ── KPI calculations ─────────────────────────────────────────
$kpi_total_tasks     = 0;
$kpi_completed_tasks = 0;
if (!empty($task_statuses)) {
    foreach ($task_statuses as $s) {
        $kpi_total_tasks += (int) $s->total;
        if (isset($s->key_name) && ($s->key_name === 'done' || (int) $s->status_id === 3)) {
            $kpi_completed_tasks = (int) $s->total;
        }
    }
}

// ── Days remaining ───────────────────────────────────────────
$kpi_days_remaining = null;
$kpi_days_colour    = '#0dcaf0';
$kpi_days_display   = '&mdash;';
$kpi_days_label     = app_lang('deadline');
if (is_date_exists($project_info->deadline)) {
    $kpi_today          = strtotime(get_my_local_time('Y-m-d'));
    $kpi_deadline       = strtotime($project_info->deadline);
    $kpi_days_remaining = (int) round(($kpi_deadline - $kpi_today) / 86400);
    $kpi_days_display   = abs($kpi_days_remaining);
    if ($kpi_days_remaining < 0) {
        $kpi_days_colour = '#dc3545';
        $kpi_days_label  = app_lang('overdue');
    } elseif ($kpi_days_remaining <= 3) {
        $kpi_days_colour = '#ffc107';
        $kpi_days_label  = app_lang('days_left');
    } else {
        $kpi_days_colour = '#0dcaf0';
        $kpi_days_label  = app_lang('days_left');
    }
}

// ── Hours logged ─────────────────────────────────────────────
$kpi_hours = isset($total_project_hours) ? $total_project_hours : '0';

// ── Progress colour ──────────────────────────────────────────
$kpi_progress    = (int) $project_progress;
$kpi_prog_colour = ($kpi_progress >= 75) ? '#198754' : (($kpi_progress >= 40) ? '#6690F4' : '#ffc107');
?>

<div class="col-md-12 col-sm-12 mb15">
    <div class="card" style="border-radius:6px; overflow:hidden; box-shadow:0 1px 6px rgba(0,0,0,0.08);">

        <!-- ══ SECTION 1: Project Identity Header ════════════════ -->
        <div class="bg-primary p20 text-white">
            <div class="clearfix">
                <!-- Right side: client name + status badge -->
                <div class="float-end d-flex align-items-center" style="gap:8px; flex-wrap:wrap; justify-content:flex-end;">
                    <?php if ($login_user->user_type === 'staff' && $project_info->project_type === 'client_project' && $project_info->company_name): ?>
                        <span style="font-size:0.8rem; opacity:0.9;">
                            <i data-feather="briefcase" style="width:12px; height:12px; vertical-align:middle; margin-right:3px;"></i><?php echo htmlspecialchars($project_info->company_name); ?>
                        </span>
                    <?php endif; ?>
                    <span class="badge bg-white" style="color:#6690F4; font-size:0.78rem; padding:4px 8px;">
                        <i data-feather="<?php echo $project_info->status_icon; ?>" style="width:11px; height:11px; vertical-align:middle; margin-right:3px;"></i><?php echo $project_info->title_language_key ? app_lang($project_info->title_language_key) : htmlspecialchars($project_info->status_title); ?>
                    </span>
                </div>
                <!-- Project title -->
                <div class="fw-bold" style="font-size:1.15rem; line-height:1.35; color:white; padding-right:130px;">
                    <?php echo htmlspecialchars($project_info->title); ?>
                </div>
                <!-- Date range -->
                <?php if (is_date_exists($project_info->start_date) || is_date_exists($project_info->deadline)): ?>
                    <div style="font-size:0.8rem; opacity:0.82; margin-top:5px;">
                        <i data-feather="calendar" style="width:12px; height:12px; vertical-align:middle; margin-right:4px;"></i><?php echo is_date_exists($project_info->start_date) ? format_to_date($project_info->start_date, false) : '&mdash;'; ?>&nbsp;&nbsp;&rarr;&nbsp;&nbsp;<?php echo is_date_exists($project_info->deadline) ? format_to_date($project_info->deadline, false) : '&mdash;'; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ══ SECTION 2: KPI Stats Strip ════════════════════════ -->
        <div style="background:#f8f9fc; padding:7px 16px; border-bottom:1px solid #eef0f4;">
            <span style="font-size:0.65rem; font-weight:700; text-transform:uppercase;
                         letter-spacing:0.08em; color:#718096;">
                <i data-feather="bar-chart-2" style="width:11px; height:11px; vertical-align:middle; margin-right:4px; color:#6690F4;"></i><?php echo app_lang('project_summary') ?: 'Project Summary'; ?>
            </span>
        </div>

        <div class="card-body p0">
            <div class="d-flex flex-wrap" style="border-bottom:1px solid #eef0f4;">

                <!-- Stat 1: Progress -->
                <div class="d-flex align-items-center py15 px20"
                     style="flex:1; min-width:130px; border-right:1px solid #eef0f4; gap:12px;">
                    <div style="width:40px; height:40px; flex-shrink:0; border-radius:6px;
                                display:flex; align-items:center; justify-content:center;
                                background:<?php echo $kpi_prog_colour; ?>;">
                        <i data-feather="percent" style="color:white; width:17px; height:17px;"></i>
                    </div>
                    <div>
                        <div style="font-size:1.45rem; font-weight:700; line-height:1; color:#2d3748;"><?php echo $kpi_progress; ?>%</div>
                        <div style="font-size:0.65rem; color:#718096; text-transform:uppercase; letter-spacing:0.05em; margin-top:3px;"><?php echo app_lang('progress'); ?></div>
                    </div>
                </div>

                <!-- Stat 2: Tasks Done -->
                <div class="d-flex align-items-center py15 px20"
                     style="flex:1; min-width:130px; border-right:1px solid #eef0f4; gap:12px;">
                    <div style="width:40px; height:40px; flex-shrink:0; border-radius:6px;
                                display:flex; align-items:center; justify-content:center;
                                background:#198754;">
                        <i data-feather="check-circle" style="color:white; width:17px; height:17px;"></i>
                    </div>
                    <div>
                        <div style="font-size:1.45rem; font-weight:700; line-height:1; color:#2d3748;"><?php echo $kpi_completed_tasks; ?><span style="font-size:0.85rem; font-weight:400; color:#adb5bd;"> / <?php echo $kpi_total_tasks; ?></span></div>
                        <div style="font-size:0.65rem; color:#718096; text-transform:uppercase; letter-spacing:0.05em; margin-top:3px;"><?php echo app_lang('tasks'); ?></div>
                    </div>
                </div>

                <!-- Stat 3: Days -->
                <div class="d-flex align-items-center py15 px20"
                     style="flex:1; min-width:130px; border-right:1px solid #eef0f4; gap:12px;">
                    <div style="width:40px; height:40px; flex-shrink:0; border-radius:6px;
                                display:flex; align-items:center; justify-content:center;
                                background:<?php echo $kpi_days_colour; ?>;">
                        <i data-feather="calendar" style="color:white; width:17px; height:17px;"></i>
                    </div>
                    <div>
                        <div style="font-size:1.45rem; font-weight:700; line-height:1; color:#2d3748;"><?php echo $kpi_days_display; ?></div>
                        <div style="font-size:0.65rem; color:#718096; text-transform:uppercase; letter-spacing:0.05em; margin-top:3px;"><?php echo $kpi_days_label; ?></div>
                    </div>
                </div>

                <!-- Stat 4: Hours -->
                <div class="d-flex align-items-center py15 px20"
                     style="flex:1; min-width:130px; gap:12px;">
                    <div style="width:40px; height:40px; flex-shrink:0; border-radius:6px;
                                display:flex; align-items:center; justify-content:center;
                                background:#6f42c1;">
                        <i data-feather="clock" style="color:white; width:17px; height:17px;"></i>
                    </div>
                    <div>
                        <div style="font-size:1.45rem; font-weight:700; line-height:1; color:#2d3748;"><?php echo $kpi_hours; ?></div>
                        <div style="font-size:0.65rem; color:#718096; text-transform:uppercase; letter-spacing:0.05em; margin-top:3px;"><?php echo app_lang('hours'); ?></div>
                    </div>
                </div>

            </div><!-- /KPI row -->

            <!-- ══ SECTION 3: Milestone Timeline ═════════════════ -->
            <?php if (!empty($milestones)): ?>
                <div class="px20 py12" style="background:#fafbfd;">
                    <div style="font-size:0.65rem; font-weight:700; text-transform:uppercase;
                                color:#adb5bd; letter-spacing:0.08em; margin-bottom:10px;">
                        <i data-feather="git-commit" style="width:10px; height:10px; vertical-align:middle; margin-right:4px;"></i><?php echo app_lang('milestones'); ?>&nbsp;<span style="font-weight:400;">(<?php echo count($milestones); ?>)</span>
                    </div>
                    <?php echo view("projects/widgets/milestone_timeline"); ?>
                </div>
            <?php endif; ?>

        </div><!-- /card-body -->
    </div><!-- /card -->
</div>
