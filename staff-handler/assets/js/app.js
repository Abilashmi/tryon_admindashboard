'use strict';

const data = window.__STAFF_DATA__ || {};
const overview = data.overview || {};
const assignedTickets = data.assigned_tickets || [];
const shifts = data.shifts || [];
const workload = data.workload || [];
const actions = data.actions || [];

const state = {
  section: 'dashboard',
  query: '',
  filter: 'all',
};

function qsa(selector, root = document) { return [...root.querySelectorAll(selector)]; }
function initials(name) { return String(name || '?').split(/\s+/).slice(0, 2).map(part => part[0] || '').join('').toUpperCase(); }
function pad(id) { return String(id).padStart(4, '0'); }

function setSection(id) {
  state.section = id;
  qsa('.sh-section').forEach(section => section.classList.toggle('active', section.id === 'section-' + id));
  qsa('.sh-nav-link').forEach(link => link.classList.toggle('active', link.dataset.section === id));
  if (window.innerWidth < 900) document.getElementById('sh-sidebar')?.classList.remove('open');
}

function renderHeatmap(targetId, values) {
  const el = document.getElementById(targetId);
  if (!el) return;
  el.innerHTML = values.map(value => {
    const opacity = Math.max(.08, Math.min(1, value));
    return `<span class="sh-heatmap-cell" style="background: rgba(140,101,0,${opacity})"></span>`;
  }).join('');
}

function renderWorkload(targetId) {
  const el = document.getElementById(targetId);
  if (!el) return;
  el.innerHTML = workload.map(item => `
    <div class="sh-load-row">
      <div>
        <div class="sh-load-label">${item.label}</div>
        <div class="sh-load-track"><div class="sh-load-fill" style="width:${Math.max(8, item.value * 12)}%"></div></div>
      </div>
      <div class="sh-load-val">${item.value}</div>
    </div>`).join('');
}

function renderActions() {
  const el = document.getElementById('sh-actions');
  if (!el) return;
  el.innerHTML = actions.map(action => `
    <div class="sh-available-item">
      <div>
        <strong>${action.title}</strong>
        <span>${action.time}</span>
      </div>
      <div class="sh-avatar-badge"><i class="fas fa-check"></i></div>
    </div>`).join('');
}

function renderSchedule() {
  const el = document.getElementById('sh-timeline');
  if (!el) return;
  const rows = shifts.map((shift, index) => ({
    name: shift.title,
    role: shift.time,
    track: ['warm', 'cool', 'soft'][index % 3],
    width: `${70 - index * 10}%`,
  }));
  el.innerHTML = rows.map(row => `
    <div class="sh-timeline-row">
      <div>
        <div class="sh-staff-name">${row.name}</div>
        <div class="meta">${row.role}</div>
      </div>
      <div class="sh-timeline-track"><span class="${row.track}" style="width:${row.width}"></span></div>
      <div class="sh-status-tag green">Queued</div>
    </div>`).join('');
}

function renderAvailable() {
  const el = document.getElementById('sh-available');
  if (!el) return;
  const items = assignedTickets.filter(ticket => ticket.status !== 'resolved').slice(0, 4);
  el.innerHTML = items.map(ticket => `
    <div class="sh-available-item">
      <div>
        <strong>${ticket.title}</strong>
        <span>${ticket.store_name || ticket.category}</span>
      </div>
      <div class="sh-avatar-badge">#${pad(ticket.id)}</div>
    </div>`).join('') || '<div class="sh-empty-state"><strong>No active tickets</strong><span>You are fully clear.</span></div>';
}

function renderRotations() {
  const el = document.getElementById('sh-rotations');
  if (!el) return;
  el.innerHTML = workload.map(item => `
    <div class="sh-rotation-item">
      <div>
        <strong>${item.label}</strong>
        <span>Queue count</span>
      </div>
      <div class="sh-load-val">${item.value}</div>
    </div>`).join('');
}

function ticketStatusLabel(ticket) {
  if (ticket.status === 'open') return 'Open';
  if (ticket.status === 'in_progress') return 'In Progress';
  if (ticket.status === 'resolved') return 'Resolved';
  return ticket.status;
}

function ticketAction(ticket) {
  if (ticket.status === 'open') return `<button class="sh-ticket-btn primary" data-claim="${ticket.id}"><i class="fas fa-play"></i>Start Work</button>`;
  if (ticket.status === 'in_progress') return `<button class="sh-ticket-btn success" data-resolve="${ticket.id}"><i class="fas fa-check"></i>Mark Complete</button>`;
  return `<span class="sh-ticket-done"><i class="fas fa-circle-check"></i>Done</span>`;
}

function renderAssignedTickets() {
  const filtered = assignedTickets.filter(ticket => {
    const matchesText = !state.query || `${ticket.title} ${ticket.store_name || ''} ${ticket.raised_by || ''}`.toLowerCase().includes(state.query.toLowerCase());
    const matchesFilter = state.filter === 'all' || ticket.status === state.filter;
    return matchesText && matchesFilter;
  });

  const list = document.getElementById('sh-assigned-list');
  const preview = document.getElementById('sh-assigned-preview');
  if (list) list.innerHTML = ticketCards(filtered);
  if (preview) preview.innerHTML = ticketCards(filtered.slice(0, 4), true);

  const assignedTotal = document.getElementById('sh-assigned-total');
  const countBadge = document.getElementById('sh-assigned-count-badge');
  const openCount = assignedTickets.filter(ticket => ticket.status === 'open' || ticket.status === 'in_progress').length;
  const resolvedToday = overview.resolved_today || 0;
  const completion = overview.completion_rate || 0;
  const avg = overview.avg_resolution_min || 0;

  if (assignedTotal) assignedTotal.textContent = assignedTickets.length;
  if (countBadge) countBadge.textContent = `${filtered.length} item${filtered.length === 1 ? '' : 's'}`;
  setText('sh-completion-rate', `${completion}%`);
  setText('sh-open-count', openCount);
  setText('sh-resolved-today', `${resolvedToday} completed today`);
  setText('sh-profile-completion', `${completion}%`);
  setText('sh-avg-resolution', avg > 0 ? `Average resolution time: ${avg} min` : 'Average resolution time will appear here.');

  const ring = document.querySelector('.sh-ring[data-value]');
  if (ring) ring.style.setProperty('--value', String(completion));
  const activeRing = document.querySelectorAll('.sh-ring[data-value]')[1];
  if (activeRing) activeRing.style.setProperty('--value', String(Math.min(100, openCount * 20)));

  const heatmapValues = [
    Math.max(.12, (overview.open_count || 0) / Math.max(1, overview.assigned_total || 1)),
    Math.max(.12, (overview.in_progress || 0) / Math.max(1, overview.assigned_total || 1)),
    Math.max(.12, (overview.resolved_today || 0) / Math.max(1, overview.assigned_total || 1)),
    Math.max(.12, completion / 100),
    Math.max(.12, (overview.speed_bonuses || 0) / 5),
    Math.max(.12, (avg || 0) / 120),
    Math.max(.12, 0.2), Math.max(.12, 0.34), Math.max(.12, 0.48), Math.max(.12, 0.62), Math.max(.12, 0.76), Math.max(.12, 0.88),
  ];
  renderHeatmap('sh-heatmap', heatmapValues);
  renderWorkload('sh-workload');
  renderWorkload('sh-live-workload');
}

function ticketCards(tickets, compact = false) {
  if (!tickets.length) {
    return `<div class="sh-empty-state"><i class="fas fa-inbox"></i><strong>No assigned tickets</strong><span>You're clear right now.</span></div>`;
  }

  return tickets.map(ticket => `
    <article class="sh-ticket-card ${ticket.status === 'resolved' ? 'done' : ''}">
      <div class="sh-ticket-top">
        <div>
          <div class="sh-ticket-id">#${pad(ticket.id)} · ${ticket.priority.toUpperCase()}</div>
          <h3 class="sh-ticket-title">${ticket.title}</h3>
          <div class="sh-ticket-meta">
            ${ticket.store_name ? `<span><i class="fas fa-store"></i>${ticket.store_name}</span>` : ''}
            ${ticket.raised_by ? `<span><i class="fas fa-user"></i>${ticket.raised_by}</span>` : ''}
            <span><i class="fas fa-tag"></i>${ticket.category}</span>
          </div>
        </div>
        <div class="sh-status-tag ${ticket.status === 'open' ? 'amber' : ticket.status === 'resolved' ? 'green' : 'blue'}">${ticketStatusLabel(ticket)}</div>
      </div>
      ${compact ? '' : `<p class="sh-ticket-desc">${ticket.description || 'No description provided.'}</p>`}
      <div class="sh-ticket-foot">
        <span class="sh-ticket-time"><i class="fas fa-clock"></i>${ticket.created_at || ''}</span>
        ${ticketAction(ticket)}
      </div>
    </article>`).join('');
}

function setText(id, value) {
  const el = document.getElementById(id);
  if (el) el.textContent = value;
}

function loadSettings() {
  const savedName = localStorage.getItem('sh.displayName') || '';
  const focusMode = localStorage.getItem('sh.focusMode') === '1';
  const nameInput = document.getElementById('sh-setting-display-name');
  const focusInput = document.getElementById('sh-setting-focus-mode');
  if (nameInput) nameInput.value = savedName;
  if (focusInput) focusInput.checked = focusMode;
  if (savedName) {
    qsa('.sh-user-pill strong').forEach(el => { el.textContent = savedName; });
  }
  document.body.classList.toggle('focus-mode', focusMode);
}

function bindSettingsForm() {
  const form = document.getElementById('sh-settings-form');
  if (!form) return;
  form.addEventListener('submit', event => {
    event.preventDefault();
    const name = (document.getElementById('sh-setting-display-name')?.value || '').trim();
    const focus = !!document.getElementById('sh-setting-focus-mode')?.checked;
    localStorage.setItem('sh.displayName', name);
    localStorage.setItem('sh.focusMode', focus ? '1' : '0');
    loadSettings();
    alert('Settings saved.');
  });
}

function bindSupportForm() {
  const form = document.getElementById('sh-support-form');
  if (!form) return;
  form.addEventListener('submit', event => {
    event.preventDefault();
    const title = (document.getElementById('sh-support-title')?.value || '').trim();
    const details = (document.getElementById('sh-support-details')?.value || '').trim();
    if (!title || !details) return;
    const subject = encodeURIComponent(`[Staff Handler] ${title}`);
    const body = encodeURIComponent(`Issue: ${title}\n\nDetails:\n${details}\n\nPage: ${window.location.href}`);
    window.location.href = `mailto:support@tryon.com?subject=${subject}&body=${body}`;
  });
}

async function updateTicket(endpoint, ticketId) {
  const res = await fetch(`/tryon-dashboard/staff-handler/api/tickets/${endpoint}`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ ticket_id: ticketId }),
  });
  const data = await res.json();
  if (data.success) {
    window.location.reload();
    return;
  }
  alert(data.message || 'Unable to update ticket.');
}

qsa('.sh-nav-link').forEach(link => link.addEventListener('click', event => {
  event.preventDefault();
  setSection(link.dataset.section);
}));

qsa('[data-goto]').forEach(button => button.addEventListener('click', event => {
  event.preventDefault();
  setSection(button.dataset.goto);
}));

qsa('[data-filter]').forEach(button => button.addEventListener('click', () => {
  state.filter = button.dataset.filter;
  qsa('[data-filter]').forEach(el => el.classList.toggle('active', el.dataset.filter === state.filter));
  renderAssignedTickets();
}));

document.getElementById('sh-burger')?.addEventListener('click', () => {
  document.getElementById('sh-sidebar')?.classList.toggle('open');
});

document.getElementById('sh-search-input')?.addEventListener('input', event => {
  state.query = event.target.value.trim();
  renderAssignedTickets();
});

document.querySelector('.sh-icon-btn')?.addEventListener('click', () => {
  setSection('support');
});

document.addEventListener('click', event => {
  const claim = event.target.closest('[data-claim]');
  const resolve = event.target.closest('[data-resolve]');
  if (claim) updateTicket('claim', claim.dataset.claim);
  if (resolve) updateTicket('resolve', resolve.dataset.resolve);
});

renderAssignedTickets();
renderActions();
renderSchedule();
renderAvailable();
renderRotations();
renderHeatmap('sh-heatmap', overview.heatmap || []);
renderWorkload('sh-workload');
renderWorkload('sh-live-workload');
setText('sh-assigned-total', assignedTickets.length);
setText('sh-completion-rate', `${overview.completion_rate || 0}%`);
setText('sh-open-count', (overview.open_count || 0) + (overview.in_progress || 0));
setText('sh-resolved-today', `${overview.resolved_today || 0} completed today`);
setText('sh-profile-completion', `${overview.completion_rate || 0}%`);
setText('sh-avg-resolution', overview.avg_resolution_min > 0 ? `Average resolution time: ${overview.avg_resolution_min} min` : 'Average resolution time will appear here.');
bindSettingsForm();
bindSupportForm();
loadSettings();
