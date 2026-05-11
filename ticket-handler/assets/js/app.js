'use strict';

const BASE = '/tryon-dashboard/ticket-handler';

// ══════════════════════════════════════════════════════════
//  Config maps
// ══════════════════════════════════════════════════════════
const PRIORITY = {
  critical: { label: 'Critical', tagClass: 'tp-critical', borderClass: 'tbl-critical', pqClass: 'pqc-critical', color: '#ef4444', icon: 'fa-triangle-exclamation', xp: 100 },
  high:     { label: 'High',     tagClass: 'tp-high',     borderClass: 'tbl-high',     pqClass: 'pqc-high',     color: '#f97316', icon: 'fa-chevron-up',           xp: 50  },
  medium:   { label: 'Medium',   tagClass: 'tp-medium',   borderClass: 'tbl-medium',   pqClass: '',              color: '#facc15', icon: 'fa-minus',                xp: 25  },
  low:      { label: 'Low',      tagClass: 'tp-low',      borderClass: 'tbl-low',      pqClass: '',              color: '#22d3ee', icon: 'fa-chevron-down',         xp: 10  },
};
const STATUS = {
  open:        { label: 'Open',        tagClass: 'ts-open',        icon: 'fa-circle-dot',   dot: 'orange' },
  in_progress: { label: 'In Progress', tagClass: 'ts-in_progress', icon: 'fa-spinner',      dot: 'yellow' },
  resolved:    { label: 'Resolved',    tagClass: 'ts-resolved',    icon: 'fa-circle-check', dot: 'cyan'   },
  closed:      { label: 'Closed',      tagClass: 'ts-closed',      icon: 'fa-xmark-circle', dot: 'gray'   },
};
const CATEGORY = {
  bug:      { label: 'Bug',             icon: 'fa-bug'                  },
  feature:  { label: 'Feature Request', icon: 'fa-wand-magic-sparkles'  },
  billing:  { label: 'Billing',         icon: 'fa-credit-card'          },
  account:  { label: 'Account',         icon: 'fa-user-shield'          },
  delivery: { label: 'Delivery',        icon: 'fa-truck'                },
  other:    { label: 'Other',           icon: 'fa-circle-question'      },
};
const ACTIVITY_ICONS = {
  task:        'fa-check',
  level_up:    'fa-star',
  achievement: 'fa-trophy',
  challenge:   'fa-fire',
};

// ══════════════════════════════════════════════════════════
//  State
// ══════════════════════════════════════════════════════════
let state = {
  user:           null,
  stats:          null,
  ticketStats:    null,
  openTickets:    [],
  activity:       [],
  allTickets:     [],
  currentSection: 'overview',
  ticketFilter:   'all',
  ticketSearch:   '',
  selectedTicket: null,
};

// ══════════════════════════════════════════════════════════
//  API
// ══════════════════════════════════════════════════════════
async function api(path, body = null) {
  const opts = { headers: { 'Content-Type': 'application/json' } };
  if (body) { opts.method = 'POST'; opts.body = JSON.stringify(body); }
  const res = await fetch(BASE + path, opts);
  if (res.status === 401) { window.location.href = BASE + '/'; return {}; }
  return res.json();
}

// ══════════════════════════════════════════════════════════
//  Navigation
// ══════════════════════════════════════════════════════════
function showSection(id) {
  document.querySelectorAll('.th-section').forEach(s => s.classList.remove('active'));
  document.querySelectorAll('.th-nav-link').forEach(l => l.classList.remove('active'));
  document.getElementById('section-' + id)?.classList.add('active');
  document.querySelector(`.th-nav-link[data-section="${id}"]`)?.classList.add('active');
  state.currentSection = id;
  if (id === 'tickets') loadAllTickets();
  if (id === 'priority') loadPriorityQueue();
  if (id === 'history')  loadHistory();
}

document.querySelectorAll('.th-nav-link').forEach(link => {
  link.addEventListener('click', e => {
    e.preventDefault();
    showSection(link.dataset.section);
    if (window.innerWidth < 768) closeSidebar();
  });
});

document.querySelectorAll('[data-goto]').forEach(el => {
  el.addEventListener('click', e => {
    e.preventDefault();
    showSection(el.dataset.goto);
  });
});

// Sidebar mobile toggle
const sidebar = document.getElementById('th-sidebar');
document.getElementById('th-hamburger')?.addEventListener('click', () => {
  sidebar.classList.toggle('open');
});
function closeSidebar() { sidebar.classList.remove('open'); }

// ══════════════════════════════════════════════════════════
//  Load dashboard data
// ══════════════════════════════════════════════════════════
async function loadDashboard() {
  const data = await api('/api/dashboard');
  if (!data.user) return;

  state.user        = data.user;
  state.stats       = data.stats;
  state.ticketStats = data.ticket_stats;
  state.openTickets = data.open_tickets || [];
  state.activity    = data.activity    || [];

  renderTopbar();
  renderSidebar();
  renderOverview();
}

// ══════════════════════════════════════════════════════════
//  Topbar
// ══════════════════════════════════════════════════════════
function renderTopbar() {
  const { stats } = state;
  setEl('topbar-xp',    (stats?.total_xp || 0).toLocaleString() + ' XP');
  setEl('topbar-xp-hero', (stats?.total_xp || 0).toLocaleString() + ' XP');
  setEl('topbar-level', stats?.level || 1);
}

// ══════════════════════════════════════════════════════════
//  Sidebar
// ══════════════════════════════════════════════════════════
function renderSidebar() {
  const { user, stats, ticketStats: ts } = state;
  const initials = (user?.username || '?')[0].toUpperCase();
  setEl('th-user-avatar', initials);
  setEl('th-user-name',   user?.username || '—');
  setEl('th-user-level',  `Level ${stats?.level || 1} · ${levelName(stats?.level || 1)}`);
  setEl('sb-resolved', ts?.resolved || 0);
  setEl('sb-xp',       ts?.xp_from_tickets || 0);
  setEl('sb-speed',    ts?.speed_bonuses || 0);

  const openCount = (ts?.open || 0) + (ts?.in_progress || 0);
  setEl('nav-open-count', openCount);
}

// ══════════════════════════════════════════════════════════
//  OVERVIEW SECTION
// ══════════════════════════════════════════════════════════
function renderOverview() {
  const { user, stats, ticketStats: ts, openTickets, activity } = state;
  const hour  = new Date().getHours();
  const greet = hour < 12 ? 'Good morning' : hour < 18 ? 'Good afternoon' : 'Good evening';
  const name  = user?.username || 'there';

  // Welcome banner
  setEl('th-welcome-avatar', (name)[0].toUpperCase());
  setEl('ov-greeting', `${greet}, ${name}!`);
  const openCount = (ts?.open || 0) + (ts?.in_progress || 0);
  setEl('ov-welcome-sub', openCount > 0
    ? `You have ${openCount} ticket${openCount !== 1 ? 's' : ''} awaiting attention`
    : 'Queue is clear — great work today!');
  setEl('ov-date', new Date().toLocaleDateString('en-IN', { weekday: 'long', day: 'numeric', month: 'short' }));

  renderKpiCards(ts);
  renderSnapshot(ts, openTickets);
  renderQueueBanner(ts);
  renderOvTickets(openTickets);
  renderXpProgress(stats);
  renderPriorityBreakdown(openTickets);
  renderActivity(activity);
}

function renderSnapshot(ts, openTickets) {
  if (!ts) return;

  const openCount = (ts.open || 0) + (ts.in_progress || 0);
  const urgentCount = openTickets.filter(t => t.priority === 'critical' && t.status !== 'resolved').length;
  const chartValues = [
    Math.max(1, ts.open || 0),
    Math.max(1, ts.in_progress || 0),
    Math.max(1, ts.resolved_today || 0),
    Math.max(1, ts.resolved || 0),
    Math.max(1, ts.speed_bonuses || 0),
    Math.max(1, Math.round((ts.xp_from_tickets || 0) / 20)),
    Math.max(1, (ts.open || 0) + (ts.resolved_today || 0)),
    Math.max(1, (ts.in_progress || 0) + (ts.speed_bonuses || 0) * 2),
    Math.max(1, (ts.resolved || 0) - (ts.open || 0) / 2),
    Math.max(1, (ts.resolved_today || 0) + (ts.speed_bonuses || 0) * 3),
    Math.max(1, (ts.open || 0) + (ts.in_progress || 0) + (ts.resolved_today || 0)),
    Math.max(1, (ts.resolved || 0) + (ts.speed_bonuses || 0) * 4),
  ];
  const maxVal = Math.max(...chartValues, 1);

  setEl('ov-volume-total', openCount + (ts.resolved || 0));
  setEl('ov-volume-change', openCount > 0
    ? `${ts.resolved_today || 0} resolved today · ${Math.round(((ts.resolved_today || 0) / openCount) * 100)}% of current queue`
    : 'Queue clear — nothing pending');
  setEl('ov-urgent-count', urgentCount);
  setEl('ov-open-count', openCount);
  setEl('ov-closed-count', ts.resolved_today || 0);

  const chart = document.getElementById('ov-volume-chart');
  if (chart) {
    chart.innerHTML = chartValues.map((value, index) => {
      const height = Math.max(18, Math.round((value / maxVal) * 100));
      const dayLabel = ['M','T','W','T','F','S','S','M','T','W','T','F'][index] || '';
      return `<div class="th-volume-bar"><span style="height:${height}%"></span><small>${dayLabel}</small></div>`;
    }).join('');
  }
}

function renderKpiCards(ts) {
  const el = document.getElementById('ov-kpi-grid');
  if (!el || !ts) return;
  const cards = [
    {
      key: 'open', label: 'Open Tickets',
      val: ts.open, sub: `${ts.in_progress} in progress`,
      icon: 'fa-inbox', iconCls: 'orange',
      badge: ts.open > 0 ? 'neg' : '', badgeVal: ts.open > 0 ? ts.open : '✓',
    },
    {
      key: 'done', label: 'Resolved Today',
      val: ts.resolved_today, sub: `${ts.resolved} total resolved`,
      icon: 'fa-circle-check', iconCls: 'yellow',
      badge: ts.resolved_today > 0 ? 'pos' : '', badgeVal: ts.resolved_today > 0 ? '+' + ts.resolved_today : '0',
    },
    {
      key: 'time', label: 'Avg Resolution',
      val: ts.avg_resolution_min > 0 ? ts.avg_resolution_min + 'm' : '—',
      sub: '&lt; 60 min = speed bonus ⚡',
      icon: 'fa-gauge-high', iconCls: 'cyan',
      badge: '', badgeVal: '60m SLA',
    },
    {
      key: 'xp', label: 'XP from Tickets',
      val: ts.xp_from_tickets,
      sub: `${ts.speed_bonuses} speed bonus${ts.speed_bonuses !== 1 ? 'es' : ''}`,
      icon: 'fa-bolt', iconCls: 'yellow',
      badge: ts.xp_from_tickets > 0 ? 'pos' : '', badgeVal: '+' + ts.xp_from_tickets,
    },
  ];
  el.innerHTML = cards.map(d => `
    <div class="th-kpi kpi-${d.key}">
      <div class="kpi-top">
        <div class="kpi-icon ${d.iconCls}"><i class="fas ${d.icon}"></i></div>
        <span class="kpi-badge${d.badge ? ' ' + d.badge : ''}">${d.badgeVal}</span>
      </div>
      <div class="kpi-val">${d.val}</div>
      <div class="kpi-label">${d.label}</div>
      <div class="kpi-sub">${d.sub}</div>
    </div>`).join('');
}

function renderQueueBanner(ts) {
  if (!ts) return;
  const total = (ts.open || 0) + (ts.in_progress || 0) + (ts.resolved || 0);
  const done  = ts.resolved || 0;
  const pct   = total > 0 ? Math.round((done / total) * 100) : 0;

  setStyle('ov-qb-bar', 'width', pct + '%');
  setEl('ov-qb-pct', pct + '%');

  if (ts.open === 0 && ts.in_progress === 0 && total > 0) {
    setEl('ov-qb-msg', '🎉 Queue cleared! Outstanding work today.');
    setEl('ov-qb-sub', `All ${total} tickets resolved.`);
  } else if (ts.open === 0) {
    setEl('ov-qb-msg', `⚡ ${ts.in_progress} ticket${ts.in_progress !== 1 ? 's' : ''} in progress — almost there!`);
    setEl('ov-qb-sub', "No open tickets. Finish what's in progress.");
  } else {
    setEl('ov-qb-msg', `${ts.open} open · ${ts.in_progress} in progress · ${done} resolved`);
    setEl('ov-qb-sub', 'Claim and resolve tickets to earn XP and level up');
  }
}

function renderOvTickets(tickets) {
  const el = document.getElementById('ov-ticket-list');
  if (!el) return;
  if (!tickets.length) {
    el.innerHTML = `<div class="th-empty" style="padding:28px 0">
      <i class="fas fa-inbox"></i><p>No open tickets</p><small>Raise a ticket or check back later</small>
    </div>`;
    return;
  }
  el.innerHTML = `<div class="th-ticket-list">${tickets.slice(0, 6).map(t => buildTicketCard(t, true)).join('')}</div>`;
  attachTicketEvents(el);
}

function renderXpProgress(stats) {
  if (!stats) return;
  const pct = Math.min(100, Math.round(((stats.current_xp || 0) / 1000) * 100));
  setStyle('ov-xp-bar', 'width', pct + '%');
  setEl('ov-xp-level', 'LV ' + (stats.level || 1));
  setEl('ov-xp-label', (stats.current_xp || 0) + ' / 1000');
  setEl('ov-xp-sub',   pct + '% to Level ' + ((stats.level || 1) + 1));
}

function renderPriorityBreakdown(tickets) {
  const el = document.getElementById('ov-priority-breakdown');
  if (!el) return;
  const counts = { critical: 0, high: 0, medium: 0, low: 0 };
  tickets.forEach(t => { if (counts[t.priority] !== undefined) counts[t.priority]++; });
  const total = tickets.length || 1;
  const rows = [
    { key: 'critical', color: '#ef4444' },
    { key: 'high',     color: '#f97316' },
    { key: 'medium',   color: '#facc15' },
    { key: 'low',      color: '#22d3ee' },
  ];
  el.innerHTML = rows.map(r => {
    const pct = Math.round((counts[r.key] / total) * 100);
    return `<div class="th-pb-row">
      <span class="th-pb-lbl" style="color:${r.color}">${PRIORITY[r.key].label}</span>
      <div class="th-pb-track">
        <div class="th-pb-fill" style="width:${pct}%;background:${r.color}"></div>
      </div>
      <span class="th-pb-cnt" style="color:${r.color}">${counts[r.key]}</span>
    </div>`;
  }).join('');
}

function renderActivity(activity) {
  const el = document.getElementById('ov-activity');
  if (!el) return;
  if (!activity.length) {
    el.innerHTML = `<div style="text-align:center;padding:16px 0;color:var(--muted);font-size:.78rem">No activity yet</div>`;
    return;
  }
  el.innerHTML = activity.map(a => {
    const icon = ACTIVITY_ICONS[a.type] || 'fa-circle';
    const cls  = a.type === 'level_up' ? 'act-levelup' : a.type === 'achievement' ? 'act-ach' : 'act-task';
    return `<div class="th-act-item">
      <div class="th-act-dot ${cls}"><i class="fas ${icon}"></i></div>
      <div>
        <div class="th-act-msg">${esc(a.message)}</div>
        <div class="th-act-time">${relTime(a.created_at)}</div>
      </div>
    </div>`;
  }).join('');
}

// ══════════════════════════════════════════════════════════
//  ALL TICKETS SECTION
// ══════════════════════════════════════════════════════════
async function loadAllTickets() {
  const params = new URLSearchParams({ status: state.ticketFilter, q: state.ticketSearch });
  const data   = await api('/api/tickets?' + params.toString());
  state.allTickets = data.tickets || [];
  renderAllTickets();

  // Update critical badge
  const critCount = state.allTickets.filter(t => t.priority === 'critical' && t.status !== 'resolved').length;
  const critBadge = document.getElementById('nav-critical-count');
  if (critBadge) {
    setEl('nav-critical-count', critCount);
    critBadge.style.display = critCount ? '' : 'none';
  }

  setEl('tickets-count-label', `${state.allTickets.length} ticket${state.allTickets.length !== 1 ? 's' : ''} · Filter: ${state.ticketFilter}`);
}

function renderAllTickets() {
  const el = document.getElementById('tickets-list');
  if (!el) return;
  if (!state.allTickets.length) {
    el.innerHTML = `<div class="th-ticket-list"><div class="th-empty" style="padding:48px 20px"><i class="fas fa-ticket-alt"></i><p>No tickets found</p><small>Raise a ticket or change the filter</small></div></div>`;
    return;
  }
  el.innerHTML = `
    <div class="th-ticket-list">
      <div class="tl-header">
        <span>Ticket</span>
        <span>Title &amp; Details</span>
        <span>Status</span>
        <span style="text-align:right">XP &amp; Action</span>
      </div>
      ${state.allTickets.map(t => buildTicketCard(t)).join('')}
    </div>`;
  attachTicketEvents(el);
}

// Filter tabs
document.querySelectorAll('#tickets-filter-tabs .th-tab').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('#tickets-filter-tabs .th-tab').forEach(t => t.classList.remove('active'));
    tab.classList.add('active');
    state.ticketFilter = tab.dataset.filter;
    loadAllTickets();
  });
});

// Tickets search
let ticketSearchTimer;
document.getElementById('tickets-search')?.addEventListener('input', e => {
  clearTimeout(ticketSearchTimer);
  ticketSearchTimer = setTimeout(() => {
    state.ticketSearch = e.target.value.trim();
    loadAllTickets();
  }, 300);
});

// Topbar global search
document.getElementById('topbar-search')?.addEventListener('input', e => {
  const q = e.target.value.trim();
  if (!q) return;
  state.ticketSearch = q;
  showSection('tickets');
  const inp = document.getElementById('tickets-search');
  if (inp) inp.value = q;
  loadAllTickets();
});

// ══════════════════════════════════════════════════════════
//  PRIORITY QUEUE SECTION
// ══════════════════════════════════════════════════════════
async function loadPriorityQueue() {
  const data = await api('/api/tickets?status=open');
  const all  = (data.tickets || []).filter(t => t.priority === 'critical' || t.priority === 'high');
  renderPriorityQueue(all);

  const critCount = all.filter(t => t.priority === 'critical').length;
  const alertEl   = document.getElementById('pq-alert');
  if (alertEl) {
    if (critCount > 0) {
      setEl('pq-alert-msg', `${critCount} CRITICAL ticket${critCount !== 1 ? 's' : ''} require immediate attention!`);
      alertEl.classList.remove('hidden');
    } else {
      alertEl.classList.add('hidden');
    }
  }
}

function renderPriorityQueue(tickets) {
  const el = document.getElementById('priority-queue-grid');
  if (!el) return;
  if (!tickets.length) {
    el.innerHTML = `<div class="th-empty" style="grid-column:1/-1">
      <i class="fas fa-check-double"></i>
      <p>No critical or high priority tickets</p>
      <small>The priority queue is clear — great work!</small>
    </div>`;
    return;
  }
  el.innerHTML = tickets.map(t => {
    const p   = PRIORITY[t.priority];
    const s   = STATUS[t.status] || STATUS.open;
    return `<div class="th-pq-card ${p.pqClass}" data-ticket-id="${t.id}">
      <div class="pqc-top">
        <div style="display:flex;align-items:center;gap:7px;flex-wrap:wrap">
          <span class="tag-priority ${p.tagClass}">
            <i class="fas ${p.icon}"></i>${p.label}
          </span>
          <span class="tag-status ${s.tagClass}">
            <i class="fas ${s.icon}"></i>${s.label}
          </span>
        </div>
        <span class="tag-id">#${pad(t.id)}</span>
      </div>
      <div class="pqc-title">${esc(t.title)}</div>
      ${t.description ? `<div class="pqc-desc">${esc(t.description)}</div>` : '<div style="height:8px"></div>'}
      <div class="pqc-footer">
        <div>
          ${t.store_name ? `<div class="pqc-store"><i class="fas fa-store"></i>${esc(t.store_name)}</div>` : ''}
          <div style="font-size:.68rem;color:var(--muted2);margin-top:4px">${relTime(t.created_at)}</div>
        </div>
        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:8px">
          <div class="pqc-xp">
            <i class="fas fa-bolt"></i>
            ${t.xp_reward} XP
            ${t.priority === 'critical' ? '<span class="spd">+25⚡</span>' : ''}
          </div>
          ${t.status === 'open'
            ? `<button class="btn-claim" data-claim="${t.id}"><i class="fas fa-hand-pointer"></i>Claim</button>`
            : `<button class="btn-resolve" data-resolve="${t.id}"><i class="fas fa-check"></i>Resolve</button>`
          }
        </div>
      </div>
    </div>`;
  }).join('');

  el.querySelectorAll('.th-pq-card').forEach(card => {
    card.addEventListener('click', e => {
      if (e.target.closest('button')) return;
      const id = +card.dataset.ticketId;
      const t  = tickets.find(t => t.id == id);
      if (t) openDetailPanel(t);
    });
  });
  el.querySelectorAll('[data-claim]').forEach(btn =>
    btn.addEventListener('click', e => { e.stopPropagation(); claimTicket(+btn.dataset.claim, 'priority'); })
  );
  el.querySelectorAll('[data-resolve]').forEach(btn =>
    btn.addEventListener('click', e => { e.stopPropagation(); resolveTicket(+btn.dataset.resolve, 'priority'); })
  );
}

document.getElementById('pq-dismiss')?.addEventListener('click', () => {
  document.getElementById('pq-alert').classList.add('hidden');
});

// ══════════════════════════════════════════════════════════
//  HISTORY SECTION
// ══════════════════════════════════════════════════════════
async function loadHistory() {
  const [ticketsData, statsData] = await Promise.all([
    api('/api/tickets?status=resolved'),
    api('/api/tickets/stats'),
  ]);
  const resolved = ticketsData.tickets || [];
  const ts       = statsData;

  setEl('hist-total-resolved', ts?.resolved || 0);
  setEl('hist-total-xp',       ts?.xp_from_tickets || 0);
  setEl('hist-speed-bonuses',  ts?.speed_bonuses || 0);
  renderHistoryTimeline(resolved);
}

function renderHistoryTimeline(resolved) {
  const el = document.getElementById('history-timeline');
  if (!el) return;
  if (!resolved.length) {
    el.innerHTML = `<div class="th-empty"><i class="fas fa-clock-rotate-left"></i><p>No resolved tickets yet</p><small>Resolve tickets to see your history here</small></div>`;
    return;
  }
  const sorted = [...resolved].sort((a, b) => new Date(b.resolved_at || b.created_at) - new Date(a.resolved_at || a.created_at));
  const card   = document.createElement('div');
  card.className = 'th-card';
  card.innerHTML = sorted.map(t => {
    const p      = PRIORITY[t.priority] || PRIORITY.medium;
    const xpTotal = +t.xp_reward + (t.speed_bonus_claimed == 1 ? 25 : 0);
    return `<div class="th-hist-item">
      <div class="th-hist-dot"><i class="fas fa-check"></i></div>
      <div>
        <div class="th-hist-title">${esc(t.title)}</div>
        <div class="th-hist-meta">
          <span style="color:${p.color}"><i class="fas ${p.icon}" style="margin-right:3px"></i>${p.label}</span>
          ${t.store_name ? `<span><i class="fas fa-store" style="margin-right:3px"></i>${esc(t.store_name)}</span>` : ''}
          <span><i class="fas fa-user" style="margin-right:3px"></i>${esc(t.raised_by || '—')}</span>
          <span>${relTime(t.resolved_at || t.created_at)}</span>
          <span class="hist-xp-tag">+${xpTotal} XP</span>
          ${t.speed_bonus_claimed == 1 ? '<span class="hist-spd-tag">⚡ Speed Bonus</span>' : ''}
        </div>
      </div>
    </div>`;
  }).join('');
  el.innerHTML = '';
  el.appendChild(card);
}

// ══════════════════════════════════════════════════════════
//  BUILD TICKET ROW HTML
// ══════════════════════════════════════════════════════════
function buildTicketCard(t, compact = false) {
  const p   = PRIORITY[t.priority]  || PRIORITY.medium;
  const s   = STATUS[t.status]      || STATUS.open;
  const cat = CATEGORY[t.category]  || CATEGORY.other;
  const xpVal = t.priority === 'critical'
    ? `${t.xp_reward} XP ⚡`
    : `${t.xp_reward} XP`;

  let action = '';
  if      (t.status === 'open')        action = `<button class="btn-claim" data-claim="${t.id}"><i class="fas fa-hand-pointer"></i>Claim</button>`;
  else if (t.status === 'in_progress') action = `<button class="btn-resolve" data-resolve="${t.id}"><i class="fas fa-check"></i>Resolve</button>`;
  else if (t.status === 'resolved')    action = `<span class="stamp-resolved"><i class="fas fa-circle-check"></i>Done</span>`;

  if (compact) {
    // Compact row for overview — 3 columns
    return `
    <div class="th-ticket compact ${p.borderClass}" data-ticket-id="${t.id}">
      <div class="tk-id-col">
        <span class="tk-id">#${pad(t.id)}</span>
        <span class="tag-priority ${p.tagClass}"><i class="fas ${p.icon}"></i>${p.label}</span>
      </div>
      <div class="tk-body">
        <div class="tk-title">${esc(t.title)}</div>
        <div class="tk-meta">
          ${t.store_name ? `<span><i class="fas fa-store"></i>${esc(t.store_name)}</span>` : ''}
          <span class="tk-time">${relTime(t.created_at)}</span>
        </div>
      </div>
      <div class="tk-action-col">
        <span class="tag-xp">${xpVal}</span>
        ${action}
      </div>
    </div>`;
  }

  // Full row for All Tickets — 4 columns
  return `
  <div class="th-ticket ${p.borderClass}" data-ticket-id="${t.id}">
    <div class="tk-id-col">
      <span class="tk-id">#${pad(t.id)}</span>
      <span class="tag-priority ${p.tagClass}"><i class="fas ${p.icon}"></i>${p.label}</span>
    </div>
    <div class="tk-body">
      <div class="tk-title">${esc(t.title)}</div>
      <div class="tk-meta">
        ${t.store_name ? `<span><i class="fas fa-store"></i>${esc(t.store_name)}</span>` : ''}
        ${t.raised_by  ? `<span><i class="fas fa-user"></i>${esc(t.raised_by)}</span>`  : ''}
        <span><i class="fas ${cat.icon}"></i>${cat.label}</span>
      </div>
    </div>
    <div class="tk-status-col">
      <span class="tag-status ${s.tagClass}"><i class="fas ${s.icon}"></i>${s.label}</span>
      <span class="tk-time">${relTime(t.created_at)}</span>
    </div>
    <div class="tk-action-col">
      <span class="tag-xp">${xpVal}</span>
      ${action}
    </div>
  </div>`;
}

function attachTicketEvents(container) {
  container.querySelectorAll('.th-ticket').forEach(card => {
    card.addEventListener('click', e => {
      if (e.target.closest('button')) return;
      const id = +card.dataset.ticketId;
      const t  = [...state.openTickets, ...state.allTickets].find(t => t.id == id);
      if (t) openDetailPanel(t);
    });
  });
  container.querySelectorAll('[data-claim]').forEach(btn =>
    btn.addEventListener('click', e => { e.stopPropagation(); claimTicket(+btn.dataset.claim); })
  );
  container.querySelectorAll('[data-resolve]').forEach(btn =>
    btn.addEventListener('click', e => { e.stopPropagation(); resolveTicket(+btn.dataset.resolve); })
  );
}

// ══════════════════════════════════════════════════════════
//  TICKET DETAIL PANEL
// ══════════════════════════════════════════════════════════
function openDetailPanel(ticket) {
  state.selectedTicket = ticket;
  const p      = PRIORITY[ticket.priority]  || PRIORITY.medium;
  const s      = STATUS[ticket.status]      || STATUS.open;
  const cat    = CATEGORY[ticket.category]  || CATEGORY.other;
  const xpTotal = +ticket.xp_reward + 25;

  setEl('dp-id', '#' + pad(ticket.id));

  // Header actions
  const actEl = document.getElementById('dp-actions');
  if (actEl) {
    if      (ticket.status === 'open')        actEl.innerHTML = `<button class="btn-claim" data-claim="${ticket.id}"><i class="fas fa-hand-pointer"></i>Claim</button>`;
    else if (ticket.status === 'in_progress') actEl.innerHTML = `<button class="btn-resolve" data-resolve="${ticket.id}"><i class="fas fa-check"></i>Resolve</button>`;
    else actEl.innerHTML = '';
    actEl.querySelectorAll('[data-claim]').forEach(btn => btn.addEventListener('click', () => claimTicket(+btn.dataset.claim, 'detail')));
    actEl.querySelectorAll('[data-resolve]').forEach(btn => btn.addEventListener('click', () => resolveTicket(+btn.dataset.resolve, 'detail')));
  }

  // Body
  document.getElementById('th-detail-body').innerHTML = `
    <div class="dp-sec">
      <div style="display:flex;gap:7px;flex-wrap:wrap;margin-bottom:14px">
        <span class="tag-priority ${p.tagClass}" style="font-size:.72rem;padding:4px 12px">
          <i class="fas ${p.icon}"></i>${p.label} Priority
        </span>
        <span class="tag-status ${s.tagClass}" style="font-size:.72rem;padding:4px 12px">
          <i class="fas ${s.icon}"></i>${s.label}
        </span>
        <span class="tag-cat" style="width:auto;padding:4px 10px;gap:5px;font-size:.72rem;display:inline-flex;align-items:center">
          <i class="fas ${cat.icon}"></i>${cat.label}
        </span>
      </div>
      <div class="dp-title">${esc(ticket.title)}</div>
      ${ticket.description
        ? `<div class="dp-sec-lbl" style="margin-top:12px">Description</div><div class="dp-desc">${esc(ticket.description)}</div>`
        : ''}
    </div>

    <div class="dp-sec">
      <div class="dp-sec-lbl">Details</div>
      <div class="dp-grid">
        <div class="dp-field">
          <div class="dp-fl">Store</div>
          <div class="dp-fv">${esc(ticket.store_name || '—')}</div>
        </div>
        <div class="dp-field">
          <div class="dp-fl">Raised By</div>
          <div class="dp-fv">${esc(ticket.raised_by || '—')}</div>
        </div>
        <div class="dp-field">
          <div class="dp-fl">Opened</div>
          <div class="dp-fv">${relTime(ticket.created_at)}</div>
        </div>
        <div class="dp-field">
          <div class="dp-fl">Status</div>
          <div class="dp-fv" style="color:${p.color}">${s.label}</div>
        </div>
      </div>
    </div>

    <div class="dp-sec">
      <div class="dp-sec-lbl">XP Reward</div>
      <div class="dp-xp-box">
        <div>
          <div class="dp-xp-main">+${ticket.xp_reward} XP</div>
          <div style="font-size:.7rem;color:var(--muted);margin-top:2px">Base reward</div>
        </div>
        <div class="dp-xp-note">
          Resolve in &lt;60 min<br>
          <strong>+25 XP Speed Bonus</strong><br>
          <span style="font-size:.68rem;opacity:.7">Max: +${xpTotal} XP</span>
        </div>
      </div>
    </div>
  `;

  document.getElementById('th-detail-overlay').classList.remove('hidden');
  document.getElementById('th-detail-panel').classList.remove('hidden');
}

function closeDetailPanel() {
  document.getElementById('th-detail-overlay').classList.add('hidden');
  document.getElementById('th-detail-panel').classList.add('hidden');
  state.selectedTicket = null;
}

document.getElementById('th-detail-close')?.addEventListener('click', closeDetailPanel);
document.getElementById('th-detail-overlay')?.addEventListener('click', closeDetailPanel);

// ══════════════════════════════════════════════════════════
//  TICKET ACTIONS: Claim & Resolve
// ══════════════════════════════════════════════════════════
async function claimTicket(id, source = 'list') {
  const res = await api('/api/tickets/claim', { ticket_id: id });
  if (res.success) {
    showToast('Ticket claimed! Resolve within 60 min for speed bonus ⚡', 'info');
    if (source === 'detail') closeDetailPanel();
    await refreshCurrentSection();
    loadDashboard();
  } else {
    showToast(res.message || 'Could not claim ticket.', 'error');
  }
}

async function resolveTicket(id, source = 'list') {
  const res = await api('/api/tickets/resolve', { ticket_id: id });
  if (res.success) {
    if (res.speed_bonus > 0) {
      showXpPopup(res.xp_earned, '⚡ Speed Bonus!');
    } else {
      showXpPopup(res.xp_earned);
    }
    if (res.leveled_up) showLevelUp(res.new_level);
    launchConfetti();
    if (source === 'detail') closeDetailPanel();
    await refreshCurrentSection();
    loadDashboard();
  } else {
    showToast(res.message || 'Could not resolve ticket.', 'error');
  }
}

async function refreshCurrentSection() {
  const s = state.currentSection;
  if (s === 'overview') {
    const d = await api('/api/dashboard');
    state.openTickets = d.open_tickets || [];
    state.ticketStats = d.ticket_stats;
    renderOverview();
  }
  if (s === 'tickets')  await loadAllTickets();
  if (s === 'priority') await loadPriorityQueue();
  if (s === 'history')  await loadHistory();
}

// ══════════════════════════════════════════════════════════
//  NEW TICKET MODAL
// ══════════════════════════════════════════════════════════
function openNewTicketModal() {
  document.getElementById('th-modal-overlay').classList.remove('hidden');
  document.getElementById('th-modal-new').classList.remove('hidden');
  setTimeout(() => document.getElementById('nt-title').focus(), 50);
}
function closeNewTicketModal() {
  document.getElementById('th-modal-overlay').classList.add('hidden');
  document.getElementById('th-modal-new').classList.add('hidden');
}

['th-new-ticket-btn', 'tickets-new-btn'].forEach(id => {
  document.getElementById(id)?.addEventListener('click', openNewTicketModal);
});
document.getElementById('ov-action-new-ticket')?.addEventListener('click', openNewTicketModal);
document.getElementById('th-modal-close')?.addEventListener('click', closeNewTicketModal);
document.getElementById('th-modal-cancel')?.addEventListener('click', closeNewTicketModal);
document.getElementById('th-modal-overlay')?.addEventListener('click', e => {
  if (e.target === document.getElementById('th-modal-overlay')) closeNewTicketModal();
});

document.getElementById('nt-submit')?.addEventListener('click', async () => {
  const title = document.getElementById('nt-title').value.trim();
  if (!title) { document.getElementById('nt-title').focus(); return; }

  const btn = document.getElementById('nt-submit');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Raising…';

  const res = await api('/api/tickets/create', {
    title,
    description: document.getElementById('nt-desc').value.trim(),
    priority:    document.getElementById('nt-priority').value,
    category:    document.getElementById('nt-category').value,
    raised_by:   document.getElementById('nt-raised').value.trim() || 'Customer',
    store_name:  document.getElementById('nt-store').value.trim(),
  });

  btn.disabled = false;
  btn.innerHTML = '<i class="fas fa-paper-plane"></i> Raise Ticket';

  if (res.success) {
    closeNewTicketModal();
    ['nt-title', 'nt-desc', 'nt-raised', 'nt-store'].forEach(id => {
      const el = document.getElementById(id); if (el) el.value = '';
    });
    showToast('Ticket raised successfully! 🎫', 'success');
    await refreshCurrentSection();
    loadDashboard();
  }
});

// Keyboard: Escape closes modals / detail panel
document.addEventListener('keydown', e => {
  if (e.key !== 'Escape') return;
  if (!document.getElementById('th-detail-panel').classList.contains('hidden')) { closeDetailPanel(); return; }
  if (!document.getElementById('th-modal-new').classList.contains('hidden'))    { closeNewTicketModal(); }
});

// ══════════════════════════════════════════════════════════
//  GAMIFICATION EFFECTS
// ══════════════════════════════════════════════════════════
function showXpPopup(xp, extra = '') {
  const layer = document.getElementById('xp-layer');
  const el    = document.createElement('div');
  el.className = 'xp-pop';
  el.innerHTML = `+${xp} XP${extra ? `<br><span style="font-size:.72rem;font-weight:600">${extra}</span>` : ''}`;
  layer.appendChild(el);
  setTimeout(() => {
    el.style.animation = 'popOut .3s var(--ease) forwards';
    setTimeout(() => el.remove(), 300);
  }, 2200);
}

function showLevelUp(level) {
  const layer = document.getElementById('toast-layer');
  const el    = document.createElement('div');
  el.className = 'th-toast success';
  el.innerHTML = `<i class="fas fa-star"></i><span><strong>LEVEL UP!</strong> You reached Level ${level}!</span>`;
  layer.appendChild(el);
  setTimeout(() => el.remove(), 4000);
}

function showToast(msg, type = 'success') {
  const layer = document.getElementById('toast-layer');
  const icons = { success: 'fa-check-circle', info: 'fa-circle-info', error: 'fa-circle-exclamation' };
  const el    = document.createElement('div');
  el.className = `th-toast ${type}`;
  el.innerHTML = `<i class="fas ${icons[type] || icons.success}"></i><span>${esc(msg)}</span>`;
  layer.appendChild(el);
  setTimeout(() => {
    el.style.opacity = '0'; el.style.transition = 'opacity .3s';
    setTimeout(() => el.remove(), 300);
  }, 2800);
}

function launchConfetti() {
  const canvas = document.getElementById('confetti-canvas');
  const ctx    = canvas.getContext('2d');
  canvas.width  = window.innerWidth;
  canvas.height = window.innerHeight;
  const colors  = ['#facc15','#f59e0b','#22d3ee','#34d399','#f97316','#a78bfa'];
  const pieces  = Array.from({ length: 100 }, () => ({
    x: Math.random() * canvas.width, y: -10,
    r: Math.random() * 7 + 3,
    d: Math.random() * 60 + 60,
    c: colors[Math.floor(Math.random() * colors.length)],
    s: Math.random() * 2 + 1,
    rot: Math.random() * 360,
    rSpeed: Math.random() * 6 - 3,
  }));
  let frame = 0;
  const draw = () => {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    pieces.forEach(p => {
      ctx.save();
      ctx.translate(p.x, p.y);
      ctx.rotate(p.rot * Math.PI / 180);
      ctx.fillStyle = p.c;
      ctx.fillRect(-p.r, -p.r / 2, p.r * 2, p.r);
      ctx.restore();
      p.y += p.s; p.x += Math.sin(frame / p.d) * 1.5; p.rot += p.rSpeed;
    });
    frame++;
    if (frame < 200) requestAnimationFrame(draw);
    else ctx.clearRect(0, 0, canvas.width, canvas.height);
  };
  draw();
}

// ══════════════════════════════════════════════════════════
//  UTILITIES
// ══════════════════════════════════════════════════════════
function setEl(id, val) {
  const el = document.getElementById(id);
  if (el) el.textContent = val;
}
function setStyle(id, prop, val) {
  const el = document.getElementById(id);
  if (el) el.style[prop] = val;
}
function esc(str) {
  const d = document.createElement('div');
  d.textContent = str || '';
  return d.innerHTML;
}
function pad(id) { return String(id).padStart(4, '0'); }
function relTime(ts) {
  if (!ts) return '—';
  const diff = Math.floor((Date.now() - new Date(ts).getTime()) / 1000);
  if (diff < 60)    return 'just now';
  if (diff < 3600)  return Math.floor(diff / 60) + 'm ago';
  if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
  return Math.floor(diff / 86400) + 'd ago';
}
function levelName(lvl) {
  if (lvl >= 20) return 'Legend';
  if (lvl >= 15) return 'Master';
  if (lvl >= 10) return 'Expert';
  if (lvl >= 7)  return 'Advanced';
  if (lvl >= 5)  return 'Pro';
  if (lvl >= 3)  return 'Novice';
  return 'Newcomer';
}

// ══════════════════════════════════════════════════════════
//  INIT
// ══════════════════════════════════════════════════════════
loadDashboard();
