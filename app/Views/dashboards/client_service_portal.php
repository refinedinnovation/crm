<?php
// ── Nav colour (matches sidebar) ─────────────────────────────────
// get_setting() may return the hex with OR without a leading #
$_hex       = ltrim(get_setting("default_theme_color") ?: '1d2632', '#');
if (strlen($_hex) !== 6) { $_hex = '1d2632'; }          // safety fallback
$_nav_color = '#' . $_hex;                               // always has #

$_nav_r = hexdec(substr($_hex, 0, 2));
$_nav_g = hexdec(substr($_hex, 2, 2));
$_nav_b = hexdec(substr($_hex, 4, 2));

// Logo / initials
$_show_logo     = !empty($client_logo_url);
$_show_initials = !$_show_logo && !empty($client_company);
$_initials      = '';
if ($_show_initials) {
    $words      = preg_split('/\s+/', trim($client_company));
    $_initials  = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
}

// Greeting
$_hour = (int)get_my_local_time('G');
if ($_hour < 12)     $_greeting = 'Good morning';
elseif ($_hour < 17) $_greeting = 'Good afternoon';
else                 $_greeting = 'Good evening';
$_first_name = htmlspecialchars($login_user->first_name);

// Status labels / colours for tickets
$_ticket_status_map = [
    'new'            => ['label' => 'New',      'bg' => '#fff3cd', 'color' => '#856404'],
    'open'           => ['label' => 'Open',     'bg' => '#f8d7da', 'color' => '#721c24'],
    'client_replied' => ['label' => 'Awaiting', 'bg' => '#cce5ff', 'color' => '#004085'],
    'reopen'         => ['label' => 'Reopened', 'bg' => '#fdecea', 'color' => '#b71c1c'],
    'closed'         => ['label' => 'Closed',   'bg' => '#d4edda', 'color' => '#155724'],
];

$_priority_map = [
    'urgent' => ['label' => 'Urgent', 'color' => '#dc3545'],
    'high'   => ['label' => 'High',   'color' => '#fd7e14'],
    'medium' => ['label' => 'Medium', 'color' => '#ffc107'],
    'low'    => ['label' => 'Low',    'color' => '#6c757d'],
];

// Project status labels
$_proj_status = [
    1 => ['label' => 'Active',    'bg' => '#d4edda', 'color' => '#155724'],
    2 => ['label' => 'Completed', 'bg' => '#e2e3e5', 'color' => '#383d41'],
    3 => ['label' => 'On Hold',   'bg' => '#fff3cd', 'color' => '#856404'],
];

$_today = get_my_local_time("Y-m-d");
$_projects_scope_mode = isset($projects_scope_mode) ? $projects_scope_mode : 'client';
?>

<style>
/* ── Client Service Portal ───────────────────────────────────────── */
.csp          { padding: 20px 24px; background: #f4f5f7; min-height: 100vh; }

/* Welcome banner */
.csp-banner {
    background: <?php echo $_nav_color; ?>;
    border-radius: 12px; padding: 20px 24px; color: #fff;
    display: flex; align-items: center; gap: 16px;
    margin-bottom: 20px;
    box-shadow: 0 4px 16px rgba(<?php echo "{$_nav_r},{$_nav_g},{$_nav_b}"; ?>,.4);
}
.csp-logo-wrap {
    background: rgba(255,255,255,.12); border: 2px solid rgba(255,255,255,.25);
    border-radius: 10px; padding: 6px 12px; min-width: 56px; min-height: 44px;
    display: flex; align-items: center; justify-content: center; flex-shrink: 0;
}
.csp-logo-wrap img { max-height: 40px; max-width: 120px; object-fit: contain; }
.csp-initials {
    background: rgba(255,255,255,.18); border: 2px solid rgba(255,255,255,.3);
    border-radius: 10px; width: 52px; height: 52px;
    display: flex; align-items: center; justify-content: center;
    font-size: 20px; font-weight: 800; flex-shrink: 0;
}
.csp-banner-text  { flex: 1; }
.csp-banner-title { font-size: 22px; font-weight: 800; line-height: 1.2; }
.csp-banner-sub   { font-size: 13px; opacity: .75; margin-top: 2px; }
.csp-live-badge {
    display: inline-flex; align-items: center; gap: 5px;
    background: rgba(255,255,255,.15); border: 1px solid rgba(255,255,255,.25);
    border-radius: 20px; padding: 2px 9px; font-size: 11px; font-weight: 600;
    margin-top: 6px; letter-spacing: .3px;
}
.csp-pulse { width: 7px; height: 7px; border-radius: 50%; background: #56e39f;
    box-shadow: 0 0 0 0 rgba(86,227,159,.6); animation: csp-p 2s infinite; }
@keyframes csp-p {
    0%   { box-shadow: 0 0 0 0   rgba(86,227,159,.6); }
    70%  { box-shadow: 0 0 0 6px rgba(86,227,159, 0); }
    100% { box-shadow: 0 0 0 0   rgba(86,227,159, 0); }
}
.csp-banner-summary {
    text-align: right; flex-shrink: 0; opacity: .9;
    font-size: 13px; line-height: 1.7;
}
.csp-banner-summary strong { font-size: 18px; }

/* Section card */
.csp-card {
    background: #fff; border-radius: 12px; padding: 0;
    box-shadow: 0 1px 4px rgba(0,0,0,.07); border: 1px solid #e4e7ec;
    margin-bottom: 16px; overflow: hidden;
}
.csp-card-header {
    display: flex; align-items: center; gap: 10px;
    padding: 14px 18px; border-bottom: 1px solid #f0f2f5;
    background: #fafbfc;
}
.csp-card-icon {
    width: 34px; height: 34px; border-radius: 8px;
    display: flex; align-items: center; justify-content: center; flex-shrink: 0;
}
.csp-card-title  { font-size: 13px; font-weight: 700; text-transform: uppercase;
    letter-spacing: .7px; color: <?php echo $_nav_color; ?>; flex: 1; }
.csp-card-count  { font-size: 12px; font-weight: 700; color: #fff;
    background: <?php echo $_nav_color; ?>; border-radius: 20px; padding: 1px 9px; }
.csp-card-link   { font-size: 12px; color: #868e96; text-decoration: none; margin-left: 6px; }
.csp-card-link:hover { color: <?php echo $_nav_color; ?>; }

/* Row items */
.csp-row {
    display: flex; align-items: center; gap: 10px;
    padding: 11px 18px; border-bottom: 1px solid #f3f4f6;
    font-size: 13px; text-decoration: none; color: inherit;
}
.csp-row:last-child     { border-bottom: none; }
.csp-row:hover          { background: #f9fafb; }
.csp-row-title          { flex: 1; font-weight: 500; color: #1a202c;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis; min-width: 0; }
.csp-row-id             { font-size: 11px; color: #9ca3af; font-weight: 600;
    white-space: nowrap; flex-shrink: 0; }
.csp-row-meta           { font-size: 11px; color: #9ca3af; white-space: nowrap; flex-shrink: 0; }
.csp-badge {
    font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 20px;
    white-space: nowrap; flex-shrink: 0;
}
.csp-empty {
    padding: 28px 18px; text-align: center; color: #9ca3af; font-size: 13px;
}
.csp-empty i { display: block; margin-bottom: 6px; opacity: .4; }

/* Priority dot */
.csp-priority { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
</style>

<div class="csp">

    <?php echo view("dashboards/install_pwa"); ?>

    <!-- ── Welcome banner ───────────────────────────────────────── -->
    <div class="csp-banner">

        <?php if ($_show_logo): ?>
        <div class="csp-logo-wrap">
            <img src="<?php echo htmlspecialchars($client_logo_url); ?>"
                 alt="logo" onerror="this.style.display='none'">
        </div>
        <?php elseif ($_show_initials): ?>
        <div class="csp-initials"><?php echo $_initials; ?></div>
        <?php endif; ?>

        <div class="csp-banner-text">
            <div class="csp-banner-title"><?php echo $_greeting . ', ' . $_first_name; ?></div>
            <div class="csp-banner-sub">
                <?php echo get_my_local_time('l, j F Y'); ?>
                <?php if (!empty($client_company)): ?>
                &nbsp;·&nbsp; <?php echo htmlspecialchars($client_company); ?>
                <?php endif; ?>
            </div>
            <div class="csp-live-badge">
                <span class="csp-pulse"></span> Service Desk Live
            </div>
        </div>

        <div class="csp-banner-summary">
            <div><?php echo $my_ticket_count; ?> open ticket<?php echo $my_ticket_count !== 1 ? 's' : ''; ?></div>
            <div><?php echo $my_project_count; ?> active project<?php echo $my_project_count !== 1 ? 's' : ''; ?></div>
            <div><?php echo $my_task_count; ?> pending task<?php echo $my_task_count !== 1 ? 's' : ''; ?></div>
        </div>

    </div>

    <!-- ── Tickets ───────────────────────────────────────────────── -->
    <div class="csp-card">
        <div class="csp-card-header">
            <div class="csp-card-icon" style="background:#fff3e0;">
                <i data-feather="life-buoy" style="color:#e67e22;width:17px;height:17px;"></i>
            </div>
            <span class="csp-card-title">Your Tickets</span>
            <span class="csp-card-count"><?php echo $my_ticket_count; ?></span>
            <a class="csp-card-link" href="<?php echo get_uri('tickets'); ?>">View all →</a>
        </div>

        <?php if (empty($my_tickets)): ?>
        <div class="csp-empty">
            <i data-feather="check-circle" style="width:28px;height:28px;"></i>
            No open tickets — you're all clear!
        </div>
        <?php else: ?>
        <?php foreach ($my_tickets as $t):
            $st  = $_ticket_status_map[$t->status] ?? ['label'=>ucfirst($t->status),'bg'=>'#e2e3e5','color'=>'#383d41'];
            $pri = $_priority_map[$t->priority]    ?? ['label'=>ucfirst($t->priority),'color'=>'#6c757d'];
        ?>
        <a class="csp-row" href="<?php echo get_uri('tickets/view/' . $t->id); ?>">
            <span class="csp-priority" style="background:<?php echo $pri['color']; ?>;"></span>
            <span class="csp-row-id">#<?php echo $t->id; ?></span>
            <span class="csp-row-title"><?php echo htmlspecialchars($t->title); ?></span>
            <span class="csp-row-meta"><?php echo htmlspecialchars($t->type_name); ?></span>
            <span class="csp-badge" style="background:<?php echo $st['bg']; ?>;color:<?php echo $st['color']; ?>;">
                <?php echo $st['label']; ?>
            </span>
            <span class="csp-row-meta"><?php echo format_to_date($t->created_at, false); ?></span>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- ── Projects ──────────────────────────────────────────────── -->
    <div class="csp-card">
        <div class="csp-card-header">
            <div class="csp-card-icon" style="background:#e8f5e9;">
                <i data-feather="briefcase" style="color:#27ae60;width:17px;height:17px;"></i>
            </div>
            <span class="csp-card-title">Your Projects</span>
            <span class="csp-card-count"><?php echo $my_project_count; ?></span>
            <?php if ($_projects_scope_mode === 'linked'): ?>
            <span class="csp-row-meta">Linked to you</span>
            <?php else: ?>
            <span class="csp-row-meta">All client projects</span>
            <?php endif; ?>
            <a class="csp-card-link" href="<?php echo get_uri('projects'); ?>">View all →</a>
        </div>

        <?php if (empty($my_projects)): ?>
        <div class="csp-empty">
            <i data-feather="folder" style="width:28px;height:28px;"></i>
            No active projects at the moment.
        </div>
        <?php else: ?>
        <?php foreach ($my_projects as $p):
            $ps = $_proj_status[$p->status_id] ?? ['label'=>'Active','bg'=>'#d4edda','color'=>'#155724'];
        ?>
        <a class="csp-row" href="<?php echo get_uri('projects/view/' . $p->id); ?>">
            <span class="csp-row-title"><?php echo htmlspecialchars($p->title); ?></span>
            <?php if (!empty($p->deadline)): ?>
            <span class="csp-row-meta">Due <?php echo format_to_date($p->deadline, false); ?></span>
            <?php endif; ?>
            <span class="csp-badge" style="background:<?php echo $ps['bg']; ?>;color:<?php echo $ps['color']; ?>;">
                <?php echo $ps['label']; ?>
            </span>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- ── Tasks ─────────────────────────────────────────────────── -->
    <div class="csp-card">
        <div class="csp-card-header">
            <div class="csp-card-icon" style="background:#e3f2fd;">
                <i data-feather="check-square" style="color:#2196f3;width:17px;height:17px;"></i>
            </div>
            <span class="csp-card-title">Your Tasks</span>
            <span class="csp-card-count"><?php echo $my_task_count; ?></span>
            <a class="csp-card-link" href="<?php echo get_uri('tasks'); ?>">View all →</a>
        </div>

        <?php if (empty($my_tasks)): ?>
        <div class="csp-empty">
            <i data-feather="check-circle" style="width:28px;height:28px;"></i>
            No tasks assigned to you right now.
        </div>
        <?php else: ?>
        <?php foreach ($my_tasks as $t):
            $sc   = $t->status_color ?: '#adb5bd';
            $sn   = htmlspecialchars($t->status_name ?: 'Open');
            $overdue = !empty($t->deadline) && $t->deadline < $_today && $t->key_name !== 'done';
        ?>
        <a class="csp-row" href="<?php echo get_uri('tasks/view/' . $t->id); ?>">
            <span class="csp-row-title"><?php echo htmlspecialchars($t->title); ?></span>
            <?php if (!empty($t->project_name)): ?>
            <span class="csp-row-meta"><?php echo htmlspecialchars($t->project_name); ?></span>
            <?php endif; ?>
            <?php if (!empty($t->deadline)): ?>
            <span class="csp-row-meta" style="<?php echo $overdue ? 'color:#dc3545;font-weight:600;' : ''; ?>">
                <?php echo $overdue ? 'Overdue · ' : 'Due '; echo format_to_date($t->deadline, false); ?>
            </span>
            <?php endif; ?>
            <span class="csp-badge" style="background:<?php echo $sc; ?>22;color:<?php echo $sc; ?>;">
                <?php echo $sn; ?>
            </span>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div><!-- /.csp -->

<?php echo view("dashboards/helper_js"); ?>
<script>
$(document).ready(function () {
    if (typeof feather !== 'undefined') { feather.replace(); }
});
</script>
