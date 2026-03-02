<?php
// Pure inner content partial — no card wrapper.
// Called from project_kpi_bar.php inside the Project Summary card.
// Also called standalone from overview_for_client.php (guarded by $show_milestone_summary).
if (empty($milestones)) return;

$mt_today           = get_my_local_time('Y-m-d');
$mt_milestone_count = count($milestones);
$mt_prev_due        = (isset($project_info->start_date) && is_date_exists($project_info->start_date))
                        ? $project_info->start_date
                        : $mt_today;
?>
<div class="d-flex align-items-start flex-wrap" id="milestone-timeline" style="gap:0; overflow-x:auto;">
    <?php foreach ($milestones as $mt_idx => $mt_ms):
        $mt_progress   = ($mt_ms->total_points > 0)
            ? (int) round(($mt_ms->completed_points / $mt_ms->total_points) * 100) : 0;
        $mt_is_last    = ($mt_idx === $mt_milestone_count - 1);
        $mt_total_t    = (int) ($mt_ms->total_tasks    ?? 0);
        $mt_done_t     = (int) ($mt_ms->completed_tasks ?? 0);

        // State colours
        if ($mt_progress === 100) {
            $mt_dot_bg  = '#198754';  // green
            $mt_icon    = 'check-circle';
            $mt_text_c  = '#198754';
            $mt_conn_c  = '#198754';
        } elseif ($mt_today > $mt_ms->due_date) {
            $mt_dot_bg  = '#dc3545';  // red
            $mt_icon    = 'alert-circle';
            $mt_text_c  = '#dc3545';
            $mt_conn_c  = '#dc3545';
        } elseif ($mt_today >= $mt_prev_due) {
            $mt_dot_bg  = '#6690F4';  // primary blue
            $mt_icon    = 'play-circle';
            $mt_text_c  = '#6690F4';
            $mt_conn_c  = '#dee2e6';
        } else {
            $mt_dot_bg  = '#adb5bd';  // grey
            $mt_icon    = 'circle';
            $mt_text_c  = '#adb5bd';
            $mt_conn_c  = '#dee2e6';
        }

        $mt_prev_due = $mt_ms->due_date; // advance window
    ?>
    <div class="text-center position-relative"
         style="flex:1; min-width:90px; max-width:160px; padding:0 6px;">

        <?php if (!$mt_is_last): ?>
            <!-- Connector -->
            <div class="position-absolute"
                 style="top:17px; left:calc(50% + 18px); right:calc(-50% + 18px);
                        height:2px; background:<?php echo $mt_conn_c; ?>; z-index:0;"></div>
        <?php endif; ?>

        <!-- Dot -->
        <div class="position-relative" style="z-index:1;">
            <span style="display:inline-flex; align-items:center; justify-content:center;
                         width:36px; height:36px; border-radius:50%;
                         background:<?php echo $mt_dot_bg; ?>;">
                <i data-feather="<?php echo $mt_icon; ?>"
                   style="color:white; width:16px; height:16px;"></i>
            </span>
        </div>

        <!-- Labels -->
        <div style="margin-top:6px;">
            <div style="font-size:0.7rem; font-weight:600; color:<?php echo $mt_text_c; ?>;
                        line-height:1.2; word-break:break-word; overflow:hidden;
                        display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical;">
                <?php echo htmlspecialchars($mt_ms->title); ?>
            </div>
            <div style="font-size:0.65rem; color:#718096; margin-top:2px;">
                <?php echo format_to_date($mt_ms->due_date, false); ?>
            </div>
            <?php if ($mt_total_t > 0): ?>
            <div style="font-size:0.65rem; color:<?php echo $mt_text_c; ?>; margin-top:1px;">
                <?php echo $mt_done_t; ?>/<?php echo $mt_total_t; ?>
            </div>
            <!-- Mini progress bar -->
            <div style="height:2px; background:#e9ecef; border-radius:1px; margin-top:4px; overflow:hidden;">
                <div style="height:2px; width:<?php echo $mt_progress; ?>%;
                            background:<?php echo $mt_dot_bg; ?>;"></div>
            </div>
            <?php endif; ?>
        </div>

    </div>
    <?php endforeach; ?>
</div>
