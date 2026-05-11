'use strict';

const BASE = '/tryon-dashboard/public';

// ── Settings ─────────────────────────────────────────────
let settings = {
  dailyTaskGoal : 5,
  dailyFocusGoal: 30,
  avatarColor   : 'linear-gradient(135deg,#facc15,#eab308)',
  accentColor   : '#facc15',
  accentColor2  : '#eab308',
  notifications : { levelup: true, achievement: true, xp: true }
};

function loadSettings() {
  try {
    const s = JSON.parse(localStorage.getItem('lu_settings') || '{}');
    settings = {
      ...settings, ...s,
      notifications: { ...settings.notifications, ...(s.notifications || {}) }
    };
  } catch(e) {}
  applySettings();
}

function saveSettings() {
  localStorage.setItem('lu_settings', JSON.stringify(settings));
}

function applySettings() {
  document.documentElement.style.setProperty('--accent',  settings.accentColor);
  document.documentElement.style.setProperty('--accent2', settings.accentColor2);
  document.querySelectorAll('.user-avatar, #settings-avatar').forEach(el => {
    el.style.background = settings.avatarColor;
  });
}

// ── API helper ───────────────────────────────────────────
async function api(path, body = null) {
  const opts = { headers: { 'Content-Type': 'application/json' } };
  if (body) { opts.method = 'POST'; opts.body = JSON.stringify(body); }
  const res = await fetch(BASE + path, opts);
  return res.json();
}

// ── State ────────────────────────────────────────────────
let state = {};

// ── Navigation ───────────────────────────────────────────
const sections = document.querySelectorAll('.section');
const navLinks  = document.querySelectorAll('.nav-link');

function showSection(id) {
  sections.forEach(s => s.classList.remove('active'));
  navLinks.forEach(l => l.classList.remove('active'));
  const target = document.getElementById('section-' + id);
  if (target) {
    target.classList.add('active');
    document.querySelector(`[data-section="${id}"]`)?.classList.add('active');
    
    // Auto-load sub-dashboards
    if (id === 'staff') loadShDashboard();
  }
}
window.showSection = showSection;

navLinks.forEach(link => {
  link.addEventListener('click', e => {
    e.preventDefault();
    showSection(link.dataset.section);
    if (link.dataset.section === 'tickets') loadTickets();
    if (window.innerWidth < 992) {
      document.getElementById('sidebar').classList.remove('open');
    }
  });
});

// ── Staff Handler ──────────────────────────────────────────
const SH_API_BASE = '/tryon-dashboard/staff-handler';
async function shApi(path, body = null) {
  const opts = { headers: { 'Content-Type': 'application/json' } };
  if (body) { opts.method = 'POST'; opts.body = JSON.stringify(body); }
  const res = await fetch(SH_API_BASE + path, opts);
  return res.json();
}

async function loadShDashboard() {
  const data = await shApi('/api/dashboard');
  if (data.error) return;
  renderShDashboard(data);
}

function renderShDashboard(d) {
  const ov = d.overview || {};
  setEl('sh-assigned-total', d.assigned_tickets ? d.assigned_tickets.length : 0);
  setEl('sh-completion-rate', (ov.completion_rate || 0) + '%');
  setEl('sh-open-count', (ov.open_count || 0) + (ov.in_progress || 0));

  const ringComp = document.getElementById('sh-ring-completion');
  if (ringComp) {
    ringComp.style.setProperty('--value', ov.completion_rate || 0);
    ringComp.querySelector('span').textContent = (ov.completion_rate || 0) + '%';
  }
  const ringActive = document.getElementById('sh-ring-active');
  const activeCount = (ov.open_count || 0) + (ov.in_progress || 0);
  if (ringActive) {
    ringActive.style.setProperty('--value', Math.min(100, activeCount * 20));
    ringActive.querySelector('span').textContent = activeCount;
  }

  const hm = document.getElementById('sh-heatmap');
  if (hm) hm.innerHTML = (ov.heatmap || []).map(v => `<span class="sh-heatmap-cell" style="background: rgba(140,101,0,${Math.max(.08, Math.min(1, v))})"></span>`).join('');

  const wl = document.getElementById('sh-workload');
  if (wl) wl.innerHTML = (d.workload || []).map(item => `
    <div class="sh-load-row">
      <div>
        <div class="sh-load-label text-white small">${item.label}</div>
        <div class="sh-load-track"><div class="sh-load-fill" style="width:${Math.max(8, item.value * 12)}%"></div></div>
      </div>
      <div class="sh-load-val text-muted small">${item.value}</div>
    </div>`).join('');

  const prev = document.getElementById('sh-assigned-preview');
  if (prev) {
    const active = (d.assigned_tickets || []).filter(t => t.status !== 'resolved').slice(0, 3);
    prev.innerHTML = active.length ? active.map(t => buildShTicketCard(t)).join('') : '<div class="sh-empty-state"><p class="small text-muted">No active assigned tickets.</p></div>';
  }

  const tl = document.getElementById('sh-timeline');
  if (tl) tl.innerHTML = (d.shifts || []).map((s, i) => `
    <div class="sh-timeline-row">
      <div>
        <div class="sh-staff-name small fw-bold">${s.title}</div>
        <div class="meta text-muted" style="font-size:.65rem">${s.time}</div>
      </div>
      <div class="sh-timeline-track"><span class="${['warm','cool','soft'][i%3]}" style="width:${70-i*10}%"></span></div>
      <div class="sh-status-tag green" style="font-size:.6rem">Queued</div>
    </div>`).join('');
}

function buildShTicketCard(t) {
  const statusLabels = { open: 'Open', in_progress: 'In Progress', resolved: 'Resolved' };
  const statusClasses = { open: 'amber', in_progress: 'blue', resolved: 'green' };
  let action = t.status === 'open' ? `<button class="sh-ticket-btn primary" onclick="shClaimTicket(${t.id})"><i class="fas fa-play me-1"></i>Start Work</button>` : 
               t.status === 'in_progress' ? `<button class="sh-ticket-btn success" onclick="shResolveTicket(${t.id})"><i class="fas fa-check me-1"></i>Mark Complete</button>` : 
               '<span class="sh-ticket-done"><i class="fas fa-circle-check me-1"></i>Done</span>';
  return `
    <div class="sh-ticket-card ${t.status === 'resolved' ? 'done' : ''} mb-2">
      <div class="sh-ticket-top">
        <div>
          <div class="sh-ticket-id">#${pad(t.id)} · ${t.priority.toUpperCase()}</div>
          <h6 class="sh-ticket-title fw-bold">${t.title}</h6>
        </div>
        <div class="sh-status-tag ${statusClasses[t.status]}">${statusLabels[t.status]}</div>
      </div>
      <p class="sh-ticket-desc mb-3" style="font-size:.75rem">${t.description || ''}</p>
      <div class="sh-ticket-foot">
        <span class="sh-ticket-time"><i class="fas fa-clock me-1"></i>${relativeTime(t.created_at)}</span>
        ${action}
      </div>
    </div>`;
}

async function shClaimTicket(id) {
  const res = await shApi('/api/tickets/claim', { ticket_id: +id });
  if (res.success) { showToast('Work started!'); loadShDashboard(); loadTickets(); loadDashboard(); }
}
async function shResolveTicket(id) {
  const res = await shApi('/api/tickets/resolve', { ticket_id: +id });
  if (res.success) { showXpPopup(res.xp_earned, 'Great job!'); confetti(); loadShDashboard(); loadTickets(); loadDashboard(); }
}
window.shClaimTicket = shClaimTicket;
window.shResolveTicket = shResolveTicket;

document.querySelectorAll('[data-sh-section]').forEach(btn => {
  btn.addEventListener('click', () => {
    const section = btn.dataset.shSection;
    document.querySelectorAll('.sh-sub-section').forEach(s => s.style.display = 'none');
    document.querySelectorAll('[data-sh-section]').forEach(b => b.classList.remove('active'));
    document.getElementById('sh-section-' + section).style.display = 'block';
    btn.classList.add('active');
  });
});


document.getElementById('sidebar-toggle')?.addEventListener('click', () => {
  document.getElementById('sidebar').classList.toggle('open');
});

// ── Load dashboard ───────────────────────────────────────
async function loadDashboard() {
  try {
    state = await api('/api/dashboard');
    renderAll();
  } catch(e) {
    console.error('Dashboard load failed:', e);
  }
}
function renderAll() {
  renderTopbar();
  renderOverview();
  renderTasks();
  renderChallenges();
  renderAchievements();
  renderJourney();
  renderActivity();
  renderSettingsProfile();
  loadShDashboard();
}

// ── Topbar ───────────────────────────────────────────────
function renderTopbar() {
  const { user, stats, streak } = state;
  const hour   = new Date().getHours();
  const greet  = hour < 12 ? 'Good morning' : hour < 18 ? 'Good afternoon' : 'Good evening';
  setEl('greeting', `${greet}, ${user.username}!`);

  const pct = Math.round((stats.current_xp / 1000) * 100);
  setEl('top-xp-label', `${stats.current_xp} / 1000 XP`);
  setStyle('top-xp-fill', 'width', pct + '%');
  setEl('top-streak', streak.current_streak);

  setEl('sidebar-username', user.username);
  setEl('sidebar-level', 'Level ' + stats.level);
  const avatar = document.getElementById('sidebar-avatar');
  if (avatar) {
    avatar.textContent    = user.username[0].toUpperCase();
    avatar.style.background = settings.avatarColor;
  }
}

// ── Overview ─────────────────────────────────────────────
function renderOverview() {
  const { stats, streak, tasks = [], challenges = [], activity = [], achievements = [] } = state;

  // Level bar
  const pct = Math.round((stats.current_xp / 1000) * 100);
  setEl('ov-level-circle', stats.level);
  setEl('ov-next-level',   stats.level + 1);
  setEl('ov-level-name',   levelName(stats.level));
  setEl('ov-xp-label',     `${stats.current_xp} / 1000 XP`);
  setEl('ov-xp-pct',       pct + '% Complete');
  setStyle('ov-xp-bar',    'width', pct + '%');

  // Derive daily stats from challenges
  const taskCh  = challenges.find(c => c.type === 'daily' && c.title.toLowerCase().includes('task'));
  const focusCh = challenges.find(c =>
    c.title.toLowerCase().includes('focus') || c.title.toLowerCase().includes('session')
  );
  const tasksToday = taskCh  ? taskCh.progress  : 0;
  const focusMin   = focusCh ? focusCh.progress : 0;
  const taskGoal   = taskCh  ? taskCh.goal  : settings.dailyTaskGoal;
  const focusGoal  = focusCh ? focusCh.goal : settings.dailyFocusGoal;

  // Stat cards
  setEl('stat-tasks-today', tasksToday);
  setEl('stat-tasks-total', stats.tasks_completed + ' total');
  setEl('stat-focus-min',   focusMin + 'm');
  setEl('stat-xp',          stats.total_xp.toLocaleString());
  setEl('stat-xp-sub',      levelName(stats.level));
  setEl('stat-achievements',stats.achievements_unlocked);
  setEl('stat-ach-sub',     `${stats.achievements_unlocked} / ${achievements.length || 8} unlocked`);

  // Stat change badges
  const taskPct  = taskGoal  > 0 ? Math.min(100, Math.round((tasksToday / taskGoal)  * 100)) : 0;
  const focusPct = focusGoal > 0 ? Math.min(100, Math.round((focusMin  / focusGoal) * 100)) : 0;
  setStatChange('stat-tasks-change', taskPct);
  setStatChange('stat-focus-change', focusPct);
  setStatChange('stat-xp-change',    pct);
  const achPct = achievements.length > 0 ? Math.round((stats.achievements_unlocked / achievements.length) * 100) : 0;
  setStatChange('stat-ach-change', achPct);

  // Streak
  setEl('ov-streak-count', streak.current_streak + ' days');
  setEl('ov-streak-sub',   streak.current_streak > 0
    ? `Best: ${streak.best_streak} days` : 'Complete a task to start your streak!');
  renderWeekGrid(streak.week_days || []);

  // Daily progress bars
  setEl('ov-tasks-pct',         taskPct  + '%');
  setStyle('ov-tasks-pct-bar',  'width',  taskPct  + '%');
  setEl('ov-focus-pct',         focusPct + '%');
  setStyle('ov-focus-pct-bar',  'width',  focusPct + '%');

  // Modules
  renderOvTasks(tasks);
  renderOvChallenges(challenges);
  renderOvAchievements(achievements);
  renderOvJourney(stats.total_xp, stats.level);
  renderOvActivity(activity);
}

function setStatChange(id, pct) {
  const el = document.getElementById(id);
  if (!el) return;
  el.textContent = pct + '%';
  el.className   = 'stat-change ' + (pct > 0 ? 'positive' : 'neutral');
}

function renderWeekGrid(activeDays) {
  const days   = ['sun','mon','tue','wed','thu','fri','sat'];
  const labels = ['S','M','T','W','T','F','S'];
  const el = document.getElementById('week-grid');
  if (!el) return;
  el.innerHTML = days.map((d, i) => `
    <div class="day-dot">
      <div class="day-circle ${activeDays.includes(d) ? 'active' : ''}">
        ${activeDays.includes(d) ? '🔥' : labels[i]}
      </div>
      <span>${d.charAt(0).toUpperCase() + d.slice(1,3)}</span>
    </div>`).join('');
}

function renderOvTasks(tasks) {
  const el = document.getElementById('ov-tasks-list');
  if (!el) return;
  if (!tasks.length) {
    el.innerHTML = `<div class="empty-state">
      <i class="fas fa-plus-circle"></i>
      <p>No tasks yet</p>
      <small>Click "Quick Task" to add one</small>
    </div>`;
    return;
  }
  el.innerHTML = tasks.map(t => `
    <div class="task-item">
      <span class="task-diff diff-${t.difficulty}">${t.difficulty}</span>
      <span class="task-name">${esc(t.title)}</span>
      <span class="task-xp">+${t.xp_reward} XP</span>
      <button class="btn-complete" data-id="${t.id}">Done</button>
    </div>`).join('');
  el.querySelectorAll('.btn-complete').forEach(btn =>
    btn.addEventListener('click', () => completeTask(btn.dataset.id))
  );
}

function renderOvChallenges(challenges) {
  const el = document.getElementById('ov-challenges-grid');
  if (!el) return;
  if (!challenges.length) {
    el.innerHTML = '<p class="text-muted small">No active challenges.</p>';
    return;
  }
  const colorMap = { daily: '#ffffff', weekly: '#facc15', special: '#f59e0b' };
  const badgeMap = { daily: 'badge-daily', weekly: 'badge-weekly', special: 'badge-special' };
  el.innerHTML = challenges.map(c => {
    const pct       = Math.min(100, Math.round((c.progress / c.goal) * 100));
    const color     = colorMap[c.type] || '#7c6af7';
    const badge     = badgeMap[c.type] || 'badge-daily';
    const completed = c.progress >= c.goal;
    return `
    <div class="col-md-6">
      <div class="challenge-card">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <span class="challenge-type-badge ${badge}">${c.type}</span>
          <span class="text-accent fw-bold small">+${c.xp_reward} XP</span>
        </div>
        <div class="fw-bold small mb-1">${esc(c.title)}</div>
        <div class="text-muted mb-2" style="font-size:.72rem">${esc(c.description || '')}</div>
        <div class="ch-progress-bar">
          <div class="ch-progress-fill" style="width:${pct}%;background:${color}"></div>
        </div>
        <div class="d-flex justify-content-between text-muted mt-1 mb-2" style="font-size:.7rem">
          <span>Progress</span><span>${c.progress} / ${c.goal}</span>
        </div>
        <div class="text-center" style="font-size:.7rem;color:var(--muted)">
          ${c.claimed
            ? '<span style="color:var(--green)">✓ Reward Claimed</span>'
            : completed
              ? '<span style="color:var(--gold)">🎉 Claim in Challenges tab</span>'
              : 'Complete to unlock reward'}
        </div>
      </div>
    </div>`;
  }).join('');
}

function renderOvAchievements(achievements) {
  const el = document.getElementById('ov-achievements-grid');
  if (!el) return;
  const tierIcon = { gold: '🥇', silver: '🥈', bronze: '🥉' };
  el.innerHTML = achievements.map(a => `
    <div class="col-6 col-md-4">
      <div class="ach-card tier-${a.tier} ${a.is_unlocked ? 'unlocked' : 'locked'}">
        <div class="ach-icon">${tierIcon[a.tier] || '🏅'}</div>
        <div class="ach-name">${esc(a.name)}</div>
        <div class="ach-desc">${esc(a.description)}</div>
        <div class="ach-prog-bar mt-2">
          <div class="ach-prog-fill" style="width:${a.percentage}%"></div>
        </div>
        <div class="d-flex justify-content-between mt-1">
          <span class="ach-locked-text">${a.progress} / ${a.condition_value}</span>
          ${a.is_unlocked
            ? '<span class="ach-unlocked-badge"><i class="fas fa-check"></i></span>'
            : `<span class="ach-locked-text">+${a.xp_reward} XP</span>`}
        </div>
      </div>
    </div>`).join('');
}

const milestones = [
  { label: 'Getting Started',    xp: 0     },
  { label: 'First Steps',        xp: 500   },
  { label: 'Building Momentum',  xp: 1000  },
  { label: 'Rising Star',        xp: 3000  },
  { label: 'Productivity Pro',   xp: 5000  },
  { label: 'Master Achiever',    xp: 10000 },
  { label: 'Legend Status',      xp: 25000 },
];

function renderOvJourney(totalXp, level) {
  const el    = document.getElementById('ov-journey-list');
  const bar   = document.getElementById('ov-journey-bar');
  const label = document.getElementById('ov-journey-label');
  const lvlEl = document.getElementById('ov-journey-level');
  if (!el) return;

  const reachedCount = milestones.filter(m => totalXp >= m.xp).length;
  if (bar)   bar.style.width     = Math.round((reachedCount / milestones.length) * 100) + '%';
  if (label) label.textContent   = `${reachedCount} / ${milestones.length} milestones`;
  if (lvlEl) lvlEl.textContent   = 'Level ' + level;

  el.innerHTML = milestones.map((m, i) => {
    const reached   = totalXp >= m.xp;
    const isCurrent = reached && (i === milestones.length - 1 || totalXp < milestones[i + 1].xp);
    const cls  = isCurrent ? 'journey-current' : reached ? 'journey-reached' : 'journey-locked';
    const icon = isCurrent
      ? '<i class="fas fa-star"></i>'
      : reached
        ? '<i class="fas fa-check"></i>'
        : '<span style="width:8px;height:8px;border-radius:50%;background:var(--border);display:inline-block"></span>';
    return `
    <div class="journey-item ${cls}">
      <div class="journey-dot">${icon}</div>
      <div class="journey-content">
        <div class="journey-name">${m.label}</div>
        <div class="journey-xp">${m.xp.toLocaleString()} XP</div>
      </div>
      ${isCurrent ? '<span class="journey-badge">Current</span>' : ''}
    </div>`;
  }).join('');
}

function renderOvActivity(activity) {
  const el = document.getElementById('ov-activity-list');
  if (!el) return;
  if (!activity.length) {
    el.innerHTML = `<div class="text-center py-4">
      <i class="fas fa-history text-muted mb-2" style="font-size:1.6rem;display:block;opacity:.4"></i>
      <p class="text-muted small mb-1">No activity yet</p>
      <small class="text-muted">Complete tasks to see your progress!</small>
    </div>`;
    return;
  }
  const icons = { achievement: 'fa-trophy', level_up: 'fa-star', challenge: 'fa-fire', task: 'fa-check' };
  el.innerHTML = activity.slice(0, 8).map(a => `
    <div class="activity-item">
      <div class="activity-dot dot-${a.type}"><i class="fas ${icons[a.type] || 'fa-circle'}"></i></div>
      <div class="flex-grow-1">
        <div class="activity-msg">${esc(a.message)}</div>
        <div class="activity-time">${relativeTime(a.created_at)}</div>
      </div>
    </div>`).join('');
}

// ── Tasks section ─────────────────────────────────────────
function renderTasks() {
  const { tasks = [] } = state;
  const el = document.getElementById('tasks-list');
  if (!el) return;
  if (!tasks.length) {
    el.innerHTML = '<p class="text-muted small">No pending tasks. Add one above!</p>';
    return;
  }
  el.innerHTML = tasks.map(t => `
    <div class="task-item" id="task-${t.id}">
      <span class="task-diff diff-${t.difficulty}">${t.difficulty}</span>
      <span class="task-name">${esc(t.title)}</span>
      <span class="task-xp">+${t.xp_reward} XP</span>
      <button class="btn-complete" data-id="${t.id}">Complete</button>
    </div>`).join('');
  el.querySelectorAll('.btn-complete').forEach(btn =>
    btn.addEventListener('click', () => completeTask(btn.dataset.id))
  );
}

async function addTask(title, difficulty) {
  if (!title.trim()) return;
  const res = await api('/api/tasks/create', { title, difficulty });
  if (res.success) {
    state.tasks = state.tasks || [];
    state.tasks.unshift(res.task);
    renderTasks();
    renderOvTasks(state.tasks);
  }
}

async function completeTask(taskId) {
  const res = await api('/api/tasks/complete', { task_id: +taskId });
  if (res.success) {
    if (settings.notifications.xp)      showXpPopup(res.xp_earned);
    if (res.leveled_up && settings.notifications.levelup) showLevelUp(res.new_level);
    await loadDashboard();
  }
}

document.getElementById('add-task-btn')?.addEventListener('click', () => {
  const title = document.getElementById('task-title-input').value;
  const diff  = document.getElementById('task-diff-select').value;
  addTask(title, diff);
  document.getElementById('task-title-input').value = '';
});

document.getElementById('task-title-input')?.addEventListener('keydown', e => {
  if (e.key === 'Enter') document.getElementById('add-task-btn')?.click();
});

// ── Challenges section ────────────────────────────────────
function renderChallenges() {
  const { challenges = [] } = state;
  const el = document.getElementById('challenges-grid');
  if (!el) return;
  if (!challenges.length) {
    el.innerHTML = '<p class="text-muted small p-3">No active challenges.</p>';
    return;
  }
  const colorMap = { daily: '#ffffff', weekly: '#facc15', special: '#f59e0b' };
  const badgeMap = { daily: 'badge-daily', weekly: 'badge-weekly', special: 'badge-special' };
  el.innerHTML = challenges.map(c => {
    const pct       = Math.min(100, Math.round((c.progress / c.goal) * 100));
    const completed = c.progress >= c.goal;
    return `
    <div class="col-md-6">
      <div class="challenge-card">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <span class="challenge-type-badge ${badgeMap[c.type] || 'badge-daily'}">${c.type}</span>
          <span class="text-accent fw-bold small">+${c.xp_reward} XP</span>
        </div>
        <div class="fw-bold mb-1">${esc(c.title)}</div>
        <div class="text-muted small mb-2">${esc(c.description || '')}</div>
        <div class="ch-progress-bar">
          <div class="ch-progress-fill" style="width:${pct}%;background:${colorMap[c.type] || '#7c6af7'}"></div>
        </div>
        <div class="d-flex justify-content-between text-muted small mb-3">
          <span>${c.progress} / ${c.goal}</span><span>${pct}%</span>
        </div>
        <button class="claim-btn" data-id="${c.id}" ${!completed || c.claimed ? 'disabled' : ''}>
          ${c.claimed ? '✓ Claimed' : completed ? '🎉 Claim Reward' : 'In Progress…'}
        </button>
      </div>
    </div>`;
  }).join('');
  el.querySelectorAll('.claim-btn:not([disabled])').forEach(btn =>
    btn.addEventListener('click', () => claimChallenge(btn.dataset.id))
  );
}

async function claimChallenge(challengeId) {
  const res = await api('/api/challenges/claim', { challenge_id: +challengeId });
  if (res.success) {
    confetti();
    if (settings.notifications.xp)      showXpPopup(res.xp_earned);
    if (res.leveled_up && settings.notifications.levelup) showLevelUp(res.new_level);
    await loadDashboard();
  }
}

// ── Achievements section ──────────────────────────────────
function renderAchievements() {
  const { achievements = [] } = state;
  const el = document.getElementById('achievements-grid');
  if (!el) return;
  const tierIcon = { gold: '🥇', silver: '🥈', bronze: '🥉' };
  el.innerHTML = achievements.map(a => `
    <div class="col-md-6 col-lg-4">
      <div class="ach-card tier-${a.tier} ${a.is_unlocked ? 'unlocked' : 'locked'}">
        <div class="ach-icon">${tierIcon[a.tier] || '🏅'}</div>
        <div class="ach-name">${esc(a.name)}</div>
        <div class="ach-desc">${esc(a.description)}</div>
        <div class="ach-prog-bar">
          <div class="ach-prog-fill" style="width:${a.percentage}%"></div>
        </div>
        <div class="d-flex justify-content-between mt-1">
          <span class="ach-locked-text">${a.progress} / ${a.condition_value}</span>
          ${a.is_unlocked
            ? '<span class="ach-unlocked-badge"><i class="fas fa-check"></i> Unlocked</span>'
            : `<span class="ach-locked-text">+${a.xp_reward} XP</span>`}
        </div>
      </div>
    </div>`).join('');
}

// ── Journey Map (standalone horizontal) ───────────────────
function renderJourney() {
  const el = document.getElementById('journey-map');
  if (!el || !state.stats) return;
  const totalXp = state.stats.total_xp;
  let html = '';
  milestones.forEach((m, i) => {
    const reached   = totalXp >= m.xp;
    const isCurrent = reached && (i === milestones.length - 1 || totalXp < milestones[i + 1].xp);
    html += `<div class="milestone ${reached ? (isCurrent ? 'current' : 'reached') : ''}">
      <div class="milestone-node">${isCurrent ? '⭐' : reached ? '✓' : '○'}</div>
      <div class="milestone-label">${m.label}<br>
        <span style="color:var(--muted);font-size:.6rem">${m.xp.toLocaleString()} XP</span>
      </div>
    </div>`;
    if (i < milestones.length - 1) {
      html += `<div class="milestone-connector ${totalXp >= milestones[i + 1].xp ? 'filled' : ''}"></div>`;
    }
  });
  el.innerHTML = html;
}

// ── Activity (standalone) ─────────────────────────────────
function renderActivity() {
  const { activity = [] } = state;
  const el = document.getElementById('activity-timeline');
  if (!el) return;
  if (!activity.length) { el.innerHTML = '<p class="text-muted small">No activity yet.</p>'; return; }
  const icons = { achievement: 'fa-trophy', level_up: 'fa-star', challenge: 'fa-fire', task: 'fa-check' };
  el.innerHTML = activity.map(a => `
    <div class="activity-item">
      <div class="activity-dot dot-${a.type}"><i class="fas ${icons[a.type] || 'fa-circle'}"></i></div>
      <div class="flex-grow-1">
        <div class="activity-msg">${esc(a.message)}</div>
        <div class="activity-time">${relativeTime(a.created_at)}</div>
      </div>
    </div>`).join('');
}

// ── Focus Timer (count-up) ────────────────────────────────
let timerInterval = null;
let timerSeconds  = 0;
let timerTotal    = 25 * 60;
let timerRunning  = false;
let sessionId     = null;

const timerDisplay = document.getElementById('timer-display');
const timerStatus  = document.getElementById('timer-status');
const timerCircle  = document.getElementById('timer-circle');
const circumference = 603.19;

function updateTimerDisplay() {
  const m = Math.floor(timerSeconds / 60).toString().padStart(2, '0');
  const s = (timerSeconds % 60).toString().padStart(2, '0');
  if (timerDisplay) timerDisplay.textContent = `${m}:${s}`;
  const progress = timerTotal > 0 ? timerSeconds / timerTotal : 0;
  if (timerCircle) timerCircle.style.strokeDashoffset = circumference * (1 - progress);
}

function updateTimerStatus() {
  const tm = Math.floor(timerTotal / 60).toString().padStart(2, '0');
  const ts = (timerTotal % 60).toString().padStart(2, '0');
  if (timerStatus) timerStatus.textContent = `/ ${tm}:${ts}`;
}

document.querySelectorAll('.preset-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    if (timerRunning) return;
    document.querySelectorAll('.preset-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    timerTotal   = +btn.dataset.mins * 60;
    timerSeconds = 0;
    clearInterval(timerInterval);
    updateTimerDisplay();
    updateTimerStatus();
    document.getElementById('timer-start').disabled = false;
    document.getElementById('timer-pause').disabled = true;
  });
});

document.getElementById('timer-start')?.addEventListener('click', async () => {
  if (timerRunning) return;
  timerRunning = true;
  if (timerStatus) timerStatus.textContent = 'Focusing…';
  document.getElementById('timer-start').disabled = true;
  document.getElementById('timer-pause').disabled = false;

  const mins = Math.round(timerTotal / 60);
  const res  = await api('/api/focus-sessions/create', { duration_minutes: mins });
  if (res.success) sessionId = res.session_id;

  timerInterval = setInterval(async () => {
    timerSeconds++;
    updateTimerDisplay();
    if (timerSeconds >= timerTotal) {
      clearInterval(timerInterval);
      timerRunning = false;
      if (timerStatus) timerStatus.textContent = 'Complete! 🎉';
      document.getElementById('timer-start').disabled = false;
      document.getElementById('timer-pause').disabled = true;
      if (sessionId) {
        const r = await api('/api/focus-sessions/complete', { session_id: sessionId });
        if (r.success && settings.notifications.xp) showXpPopup(r.xp_earned);
        if (r.success) await loadDashboard();
        sessionId = null;
      }
    }
  }, 1000);
});

document.getElementById('timer-pause')?.addEventListener('click', () => {
  if (!timerRunning) return;
  clearInterval(timerInterval);
  timerRunning = false;
  if (timerStatus) timerStatus.textContent = 'Paused';
  document.getElementById('timer-start').disabled = false;
  document.getElementById('timer-pause').disabled = true;
});

document.getElementById('timer-reset')?.addEventListener('click', () => {
  clearInterval(timerInterval);
  timerRunning  = false;
  timerSeconds  = 0;
  sessionId     = null;
  document.getElementById('timer-start').disabled = false;
  document.getElementById('timer-pause').disabled = true;
  updateTimerDisplay();
  updateTimerStatus();
});

// ── Quick Task Modal ──────────────────────────────────────
function openQtModal() {
  document.getElementById('qt-modal').classList.remove('d-none');
  document.getElementById('qt-overlay').classList.remove('d-none');
  setTimeout(() => document.getElementById('qt-title').focus(), 50);
}

function closeQtModal() {
  document.getElementById('qt-modal').classList.add('d-none');
  document.getElementById('qt-overlay').classList.add('d-none');
}

document.getElementById('topbar-quick-task')?.addEventListener('click', openQtModal);
document.getElementById('qt-close')?.addEventListener('click', closeQtModal);
document.getElementById('qt-overlay')?.addEventListener('click', () => {
  closeQtModal();
  closeRaiseTicketModal();
});

document.getElementById('qt-add')?.addEventListener('click', () => {
  const title = document.getElementById('qt-title').value;
  const diff  = document.getElementById('qt-diff').value;
  addTask(title, diff);
  document.getElementById('qt-title').value = '';
  closeQtModal();
});

document.getElementById('qt-title')?.addEventListener('keydown', e => {
  if (e.key === 'Enter')  document.getElementById('qt-add')?.click();
  if (e.key === 'Escape') closeQtModal();
});

// ── Settings ──────────────────────────────────────────────
function renderSettingsProfile() {
  if (!state.user || !state.stats) return;
  const avatar  = document.getElementById('settings-avatar');
  const uname   = document.getElementById('settings-username-display');
  const lvlDisp = document.getElementById('settings-level-display');
  if (avatar)  { avatar.textContent = state.user.username[0].toUpperCase(); avatar.style.background = settings.avatarColor; }
  if (uname)   uname.textContent  = state.user.username;
  if (lvlDisp) lvlDisp.textContent = `Level ${state.stats.level} — ${levelName(state.stats.level)}`;
}

// Goals
const taskGoalRange  = document.getElementById('task-goal-range');
const focusGoalRange = document.getElementById('focus-goal-range');

taskGoalRange?.addEventListener('input', () =>
  setEl('task-goal-val', taskGoalRange.value)
);
focusGoalRange?.addEventListener('input', () =>
  setEl('focus-goal-val', focusGoalRange.value)
);

document.getElementById('save-goals-btn')?.addEventListener('click', () => {
  settings.dailyTaskGoal  = +taskGoalRange.value;
  settings.dailyFocusGoal = +focusGoalRange.value;
  saveSettings();
  renderOverview();
  showToast('Goals saved!');
});

// Notifications
document.getElementById('save-notifs-btn')?.addEventListener('click', () => {
  settings.notifications.levelup      = document.getElementById('notif-levelup').checked;
  settings.notifications.achievement  = document.getElementById('notif-achievement').checked;
  settings.notifications.xp           = document.getElementById('notif-xp').checked;
  saveSettings();
  showToast('Preferences saved!');
});

// Avatar color swatches
document.querySelectorAll('.color-swatch').forEach(sw => {
  sw.addEventListener('click', () => {
    document.querySelectorAll('.color-swatch').forEach(s => s.classList.remove('active'));
    sw.classList.add('active');
    settings.avatarColor = sw.dataset.color;
    saveSettings();
    applySettings();
    renderSettingsProfile();
  });
});

// Accent color swatches
document.querySelectorAll('.accent-swatch').forEach(sw => {
  sw.addEventListener('click', () => {
    document.querySelectorAll('.accent-swatch').forEach(s => s.classList.remove('active'));
    sw.classList.add('active');
    settings.accentColor  = sw.dataset.accent;
    settings.accentColor2 = sw.dataset.accent2;
    saveSettings();
    applySettings();
  });
});

// ── Effects ───────────────────────────────────────────────
function showXpPopup(xp, extraMsg = '') {
  const el = document.createElement('div');
  el.className = 'xp-popup';
  el.innerHTML  = `+${xp} XP${extraMsg ? `<br><span style="font-size:.72rem;opacity:.9">${extraMsg}</span>` : ''}`;
  document.body.appendChild(el);
  setTimeout(() => el.remove(), 2400);
}

function showToast(message) {
  const el = document.createElement('div');
  el.className   = 'xp-popup';
  el.textContent = message;
  el.style.background = 'linear-gradient(135deg,var(--accent),var(--accent2))';
  el.style.color      = '#000';
  el.style.boxShadow  = '0 6px 24px rgba(250,204,21,.3)';
  document.body.appendChild(el);
  setTimeout(() => el.remove(), 2200);
}

function showLevelUp(level) {
  const toast = document.getElementById('levelup-toast');
  const msg   = document.getElementById('levelup-msg');
  if (msg)   msg.textContent = `LEVEL UP! You are now Level ${level}!`;
  if (toast) {
    toast.classList.remove('d-none');
    confetti();
    setTimeout(() => toast.classList.add('d-none'), 3500);
  }
}

function confetti() {
  const canvas = document.getElementById('confetti-canvas');
  const ctx    = canvas.getContext('2d');
  canvas.width  = window.innerWidth;
  canvas.height = window.innerHeight;
  const colors  = ['#7c6af7','#f59e0b','#22c55e','#3b82f6','#ef4444','#ec4899'];
  const pieces  = Array.from({ length: 130 }, () => ({
    x: Math.random() * canvas.width, y: -10,
    r: Math.random() * 8 + 4,
    d: Math.random() * 80 + 80,
    color: colors[Math.floor(Math.random() * colors.length)],
    speed: Math.random() * 2 + 1,
  }));
  let frame = 0;
  const draw = () => {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    pieces.forEach(p => {
      ctx.beginPath(); ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
      ctx.fillStyle = p.color; ctx.fill();
      p.y += p.speed; p.x += Math.sin(frame / p.d) * 2;
    });
    frame++;
    if (frame < 220) requestAnimationFrame(draw);
    else ctx.clearRect(0, 0, canvas.width, canvas.height);
  };
  draw();
}

// ── Helpers ───────────────────────────────────────────────
function setEl(id, val) {
  const el = document.getElementById(id);
  if (el) el.textContent = val;
}
function setStyle(id, prop, val) {
  const el = document.getElementById(id);
  if (el) el.style[prop] = val;
}
function setEl(id, val) {
  const el = document.getElementById(id);
  if (el) el.textContent = val;
}
function pad(id) { return String(id).padStart(4, '0'); }
function esc(str) {
  const d = document.createElement('div');
  d.textContent = str || '';
  return d.innerHTML;
}
function levelName(lvl) {
  if (lvl >= 20) return 'Legend';
  if (lvl >= 15) return 'Master';
  if (lvl >= 10) return 'Expert';
  if (lvl >= 7)  return 'Advanced';
  if (lvl >= 5)  return 'Intermediate';
  if (lvl >= 3)  return 'Novice';
  return 'Newcomer';
}
function relativeTime(ts) {
  const diff = Math.floor((Date.now() - new Date(ts).getTime()) / 1000);
  if (diff < 60)    return 'just now';
  if (diff < 3600)  return `${Math.floor(diff / 60)}m ago`;
  if (diff < 86400) return `${Math.floor(diff / 3600)}h ago`;
  return `${Math.floor(diff / 86400)}d ago`;
}

// ── Tickets ───────────────────────────────────────────
let ticketFilter = 'all';
let ticketSearch = '';

const PRIORITY_CFG = {
  low:      { color: '#22d3ee', bg: 'rgba(34,211,238,.1)',  label: 'LOW',      icon: 'fa-angle-down'    },
  medium:   { color: '#facc15', bg: 'rgba(250,204,21,.1)',  label: 'MEDIUM',   icon: 'fa-minus'         },
  high:     { color: '#f59e0b', bg: 'rgba(245,158,11,.15)', label: 'HIGH',     icon: 'fa-angle-up'      },
  critical: { color: '#ef4444', bg: 'rgba(239,68,68,.15)',  label: 'CRITICAL', icon: 'fa-triangle-exclamation' },
};
const CAT_ICONS = {
  bug: 'fa-bug', feature: 'fa-wand-magic-sparkles', billing: 'fa-credit-card',
  account: 'fa-user-shield', delivery: 'fa-truck', other: 'fa-circle-question',
};
const STATUS_CFG = {
  open:        { label: 'Open',        color: '#f59e0b', icon: 'fa-circle-dot' },
  in_progress: { label: 'In Progress', color: '#facc15', icon: 'fa-spinner'    },
  resolved:    { label: 'Resolved',    color: '#22d3ee', icon: 'fa-circle-check' },
  closed:      { label: 'Closed',      color: '#71717a', icon: 'fa-xmark-circle' },
};

async function loadTickets() {
  try {
    const params = new URLSearchParams({ status: ticketFilter, q: ticketSearch });
    const [listRes, statsRes] = await Promise.all([
      api('/api/tickets?' + params.toString()),
      api('/api/tickets/stats'),
    ]);
    renderTicketStats(statsRes);
    renderTicketsList(listRes.tickets || []);
    updateTicketQueueBanner(statsRes);
    setEl('ticket-xp-label', (statsRes.xp_from_tickets || 0) + ' XP');
  } catch (e) {
    console.error('Tickets load failed:', e);
  }
}

function renderTicketStats(s) {
  const el = document.getElementById('ticket-stats-row');
  if (!el || !s) return;
  el.innerHTML = `
    <div class="col-6 col-md-3">
      <div class="stat-card">
        <div class="stat-card-top">
          <div class="stat-icon" style="background:linear-gradient(135deg,#f59e0b,#d97706)">
            <i class="fas fa-inbox"></i>
          </div>
          <span class="stat-change ${s.open > 0 ? 'negative' : 'neutral'}">${s.open}</span>
        </div>
        <div class="stat-value">${s.open}</div>
        <div class="stat-label">Open Tickets</div>
        <div class="stat-sub">${s.in_progress} in progress</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card">
        <div class="stat-card-top">
          <div class="stat-icon bg-purple"><i class="fas fa-circle-check"></i></div>
          <span class="stat-change ${s.resolved_today > 0 ? 'positive' : 'neutral'}">${s.resolved_today > 0 ? '+' + s.resolved_today : '0'}</span>
        </div>
        <div class="stat-value">${s.resolved_today}</div>
        <div class="stat-label">Resolved Today</div>
        <div class="stat-sub">${s.resolved} total resolved</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card">
        <div class="stat-card-top">
          <div class="stat-icon" style="background:linear-gradient(135deg,#6366f1,#4f46e5)">
            <i class="fas fa-gauge-high"></i>
          </div>
          <span class="stat-change neutral">${s.avg_resolution_min > 0 ? s.avg_resolution_min + 'm' : '—'}</span>
        </div>
        <div class="stat-value">${s.avg_resolution_min > 0 ? s.avg_resolution_min + 'm' : '—'}</div>
        <div class="stat-label">Avg Resolution</div>
        <div class="stat-sub"><span style="color:#ef4444">⚡</span> &lt;60 min = speed bonus</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-card">
        <div class="stat-card-top">
          <div class="stat-icon bg-green"><i class="fas fa-bolt"></i></div>
          <span class="stat-change ${s.xp_from_tickets > 0 ? 'positive' : 'neutral'}">+${s.xp_from_tickets}</span>
        </div>
        <div class="stat-value">${s.xp_from_tickets}</div>
        <div class="stat-label">XP from Tickets</div>
        <div class="stat-sub">${s.speed_bonuses} speed bonus${s.speed_bonuses !== 1 ? 'es' : ''} earned</div>
      </div>
    </div>`;
}

function updateTicketQueueBanner(s) {
  const banner = document.getElementById('ticket-queue-banner');
  const msg    = document.getElementById('queue-banner-msg');
  const bar    = document.getElementById('queue-banner-bar');
  const pct    = document.getElementById('queue-pct-badge');
  if (!banner || !s) return;

  const total    = (s.open || 0) + (s.in_progress || 0) + (s.resolved || 0);
  const resolved = s.resolved || 0;
  if (total === 0) { banner.style.display = 'none'; return; }

  const resolvePct = Math.round((resolved / total) * 100);
  banner.style.display = '';
  bar.style.width  = resolvePct + '%';
  pct.textContent  = resolvePct + '%';

  if (s.open === 0 && s.in_progress === 0) {
    msg.innerHTML = '🎉 <strong>Queue cleared!</strong> All tickets resolved — outstanding work!';
  } else if (s.open === 0) {
    msg.innerHTML = `⚡ <strong>${s.in_progress} ticket${s.in_progress !== 1 ? 's' : ''} in progress</strong> — you're almost there!`;
  } else {
    msg.innerHTML = `<strong>${s.open} open ticket${s.open !== 1 ? 's' : ''}</strong> waiting · ${s.in_progress} in progress · Resolve to earn XP!`;
  }
}

function renderTicketsList(tickets) {
  const el = document.getElementById('tickets-list-container');
  const ovEl = document.getElementById('ov-ticket-list-container');
  
  if (el) {
    if (!tickets.length) {
      el.innerHTML = `<div class="empty-state"><i class="fas fa-ticket-alt"></i><p>No tickets found</p></div>`;
    } else {
      el.innerHTML = tickets.map(t => buildTicketCard(t)).join('');
    }
  }

  if (ovEl) {
    const active = tickets.filter(t => t.status !== 'resolved').slice(0, 5);
    if (!active.length) {
      ovEl.innerHTML = '<p class="text-muted small p-3">No active tickets.</p>';
    } else {
      ovEl.innerHTML = active.map(t => buildTicketCard(t)).join('');
    }
  }

  // Populate priority breakdown in overview
  const pbEl = document.getElementById('ov-priority-breakdown');
  if (pbEl && tickets.length) {
    const counts = { critical: 0, high: 0, medium: 0, low: 0 };
    tickets.forEach(t => counts[t.priority]++);
    const total = tickets.length;
    pbEl.innerHTML = ['critical','high','medium','low'].map(k => {
      const cfg = PRIORITY_CFG[k];
      const pct = Math.round((counts[k] / total) * 100);
      return `
        <div class="mb-2">
          <div class="d-flex justify-content-between small mb-1">
            <span style="color:${cfg.color}">${cfg.label}</span>
            <span>${counts[k]}</span>
          </div>
          <div class="progress-track" style="height:4px">
            <div class="progress-fill-gd" style="width:${pct}%; background:${cfg.color}"></div>
          </div>
        </div>`;
    }).join('');
  }

  // Populate activity
  const actEl = document.getElementById('ov-ticket-activity');
  if (actEl && state.activity) {
    const ticketActs = state.activity.filter(a => a.type === 'task').slice(0, 5);
    actEl.innerHTML = ticketActs.length ? ticketActs.map(a => `
      <div class="d-flex gap-2 mb-2 small">
        <i class="fas fa-circle-notch mt-1" style="font-size:.5rem; color:var(--accent)"></i>
        <div>
          <div>${a.message}</div>
          <div class="text-muted" style="font-size:.65rem">${relativeTime(a.created_at)}</div>
        </div>
      </div>`).join('') : '<p class="text-muted small">No recent activity.</p>';
  }

  qsa('[data-claim]').forEach(btn => btn.onclick = (e) => { e.stopPropagation(); claimTicket(+btn.dataset.claim); });
  qsa('[data-resolve]').forEach(btn => btn.onclick = (e) => { e.stopPropagation(); resolveTicket(+btn.dataset.resolve); });
  qsa('.ticket-card').forEach(card => card.onclick = () => {
    const t = tickets.find(x => x.id == card.dataset.id);
    if (t) openThDetail(t);
  });
}

function buildTicketCard(t) {
  const p   = PRIORITY_CFG[t.priority]  || PRIORITY_CFG.medium;
  const s   = STATUS_CFG[t.status]      || STATUS_CFG.open;
  const ci  = CAT_ICONS[t.category]     || 'fa-circle-question';
  const pad = String(t.id).padStart(4, '0');

  let actionBtn = '';
  if      (t.status === 'open')        actionBtn = `<button class="ticket-action-btn claim-btn-t" data-claim="${t.id}"><i class="fas fa-hand-pointer me-1"></i>Claim</button>`;
  else if (t.status === 'in_progress') actionBtn = `<button class="ticket-action-btn resolve-btn-t" data-resolve="${t.id}"><i class="fas fa-check me-1"></i>Resolve</button>`;
  else if (t.status === 'resolved')    actionBtn = `<div class="ticket-resolved-stamp"><i class="fas fa-circle-check me-1"></i>Resolved</div>`;

  const xpNote = t.priority === 'critical'
    ? `${t.xp_reward} <span class="speed-tip" title="Resolve within 60 min for +25 speed bonus XP!">+⚡</span>`
    : t.xp_reward;

  return `
  <div class="ticket-card priority-border-${t.priority}">
    <div class="ticket-card-header">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="ticket-priority-badge" style="color:${p.color};background:${p.bg}">
          <i class="fas ${p.icon} me-1"></i>${p.label}
        </span>
        <span class="ticket-category" title="${t.category}"><i class="fas ${ci}"></i></span>
        <span class="ticket-id">#${pad}</span>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="ticket-status-badge" style="color:${s.color}">
          <i class="fas ${s.icon}"></i> ${s.label}
        </span>
        <span class="ticket-xp-badge">${xpNote} XP</span>
      </div>
    </div>
    <div class="ticket-card-body">
      <div class="ticket-title">${esc(t.title)}</div>
      ${t.description ? `<div class="ticket-desc">${esc(t.description.substring(0, 110))}${t.description.length > 110 ? '…' : ''}</div>` : ''}
    </div>
    <div class="ticket-card-footer">
      <div class="d-flex align-items-center gap-3 flex-wrap">
        ${t.store_name ? `<span class="ticket-store"><i class="fas fa-store me-1"></i>${esc(t.store_name)}</span>` : ''}
        ${t.raised_by  ? `<span class="ticket-raised-by"><i class="fas fa-user me-1"></i>${esc(t.raised_by)}</span>` : ''}
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="ticket-time">${relativeTime(t.created_at)}</span>
        ${actionBtn}
      </div>
    </div>
  </div>`;
}

async function claimTicket(id) {
  const res = await api('/api/tickets/claim', { ticket_id: id });
  if (res.success) {
    showToast('Ticket claimed! Resolve it to earn XP 🎯');
    await loadTickets();
  }
}

async function resolveTicket(id) {
  const res = await api('/api/tickets/resolve', { ticket_id: id });
  if (res.success) {
    if (res.speed_bonus > 0) {
      showXpPopup(res.xp_earned, '⚡ Speed Bonus!');
    } else {
      showXpPopup(res.xp_earned);
    }
    if (res.leveled_up && settings.notifications.levelup) showLevelUp(res.new_level);
    confetti();
    await Promise.all([loadTickets(), loadDashboard()]);
  }
}

// ── Raise Ticket Modal ────────────────────────────────
function openRaiseTicketModal() {
  document.getElementById('raise-ticket-modal').classList.remove('d-none');
  document.getElementById('qt-overlay').classList.remove('d-none');
  setTimeout(() => document.getElementById('rt-title').focus(), 50);
}
function closeRaiseTicketModal() {
  document.getElementById('raise-ticket-modal').classList.add('d-none');
  document.getElementById('qt-overlay').classList.add('d-none');
}

document.getElementById('raise-ticket-btn')?.addEventListener('click', openRaiseTicketModal);
document.getElementById('rt-close')?.addEventListener('click', closeRaiseTicketModal);

document.getElementById('rt-submit')?.addEventListener('click', async () => {
  const title = document.getElementById('rt-title').value.trim();
  if (!title) return;
  const res = await api('/api/tickets/create', {
    title,
    description: document.getElementById('rt-desc').value.trim(),
    priority:    document.getElementById('rt-priority').value,
    category:    document.getElementById('rt-category').value,
    raised_by:   document.getElementById('rt-raised-by').value.trim() || 'Customer',
    store_name:  document.getElementById('rt-store').value.trim(),
  });
  if (res.success) {
    closeRaiseTicketModal();
    ['rt-title','rt-desc','rt-raised-by','rt-store'].forEach(id => {
      const el = document.getElementById(id);
      if (el) el.value = '';
    });
    showToast('Ticket raised! 🎫');
    ticketFilter = 'all';
    document.querySelectorAll('.ticket-tab').forEach(t => t.classList.remove('active'));
    document.querySelector('.ticket-tab[data-filter="all"]')?.classList.add('active');
    await loadTickets();
  }
});

document.getElementById('rt-title')?.addEventListener('keydown', e => {
  if (e.key === 'Escape') closeRaiseTicketModal();
});

// ── Ticket Filter Tabs ────────────────────────────────
document.querySelectorAll('.ticket-tab').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('.ticket-tab').forEach(t => t.classList.remove('active'));
    tab.classList.add('active');
    ticketFilter = tab.dataset.filter;
    loadTickets();
  });
});

// ── Ticket Search ─────────────────────────────────────
let ticketSearchTimer;
document.getElementById('ticket-search')?.addEventListener('input', e => {
  clearTimeout(ticketSearchTimer);
  ticketSearchTimer = setTimeout(() => {
    ticketSearch = e.target.value.trim();
    loadTickets();
  }, 300);
});

// ── Init ──────────────────────────────────────────────────
loadSettings();

// Restore saved goal values to range inputs
if (taskGoalRange) {
  taskGoalRange.value = settings.dailyTaskGoal;
  setEl('task-goal-val', settings.dailyTaskGoal);
}
if (focusGoalRange) {
  focusGoalRange.value = settings.dailyFocusGoal;
  setEl('focus-goal-val', settings.dailyFocusGoal);
}

// Restore notification toggles
const notifMap = { 'notif-levelup': 'levelup', 'notif-achievement': 'achievement', 'notif-xp': 'xp' };
Object.entries(notifMap).forEach(([elId, key]) => {
  const el = document.getElementById(elId);
  if (el) el.checked = settings.notifications[key];
});

updateTimerDisplay();
updateTimerStatus();
loadDashboard();
