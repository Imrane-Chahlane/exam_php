'use strict';

const STATE = {
  currentTab: 'all',
  selectedEvent: null,
  events: new Map(),
  debounceTimer: null,
  dashInterval: null,
  knownFull: new Set(),
  favorites: new Set(JSON.parse(localStorage.getItem('eventhub_favorites') || '[]')),
};

function appUrl(path) {
  const clean = path.replace(/^\/+/, '');
  if (window.location.pathname.includes('/eventhub-pro/')) {
    return '/eventhub-pro/' + clean;
  }
  return clean;
}

function showSection(id, btn) {
  ['events', 'dashboard', 'create'].forEach(section => {
    const el = document.getElementById('sec-' + section);
    if (el) el.classList.toggle('hidden', section !== id);
  });
  document.querySelectorAll('.nav-link').forEach(link => link.classList.remove('active'));
  if (btn) btn.classList.add('active');
  if (id === 'events') loadEvents();
  if (id === 'dashboard') startDash();
}

async function loadEvents(filters = {}) {
  const grid = document.getElementById('events-grid');
  if (!grid) return;

  const params = new URLSearchParams({
    keyword: document.getElementById('search-input')?.value || '',
    category: document.getElementById('filter-cat')?.value || '',
    available_only: document.getElementById('filter-places')?.value === '1' ? '1' : '',
    tab: STATE.currentTab,
    ...filters,
  });

  showSkeletons();
  try {
    const response = await fetch(appUrl('api/events.php') + '?' + params.toString(), {headers: {'Accept': 'application/json'}});
    const data = await response.json();
    if (!response.ok || !data.success) throw new Error(data.message || 'Erreur API');

    STATE.events.clear();
    data.events.forEach(event => STATE.events.set(Number(event.id), event));
    renderCards(data.events);
  } catch (error) {
    console.error('[loadEvents]', error);
    showToast('Impossible de charger les evenements.', 'error');
    grid.innerHTML = `<div class="col-span-3 text-center py-16">
      <p class="font-display font-bold text-red-600">Erreur de connexion au serveur.</p>
      <button onclick="loadEvents()" class="mt-4 px-6 py-2 rounded-lg text-sm font-display font-bold text-white" style="background:#2563eb">Reessayer</button>
    </div>`;
  }
}

function filterTab(tab, el) {
  STATE.currentTab = tab;
  document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
  if (el) el.classList.add('active');
  loadEvents();
}

function debounceSearch() {
  clearTimeout(STATE.debounceTimer);
  STATE.debounceTimer = setTimeout(() => loadEvents(), 400);
}

function renderCards(events) {
  const grid = document.getElementById('events-grid');
  if (!events.length) {
    grid.innerHTML = `<div class="col-span-3 text-center py-16">
      <p class="font-display font-bold text-slate-600 text-lg">Aucun evenement trouve</p>
      <p class="text-slate-400 text-sm mt-2">Modifiez vos filtres</p>
    </div>`;
    return;
  }

  grid.innerHTML = events.map(event => {
    const id = Number(event.id);
    const full = Boolean(event.is_full);
    const warn = Number(event.fill_rate) >= 80 && !full;
    const color = event.category_color || '#2563eb';
    const bar = full ? '#dc2626' : warn ? '#f59e0b' : color;
    const favorite = STATE.favorites.has(id);

    return `<div class="event-card bg-white rounded-2xl border border-slate-200 overflow-hidden flex flex-col shadow-sm" data-event-id="${id}">
      <div class="h-2" style="background:${escapeAttr(color)}"></div>
      <div class="p-5 flex flex-col flex-1">
        <div class="flex items-start justify-between gap-2 mb-3">
          <div class="flex gap-2 flex-wrap">
            <span class="badge" style="background:#f1f5f9;color:${escapeAttr(color)}">${escapeHTML(event.category)}</span>
            ${full ? '<span class="badge" style="background:#fee2e2;color:#dc2626">Complet</span>' : ''}
            ${warn ? '<span class="badge" style="background:#fef3c7;color:#b45309">Quasi plein</span>' : ''}
          </div>
          <button class="favorite-btn ${favorite ? 'active' : ''}" onclick="toggleFavorite(${id})">${favorite ? '★ Favori' : '☆ Favori'}</button>
        </div>
        <h3 class="font-display font-bold text-base text-slate-900 mb-1 leading-snug">${escapeHTML(event.title)}</h3>
        <p class="text-xs text-slate-500 mb-1">${formatDate(event.event_date)}</p>
        <p class="text-xs text-slate-500 mb-3">${escapeHTML(event.location)}</p>
        <p class="text-xs text-slate-600 leading-relaxed flex-1">${escapeHTML(event.description)}</p>
        <div class="mt-4">
          <div class="flex justify-between text-xs font-display font-bold mb-1">
            <span class="text-slate-500">Capacite</span>
            <span style="color:${bar}" id="places-${id}">${event.registrations_count} / ${event.capacity}</span>
          </div>
          <div class="cap-bar"><div class="cap-bar-fill" id="bar-${id}" style="width:${event.fill_rate}%;background:${bar}"></div></div>
          <p class="text-xs text-slate-400 mt-1" id="remaining-${id}">${event.remaining_places} place(s) restante(s)</p>
        </div>
        <button ${full ? 'disabled' : `onclick="openReg(${id})"`} id="btn-${id}" class="mt-4 w-full py-2.5 rounded-xl font-display font-bold text-xs text-white tracking-wide ${full ? 'opacity-40 cursor-not-allowed' : 'hover:opacity-90 transition'}" style="background:${full ? '#94a3b8' : color}">
          ${full ? 'Complet' : "S'inscrire"}
        </button>
      </div>
    </div>`;
  }).join('');
}

// Bonus AJAX creatif: les favoris d'evenements sont stockes dans localStorage et mis a jour sans rechargement.
function toggleFavorite(eventId) {
  if (STATE.favorites.has(eventId)) {
    STATE.favorites.delete(eventId);
  } else {
    STATE.favorites.add(eventId);
  }
  localStorage.setItem('eventhub_favorites', JSON.stringify([...STATE.favorites]));
  renderCards([...STATE.events.values()]);
}

function openReg(eventId) {
  const event = STATE.events.get(Number(eventId));
  if (!event || event.is_full) return;
  STATE.selectedEvent = event;
  document.getElementById('m-title').textContent = event.title;
  document.getElementById('m-info').textContent = `${formatDate(event.event_date)} - ${event.location}`;
  document.getElementById('m-places').textContent = `${event.remaining_places} place(s) restante(s)`;
  document.getElementById('m-bar').style.width = event.fill_rate + '%';
  document.getElementById('m-bar').style.background = event.fill_rate >= 80 ? '#f59e0b' : event.category_color;
  document.getElementById('modal-reg').classList.remove('hidden');
}

function closeReg() {
  const modal = document.getElementById('modal-reg');
  if (modal) modal.classList.add('hidden');
  STATE.selectedEvent = null;
}

async function submitReg() {
  const event = STATE.selectedEvent;
  const name = document.getElementById('r-name')?.value.trim();
  const email = document.getElementById('r-email')?.value.trim();
  if (!event || !name || !email) {
    showToast('Remplissez tous les champs.', 'error');
    return;
  }

  setLoad('btn-reg', 'lbl-reg', 'spn-reg', true, 'Inscription...');
  try {
    const response = await fetch(appUrl('events/register.php'), {
      method: 'POST',
      headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
      body: JSON.stringify({event_id: event.id, name, email}),
    });
    const data = await response.json();
    if (!response.ok || !data.success) throw new Error(data.message || 'Inscription impossible.');

    updateEventCard(data);
    closeReg();
    document.getElementById('r-name').value = '';
    document.getElementById('r-email').value = '';
    showToast(data.email_sent ? 'Inscription reussie. Ticket envoye par email.' : 'Inscription reussie. SMTP a configurer pour envoyer le ticket.', 'success');
    if (data.alert_sent) showToast('Alerte 80% envoyee a l organisateur.', 'info');
  } catch (error) {
    showToast(error.message, 'error');
  } finally {
    setLoad('btn-reg', 'lbl-reg', 'spn-reg', false, "S'inscrire & recevoir le ticket PDF");
  }
}

function updateEventCard(data) {
  const event = STATE.events.get(Number(data.event_id));
  if (event) {
    event.registrations_count = data.registrations_count;
    event.capacity = data.capacity;
    event.fill_rate = data.fill_rate;
    event.is_full = data.is_full;
    event.remaining_places = Math.max(0, data.capacity - data.registrations_count);
  }

  const places = document.getElementById('places-' + data.event_id);
  const remaining = document.getElementById('remaining-' + data.event_id);
  const bar = document.getElementById('bar-' + data.event_id);
  const btn = document.getElementById('btn-' + data.event_id);
  if (places) places.textContent = `${data.registrations_count} / ${data.capacity}`;
  if (remaining) remaining.textContent = `${Math.max(0, data.capacity - data.registrations_count)} place(s) restante(s)`;
  if (bar) {
    bar.style.width = data.fill_rate + '%';
    bar.style.background = data.is_full ? '#dc2626' : data.fill_rate >= 80 ? '#f59e0b' : bar.style.background;
  }
  if (btn && data.is_full) {
    btn.disabled = true;
    btn.textContent = 'Complet';
    btn.style.background = '#94a3b8';
    btn.classList.add('opacity-40', 'cursor-not-allowed');
  }
}

async function submitCreate() {
  const payload = {
    title: document.getElementById('f-title')?.value.trim(),
    description: document.getElementById('f-desc')?.value.trim(),
    event_date: document.getElementById('f-date')?.value,
    location: document.getElementById('f-lieu')?.value.trim(),
    capacity: document.getElementById('f-cap')?.value,
    price: document.getElementById('f-price')?.value || 0,
    category: document.getElementById('f-cat')?.value,
    organizer_email: document.getElementById('f-email')?.value.trim(),
  };

  setLoad('btn-create', 'lbl-create', 'spn-create', true, 'Creation...');
  try {
    const response = await fetch(appUrl('events/create.php'), {
      method: 'POST',
      headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
      body: JSON.stringify(payload),
    });
    const data = await response.json();
    if (!response.ok || !data.success) throw new Error(data.message || 'Creation impossible.');
    showToast(data.message, 'success');
    ['f-title', 'f-desc', 'f-date', 'f-lieu', 'f-cap', 'f-price'].forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
    const cat = document.getElementById('f-cat'); if (cat) cat.value = '';
    showSection('events', document.querySelectorAll('.nav-link')[0]);
  } catch (error) {
    showToast(error.message, 'error');
  } finally {
    setLoad('btn-create', 'lbl-create', 'spn-create', false, "Creer l'evenement");
  }
}

function startDash() {
  if (STATE.dashInterval) clearInterval(STATE.dashInterval);
  fetchStats();
  STATE.dashInterval = setInterval(fetchStats, 30000);
}

async function fetchStats() {
  if (!document.getElementById('top-list')) return;
  try {
    const response = await fetch(appUrl('api/stats.php'), {headers: {'Accept': 'application/json'}});
    const data = await response.json();
    if (!response.ok || !data.success) throw new Error(data.message || 'Erreur stats');

    animateCounter('d-total', data.total_registrations);
    animateCounter('d-new', data.new_registrations_24h);
    setText('d-taux', data.average_fill_rate + '%');
    animateCounter('d-alert', data.alerts_80);
    animateCounter('h-total', data.top_events.length);
    animateCounter('h-inscrits', data.total_registrations);
    animateCounter('h-complets', data.alerts_80);
    animateCounter('h-new24', data.new_registrations_24h);
    renderTopEvents(data.top_events);
    setText('last-update', 'Mis a jour a ' + new Date().toLocaleTimeString('fr-FR'));

    data.top_events.forEach(event => {
      if (event.is_full && !STATE.knownFull.has(event.id)) {
        STATE.knownFull.add(event.id);
        showToast(`${event.title} est complet.`, 'info');
      }
    });
  } catch (error) {
    console.error('[fetchStats]', error);
    showToast('Erreur dashboard. Nouvelle tentative dans 10s.', 'error');
    clearInterval(STATE.dashInterval);
    setTimeout(startDash, 10000);
  }
}

function renderTopEvents(events) {
  const list = document.getElementById('top-list');
  if (!list) return;
  list.innerHTML = events.map((event, index) => {
    const bar = event.is_full ? '#dc2626' : event.fill_rate >= 80 ? '#f59e0b' : '#2563eb';
    return `<div class="flex items-center gap-4 p-3 rounded-xl bg-slate-50">
      <span class="font-display font-black text-2xl text-slate-200">0${index + 1}</span>
      <div class="flex-1">
        <p class="font-display font-bold text-sm text-slate-900 mb-1">${escapeHTML(event.title)}</p>
        <div class="cap-bar"><div class="cap-bar-fill" style="width:${event.fill_rate}%;background:${bar}"></div></div>
      </div>
      <span class="badge" style="background:#f8fafc;color:${bar}">${event.fill_rate}%</span>
      <a class="text-xs text-blue-600 font-bold" href="${appUrl('pdf/report.php')}?event_id=${event.id}&download=1">PDF</a>
    </div>`;
  }).join('');
}

function showSkeletons() {
  const grid = document.getElementById('events-grid');
  if (!grid) return;
  grid.innerHTML = Array(3).fill(`<div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
    <div class="skeleton h-2 w-full mb-4 -mx-5 -mt-5" style="width:calc(100% + 40px);border-radius:0"></div>
    <div class="skeleton h-5 w-3/4 mb-2 mt-2"></div><div class="skeleton h-3 w-1/2 mb-1"></div>
    <div class="skeleton h-3 w-2/3 mb-4"></div><div class="skeleton h-2 w-full mb-4"></div><div class="skeleton h-9 w-28 rounded-xl"></div>
  </div>`).join('');
}

function showToast(message, type = 'info') {
  const container = document.getElementById('toast-container');
  if (!container) return;
  const toast = document.createElement('div');
  toast.className = `toast ${type}`;
  toast.textContent = message;
  container.appendChild(toast);
  setTimeout(() => {
    toast.style.cssText = 'opacity:0;transform:translateX(120%);transition:all .3s';
    setTimeout(() => toast.remove(), 300);
  }, 3500);
}

function setLoad(btnId, labelId, spinnerId, loading, text) {
  const btn = document.getElementById(btnId);
  const label = document.getElementById(labelId);
  const spinner = document.getElementById(spinnerId);
  if (btn) btn.disabled = loading;
  if (label && text) label.textContent = text;
  if (spinner) spinner.classList.toggle('hidden', !loading);
}

function animateCounter(id, target) {
  const el = document.getElementById(id);
  if (!el) return;
  const start = parseInt(el.textContent, 10) || 0;
  const diff = Number(target) - start;
  let step = 0;
  const steps = 20;
  const timer = setInterval(() => {
    step++;
    el.textContent = Math.round(start + diff * (step / steps));
    if (step >= steps) {
      el.textContent = target;
      clearInterval(timer);
    }
  }, 20);
}

function setText(id, value) {
  const el = document.getElementById(id);
  if (el) el.textContent = value;
}

function formatDate(value) {
  if (!value) return '-';
  return new Date(value).toLocaleDateString('fr-FR', {weekday:'short', day:'numeric', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit'});
}

function escapeHTML(value) {
  return String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
}

function escapeAttr(value) {
  return escapeHTML(value).replace(/`/g, '&#096;');
}

document.addEventListener('DOMContentLoaded', () => {
  if (document.getElementById('events-grid')) loadEvents();
  if (document.getElementById('top-list')) fetchStats();
  if (document.getElementById('top-list') && !document.getElementById('sec-events')) startDash();
  const modal = document.getElementById('modal-reg');
  if (modal) modal.addEventListener('click', event => { if (event.target === modal) closeReg(); });
});
