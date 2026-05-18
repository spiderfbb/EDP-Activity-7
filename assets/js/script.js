/* ═══════════════════════════════════════════════════════════════
   BISMS – script.js — All Interactions, Data, and Logic
═══════════════════════════════════════════════════════════════ */

'use strict';

let residents = [];
let blotterRecords = [];
let clearanceRecords = [];
let emergencyRecords = [];
let curfewRecords = [];

const monthlyData = [
  { m: 'Jan', a: 12, b: 5 }, { m: 'Feb', a: 9, b: 4 }, { m: 'Mar', a: 15, b: 7 },
  { m: 'Apr', a: 18, b: 6 }, { m: 'May', a: 14, b: 5 }, { m: 'Jun', a: 20, b: 9 },
  { m: 'Jul', a: 17, b: 8 }, { m: 'Aug', a: 22, b: 10 }, { m: 'Sep', a: 19, b: 7 },
  { m: 'Oct', a: 25, b: 11 }, { m: 'Nov', a: 16, b: 6 }, { m: 'Dec', a: 23, b: 12 }
];

document.addEventListener('DOMContentLoaded', () => {
  updateTopbarDate();
  fetchAllData();
  setInterval(updateTopbarDate, 60000);

  const today = new Date();
  const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
  const fmt = d => d.toISOString().split('T')[0];
  if (document.getElementById('rpt-from')) document.getElementById('rpt-from').value = fmt(firstDay);
  if (document.getElementById('rpt-to')) document.getElementById('rpt-to').value = fmt(today);

  // Search input listeners
  document.getElementById('resident-search')?.addEventListener('input', filterResidents);
  document.getElementById('blotter-search')?.addEventListener('input', filterBlotter);
});

async function fetchAllData() {
  try { await fetchResidents(); } catch(e) { console.error("Residents load failed", e); }
  try { await fetchBlotter(); } catch(e) { console.error("Blotter load failed", e); }
  try { await fetchClearance(); } catch(e) { console.error("Clearance load failed", e); }
  try { await fetchEmergency(); } catch(e) { console.error("Emergency load failed", e); }
  try { await fetchCurfew(); } catch(e) { console.error("Curfew load failed", e); }
  console.log("All data fetch attempts completed.");
}

/* ─── DATA FETCHING ─── */
async function fetchResidents() {
  const res = await fetch('api/residents/read.php');
  const data = await res.json();
  if (data.success) { 
    residents = data.data.residents; 
    renderResidents(); 
        syncDashboardStats(); 
  }
}
async function fetchBlotter() {
  const res = await fetch('api/blotter/read.php');
  const data = await res.json();
  if (data.success) { 
    blotterRecords = data.data.blotterRecords; 
    renderBlotter(); 
    renderDashboardRecents(); 
      }
}
async function fetchClearance() {
  const res = await fetch('api/clearance/read.php');
  const data = await res.json();
  if (data.success) { 
    clearanceRecords = data.data.clearanceRecords; 
    renderClearance(); 
      }
}
async function fetchEmergency() {
  const res = await fetch('api/emergency/read.php');
  const data = await res.json();
  if (data.success) { 
    emergencyRecords = data.data.emergencyRecords; 
    renderEmergency(); 
      }
}
async function fetchCurfew() {
  const res = await fetch('api/curfew/read.php');
  const data = await res.json();
  if (data.success) { 
    curfewRecords = data.data.curfewRecords || []; 
    renderCurfew(); 
  }
}


function syncDashboardStats() {
  fetch('api/dashboard/stats.php').then(res => res.json()).then(data => {
    if (data.success) {
      const s = data.data;
      const set = (id, val) => { const el = document.getElementById(id); if(el) el.textContent = val; };
      
      set('kpi-total-residents', s.total_residents);
      set('kpi-active-blotter', s.active_blotters);
      set('kpi-revenue', '₱ ' + (s.clearance_revenue || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
      set('kpi-crime-stats', s.crime_stats);
      set('kpi-curfew', s.curfew_violations === -1 ? 'Error' : s.curfew_violations);
      set('kpi-emergency', s.emergency_month);

      renderBarChart();
    }
  }).catch(err => {
    console.error("Stats fetch error:", err);
  });
}

/* ─── AUTH FLOWS ─── */
function showForm(id) {
  document.querySelectorAll('.auth-form').forEach(f => f.classList.remove('active'));
  document.getElementById(id).classList.add('active');
}

function togglePw(inputId, btn) {
  const input = document.getElementById(inputId);
  if (!input) return;
  input.type = input.type === 'password' ? 'text' : 'password';
}

function doLogin() {
  const email = document.getElementById('login-email').value.trim();
  const pw = document.getElementById('login-password').value;
  const errEl = document.getElementById('login-error');

  fetch('api/auth/login.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email, password: pw })
  }).then(res => res.json()).then(data => {
    if (data.success) {
      errEl.classList.add('hidden');
      document.getElementById('page-landing').classList.remove('active');
      const appPage = document.getElementById('page-app');
      if (appPage) {
        appPage.style.display = 'flex';
        appPage.classList.add('active');
      }
      showToast('Welcome back!', 'success');
      
      const user = data.data.user;
      if (user) {
        const fullName = user.first_name + ' ' + user.last_name;
        const initial = user.first_name.charAt(0).toUpperCase();

        // Update Sidebar
        const profileName = document.getElementById('profile-name');
        const sidebarRole = document.querySelector('.user-role');
        const sidebarAvatar = document.getElementById('profile-avatar-display');
        
        if (profileName) profileName.textContent = fullName;
        if (sidebarRole) sidebarRole.textContent = user.role_name || 'Admin';
        if (sidebarAvatar) sidebarAvatar.textContent = initial;
      }
      
      loadDashboard();
    } else {
      errEl.textContent = data.message;
      errEl.classList.remove('hidden');
    }
  });
}

function doLogout() {
  fetch('api/auth/logout.php').then(() => {
    document.getElementById('page-app').style.display = 'none';
    document.getElementById('page-app').classList.remove('active');
    document.getElementById('page-landing').classList.add('active');
    showToast('Signed out successfully.');
  });
}

function doRegister() {
  const fname = document.getElementById('reg-fname').value.trim();
  const lname = document.getElementById('reg-lname').value.trim();
  const email = document.getElementById('reg-email').value.trim();
  const pw = document.getElementById('reg-password').value;
  const cpw = document.getElementById('reg-confirm').value;
  const secq = document.getElementById('reg-secq').value;
  const secanswer = document.getElementById('reg-secanswer').value.trim();
  const errEl = document.getElementById('reg-error');

  if (!fname || !lname || !email || !pw || !cpw || !secq || !secanswer) {
    errEl.textContent = 'All fields are required.'; errEl.classList.remove('hidden'); return;
  }
  if (pw !== cpw) { errEl.textContent = 'Passwords do not match.'; errEl.classList.remove('hidden'); return; }

  fetch('api/auth/register.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ first_name: fname, last_name: lname, email, password: pw, question_id: secq, security_answer: secanswer })
  }).then(res => res.json()).then(data => {
    if (data.success) {
      showToast('Registration successful! Please login.', 'success');
      showForm('form-login');
    } else {
      errEl.textContent = data.message;
      errEl.classList.remove('hidden');
    }
  });
}

let recoveryEmail = '';
let recoveryToken = '';

function recoveryStep1() {
  const email = document.getElementById('rec-email').value.trim();
  const errEl = document.getElementById('rec-error');
  if (!email) { errEl.textContent = 'Please enter your email.'; errEl.classList.remove('hidden'); return; }
  
  fetch('api/auth/password_recovery.php?step=1', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email })
  }).then(res => res.json()).then(data => {
    if (data.success) {
      recoveryEmail = email;
      document.getElementById('rec-question').textContent = data.data.question_text;
      document.getElementById('recovery-step-1').classList.add('hidden');
      document.getElementById('recovery-step-2').classList.remove('hidden');
    } else {
      errEl.textContent = data.message;
      errEl.classList.remove('hidden');
    }
  });
}

function recoveryStep2() {
  const answer = document.getElementById('rec-answer').value.trim();
  const errEl = document.getElementById('rec-error-2');
  if (!answer) { errEl.textContent = 'Please enter your answer.'; errEl.classList.remove('hidden'); return; }
  
  fetch('api/auth/password_recovery.php?step=2', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email: recoveryEmail, answer: answer })
  }).then(res => res.json()).then(data => {
    if (data.success) {
      recoveryToken = data.data.recovery_token;
      document.getElementById('recovery-step-2').classList.add('hidden');
      document.getElementById('recovery-step-3').classList.remove('hidden');
    } else {
      errEl.textContent = data.message;
      errEl.classList.remove('hidden');
    }
  });
}

function recoveryStep3() {
  const newpw = document.getElementById('rec-newpw').value;
  const cpw = document.getElementById('rec-confirmpw').value;
  const errEl = document.getElementById('rec-error-3');
  
  if (!newpw || newpw.length < 8) { errEl.textContent = 'Password must be at least 8 characters.'; errEl.classList.remove('hidden'); return; }
  if (newpw !== cpw) { errEl.textContent = 'Passwords do not match.'; errEl.classList.remove('hidden'); return; }
  
  fetch('api/auth/password_recovery.php?step=3', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email: recoveryEmail, new_password: newpw, token: recoveryToken })
  }).then(res => res.json()).then(data => {
    if (data.success) {
      showToast('Password reset successfully! Please login.', 'success');
      showForm('form-login');
      // Reset recovery flow
      document.getElementById('recovery-step-3').classList.add('hidden');
      document.getElementById('recovery-step-1').classList.remove('hidden');
      document.getElementById('rec-email').value = '';
      document.getElementById('rec-answer').value = '';
      document.getElementById('rec-newpw').value = '';
      document.getElementById('rec-confirmpw').value = '';
    } else {
      errEl.textContent = data.message;
      errEl.classList.remove('hidden');
    }
  });
}

/* ─── RESIDENTS ─── */
function renderResidents(data) {
  const list = data || residents;
  const tbody = document.getElementById('resident-tbody');
  if (!tbody) return;
  const cnt = document.getElementById('resident-count');
  if (cnt) cnt.textContent = list.length + ' residents';
  tbody.innerHTML = list.map(r => `
    <tr>
      <td><strong>${r.name}</strong></td>
      <td>${calcAge(r.dob)}</td>
      <td>${r.sex}</td>
      <td>${r.purok}</td>
      <td>${r.civil}</td>
      <td>${r.contact || '-'}</td>
      <td>${statusBadge(r.status)}</td>
      <td><div class="tbl-actions">
        <button class="tbl-btn" onclick="showResidentPanel('${r.id}')" title="View Details">${iconEye()}</button>
        <button class="tbl-btn" onclick="openEditResidentModal('${r.id}')" title="Edit">${iconEdit()}</button>
      </div></td>
    </tr>`).join('');
}
function sortResidents() {
  const v = document.getElementById('res-sort').value;
  let list = [...residents];
  if (v === 'az') list.sort((a,b) => a.name.localeCompare(b.name));
  else if (v === 'za') list.sort((a,b) => b.name.localeCompare(a.name));
  else if (v === 'newest') list.sort((a,b) => (b.id||0)-(a.id||0));
  else if (v === 'oldest') list.sort((a,b) => (a.id||0)-(b.id||0));
  else if (v === 'youngest') list.sort((a,b) => calcAge(a.dob)-calcAge(b.dob));
  else if (v === 'oldest-age') list.sort((a,b) => calcAge(b.dob)-calcAge(a.dob));
  else if (v === 'purok') list.sort((a,b) => (a.purok||'').localeCompare(b.purok||''));
  renderResidents(list);
}

function getResidentPayload() {
  const fname = document.getElementById('m-res-fname').value.trim();
  const lname = document.getElementById('m-res-lname').value.trim();
  const dob = document.getElementById('m-res-dob').value;
  if (!fname || !lname || !dob) { showToast('Required fields missing', 'error'); return null; }

  return {
    first_name: fname, middle_name: document.getElementById('m-res-mname').value.trim(), last_name: lname, suffix: document.getElementById('m-res-suffix').value.trim(),
    dob, sex: document.getElementById('m-res-sex').value, civil_status: document.getElementById('m-res-civil').value,
    partner_id: document.getElementById('m-res-partner-id').value, partner_name: document.getElementById('m-res-partner-name').value,
    parent_id: document.getElementById('m-res-parent-id').value, parent_name: document.getElementById('m-res-parent-name').value,
    purok: document.getElementById('m-res-purok').value, street_address: document.getElementById('m-res-address').value.trim(),
    occupation_status: document.getElementById('m-res-occ-status').value, 
    occupation: document.getElementById('m-res-occ-status').value === 'Other' ? document.getElementById('m-res-occ-other').value : document.getElementById('m-res-occ').value,
    employer_name: document.getElementById('m-res-employer').value, school_name: document.getElementById('m-res-school-name').value,
    school_address: document.getElementById('m-res-school-address').value, contact_number: document.getElementById('m-res-contact').value,
    household_id: document.getElementById('m-res-hhid').value || 'HH-001', resident_status: document.getElementById('m-res-status').value
  };
}

function saveResident() {
  const payload = getResidentPayload();
  if (!payload) return;
  fetch('api/residents/create.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })
    .then(res => res.json()).then(data => {
      if (data.success) { showToast('Resident added!', 'success'); fetchResidents(); syncDashboardStats(); closeAllModals(); }
      else showToast(data.message, 'error');
    });
}

function updateResidentFull(id) {
  if (!confirm('Apply changes to this resident?')) return;
  const payload = getResidentPayload();
  if (!payload) return;
  payload.resident_id = id;
  fetch('api/residents/update.php', { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })
    .then(res => res.json()).then(data => {
      if (data.success) { showToast('Updated successfully!', 'success'); fetchResidents(); syncDashboardStats(); closeAllModals(); }
      else showToast(data.message, 'error');
    });
}

function showResidentPanel(id) {
  const r = residents.find(res => res.id == id);
  if (!r) return;
  const panel = document.getElementById('context-panel');
  panel.classList.add('open');
  const initials = r.first_name ? r.first_name[0] : '?';
  document.getElementById('panel-content').innerHTML = `
    <div class="profile-avatar"><div class="avatar-circle">${initials}</div></div>
    <div class="profile-name" style="text-align:center;font-weight:700;margin-bottom:4px;">${r.name}</div>
    <div style="text-align:center;margin-bottom:20px;">${statusBadge(r.status)}</div>
    
    <div class="profile-section">
      <h4>Personal Information</h4>
      <div class="profile-field"><span>Resident Code</span><span>${r.id}</span></div>
      <div class="profile-field"><span>Age/Sex</span><span>${calcAge(r.dob)} / ${r.sex}</span></div>
      <div class="profile-field"><span>Birth Date</span><span>${r.dob}</span></div>
      <div class="profile-field"><span>Civil Status</span><span>${r.civil}</span></div>
      ${r.partner_name?`<div class="profile-field"><span>Partner</span><span>${r.partner_name}</span></div>`:''}
      ${r.parent_name?`<div class="profile-field"><span>Parent</span><span>${r.parent_name}</span></div>`:''}
    </div>

    <div class="profile-section">
      <h4>Contact & Address</h4>
      <div class="profile-field"><span>Contact Number</span><span>${r.contact||'-'}</span></div>
      <div class="profile-field"><span>Purok/Zone</span><span>${r.purok}</span></div>
      <div class="profile-field"><span>Street Address</span><span>${r.address||'-'}</span></div>
      <div class="profile-field"><span>Household ID</span><span>${r.hhid||'-'}</span></div>
    </div>

    <div class="profile-section">
      <h4>Occupation & Status</h4>
      <div class="profile-field"><span>Occupation Status</span><span>${r.occupation_status||'Unemployed'}</span></div>
      <div class="profile-field"><span>Occupation</span><span>${r.occupation||'-'}</span></div>
      ${r.employer_name?`<div class="profile-field"><span>Employer</span><span>${r.employer_name}</span></div>`:''}
      ${r.school_name?`<div class="profile-field"><span>School</span><span>${r.school_name}</span></div>`:''}
    </div>

    <div style="display:flex;gap:8px;margin-top:16px;">
      <button class="btn-primary full" onclick="openEditResidentModal('${r.id}')">Edit Profile</button>
      <button class="btn-ghost" style="color:var(--danger);border-color:var(--danger);" onclick="deleteResident('${r.id}')">Delete</button>
    </div>
  `;
}

function filterResidents() {
  const q = document.getElementById('resident-search').value;
  const purok = document.getElementById('res-filter-purok')?.value || '';
  const status = document.getElementById('res-filter-status')?.value || '';
  const qs = new URLSearchParams({ search: q, purok, status }).toString();
  fetch('api/residents/filter.php?' + qs).then(res => res.json()).then(data => { if (data.success) renderResidents(data.data.residents); });
}

/* ─── BLOTTER ─── */
function renderBlotter() {
  const tb = document.getElementById('blotter-tbody');
  if (!tb) return;
  const cnt = document.getElementById('blotter-count');
  if (cnt) cnt.textContent = blotterRecords.length + ' records';
  tb.innerHTML = blotterRecords.map(b => `
    <tr>
      <td><strong>${b.id}</strong></td>
      <td>${b.type}</td>
      <td>${b.complainant}</td>
      <td>${b.respondent||'-'}</td>
      <td>${new Date(b.datetime).toLocaleString('en-PH', { year:'numeric', month:'short', day:'numeric', hour:'2-digit', minute:'2-digit', hour12:true })}</td>
      <td>${b.location||'-'}</td>
      <td>${statusBadge(b.status)}</td>
      <td><div class="tbl-actions"><button class="tbl-btn" onclick="openEditBlotterModal('${b.id}')" title="Edit">${iconEdit()}</button></div></td>
    </tr>`).join('');
}
function filterBlotter() {
  const q = document.getElementById('blotter-search').value;
  const qs = new URLSearchParams({ search: q }).toString();
  fetch('api/blotter/filter.php?' + qs).then(res => res.json()).then(data => { if (data.success) renderBlotter(data.data.blotterRecords); });
}

let lastReportData = null;
let lastReportTitle = 'Barangay Report';


function exportToExcel() {
  const type = document.getElementById('rpt-type')?.value || 'blotter';
  const from = document.getElementById('rpt-from')?.value || '';
  const to = document.getElementById('rpt-to')?.value || '';
  const incident = document.getElementById('rpt-incident')?.value || '';
  const purok = document.getElementById('rpt-purok')?.value || '';
  
  const typeMap = { 
    'Blotter Summary Report': 'blotter', 
    'Clearance Issuance Report': 'clearance', 
    'Resident Demographics Report': 'demographics', 
    'Emergency Incidents Report': 'incident', 
    'Curfew Violations Report': 'curfew',
    'Crime Statistics Report': 'crime'
  };
  
  const apiType = typeMap[type] || 'demographics';
  const params = new URLSearchParams({ type: apiType, from, to, incident, purok, title: type });
  showToast('Preparing Excel download...', 'info');
  window.location.href = 'api/reports/export_data.php?' + params.toString();
}

function exportModuleData(module) {
  let params = { type: module };
  let title = '';

  if (module === 'residents') {
    params.search = document.getElementById('resident-search')?.value || '';
    params.purok = document.getElementById('res-filter-purok')?.value || '';
    params.status = document.getElementById('res-filter-status')?.value || '';
    title = 'Resident List';
  } else if (module === 'blotter') {
    params.search = document.getElementById('blotter-search')?.value || '';
    params.type_filter = document.getElementById('blot-filter-type')?.value || '';
    params.status = document.getElementById('blot-filter-status')?.value || '';
    title = 'Blotter Report';
  } else if (module === 'clearance') {
    params.search = document.getElementById('clearance-search')?.value || '';
    params.doc_type = document.getElementById('clear-filter-type')?.value || '';
    title = 'Clearance Issuance Report';
  } else if (module === 'emergency') {
    title = 'Emergency Incidents Report';
  } else if (module === 'curfew') {
    title = 'Curfew Violations Report';
  }

  params.title = title;
  showToast(`Preparing ${title} Excel download...`, 'info');
  window.location.href = 'api/reports/export_data.php?' + new URLSearchParams(params).toString();
}

/* ─── UTILS ─── */
function statusBadge(status) {
  const s = status ? status.toLowerCase() : '';
  let cls = 'badge-gray';
  if (s === 'active' || s === 'settled' || s === 'resolved' || s === 'issued') cls = 'badge-green';
  if (s === 'under investigation' || s === 'ongoing') cls = 'badge-yellow';
  if (s === 'pending' || s === 'contained') cls = 'badge-orange';
  if (s === 'escalated' || s === 'inactive') cls = 'badge-red';
  if (s === 'deceased' || s === 'dismissed') cls = 'badge-gray';
  return `<span class="badge ${cls}">${status}</span>`;
}

/**
 * ══ DYNAMIC EXPORT LINKS ══
 * Fulfills the strict "Direct Link Navigation" requirement.
 * Updates <a> hrefs whenever filters change.
 */
function updateExportLinks() {
  try {
    const types = ['residents', 'blotter', 'clearance', 'emergency'];
    types.forEach(type => {
      const link = document.querySelector(`a[data-export-module="${type}"]`);
      if (!link) return;

      let params = { type: type };
      if (type === 'residents') {
        params.search = document.getElementById('resident-search')?.value || '';
        params.purok = document.getElementById('res-filter-purok')?.value || '';
        params.status = document.getElementById('res-filter-status')?.value || '';
        params.title = 'Resident List';
      } else if (type === 'blotter') {
        params.search = document.getElementById('blotter-search')?.value || '';
        params.incident = document.getElementById('blot-filter-type')?.value || '';
        params.status = document.getElementById('blot-filter-status')?.value || '';
        params.title = 'Blotter Report';
      } else if (type === 'clearance') {
        params.search = document.getElementById('clearance-search')?.value || '';
        params.incident = document.getElementById('clear-filter-type')?.value || '';
        params.title = 'Clearance Issuance Report';
      } else if (type === 'emergency') {
        params.title = 'Emergency Incidents Report';
      } else if (type === 'curfew') {
        params.title = 'Curfew Violations Report';
      }

      link.href = 'api/reports/export_data.php?' + new URLSearchParams(params).toString();
    });

    console.log("Export links updated successfully.");
  } catch (err) {
    console.error("Export link update failed:", err);
  }
}

// Attach listeners to all inputs/selects to keep links fresh
function initExportLinks() {
  const inputs = document.querySelectorAll('input, select');
  inputs.forEach(input => {
    input.addEventListener('input', updateExportLinks);
    input.addEventListener('change', updateExportLinks);
  });
  updateExportLinks(); 
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initExportLinks);
} else {
  initExportLinks();
}
function calcAge(dob) { if (!dob) return '?'; const d = new Date(dob), t = new Date(); let a = t.getFullYear() - d.getFullYear(); if (t < new Date(t.getFullYear(), d.getMonth(), d.getDate())) a--; return a; }
function showToast(msg, type) { const t = document.getElementById('toast'); t.textContent = msg; t.className = 'toast ' + (type || ''); t.classList.remove('hidden'); setTimeout(() => t.classList.add('hidden'), 3000); }
function openModal(id) { document.getElementById('modal-overlay').classList.add('active'); document.getElementById(id).classList.add('active'); }
function closeAllModals() { document.getElementById('modal-overlay').classList.remove('active'); document.querySelectorAll('.modal').forEach(m => m.classList.remove('active')); }
function closePanel() { document.getElementById('context-panel').classList.remove('open'); }
function switchModule(n, e) { document.querySelectorAll('.module').forEach(m => m.classList.remove('active')); document.querySelectorAll('.nav-item').forEach(i => i.classList.remove('active')); document.getElementById('module-' + n).classList.add('active'); if (e) e.classList.add('active'); document.getElementById('breadcrumb-current').textContent = n; closePanel(); }
function updateTopbarDate() { const el = document.getElementById('topbar-date'); if (el) el.textContent = new Date().toLocaleDateString('en-PH', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' }); }
function iconEdit() { return '<svg viewBox="0 0 24 24" width="16"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z" fill="currentColor"/></svg>'; }
function iconEye() { return '<svg viewBox="0 0 24 24" width="16"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5z" fill="currentColor"/></svg>'; }
function iconDelete() { return '<svg viewBox="0 0 24 24" width="16"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z" fill="currentColor"/></svg>'; }

function handleCivilStatusChange() { const st = document.getElementById('m-res-civil').value; if (document.getElementById('partner-info-container')) document.getElementById('partner-info-container').style.display = (st === 'Married' || st === 'Widowed') ? 'block' : 'none'; }
function handleOccupationChange() { const st = document.getElementById('m-res-occ-status').value; if (document.getElementById('occ-details-container')) document.getElementById('occ-details-container').style.display = st === 'Unemployed' ? 'none' : 'block'; if (document.getElementById('occ-employer-group')) document.getElementById('occ-employer-group').style.display = (st !== 'Student' && st !== 'Other' && st !== 'Unemployed') ? 'block' : 'none'; if (document.getElementById('occ-school-group')) document.getElementById('occ-school-group').style.display = st === 'Student' ? 'block' : 'none'; if (document.getElementById('occ-other-group')) document.getElementById('occ-other-group').style.display = st === 'Other' ? 'block' : 'none'; }
function handleAgeChange() { const age = calcAge(document.getElementById('m-res-dob').value); if (document.getElementById('parent-info-container')) document.getElementById('parent-info-container').style.display = age < 18 ? 'block' : 'none'; }
function renderBarChart() {
  const el = document.getElementById('bar-chart-incidents');
  if (!el) return;
  const max = 30;
  el.innerHTML = monthlyData.map(d => `<div class="bar-group"><div class="bar-wrap"><div class="bar bar-a" style="height:${(d.a/max)*140}px"></div><div class="bar bar-b" style="height:${(d.b/max)*140}px"></div></div><span class="bar-label">${d.m}</span></div>`).join('');
}
function renderDashboardRecents() {
  const tb = document.getElementById('dashboard-recent-blotter');
  if (!tb) return;
  tb.innerHTML = blotterRecords.slice(0, 5).map(b => `<tr><td>${b.id}</td><td>${b.type}</td><td>${b.complainant}</td><td>${b.datetime}</td><td>${statusBadge(b.status)}</td><td>${iconEye()}</td></tr>`).join('');
}
function renderClearance() {
  const tb = document.getElementById('clearance-tbody');
  if (!tb) return;
  const cnt = document.getElementById('clearance-count');
  if (cnt) cnt.textContent = clearanceRecords.length + ' records';
  tb.innerHTML = clearanceRecords.map(c => `<tr>
    <td>${c.id}</td><td>${c.requestor}</td><td>${c.type}</td><td>${c.purpose||'-'}</td><td>${c.date}</td>
    <td>₱${parseFloat(c.fee||0).toFixed(2)}</td>
    <td><div class="tbl-actions">
      <button class="tbl-btn" onclick="openEditClearance('${c.id}')" title="Edit">${iconEdit()}</button>
      <button class="tbl-btn" onclick="deleteClearance('${c.id}')" title="Delete">${iconDelete()}</button>
    </div></td></tr>`).join('');
}
function renderEmergency() {
  const tb = document.getElementById('emergency-tbody');
  if (!tb) return;
  tb.innerHTML = emergencyRecords.map(e => `<tr>
    <td>${e.id}</td><td>${e.type}</td><td>${e.datetime}</td><td>${e.location||'-'}</td>
    <td>${e.description||'-'}</td><td>${e.responders||'-'}</td><td>${e.action||'-'}</td>
    <td>${statusBadge(e.status)}</td>
    <td><div class="tbl-actions"><button class="tbl-btn" onclick="editEmergency('${e.id}')" title="Edit">${iconEdit()}</button></div></td>
    </tr>`).join('');
}
function renderCurfew() {
  const tb = document.getElementById('curfew-tbody');
  if (!tb) return;
  tb.innerHTML = curfewRecords.map(c => `<tr>
    <td>${c.id}</td><td>${c.name}</td><td>${c.age}</td><td>${c.datetime}</td><td>${c.location||'-'}</td>
    <td>${c.action||'-'}</td><td>${c.guardian||'-'}</td>
    <td><div class="tbl-actions"><button class="tbl-btn" onclick="editCurfew('${c.id}')" title="Edit">${iconEdit()}</button></div></td>
    </tr>`).join('');
}
function openAddResidentModal() {
  document.getElementById('m-res-id').value = '';
  document.getElementById('m-res-fname').value = '';
  document.getElementById('m-res-mname').value = '';
  document.getElementById('m-res-lname').value = '';
  document.getElementById('m-res-suffix').value = '';
  document.getElementById('m-res-dob').value = '';
  document.getElementById('m-res-contact').value = '';
  document.getElementById('m-res-address').value = '';
  document.getElementById('m-res-status').value = 'Active';
  document.getElementById('m-res-civil').value = 'Single';
  document.getElementById('m-res-occ-status').value = 'Unemployed';
  if(document.getElementById('m-res-parent-name')) document.getElementById('m-res-parent-name').value = '';
  if(document.getElementById('m-res-parent-id')) document.getElementById('m-res-parent-id').value = '';
  if(document.getElementById('m-res-partner-name')) document.getElementById('m-res-partner-name').value = '';
  if(document.getElementById('m-res-partner-id')) document.getElementById('m-res-partner-id').value = '';
  handleAgeChange(); handleCivilStatusChange(); handleOccupationChange();
  document.getElementById('modal-resident-title').textContent = 'Add New Resident';
  document.getElementById('btn-save-resident').onclick = saveResident;
  openModal('modal-add-resident');
}

function openEditResidentModal(id) {
  const r = residents.find(res => res.id == id);
  if (!r) return;
  document.getElementById('m-res-id').value = id;
  document.getElementById('m-res-fname').value = r.first_name || '';
  document.getElementById('m-res-mname').value = r.middle_name || '';
  document.getElementById('m-res-lname').value = r.last_name || '';
  document.getElementById('m-res-suffix').value = r.suffix || '';
  document.getElementById('m-res-dob').value = r.dob || '';
  document.getElementById('m-res-sex').value = r.sex || 'Male';
  document.getElementById('m-res-civil').value = r.civil || 'Single';
  document.getElementById('m-res-purok').value = r.purok || 'Purok 1';
  document.getElementById('m-res-address').value = r.address || '';
  document.getElementById('m-res-contact').value = r.contact || '';
  document.getElementById('m-res-hhid').value = r.hhid || '';
  document.getElementById('m-res-status').value = r.status || 'Active';
  document.getElementById('m-res-occ-status').value = r.occ_status || 'Unemployed';
  if(document.getElementById('m-res-parent-name')) document.getElementById('m-res-parent-name').value = r.parent_name || '';
  if(document.getElementById('m-res-parent-id')) document.getElementById('m-res-parent-id').value = r.parent_id || '';
  if(document.getElementById('m-res-partner-name')) document.getElementById('m-res-partner-name').value = r.partner_name || '';
  if(document.getElementById('m-res-partner-id')) document.getElementById('m-res-partner-id').value = r.partner_id || '';
  handleAgeChange(); handleCivilStatusChange(); handleOccupationChange();
  document.getElementById('modal-resident-title').textContent = 'Edit Resident';
  document.getElementById('btn-save-resident').onclick = function() { updateResidentFull(id); };
  openModal('modal-add-resident');
}

/* --- SAVE BLOTTER --- */
function openAddBlotterModal() {
  document.getElementById('m-blot-id').value = '';
  document.getElementById('m-blot-type').value = 'Domestic Dispute';
  document.getElementById('m-blot-datetime').value = new Date().toISOString().substring(0, 16);
  document.getElementById('m-blot-complainant').value = '';
  document.getElementById('m-blot-respondent').value = '';
  document.getElementById('m-blot-location').value = '';
  document.getElementById('m-blot-narrative').value = '';
  document.getElementById('m-blot-status').value = 'Under Investigation';
  document.getElementById('modal-blotter-title').textContent = 'New Blotter Record';
  openModal('modal-add-blotter');
}
function openEditBlotterModal(id) {
  const b = blotterRecords.find(r=>r.id==id);
  if(!b) return;
  document.getElementById('m-blot-id').value = id;
  document.getElementById('m-blot-type').value = b.type;
  document.getElementById('m-blot-datetime').value = b.datetime.replace(' ', 'T').substring(0, 16);
  document.getElementById('m-blot-complainant').value = b.complainant;
  document.getElementById('m-blot-respondent').value = b.respondent;
  document.getElementById('m-blot-location').value = b.location;
  document.getElementById('m-blot-narrative').value = b.narrative || '';
  document.getElementById('m-blot-status').value = b.status;
  document.getElementById('modal-blotter-title').textContent = 'Edit Blotter Record';
  openModal('modal-add-blotter');
}
function saveBlotter() {
  const id = document.getElementById('m-blot-id').value;
  const payload = {
    type: document.getElementById('m-blot-type').value,
    datetime: document.getElementById('m-blot-datetime').value.replace('T', ' '),
    complainant: document.getElementById('m-blot-complainant').value,
    respondent: document.getElementById('m-blot-respondent').value,
    location: document.getElementById('m-blot-location').value,
    narrative: document.getElementById('m-blot-narrative').value,
    status: document.getElementById('m-blot-status').value
  };
  if (!payload.type || !payload.datetime || !payload.complainant) { showToast('Required fields missing', 'error'); return; }
  
  if (id) {
    payload.blotter_id = id;
    fetch('api/blotter/update.php', { method:'PUT', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) })
      .then(r=>r.json()).then(d=>{ if(d.success){showToast('Blotter updated!','success');fetchBlotter();syncDashboardStats();closeAllModals();}else showToast(d.message,'error');});
  } else {
    fetch('api/blotter/create.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) })
      .then(r=>r.json()).then(d=>{ if(d.success){showToast('Blotter filed!','success');fetchBlotter();syncDashboardStats();closeAllModals();}else showToast(d.message,'error');});
  }
}
function deleteResident(id) {
  if(!confirm('Are you sure you want to delete this resident?')) return;
  fetch('api/residents/delete.php',{method:'DELETE',headers:{'Content-Type':'application/json'},body:JSON.stringify({resident_id:id})})
    .then(r=>r.json()).then(d=>{if(d.success){showToast('Resident deleted','success');closePanel();fetchResidents();syncDashboardStats();}else showToast(d.message,'error');});
}

/* --- SAVE CLEARANCE --- */
function openAddClearanceModal() {
  document.getElementById('m-clr-id').value = '';
  document.getElementById('m-clr-name').value = '';
  document.getElementById('m-clr-resident-id').value = '';
  document.getElementById('m-clr-type').value = 'Barangay Clearance';
  document.getElementById('m-clr-purpose').value = '';
  document.getElementById('m-clr-date').value = new Date().toISOString().split('T')[0];
  document.getElementById('m-clr-fee').value = '50';

  document.getElementById('modal-clearance-title').textContent = 'Record Issuance';
  document.getElementById('btn-save-clearance').onclick = saveClearance;
  openModal('modal-add-clearance');
}
function saveClearance() {
  const payload = {
    requestor: document.getElementById('m-clr-name').value,
    resident_id: document.getElementById('m-clr-resident-id').value,
    type: document.getElementById('m-clr-type').value,
    purpose: document.getElementById('m-clr-purpose').value,
    date: document.getElementById('m-clr-date').value,
    fee: document.getElementById('m-clr-fee').value,
  };
  if(!payload.requestor||!payload.type||!payload.purpose){showToast('Required fields missing','error');return;}
  const id = document.getElementById('m-clr-id').value;
  if (id) {
    payload.clearance_id = id;
    fetch('api/clearance/update.php',{method:'PUT',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)})
      .then(r=>r.json()).then(d=>{if(d.success){showToast('Updated!','success');fetchClearance();syncDashboardStats();closeAllModals();}else showToast(d.message,'error');});
  } else {
    fetch('api/clearance/create.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)})
      .then(r=>r.json()).then(d=>{if(d.success){showToast('Issuance recorded!','success');fetchClearance();syncDashboardStats();closeAllModals();}else showToast(d.message,'error');});
  }
}
function openEditClearance(id) {
  const c = clearanceRecords.find(r=>r.id==id);
  if(!c) return;
  document.getElementById('m-clr-id').value = id;
  document.getElementById('m-clr-name').value = c.requestor||'';
  document.getElementById('m-clr-type').value = c.type||'';
  document.getElementById('m-clr-purpose').value = c.purpose||'';
  document.getElementById('m-clr-date').value = c.date||'';
  document.getElementById('m-clr-fee').value = c.fee||'50';

  document.getElementById('modal-clearance-title').textContent = 'Edit Issuance';
  document.getElementById('btn-save-clearance').onclick = saveClearance;
  openModal('modal-add-clearance');
}
function deleteClearance(id) {
  if(!confirm('Are you sure you want to delete this record?')) return;
  fetch('api/clearance/delete.php',{method:'DELETE',headers:{'Content-Type':'application/json'},body:JSON.stringify({clearance_id:id})})
    .then(r=>r.json()).then(d=>{if(d.success){showToast('Deleted','success');fetchClearance();syncDashboardStats();}else showToast(d.message,'error');});
}
function searchClearanceRequestor() {
  const q = document.getElementById('m-clr-name').value.toLowerCase();
  const container = document.getElementById('clr-requestor-results');
  if(q.length<2){container.style.display='none';return;}
  const res = residents.filter(r=>r.name.toLowerCase().includes(q)).slice(0,5);
  container.innerHTML = res.map(r=>`<div style="padding:8px 12px;cursor:pointer;font-size:13px;border-bottom:1px solid #eee;" onmouseover="this.style.background='#f0f4ff'" onmouseout="this.style.background=''" onclick="selectClearanceRequestor('${r.id}','${r.name}')">${r.name}</div>`).join('');
  container.style.display = res.length ? 'block' : 'none';
}
function selectClearanceRequestor(id,name) {
  document.getElementById('m-clr-name').value = name;
  document.getElementById('m-clr-resident-id').value = id;
  document.getElementById('clr-requestor-results').style.display = 'none';
}

/* --- SAVE EMERGENCY --- */
function openAddEmergencyModal() {
  document.getElementById('m-emg-id').value = '';
  document.getElementById('m-emg-type').value = 'Fire';
  document.getElementById('m-emg-datetime').value = new Date().toISOString().substring(0, 16);
  document.getElementById('m-emg-location').value = '';
  document.getElementById('m-emg-desc').value = '';
  document.getElementById('m-emg-responders').value = '';
  document.getElementById('m-emg-status').value = 'Ongoing';
  document.getElementById('m-emg-action').value = '';
  document.getElementById('modal-emg-title').textContent = 'Log Emergency Incident';
  openModal('modal-add-emergency');
}
function editEmergency(id) {
  const e = emergencyRecords.find(r=>r.id==id);
  if(!e) return;
  document.getElementById('m-emg-id').value = id;
  document.getElementById('m-emg-type').value = e.type;
  document.getElementById('m-emg-datetime').value = e.datetime.replace(' ', 'T').substring(0, 16);
  document.getElementById('m-emg-location').value = e.location;
  document.getElementById('m-emg-desc').value = e.description || '';
  document.getElementById('m-emg-responders').value = e.responders || '';
  document.getElementById('m-emg-status').value = e.status;
  document.getElementById('m-emg-action').value = e.action || '';
  document.getElementById('modal-emg-title').textContent = 'Edit Emergency Incident';
  openModal('modal-add-emergency');
}
function saveEmergency() {
  const id = document.getElementById('m-emg-id').value;
  const payload = {
    type: document.getElementById('m-emg-type').value,
    datetime: document.getElementById('m-emg-datetime').value,
    location: document.getElementById('m-emg-location').value,
    description: document.getElementById('m-emg-desc').value,
    responders: document.getElementById('m-emg-responders').value,
    status: document.getElementById('m-emg-status').value,
    action: document.getElementById('m-emg-action').value
  };
  if(!payload.type||!payload.location){showToast('Required fields missing','error');return;}
  
  if (id) {
    payload.emergency_id = id;
    fetch('api/emergency/update.php',{method:'PUT',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)})
      .then(r=>r.json()).then(d=>{if(d.success){showToast('Emergency updated!','success');fetchEmergency();syncDashboardStats();closeAllModals();}else showToast(d.message,'error');});
  } else {
    fetch('api/emergency/create.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)})
      .then(r=>r.json()).then(d=>{if(d.success){showToast('Emergency logged!','success');fetchEmergency();syncDashboardStats();closeAllModals();}else showToast(d.message,'error');});
  }
}

/* --- SAVE CURFEW --- */
function openAddCurfewModal() {
  document.getElementById('m-crf-id').value = '';
  document.getElementById('m-crf-name').value = '';
  document.getElementById('m-crf-age').value = '';
  document.getElementById('m-crf-datetime').value = new Date().toISOString().substring(0, 16);
  document.getElementById('m-crf-location').value = '';
  document.getElementById('m-crf-action').value = '';
  document.getElementById('m-crf-guardian').value = 'N/A';
  document.getElementById('modal-crf-title').textContent = 'Log Curfew Violation';
  openModal('modal-add-curfew');
}
function editCurfew(id) {
  const c = curfewRecords.find(r=>r.id==id);
  if(!c) return;
  document.getElementById('m-crf-id').value = id;
  document.getElementById('m-crf-name').value = c.name;
  document.getElementById('m-crf-age').value = c.age;
  document.getElementById('m-crf-datetime').value = c.datetime.replace(' ', 'T').substring(0, 16);
  document.getElementById('m-crf-location').value = c.location || '';
  document.getElementById('m-crf-action').value = c.action || '';
  document.getElementById('m-crf-guardian').value = c.guardian || 'N/A';
  document.getElementById('modal-crf-title').textContent = 'Edit Curfew Violation';
  openModal('modal-add-curfew');
}
function saveCurfew() {
  const id = document.getElementById('m-crf-id').value;
  const payload = {
    name: document.getElementById('m-crf-name').value,
    age: document.getElementById('m-crf-age').value,
    datetime: document.getElementById('m-crf-datetime').value,
    location: document.getElementById('m-crf-location').value,
    action: document.getElementById('m-crf-action').value,
    guardian: document.getElementById('m-crf-guardian').value
  };
  if(!payload.name||!payload.datetime){showToast('Required fields missing','error');return;}
  
  if (id) {
    payload.curfew_id = id;
    fetch('api/curfew/update.php',{method:'PUT',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)})
      .then(r=>r.json()).then(d=>{if(d.success){showToast('Curfew updated!','success');fetchCurfew();syncDashboardStats();closeAllModals();}else showToast(d.message,'error');});
  } else {
    fetch('api/curfew/create.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)})
      .then(r=>r.json()).then(d=>{if(d.success){showToast('Curfew violation logged!','success');fetchCurfew();syncDashboardStats();closeAllModals();}else showToast(d.message,'error');});
  }
}

/* --- UI UTILITIES --- */
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('collapsed');
}
function toggleNotif() { showToast('No new notifications',''); }
function toggleUserMenu() {
  document.getElementById('user-dropdown').classList.toggle('hidden');
}
function globalSearch(q) {
  const container = document.getElementById('global-results');
  if(!q||q.length<2){container.classList.add('hidden');return;}
  const ql = q.toLowerCase();
  const res = residents.filter(r=>r.name.toLowerCase().includes(ql)).slice(0,5);
  container.innerHTML = res.map(r=>`<div style="padding:8px 12px;cursor:pointer;font-size:13px;" onclick="switchModule('residents');openEditResidentModal('${r.id}')">${r.name} — ${r.purok}</div>`).join('');
  container.classList.remove('hidden');
}
function switchTab(tabId, btn) {
  const parent = btn.closest('.module');
  parent.querySelectorAll('.tab-content').forEach(t=>t.classList.remove('active'));
  parent.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
  document.getElementById(tabId).classList.add('active');
  btn.classList.add('active');
}
function handleReportTypeChange() {
  const type = document.getElementById('rpt-type').value;
  const incContainer = document.getElementById('rpt-incident-container');
  if(type === 'Blotter Summary Report' || type === 'Emergency Incidents Report') {
    incContainer.style.display = 'block';
  } else {
    incContainer.style.display = 'none';
  }
  updateExportLinks();
}

function searchParent() {
  const q = document.getElementById('m-res-parent-name').value.toLowerCase();
  const container = document.getElementById('parent-search-results');
  if(q.length<2){container.style.display='none';return;}
  const res = residents.filter(r=>r.name.toLowerCase().includes(q)).slice(0,5);
  container.innerHTML = res.map(r=>`<div style="padding:8px 12px;cursor:pointer;font-size:13px;border-bottom:1px solid #eee;" onclick="selectParent('${r.id}','${r.name}')">${r.name}</div>`).join('');
  container.style.display = res.length?'block':'none';
}
function selectParent(id,name){document.getElementById('m-res-parent-id').value=id;document.getElementById('m-res-parent-name').value=name;document.getElementById('parent-search-results').style.display='none';}
function searchPartner() {
  const q = document.getElementById('m-res-partner-name').value.toLowerCase();
  const container = document.getElementById('partner-search-results');
  if(q.length<2){container.style.display='none';return;}
  const res = residents.filter(r=>r.name.toLowerCase().includes(q)).slice(0,5);
  container.innerHTML = res.map(r=>`<div style="padding:8px 12px;cursor:pointer;font-size:13px;border-bottom:1px solid #eee;" onclick="selectPartner('${r.id}','${r.name}')">${r.name}</div>`).join('');
  container.style.display = res.length?'block':'none';
}
function selectPartner(id,name){document.getElementById('m-res-partner-id').value=id;document.getElementById('m-res-partner-name').value=name;document.getElementById('partner-search-results').style.display='none';}
function filterClearance() {
  const q = document.getElementById('clearance-search')?.value||'';
  const type = document.getElementById('clear-filter-type')?.value||'';
  const filtered = clearanceRecords.filter(c => {
    const matchQ = !q || c.requestor?.toLowerCase().includes(q.toLowerCase());
    const matchT = !type || c.type === type;
    return matchQ && matchT;
  });
  const tb = document.getElementById('clearance-tbody');
  if(!tb) return;
  tb.innerHTML = filtered.map(c => `<tr>
    <td>${c.id}</td><td>${c.requestor}</td><td>${c.type}</td><td>${c.purpose||'-'}</td><td>${c.date}</td>
    <td>₱${parseFloat(c.fee||0).toFixed(2)}</td>
    <td><div class="tbl-actions">
      <button class="tbl-btn" onclick="openEditClearance('${c.id}')" title="Edit">${iconEdit()}</button>
      <button class="tbl-btn" onclick="deleteClearance('${c.id}')" title="Delete">${iconDelete()}</button>
    </div></td></tr>`).join('');
}
function filterEmergency() {}
function filterCurfew() {}
