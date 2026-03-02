<?php
// Pre-compute task donut data
$task_donut_labels = [];
$task_donut_values = [];
$task_donut_colors = [];
foreach ($task_statuses as $s) {
    $task_donut_labels[] = htmlspecialchars($s->title);
    $task_donut_values[] = (int)$s->total;
    $task_donut_colors[] = $s->color ?: '#adb5bd';
}

// Project donut data
$proj_total = max($project_total, 1);
$proj_completion_pct = $project_total > 0 ? round(($project_completed / $project_total) * 100) : 0;

// Ticket total for donut
$ticket_total_all = $ticket_active + $ticket_closed;

// Revenue bar widths (capped at 100)
$paid_pct = $revenue_invoiced > 0 ? min(100, round(($revenue_paid / $revenue_invoiced) * 100)) : 0;
$due_pct  = $revenue_invoiced > 0 ? min(100, round(($revenue_due  / $revenue_invoiced) * 100)) : 0;

// Staff utilisation
$staff_utilisation = $total_staff > 0 ? round(($staff_clocked_in / $total_staff) * 100) : 0;
?>

<style>
/* ===================================================
   ENTERPRISE DASHBOARD  – custom overrides
=================================================== */
.ed-wrap { padding: 20px 24px; background: #f0f2f5; min-height: 100vh; }

/* section header */
.ed-section-header {
    display: flex; align-items: center; gap: 10px;
    margin-bottom: 14px; padding-bottom: 8px;
    border-bottom: 2px solid #e9ecef;
}
.ed-section-header .ed-section-icon {
    width: 36px; height: 36px; border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
}
.ed-section-header h2 {
    font-size: 14px; font-weight: 700; text-transform: uppercase;
    letter-spacing: .8px; color: #343a40; margin: 0;
}
.ed-section-header .ed-section-sub {
    font-size: 11px; color: #868e96; margin-left: auto; white-space: nowrap;
}

/* KPI top bar */
.ed-kpi-card {
    background: #fff; border-radius: 12px; padding: 18px 20px;
    display: flex; align-items: center; gap: 14px;
    box-shadow: 0 1px 4px rgba(0,0,0,.06); border: 1px solid #e9ecef;
    text-decoration: none; color: inherit; transition: box-shadow .15s, transform .15s;
    height: 100%;
}
.ed-kpi-card:hover { box-shadow: 0 4px 14px rgba(0,0,0,.1); transform: translateY(-2px); }
.ed-kpi-icon {
    width: 48px; height: 48px; border-radius: 12px;
    display: flex; align-items: center; justify-content: center; flex-shrink: 0;
}
.ed-kpi-icon svg { width: 22px; height: 22px; }
.ed-kpi-value { font-size: 28px; font-weight: 800; line-height: 1; color: #212529; }
.ed-kpi-label { font-size: 12px; color: #868e96; font-weight: 500; margin-top: 2px; }
.ed-kpi-badge {
    font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 20px;
    margin-top: 4px; display: inline-block;
}

/* metric cards used inside sections */
.ed-metric {
    background: #fff; border-radius: 10px; padding: 14px 16px;
    box-shadow: 0 1px 3px rgba(0,0,0,.05); border: 1px solid #e9ecef;
    height: 100%;
}
.ed-metric-value { font-size: 24px; font-weight: 800; line-height: 1.1; }
.ed-metric-label { font-size: 11px; color: #868e96; font-weight: 500; margin-top: 3px; }

/* stat pill */
.ed-stat-pill {
    display: inline-flex; align-items: center; gap: 5px;
    background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 20px;
    padding: 4px 10px; font-size: 12px; font-weight: 600; color: #495057;
}
.ed-stat-pill .dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }

/* chart card */
.ed-chart-card {
    background: #fff; border-radius: 12px; padding: 18px 20px;
    box-shadow: 0 1px 4px rgba(0,0,0,.06); border: 1px solid #e9ecef; height: 100%;
}
.ed-chart-card h3 { font-size: 13px; font-weight: 700; color: #343a40; margin-bottom: 14px; }

/* section block */
.ed-section {
    background: #fff; border-radius: 14px; padding: 20px 22px;
    box-shadow: 0 1px 4px rgba(0,0,0,.06); border: 1px solid #e9ecef;
    margin-bottom: 20px;
}

/* progress bar override */
.ed-progress { height: 8px; border-radius: 4px; background: #e9ecef; overflow: hidden; margin-top: 6px; }
.ed-progress-bar { height: 100%; border-radius: 4px; transition: width .6s ease; }

/* list items */
.ed-list-item {
    display: flex; align-items: center; gap: 10px; padding: 8px 0;
    border-bottom: 1px solid #f1f3f5; font-size: 13px;
}
.ed-list-item:last-child { border-bottom: none; }
.ed-list-item .ed-item-label { flex: 1; color: #495057; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ed-list-item .ed-item-count { font-weight: 700; font-size: 13px; color: #212529; min-width: 28px; text-align: right; }

/* greeting banner */
.ed-banner {
    background: linear-gradient(135deg, #1a2e6b 0%, #1a6e9f 60%, #0e9f7e 100%);
    border-radius: 14px; padding: 22px 28px; color: #fff; margin-bottom: 20px;
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px;
    box-shadow: 0 6px 24px rgba(26,46,107,.35); position: relative; overflow: hidden;
}
.ed-banner::before {
    content: ''; position: absolute; top: -60px; right: -60px;
    width: 220px; height: 220px; border-radius: 50%;
    background: rgba(255,255,255,.05); pointer-events: none;
}
.ed-banner::after {
    content: ''; position: absolute; bottom: -80px; right: 120px;
    width: 160px; height: 160px; border-radius: 50%;
    background: rgba(255,255,255,.04); pointer-events: none;
}
.ed-banner-left { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; }
/* client logo container in banner */
.ed-client-logo-wrap {
    background: #fff; border-radius: 10px; padding: 6px 12px;
    display: flex; align-items: center; justify-content: center;
    min-width: 80px; max-width: 180px; min-height: 50px; max-height: 60px;
    box-shadow: 0 2px 8px rgba(0,0,0,.15); flex-shrink: 0;
}
.ed-client-logo-wrap img {
    max-height: 44px; max-width: 160px; object-fit: contain; display: block;
}
/* client logo initials fallback */
.ed-client-initials {
    width: 56px; height: 56px; border-radius: 14px;
    background: rgba(255,255,255,.18); display: flex; align-items: center;
    justify-content: center; font-size: 22px; font-weight: 800;
    letter-spacing: -1px; flex-shrink: 0; border: 2px solid rgba(255,255,255,.3);
}
.ed-banner-title { font-size: 20px; font-weight: 800; }
.ed-banner-sub { font-size: 13px; opacity: .8; margin-top: 2px; }
.ed-banner-tagline {
    font-size: 11px; font-weight: 600; letter-spacing: 1.2px; text-transform: uppercase;
    opacity: .6; margin-bottom: 2px;
}
.ed-banner-stat { text-align: right; flex-shrink: 0; }
.ed-banner-stat-val { font-size: 28px; font-weight: 800; }
.ed-banner-stat-lbl { font-size: 11px; opacity: .75; }
.ed-banner-stats { display: flex; gap: 1.5rem; align-items: center; flex-wrap: wrap; justify-content: flex-end; }
/* service desk badge */
.ed-sd-badge {
    display: inline-flex; align-items: center; gap: 5px;
    background: rgba(255,255,255,.15); border: 1px solid rgba(255,255,255,.25);
    border-radius: 20px; padding: 3px 10px; font-size: 11px; font-weight: 600;
    letter-spacing: .4px; color: #fff; margin-top: 6px;
}
.ed-sd-badge .pulse-dot {
    width: 7px; height: 7px; border-radius: 50%; background: #56e39f;
    box-shadow: 0 0 0 0 rgba(86,227,159,.6);
    animation: ed-pulse 2s infinite;
}
@keyframes ed-pulse {
    0%   { box-shadow: 0 0 0 0 rgba(86,227,159,.6); }
    70%  { box-shadow: 0 0 0 6px rgba(86,227,159,0); }
    100% { box-shadow: 0 0 0 0 rgba(86,227,159,0); }
}

/* colour palette shortcuts */
.bg-tickets   { background: #fff3e0; } .c-tickets   { color: #e67e22; }
.bg-projects  { background: #e8f5e9; } .c-projects  { color: #27ae60; }
.bg-tasks     { background: #e3f2fd; } .c-tasks     { color: #2196f3; }
.bg-assets    { background: #f3e5f5; } .c-assets    { color: #9b59b6; }
.bg-clients   { background: #e1f5fe; } .c-clients   { color: #0288d1; }
.bg-staff     { background: #fce4ec; } .c-staff     { color: #e91e63; }
.bg-revenue   { background: #e8f5e9; } .c-revenue   { color: #2e7d32; }

.text-success-em { color: #27ae60; }
.text-warning-em { color: #e67e22; }
.text-danger-em  { color: #e74c3c; }
.text-info-em    { color: #2196f3; }
.text-muted-em   { color: #868e96; }

/* ── Normalize embedded widget cards inside .ed-section ────────────
   ed-section IS the card container, so inner .card must be flat      */
.ed-section .card,
.ed-section .card.bg-white {
    background: transparent !important;
    border: none !important;
    box-shadow: none !important;
    border-radius: 0 !important;
    margin: 0 !important;
}
.ed-section .card > .card-body,
.ed-section .card > .card-body.p20 {
    padding: 8px 0 0 !important;
}
/* Hide widget card-headers – .ed-section-header is our heading */
.ed-section .card > .card-header {
    display: none !important;
}
/* Exception: invoice overview widget shows its own header (has currency selector) */
.ed-invoice-widget .card > .card-header {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    background: transparent !important;
    border-top: 1px solid #f1f3f5 !important;
    border-bottom: 1px solid #f1f3f5 !important;
    padding: 8px 0 !important;
    font-size: 13px;
    font-weight: 600;
    color: #495057;
    margin-bottom: 4px;
}
/* Events / announcement icon-widgets – keep a subtle tile look */
.ed-section .card.dashboard-icon-widget {
    background: #f8f9fa !important;
    border: 1px solid #e9ecef !important;
    border-radius: 10px !important;
}
/* client-widget-link rendered inside sections */
.ed-section a.client-widget-link {
    text-decoration: none;
    display: block;
}
.ed-section a.client-widget-link .card {
    background: #f8f9fa !important;
    border: 1px solid #e9ecef !important;
    border-radius: 10px !important;
}
/* gap utilities – ensure they work even on Bootstrap 4 builds */
.d-flex.gap-3 { gap: 1rem; }
.d-flex.gap-4 { gap: 1.5rem; }
/* row gutter fallback */
.row.g-2 { --bs-gutter-x: .5rem; --bs-gutter-y: .5rem; }
.row.g-3 { --bs-gutter-x: 1rem;  --bs-gutter-y: 1rem; }
</style>

<div class="ed-wrap">

    <?php echo view("dashboards/install_pwa"); ?>
    <?php echo announcements_alert_widget(); ?>

    <!-- ═══════════════════════════════════════════
         GREETING BANNER
    ═══════════════════════════════════════════ -->
    <?php
    $is_client_view = isset($portal_user_type) && $portal_user_type === 'client';
    $hour = (int)date('G');
    $morning_label = app_lang('good_morning');
    $afternoon_label = app_lang('good_afternoon');
    $evening_label = app_lang('good_evening');
    if ($morning_label === 'default_lang.good_morning' || $morning_label === 'custom_lang.good_morning') {
        $morning_label = 'Good morning';
    }
    if ($afternoon_label === 'default_lang.good_afternoon' || $afternoon_label === 'custom_lang.good_afternoon') {
        $afternoon_label = 'Good afternoon';
    }
    if ($evening_label === 'default_lang.good_evening' || $evening_label === 'custom_lang.good_evening') {
        $evening_label = 'Good evening';
    }
    if ($hour < 12)     $greeting = $morning_label;
    elseif ($hour < 17) $greeting = $afternoon_label;
    else                $greeting = $evening_label;
    $greeting_line = $greeting . ', ' . htmlspecialchars($login_user->first_name);

    // logo / initials for client view
    $show_client_logo = $is_client_view && !empty($client_logo_url);
    $show_initials    = $is_client_view && !$show_client_logo && !empty($client_company);
    $initials_text    = '';
    if ($show_initials) {
        $words = preg_split('/\s+/', trim($client_company));
        $initials_text = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
    }
    ?>
    <div class="ed-banner">
        <!-- Left: logo + greeting -->
        <div class="ed-banner-left">
            <?php if ($show_client_logo): ?>
            <div class="ed-client-logo-wrap">
                <img src="<?php echo htmlspecialchars($client_logo_url); ?>"
                     alt="<?php echo htmlspecialchars($client_company); ?> logo"
                     onerror="this.style.display='none'">
            </div>
            <?php elseif ($show_initials): ?>
            <div class="ed-client-initials"><?php echo $initials_text; ?></div>
            <?php endif; ?>

            <div>
                <div class="ed-banner-tagline">
                    <?php echo $is_client_view ? 'CLIENT SERVICE PORTAL' : 'OPERATIONS CENTRE'; ?>
                </div>
                <div class="ed-banner-title"><?php echo $greeting_line; ?></div>
                <?php if ($is_client_view && !empty($client_company)): ?>
                <div class="ed-banner-sub"><?php echo date('l, j F Y'); ?> &nbsp;·&nbsp; <?php echo htmlspecialchars($client_company); ?></div>
                <?php else: ?>
                <div class="ed-banner-sub"><?php echo date('l, j F Y'); ?> &nbsp;·&nbsp; Enterprise Operations Dashboard</div>
                <?php endif; ?>
                <span class="ed-sd-badge">
                    <span class="pulse-dot"></span>
                    <?php echo $is_client_view ? 'Service Desk Live' : 'Operations Live'; ?>
                </span>
            </div>
        </div>

        <!-- Right: live KPI counters -->
        <div class="ed-banner-stats">
            <div class="ed-banner-stat">
                <div class="ed-banner-stat-val"><?php echo $ticket_active; ?></div>
                <div class="ed-banner-stat-lbl">Active Tickets</div>
            </div>
            <div class="ed-banner-stat">
                <div class="ed-banner-stat-val"><?php echo $project_open; ?></div>
                <div class="ed-banner-stat-lbl">Open Projects</div>
            </div>
            <?php if (!$is_client_view): ?>
            <div class="ed-banner-stat">
                <div class="ed-banner-stat-val"><?php echo $staff_clocked_in; ?>/<?php echo $total_staff; ?></div>
                <div class="ed-banner-stat-lbl">Staff Online</div>
            </div>
            <?php endif; ?>
            <?php if ($assets_enabled): ?>
            <div class="ed-banner-stat">
                <div class="ed-banner-stat-val"><?php echo $asset_online; ?>/<?php echo $asset_total; ?></div>
                <div class="ed-banner-stat-lbl">Assets Online</div>
            </div>
            <?php endif; ?>
            <?php if ($ticket_new > 0): ?>
            <div class="ed-banner-stat">
                <div class="ed-banner-stat-val" style="color:#ff9f43;"><?php echo $ticket_new; ?></div>
                <div class="ed-banner-stat-lbl">New Tickets</div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════
         ROW 1 · TOP KPI CARDS
    ═══════════════════════════════════════════ -->
    <div class="row g-3 mb-4">
        <!-- Tickets -->
        <div class="col-6 col-md-4 col-xl-2">
            <a href="<?php echo get_uri('tickets'); ?>" class="ed-kpi-card">
                <div class="ed-kpi-icon bg-tickets">
                    <i data-feather="life-buoy" class="c-tickets" style="width:22px;height:22px"></i>
                </div>
                <div>
                    <div class="ed-kpi-value c-tickets"><?php echo $ticket_active; ?></div>
                    <div class="ed-kpi-label">Active Tickets</div>
                    <?php if ($ticket_new > 0): ?>
                    <span class="ed-kpi-badge" style="background:#fff3cd;color:#856404;"><?php echo $ticket_new; ?> New</span>
                    <?php endif; ?>
                </div>
            </a>
        </div>

        <!-- Projects -->
        <div class="col-6 col-md-4 col-xl-2">
            <a href="<?php echo get_uri('projects'); ?>" class="ed-kpi-card">
                <div class="ed-kpi-icon bg-projects">
                    <i data-feather="briefcase" class="c-projects" style="width:22px;height:22px"></i>
                </div>
                <div>
                    <div class="ed-kpi-value c-projects"><?php echo $project_open; ?></div>
                    <div class="ed-kpi-label">Open Projects</div>
                    <span class="ed-kpi-badge" style="background:#d4edda;color:#155724;"><?php echo $proj_completion_pct; ?>% done</span>
                </div>
            </a>
        </div>

        <!-- Tasks -->
        <div class="col-6 col-md-4 col-xl-2">
            <a href="<?php echo get_uri('tasks'); ?>" class="ed-kpi-card">
                <div class="ed-kpi-icon bg-tasks">
                    <i data-feather="check-square" class="c-tasks" style="width:22px;height:22px"></i>
                </div>
                <div>
                    <div class="ed-kpi-value c-tasks"><?php echo $task_total; ?></div>
                    <div class="ed-kpi-label">Total Tasks</div>
                    <?php if ($task_expired > 0): ?>
                    <span class="ed-kpi-badge" style="background:#f8d7da;color:#721c24;"><?php echo $task_expired; ?> Overdue</span>
                    <?php else: ?>
                    <span class="ed-kpi-badge" style="background:#d4edda;color:#155724;">On track</span>
                    <?php endif; ?>
                </div>
            </a>
        </div>

        <!-- Clients -->
        <div class="col-6 col-md-4 col-xl-2">
            <a href="<?php echo get_uri('clients'); ?>" class="ed-kpi-card">
                <div class="ed-kpi-icon bg-clients">
                    <i data-feather="users" class="c-clients" style="width:22px;height:22px"></i>
                </div>
                <div>
                    <div class="ed-kpi-value c-clients"><?php echo $total_clients; ?></div>
                    <div class="ed-kpi-label">Clients</div>
                    <span class="ed-kpi-badge" style="background:#e3f2fd;color:#0277bd;"><?php echo $total_leads; ?> Leads</span>
                </div>
            </a>
        </div>

        <!-- Staff (staff view only) / Outstanding invoices (client view) -->
        <?php if (!$is_client_view): ?>
        <div class="col-6 col-md-4 col-xl-2">
            <a href="<?php echo get_uri('team_members'); ?>" class="ed-kpi-card">
                <div class="ed-kpi-icon bg-staff">
                    <i data-feather="user-check" class="c-staff" style="width:22px;height:22px"></i>
                </div>
                <div>
                    <div class="ed-kpi-value c-staff"><?php echo $staff_clocked_in; ?></div>
                    <div class="ed-kpi-label">Staff Online</div>
                    <span class="ed-kpi-badge" style="background:#fce4ec;color:#880e4f;"><?php echo $total_staff; ?> Total</span>
                </div>
            </a>
        </div>
        <?php else: ?>
        <div class="col-6 col-md-4 col-xl-2">
            <a href="<?php echo get_uri('invoices'); ?>" class="ed-kpi-card">
                <div class="ed-kpi-icon bg-revenue">
                    <i data-feather="dollar-sign" class="c-revenue" style="width:22px;height:22px"></i>
                </div>
                <div>
                    <div class="ed-kpi-value c-revenue" style="font-size:20px;"><?php echo $currency_symbol . to_currency($revenue_due); ?></div>
                    <div class="ed-kpi-label">Outstanding</div>
                    <span class="ed-kpi-badge" style="background:#d4edda;color:#155724;"><?php echo $revenue_collection_rate; ?>% collected</span>
                </div>
            </a>
        </div>
        <?php endif; ?>

        <!-- Assets / Revenue -->
        <?php if ($assets_enabled): ?>
        <div class="col-6 col-md-4 col-xl-2">
            <a href="<?php echo get_uri('clients/assets'); ?>" class="ed-kpi-card">
                <div class="ed-kpi-icon bg-assets">
                    <i data-feather="hard-drive" class="c-assets" style="width:22px;height:22px"></i>
                </div>
                <div>
                    <div class="ed-kpi-value c-assets"><?php echo $asset_online; ?></div>
                    <div class="ed-kpi-label">Assets Online</div>
                    <?php if ($asset_offline > 0): ?>
                    <span class="ed-kpi-badge" style="background:#f8d7da;color:#721c24;"><?php echo $asset_offline; ?> Offline</span>
                    <?php else: ?>
                    <span class="ed-kpi-badge" style="background:#d4edda;color:#155724;">All Online</span>
                    <?php endif; ?>
                </div>
            </a>
        </div>
        <?php else: ?>
        <div class="col-6 col-md-4 col-xl-2">
            <a href="<?php echo get_uri('invoices'); ?>" class="ed-kpi-card">
                <div class="ed-kpi-icon bg-revenue">
                    <i data-feather="dollar-sign" class="c-revenue" style="width:22px;height:22px"></i>
                </div>
                <div>
                    <div class="ed-kpi-value c-revenue" style="font-size:20px;"><?php echo $currency_symbol . to_currency($revenue_due); ?></div>
                    <div class="ed-kpi-label">Outstanding</div>
                    <span class="ed-kpi-badge" style="background:#d4edda;color:#155724;"><?php echo $revenue_collection_rate; ?>% collected</span>
                </div>
            </a>
        </div>
        <?php endif; ?>
    </div>

    <!-- ═══════════════════════════════════════════
         ROW 2 · TICKETS  |  PROJECTS & TASKS
    ═══════════════════════════════════════════ -->
    <div class="row g-3 mb-4">

        <!-- LEFT: Ticket Intelligence (col-8) -->
        <div class="col-12 col-xl-8">
            <div class="ed-section h-100">
                <!-- Section header -->
                <div class="ed-section-header">
                    <div class="ed-section-icon bg-tickets">
                        <i data-feather="life-buoy" class="c-tickets" style="width:18px;height:18px"></i>
                    </div>
                    <h2>Ticket Intelligence</h2>
                    <span class="ed-section-sub">
                        <a href="<?php echo get_uri('tickets'); ?>" style="color:#868e96;font-size:12px;">View all →</a>
                    </span>
                </div>

                <!-- Status KPI row -->
                <div class="row g-2 mb-3">
                    <?php
                    $t_statuses = [
                        ['label'=>'New',           'count'=>$ticket_new,            'bg'=>'#fff3cd','c'=>'#856404'],
                        ['label'=>'Open',          'count'=>$ticket_open,           'bg'=>'#f8d7da','c'=>'#721c24'],
                        ['label'=>'Client Reply',  'count'=>$ticket_client_replied, 'bg'=>'#cce5ff','c'=>'#004085'],
                        ['label'=>'Reopened',      'count'=>$ticket_reopened,       'bg'=>'#fdecea','c'=>'#b71c1c'],
                        ['label'=>'Closed',        'count'=>$ticket_closed,         'bg'=>'#d4edda','c'=>'#155724'],
                    ];
                    foreach ($t_statuses as $ts): ?>
                    <div class="col">
                        <div class="ed-metric text-center" style="border-top: 3px solid <?php echo $ts['c']; ?>;">
                            <div class="ed-metric-value" style="color:<?php echo $ts['c']; ?>;"><?php echo $ts['count']; ?></div>
                            <div class="ed-metric-label"><?php echo $ts['label']; ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- 30-day trend chart -->
                <div style="height:180px; position:relative;">
                    <canvas id="ticketTrendChart"></canvas>
                </div>

                <!-- Ticket by type -->
                <?php if (!empty($ticket_types_info)): ?>
                <div class="mt-3">
                    <div style="font-size:12px;font-weight:700;color:#868e96;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">By Type</div>
                    <?php
                    $type_max = max(array_column((array)$ticket_types_info, 'total'));
                    $type_max = max($type_max, 1);
                    foreach ($ticket_types_info as $tt):
                        $pct = round(($tt->total / $type_max) * 100);
                    ?>
                    <div class="ed-list-item">
                        <div class="ed-item-label"><?php echo htmlspecialchars($tt->title ?? 'Unspecified'); ?></div>
                        <div style="flex:1;max-width:120px;padding:0 8px;">
                            <div class="ed-progress">
                                <div class="ed-progress-bar" style="width:<?php echo $pct; ?>%;background:#e67e22;"></div>
                            </div>
                        </div>
                        <div class="ed-item-count"><?php echo $tt->total; ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- RIGHT: Projects + Tasks stacked (col-4) -->
        <div class="col-12 col-xl-4 d-flex flex-column gap-3">

            <!-- Projects overview -->
            <div class="ed-section flex-fill">
                <div class="ed-section-header">
                    <div class="ed-section-icon bg-projects">
                        <i data-feather="briefcase" class="c-projects" style="width:18px;height:18px"></i>
                    </div>
                    <h2>Projects</h2>
                    <span class="ed-section-sub"><a href="<?php echo get_uri('projects'); ?>" style="color:#868e96;font-size:12px;">View all →</a></span>
                </div>

                <!-- Donut + legend side by side -->
                <div class="d-flex align-items-center gap-3">
                    <div style="width:110px;height:110px;flex-shrink:0;position:relative;">
                        <canvas id="projectDonut"></canvas>
                        <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);text-align:center;pointer-events:none;">
                            <div style="font-size:22px;font-weight:800;line-height:1;"><?php echo $project_total; ?></div>
                            <div style="font-size:10px;color:#868e96;">Total</div>
                        </div>
                    </div>
                    <div class="flex-fill">
                        <?php
                        $proj_items = [
                            ['label'=>'Open',      'count'=>$project_open,      'color'=>'#27ae60'],
                            ['label'=>'On Hold',   'count'=>$project_hold,      'color'=>'#f39c12'],
                            ['label'=>'Completed', 'count'=>$project_completed, 'color'=>'#adb5bd'],
                        ];
                        foreach ($proj_items as $pi): ?>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="dot" style="width:10px;height:10px;border-radius:50%;background:<?php echo $pi['color']; ?>;display:inline-block;flex-shrink:0;"></span>
                            <span style="font-size:12px;color:#495057;flex:1;"><?php echo $pi['label']; ?></span>
                            <span style="font-size:13px;font-weight:700;color:#212529;"><?php echo $pi['count']; ?></span>
                        </div>
                        <?php endforeach; ?>
                        <div class="mt-2">
                            <div style="font-size:11px;color:#868e96;margin-bottom:3px;">Completion Rate</div>
                            <div class="ed-progress">
                                <div class="ed-progress-bar" style="width:<?php echo $proj_completion_pct; ?>%;background:#27ae60;"></div>
                            </div>
                            <div style="font-size:11px;font-weight:700;color:#27ae60;margin-top:3px;"><?php echo $proj_completion_pct; ?>%</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tasks overview -->
            <div class="ed-section flex-fill">
                <div class="ed-section-header">
                    <div class="ed-section-icon bg-tasks">
                        <i data-feather="check-square" class="c-tasks" style="width:18px;height:18px"></i>
                    </div>
                    <h2>Tasks</h2>
                    <span class="ed-section-sub"><a href="<?php echo get_uri('tasks'); ?>" style="color:#868e96;font-size:12px;">View all →</a></span>
                </div>

                <div class="d-flex align-items-center gap-3">
                    <div style="width:110px;height:110px;flex-shrink:0;position:relative;">
                        <canvas id="taskDonut"></canvas>
                        <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);text-align:center;pointer-events:none;">
                            <div style="font-size:22px;font-weight:800;line-height:1;"><?php echo $task_total; ?></div>
                            <div style="font-size:10px;color:#868e96;">Total</div>
                        </div>
                    </div>
                    <div class="flex-fill">
                        <?php foreach ($task_statuses as $s): ?>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="dot" style="width:10px;height:10px;border-radius:50%;background:<?php echo htmlspecialchars($s->color ?: '#adb5bd'); ?>;display:inline-block;flex-shrink:0;"></span>
                            <span style="font-size:12px;color:#495057;flex:1;"><?php echo htmlspecialchars($s->title); ?></span>
                            <span style="font-size:13px;font-weight:700;color:#212529;"><?php echo $s->total; ?></span>
                        </div>
                        <?php endforeach; ?>
                        <?php if ($task_expired > 0): ?>
                        <div class="ed-stat-pill mt-1" style="background:#fff5f5;border-color:#f5c6cb;color:#721c24;">
                            <i data-feather="alert-triangle" style="width:12px;height:12px;"></i>
                            <?php echo $task_expired; ?> Overdue
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- ═══════════════════════════════════════════
         ROW 3 · STAFF (staff only) | CLIENTS & ACCOUNT INFO
    ═══════════════════════════════════════════ -->
    <div class="row g-3 mb-4">

        <?php if (!$is_client_view): ?>
        <!-- Staff & Operations — staff users only -->
        <div class="col-12 col-md-6 col-xl-6">
            <div class="ed-section h-100">
                <div class="ed-section-header">
                    <div class="ed-section-icon bg-staff">
                        <i data-feather="users" class="c-staff" style="width:18px;height:18px"></i>
                    </div>
                    <h2>Staff &amp; Operations</h2>
                    <span class="ed-section-sub"><a href="<?php echo get_uri('team_members'); ?>" style="color:#868e96;font-size:12px;">View →</a></span>
                </div>

                <!-- Utilisation donut -->
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div style="width:90px;height:90px;flex-shrink:0;position:relative;">
                        <canvas id="staffDonut"></canvas>
                        <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);text-align:center;pointer-events:none;">
                            <div style="font-size:18px;font-weight:800;line-height:1;"><?php echo $staff_utilisation; ?>%</div>
                            <div style="font-size:9px;color:#868e96;">Online</div>
                        </div>
                    </div>
                    <div class="flex-fill">
                        <?php
                        $staff_rows = [
                            ['label'=>'Total Staff',   'count'=>$total_staff,       'color'=>'#495057'],
                            ['label'=>'Clocked In',    'count'=>$staff_clocked_in,  'color'=>'#27ae60'],
                            ['label'=>'Clocked Out',   'count'=>$staff_clocked_out, 'color'=>'#e74c3c'],
                            ['label'=>'On Leave Today','count'=>$staff_on_leave,    'color'=>'#f39c12'],
                        ];
                        foreach ($staff_rows as $sr): ?>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span style="font-size:12px;color:#495057;"><?php echo $sr['label']; ?></span>
                            <span style="font-size:13px;font-weight:700;color:<?php echo $sr['color']; ?>;"><?php echo $sr['count']; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Staff utilisation bar -->
                <div>
                    <div style="font-size:11px;color:#868e96;margin-bottom:4px;">Staff Utilisation</div>
                    <div class="ed-progress" style="height:10px;">
                        <div class="ed-progress-bar" style="width:<?php echo $staff_utilisation; ?>%;background:linear-gradient(90deg,#e91e63,#f06292);"></div>
                    </div>
                </div>

            </div>
        </div>
        <?php endif; ?>

        <!-- Clients & Leads (staff) / Account Overview (client) -->
        <div class="<?php echo $is_client_view ? 'col-12' : 'col-12 col-md-6 col-xl-6'; ?>">
            <div class="ed-section h-100">
                <div class="ed-section-header">
                    <div class="ed-section-icon bg-clients">
                        <i data-feather="<?php echo $is_client_view ? 'user' : 'users'; ?>" class="c-clients" style="width:18px;height:18px"></i>
                    </div>
                    <h2><?php echo $is_client_view ? 'Account Overview' : 'Clients &amp; Leads'; ?></h2>
                    <?php if (!$is_client_view): ?>
                    <span class="ed-section-sub"><a href="<?php echo get_uri('clients'); ?>" style="color:#868e96;font-size:12px;">View →</a></span>
                    <?php endif; ?>
                </div>

                <?php if ($is_client_view): ?>
                <!-- Client view: billing snapshot + contacts -->
                <div class="row g-2 mb-3">
                    <?php
                    $acc_items = [
                        ['label'=>'Contacts',        'count'=>$total_contacts,         'color'=>'#0097a7','bg'=>'#e0f7fa'],
                        ['label'=>'Open Projects',   'count'=>$project_open,           'color'=>'#27ae60','bg'=>'#e8f5e9'],
                        ['label'=>'Active Tickets',  'count'=>$ticket_active,          'color'=>'#e67e22','bg'=>'#fff3e0'],
                        ['label'=>'Invoiced',        'count'=>$currency_symbol . to_currency($revenue_invoiced), 'color'=>'#2196f3','bg'=>'#e3f2fd'],
                        ['label'=>'Paid',            'count'=>$currency_symbol . to_currency($revenue_paid),     'color'=>'#27ae60','bg'=>'#e8f5e9'],
                        ['label'=>'Outstanding',     'count'=>$currency_symbol . to_currency($revenue_due),      'color'=>'#e74c3c','bg'=>'#fdecea'],
                    ];
                    foreach ($acc_items as $ai): ?>
                    <div class="col-4 col-md-2">
                        <div class="ed-metric text-center" style="border-top:3px solid <?php echo $ai['color']; ?>;">
                            <div class="ed-metric-value" style="color:<?php echo $ai['color']; ?>;font-size:<?php echo is_numeric(str_replace([',','.',' '], '', $ai['count'])) ? '24px' : '16px'; ?>;"><?php echo $ai['count']; ?></div>
                            <div class="ed-metric-label"><?php echo $ai['label']; ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <!-- Billing progress bar -->
                <?php if ($revenue_invoiced > 0): ?>
                <div class="mt-2">
                    <div style="font-size:11px;color:#868e96;margin-bottom:4px;">Payment Collection Rate &nbsp;<strong style="color:#212529;"><?php echo $revenue_collection_rate; ?>%</strong></div>
                    <div class="ed-progress" style="height:8px;">
                        <div class="ed-progress-bar" style="width:<?php echo $paid_pct; ?>%;background:linear-gradient(90deg,#27ae60,#56d899);"></div>
                    </div>
                </div>
                <?php endif; ?>

                <?php else: ?>
                <!-- Staff view: client/lead tiles + open ticket widget -->
                <div class="row g-2 mb-3">
                    <?php
                    $cl_items = [
                        ['label'=>'Clients',   'count'=>$total_clients,  'color'=>'#0288d1'],
                        ['label'=>'Contacts',  'count'=>$total_contacts, 'color'=>'#0097a7'],
                        ['label'=>'Leads',     'count'=>$total_leads,    'color'=>'#7b1fa2'],
                    ];
                    foreach ($cl_items as $ci_item): ?>
                    <div class="col-4">
                        <div class="ed-metric text-center" style="border-top:3px solid <?php echo $ci_item['color']; ?>;">
                            <div class="ed-metric-value" style="color:<?php echo $ci_item['color']; ?>;"><?php echo $ci_item['count']; ?></div>
                            <div class="ed-metric-label"><?php echo $ci_item['label']; ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Clients with open tickets -->
                <div class="mt-1">
                    <?php echo clients_has_open_tickets_widget(); ?>
                </div>
                <?php endif; ?>

            </div>
        </div>

    </div>

    <!-- ═══════════════════════════════════════════
         ROW 4 · ASSETS  (shown only if enabled)
    ═══════════════════════════════════════════ -->
    <?php if ($assets_enabled): ?>
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="ed-section">
                <div class="ed-section-header">
                    <div class="ed-section-icon bg-assets">
                        <i data-feather="hard-drive" class="c-assets" style="width:18px;height:18px"></i>
                    </div>
                    <h2>Asset Fleet &amp; Health</h2>
                    <span class="ed-section-sub"><a href="<?php echo get_uri('clients/assets'); ?>" style="color:#868e96;font-size:12px;">Manage Assets →</a></span>
                </div>

                <div class="row g-3">
                    <!-- KPI metrics -->
                    <div class="col-12 col-md-5">
                        <div class="row g-2">
                            <?php
                            $asset_kpis = [
                                ['label'=>'Total Assets',     'count'=>$asset_total,          'color'=>'#9b59b6','icon'=>'hard-drive'],
                                ['label'=>'Online',           'count'=>$asset_online,         'color'=>'#27ae60','icon'=>'wifi'],
                                ['label'=>'Offline',          'count'=>$asset_offline,        'color'=>'#e74c3c','icon'=>'wifi-off'],
                                ['label'=>'Servers',          'count'=>$asset_servers,        'color'=>'#2196f3','icon'=>'server'],
                                ['label'=>'Workstations',     'count'=>$asset_workstations,   'color'=>'#0097a7','icon'=>'monitor'],
                                ['label'=>'Pending Reboot',   'count'=>$asset_pending_reboot, 'color'=>'#f39c12','icon'=>'refresh-cw'],
                                ['label'=>'Needs Patching',   'count'=>$asset_unpatched,      'color'=>'#e67e22','icon'=>'alert-triangle'],
                                ['label'=>'Unmapped',         'count'=>$asset_unmapped,       'color'=>'#95a5a6','icon'=>'link-2'],
                            ];
                            foreach ($asset_kpis as $ak): ?>
                            <div class="col-6 col-sm-3 col-md-6 col-lg-3">
                                <div class="ed-metric text-center" style="border-top:3px solid <?php echo $ak['color']; ?>;">
                                    <div class="ed-metric-value" style="color:<?php echo $ak['color']; ?>;"><?php echo $ak['count']; ?></div>
                                    <div class="ed-metric-label"><?php echo $ak['label']; ?></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Asset health donut -->
                    <div class="col-12 col-md-3 d-flex align-items-center justify-content-center">
                        <?php
                        $asset_donut_total = max($asset_total, 1);
                        $online_pct  = round($asset_online  / $asset_donut_total * 100);
                        $offline_pct = round($asset_offline / $asset_donut_total * 100);
                        $other_pct   = max(0, 100 - $online_pct - $offline_pct);
                        ?>
                        <div style="position:relative;width:160px;height:160px;">
                            <canvas id="assetDonut"></canvas>
                            <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);text-align:center;">
                                <div style="font-size:28px;font-weight:800;color:#9b59b6;line-height:1;"><?php echo $online_pct; ?>%</div>
                                <div style="font-size:11px;color:#868e96;">Online</div>
                            </div>
                        </div>
                    </div>

                    <!-- Sync & health bars -->
                    <div class="col-12 col-md-4">
                        <div style="font-size:12px;font-weight:700;color:#868e96;text-transform:uppercase;letter-spacing:.5px;margin-bottom:10px;">Fleet Health</div>

                        <?php
                        $health_bars = [
                            ['label'=>'Online Rate',    'pct'=>$online_pct,                                                  'color'=>'#27ae60'],
                            ['label'=>'Patch Compliance','pct'=>$asset_total > 0 ? round((($asset_total-$asset_unpatched)/$asset_total)*100) : 0, 'color'=>'#2196f3'],
                            ['label'=>'Mapped to Client','pct'=>$asset_total > 0 ? round((($asset_total-$asset_unmapped)/$asset_total)*100) : 0, 'color'=>'#9b59b6'],
                        ];
                        foreach ($health_bars as $hb): ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between" style="font-size:12px;color:#495057;margin-bottom:3px;">
                                <span><?php echo $hb['label']; ?></span>
                                <span style="font-weight:700;color:<?php echo $hb['color']; ?>;"><?php echo $hb['pct']; ?>%</span>
                            </div>
                            <div class="ed-progress" style="height:8px;">
                                <div class="ed-progress-bar" style="width:<?php echo $hb['pct']; ?>%;background:<?php echo $hb['color']; ?>;"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>

                        <?php if ($asset_pending_reboot > 0 || $asset_unpatched > 0 || $asset_offline > 0): ?>
                        <div style="background:#fff5f5;border:1px solid #f5c6cb;border-radius:8px;padding:10px 12px;margin-top:8px;">
                            <div style="font-size:12px;font-weight:700;color:#721c24;margin-bottom:4px;">
                                <i data-feather="alert-circle" style="width:13px;height:13px;vertical-align:-2px;"></i>
                                Action Required
                            </div>
                            <?php if ($asset_offline > 0): ?>
                            <div style="font-size:11px;color:#721c24;"><?php echo $asset_offline; ?> asset(s) offline</div>
                            <?php endif; ?>
                            <?php if ($asset_pending_reboot > 0): ?>
                            <div style="font-size:11px;color:#721c24;"><?php echo $asset_pending_reboot; ?> pending reboot</div>
                            <?php endif; ?>
                            <?php if ($asset_unpatched > 0): ?>
                            <div style="font-size:11px;color:#721c24;"><?php echo $asset_unpatched; ?> need patching</div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ═══════════════════════════════════════════
         ROW 5 · EVENTS  |  ANNOUNCEMENTS
    ═══════════════════════════════════════════ -->
    <?php if (get_setting('module_event') || get_setting('module_announcement')): ?>
    <div class="row g-3 mb-4">

        <?php if (get_setting('module_event')): ?>
        <div class="col-12 col-md-6">
            <div class="ed-section h-100">
                <div class="ed-section-header">
                    <div class="ed-section-icon" style="background:#fff9e6;">
                        <i data-feather="calendar" style="color:#f39c12;width:18px;height:18px"></i>
                    </div>
                    <h2>Events Today</h2>
                </div>
                <?php echo events_today_widget(); ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (get_setting('module_announcement')): ?>
        <div class="col-12 col-md-6">
            <div class="ed-section h-100">
                <div class="ed-section-header">
                    <div class="ed-section-icon" style="background:#e8f4f8;">
                        <i data-feather="bell" style="color:#3498db;width:18px;height:18px"></i>
                    </div>
                    <h2>Announcement</h2>
                </div>
                <?php echo last_announcement_widget(); ?>
            </div>
        </div>
        <?php endif; ?>

    </div>
    <?php endif; ?>

    <!-- ═══════════════════════════════════════════
         ROW 6 · MY TASKS  |  TIMESHEETS
    ═══════════════════════════════════════════ -->
    <div class="row g-3 mb-2">
        <div class="col-12 <?php echo (get_setting('module_project_timesheet') && $login_user->is_admin) ? 'col-md-8' : ''; ?>">
            <div class="ed-section">
                <div class="ed-section-header">
                    <div class="ed-section-icon bg-tasks">
                        <i data-feather="list" class="c-tasks" style="width:18px;height:18px"></i>
                    </div>
                    <h2>My Tasks</h2>
                </div>
                <?php echo my_tasks_list_widget(); ?>
            </div>
        </div>
        <?php if (get_setting('module_project_timesheet') && $login_user->is_admin): ?>
        <div class="col-12 col-md-4">
            <div class="ed-section">
                <div class="ed-section-header">
                    <div class="ed-section-icon" style="background:#e8f0fe;">
                        <i data-feather="clock" style="color:#3f51b5;width:18px;height:18px"></i>
                    </div>
                    <h2>Timesheets</h2>
                </div>
                <?php echo project_timesheet_statistics_widget("all_timesheets_statistics"); ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

</div><!-- /.ed-wrap -->

<?php echo view("dashboards/helper_js"); ?>

<script>
$(document).ready(function () {

    // ── Ticket 30-day trend line chart  (Chart.js v2 API) ────────
    (function () {
        var ctx = document.getElementById('ticketTrendChart');
        if (!ctx) return;
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo $ticket_trend_labels; ?>,
                datasets: [{
                    label: 'Tickets Created',
                    data: <?php echo $ticket_trend_values; ?>,
                    borderColor: '#e67e22',
                    backgroundColor: 'rgba(230,126,34,.08)',
                    borderWidth: 2,
                    pointRadius: 2,
                    pointHoverRadius: 5,
                    lineTension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: false },
                tooltips: { mode: 'index', intersect: false },
                scales: {
                    xAxes: [{ gridLines: { display: false }, ticks: { maxTicksLimit: 8, fontSize: 10 } }],
                    yAxes: [{ ticks: { beginAtZero: true, stepSize: 1, fontSize: 10 }, gridLines: { color: '#f1f3f5' } }]
                }
            }
        });
    })();

    // ── Project donut  (Chart.js v2 API) ─────────────────────────
    (function () {
        var ctx = document.getElementById('projectDonut');
        if (!ctx) return;
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Open', 'On Hold', 'Completed'],
                datasets: [{
                    data: [<?php echo $project_open; ?>, <?php echo $project_hold; ?>, <?php echo $project_completed; ?>],
                    backgroundColor: ['#27ae60', '#f39c12', '#adb5bd'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutoutPercentage: 68,
                legend: { display: false },
                tooltips: {
                    callbacks: {
                        label: function(item, data) {
                            return data.labels[item.index] + ': ' + data.datasets[0].data[item.index];
                        }
                    }
                }
            }
        });
    })();

    // ── Task donut  (Chart.js v2 API) ─────────────────────────────
    (function () {
        var ctx = document.getElementById('taskDonut');
        if (!ctx) return;
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($task_donut_labels); ?>,
                datasets: [{
                    data: <?php echo json_encode($task_donut_values); ?>,
                    backgroundColor: <?php echo json_encode($task_donut_colors); ?>,
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutoutPercentage: 68,
                legend: { display: false }
            }
        });
    })();

    <?php if (!$is_client_view): ?>
    // ── Staff utilisation donut  (Chart.js v2 API) ────────────────
    (function () {
        var ctx = document.getElementById('staffDonut');
        if (!ctx) return;
        var ci = <?php echo $staff_clocked_in; ?>;
        var co = <?php echo $staff_clocked_out; ?>;
        var ol = <?php echo $staff_on_leave; ?>;
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Clocked In', 'Clocked Out', 'On Leave'],
                datasets: [{
                    data: [ci, co, ol],
                    backgroundColor: ['#27ae60', '#e74c3c', '#f39c12'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutoutPercentage: 65,
                legend: { display: false }
            }
        });
    })();
    <?php endif; ?>

    <?php if ($assets_enabled): ?>
    // ── Asset health donut  (Chart.js v2 API) ─────────────────────
    (function () {
        var ctx = document.getElementById('assetDonut');
        if (!ctx) return;
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Online', 'Offline', 'Other'],
                datasets: [{
                    data: [<?php echo $asset_online; ?>, <?php echo $asset_offline; ?>, <?php echo max(0, $asset_total - $asset_online - $asset_offline); ?>],
                    backgroundColor: ['#27ae60', '#e74c3c', '#adb5bd'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutoutPercentage: 70,
                legend: { display: false }
            }
        });
    })();
    <?php endif; ?>

    // Re-init feather icons for dynamically rendered content
    if (typeof feather !== 'undefined') { feather.replace(); }
});
</script>
