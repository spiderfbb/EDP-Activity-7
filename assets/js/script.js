/* ═══════════════════════════════════════════════════════════════
   BISMS – script.js — All Interactions, Data, and Logic
═══════════════════════════════════════════════════════════════ */

'use strict';

let residents = [];
let officials = [];
let blotterRecords = [];
let clearanceRecords = [];
let emergencyRecords = [];
let curfewRecords = [];
let incidentsChartInstance = null;

// New modern system variables
let systemUsers = [];
let systemRoles = [];
let auditLogs = [];
let householdRecords = [];

async function logSystemAction(actionType, tableName, recordId, description) {
  try {
    const payload = {
      action_type: actionType,
      table_name: tableName,
      record_id: parseInt(recordId, 10) || 0,
      description: description
    };
    await fetch('api/system/log_action.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
  } catch (e) {
    console.error('Failed to log action:', e);
  }
}

const monthlyData = [
  { m: 'Jan', a: 12, b: 5 }, { m: 'Feb', a: 9, b: 4 }, { m: 'Mar', a: 15, b: 7 },
  { m: 'Apr', a: 18, b: 6 }, { m: 'May', a: 14, b: 5 }, { m: 'Jun', a: 20, b: 9 },
  { m: 'Jul', a: 17, b: 8 }, { m: 'Aug', a: 22, b: 10 }, { m: 'Sep', a: 19, b: 7 },
  { m: 'Oct', a: 25, b: 11 }, { m: 'Nov', a: 16, b: 6 }, { m: 'Dec', a: 23, b: 12 }
];

document.addEventListener('DOMContentLoaded', () => {
  updateTopbarDate();
  fetchAllData();
  setInterval(updateTopbarDate, 1000);

  const today = new Date();
  const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
  const fmt = d => d.toISOString().split('T')[0];
  if (document.getElementById('rpt-from')) document.getElementById('rpt-from').value = fmt(firstDay);
  if (document.getElementById('rpt-to')) document.getElementById('rpt-to').value = fmt(today);

  // Search input listeners
  document.getElementById('resident-search')?.addEventListener('input', filterResidents);
  document.getElementById('blotter-search')?.addEventListener('input', filterBlotter);

  // Custom search listeners
  document.getElementById('officials-search')?.addEventListener('input', (e) => {
    const q = e.target.value.toLowerCase();
    const filtered = officials.filter(o => 
      o.full_name.toLowerCase().includes(q) || 
      o.position.toLowerCase().includes(q) ||
      (o.contact_number && o.contact_number.includes(q))
    );
    renderOfficials(filtered);
  });
  
  document.getElementById('households-search')?.addEventListener('input', (e) => {
    const q = e.target.value.toLowerCase();
    const filtered = householdRecords.filter(h => 
      h.household_code.toLowerCase().includes(q) || 
      (h.household_head && h.household_head.toLowerCase().includes(q)) || 
      (h.street_address && h.street_address.toLowerCase().includes(q)) ||
      (h.purok && h.purok.toLowerCase().includes(q))
    );
    renderHouseholds(filtered);
  });
  
  document.getElementById('users-search')?.addEventListener('input', (e) => {
    const q = e.target.value.toLowerCase();
    const filtered = systemUsers.filter(u => 
      `${u.first_name} ${u.last_name}`.toLowerCase().includes(q) || 
      u.email.toLowerCase().includes(q) || 
      u.role_name.toLowerCase().includes(q)
    );
    renderSystemUsers(filtered);
  });
  
  document.getElementById('audit-search')?.addEventListener('input', (e) => {
    const q = e.target.value.toLowerCase();
    const filtered = auditLogs.filter(log => 
      log.table_name.toLowerCase().includes(q) || 
      log.action_type.toLowerCase().includes(q) || 
      (log.description && log.description.toLowerCase().includes(q)) ||
      (log.changed_by_name && log.changed_by_name.toLowerCase().includes(q)) ||
      (log.ip_address && log.ip_address.includes(q))
    );
    renderAuditLogs(filtered);
  });

  // Global click event to dismiss document action dropdowns
  document.addEventListener('click', () => {
    document.querySelectorAll('.row-dropdown-menu').forEach(el => {
      el.style.display = 'none';
    });
  });
});

async function fetchAllData() {
  try { await fetchResidents(); } catch(e) { console.error("Residents load failed", e); }
  try { await fetchOfficials(); } catch(e) { console.error("Officials load failed", e); }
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
    populateResidentsDatalist();
  }
}

async function fetchOfficials() {
  try {
    const res = await fetch('api/officials/read.php');
    const data = await res.json();
    if (data.success) {
      officials = data.data.officials;
      populateOfficialsDatalist();
      populateOfficialsSelect();
      renderOfficials();
    }
  } catch (e) {
    console.error("Officials fetch failed", e);
  }
}

function populateResidentsDatalist() {
  const dl = document.getElementById('residents-datalist');
  if (!dl) return;
  dl.innerHTML = residents.map(r => `<option value="${r.name} (ID: ${r.id})"></option>`).join('');
}

function populateOfficialsDatalist() {
  const dl = document.getElementById('officials-datalist');
  if (!dl) return;
  dl.innerHTML = officials.map(o => `<option value="${o.full_name} (${o.position})"></option>`).join('');
}

function populateOfficialsSelect() {
  const sel = document.getElementById('m-blot-officer');
  if (!sel) return;
  sel.innerHTML = '<option value="">-- Select Officer --</option>' + 
    officials.map(o => `<option value="${o.official_id}">${o.full_name} (${o.position})</option>`).join('');
}

function getResidentIdFromInput(val) {
  if (!val) return null;
  const matched = residents.find(r => `${r.name} (ID: ${r.id})` === val.trim());
  if (matched) return matched.db_id;
  const match = val.match(/\(ID:\s*([A-Za-z0-9\-]+)\)/i);
  if (match) {
    const found = residents.find(r => r.id.toLowerCase() === match[1].trim().toLowerCase());
    if (found) return found.db_id;
  }
  return null;
}

function getOfficialIdFromInput(val) {
  if (!val) return null;
  const matched = officials.find(o => `${o.full_name} (${o.position})` === val.trim());
  if (matched) return matched.official_id;
  const match = val.match(/\((\d+)\)/);
  return match ? parseInt(match[1]) : null;
}

async function fetchBlotter() {
  const res = await fetch('api/blotter/read.php');
  const data = await res.json();
  if (data.success) { 
    blotterRecords = data.data.blotterRecords; 
    renderBlotter(); 
    renderDashboardRecents();
    renderBarChart();
    renderDonutChart();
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
    renderBarChart();
  }
}
async function fetchCurfew() {
  const res = await fetch('api/curfew/read.php');
  const data = await res.json();
  if (data.success) { 
    curfewRecords = data.data.curfewRecords || []; 
    renderCurfew(); 
    renderBarChart();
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
      renderDonutChart();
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
      
      fetchAllData();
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
  
  // Sync toolbar count badge dynamically
  if (typeof BarangayHubToolbar !== 'undefined') {
    BarangayHubToolbar.updateCount('residents', list.length);
  } else {
    const cnt = document.getElementById('resident-count');
    if (cnt) cnt.textContent = list.length + ' residents';
  }

  tbody.innerHTML = list.map(r => `
    <tr>
      <td><input type="checkbox" class="row-select" data-id="${r.id}" /></td>
      <td><strong>${r.name}</strong></td>
      <td>${calcAge(r.dob)}</td>
      <td>${r.sex}</td>
      <td>${r.purok}</td>
      <td>${r.civil}</td>
      <td>${r.contact || '-'}</td>
      <td>${statusBadge(r.status)}</td>
      <td><div class="tbl-actions" style="overflow: visible;">
        <button class="tbl-btn" onclick="showResidentPanel('${r.id}')" title="View Details">${iconEye()}</button>
        <button class="tbl-btn" onclick="openEditResidentModal('${r.id}')" title="Edit">${iconEdit()}</button>
        
        <div class="dropdown-actions-wrapper" style="position: relative; display: inline-block;">
          <button class="tbl-btn btn-issue-doc" onclick="toggleRowDocumentDropdown(event, '${r.id}')" title="Issue Clearance/Certificate">
            <svg viewBox="0 0 24 24" width="16" height="16"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z" fill="currentColor"/></svg>
          </button>
          <div id="dropdown-doc-${r.id}" class="row-dropdown-menu" style="display: none; position: absolute; right: 0; top: 100%; background: white; border: 1px solid var(--gray-200); border-radius: var(--radius); box-shadow: var(--shadow-lg); z-index: 100; min-width: 180px; overflow: hidden; text-align: left;">
            <a href="#" style="display: block; padding: 10px 14px; font-size: 12px; color: var(--gray-700); text-decoration: none; border-bottom: 1px solid var(--gray-50); transition: var(--transition);" onclick="event.preventDefault(); event.stopPropagation(); issueClearanceForResident('${r.name.replace(/'/g, "\\'")}', '${r.db_id}', 'Barangay Clearance')">Barangay Clearance</a>
            <a href="#" style="display: block; padding: 10px 14px; font-size: 12px; color: var(--gray-700); text-decoration: none; border-bottom: 1px solid var(--gray-50); transition: var(--transition);" onclick="event.preventDefault(); event.stopPropagation(); issueClearanceForResident('${r.name.replace(/'/g, "\\'")}', '${r.db_id}', 'Certificate of Indigency')">Certificate of Indigency</a>
            <a href="#" style="display: block; padding: 10px 14px; font-size: 12px; color: var(--gray-700); text-decoration: none; border-bottom: 1px solid var(--gray-50); transition: var(--transition);" onclick="event.preventDefault(); event.stopPropagation(); issueClearanceForResident('${r.name.replace(/'/g, "\\'")}', '${r.db_id}', 'Certificate of Residency')">Certificate of Residency</a>
            <a href="#" style="display: block; padding: 10px 14px; font-size: 12px; color: var(--gray-700); text-decoration: none; transition: var(--transition);" onclick="event.preventDefault(); event.stopPropagation(); issueClearanceForResident('${r.name.replace(/'/g, "\\'")}', '${r.db_id}', 'Good Moral Certificate')">Good Moral Certificate</a>
          </div>
        </div>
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
    household_id: document.getElementById('m-res-hhid').value.trim(), resident_status: document.getElementById('m-res-status').value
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
  logSystemAction('VIEW', 'residents', id, `Viewed resident details: ${r.name}`);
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
function renderBlotter(data) {
  const list = data || blotterRecords;
  const tb = document.getElementById('blotter-tbody');
  if (!tb) return;
  
  if (typeof BarangayHubToolbar !== 'undefined') {
    BarangayHubToolbar.updateCount('blotter', list.length);
  } else {
    const cnt = document.getElementById('blotter-count');
    if (cnt) cnt.textContent = list.length + ' records';
  }

  tb.innerHTML = list.map(b => `
    <tr>
      <td><input type="checkbox" class="row-select" data-id="${b.id}" /></td>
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
function switchModule(n, e) {
  let moduleName = n;
  if (n === 'households' || n === 'officials') {
    moduleName = 'residents';
  }

  logSystemAction('VIEW', 'modules', 0, `Accessed module: ${n}`);

  document.querySelectorAll('.module').forEach(m => m.classList.remove('active'));
  document.querySelectorAll('.nav-item').forEach(i => i.classList.remove('active'));
  
  const targetModule = document.getElementById('module-' + moduleName);
  if (targetModule) targetModule.classList.add('active');
  
  let navItem = e;
  if (!navItem) {
    navItem = document.querySelector(`.nav-item[data-module="${n}"]`);
  }
  if (navItem) navItem.classList.add('active');
  
  let breadcrumbText = n;
  if (n === 'residents') breadcrumbText = 'Residents List';
  else if (n === 'households') breadcrumbText = 'Household Units';
  else if (n === 'officials') breadcrumbText = 'Barangay Officials';
  document.getElementById('breadcrumb-current').textContent = breadcrumbText;
  
  closePanel();
  closeHouseholdPanel();

  // Dynamically trigger data fetchers and renderers based on the active module
  if (n === 'reports') {
    renderBarChart();
    renderDonutChart();
  } else if (n === 'users') {
    fetchSystemUsers();
  } else if (n === 'roles') {
    fetchRoles();
  } else if (n === 'audit') {
    fetchAuditLogs();
  } else if (n === 'residents' || n === 'households' || n === 'officials') {
    switchResidentsTab(n);
  }
}

// Interactive sub-tab switcher for Residents module
function switchResidentsTab(tabName) {
  document.querySelectorAll('.sub-tab-btn').forEach(btn => btn.classList.remove('active'));
  const activeBtn = document.getElementById(`btn-tab-${tabName}`);
  if (activeBtn) activeBtn.classList.add('active');

  logSystemAction('VIEW', 'modules', 0, `Accessed residents sub-tab: ${tabName}`);

  document.querySelectorAll('#module-residents .tab-content').forEach(content => {
    content.style.display = 'none';
  });
  const activeContent = document.getElementById(`tab-${tabName}-content`);
  if (activeContent) {
    activeContent.style.display = 'block';
  }

  if (tabName === 'residents') {
    fetchResidents();
  } else if (tabName === 'officials') {
    fetchOfficials();
  } else if (tabName === 'households') {
    fetchHouseholds();
  }
}

// Toggles document quick action dropdowns in the residents list
function toggleRowDocumentDropdown(event, residentId) {
  event.stopPropagation();
  document.querySelectorAll('.row-dropdown-menu').forEach(el => {
    if (el.id !== `dropdown-doc-${residentId}`) {
      el.style.display = 'none';
    }
  });
  const dropdown = document.getElementById(`dropdown-doc-${residentId}`);
  if (dropdown) {
    dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
  }
}

// Prefills and triggers clearance modal for specific resident and certificate type
function issueClearanceForResident(residentName, residentDbId, docType) {
  document.getElementById('m-clr-id').value = '';
  document.getElementById('m-clr-name').value = residentName;
  document.getElementById('m-clr-resident-id').value = residentDbId;
  document.getElementById('m-clr-type').value = docType || 'Barangay Clearance';
  document.getElementById('m-clr-purpose').value = '';
  document.getElementById('m-clr-date').value = new Date().toISOString().split('T')[0];
  
  let fee = '50';
  if (docType === 'Certificate of Indigency') {
    fee = '0';
  } else if (docType === 'Good Moral Certificate') {
    fee = '75';
  } else if (docType === 'Certificate of Residency') {
    fee = '50';
  }
  document.getElementById('m-clr-fee').value = fee;

  document.getElementById('modal-clearance-title').textContent = 'Record Issuance';
  document.getElementById('btn-save-clearance').onclick = saveClearance;
  openModal('modal-add-clearance');
}

// System settings & module data fetchers/renderers
function renderOfficials(data) {
  const list = data || officials;
  const tbody = document.getElementById('officials-tbody');
  if (!tbody) return;

  const cnt = document.getElementById('toolbar-count-officials');
  if (cnt) cnt.textContent = list.length + ' officials';

  tbody.innerHTML = list.map(o => `
    <tr>
      <td><strong>${o.official_id}</strong></td>
      <td><strong>${o.full_name}</strong></td>
      <td>${o.position}</td>
      <td>${o.contact_number || '-'}</td>
      <td>${statusBadge(o.status)}</td>
      <td>
        <div class="tbl-actions">
          <button class="tbl-btn" onclick="openEditOfficial(${o.official_id})" title="Edit">${iconEdit()}</button>
          <button class="tbl-btn" onclick="deleteOfficial(${o.official_id})" title="Delete">${iconDelete()}</button>
        </div>
      </td>
    </tr>`).join('');
}

async function fetchHouseholds() {
  try {
    const res = await fetch('api/residents/households.php');
    const data = await res.json();
    if (data.success) {
      householdRecords = data.data.households;
      renderHouseholds();
    }
  } catch (e) {
    console.error("Households fetch failed", e);
  }
}

function renderHouseholds(data) {
  const list = data || householdRecords;
  const tbody = document.getElementById('households-tbody');
  if (!tbody) return;

  const cnt = document.getElementById('toolbar-count-households');
  if (cnt) cnt.textContent = list.length + ' households';

  tbody.innerHTML = list.map(h => `
    <tr>
      <td><strong>${h.household_code}</strong></td>
      <td><span class="badge badge-blue" style="font-weight:600;">${h.member_count} members</span></td>
      <td>
        <button class="tbl-btn" onclick="showHouseholdPanel(${h.household_id})" title="View Household">${iconEye()}</button>
      </td>
    </tr>`).join('');
}

async function showHouseholdPanel(id) {
  const h = householdRecords.find(item => item.household_id == id);
  if (!h) return;
  
  logSystemAction('VIEW', 'households', id, `Viewed household members details: ${h.household_code}`);
  
  const codeEl = document.getElementById('modal-hh-code');
  if (codeEl) codeEl.textContent = h.household_code;

  const listEl = document.getElementById('modal-hh-members-list');
  if (listEl) {
    listEl.innerHTML = `<div style="color:var(--gray-400); font-size:13px; font-style:italic;">Loading members...</div>`;
  }

  openModal('modal-household-members');

  try {
    const res = await fetch(`api/residents/household_members.php?household_id=${id}`);
    const data = await res.json();
    if (data.success && listEl) {
      if (data.data.members && data.data.members.length > 0) {
        listEl.innerHTML = data.data.members.map(m => `
          <div style="display:flex; justify-content:space-between; align-items:center; padding: 8px 12px; background:#f8fafc; border-radius:8px; border:1px solid #e2e8f0;">
            <a href="#" onclick="event.preventDefault(); closeAllModals(); showResidentPanel('${m.id}');" style="font-size:13px; font-weight:600; color:#f59e0b; text-decoration:none; display:flex; align-items:center; gap:6px;">
              <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" style="flex-shrink:0;"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
              ${m.name}
            </a>
            <span style="font-size:11px; color:#64748b; font-weight:500;">${m.id}</span>
          </div>
        `).join('');
      } else {
        listEl.innerHTML = `<div style="color:var(--gray-400); font-size:13px; font-style:italic;">No members in this household.</div>`;
      }
    } else if (listEl) {
      listEl.innerHTML = `<div style="color:var(--danger); font-size:13px; font-style:italic;">Error loading members: ${data.message}</div>`;
    }
  } catch (err) {
    console.error(err);
    if (listEl) {
      listEl.innerHTML = `<div style="color:var(--danger); font-size:13px; font-style:italic;">Failed to load members.</div>`;
    }
  }
}

function closeHouseholdPanel() {
  closeAllModals();
}

function filterHouseholds() {
  const q = document.getElementById('households-search')?.value || '';
  const filtered = householdRecords.filter(h => {
    return !q || 
      (h.household_code && h.household_code.toLowerCase().includes(q.toLowerCase())) ||
      (h.purok && h.purok.toLowerCase().includes(q.toLowerCase()));
  });
  const sortVal = document.getElementById('households-sort')?.value || 'code';
  sortHouseholds(sortVal, filtered);
}

function sortHouseholds(sortVal, data) {
  let list = data || [...householdRecords];
  if (sortVal === 'code') {
    list.sort((a, b) => (a.household_code || '').localeCompare(b.household_code || ''));
  } else if (sortVal === 'members') {
    list.sort((a, b) => (b.member_count || 0) - (a.member_count || 0));
  }
  renderHouseholds(list);
}

async function fetchSystemUsers() {
  try {
    const res = await fetch('api/users/list.php');
    const data = await res.json();
    if (data.success) {
      systemUsers = data.data.users;
      
      // Populate performer user filter in Audit Logs
      const auditUserFilter = document.getElementById('audit-filter-user');
      if (auditUserFilter) {
        const curVal = auditUserFilter.value;
        auditUserFilter.innerHTML = '<option value="">All Performer Users</option>' +
          systemUsers.map(u => `<option value="${u.user_id}">${u.first_name} ${u.last_name}</option>`).join('');
        auditUserFilter.value = curVal;
      }
      
      applyUsersFilterAndSort();
    }
  } catch (e) {
    console.error("Users fetch failed", e);
  }
}

function renderSystemUsers(data) {
  const list = data || systemUsers;
  const tbody = document.getElementById('users-tbody');
  if (!tbody) return;

  const cnt = document.getElementById('toolbar-count-users');
  if (cnt) cnt.textContent = list.length + ' users';

  tbody.innerHTML = list.map(u => {
    const initials = ((u.first_name || 'A')[0] + (u.last_name || 'U')[0]).toUpperCase();
    const statusCls = u.account_status === 'Active' ? 'badge-active' :
                      u.account_status === 'Inactive' ? 'badge-inactive' :
                      u.account_status === 'Suspended' ? 'badge-suspended' : 'badge-pending';
    
    return `
      <tr>
        <td>
          <div class="user-avatar-row">
            <div class="user-avatar-circle">${initials}</div>
          </div>
        </td>
        <td><strong>${u.first_name} ${u.last_name}</strong></td>
        <td>${u.email}</td>
        <td><span class="badge badge-purple" style="font-weight:600;">${u.role_name}</span></td>
        <td><span class="badge ${statusCls}" style="font-weight:600;">${u.account_status}</span></td>
        <td><span style="font-size:12px; color:var(--gray-600);">${u.last_login || 'Never'}</span></td>
        <td><span style="font-size:12px; color:var(--gray-600);">${u.created_at.split(' ')[0]}</span></td>
        <td>
          <div class="tbl-actions" style="justify-content: flex-end;">
            <button class="tbl-btn btn-view" onclick="openUserProfilePanel(${u.user_id})" title="View Profile Info">${iconEye()}</button>
            <button class="tbl-btn btn-edit" onclick="openEditUser(${u.user_id})" title="Edit Account Details">${iconEdit()}</button>
            <button class="tbl-btn btn-disable" onclick="quickActionToggleStatus(${u.user_id}, '${u.account_status}')" title="Disable/Enable Account" style="color:var(--orange-500);"><svg viewBox="0 0 24 24" width="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg></button>
            <button class="tbl-btn btn-reset" onclick="quickActionResetPassword(${u.user_id})" title="Quick Password Reset" style="color:var(--indigo-500);"><svg viewBox="0 0 24 24" width="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/></svg></button>
            <button class="tbl-btn btn-delete" onclick="deleteUserAccount(${u.user_id})" title="Permanently Delete Account">${iconDelete()}</button>
          </div>
        </td>
      </tr>`;
  }).join('');
}

let currentUsersSearch = "";
let currentUsersRole = "";
let currentUsersStatus = "";
let currentUsersSort = "newest";

function filterSystemUsers() {
  const searchEl = document.getElementById('users-search');
  const roleEl = document.getElementById('users-filter-role');
  const statusEl = document.getElementById('users-filter-status');
  
  currentUsersSearch = searchEl ? searchEl.value.toLowerCase() : "";
  currentUsersRole = roleEl ? roleEl.value : "";
  currentUsersStatus = statusEl ? statusEl.value : "";
  
  applyUsersFilterAndSort();
}

function sortSystemUsers(sortVal) {
  currentUsersSort = sortVal;
  applyUsersFilterAndSort();
}

function applyUsersFilterAndSort() {
  let list = [...systemUsers];
  
  // Apply Search
  if (currentUsersSearch) {
    list = list.filter(u => 
      `${u.first_name} ${u.last_name}`.toLowerCase().includes(currentUsersSearch) ||
      u.email.toLowerCase().includes(currentUsersSearch) ||
      u.role_name.toLowerCase().includes(currentUsersSearch)
    );
  }
  
  // Apply Role Filter
  if (currentUsersRole) {
    list = list.filter(u => parseInt(u.role_id) === parseInt(currentUsersRole));
  }
  
  // Apply Status Filter
  if (currentUsersStatus) {
    list = list.filter(u => u.account_status === currentUsersStatus);
  }
  
  // Apply Sort
  if (currentUsersSort === 'newest') {
    list.sort((a, b) => b.user_id - a.user_id);
  } else if (currentUsersSort === 'oldest') {
    list.sort((a, b) => a.user_id - b.user_id);
  } else if (currentUsersSort === 'alpha') {
    list.sort((a, b) => `${a.first_name} ${a.last_name}`.localeCompare(`${b.first_name} ${b.last_name}`));
  } else if (currentUsersSort === 'recently_active') {
    list.sort((a, b) => new Date(b.last_login || 0) - new Date(a.last_login || 0));
  }
  
  renderSystemUsers(list);
}

async function fetchRoles() {
  try {
    const res = await fetch('api/system/roles.php');
    const data = await res.json();
    if (data.success) {
      systemRoles = data.data.roles;
      renderRoles();
    }
  } catch (e) {
    console.error("Roles fetch failed", e);
  }
}

let selectedRoleIdForMatrix = 1; // Default to Barangay Admin

function renderRoles(data) {
  const list = data || systemRoles;
  const tbody = document.getElementById('roles-tbody');
  if (!tbody) return;

  const cnt = document.getElementById('toolbar-count-roles');
  if (cnt) cnt.textContent = list.length + ' roles';

  tbody.innerHTML = list.map(role => {
    const userCount = getUserCountForRole(role.role_id);
    const accessLevel = parseInt(role.role_id) === 1 ? 'Administrator' : 'Staff';
    const statusLabel = 'Active';
    const isSelected = selectedRoleIdForMatrix === parseInt(role.role_id);
    const rowStyle = isSelected ? 'style="background: var(--primary-50); font-weight:600; border-left:4px solid var(--primary);"' : '';

    return `
      <tr ${rowStyle} onclick="selectRoleForMatrix(${role.role_id})" class="selectable-role-row">
        <td><strong>${role.role_name}</strong></td>
        <td style="max-width:260px; font-size:12px; color:var(--gray-600);">${role.role_description || 'No description provided.'}</td>
        <td><span class="badge badge-blue" style="font-weight:600;">${userCount} Users</span></td>
        <td><span class="badge ${parseInt(role.role_id) === 1 ? 'badge-purple' : 'badge-orange'}" style="font-weight:600;">${accessLevel}</span></td>
        <td><span class="badge badge-active" style="font-weight:600;">${statusLabel}</span></td>
        <td style="text-align:right;">
          <div class="tbl-actions" style="justify-content: flex-end;">
            <button class="tbl-btn btn-view" onclick="event.stopPropagation(); selectRoleForMatrix(${role.role_id})" title="Configure Granular Matrix Permissions" style="background:var(--primary-light); color:var(--primary); padding:4px 8px; border-radius:6px; display:inline-flex; align-items:center; gap:4px; font-size:11px; font-weight:600;">
              <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
              Configure Matrix
            </button>
          </div>
        </td>
      </tr>`;
  }).join('');

  if (selectedRoleIdForMatrix) {
    loadPermissionMatrix(selectedRoleIdForMatrix);
  }
}

function getUserCountForRole(roleId) {
  return systemUsers.filter(u => parseInt(u.role_id) === parseInt(roleId)).length;
}

function selectRoleForMatrix(roleId) {
  selectedRoleIdForMatrix = parseInt(roleId);
  renderRoles();
}

const permissionModules = [
  { id: 'dashboard', label: 'Dashboard', group: 'MAIN' },
  { id: 'residents', label: 'Residents List', group: 'MAIN' },
  { id: 'officials', label: 'Barangay Officials', group: 'MAIN' },
  { id: 'households', label: 'Household Units', group: 'MAIN' },
  { id: 'incidents', label: 'Incident Reports', group: 'MAIN' },
  { id: 'curfew', label: 'Curfew Violations', group: 'MAIN' },
  { id: 'clearance', label: 'Document Issuance', group: 'MAIN' },
  { id: 'users', label: 'User Management', group: 'SYSTEM SETTINGS' },
  { id: 'roles', label: 'Roles & Permissions', group: 'SYSTEM SETTINGS' },
  { id: 'audit', label: 'Audit Logs', group: 'SYSTEM SETTINGS' }
];

const permissionActions = ['view', 'create', 'edit', 'delete', 'export', 'manage'];
let localPermissionsState = [];

function loadPermissionMatrix(roleId) {
  const role = systemRoles.find(r => parseInt(r.role_id) === parseInt(roleId));
  if (!role) return;

  const titleEl = document.getElementById('matrix-selected-role-title');
  if (titleEl) titleEl.innerHTML = `Granular Permissions Matrix: <span style="color:var(--primary); font-weight:700;">${role.role_name}</span>`;

  const footerEl = document.getElementById('matrix-footer-actions');
  if (footerEl) footerEl.style.display = 'block';

  let activePerms = [];
  if (role.permissions) {
    try {
      activePerms = typeof role.permissions === 'string' ? JSON.parse(role.permissions) : role.permissions;
    } catch (e) {
      activePerms = [];
    }
  }

  localPermissionsState = [...activePerms];

  const tbody = document.getElementById('matrix-tbody');
  if (!tbody) return;

  let html = "";
  const groups = ['MAIN', 'SYSTEM SETTINGS'];

  groups.forEach(grp => {
    html += `
      <tr style="background: var(--gray-50); font-weight:700;">
        <td colspan="7" style="padding: 10px 16px; font-size:11px; text-transform:uppercase; color:var(--gray-500); letter-spacing:0.05em; text-align:left;">${grp} MODULES</td>
      </tr>`;

    const grpMods = permissionModules.filter(m => m.group === grp);
    grpMods.forEach(m => {
      html += `<tr><td class="sticky-col" style="font-weight:600; color:var(--gray-800); text-align:left; padding: 12px 16px;">${m.label}</td>`;

      permissionActions.forEach(act => {
        const permKey = `${m.id}_${act}`;
        const isChecked = localPermissionsState.includes(permKey);

        html += `
          <td style="text-align:center; padding: 12px 6px;">
            <label class="switch">
              <input type="checkbox" 
                     data-perm-key="${permKey}" 
                     ${isChecked ? 'checked' : ''} 
                     onchange="onMatrixToggle(this)" />
              <span class="slider"></span>
            </label>
          </td>`;
      });

      html += `</tr>`;
    });
  });

  tbody.innerHTML = html;
}

function onMatrixToggle(el) {
  const permKey = el.getAttribute('data-perm-key');
  if (el.checked) {
    if (!localPermissionsState.includes(permKey)) {
      localPermissionsState.push(permKey);
    }
  } else {
    localPermissionsState = localPermissionsState.filter(k => k !== permKey);
  }
}

async function savePermissionsMatrix() {
  if (!selectedRoleIdForMatrix) return;
  
  try {
    const res = await fetch('api/system/update_role_permissions.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ role_id: selectedRoleIdForMatrix, permissions: localPermissionsState })
    });
    const data = await res.json();
    if (data.success) {
      showToast('Granular permissions saved successfully.', 'success');
      fetchRoles();
    } else {
      showToast(data.message || 'Failed to save permissions.', 'error');
    }
  } catch (e) {
    console.error("Save matrix failed", e);
    showToast('Failed to save permissions.', 'error');
  }
}

async function resetSystemPermissions() {
  if (!confirm('Are you sure you want to reset all role permissions to BarangayHub defaults?')) return;
  try {
    const adminPerms = [
      'dashboard_view', 'dashboard_create', 'dashboard_edit', 'dashboard_delete', 'dashboard_export', 'dashboard_manage',
      'residents_view', 'residents_create', 'residents_edit', 'residents_delete', 'residents_export', 'residents_manage',
      'officials_view', 'officials_create', 'officials_edit', 'officials_delete', 'officials_export', 'officials_manage',
      'households_view', 'households_create', 'households_edit', 'households_delete', 'households_export', 'households_manage',
      'incidents_view', 'incidents_create', 'incidents_edit', 'incidents_delete', 'incidents_export', 'incidents_manage',
      'curfew_view', 'curfew_create', 'curfew_edit', 'curfew_delete', 'curfew_export', 'curfew_manage',
      'clearance_view', 'clearance_create', 'clearance_edit', 'clearance_delete', 'clearance_export', 'clearance_manage',
      'users_view', 'users_create', 'users_edit', 'users_delete', 'users_export', 'users_manage',
      'roles_view', 'roles_create', 'roles_edit', 'roles_delete', 'roles_export', 'roles_manage',
      'audit_view', 'audit_create', 'audit_edit', 'audit_delete', 'audit_export', 'audit_manage'
    ];
    
    const secPerms = [
      'dashboard_view',
      'residents_view', 'residents_create', 'residents_edit', 'residents_export',
      'officials_view', 'officials_create', 'officials_edit',
      'households_view', 'households_create', 'households_edit',
      'incidents_view', 'incidents_create', 'incidents_edit', 'incidents_export',
      'curfew_view', 'curfew_create', 'curfew_edit',
      'clearance_view', 'clearance_create', 'clearance_edit', 'clearance_export'
    ];

    // Reset Barangay Admin
    await fetch('api/system/update_role_permissions.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ role_id: 1, permissions: adminPerms })
    });

    // Reset Barangay Secretary
    await fetch('api/system/update_role_permissions.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ role_id: 2, permissions: secPerms })
    });

    showToast('Role permissions reset to default values.', 'success');
    fetchRoles();
  } catch (e) {
    console.error("Reset permissions failed", e);
    showToast('Failed to reset system permissions.', 'error');
  }
}

function openAddRoleModal() {
  showToast('System Roles are locked to Barangay Admin & Barangay Secretary for core security.', 'warning');
}

let currentRolesSearch = "";
let currentRolesLevel = "";
let currentRolesSort = "name_asc";

function filterRoles() {
  const searchEl = document.getElementById('roles-search');
  const levelEl = document.getElementById('roles-filter-level');
  currentRolesSearch = searchEl ? searchEl.value.toLowerCase() : "";
  currentRolesLevel = levelEl ? levelEl.value : "";
  applyRolesFilterAndSort();
}

function sortRoles(sortVal) {
  currentRolesSort = sortVal;
  applyRolesFilterAndSort();
}

function applyRolesFilterAndSort() {
  let list = [...systemRoles];
  if (currentRolesSearch) {
    list = list.filter(r => 
      r.role_name.toLowerCase().includes(currentRolesSearch) ||
      (r.role_description && r.role_description.toLowerCase().includes(currentRolesSearch))
    );
  }
  if (currentRolesLevel) {
    list = list.filter(r => {
      const isAdm = parseInt(r.role_id) === 1;
      return currentRolesLevel === 'admin' ? isAdm : !isAdm;
    });
  }
  if (currentRolesSort === 'name_asc') {
    list.sort((a,b) => a.role_name.localeCompare(b.role_name));
  } else if (currentRolesSort === 'name_desc') {
    list.sort((a,b) => b.role_name.localeCompare(a.role_name));
  }
  renderRoles(list);
}

async function searchOfficialResident() {
  const q = document.getElementById('m-off-name').value.trim();
  const resContainer = document.getElementById('off-resident-results');
  if (q.length < 2) {
    resContainer.style.display = 'none';
    return;
  }
  
  const filtered = residents.filter(r => r.name.toLowerCase().includes(q.toLowerCase()));
  if (filtered.length === 0) {
    resContainer.innerHTML = '<div style="padding:8px 12px; color:var(--gray-500); font-size:13px;">No residents found</div>';
  } else {
    resContainer.innerHTML = filtered.map(r => `
      <div 
        style="padding:8px 12px; cursor:pointer; font-size:13px; border-bottom:1px solid var(--gray-100);"
        onclick="selectOfficialResident(${r.db_id}, '${r.name.replace(/'/g, "\\'")}')"
        onmouseover="this.style.background='var(--gray-50)'"
        onmouseout="this.style.background='transparent'"
      >
        ${r.name} (Age: ${r.age}, Purok: ${r.purok})
      </div>
    `).join('');
  }
  resContainer.style.display = 'block';
}

function selectOfficialResident(id, name) {
  document.getElementById('m-off-resident-id').value = id;
  document.getElementById('m-off-name').value = name;
  document.getElementById('off-resident-results').style.display = 'none';
}

function openAddOfficialModal() {
  document.getElementById('m-off-id').value = '';
  document.getElementById('m-off-resident-id').value = '';
  document.getElementById('m-off-name').value = '';
  document.getElementById('m-off-name').readOnly = false;
  document.getElementById('m-off-name').style.background = '#fff';
  document.getElementById('m-off-name').style.cursor = 'text';
  document.getElementById('m-off-position').value = 'Barangay Kagawad';
  document.getElementById('m-off-contact').value = '';
  document.getElementById('m-off-status').value = 'Active';
  
  document.getElementById('modal-official-title').textContent = 'Add Barangay Official';
  openModal('modal-add-official');
}

function openEditOfficial(id) {
  const o = officials.find(x => x.official_id == id);
  if (!o) {
    showToast('Official not found', 'error');
    return;
  }
  
  document.getElementById('m-off-id').value = o.official_id;
  document.getElementById('m-off-resident-id').value = o.resident_id || '';
  document.getElementById('m-off-name').value = o.full_name;
  document.getElementById('m-off-name').readOnly = true;
  document.getElementById('m-off-name').style.background = '#f1f5f9';
  document.getElementById('m-off-name').style.cursor = 'not-allowed';
  
  document.getElementById('m-off-position').value = o.position;
  document.getElementById('m-off-contact').value = o.contact_number || '';
  document.getElementById('m-off-status').value = o.status;
  
  document.getElementById('modal-official-title').textContent = 'Modify Official Role';
  openModal('modal-add-official');
}

async function saveOfficial() {
  const offId = document.getElementById('m-off-id').value;
  const residentId = document.getElementById('m-off-resident-id').value;
  const position = document.getElementById('m-off-position').value;
  const contact = document.getElementById('m-off-contact').value.trim();
  const status = document.getElementById('m-off-status').value;
  
  if (!residentId || !position) {
    showToast('Please select a resident and assign a position.', 'error');
    return;
  }
  
  const payload = {
    resident_id: residentId,
    position: position,
    contact_number: contact,
    status: status
  };
  
  let url = 'api/officials/create.php';
  if (offId) {
    payload.official_id = offId;
    url = 'api/officials/update.php';
  }
  
  try {
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (data.success) {
      showToast(offId ? 'Barangay Official modified successfully.' : 'Barangay Official added successfully.', 'success');
      closeAllModals();
      fetchOfficials();
    } else {
      showToast(data.message || 'Failed to save official.', 'error');
    }
  } catch (e) {
    console.error("Save official failed", e);
    showToast('Failed to save official record.', 'error');
  }
}

async function deleteOfficial(id) {
  if (!confirm('Are you sure you want to remove this Barangay Official role? The associated resident record will remain untouched.')) {
    return;
  }
  
  try {
    const res = await fetch('api/officials/delete.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ official_id: id })
    });
    const data = await res.json();
    if (data.success) {
      showToast('Barangay Official role removed successfully.', 'success');
      fetchOfficials();
    } else {
      showToast(data.message || 'Failed to remove official role.', 'error');
    }
  } catch (e) {
    console.error("Delete official failed", e);
    showToast('Failed to remove official record.', 'error');
  }
}

function openEditUser(id) {
  const u = systemUsers.find(x => x.user_id == id);
  if (!u) {
    showToast('User account not found', 'error');
    return;
  }
  
  document.getElementById('m-usr-id').value = u.user_id;
  document.getElementById('m-usr-fname').value = u.first_name || '';
  document.getElementById('m-usr-lname').value = u.last_name || '';
  document.getElementById('m-usr-email').value = u.email || '';
  document.getElementById('m-usr-pw').value = '';
  document.getElementById('m-usr-role').value = u.role_id;
  document.getElementById('m-usr-status').value = u.account_status;
  
  openModal('modal-edit-user');
}

async function saveUser() {
  const userId = document.getElementById('m-usr-id').value;
  const firstName = document.getElementById('m-usr-fname').value.trim();
  const lastName = document.getElementById('m-usr-lname').value.trim();
  const email = document.getElementById('m-usr-email').value.trim();
  const password = document.getElementById('m-usr-pw').value;
  const roleId = document.getElementById('m-usr-role').value;
  const status = document.getElementById('m-usr-status').value;
  
  if (!userId || !firstName || !lastName || !email) {
    showToast('Please fill out all required fields.', 'error');
    return;
  }
  
  const payload = {
    user_id: userId,
    first_name: firstName,
    last_name: lastName,
    email: email,
    role_id: roleId,
    account_status: status
  };
  
  if (password.trim()) {
    payload.password = password;
  }
  
  try {
    const res = await fetch('api/users/update.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (data.success) {
      showToast('User account updated successfully.', 'success');
      closeAllModals();
      fetchSystemUsers();
    } else {
      showToast(data.message || 'Failed to update user account.', 'error');
    }
  } catch (e) {
    console.error("Save user failed", e);
    showToast('Failed to update user account.', 'error');
  }
}

function openUserProfilePanel(id) {
  const u = systemUsers.find(x => x.user_id == id);
  if (!u) {
    showToast('User account not found', 'error');
    return;
  }
  
  const panel = document.getElementById('context-panel-user');
  if (!panel) return;
  
  closePanel();
  closeHouseholdPanel();
  panel.classList.add('open');
  
  const initials = ((u.first_name || 'A')[0] + (u.last_name || 'U')[0]).toUpperCase();
  const statusCls = u.account_status === 'Active' ? 'badge-active' :
                    u.account_status === 'Inactive' ? 'badge-inactive' :
                    u.account_status === 'Suspended' ? 'badge-suspended' : 'badge-pending';
  
  const isAdmin = parseInt(u.role_id) === 1;
  const modulesList = [
    { label: 'Dashboard', allowed: true },
    { label: 'Residents List', allowed: true },
    { label: 'Barangay Officials', allowed: true },
    { label: 'Household Units', allowed: true },
    { label: 'Incident Reports', allowed: true },
    { label: 'Curfew Violations', allowed: true },
    { label: 'Document Issuance', allowed: true },
    { label: 'User Management', allowed: isAdmin },
    { label: 'Roles & Permissions', allowed: isAdmin },
    { label: 'Audit Logs', allowed: isAdmin }
  ];
  
  const permissionChipsHTML = modulesList.map(m => `
    <span class="perm-chip ${m.allowed ? 'allowed' : 'restricted'}">
      ${m.allowed ? '✓' : '✗'} ${m.label}
    </span>
  `).join('');
  
  document.getElementById('user-panel-content').innerHTML = `
    <div class="user-profile-summary">
      <div class="user-profile-avatar-large">${initials}</div>
      <h4 class="user-profile-name-lg">${u.first_name} ${u.last_name}</h4>
      <p class="user-profile-role-lg">${u.role_name}</p>
      <div style="margin-top: 4px;"><span class="badge ${statusCls}">${u.account_status}</span></div>
    </div>
    
    <div class="profile-section-title">Basic Information</div>
    <div class="profile-info-grid" style="margin-bottom: 20px;">
      <div class="profile-info-item"><label>Full Name</label><span>${u.first_name} ${u.last_name}</span></div>
      <div class="profile-info-item"><label>Email Address</label><span>${u.email}</span></div>
      <div class="profile-info-item"><label>Username</label><span>${u.email.split('@')[0]}</span></div>
      <div class="profile-info-item"><label>Contact Number</label><span>+63 917 123 4567</span></div>
    </div>
    
    <div class="profile-section-title">Activity Information</div>
    <div class="profile-info-grid" style="margin-bottom: 20px;">
      <div class="profile-info-item"><label>Last Login</label><span>${u.last_login || 'Never'}</span></div>
      <div class="profile-info-item"><label>Account Created</label><span>${u.created_at || 'N/A'}</span></div>
      <div class="profile-info-item"><label>Last Updated</label><span>${u.updated_at || u.created_at || 'N/A'}</span></div>
      <div class="profile-info-item"><label>Created By</label><span>Barangay Admin</span></div>
    </div>
    
    <div class="profile-section-title">Access Overview</div>
    <div class="permission-chips-container" style="margin-bottom: 24px;">
      ${permissionChipsHTML}
    </div>
    
    <div class="profile-section-title">Quick Actions</div>
    <div style="display: flex; flex-direction: column; gap: 8px; margin-top: 10px;">
      <button class="toolbar-btn toolbar-btn-neutral" onclick="quickActionResetPassword(${u.user_id})" style="width: 100%; justify-content: center; height: 38px;">
        <span>Reset Password</span>
      </button>
      <button class="toolbar-btn ${u.account_status === 'Inactive' ? 'toolbar-btn-success' : 'toolbar-btn-danger'}" onclick="quickActionToggleStatus(${u.user_id}, '${u.account_status}')" style="width: 100%; justify-content: center; height: 38px;">
        <span>${u.account_status === 'Inactive' ? 'Enable Account' : 'Disable Account'}</span>
      </button>
      <button class="toolbar-btn toolbar-btn-secondary" onclick="openEditUser(${u.user_id})" style="width: 100%; justify-content: center; height: 38px;">
        <span>Change Role & Info</span>
      </button>
    </div>`;
}

function closeUserPanel() {
  const panel = document.getElementById('context-panel-user');
  if (panel) panel.classList.remove('open');
}

function openAddUserModal() {
  document.getElementById('m-add-usr-fname').value = '';
  document.getElementById('m-add-usr-lname').value = '';
  document.getElementById('m-add-usr-email').value = '';
  document.getElementById('m-add-usr-pw').value = '';
  document.getElementById('m-add-usr-role').value = '2';
  document.getElementById('m-add-usr-status').value = 'Active';
  
  openModal('modal-add-user');
}

async function submitNewUser() {
  const firstName = document.getElementById('m-add-usr-fname').value.trim();
  const lastName = document.getElementById('m-add-usr-lname').value.trim();
  const email = document.getElementById('m-add-usr-email').value.trim();
  const password = document.getElementById('m-add-usr-pw').value;
  const roleId = document.getElementById('m-add-usr-role').value;
  const status = document.getElementById('m-add-usr-status').value;
  
  if (!firstName || !lastName || !email || !password) {
    showToast('Please fill out all required fields.', 'error');
    return;
  }
  
  try {
    const res = await fetch('api/users/create.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        first_name: firstName,
        last_name: lastName,
        email: email,
        password: password,
        role_id: roleId,
        status: status
      })
    });
    const data = await res.json();
    if (data.success) {
      showToast('New system user created successfully.', 'success');
      closeAllModals();
      fetchSystemUsers();
    } else {
      showToast(data.message || 'Failed to create system user.', 'error');
    }
  } catch (e) {
    console.error("Create user failed", e);
    showToast('Failed to create system user.', 'error');
  }
}

async function quickActionToggleStatus(userId, currentStatus) {
  const nextStatus = currentStatus === 'Active' ? 'Inactive' : 'Active';
  if (!confirm(`Are you sure you want to change this user account status to ${nextStatus}?`)) return;
  
  try {
    const res = await fetch('api/users/update.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        user_id: userId,
        account_status: nextStatus
      })
    });
    const data = await res.json();
    if (data.success) {
      showToast(`User status updated to ${nextStatus} successfully.`, 'success');
      fetchSystemUsers();
      
      // Update inspector if open
      const panel = document.getElementById('context-panel-user');
      if (panel && panel.classList.contains('open')) {
        setTimeout(() => openUserProfilePanel(userId), 300);
      }
    } else {
      showToast(data.message || 'Failed to update user status.', 'error');
    }
  } catch (e) {
    console.error("Toggle status failed", e);
    showToast('Failed to update user status.', 'error');
  }
}

async function quickActionResetPassword(userId) {
  const newPw = prompt("Please enter a new password for this system user:");
  if (newPw === null) return;
  if (!newPw.trim()) {
    showToast("Password cannot be empty.", "error");
    return;
  }
  
  try {
    const res = await fetch('api/users/update.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        user_id: userId,
        password: newPw.trim()
      })
    });
    const data = await res.json();
    if (data.success) {
      showToast("Password reset successfully.", "success");
      fetchSystemUsers();
    } else {
      showToast(data.message || "Failed to reset password.", "error");
    }
  } catch (e) {
    console.error("Reset password failed", e);
    showToast("Failed to reset password.", "error");
  }
}

async function deleteUserAccount(userId) {
  if (!confirm("Are you sure you want to permanently delete this system user account? This action is irreversible and will be permanently recorded in the audit log.")) {
    return;
  }
  
  try {
    const res = await fetch('api/users/delete.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ user_id: userId })
    });
    const data = await res.json();
    if (data.success) {
      showToast("System user account deleted permanently.", "success");
      closeUserPanel();
      fetchSystemUsers();
    } else {
      showToast(data.message || "Failed to delete user account.", "error");
    }
  } catch (e) {
    console.error("Delete user failed", e);
    showToast("Failed to delete user account.", "error");
  }
}

// Close dropdown list on document body click
document.addEventListener('click', function(e) {
  const offResults = document.getElementById('off-resident-results');
  if (offResults && !e.target.closest('#m-off-name')) {
    offResults.style.display = 'none';
  }
});

let currentAuditSearch = "";
let currentAuditAction = "";
let currentAuditModule = "";
let currentAuditStart = "";
let currentAuditEnd = "";
let currentAuditUser = "";
let currentAuditSort = "newest";

function filterAuditLogs() {
  const searchEl = document.getElementById('audit-search');
  const actionEl = document.getElementById('audit-filter-action');
  const moduleEl = document.getElementById('audit-filter-module');
  const startEl = document.getElementById('audit-filter-start');
  const endEl = document.getElementById('audit-filter-end');
  const userEl = document.getElementById('audit-filter-user');
  
  currentAuditSearch = searchEl ? searchEl.value.toLowerCase() : "";
  currentAuditAction = actionEl ? actionEl.value : "";
  currentAuditModule = moduleEl ? moduleEl.value : "";
  currentAuditStart = startEl ? startEl.value : "";
  currentAuditEnd = endEl ? endEl.value : "";
  currentAuditUser = userEl ? userEl.value : "";
  
  fetchAuditLogs();
}

function sortAuditLogs(sortVal) {
  currentAuditSort = sortVal;
  fetchAuditLogs();
}

async function fetchAuditLogs() {
  try {
    const queryParams = new URLSearchParams();
    if (currentAuditAction) queryParams.append('action_type', currentAuditAction);
    if (currentAuditModule) queryParams.append('table_name', currentAuditModule);
    if (currentAuditStart) queryParams.append('start_date', currentAuditStart);
    if (currentAuditEnd) queryParams.append('end_date', currentAuditEnd);
    if (currentAuditUser) queryParams.append('user_id', currentAuditUser);
    
    const res = await fetch('api/system/audit_logs.php?' + queryParams.toString());
    const data = await res.json();
    if (data.success) {
      let logs = data.data.logs;
      
      // Perform local search filter if search value is active
      if (currentAuditSearch) {
        logs = logs.filter(log => 
          log.table_name.toLowerCase().includes(currentAuditSearch) ||
          log.action_type.toLowerCase().includes(currentAuditSearch) ||
          (log.description && log.description.toLowerCase().includes(currentAuditSearch)) ||
          (log.changed_by_name && log.changed_by_name.toLowerCase().includes(currentAuditSearch)) ||
          (log.ip_address && log.ip_address.includes(currentAuditSearch))
        );
      }
      
      // Perform local sorting
      if (currentAuditSort === 'newest') {
        logs.sort((a, b) => b.log_id - a.log_id);
      } else if (currentAuditSort === 'oldest') {
        logs.sort((a, b) => a.log_id - b.log_id);
      }
      
      auditLogs = logs;
      renderAuditLogs();
    }
  } catch (e) {
    console.error("Audit logs fetch failed", e);
  }
}

function renderAuditLogs(data) {
  const list = data || auditLogs;
  const tbody = document.getElementById('audit-tbody');
  if (!tbody) return;

  const cnt = document.getElementById('toolbar-count-audit');
  if (cnt) cnt.textContent = list.length + ' entries';

  tbody.innerHTML = list.map(log => {
    let actionClass = 'badge-gray';
    if (log.action_type === 'INSERT') actionClass = 'badge-green';
    if (log.action_type === 'UPDATE') actionClass = 'badge-pending';
    if (log.action_type === 'DELETE') actionClass = 'badge-suspended';
    if (log.action_type === 'VIEW') actionClass = 'badge-active';
    
    return `
      <tr>
        <td><strong>#${log.log_id}</strong></td>
        <td><span class="badge ${actionClass}" style="font-weight:600;">${log.action_type}</span></td>
        <td><strong>${log.changed_by_name || 'System / Auto'}</strong></td>
        <td><code>${log.table_name}</code></td>
        <td><code>${log.record_id || '-'}</code></td>
        <td style="max-width:320px;"><span style="font-size:12px; color:var(--gray-700);">${log.description || '-'}</span></td>
        <td><span style="font-family:monospace; font-size:11px; color:var(--gray-500);">${log.ip_address || '-'}</span></td>
        <td><span style="font-size:11px; color:var(--gray-600);">${log.logged_at}</span></td>
        <td style="text-align:right;">
          <button class="audit-diff-trigger" onclick="toggleAuditDiff(event, ${log.log_id})" style="border: 1px solid var(--gray-200); background: white; padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight:600; cursor:pointer; color:var(--gray-700); display:inline-flex; align-items:center; gap:4px;">
            <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5.83L15.17 9l1.41-1.41L12 3 7.41 7.59 8.83 9 12 5.83zm0 12.34L8.83 15l-1.41 1.41L12 21l4.59-4.59-1.41-1.41-3.18 3.17z"/></svg>
            Compare Details
          </button>
          <div id="audit-diff-details-${log.log_id}" style="display: none; margin-top: 8px; font-family: monospace; font-size: 11px; text-align: left; background: var(--gray-50); border: 1px solid var(--gray-200); border-radius: 6px; padding: 10px; max-width: 320px; word-break: break-all; white-space: pre-wrap;">
            ${formatAuditDiffs(log.old_values, log.new_values)}
          </div>
        </td>
      </tr>`;
  }).join('');
}

function toggleAuditDiff(event, id) {
  event.stopPropagation();
  const el = document.getElementById(`audit-diff-details-${id}`);
  if (el) {
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
  }
}

function formatAuditDiffs(oldVal, newVal) {
  try {
    const oldObj = oldVal ? JSON.parse(oldVal) : null;
    const newObj = newVal ? JSON.parse(newVal) : null;
    
    if (!oldObj && !newObj) return "No modifications recorded";
    
    let html = "";
    
    if (!oldObj && newObj) {
      html += '<strong style="color:#10b981;">[INSERT RECORD]</strong>\n';
      for (const [k, v] of Object.entries(newObj)) {
        if (v !== null && v !== undefined && v !== "") {
          html += `+ ${k}: "${v}"\n`;
        }
      }
      return html;
    }
    
    if (oldObj && !newObj) {
      html += '<strong style="color:#ef4444;">[DELETE RECORD]</strong>\n';
      for (const [k, v] of Object.entries(oldObj)) {
        if (v !== null && v !== undefined && v !== "") {
          html += `- ${k}: "${v}"\n`;
        }
      }
      return html;
    }
    
    if (oldObj && newObj) {
      html += '<strong style="color:#f59e0b;">[UPDATE DETAILS]</strong>\n';
      let changed = false;
      for (const k of Object.keys({ ...oldObj, ...newObj })) {
        const ov = oldObj[k];
        const nv = newObj[k];
        if (ov !== nv) {
          html += `• ${k}:\n  <del style="color:#ef4444; background:#fee2e2; text-decoration:line-through; padding:1px 3px; border-radius:2px;">- "${ov !== undefined ? ov : ''}"</del>\n  <ins style="color:#10b981; background:#d1fae5; text-decoration:none; padding:1px 3px; border-radius:2px;">+ "${nv !== undefined ? nv : ''}"</ins>\n`;
          changed = true;
        }
      }
      if (!changed) html += "No values changed\n";
      return html;
    }
  } catch (e) {
    return `Raw Old: ${oldVal || 'None'}\nRaw New: ${newVal || 'None'}`;
  }
}
function updateTopbarDate() { const el = document.getElementById('topbar-date'); if (el) { const now = new Date(); const dateStr = now.toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric' }); const timeStr = now.toLocaleTimeString('en-PH', { hour: '2-digit', minute: '2-digit', second: '2-digit' }); el.textContent = `${dateStr} ${timeStr}`; } }
function iconEdit() { return '<svg viewBox="0 0 24 24" width="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>'; }
function iconEye() { return '<svg viewBox="0 0 24 24" width="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>'; }
function iconDelete() { return '<svg viewBox="0 0 24 24" width="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>'; }

function handleCivilStatusChange() { const st = document.getElementById('m-res-civil').value; if (document.getElementById('partner-info-container')) document.getElementById('partner-info-container').style.display = (st === 'Married' || st === 'Widowed') ? 'block' : 'none'; }
function handleOccupationChange() { const st = document.getElementById('m-res-occ-status').value; if (document.getElementById('occ-details-container')) document.getElementById('occ-details-container').style.display = st === 'Unemployed' ? 'none' : 'block'; if (document.getElementById('occ-employer-group')) document.getElementById('occ-employer-group').style.display = (st !== 'Student' && st !== 'Other' && st !== 'Unemployed') ? 'block' : 'none'; if (document.getElementById('occ-school-group')) document.getElementById('occ-school-group').style.display = st === 'Student' ? 'block' : 'none'; if (document.getElementById('occ-other-group')) document.getElementById('occ-other-group').style.display = st === 'Other' ? 'block' : 'none'; }
function handleAgeChange() { const age = calcAge(document.getElementById('m-res-dob').value); if (document.getElementById('parent-info-container')) document.getElementById('parent-info-container').style.display = age < 18 ? 'block' : 'none'; }
function renderBarChart() {
  const el = document.getElementById('bar-chart-incidents');
  if (!el) return;

  const dataType = document.getElementById('chart-data-type')?.value || 'incident';
  const period = document.getElementById('chart-period')?.value || 'weekly';

  let records = [];
  let labelPrefix = '';

  if (dataType === 'incident') {
    records = blotterRecords || [];
    labelPrefix = 'Incident Reports';
  } else if (dataType === 'emergency') {
    records = emergencyRecords || [];
    labelPrefix = 'Emergency Incidents';
  } else if (dataType === 'curfew') {
    records = curfewRecords || [];
    labelPrefix = 'Curfew Violations';
  }

  // Update chart card title
  const titleEl = document.getElementById('chart-title');
  if (titleEl) {
    let periodText = 'Weekly';
    if (period === 'daily') periodText = 'Daily';
    else if (period === 'monthly') periodText = 'Monthly';
    titleEl.textContent = `${labelPrefix} (${periodText} Report)`;
  }

  if (records.length === 0) {
    // If a chart instance already exists, destroy it to prevent residual canvas overlays
    if (incidentsChartInstance) {
      incidentsChartInstance.destroy();
      incidentsChartInstance = null;
    }
    el.innerHTML = `
      <div style="display:flex; flex-direction:column; align-items:center; justify-content:center; height:100%; width:100%; color:var(--gray-400); gap:8px;">
        <svg viewBox="0 0 24 24" width="32" height="32" style="opacity:0.6;"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-2 10H7v-2h10v2zm0-4H7V7h10v2zm0 8H7v-2h10v2z" fill="currentColor"/></svg>
        <span style="font-size:13px; font-weight:500;">No ${labelPrefix.toLowerCase()} available</span>
      </div>
    `;
    return;
  }

  const getRecordDate = (r) => {
    if (!r.datetime) return '';
    return r.datetime.split(/[ T]/)[0];
  };

  const formatLocalDate = (d) => {
    const year = d.getFullYear();
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const date = String(d.getDate()).padStart(2, '0');
    return `${year}-${month}-${date}`;
  };

  const periods = [];

  // Dynamically determine the reference date ('today') based on the latest record
  let today = new Date();
  if (records.length > 0) {
    const dates = records.map(r => {
      if (!r.datetime) return null;
      const cleanStr = r.datetime.replace(' ', 'T');
      const d = new Date(cleanStr);
      return isNaN(d.getTime()) ? null : d;
    }).filter(Boolean);
    if (dates.length > 0) {
      today = new Date(Math.max(...dates));
    }
  }

  if (period === 'daily') {
    // Last 7 days
    for (let i = 6; i >= 0; i--) {
      const d = new Date(today);
      d.setDate(today.getDate() - i);
      const dateStr = formatLocalDate(d);

      const count = records.filter(r => {
        const rDate = getRecordDate(r);
        return rDate === dateStr;
      }).length;

      periods.push({
        label: d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }),
        tooltip: d.toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }),
        count: count
      });
    }
  } else if (period === 'weekly') {
    // Last 6 weeks (7-day blocks)
    today.setHours(23, 59, 59, 999);
    for (let i = 5; i >= 0; i--) {
      const endDate = new Date(today);
      endDate.setDate(today.getDate() - (i * 7));
      endDate.setHours(23, 59, 59, 999);

      const startDate = new Date(endDate);
      startDate.setDate(endDate.getDate() - 6);
      startDate.setHours(0, 0, 0, 0);

      const startStr = formatLocalDate(startDate);
      const endStr = formatLocalDate(endDate);

      const count = records.filter(r => {
        const rDate = getRecordDate(r);
        return rDate >= startStr && rDate <= endStr;
      }).length;

      periods.push({
        label: `${startDate.toLocaleDateString('en-US', {month:'short', day:'numeric'})} - ${endDate.toLocaleDateString('en-US', {month:'short', day:'numeric'})}`,
        tooltip: `${startDate.toLocaleDateString('en-US', {month:'long', day:'numeric'})} - ${endDate.toLocaleDateString('en-US', {month:'long', day:'numeric', year:'numeric'})}`,
        count: count
      });
    }
  } else if (period === 'monthly') {
    // Last 6 months
    for (let i = 5; i >= 0; i--) {
      const d = new Date(today.getFullYear(), today.getMonth() - i, 1);
      const year = d.getFullYear();
      const month = d.getMonth();

      const count = records.filter(r => {
        const rDate = getRecordDate(r);
        if (!rDate) return false;
        const parts = rDate.split('-');
        if (parts.length < 2) return false;
        const ry = parseInt(parts[0], 10);
        const rm = parseInt(parts[1], 10);
        return ry === year && (rm - 1) === month;
      }).length;

      periods.push({
        label: d.toLocaleDateString('en-US', { month: 'short', year: '2-digit' }),
        tooltip: d.toLocaleDateString('en-US', { month: 'long', year: 'numeric' }),
        count: count
      });
    }
  }

  // --- Chart.js Core Rendering Logic ---
  if (typeof Chart === 'undefined') {
    console.error("Chart.js is not loaded. Please ensure the CDN is correctly initialized.");
    el.innerHTML = `<p style="text-align:center;color:var(--gray-500);padding:20px;">Unable to load Chart.js library</p>`;
    return;
  }

  // Cleanly destroy existing instance before drawing a new canvas to prevent overlapping render bugs
  if (incidentsChartInstance) {
    incidentsChartInstance.destroy();
    incidentsChartInstance = null;
  }

  // Inject fresh HTML Canvas
  el.innerHTML = '<canvas id="incidents-chart-canvas"></canvas>';

  const canvasEl = document.getElementById('incidents-chart-canvas');
  const ctx = canvasEl.getContext('2d');

  // Create subtle premium fading area fill under spline curve
  const gradient = ctx.createLinearGradient(0, 0, 0, 180);
  gradient.addColorStop(0, 'rgba(245, 158, 11, 0.22)');
  gradient.addColorStop(1, 'rgba(245, 158, 11, 0.0)');

  const labels = periods.map(p => p.label);
  const dataValues = periods.map(p => p.count);
  const maxVal = Math.max(...dataValues, 1);

  incidentsChartInstance = new Chart(ctx, {
    type: 'line',
    data: {
      labels: labels,
      datasets: [{
        label: labelPrefix,
        data: dataValues,
        borderColor: '#F59E0B',
        borderWidth: 3.5,
        backgroundColor: gradient,
        fill: true,
        tension: 0.45,
        borderCapStyle: 'round',
        borderJoinStyle: 'round',
        pointRadius: 2.5,
        pointBackgroundColor: '#ffffff',
        pointBorderColor: '#F59E0B',
        pointBorderWidth: 2,
        pointHoverRadius: 6,
        pointHoverBackgroundColor: '#F59E0B',
        pointHoverBorderColor: '#ffffff',
        pointHoverBorderWidth: 2,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: {
        intersect: false,
        mode: 'index',
      },
      plugins: {
        legend: {
          display: false
        },
        tooltip: {
          enabled: false, // Disable native overlay tooltips
          external: function(context) {
            // Floating HTML Tooltip element
            let tooltipEl = document.getElementById('chartjs-tooltip');

            // Initialize container if not already in document
            if (!tooltipEl) {
              tooltipEl = document.createElement('div');
              tooltipEl.id = 'chartjs-tooltip';
              tooltipEl.className = 'chart-tooltip';
              el.appendChild(tooltipEl);
            }

            // Hide element if opacity is zero
            const tooltipModel = context.tooltip;
            if (tooltipModel.opacity === 0) {
              tooltipEl.classList.remove('active');
              return;
            }

            // Populate tooltip HTML
            if (tooltipModel.body) {
              const dataPoint = tooltipModel.dataPoints[0];
              const idx = dataPoint.dataIndex;
              const activePt = periods[idx];

              // Calculate change percentages vs previous interval
              let changeText = 'Baseline';
              let changeClass = 'neutral';

              if (idx > 0) {
                const prevVal = periods[idx - 1].count;
                const currVal = activePt.count;
                if (prevVal === 0) {
                  if (currVal > 0) {
                    changeText = `+100.0% vs prev`;
                    changeClass = 'negative';
                  } else {
                    changeText = `0.0% vs prev`;
                    changeClass = 'neutral';
                  }
                } else {
                  const diffPct = ((currVal - prevVal) / prevVal) * 100;
                  if (diffPct > 0) {
                    changeText = `+${diffPct.toFixed(1)}% vs prev`;
                    changeClass = 'negative';
                  } else if (diffPct < 0) {
                    changeText = `${diffPct.toFixed(1)}% vs prev`;
                    changeClass = 'positive';
                  } else {
                    changeText = `0.0% vs prev`;
                    changeClass = 'neutral';
                  }
                }
              }

              tooltipEl.innerHTML = `
                <span class="tooltip-title">${activePt.tooltip}</span>
                <span class="tooltip-value">${Number(activePt.count).toLocaleString('en-US')}</span>
                <span class="tooltip-change ${changeClass}">${changeText}</span>
              `;
            }

            // Map standard tooltip caret relative coordinates to our relative card
            tooltipEl.style.left = tooltipModel.caretX + 'px';
            tooltipEl.style.top = tooltipModel.caretY + 'px';
            tooltipEl.classList.add('active');
          }
        }
      },
      scales: {
        x: {
          grid: {
            color: '#f1f5f9',
            borderDash: [4, 4],
            drawTicks: false,
            lineWidth: 1
          },
          ticks: {
            color: '#94a3b8',
            font: {
              family: 'Outfit, Inter, system-ui, sans-serif',
              size: 11,
              weight: 500
            },
            padding: 8
          },
          border: {
            display: false
          }
        },
        y: {
          display: true,
          grid: {
            color: '#f1f5f9',
            borderDash: [4, 4],
            drawTicks: false,
            lineWidth: 1
          },
          ticks: {
            color: '#94a3b8',
            font: {
              family: 'Outfit, Inter, system-ui, sans-serif',
              size: 10,
              weight: 500
            },
            stepSize: maxVal > 5 ? Math.ceil(maxVal / 5) : 1,
            precision: 0,
            padding: 8
          },
          border: {
            display: false
          }
        }
      },
      animations: {
        tension: {
          duration: 600,
          easing: 'linear',
          from: 0.5,
          to: 0.45,
          loop: false
        },
        x: {
          duration: 1000,
          easing: 'easeOutQuart',
          from: 0
        }
      }
    }
  });
}
function renderDonutChart() {
  const el = document.getElementById('donut-chart');
  if (!el) return;

  if (!blotterRecords || blotterRecords.length === 0) {
    el.style.background = '#e2e8f0';
    const legendEl = document.querySelector('.donut-legend');
    if (legendEl) legendEl.innerHTML = '<p style="text-align:center;color:var(--gray-500);font-size:12px;padding:20px 0;">No incident data available</p>';
    return;
  }

  // Count by type
  const counts = {};
  blotterRecords.forEach(b => {
    const t = b.type || 'Other';
    counts[t] = (counts[t] || 0) + 1;
  });

  // Sort by count descending
  const sortedTypes = Object.entries(counts).sort((a, b) => b[1] - a[1]);
  const total = blotterRecords.length;

  const colorPalette = [
    '#1e4ba0', // primary (blue)
    '#dc2626', // danger (red)
    '#ea580c', // warning (orange)
    '#0891b2', // teal
    '#7c3aed', // purple
    '#0e9e6e', // secondary (green)
    '#94a3b8'  // gray
  ];

  let cumulativePercent = 0;
  const gradientSegments = [];
  const legendItems = [];

  sortedTypes.forEach(([type, count], index) => {
    const percent = (count / total) * 100;
    const color = colorPalette[index % colorPalette.length];
    
    gradientSegments.push(`${color} ${cumulativePercent}% ${cumulativePercent + percent}%`);
    cumulativePercent += percent;

    legendItems.push(`
      <div class="legend-item" title="${count} cases">
        <span class="dot" style="background:${color}"></span>
        ${type} (${Math.round(percent)}%)
      </div>
    `);
  });

  // Update donut chart background style
  el.style.background = `conic-gradient(${gradientSegments.join(', ')})`;

  // Update legend
  const legendEl = document.querySelector('.donut-legend');
  if (legendEl) {
    legendEl.innerHTML = legendItems.join('');
  }
}
function renderDashboardRecents() {
  const tb = document.getElementById('dashboard-recent-blotter');
  if (!tb) return;
  tb.innerHTML = blotterRecords.slice(0, 5).map(b => `<tr><td>${b.id}</td><td>${b.type}</td><td>${b.complainant}</td><td>${b.datetime}</td><td>${statusBadge(b.status)}</td><td>${iconEye()}</td></tr>`).join('');
}
function renderClearance(data) {
  const list = data || clearanceRecords;
  const tb = document.getElementById('clearance-tbody');
  if (!tb) return;
  
  if (typeof BarangayHubToolbar !== 'undefined') {
    BarangayHubToolbar.updateCount('clearance', list.length);
  } else {
    const cnt = document.getElementById('clearance-count');
    if (cnt) cnt.textContent = list.length + ' records';
  }

  tb.innerHTML = list.map(c => `<tr>
    <td><input type="checkbox" class="row-select" data-id="${c.id}" /></td>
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
function renderCurfew(data) {
  const list = data || curfewRecords;
  const tb = document.getElementById('curfew-tbody');
  if (!tb) return;

  const cnt = document.getElementById('toolbar-count-curfew');
  if (cnt) cnt.textContent = list.length + ' records';

  tb.innerHTML = list.map(c => `
    <tr>
      <td><strong>${c.id}</strong></td>
      <td><strong>${c.name}</strong></td>
      <td><span class="badge badge-orange" style="font-weight:600;">${c.type}</span></td>
      <td>${c.datetime}</td>
      <td>${c.location || '-'}</td>
      <td>${statusBadge(c.status)}</td>
      <td>
        <div class="tbl-actions">
          <button class="tbl-btn btn-danger" onclick="deleteCurfew('${c.db_id}')" title="Delete" style="color:var(--danger);">${iconDelete()}</button>
        </div>
      </td>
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

function getLocalDateTimeValue(date = new Date()) {
  const local = new Date(date.getTime() - date.getTimezoneOffset() * 60000);
  return local.toISOString().slice(0, 16);
}

/* --- SAVE BLOTTER --- */
let complainantRowCount = 0;
let respondentRowCount = 0;

function addComplainantRow(data = null) {
  const container = document.getElementById('complainants-container');
  if (!container) return;
  
  complainantRowCount++;
  const rowId = `complainant-row-${complainantRowCount}`;
  
  const div = document.createElement('div');
  div.id = rowId;
  div.className = 'complainant-row';
  div.style.background = '#f8fafc';
  div.style.border = '1px solid #e2e8f0';
  div.style.borderRadius = '10px';
  div.style.padding = '16px';
  div.style.position = 'relative';
  div.style.boxSizing = 'border-box';
  
  div.innerHTML = `
    <button type="button" onclick="removeParticipantRow('${rowId}')" style="position: absolute; right: 12px; top: 12px; border: none; background: transparent; color: #94a3b8; cursor: pointer; font-size: 18px; font-weight: bold; width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; border-radius: 50%; transition: all 0.2s;">&times;</button>
    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px;">
      <input type="checkbox" id="${rowId}-is-resident" onchange="toggleComplainantResidentType('${rowId}')" style="cursor: pointer;" />
      <label for="${rowId}-is-resident" style="font-size: 13px; font-weight: 600; cursor: pointer; color: var(--gray-700);">Complainant is a registered resident</label>
    </div>
    
    <div id="${rowId}-resident-section" style="display: block;">
      <div class="form-group" style="margin-bottom: 0;">
        <label style="font-weight: 600; margin-bottom: 6px; display: block; font-size: 12px; color: var(--gray-600);">Search Resident *</label>
        <input type="text" class="complainant-resident-search" list="residents-datalist" placeholder="Type resident name to search..." style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; height: 38px; box-sizing: border-box;" />
      </div>
    </div>
    
    <div id="${rowId}-non-resident-section" style="display: none; grid-template-columns: 1fr 1fr; gap: 12px;">
      <div class="form-group" style="margin-bottom: 0;">
        <label style="font-weight: 600; margin-bottom: 6px; display: block; font-size: 12px; color: var(--gray-600);">Full Name *</label>
        <input type="text" class="complainant-name" placeholder="Full Name" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; height: 38px; box-sizing: border-box;" />
      </div>
      <div class="form-group" style="margin-bottom: 0;">
        <label style="font-weight: 600; margin-bottom: 6px; display: block; font-size: 12px; color: var(--gray-600);">Contact Number</label>
        <input type="text" class="complainant-contact" placeholder="Contact Number" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; height: 38px; box-sizing: border-box;" />
      </div>
      <div class="form-group" style="grid-column: span 2; margin-bottom: 0;">
        <label style="font-weight: 600; margin-bottom: 6px; display: block; font-size: 12px; color: var(--gray-600);">Address *</label>
        <input type="text" class="complainant-address" placeholder="Complete Address" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; height: 38px; box-sizing: border-box;" />
      </div>
    </div>
  `;
  
  container.appendChild(div);
  
  const btn = div.querySelector('button');
  btn.onmouseover = () => { btn.style.background = '#fee2e2'; btn.style.color = '#ef4444'; };
  btn.onmouseout = () => { btn.style.background = 'transparent'; btn.style.color = '#94a3b8'; };
  
  const isResidentCheckbox = document.getElementById(`${rowId}-is-resident`);
  const resSec = document.getElementById(`${rowId}-resident-section`);
  const nonResSec = document.getElementById(`${rowId}-non-resident-section`);
  
  if (data) {
    if (data.person_type === 'resident') {
      isResidentCheckbox.checked = true;
      resSec.style.display = 'block';
      nonResSec.style.display = 'none';
      const resident = residents.find(r => r.db_id == data.resident_id);
      const resVal = resident ? `${resident.name} (ID: ${resident.id})` : `Resident (ID: ${data.resident_id})`;
      div.querySelector('.complainant-resident-search').value = resVal;
    } else {
      isResidentCheckbox.checked = false;
      resSec.style.display = 'none';
      nonResSec.style.display = 'grid';
      div.querySelector('.complainant-name').value = data.full_name || '';
      div.querySelector('.complainant-contact').value = data.contact_number || '';
      div.querySelector('.complainant-address').value = data.address || '';
    }
  } else {
    isResidentCheckbox.checked = true;
    resSec.style.display = 'block';
    nonResSec.style.display = 'none';
  }
}

function toggleComplainantResidentType(rowId) {
  const checkbox = document.getElementById(`${rowId}-is-resident`);
  const resSec = document.getElementById(`${rowId}-resident-section`);
  const nonResSec = document.getElementById(`${rowId}-non-resident-section`);
  if (checkbox.checked) {
    resSec.style.display = 'block';
    nonResSec.style.display = 'none';
  } else {
    resSec.style.display = 'none';
    nonResSec.style.display = 'grid';
  }
}

function addRespondentRow(data = null) {
  const container = document.getElementById('respondents-container');
  if (!container) return;
  
  respondentRowCount++;
  const rowId = `respondent-row-${respondentRowCount}`;
  
  const div = document.createElement('div');
  div.id = rowId;
  div.className = 'respondent-row';
  div.style.background = '#f8fafc';
  div.style.border = '1px solid #e2e8f0';
  div.style.borderRadius = '10px';
  div.style.padding = '16px';
  div.style.position = 'relative';
  div.style.boxSizing = 'border-box';
  
  div.innerHTML = `
    <button type="button" onclick="removeParticipantRow('${rowId}')" style="position: absolute; right: 12px; top: 12px; border: none; background: transparent; color: #94a3b8; cursor: pointer; font-size: 18px; font-weight: bold; width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; border-radius: 50%; transition: all 0.2s;">&times;</button>
    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px;">
      <input type="checkbox" id="${rowId}-is-resident" onchange="toggleRespondentResidentType('${rowId}')" style="cursor: pointer;" />
      <label for="${rowId}-is-resident" style="font-size: 13px; font-weight: 600; cursor: pointer; color: var(--gray-700);">Respondent is a registered resident</label>
    </div>
    
    <div id="${rowId}-resident-section" style="display: block;">
      <div class="form-group" style="margin-bottom: 0;">
        <label style="font-weight: 600; margin-bottom: 6px; display: block; font-size: 12px; color: var(--gray-600);">Search Resident *</label>
        <input type="text" class="respondent-resident-search" list="residents-datalist" placeholder="Type resident name to search..." style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; height: 38px; box-sizing: border-box;" />
      </div>
    </div>
    
    <div id="${rowId}-non-resident-section" style="display: none; grid-template-columns: 1fr 1fr; gap: 12px;">
      <div class="form-group" style="margin-bottom: 0;">
        <label style="font-weight: 600; margin-bottom: 6px; display: block; font-size: 12px; color: var(--gray-600);">Full Name *</label>
        <input type="text" class="respondent-name" placeholder="Full Name" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; height: 38px; box-sizing: border-box;" />
      </div>
      <div class="form-group" style="margin-bottom: 0;">
        <label style="font-weight: 600; margin-bottom: 6px; display: block; font-size: 12px; color: var(--gray-600);">Contact Number</label>
        <input type="text" class="respondent-contact" placeholder="Contact Number" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; height: 38px; box-sizing: border-box;" />
      </div>
      <div class="form-group" style="grid-column: span 2; margin-bottom: 0;">
        <label style="font-weight: 600; margin-bottom: 6px; display: block; font-size: 12px; color: var(--gray-600);">Address</label>
        <input type="text" class="respondent-address" placeholder="Complete Address" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; height: 38px; box-sizing: border-box;" />
      </div>
    </div>
  `;
  
  container.appendChild(div);
  
  const btn = div.querySelector('button');
  btn.onmouseover = () => { btn.style.background = '#fee2e2'; btn.style.color = '#ef4444'; };
  btn.onmouseout = () => { btn.style.background = 'transparent'; btn.style.color = '#94a3b8'; };
  
  const isResidentCheckbox = document.getElementById(`${rowId}-is-resident`);
  const resSec = document.getElementById(`${rowId}-resident-section`);
  const nonResSec = document.getElementById(`${rowId}-non-resident-section`);
  
  if (data) {
    if (data.person_type === 'resident') {
      isResidentCheckbox.checked = true;
      resSec.style.display = 'block';
      nonResSec.style.display = 'none';
      const resident = residents.find(r => r.db_id == data.resident_id);
      const resVal = resident ? `${resident.name} (ID: ${resident.id})` : `Resident (ID: ${data.resident_id})`;
      div.querySelector('.respondent-resident-search').value = resVal;
    } else {
      isResidentCheckbox.checked = false;
      resSec.style.display = 'none';
      nonResSec.style.display = 'grid';
      div.querySelector('.respondent-name').value = data.full_name || '';
      div.querySelector('.respondent-contact').value = data.contact_number || '';
      div.querySelector('.respondent-address').value = data.address || '';
    }
  } else {
    isResidentCheckbox.checked = true;
    resSec.style.display = 'block';
    nonResSec.style.display = 'none';
  }
}

function toggleRespondentResidentType(rowId) {
  const checkbox = document.getElementById(`${rowId}-is-resident`);
  const resSec = document.getElementById(`${rowId}-resident-section`);
  const nonResSec = document.getElementById(`${rowId}-non-resident-section`);
  if (checkbox.checked) {
    resSec.style.display = 'block';
    nonResSec.style.display = 'none';
  } else {
    resSec.style.display = 'none';
    nonResSec.style.display = 'grid';
  }
}

function removeParticipantRow(rowId) {
  const row = document.getElementById(rowId);
  if (row) row.remove();
}

function openAddBlotterModal() {
  document.getElementById('m-blot-id').value = '';
  document.getElementById('m-blot-type').value = 'Domestic Dispute';
  document.getElementById('m-blot-datetime').value = getLocalDateTimeValue();
  document.getElementById('m-blot-location').value = '';
  document.getElementById('m-blot-narrative').value = '';
  document.getElementById('m-blot-status').value = 'Pending';
  document.getElementById('m-blot-severity').value = 'Medium';
  document.getElementById('m-blot-officer').value = '';
  
  document.getElementById('complainants-container').innerHTML = '';
  document.getElementById('respondents-container').innerHTML = '';
  
  addComplainantRow();
  addRespondentRow();
  
  document.getElementById('modal-blotter-title').textContent = 'New Incident Report';
  openModal('modal-add-blotter');
}

async function openEditBlotterModal(id) {
  try {
    const res = await fetch(`api/blotter/read.php?id=${id}`);
    const data = await res.json();
    if (!data.success) {
      showToast(data.message || 'Failed to fetch details', 'error');
      return;
    }
    const b = data.data.blotter;
    
    document.getElementById('m-blot-id').value = b.id;
    document.getElementById('m-blot-type').value = b.type;
    
    let dtVal = '';
    if (b.incident_date) {
      dtVal = b.incident_date.replace(' ', 'T').substring(0, 16);
    }
    document.getElementById('m-blot-datetime').value = dtVal;
    document.getElementById('m-blot-location').value = b.location;
    document.getElementById('m-blot-narrative').value = b.description || '';
    document.getElementById('m-blot-status').value = b.status;
    document.getElementById('m-blot-severity').value = b.severity || 'Medium';
    document.getElementById('m-blot-officer').value = b.assigned_officer || '';
    
    document.getElementById('complainants-container').innerHTML = '';
    document.getElementById('respondents-container').innerHTML = '';
    
    const complainants = b.participants.filter(p => p.role === 'complainant');
    const respondents = b.participants.filter(p => p.role === 'respondent');
    
    if (complainants.length > 0) {
      complainants.forEach(c => addComplainantRow(c));
    } else {
      addComplainantRow();
    }
    
    if (respondents.length > 0) {
      respondents.forEach(r => addRespondentRow(r));
    } else {
      addRespondentRow();
    }
    
    document.getElementById('modal-blotter-title').textContent = 'Edit Incident Report';
    openModal('modal-add-blotter');
  } catch (e) {
    console.error("Failed to load blotter details", e);
    showToast('Failed to load incident details', 'error');
  }
}

function saveBlotter() {
  const id = document.getElementById('m-blot-id').value;
  
  const payload = {
    incident_type: document.getElementById('m-blot-type').value,
    incident_date: document.getElementById('m-blot-datetime').value.replace('T', ' '),
    location: document.getElementById('m-blot-location').value,
    description: document.getElementById('m-blot-narrative').value,
    status: document.getElementById('m-blot-status').value,
    severity: document.getElementById('m-blot-severity').value,
    assigned_officer: document.getElementById('m-blot-officer').value || null,
    complainants: [],
    respondents: []
  };
  
  if (!payload.incident_type || !payload.incident_date || !payload.location || !payload.description) {
    showToast('Required fields missing in Case Metadata', 'error');
    return;
  }
  
  const complainantRows = document.querySelectorAll('.complainant-row');
  if (complainantRows.length === 0) {
    showToast('At least one complainant is required', 'error');
    return;
  }
  
  for (let i = 0; i < complainantRows.length; i++) {
    const row = complainantRows[i];
    const rowId = row.id;
    const isResident = document.getElementById(`${rowId}-is-resident`).checked;
    
    if (isResident) {
      const searchVal = row.querySelector('.complainant-resident-search').value;
      const resId = getResidentIdFromInput(searchVal);
      if (!resId) {
        showToast(`Please select a valid resident for Complainant #${i+1}`, 'error');
        return;
      }
      payload.complainants.push({
        person_type: 'resident',
        resident_id: resId
      });
    } else {
      const name = row.querySelector('.complainant-name').value.trim();
      const contact = row.querySelector('.complainant-contact').value.trim();
      const address = row.querySelector('.complainant-address').value.trim();
      
      if (!name) {
        showToast(`Full name is required for non-resident Complainant #${i+1}`, 'error');
        return;
      }
      if (!address) {
        showToast(`Address is required for non-resident Complainant #${i+1}`, 'error');
        return;
      }
      payload.complainants.push({
        person_type: 'non_resident',
        full_name: name,
        contact_number: contact || null,
        address: address
      });
    }
  }
  
  const respondentRows = document.querySelectorAll('.respondent-row');
  if (respondentRows.length === 0) {
    showToast('At least one respondent is required', 'error');
    return;
  }
  
  for (let i = 0; i < respondentRows.length; i++) {
    const row = respondentRows[i];
    const rowId = row.id;
    const isResident = document.getElementById(`${rowId}-is-resident`).checked;
    
    if (isResident) {
      const searchVal = row.querySelector('.respondent-resident-search').value;
      const resId = getResidentIdFromInput(searchVal);
      if (!resId) {
        showToast(`Please select a valid resident for Respondent #${i+1}`, 'error');
        return;
      }
      payload.respondents.push({
        person_type: 'resident',
        resident_id: resId
      });
    } else {
      const name = row.querySelector('.respondent-name').value.trim();
      const contact = row.querySelector('.respondent-contact').value.trim();
      const address = row.querySelector('.respondent-address').value.trim();
      
      if (!name) {
        showToast(`Full name is required for non-resident Respondent #${i+1}`, 'error');
        return;
      }
      payload.respondents.push({
        person_type: 'non_resident',
        full_name: name,
        contact_number: contact || null,
        address: address || null
      });
    }
  }
  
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
function addCurfewViolatorRow(data = null) {
  const container = document.getElementById('curfew-violators-container');
  if (!container) return;

  const rowId = 'crf-violator-' + Date.now() + '-' + Math.floor(Math.random() * 1000);
  const isResident = data ? (data.person_type === 'resident') : true;

  const div = document.createElement('div');
  div.id = rowId;
  div.className = 'violator-row-block';
  div.style.cssText = 'background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:16px; position:relative;';

  div.innerHTML = `
    <button type="button" onclick="document.getElementById('${rowId}').remove()" style="position:absolute; right:12px; top:12px; border:none; background:transparent; color:#ef4444; font-size:18px; cursor:pointer;" title="Remove Violator">&times;</button>
    
    <div class="form-row" style="margin-bottom:12px;">
      <div class="form-group" style="flex: 0 0 180px;">
        <label>Participant Type</label>
        <select class="violator-person-type" onchange="toggleCurfewViolatorType('${rowId}')" style="width:100%;">
          <option value="resident" ${isResident ? 'selected' : ''}>Registered Resident</option>
          <option value="non_resident" ${!isResident ? 'selected' : ''}>Manual Non-Resident</option>
        </select>
      </div>
      
      <!-- Resident Selector Section -->
      <div class="form-group violator-resident-group" style="display: ${isResident ? 'block' : 'none'};">
        <label>Search Resident *</label>
        <input type="text" class="violator-resident-search" placeholder="Type resident name..." list="residents-datalist" value="${isResident && data ? (data.full_name + ' (ID: ' + data.resident_code + ')') : ''}" />
        <input type="hidden" class="violator-resident-id" value="${isResident && data ? data.resident_id : ''}" />
      </div>

      <!-- Manual Non-Resident Section -->
      <div class="form-group violator-manual-name-group" style="display: ${!isResident ? 'block' : 'none'};">
        <label>Full Name *</label>
        <input type="text" class="violator-manual-name" placeholder="Full Name" value="${!isResident && data ? data.full_name : ''}" />
      </div>
    </div>

    <div class="form-row violator-manual-details" style="display: ${!isResident ? 'flex' : 'none'}; gap:16px;">
      <div class="form-group">
        <label>Contact Number</label>
        <input type="text" class="violator-manual-contact" placeholder="Contact number" value="${data ? (data.contact_number || '') : ''}" />
      </div>
      <div class="form-group" style="flex:2;">
        <label>Address</label>
        <input type="text" class="violator-manual-address" placeholder="Address" value="${data ? (data.address || '') : ''}" />
      </div>
    </div>
  `;

  container.appendChild(div);

  // Bind input/change listeners for resident search autocomplete
  const searchInput = div.querySelector('.violator-resident-search');
  if (searchInput) {
    searchInput.addEventListener('input', function() {
      const val = this.value;
      const hiddenInput = div.querySelector('.violator-resident-id');
      const match = val.match(/\(ID:\s*([A-Za-z0-9\-]+)\)/i);
      if (match && match[1]) {
        const code = match[1];
        const resObj = residents.find(r => r.id === code);
        if (resObj) {
          hiddenInput.value = resObj.db_id; // Store numeric resident_id
        } else {
          hiddenInput.value = '';
        }
      } else {
        hiddenInput.value = '';
      }
    });
  }
}

function toggleCurfewViolatorType(rowId) {
  const row = document.getElementById(rowId);
  if (!row) return;

  const type = row.querySelector('.violator-person-type').value;
  const resGroup = row.querySelector('.violator-resident-group');
  const nameGroup = row.querySelector('.violator-manual-name-group');
  const detailsGroup = row.querySelector('.violator-manual-details');

  if (type === 'resident') {
    resGroup.style.display = 'block';
    nameGroup.style.display = 'none';
    detailsGroup.style.display = 'none';
  } else {
    resGroup.style.display = 'none';
    nameGroup.style.display = 'block';
    detailsGroup.style.display = 'flex';
  }
}

function openAddCurfewModal() {
  document.getElementById('m-crf-id').value = '';
  document.getElementById('m-crf-datetime').value = new Date().toISOString().slice(0, 16);
  document.getElementById('m-crf-location').value = '';
  document.getElementById('m-crf-type').value = 'Curfew breach';
  document.getElementById('m-crf-status').value = 'Pending';
  document.getElementById('m-crf-description').value = '';

  const container = document.getElementById('curfew-violators-container');
  if (container) container.innerHTML = '';
  addCurfewViolatorRow(); // Default row

  document.getElementById('modal-crf-title').textContent = 'Log Curfew Violation';
  openModal('modal-add-curfew');
}

async function editCurfew(id) {
  try {
    const res = await fetch(`api/curfew/read.php?id=${id}`);
    const data = await res.json();
    if (!data.success) {
      showToast(data.message, 'error');
      return;
    }
    const c = data.data.curfew;
    
    document.getElementById('m-crf-id').value = c.db_id;
    document.getElementById('m-crf-datetime').value = c.datetime ? c.datetime.replace(' ', 'T').slice(0, 16) : '';
    document.getElementById('m-crf-location').value = c.location;
    document.getElementById('m-crf-type').value = c.type;
    document.getElementById('m-crf-status').value = c.status;
    document.getElementById('m-crf-description').value = c.description;

    const container = document.getElementById('curfew-violators-container');
    if (container) container.innerHTML = '';

    if (c.violators && c.violators.length > 0) {
      c.violators.forEach(v => {
        addCurfewViolatorRow(v);
      });
    } else {
      addCurfewViolatorRow();
    }

    document.getElementById('modal-crf-title').textContent = 'Edit Curfew Violation';
    openModal('modal-add-curfew');
  } catch (err) {
    console.error(err);
    showToast('Failed to fetch curfew violation details', 'error');
  }
}

function saveCurfew() {
  const id = document.getElementById('m-crf-id').value;
  const datetime = document.getElementById('m-crf-datetime').value;
  const location = document.getElementById('m-crf-location').value.trim();
  const type = document.getElementById('m-crf-type').value;
  const status = document.getElementById('m-crf-status').value;
  const description = document.getElementById('m-crf-description').value.trim();

  if (!datetime || !location || !description) {
    showToast('Please fill in all required fields.', 'error');
    return;
  }

  const violators = [];
  const rows = document.querySelectorAll('.violator-row-block');
  
  if (rows.length === 0) {
    showToast('Please add at least one violator.', 'error');
    return;
  }

  let valid = true;
  rows.forEach(row => {
    const personType = row.querySelector('.violator-person-type').value;
    if (personType === 'resident') {
      const resSearch = row.querySelector('.violator-resident-search').value.trim();
      const residentId = row.querySelector('.violator-resident-id').value;
      if (!resSearch || !residentId) {
        showToast('Please select a valid registered resident.', 'error');
        valid = false;
        return;
      }
      violators.push({
        person_type: 'resident',
        resident_id: parseInt(residentId),
        full_name: resSearch.split(' (ID:')[0].trim()
      });
    } else {
      const name = row.querySelector('.violator-manual-name').value.trim();
      const contact = row.querySelector('.violator-manual-contact').value.trim();
      const address = row.querySelector('.violator-manual-address').value.trim();
      if (!name) {
        showToast('Please specify the full name of the manual violator.', 'error');
        valid = false;
        return;
      }
      violators.push({
        person_type: 'non_resident',
        full_name: name,
        contact_number: contact,
        address: address
      });
    }
  });

  if (!valid) return;

  const payload = {
    datetime: datetime,
    location: location,
    type: type,
    description: description,
    status: status,
    violators: violators
  };

  if (id) {
    payload.curfew_id = id;
    fetch('api/curfew/update.php', {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(d => {
      if (d.success) {
        showToast('Curfew violation record updated!', 'success');
        fetchCurfew();
        syncDashboardStats();
        closeAllModals();
      } else {
        showToast(d.message, 'error');
      }
    })
    .catch(err => {
      console.error(err);
      showToast('An error occurred while updating the record.', 'error');
    });
  } else {
    fetch('api/curfew/create.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(d => {
      if (d.success) {
        showToast('Curfew violation record created!', 'success');
        fetchCurfew();
        syncDashboardStats();
        closeAllModals();
      } else {
        showToast(d.message, 'error');
      }
    })
    .catch(err => {
      console.error(err);
      showToast('An error occurred while logging the violation.', 'error');
    });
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
function filterEmergency() {
  const q = document.getElementById('emergency-search')?.value || '';
  const type = document.getElementById('emergency-filter-type')?.value || '';
  const filtered = emergencyRecords.filter(e => {
    const matchQ = !q || 
      (e.type && e.type.toLowerCase().includes(q.toLowerCase())) ||
      (e.location && e.location.toLowerCase().includes(q.toLowerCase())) ||
      (e.description && e.description.toLowerCase().includes(q.toLowerCase())) ||
      (e.responders && e.responders.toLowerCase().includes(q.toLowerCase()));
    const matchT = !type || e.type === type;
    return matchQ && matchT;
  });
  
  const tb = document.getElementById('emergency-tbody');
  if(!tb) return;
  
  const cnt = document.getElementById('toolbar-count-emergency');
  if (cnt) cnt.textContent = filtered.length + ' incidents';

  tb.innerHTML = filtered.map(e => `<tr>
    <td><strong>${e.id}</strong></td>
    <td><span class="badge badge-orange" style="font-weight:600;">${e.type}</span></td>
    <td>${e.datetime}</td>
    <td>${e.location||'-'}</td>
    <td>${e.description||'-'}</td>
    <td>${e.responders||'-'}</td>
    <td>${e.action||'-'}</td>
    <td>${statusBadge(e.status)}</td>
    <td>
      <div class="tbl-actions">
        <button class="tbl-btn" onclick="editEmergency('${e.id}')" title="Edit">${iconEdit()}</button>
      </div>
    </td>
    </tr>`).join('');
}

function filterCurfew() {
  const q = document.getElementById('curfew-search')?.value || '';
  const type = document.getElementById('curfew-filter-type')?.value || '';
  const status = document.getElementById('curfew-filter-status')?.value || '';
  const filtered = curfewRecords.filter(c => {
    const matchQ = !q || 
      (c.id && c.id.toLowerCase().includes(q.toLowerCase())) ||
      (c.name && c.name.toLowerCase().includes(q.toLowerCase())) ||
      (c.location && c.location.toLowerCase().includes(q.toLowerCase())) ||
      (c.description && c.description.toLowerCase().includes(q.toLowerCase()));
    const matchT = !type || c.type === type;
    const matchS = !status || c.status === status;
    return matchQ && matchT && matchS;
  });
  renderCurfew(filtered);
}

function deleteCurfew(id) {
  if (!confirm('Are you sure you want to delete this curfew record?')) return;
  fetch('api/curfew/delete.php', {
    method: 'DELETE',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ curfew_id: id })
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      showToast('Curfew record deleted successfully', 'success');
      fetchCurfew();
      syncDashboardStats();
    } else {
      showToast(data.message, 'error');
    }
  })
  .catch(err => {
    console.error(err);
    showToast('An error occurred while deleting the record.', 'error');
  });
}
