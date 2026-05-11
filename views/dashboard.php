<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LevelUp Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="/tryon-dashboard/public/assets/css/style.css" rel="stylesheet">
<link href="/tryon-dashboard/public/assets/css/staff-scoped.css" rel="stylesheet">
</head>
<body>

<!-- Raise Ticket Modal -->
<div class="rt-modal d-none" id="raise-ticket-modal">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="fw-bold mb-0"><i class="fas fa-ticket-alt me-2" style="color:var(--accent)"></i>Raise New Ticket</h6>
    <button class="btn-icon" id="rt-close"><i class="fas fa-times"></i></button>
  </div>
  <div class="row g-2 mb-2">
    <div class="col-12">
      <input type="text" id="rt-title" class="form-control" placeholder="Ticket title…">
    </div>
    <div class="col-md-6">
      <input type="text" id="rt-store" class="form-control" placeholder="Store name (optional)">
    </div>
    <div class="col-md-6">
      <input type="text" id="rt-raised-by" class="form-control" placeholder="Raised by (customer name)">
    </div>
    <div class="col-md-6">
      <select id="rt-priority" class="form-select">
        <option value="low">Low — 10 XP</option>
        <option value="medium" selected>Medium — 25 XP</option>
        <option value="high">High — 50 XP</option>
        <option value="critical">Critical — 100 XP ⚡</option>
      </select>
    </div>
    <div class="col-md-6">
      <select id="rt-category" class="form-select">
        <option value="bug">Bug</option>
        <option value="feature">Feature Request</option>
        <option value="billing">Billing</option>
        <option value="account">Account</option>
        <option value="delivery">Delivery</option>
        <option value="other" selected>Other</option>
      </select>
    </div>
    <div class="col-12">
      <textarea id="rt-desc" class="form-control" rows="2" placeholder="Describe the issue…" style="resize:none"></textarea>
    </div>
  </div>
  <button class="btn btn-success-gd w-100" id="rt-submit"><i class="fas fa-paper-plane me-2"></i>Raise Ticket</button>
</div>

<!-- Quick Task Modal -->
<div class="qt-overlay d-none" id="qt-overlay"></div>
<div class="qt-modal d-none" id="qt-modal">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="fw-bold mb-0"><i class="fas fa-plus-circle me-2 text-info"></i>Quick Add Task</h6>
    <button class="btn-icon" id="qt-close"><i class="fas fa-times"></i></button>
  </div>
  <input type="text" id="qt-title" class="form-control mb-2" placeholder="What will you conquer today?">
  <div class="d-flex gap-2">
    <select id="qt-diff" class="form-select">
      <option value="easy">Easy (10 XP)</option>
      <option value="medium" selected>Medium (25 XP)</option>
      <option value="hard">Hard (50 XP)</option>
      <option value="epic">Epic (100 XP)</option>
    </select>
    <button class="btn btn-success-gd px-4" id="qt-add">Add</button>
  </div>
</div>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <i class="fas fa-gamepad"></i>
    <span>LevelUp</span>
  </div>
  <nav class="sidebar-nav">
    <a href="#" class="nav-link active" data-section="overview"><i class="fas fa-home"></i> Overview</a>
    <a href="#" class="nav-link" data-section="tasks"><i class="fas fa-tasks"></i> Tasks</a>
    <a href="#" class="nav-link" data-section="challenges"><i class="fas fa-fire"></i> Challenges</a>
    <a href="#" class="nav-link" data-section="achievements"><i class="fas fa-trophy"></i> Achievements</a>
    <a href="#" class="nav-link" data-section="focus"><i class="fas fa-clock"></i> Focus Timer</a>
    <a href="#" class="nav-link" data-section="journey"><i class="fas fa-map"></i> Journey Map</a>
    <a href="#" class="nav-link" data-section="activity"><i class="fas fa-history"></i> Activity</a>
    <a href="#" class="nav-link" data-section="staff"><i class="fas fa-people-roof"></i> Staff Handler</a>
    <a href="#" class="nav-link" data-section="settings"><i class="fas fa-cog"></i> Settings</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-mini" id="user-mini">
      <div class="user-avatar" id="sidebar-avatar">?</div>
      <div>
        <div class="fw-bold small" id="sidebar-username">—</div>
        <div class="text-muted" style="font-size:.7rem" id="sidebar-level">Level —</div>
      </div>
    </div>
    <a href="/tryon-dashboard/public/logout" class="btn-logout mt-2"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
</aside>

<!-- Main content -->
<main class="main-content" id="main-content">

  <!-- Top bar -->
  <header class="topbar">
    <button class="btn-icon d-lg-none" id="sidebar-toggle"><i class="fas fa-bars"></i></button>
    <div class="topbar-greeting">
      <h5 class="mb-0 fw-bold" id="greeting">Welcome back!</h5>
      <small class="topbar-sub" id="greeting-sub">Start completing tasks to build your streak!</small>
    </div>
    <div class="topbar-xp ms-auto me-3 d-none d-md-flex">
      <div class="xp-mini">
        <span id="top-xp-label">0 / 1000 XP</span>
        <div class="xp-mini-bar"><div class="xp-mini-fill" id="top-xp-fill" style="width:0%"></div></div>
      </div>
    </div>
    <div class="streak-badge me-2" id="streak-badge"><i class="fas fa-fire"></i> <span id="top-streak">0</span></div>
    <button class="btn-quick-task" id="topbar-quick-task"><i class="fas fa-plus me-1"></i>Quick Task</button>
  </header>

  <!-- Level-up toast -->
  <div class="levelup-toast d-none" id="levelup-toast">
    <i class="fas fa-star text-warning me-2"></i>
    <strong id="levelup-msg">LEVEL UP!</strong>
  </div>

  <!-- ===================== OVERVIEW ===================== -->
  <section class="section active" id="section-overview">

    <!-- Level + XP progress row -->
    <div class="ov-level-row mb-4">
      <div class="ov-level-badge">
        <div class="level-num" id="ov-level-circle">1</div>
        <div class="level-info">
          <span class="level-lbl">LEVEL</span>
          <span class="level-name" id="ov-level-name">Newcomer</span>
        </div>
      </div>
      <div class="flex-grow-1 mx-3">
        <div class="d-flex justify-content-between mb-1">
          <span class="xp-from-to" id="ov-xp-label">0 / 1000 XP</span>
          <span class="xp-pct-txt" id="ov-xp-pct">0% Complete</span>
        </div>
        <div class="progress-track">
          <div class="progress-fill-gd" id="ov-xp-bar" style="width:0%"></div>
        </div>
      </div>
      <div class="ov-next-level-box">
        <span class="next-lbl">NEXT</span>
        <span class="next-num" id="ov-next-level">2</span>
      </div>
    </div>

    <!-- Stat cards -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-md-3">
        <div class="stat-card">
          <div class="stat-card-top">
            <div class="stat-icon bg-green"><i class="fas fa-check-circle"></i></div>
            <span class="stat-change neutral" id="stat-tasks-change">+0%</span>
          </div>
          <div class="stat-value" id="stat-tasks-today">0</div>
          <div class="stat-label">Tasks Today</div>
          <div class="stat-sub" id="stat-tasks-total">0 total</div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-card">
          <div class="stat-card-top">
            <div class="stat-icon bg-orange"><i class="fas fa-clock"></i></div>
            <span class="stat-change neutral" id="stat-focus-change">+0%</span>
          </div>
          <div class="stat-value" id="stat-focus-min">0m</div>
          <div class="stat-label">Focus Minutes</div>
          <div class="stat-sub" id="stat-focus-sub">0 last week</div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-card">
          <div class="stat-card-top">
            <div class="stat-icon bg-purple"><i class="fas fa-bolt"></i></div>
            <span class="stat-change neutral" id="stat-xp-change">+0%</span>
          </div>
          <div class="stat-value" id="stat-xp">0</div>
          <div class="stat-label">Total XP</div>
          <div class="stat-sub" id="stat-xp-sub">Level 1</div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-card">
          <div class="stat-card-top">
            <div class="stat-icon bg-teal"><i class="fas fa-trophy"></i></div>
            <span class="stat-change neutral" id="stat-ach-change">+0%</span>
          </div>
          <div class="stat-value" id="stat-achievements">0</div>
          <div class="stat-label">Achievements</div>
          <div class="stat-sub" id="stat-ach-sub">0 / 8 unlocked</div>
        </div>
      </div>
    </div>

    <!-- Main two-column grid -->
    <div class="row g-4">

      <!-- LEFT column -->
      <div class="col-lg-7">

        <!-- Your Tasks -->
        <div class="card-gd mb-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="section-title"><i class="fas fa-tasks me-2 text-accent2"></i>Your Tasks</h6>
          </div>
          <div id="ov-tasks-list"></div>
        </div>

        <!-- Active Challenges -->
        <div class="card-gd mb-4">
          <h6 class="section-title mb-3"><i class="fas fa-fire me-2 text-danger"></i>Active Challenges</h6>
          <div class="row g-3" id="ov-challenges-grid"></div>
        </div>

        <!-- Streak + Daily Progress -->
        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <div class="card-gd h-100">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <h6 class="section-title"><i class="fas fa-fire text-danger me-2"></i>Current Streak</h6>
                <span class="streak-days-badge" id="ov-streak-count">0 days</span>
              </div>
              <div class="text-muted small mb-3" id="ov-streak-sub">Start Streak</div>
              <div class="week-grid" id="week-grid"></div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="card-gd h-100">
              <h6 class="section-title mb-3"><i class="fas fa-chart-bar me-2" style="color:var(--accent2)"></i>Daily Progress</h6>
              <div class="mb-3">
                <div class="d-flex justify-content-between mb-1">
                  <span class="small">Tasks</span>
                  <span class="small fw-bold text-info" id="ov-tasks-pct">0%</span>
                </div>
                <div class="progress-track"><div class="progress-fill-green" id="ov-tasks-pct-bar" style="width:0%"></div></div>
              </div>
              <div>
                <div class="d-flex justify-content-between mb-1">
                  <span class="small">Focus</span>
                  <span class="small fw-bold" style="color:var(--accent2)" id="ov-focus-pct">0%</span>
                </div>
                <div class="progress-track"><div class="progress-fill-gd" id="ov-focus-pct-bar" style="width:0%"></div></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Achievements -->
        <div class="card-gd">
          <h6 class="section-title mb-3"><i class="fas fa-trophy me-2" style="color:var(--gold)"></i>Achievements</h6>
          <div class="row g-3" id="ov-achievements-grid"></div>
        </div>

      </div><!-- /left col -->

      <!-- RIGHT column -->
      <div class="col-lg-5">

        <!-- Focus Timer -->
        <div class="card-gd mb-4 text-center">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="section-title"><i class="fas fa-clock me-2" style="color:var(--accent2)"></i>Focus Timer</h6>
            <span class="text-muted small" id="timer-today-label">Today: 0m</span>
          </div>
          <div class="timer-ring-wrap mx-auto mb-3">
            <svg class="timer-svg" viewBox="0 0 220 220">
              <circle class="timer-track" cx="110" cy="110" r="96"/>
              <circle class="timer-progress" id="timer-circle" cx="110" cy="110" r="96"
                stroke-dasharray="603.19" stroke-dashoffset="603.19"/>
            </svg>
            <div class="timer-display">
              <div class="timer-time" id="timer-display">00:00</div>
              <div class="timer-status" id="timer-status">/ 25:00</div>
            </div>
          </div>
          <div class="d-flex justify-content-center gap-2 mb-3 flex-wrap">
            <button class="btn btn-outline-timer preset-btn" data-mins="15">15m</button>
            <button class="btn btn-outline-timer preset-btn active" data-mins="25">25m</button>
            <button class="btn btn-outline-timer preset-btn" data-mins="45">45m</button>
            <button class="btn btn-outline-timer preset-btn" data-mins="60">60m</button>
          </div>
          <div class="d-flex justify-content-center gap-2 flex-wrap">
            <button class="btn btn-success-gd px-4" id="timer-start"><i class="fas fa-play me-1"></i>Start Focus</button>
            <button class="btn btn-outline-secondary btn-sm px-3" id="timer-pause" disabled>Pause</button>
            <button class="btn btn-outline-danger btn-sm px-3" id="timer-reset">Reset</button>
          </div>
          <div class="mt-3 text-muted small">Complete to earn focus challenge progress</div>
        </div>

        <!-- Your Journey -->
        <div class="card-gd mb-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="section-title"><i class="fas fa-seedling me-2 text-info"></i>Your Journey</h6>
            <span class="text-accent2 small fw-bold" id="ov-journey-level">Level 1</span>
          </div>
          <div id="ov-journey-list" class="journey-list"></div>
          <div class="mt-3 pt-2" style="border-top:1px solid var(--border)">
            <div class="d-flex justify-content-between mb-1">
              <span class="small text-muted">Journey Progress</span>
              <span class="small" id="ov-journey-label">0 / 7 milestones</span>
            </div>
            <div class="progress-track"><div class="progress-fill-gd" id="ov-journey-bar" style="width:0%"></div></div>
          </div>
        </div>

        <!-- Recent Activity -->
        <div class="card-gd">
          <h6 class="section-title mb-3"><i class="fas fa-history me-2"></i>Recent Activity</h6>
          <div id="ov-activity-list"></div>
        </div>

      </div><!-- /right col -->

    </div><!-- /row -->

  </section>

  <!-- ===================== TASKS ===================== -->
  <section class="section" id="section-tasks">
    <div class="card-gd mb-4">
      <h6 class="section-title mb-3"><i class="fas fa-plus me-2"></i>Add New Task</h6>
      <div class="row g-2">
        <div class="col-md-7">
          <input type="text" id="task-title-input" class="form-control" placeholder="Task title…">
        </div>
        <div class="col-md-3">
          <select id="task-diff-select" class="form-select">
            <option value="easy">Easy — 10 XP</option>
            <option value="medium">Medium — 25 XP</option>
            <option value="hard">Hard — 50 XP</option>
            <option value="epic">Epic — 100 XP</option>
          </select>
        </div>
        <div class="col-md-2">
          <button class="btn btn-success-gd w-100" id="add-task-btn">Add Task</button>
        </div>
      </div>
    </div>
    <div class="card-gd">
      <h6 class="section-title mb-3">Pending Tasks</h6>
      <div id="tasks-list"></div>
    </div>
  </section>

  <!-- ===================== CHALLENGES ===================== -->
  <section class="section" id="section-challenges">
    <div class="row g-4" id="challenges-grid"></div>
  </section>

  <!-- ===================== ACHIEVEMENTS ===================== -->
  <section class="section" id="section-achievements">
    <div class="row g-4" id="achievements-grid"></div>
  </section>

  <!-- ===================== FOCUS (redirect) ===================== -->
  <section class="section" id="section-focus">
    <div class="card-gd text-center py-5">
      <div style="font-size:3rem;margin-bottom:16px">⏱️</div>
      <h5 class="mb-2">Focus Timer is on your Overview</h5>
      <p class="text-muted mb-4">The Focus Timer is in the right panel of your dashboard overview.</p>
      <button class="btn btn-primary-gd px-5" onclick="showSection('overview')">Go to Overview</button>
    </div>
  </section>

  <!-- ===================== JOURNEY MAP ===================== -->
  <section class="section" id="section-journey">
    <div class="card-gd">
      <h5 class="section-title mb-4"><i class="fas fa-map-marked-alt me-2"></i>Journey Map</h5>
      <div class="journey-map" id="journey-map"></div>
    </div>
  </section>

  <!-- ===================== ACTIVITY ===================== -->
  <section class="section" id="section-activity">
    <div class="card-gd">
      <h5 class="section-title mb-4"><i class="fas fa-history me-2"></i>Activity Timeline</h5>
      <div id="activity-timeline"></div>
    </div>
  </section>

  <!-- ===================== STAFF HANDLER ===================== -->
  <section class="section" id="section-staff">
    <div class="sh-shell" style="min-height: auto; background: transparent;">
      
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h5 class="fw-bold mb-1" style="color:var(--text)">
            <i class="fas fa-people-roof me-2" style="color:var(--sh-brand)"></i>Staff Handler
          </h5>
          <small class="text-muted">Manage your assigned work and tracking</small>
        </div>
        <div class="sh-topbar-actions">
          <div class="th-tabs" id="staff-nav-tabs">
            <button class="th-tab active" data-sh-section="dashboard">Dashboard</button>
            <button class="th-tab" data-sh-section="staffing">Assigned Work</button>
            <button class="th-tab" data-sh-section="schedules">Schedules</button>
          </div>
        </div>
      </div>

      <div class="sh-content" style="padding: 0;">
        <!-- Staff Dashboard -->
        <div class="sh-sub-section active" id="sh-section-dashboard">
          <div class="sh-hero mb-4">
            <div>
              <div class="sh-hero-kicker">Performance Overview</div>
              <h1>Welcome Back</h1>
              <p class="text-muted">Track only the tickets assigned to you and update their status as you work.</p>
            </div>
            <div class="sh-hero-actions">
              <span class="sh-chip">Assigned: <strong id="sh-assigned-total">0</strong></span>
              <span class="sh-chip dark">Completion: <strong id="sh-completion-rate">0%</strong></span>
            </div>
          </div>

            <div class="sh-overview-grid">
              <div class="sh-overview-left">
                <div class="sh-mini-row">
                  <div class="sh-ring-card">
                    <div class="sh-card-label">Completion</div>
                    <div class="sh-ring" id="sh-ring-completion" style="--value: 0"><span>0%</span></div>
                    <div class="sh-card-note">Finished assigned work</div>
                  </div>
                  <div class="sh-ring-card">
                    <div class="sh-card-label">Active Tickets</div>
                    <div class="sh-ring alt" id="sh-ring-active" style="--value: 0"><span>0</span></div>
                    <div class="sh-card-note">Open and in progress</div>
                  </div>
                  <div class="sh-heatmap-card">
                    <div class="sh-card-head">
                      <div>
                        <div class="sh-card-label">My Workload</div>
                        <div class="sh-card-sub">Assigned ticket mix by status</div>
                      </div>
                    </div>
                    <div class="sh-heatmap" id="sh-heatmap"></div>
                    <div class="sh-heatmap-legend"><span>Low</span><span class="bar"></span><span>Heavier load</span></div>
                  </div>
                </div>
                <div class="sh-schedule-card">
                  <div class="sh-card-head">
                    <div>
                      <div class="sh-card-label">Assigned Tickets</div>
                      <div class="sh-card-sub">Start work or resolve tickets you already own</div>
                    </div>
                  </div>
                  <div id="sh-assigned-preview"></div>
                </div>
              </div>
              <div class="sh-overview-right">
                <div class="sh-dark-card">
                  <div class="sh-dark-kicker">Assigned Now</div>
                  <div class="sh-dark-value" id="sh-open-count">0</div>
                  <div class="sh-dark-sub">Tickets waiting or in progress</div>
                </div>
                <div class="sh-workload-card">
                  <div class="sh-card-head">
                    <div class="sh-card-label">Status Breakdown</div>
                  </div>
                  <div id="sh-workload"></div>
                </div>
              </div>
            </div>
          </div>

          <!-- Staffing List -->
          <div class="sh-sub-section" id="sh-section-staffing" style="display: none;">
            <div class="sh-page-head">
              <div>
                <h2>Assigned Tickets</h2>
                <p>Tickets assigned to your account only.</p>
              </div>
              <div class="sh-page-actions">
                <button class="sh-chip active" data-filter="all">All</button>
                <button class="sh-chip" data-filter="open">Open</button>
                <button class="sh-chip" data-filter="in_progress">In Progress</button>
                <button class="sh-chip" data-filter="resolved">Resolved</button>
              </div>
            </div>
            <div id="sh-assigned-list"></div>
          </div>

          <!-- Schedules -->
          <div class="sh-sub-section" id="sh-section-schedules" style="display: none;">
            <div class="sh-page-head">
              <div>
                <h2>Work Schedule</h2>
                <p>Keep an eye on the ticket windows tied to your shift blocks.</p>
              </div>
            </div>
            <div class="sh-timeline-card">
              <div id="sh-timeline"></div>
            </div>
          </div>

        </div>
      </div>
    </div>
  </section>

  <!-- ===================== SETTINGS ===================== -->
  <section class="section" id="section-settings">
    <div class="row g-4">

      <!-- Profile -->
      <div class="col-md-6">
        <div class="card-gd">
          <h6 class="section-title mb-4"><i class="fas fa-user me-2" style="color:var(--accent2)"></i>Profile</h6>
          <div class="text-center mb-4">
            <div class="settings-avatar" id="settings-avatar">?</div>
            <div class="fw-bold mt-2" id="settings-username-display">—</div>
            <div class="text-muted small" id="settings-level-display">Level 1 — Newcomer</div>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold text-muted text-uppercase" style="letter-spacing:.5px">Avatar Color</label>
            <div class="d-flex gap-2 flex-wrap mt-2">
              <button class="color-swatch active" data-color="linear-gradient(135deg,#facc15,#eab308)" style="background:linear-gradient(135deg,#facc15,#eab308)"></button>
              <button class="color-swatch" data-color="linear-gradient(135deg,#ffffff,#a1a1aa)" style="background:linear-gradient(135deg,#ffffff,#a1a1aa)"></button>
              <button class="color-swatch" data-color="linear-gradient(135deg,#3b82f6,#2563eb)" style="background:linear-gradient(135deg,#3b82f6,#2563eb)"></button>
              <button class="color-swatch" data-color="linear-gradient(135deg,#f59e0b,#d97706)" style="background:linear-gradient(135deg,#f59e0b,#d97706)"></button>
              <button class="color-swatch" data-color="linear-gradient(135deg,#ef4444,#dc2626)" style="background:linear-gradient(135deg,#ef4444,#dc2626)"></button>
              <button class="color-swatch" data-color="linear-gradient(135deg,#ec4899,#db2777)" style="background:linear-gradient(135deg,#ec4899,#db2777)"></button>
            </div>
          </div>
        </div>
      </div>

      <!-- Daily Goals -->
      <div class="col-md-6">
        <div class="card-gd">
          <h6 class="section-title mb-4"><i class="fas fa-bullseye me-2" style="color:var(--gold)"></i>Daily Goals</h6>
          <div class="mb-4">
            <label class="form-label small fw-bold">Daily Task Goal: <span id="task-goal-val">5</span> tasks</label>
            <input type="range" class="form-range mt-1" id="task-goal-range" min="1" max="20" value="5">
            <div class="d-flex justify-content-between text-muted" style="font-size:.7rem"><span>1 task</span><span>20 tasks</span></div>
          </div>
          <div class="mb-4">
            <label class="form-label small fw-bold">Daily Focus Goal: <span id="focus-goal-val">30</span> minutes</label>
            <input type="range" class="form-range mt-1" id="focus-goal-range" min="15" max="120" step="15" value="30">
            <div class="d-flex justify-content-between text-muted" style="font-size:.7rem"><span>15 min</span><span>120 min</span></div>
          </div>
          <button class="btn btn-success-gd w-100" id="save-goals-btn"><i class="fas fa-save me-2"></i>Save Goals</button>
        </div>
      </div>

      <!-- Appearance -->
      <div class="col-md-6">
        <div class="card-gd">
          <h6 class="section-title mb-4"><i class="fas fa-palette me-2" style="color:var(--accent2)"></i>Appearance</h6>
          <label class="form-label small fw-bold text-muted text-uppercase" style="letter-spacing:.5px">Accent Color</label>
          <div class="d-flex gap-2 flex-wrap mt-2 mb-4">
            <button class="accent-swatch active" data-accent="#facc15" data-accent2="#eab308" style="background:linear-gradient(135deg,#facc15,#eab308)" title="Yellow"></button>
            <button class="accent-swatch" data-accent="#ffffff" data-accent2="#a1a1aa" style="background:linear-gradient(135deg,#ffffff,#a1a1aa)" title="White"></button>
            <button class="accent-swatch" data-accent="#3b82f6" data-accent2="#2563eb" style="background:linear-gradient(135deg,#3b82f6,#2563eb)" title="Blue"></button>
            <button class="accent-swatch" data-accent="#f59e0b" data-accent2="#d97706" style="background:linear-gradient(135deg,#f59e0b,#d97706)" title="Amber"></button>
            <button class="accent-swatch" data-accent="#ec4899" data-accent2="#db2777" style="background:linear-gradient(135deg,#ec4899,#db2777)" title="Pink"></button>
            <button class="accent-swatch" data-accent="#ef4444" data-accent2="#dc2626" style="background:linear-gradient(135deg,#ef4444,#dc2626)" title="Red"></button>
          </div>
          <div class="settings-preview p-3">
            <div class="d-flex align-items-center gap-3 mb-2">
              <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent2))"></div>
              <div>
                <div class="small fw-bold">Accent Preview</div>
                <div class="text-muted small">Applied across dashboard</div>
              </div>
            </div>
            <div class="progress-track"><div class="progress-fill-gd" style="width:65%"></div></div>
          </div>
        </div>
      </div>

      <!-- Notifications -->
      <div class="col-md-6">
        <div class="card-gd">
          <h6 class="section-title mb-4"><i class="fas fa-bell me-2 text-warning"></i>Notifications & Effects</h6>
          <div class="settings-toggle-row">
            <div>
              <div class="small fw-bold">Level Up Celebration</div>
              <div class="text-muted" style="font-size:.75rem">Show confetti & banner on level up</div>
            </div>
            <label class="toggle-switch">
              <input type="checkbox" id="notif-levelup" checked>
              <span class="toggle-slider"></span>
            </label>
          </div>
          <div class="settings-toggle-row">
            <div>
              <div class="small fw-bold">Achievement Notifications</div>
              <div class="text-muted" style="font-size:.75rem">Popup when achievement unlocked</div>
            </div>
            <label class="toggle-switch">
              <input type="checkbox" id="notif-achievement" checked>
              <span class="toggle-slider"></span>
            </label>
          </div>
          <div class="settings-toggle-row">
            <div>
              <div class="small fw-bold">XP Gain Popup</div>
              <div class="text-muted" style="font-size:.75rem">Show XP earned after each action</div>
            </div>
            <label class="toggle-switch">
              <input type="checkbox" id="notif-xp" checked>
              <span class="toggle-slider"></span>
            </label>
          </div>
          <button class="btn btn-success-gd w-100 mt-3" id="save-notifs-btn"><i class="fas fa-save me-2"></i>Save Preferences</button>
        </div>
      </div>

    </div>
  </section>

</main>

<canvas id="confetti-canvas" style="position:fixed;top:0;left:0;width:100%;height:100%;pointer-events:none;z-index:9999;"></canvas>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/tryon-dashboard/public/assets/js/dashboard.js"></script>
</body>
</html>
rc="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/tryon-dashboard/public/assets/js/dashboard.js"></script>
</body>
</html>
