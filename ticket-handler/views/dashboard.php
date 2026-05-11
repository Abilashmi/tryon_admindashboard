<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TryOn Support — Ticket Handler</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="<?= TH_ASSETS ?>/css/style.css" rel="stylesheet">
</head>
<body>

<!-- ═══════════════════════════════════════════════════════════
     SIDEBAR
════════════════════════════════════════════════════════════ -->
<aside class="th-sidebar" id="th-sidebar">

  <div class="th-brand">
    <div class="th-brand-icon"><i class="fas fa-ticket-alt"></i></div>
    <div class="th-brand-text">
      <span class="th-brand-name">TryOn</span>
      <span class="th-brand-sub">Support</span>
    </div>
  </div>

  <div class="th-sidebar-label">Navigation</div>
  <nav class="th-nav">
    <a href="#" class="th-nav-link active" data-section="overview">
      <i class="fas fa-gauge-high"></i>
      <span class="nav-text">Overview</span>
    </a>
    <a href="#" class="th-nav-link" data-section="tickets">
      <i class="fas fa-inbox"></i>
      <span class="nav-text">All Tickets</span>
      <span class="th-nav-badge" id="nav-open-count">0</span>
    </a>
    <a href="#" class="th-nav-link" data-section="priority">
      <i class="fas fa-fire-flame-curved"></i>
      <span class="nav-text">Priority Queue</span>
      <span class="th-nav-badge danger" id="nav-critical-count" style="display:none">0</span>
    </a>
    <a href="#" class="th-nav-link" data-section="history">
      <i class="fas fa-clock-rotate-left"></i>
      <span class="nav-text">History</span>
    </a>
  </nav>

  <div class="th-sidebar-label push">Quick Stats</div>
  <div class="th-sb-stats">
    <div class="th-sb-stat">
      <span class="th-sb-stat-label">Resolved</span>
      <span class="th-sb-stat-val" id="sb-resolved">0</span>
    </div>
    <div class="th-sb-stat">
      <span class="th-sb-stat-label">XP Earned</span>
      <span class="th-sb-stat-val gold" id="sb-xp">0</span>
    </div>
    <div class="th-sb-stat">
      <span class="th-sb-stat-label">Speed Bonuses</span>
      <span class="th-sb-stat-val" id="sb-speed">0</span>
    </div>
  </div>

  <div class="th-sb-user" id="th-sidebar-user">
    <div class="th-sb-avatar" id="th-user-avatar">T</div>
    <div>
      <span class="th-sb-uname" id="th-user-name">—</span>
      <span class="th-sb-ulevel" id="th-user-level">Level 1</span>
    </div>
    <a href="<?= TH_WEB ?>/logout" class="th-sb-logout" title="Logout">
      <i class="fas fa-arrow-right-from-bracket"></i>
    </a>
  </div>

</aside>

<!-- ═══════════════════════════════════════════════════════════
     MAIN WRAPPER
════════════════════════════════════════════════════════════ -->
<div class="th-main">

  <!-- ── Topbar ─────────────────────────────────────────── -->
  <header class="th-topbar">

    <button class="th-hamburger" id="th-hamburger">
      <i class="fas fa-bars"></i>
    </button>

    <div class="th-tb-search">
      <i class="fas fa-magnifying-glass"></i>
      <input type="text" id="topbar-search" placeholder="Search tickets, stores, customers…">
    </div>

    <div class="th-tb-right">
      <div class="th-xp-pill">
        <i class="fas fa-bolt"></i>
        <span id="topbar-xp">0 XP</span>
      </div>
      <div class="th-lv-ring" id="topbar-level-ring">
        <span id="topbar-level">1</span>
      </div>
      <button class="th-btn-new" id="th-new-ticket-btn">
        <i class="fas fa-plus"></i>
        New Ticket
      </button>
    </div>

  </header>

  <!-- ── Content ────────────────────────────────────────── -->
  <main class="th-content">

    <!-- ════════ OVERVIEW ════════ -->
    <section class="th-section active" id="section-overview">

      <!-- Hero -->
      <div class="th-hero">
        <div class="th-hero-copy">
          <div class="th-hero-kicker">Ticket operations</div>
          <h1 class="th-hero-title">Ticket Handler Dashboard</h1>
          <p class="th-hero-sub" id="ov-greeting">Good morning — here's your queue</p>
          <p class="th-hero-note" id="ov-welcome-sub">Stay on top of your tickets and level up</p>
        </div>
        <div class="th-hero-meta">
          <div class="th-date-chip">
            <i class="fas fa-calendar-day"></i>
            <span id="ov-date"></span>
          </div>
          <div class="th-hero-pill">
            <i class="fas fa-bolt"></i>
            <span id="topbar-xp-hero">0 XP</span>
          </div>
        </div>
      </div>

      <!-- Snapshot Row -->
      <div class="th-snapshot-grid">
        <div class="th-volume-card th-card">
          <div class="th-card-hd">
            <div>
              <div class="th-card-title"><i class="fas fa-chart-column"></i>Ticket Volume</div>
              <div class="th-card-mini">Real-time queue movement and recent resolution pace</div>
            </div>
            <div class="th-chip-row">
              <span class="th-chip active">7 days</span>
              <span class="th-chip">30 days</span>
            </div>
          </div>
          <div class="th-volume-top">
            <div>
              <div class="th-volume-value" id="ov-volume-total">0</div>
              <div class="th-volume-sub" id="ov-volume-change">Loading ticket totals…</div>
            </div>
            <div class="th-volume-foot">
              <span><i class="fas fa-circle" style="color:#b8b0a0"></i>Resolved</span>
              <span><i class="fas fa-circle" style="color:var(--brand)"></i>Projected</span>
            </div>
          </div>
          <div class="th-volume-chart" id="ov-volume-chart"></div>
        </div>

        <div class="th-queue-card">
          <div class="th-queue-head">
            <div>
              <div class="th-queue-kicker">Queue status</div>
              <div class="th-queue-title">At a glance</div>
            </div>
            <div class="th-queue-badge"><i class="fas fa-bell"></i> Live</div>
          </div>
          <div class="th-queue-stat urgent">
            <div>
              <span>Urgent Tickets</span>
              <strong id="ov-urgent-count">0</strong>
            </div>
            <i class="fas fa-triangle-exclamation"></i>
          </div>
          <div class="th-queue-stat open">
            <div>
              <span>Open Tickets</span>
              <strong id="ov-open-count">0</strong>
            </div>
            <i class="fas fa-inbox"></i>
          </div>
          <div class="th-queue-stat closed">
            <div>
              <span>Closed (24h)</span>
              <strong id="ov-closed-count">0</strong>
            </div>
            <i class="fas fa-circle-check"></i>
          </div>
        </div>
      </div>

      <!-- KPI Row -->
      <div class="th-kpi-row" id="ov-kpi-grid"></div>

      <!-- Queue Progress Strip -->
      <div class="th-qstrip">
        <div class="th-qs-icon"><i class="fas fa-layer-group"></i></div>
        <div>
          <div class="th-qs-msg" id="ov-qb-msg">Loading queue…</div>
          <div class="th-qs-sub" id="ov-qb-sub">Claim and resolve tickets to earn XP</div>
        </div>
        <div class="th-qs-bar-wrap">
          <div class="th-qs-bar">
            <div class="th-qs-bar-fill" id="ov-qb-bar"></div>
          </div>
          <span class="th-qs-pct" id="ov-qb-pct">0%</span>
        </div>
      </div>

      <!-- Two column layout -->
      <div class="th-ov-body">

        <!-- LEFT: Active Queue -->
        <div>
          <div class="th-card">
            <div class="th-card-hd">
              <span class="th-card-title"><i class="fas fa-inbox"></i>Active Queue</span>
              <a href="#" class="th-view-all" data-goto="tickets">View all →</a>
            </div>
            <div id="ov-ticket-list"></div>
          </div>
        </div>

        <!-- RIGHT: Stats -->
        <div>

          <!-- XP Progress -->
          <div class="th-card" style="margin-bottom:14px">
            <div class="th-card-title" style="margin-bottom:14px"><i class="fas fa-bolt"></i>XP Progress</div>
            <div class="th-xp-row">
              <span class="th-xp-badge" id="ov-xp-level">LV 1</span>
              <div class="th-xp-track">
                <div class="th-xp-fill" id="ov-xp-bar" style="width:0%"></div>
              </div>
              <span class="th-xp-nums" id="ov-xp-label">0 / 1000</span>
            </div>
            <div class="th-xp-sub" style="margin-top:8px" id="ov-xp-sub">Keep resolving to level up!</div>
          </div>

          <!-- Priority Breakdown -->
          <div class="th-card" style="margin-bottom:14px">
            <div class="th-card-title" style="margin-bottom:14px"><i class="fas fa-chart-bar"></i>Priority Breakdown</div>
            <div id="ov-priority-breakdown"></div>
          </div>

          <!-- Quick Actions -->
          <div class="th-card" style="margin-bottom:14px">
            <div class="th-card-title" style="margin-bottom:14px"><i class="fas fa-bolt"></i>Quick Actions</div>
            <div class="th-quick-actions">
              <button class="th-quick-action" id="ov-action-new-ticket" type="button">
                <i class="fas fa-plus"></i>
                <span>
                  <strong>Create ticket</strong>
                  <small>Open the raise ticket form</small>
                </span>
              </button>
              <button class="th-quick-action ghost" type="button" data-goto="priority">
                <i class="fas fa-fire-flame-curved"></i>
                <span>
                  <strong>Open priority queue</strong>
                  <small>Focus on urgent work</small>
                </span>
              </button>
            </div>
          </div>

          <!-- Recent Activity -->
          <div class="th-card">
            <div class="th-card-title" style="margin-bottom:14px"><i class="fas fa-clock-rotate-left"></i>Recent Activity</div>
            <div id="ov-activity"></div>
          </div>

        </div>
      </div>

    </section>

    <!-- ════════ ALL TICKETS ════════ -->
    <section class="th-section" id="section-tickets">

      <div class="th-page-hd">
        <div>
          <h4 class="th-page-title">All Tickets</h4>
          <p class="th-page-sub" id="tickets-count-label">Loading…</p>
        </div>
      </div>

      <!-- Toolbar -->
      <div class="th-toolbar">
        <div class="th-tabs" id="tickets-filter-tabs">
          <button class="th-tab active" data-filter="all">All</button>
          <button class="th-tab" data-filter="open"><span class="dot dot-orange"></span>Open</button>
          <button class="th-tab" data-filter="in_progress"><span class="dot dot-yellow"></span>In Progress</button>
          <button class="th-tab" data-filter="resolved"><span class="dot dot-cyan"></span>Resolved</button>
        </div>
        <div class="th-search">
          <i class="fas fa-magnifying-glass"></i>
          <input type="text" id="tickets-search" placeholder="Search tickets…">
        </div>
      </div>

      <div id="tickets-list"></div>

    </section>

    <!-- ════════ PRIORITY QUEUE ════════ -->
    <section class="th-section" id="section-priority">

      <div class="th-page-hd">
        <div>
          <h4 class="th-page-title"><i class="fas fa-fire-flame-curved" style="color:#ef4444;margin-right:8px"></i>Priority Queue</h4>
          <p class="th-page-sub">Critical &amp; High priority tickets demanding immediate attention</p>
        </div>
        <div class="pq-legend">
          <span><span class="dot dot-orange" style="background:#ef4444"></span>Critical · 100 XP</span>
          <span><span class="dot dot-orange"></span>High · 50 XP</span>
        </div>
      </div>

      <div class="pq-alert hidden" id="pq-alert">
        <i class="fas fa-triangle-exclamation"></i>
        <span id="pq-alert-msg"></span>
        <span style="margin-left:auto;cursor:pointer;opacity:.7" id="pq-dismiss">✕</span>
      </div>

      <div class="th-pq-grid" id="priority-queue-grid"></div>

    </section>

    <!-- ════════ HISTORY ════════ -->
    <section class="th-section" id="section-history">

      <div class="th-page-hd">
        <div>
          <h4 class="th-page-title">Resolution History</h4>
          <p class="th-page-sub">All resolved tickets &amp; XP earned</p>
        </div>
        <div class="th-hist-stats">
          <div class="th-hs">
            <span class="th-hs-num" id="hist-total-resolved">0</span>
            <span class="th-hs-label">Resolved</span>
          </div>
          <div class="th-hs">
            <span class="th-hs-num" id="hist-total-xp">0</span>
            <span class="th-hs-label">XP Earned</span>
          </div>
          <div class="th-hs">
            <span class="th-hs-num" id="hist-speed-bonuses">0</span>
            <span class="th-hs-label">Speed Bonuses</span>
          </div>
        </div>
      </div>

      <div id="history-timeline"></div>

    </section>

  </main>
</div>

<!-- ═══════════════════════════════════════════════════════════
     NEW TICKET MODAL
════════════════════════════════════════════════════════════ -->
<div class="th-overlay hidden" id="th-modal-overlay"></div>
<div class="th-modal hidden" id="th-modal-new">
  <div class="modal-hd">
    <div class="modal-title">
      <i class="fas fa-ticket-alt"></i>Raise New Ticket
    </div>
    <button class="modal-close" id="th-modal-close"><i class="fas fa-xmark"></i></button>
  </div>
  <div class="modal-body">
    <div class="form-row">
      <div class="form-grp" style="flex:1 1 100%">
        <label class="form-lbl">Ticket Title *</label>
        <input type="text" id="nt-title" class="form-inp" placeholder="Brief description of the issue…">
      </div>
    </div>
    <div class="form-row">
      <div class="form-grp">
        <label class="form-lbl">Store Name</label>
        <input type="text" id="nt-store" class="form-inp" placeholder="e.g. Nisha Boutique">
      </div>
      <div class="form-grp">
        <label class="form-lbl">Raised By</label>
        <input type="text" id="nt-raised" class="form-inp" placeholder="Customer name">
      </div>
    </div>
    <div class="form-row">
      <div class="form-grp">
        <label class="form-lbl">Priority</label>
        <select id="nt-priority" class="form-sel">
          <option value="low">Low — 10 XP</option>
          <option value="medium" selected>Medium — 25 XP</option>
          <option value="high">High — 50 XP</option>
          <option value="critical">Critical — 100 XP ⚡</option>
        </select>
      </div>
      <div class="form-grp">
        <label class="form-lbl">Category</label>
        <select id="nt-category" class="form-sel">
          <option value="bug">Bug</option>
          <option value="feature">Feature Request</option>
          <option value="billing">Billing</option>
          <option value="account">Account</option>
          <option value="delivery">Delivery</option>
          <option value="other" selected>Other</option>
        </select>
      </div>
    </div>
    <div class="form-row">
      <div class="form-grp" style="flex:1 1 100%">
        <label class="form-lbl">Description</label>
        <textarea id="nt-desc" class="form-ta" placeholder="Detailed description of the issue…" rows="3"></textarea>
      </div>
    </div>
  </div>
  <div class="modal-foot">
    <button class="btn-ghost" id="th-modal-cancel">Cancel</button>
    <button class="btn-primary" id="nt-submit">
      <i class="fas fa-paper-plane"></i>Raise Ticket
    </button>
  </div>
</div>

<!-- ═══════════════════════════════════════════════════════════
     TICKET DETAIL PANEL
════════════════════════════════════════════════════════════ -->
<div class="th-dp-overlay hidden" id="th-detail-overlay"></div>
<div class="th-dp hidden" id="th-detail-panel">
  <div class="dp-hd">
    <button class="dp-back" id="th-detail-close">
      <i class="fas fa-arrow-left"></i>Back
    </button>
    <span class="dp-ticket-id" id="dp-id">#0000</span>
    <div class="dp-actions" id="dp-actions"></div>
  </div>
  <div class="dp-body" id="th-detail-body">
    <!-- rendered by JS -->
  </div>
</div>

<!-- XP popup layer -->
<div id="xp-layer"></div>

<!-- Toast layer -->
<div id="toast-layer"></div>

<canvas id="confetti-canvas" style="position:fixed;inset:0;pointer-events:none;z-index:9999;width:100%;height:100%"></canvas>

<script src="<?= TH_ASSETS ?>/js/app.js"></script>
</body>
</html>
