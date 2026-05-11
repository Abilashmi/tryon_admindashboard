<?php
declare(strict_types=1);
$user = $user ?? ['username' => 'Staff'];
$stats = $stats ?? [];
$staffData = $staffData ?? [];
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Handler Dashboard</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="<?= SH_ASSETS ?>/css/style.css" rel="stylesheet">
<script>
window.__STAFF_DATA__ = <?= json_encode($staffData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
</script>
</head>
<body>
<div class="sh-shell">
  <aside class="sh-sidebar" id="sh-sidebar">
    <div class="sh-brand">
      <div class="sh-brand-icon"><i class="fas fa-people-roof"></i></div>
      <div>
        <div class="sh-brand-name">Staff Handler</div>
        <div class="sh-brand-sub">Logistics Pro</div>
      </div>
    </div>

    <nav class="sh-nav">
      <a href="#" class="sh-nav-link active" data-section="dashboard"><i class="fas fa-gauge-high"></i><span>Dashboard</span></a>
      <a href="#" class="sh-nav-link" data-section="staffing"><i class="fas fa-list-check"></i><span>Assigned Work</span></a>
      <a href="#" class="sh-nav-link" data-section="schedules"><i class="fas fa-calendar-days"></i><span>Schedules</span></a>
    </nav>

    <a class="sh-sidebar-cta" href="#" data-goto="staffing">
      <i class="fas fa-list-check"></i>
      <span>View My Queue</span>
    </a>

    <div class="sh-sidebar-footer">
      <a href="#" data-goto="settings"><i class="fas fa-gear"></i> Settings</a>
      <a href="#" data-goto="support"><i class="fas fa-headset"></i> Support</a>
    </div>
  </aside>

  <div class="sh-main">
    <header class="sh-topbar">
      <button class="sh-burger" id="sh-burger"><i class="fas fa-bars"></i></button>
      <div class="sh-search">
        <i class="fas fa-magnifying-glass"></i>
        <input type="text" id="sh-search-input" placeholder="Search tickets, stores, or customers…">
      </div>
      <div class="sh-topbar-actions">
        <span class="sh-live-pill"><i class="fas fa-circle"></i>Live Feed</span>
        <button class="sh-icon-btn"><i class="fas fa-bell"></i></button>
        <div class="sh-user-pill">
          <div class="sh-user-avatar"><?= strtoupper(substr((string)($user['username'] ?? 'S'), 0, 1)) ?></div>
          <div>
            <strong><?= htmlspecialchars((string)($user['username'] ?? 'Staff')) ?></strong>
            <span>Shift supervisor</span>
          </div>
        </div>
      </div>
    </header>

    <main class="sh-content">
      <section class="sh-section active" id="section-dashboard">
        <div class="sh-hero">
          <div>
            <div class="sh-hero-kicker">Assigned Work</div>
            <h1>Staff Handler</h1>
            <p>Track only the tickets assigned to you and update their status as you work.</p>
          </div>
          <div class="sh-hero-actions">
            <span class="sh-chip">Assigned: <strong id="sh-assigned-total">0</strong></span>
            <span class="sh-chip dark">Completion: <strong id="sh-completion-rate">0%</strong></span>
            <button class="sh-btn-primary" data-goto="staffing"><i class="fas fa-list-check"></i>Open Queue</button>
          </div>
        </div>

        <div class="sh-overview-grid">
          <div class="sh-overview-left">
            <div class="sh-mini-row">
              <div class="sh-ring-card">
                <div class="sh-card-label">Completion</div>
                <div class="sh-ring" data-value="<?= (int)round($staffData['overview']['completion_rate'] ?? 0) ?>"><span><?= (int)round($staffData['overview']['completion_rate'] ?? 0) ?>%</span></div>
                <div class="sh-card-note">Finished assigned work</div>
              </div>
              <div class="sh-ring-card">
                <div class="sh-card-label">Active Tickets</div>
                <div class="sh-ring alt" data-value="<?= (int)round((($staffData['overview']['open_count'] ?? 0) + ($staffData['overview']['in_progress'] ?? 0)) * 10) ?>"><span><?= (int)(($staffData['overview']['open_count'] ?? 0) + ($staffData['overview']['in_progress'] ?? 0)) ?></span></div>
                <div class="sh-card-note">Open and in progress</div>
              </div>
              <div class="sh-heatmap-card">
                <div class="sh-card-head">
                  <div>
                    <div class="sh-card-label">My Workload</div>
                    <div class="sh-card-sub">Assigned ticket mix by status</div>
                  </div>
                  <div class="sh-card-pills"><span>Open</span><span>Active</span><span>Done</span></div>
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
                <span class="sh-chip small" id="sh-assigned-count-badge">0 items</span>
              </div>
              <div id="sh-assigned-preview"></div>
            </div>

            <div class="sh-insight-card">
              <div>
                <div class="sh-card-label light">Completion Insight</div>
                <p>Your dashboard now reflects only the tickets assigned to you. Finish open items first to move the completion rate and clear the queue.</p>
              </div>
              <div class="sh-insight-art"><i class="fas fa-bolt"></i></div>
            </div>
          </div>

          <div class="sh-overview-right">
            <div class="sh-dark-card">
              <div class="sh-dark-kicker">Assigned Now</div>
              <div class="sh-dark-value" id="sh-open-count">0</div>
              <div class="sh-dark-sub">Tickets waiting or in progress</div>
              <div class="sh-dark-facepile">
                <span>OW</span><span>IP</span><span>OK</span><span>+</span>
              </div>
            </div>
            <div class="sh-dashed-card">
              <i class="fas fa-circle-check"></i>
              <strong id="sh-resolved-today">0 completed today</strong>
              <span>Assigned work finished in the last 24h</span>
            </div>
            <div class="sh-workload-card">
              <div class="sh-card-head">
                <div>
                  <div class="sh-card-label">Status Breakdown</div>
                  <div class="sh-card-sub">Assigned work by queue state</div>
                </div>
              </div>
              <div id="sh-workload"></div>
            </div>
            <div class="sh-announce-card">
              <div class="sh-card-label">Completion</div>
              <p id="sh-avg-resolution">Average resolution time will appear here.</p>
            </div>
          </div>
        </div>
      </section>

      <section class="sh-section" id="section-staffing">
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

        <div class="sh-directory-layout">
          <div class="sh-directory-card">
            <div id="sh-assigned-list"></div>
            <div class="sh-directory-footer"><a href="#" data-goto="staffing">View All Assigned Tickets</a></div>
          </div>

          <div class="sh-profile-column">
            <div class="sh-profile-card">
              <div class="sh-profile-top">
                <img alt="avatar" src="https://ui-avatars.com/api/?name=<?= urlencode((string)($user['username'] ?? 'Staff')) ?>&background=f7c948&color=111111&size=96">
                <div>
                  <h3><?= htmlspecialchars((string)($user['username'] ?? 'Staff')) ?></h3>
                  <p>Assigned work owner</p>
                </div>
              </div>
              <div class="sh-profile-score">
                <strong id="sh-profile-completion">0%</strong>
                <span>Completion</span>
              </div>
              <button class="sh-dark-btn" data-goto="dashboard">Back to summary</button>
              <button class="sh-light-btn" data-goto="schedules">View schedule</button>
            </div>

            <div class="sh-workload-card compact">
              <div class="sh-card-head">
                <div>
                  <div class="sh-card-label">Workload</div>
                </div>
              </div>
              <div id="sh-live-workload"></div>
            </div>

            <div class="sh-dark-card small">
              <div class="sh-dark-kicker">Recent Updates</div>
              <div id="sh-actions"></div>
            </div>
          </div>
        </div>
      </section>

      <section class="sh-section" id="section-schedules">
        <div class="sh-page-head">
          <div>
            <h2>Work Schedule</h2>
            <p>Keep an eye on the ticket windows tied to your shift blocks.</p>
          </div>
        </div>

        <div class="sh-schedule-layout">
          <div class="sh-timeline-card">
            <div class="sh-card-head">
              <div>
                <div class="sh-card-label">Daily Timeline</div>
                <div class="sh-card-sub">Your assigned work windows across the day</div>
              </div>
            </div>
            <div id="sh-timeline"></div>
          </div>

          <div class="sh-schedule-side">
            <div class="sh-availability-card">
              <div class="sh-card-label">Available Now</div>
              <div id="sh-available"></div>
            </div>
            <div class="sh-rotations-card">
              <div class="sh-card-label">Rotation Load</div>
              <div id="sh-rotations"></div>
            </div>
          </div>
        </div>
      </section>

      <section class="sh-section" id="section-settings">
        <div class="sh-page-head">
          <div>
            <h2>Settings</h2>
            <p>Manage your staff handler preferences.</p>
          </div>
        </div>

        <div class="sh-directory-layout">
          <div class="sh-directory-card">
            <div class="sh-card-head">
              <div>
                <div class="sh-card-label">Profile Preferences</div>
                <div class="sh-card-sub">Saved in this browser for your next session.</div>
              </div>
            </div>
            <form id="sh-settings-form" class="sh-settings-form">
              <label class="sh-setting-field">
                <span>Display Name</span>
                <input type="text" id="sh-setting-display-name" placeholder="Enter display name">
              </label>
              <label class="sh-setting-toggle">
                <input type="checkbox" id="sh-setting-focus-mode">
                <span>Enable focus mode highlights</span>
              </label>
              <div class="sh-page-actions">
                <button type="submit" class="sh-btn-primary"><i class="fas fa-floppy-disk"></i>Save Settings</button>
                <button type="button" class="sh-outline-btn" data-goto="dashboard"><i class="fas fa-arrow-left"></i>Back to Dashboard</button>
              </div>
            </form>
          </div>

          <div class="sh-profile-column">
            <div class="sh-dark-card small">
              <div class="sh-dark-kicker">Session</div>
              <div class="sh-available-item" style="border-bottom:none;padding-top:0">
                <div>
                  <strong>Need to leave?</strong>
                  <span>You can securely end this session.</span>
                </div>
              </div>
              <a href="/tryon-dashboard/staff-handler/logout" class="sh-light-btn" style="margin-top:10px;text-decoration:none">Logout</a>
            </div>
          </div>
        </div>
      </section>

      <section class="sh-section" id="section-support">
        <div class="sh-page-head">
          <div>
            <h2>Support</h2>
            <p>Raise a support request for staff handler issues.</p>
          </div>
        </div>

        <div class="sh-directory-layout">
          <div class="sh-directory-card">
            <div class="sh-card-head">
              <div>
                <div class="sh-card-label">Create Support Request</div>
                <div class="sh-card-sub">Sends request details to your default mail client.</div>
              </div>
            </div>
            <form id="sh-support-form" class="sh-settings-form">
              <label class="sh-setting-field">
                <span>Issue Title</span>
                <input type="text" id="sh-support-title" placeholder="Example: Unable to update ticket status" required>
              </label>
              <label class="sh-setting-field">
                <span>Details</span>
                <textarea id="sh-support-details" rows="5" placeholder="Describe what happened, and include ticket IDs if possible." required></textarea>
              </label>
              <div class="sh-page-actions">
                <button type="submit" class="sh-btn-primary"><i class="fas fa-paper-plane"></i>Send Request</button>
                <button type="button" class="sh-outline-btn" data-goto="dashboard"><i class="fas fa-house"></i>Go to Dashboard</button>
              </div>
            </form>
          </div>

          <div class="sh-profile-column">
            <div class="sh-workload-card compact">
              <div class="sh-card-head">
                <div>
                  <div class="sh-card-label">Quick Help</div>
                </div>
              </div>
              <div class="sh-rotation-item">
                <div>
                  <strong>Ticket Workflow</strong>
                  <span>Open → In Progress → Resolved</span>
                </div>
              </div>
              <div class="sh-rotation-item">
                <div>
                  <strong>Support Email</strong>
                  <span>support@tryon.com</span>
                </div>
              </div>
              <div class="sh-rotation-item" style="border-bottom:none">
                <div>
                  <strong>Escalation</strong>
                  <span>Priority issues within 30 minutes</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Analytics section intentionally removed for staff-only workflow -->
    </main>
  </div>
</div>
<script src="<?= SH_ASSETS ?>/js/app.js"></script>
</body>
</html>
