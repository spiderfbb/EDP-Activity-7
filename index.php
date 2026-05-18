<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>BISMS – Barangay Information and Services Management System</title>
  <link rel="stylesheet" href="assets/css/styles.css" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
    rel="stylesheet" />
</head>

<body>

  <!-- ═══════════════════════════════════════════════
     LANDING PAGE
═══════════════════════════════════════════════ -->
  <div id="page-landing" class="page active">
    <div class="landing-bg">
      <div class="landing-overlay"></div>
      <div class="landing-content">
        <div class="landing-brand">
          <div class="brand-seal">
            <img src="assets/images/city-hall.png" alt="BarangayHub"
              style="width: 60px; height: 60px; object-fit: contain; filter: brightness(0) invert(1);" />
          </div>
          <div class="brand-text">
            <h1>BarangayHub</h1>
            <p>Barangay Information and Services Management System</p>
            <span class="brand-sub">Local Government Unit of Victory Village North, Legazpi City</span>
          </div>
        </div>

        <div class="auth-card" id="auth-card">
          <!-- Login Form -->
          <div id="form-login" class="auth-form active">
            <div class="auth-header">
              <h2>Sign In</h2>
              <p>Access your barangay management portal</p>
            </div>
            <div class="form-group">
              <label>Email Address</label>
              <div class="input-icon">
                <svg viewBox="0 0 24 24">
                  <path
                    d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"
                    fill="currentColor" />
                </svg>
                <input type="email" id="login-email" placeholder="admin@barangay.gov.ph" value="" />
              </div>
            </div>
            <div class="form-group">
              <label>Password</label>
              <div class="input-icon">
                <svg viewBox="0 0 24 24">
                  <path
                    d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"
                    fill="currentColor" />
                </svg>
                <input type="password" id="login-password" placeholder="" value="" />
                <button type="button" class="toggle-pw" onclick="togglePw('login-password',this)">
                  <svg viewBox="0 0 24 24">
                    <path
                      d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"
                      fill="currentColor" />
                  </svg>
                </button>
              </div>
            </div>
            <div class="form-row-split">
              <label class="checkbox-label"><input type="checkbox" /> Remember me</label>
              <a href="#" class="link-sm" onclick="showForm('form-recovery')">Forgot Password?</a>
            </div>
            <div id="login-error" class="form-error hidden"></div>
            <button class="btn-primary full" onclick="doLogin()">Sign In to BarangayHub</button>
            <div class="auth-switch">Don't have an account? <a href="#" onclick="showForm('form-register')">Register
                here</a></div>
          </div>

          <!-- Register Form -->
          <div id="form-register" class="auth-form">
            <div class="auth-header">
              <h2>Create Account</h2>
              <p>Register for system access</p>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label>First Name</label>
                <div class="input-icon">
                  <svg viewBox="0 0 24 24">
                    <path
                      d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"
                      fill="currentColor" />
                  </svg>
                  <input type="text" id="reg-fname" placeholder="First Name" />
                </div>
              </div>
              <div class="form-group">
                <label>Last Name</label>
                <div class="input-icon">
                  <svg viewBox="0 0 24 24">
                    <path
                      d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"
                      fill="currentColor" />
                  </svg>
                  <input type="text" id="reg-lname" placeholder="Last Name" />
                </div>
              </div>
            </div>
            <div class="form-group">
              <label>Role</label>
              <select id="reg-role"
                style="width: 100%; padding: 10px 12px; border: 1.5px solid var(--gray-200); border-radius: var(--radius-sm); font-size: 14px; color: var(--gray-800); background: var(--white);">
                <option value="Barangay Admin">Barangay Admin</option>
                <option value="Barangay Captain">Barangay Captain</option>
                <option value="Barangay Secretary">Barangay Secretary</option>
                <option value="Barangay Tanod">Barangay Tanod</option>
                <option value="Clerk">Clerk</option>
              </select>
            </div>
            <div class="form-group">
              <label>Email Address</label>
              <div class="input-icon">
                <svg viewBox="0 0 24 24">
                  <path
                    d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"
                    fill="currentColor" />
                </svg>
                <input type="email" id="reg-email" placeholder="your@email.com" />
              </div>
            </div>
            <div class="form-group">
              <label>Password</label>
              <div class="input-icon">
                <svg viewBox="0 0 24 24">
                  <path
                    d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2z"
                    fill="currentColor" />
                </svg>
                <input type="password" id="reg-password" placeholder="Min. 8 characters" />
                <button type="button" class="toggle-pw" onclick="togglePw('reg-password',this)">
                  <svg viewBox="0 0 24 24">
                    <path
                      d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"
                      fill="currentColor" />
                  </svg>
                </button>
              </div>
            </div>
            <div class="form-group">
              <label>Confirm Password</label>
              <div class="input-icon">
                <svg viewBox="0 0 24 24">
                  <path
                    d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2z"
                    fill="currentColor" />
                </svg>
                <input type="password" id="reg-confirm" placeholder="Re-enter password" />
                <button type="button" class="toggle-pw" onclick="togglePw('reg-confirm',this)">
                  <svg viewBox="0 0 24 24">
                    <path
                      d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"
                      fill="currentColor" />
                  </svg>
                </button>
              </div>
            </div>
            <div class="form-group">
              <label>Security Question</label>
              <select id="reg-secq">
                <option value="">Select a security question</option>
                <option value="pet">What was the name of your first pet?</option>
                <option value="school">What elementary school did you attend?</option>
                <option value="mother">What is your mother's maiden name?</option>
                <option value="city">In what city were you born?</option>
              </select>
            </div>
            <div class="form-group">
              <label>Security Answer</label>
              <div class="input-icon">
                <svg viewBox="0 0 24 24">
                  <path
                    d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 17h-2v-2h2v2zm2.07-7.75l-.9.92C13.45 12.9 13 13.5 13 15h-2v-.5c0-1.1.45-2.1 1.17-2.83l1.24-1.26c.37-.36.59-.86.59-1.41 0-1.1-.9-2-2-2s-2 .9-2 2H8c0-2.21 1.79-4 4-4s4 1.79 4 4c0 .88-.36 1.68-.93 2.25z"
                    fill="currentColor" />
                </svg>
                <input type="text" id="reg-secanswer" placeholder="Your answer" />
              </div>
            </div>
            <div id="reg-error" class="form-error hidden"></div>
            <button class="btn-primary full" onclick="doRegister()">Create Account</button>
            <div class="auth-switch">Already have an account? <a href="#" onclick="showForm('form-login')">Sign in</a>
            </div>
          </div>

          <!-- Password Recovery -->
          <div id="form-recovery" class="auth-form">
            <div class="auth-header">
              <h2>Password Recovery</h2>
              <p>Reset your account password</p>
            </div>
            <div id="recovery-step-1">
              <div class="form-group">
                <label>Registered Email Address</label>
                <div class="input-icon">
                  <svg viewBox="0 0 24 24">
                    <path
                      d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"
                      fill="currentColor" />
                  </svg>
                  <input type="email" id="rec-email" placeholder="Enter your email" />
                </div>
              </div>
              <div id="rec-error" class="form-error hidden"></div>
              <button class="btn-primary full" onclick="recoveryStep1()">Continue</button>
            </div>
            <div id="recovery-step-2" class="hidden">
              <div class="form-group">
                <label>Security Question</label>
                <p id="rec-question" class="security-question-text"></p>
              </div>
              <div class="form-group">
                <label>Your Answer</label>
                <input type="text" id="rec-answer" placeholder="Enter your answer" />
              </div>
              <div id="rec-error-2" class="form-error hidden"></div>
              <button class="btn-primary full" onclick="recoveryStep2()">Verify Answer</button>
            </div>
            <div id="recovery-step-3" class="hidden">
              <div class="form-group">
                <label>New Password</label>
                <div class="input-icon">
                  <svg viewBox="0 0 24 24">
                    <path
                      d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2z"
                      fill="currentColor" />
                  </svg>
                  <input type="password" id="rec-newpw" placeholder="New password" />
                  <button type="button" class="toggle-pw" onclick="togglePw('rec-newpw',this)">
                    <svg viewBox="0 0 24 24">
                      <path
                        d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"
                        fill="currentColor" />
                    </svg>
                  </button>
                </div>
              </div>
              <div class="form-group">
                <label>Confirm New Password</label>
                <div class="input-icon">
                  <svg viewBox="0 0 24 24">
                    <path
                      d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2z"
                      fill="currentColor" />
                  </svg>
                  <input type="password" id="rec-confirmpw" placeholder="Confirm new password" />
                  <button type="button" class="toggle-pw" onclick="togglePw('rec-confirmpw',this)">
                    <svg viewBox="0 0 24 24">
                      <path
                        d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"
                        fill="currentColor" />
                    </svg>
                  </button>
                </div>
              </div>
              <div id="rec-error-3" class="form-error hidden"></div>
              <button class="btn-primary full" onclick="recoveryStep3()">Reset Password</button>
            </div>
            <div class="auth-switch"><a href="#" onclick="showForm('form-login')">← Back to Sign In</a></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- ═══════════════════════════════════════════════
     MAIN APP SHELL
═══════════════════════════════════════════════ -->
  <div id="page-app" class="page">

    <!-- LEFT SIDEBAR -->
    <aside class="sidebar" id="sidebar">
      <div class="sidebar-brand">
        <div class="sidebar-logo">
          <img src="assets/images/city-hall.png" alt="Logo"
            style="width: 30px; height: 30px; object-fit: contain; filter: brightness(0) invert(1);" />
        </div>
        <div>
          <span class="sidebar-title">BarangayHub</span>
          <span class="sidebar-subtitle">Barangay Portal</span>
        </div>
      </div>

      <nav class="sidebar-nav">
        <div class="nav-section-label">Main</div>
        <a href="#" class="nav-item active" data-module="dashboard" onclick="switchModule('dashboard',this)">
          <svg viewBox="0 0 24 24">
            <path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z" fill="currentColor" />
          </svg>
          <span>Dashboard</span>
        </a>
        <a href="#" class="nav-item" data-module="residents" onclick="switchModule('residents',this)">
          <svg viewBox="0 0 24 24">
            <path
              d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"
              fill="currentColor" />
          </svg>
          <span>Residents</span>
        </a>
        <a href="#" class="nav-item" data-module="blotter" onclick="switchModule('blotter',this)">
          <svg viewBox="0 0 24 24">
            <path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-2 16l-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z"
              fill="currentColor" />
          </svg>
          <span>Blotter / Incidents</span>
        </a>
        <a href="#" class="nav-item" data-module="clearance" onclick="switchModule('clearance',this)">
          <svg viewBox="0 0 24 24">
            <path
              d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"
              fill="currentColor" />
          </svg>
          <span>Clearance & Certs</span>
        </a>
        <a href="#" class="nav-item" data-module="emergency" onclick="switchModule('emergency',this)">
          <svg viewBox="0 0 24 24">
            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 15h-2v-2h2v2zm0-4h-2V7h2v6z"
              fill="currentColor" />
          </svg>
          <span>Emergency Incidents</span>
        </a>
        <a href="#" class="nav-item" data-module="curfew" onclick="switchModule('curfew',this)">
          <svg viewBox="0 0 24 24">
            <path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zm4.24 16L12 15.45 7.77 18l1.12-4.81-3.73-3.23 4.92-.42L12 5l1.92 4.53 4.92.42-3.73 3.23L16.23 18z"
              fill="currentColor" />
          </svg>
          <span>Curfew Violations</span>
        </a>
        <div class="nav-section-label">System</div>
        <a href="#" class="nav-item" data-module="about" onclick="switchModule('about',this)">
          <svg viewBox="0 0 24 24">
            <path d="M11 18h2v-2h-2v2zm1-16C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm0-14c-2.21 0-4 1.79-4 4h2c0-1.1.9-2 2-2s2 .9 2 2c0 2-3 1.75-3 5h2c0-2.25 3-2.5 3-5 0-2.21-1.79-4-4-4z"
              fill="currentColor" />
          </svg>
          <span>About BarangayHub</span>
        </a>
      </nav>

      <div class="sidebar-footer">
        <div class="sidebar-user">
          <div class="user-avatar" id="profile-avatar-display">A</div>
          <div class="user-info">
            <span class="user-name" id="profile-name">Admin User</span>
            <span class="user-role">Barangay Secretary</span>
          </div>
          <button class="btn-icon" onclick="doLogout()" title="Logout">
            <svg viewBox="0 0 24 24">
              <path
                d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"
                fill="currentColor" />
            </svg>
          </button>
        </div>
      </div>
    </aside>

    <!-- MAIN WRAPPER -->
    <div class="main-wrapper" id="main-wrapper">

      <!-- TOP HEADER -->
      <header class="topbar">
        <div class="topbar-left">
          <button class="btn-icon menu-toggle" onclick="toggleSidebar()">
            <svg viewBox="0 0 24 24">
              <path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z" fill="currentColor" />
            </svg>
          </button>
          <div class="breadcrumb" id="breadcrumb">
            <span>BarangayHub</span>
            <svg viewBox="0 0 24 24" class="breadcrumb-sep">
              <path d="M10 6L8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z" fill="currentColor" />
            </svg>
            <span id="breadcrumb-current">Dashboard</span>
          </div>
        </div>
        <div class="topbar-right">
          <button class="btn-icon notif-btn" onclick="toggleNotif()">
            <svg viewBox="0 0 24 24">
              <path
                d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6v-5c0-3.07-1.64-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.63 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"
                fill="currentColor" />
            </svg>
            <span class="notif-dot"></span>
          </button>
          <div class="topbar-date" id="topbar-date"></div>
        </div>
      </header>

      <!-- ─── CONTENT AREA ─── -->
      <div class="content-wrap">
        <div class="content-main" id="content-main">

          <!-- ══ DASHBOARD MODULE ══ -->
          <div id="module-dashboard" class="module active">
            <div class="module-header">
              <div>
                <h1 class="module-title">Dashboard Overview</h1>
                <p class="module-desc">Real-time summary of barangay records and activities</p>
              </div>
              <div class="module-actions">
                <button class="btn-secondary" onclick="switchModule('residents'); openModal('modal-add-resident')">
                  <svg viewBox="0 0 24 24">
                    <path
                      d="M15 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm-9-2V7H4v3H1v2h3v3h2v-3h3v-2H6zm9 4c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"
                      fill="currentColor" />
                  </svg>
                  Add Resident
                </button>
                <button class="btn-secondary" onclick="switchModule('blotter'); openModal('modal-add-blotter')">
                  <svg viewBox="0 0 24 24">
                    <path d="M14 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V8l-6-6zm-1 7V3.5L18.5 9H13z"
                      fill="currentColor" />
                  </svg>
                  New Blotter
                </button>
              </div>
            </div>

            <!-- KPI Cards -->
            <div class="kpi-grid">
              <div class="kpi-card kpi-blue">
                <div class="kpi-icon"><svg viewBox="0 0 24 24">
                    <path
                      d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"
                      fill="currentColor" />
                  </svg></div>
                <div class="kpi-data">
                  <span class="kpi-value" id="kpi-total-residents">248</span>
                  <span class="kpi-label">Total Residents</span>

                </div>
              </div>
              <div class="kpi-card kpi-red">
                <div class="kpi-icon"><svg viewBox="0 0 24 24">
                    <path
                      d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"
                      fill="currentColor" />
                  </svg></div>
                <div class="kpi-data">
                  <span class="kpi-value" id="kpi-active-blotter">7</span>
                  <span class="kpi-label">Active Blotter Cases</span>

                </div>
              </div>
              <div class="kpi-card kpi-orange">
                <div class="kpi-icon"><svg viewBox="0 0 24 24">
                    <path
                      d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"
                      fill="currentColor" />
                  </svg></div>
                <div class="kpi-data">
                  <span class="kpi-value" id="kpi-revenue">₱ 0.00</span>
                  <span class="kpi-label">Clearance Revenue</span>

                </div>
              </div>
              <div class="kpi-card kpi-purple">
                <div class="kpi-icon"><svg viewBox="0 0 24 24">
                    <path
                      d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm0 4l5 2.18V11c0 3.5-2.33 6.79-5 7.93-2.67-1.14-5-4.43-5-7.93V7.18L12 5z"
                      fill="currentColor" />
                  </svg></div>
                <div class="kpi-data">
                  <span class="kpi-value" id="kpi-crime-stats">14</span>
                  <span class="kpi-label">Crime Statistics</span>

                </div>
              </div>
              <div class="kpi-card kpi-teal">
                <div class="kpi-icon"><svg viewBox="0 0 24 24">
                    <path
                      d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zm4.24 16L12 15.45 7.77 18l1.12-4.81-3.73-3.23 4.92-.42L12 5l1.92 4.53 4.92.42-3.73 3.23L16.23 18z"
                      fill="currentColor" />
                  </svg></div>
                <div class="kpi-data">
                  <span class="kpi-value" id="kpi-curfew">31</span>
                  <span class="kpi-label">Curfew Violations</span>

                </div>
              </div>
              <div class="kpi-card kpi-green">
                <div class="kpi-icon"><svg viewBox="0 0 24 24">
                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 14.5v-9l6 4.5-6 4.5z"
                      fill="currentColor" />
                  </svg></div>
                <div class="kpi-data">
                  <span class="kpi-value" id="kpi-emergency">89</span>
                  <span class="kpi-label">Emergency Recorded (Month)</span>

                </div>
              </div>
            </div>

            <!-- Charts Row -->
            <div class="charts-row">
              <div class="chart-card">
                <div class="chart-header">
                  <h3>Clearance Revenue (2025)</h3>
                  <select class="chart-filter">
                    <option>All Types</option>
                    <option>Blotter</option>
                    <option>Emergency</option>
                  </select>
                </div>
                <div class="chart-body">
                  <div class="bar-chart" id="bar-chart-incidents"></div>
                </div>
              </div>
              <div class="chart-card chart-small">
                <div class="chart-header">
                  <h3>Incident Breakdown</h3>
                </div>
                <div class="chart-body">
                  <div class="donut-chart" id="donut-chart"></div>
                  <div class="donut-legend">
                    <div class="legend-item"><span class="dot dot-blue"></span>Domestic (32%)</div>
                    <div class="legend-item"><span class="dot dot-red"></span>Physical Injury (24%)</div>
                    <div class="legend-item"><span class="dot dot-orange"></span>Property (18%)</div>
                    <div class="legend-item"><span class="dot dot-teal"></span>Noise (15%)</div>
                    <div class="legend-item"><span class="dot dot-gray"></span>Other (11%)</div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Recent Activity -->
            <div class="section-card">
              <div class="section-card-header">
                <h3>Recent Activity</h3>
                <button class="btn-link"
                  onclick="switchModule('blotter',document.querySelector('[data-module=blotter]'))">View all blotter
                  →</button>
              </div>
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Case #</th>
                    <th>Type</th>
                    <th>Complainant</th>
                    <th>Date/Time</th>
                    <th>Status</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody id="dashboard-recent-blotter"></tbody>
              </table>
            </div>
          </div>

          <!-- ══ RESIDENTS MODULE ══ -->
          <div id="module-residents" class="module">
            <div class="module-header">
              <div>
                <h1 class="module-title">Resident Management</h1>
                <p class="module-desc">Manage barangay resident records and household information</p>
              </div>
              <div class="module-actions">
                <a href="api/reports/export_data.php?type=residents" class="btn-secondary" data-export-module="residents">
                  <svg viewBox="0 0 24 24">
                    <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" fill="currentColor" />
                  </svg>
                  Export Excel
                </a>
                <button class="btn-primary" onclick="openAddResidentModal()">
                  <svg viewBox="0 0 24 24">
                    <path
                      d="M15 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm-9-2V7H4v3H1v2h3v3h2v-3h3v-2H6zm9 4c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"
                      fill="currentColor" />
                  </svg>
                  Add Resident
                </button>
              </div>
            </div>
            <div class="module-toolbar">
              <div class="search-box">
                <svg viewBox="0 0 24 24">
                  <path
                    d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"
                    fill="currentColor" />
                </svg>
                <input type="text" id="resident-search" placeholder="Search by name, address, contact…"
                  oninput="filterResidents()" />
              </div>
              <select id="res-filter-purok" class="filter-select" onchange="filterResidents()">
                <option value="">All Purok</option>
                <option>Purok 1</option>
                <option>Purok 2</option>
                <option>Purok 3</option>
                <option>Purok 4</option>
                <option>Purok 5</option>
              </select>
              <select id="res-filter-status" class="filter-select" onchange="filterResidents()">
                <option value="">All Status</option>
                <option>Active</option>
                <option>Inactive</option>
                <option>Deceased</option>
              </select>
              <select id="res-filter-age" class="filter-select" onchange="filterResidents()">
                <option value="">All Ages</option>
                <option>Minor (0-17)</option>
                <option>Adult (18-59)</option>
                <option>Senior (60+)</option>
              </select>
              <select id="res-sort" class="filter-select" onchange="sortResidents()">
                <option value="az">Name A–Z</option>
                <option value="za">Name Z–A</option>
                <option value="newest">Newest Added</option>
                <option value="oldest">Oldest Added</option>
                <option value="youngest">Youngest First</option>
                <option value="oldest-age">Oldest First</option>
                <option value="purok">Sort by Purok</option>
              </select>
              <span class="record-count" id="resident-count"></span>
            </div>
            <div class="table-container">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Full Name</th>
                    <th>Age</th>
                    <th>Sex</th>
                    <th>Purok/Zone</th>
                    <th>Civil Status</th>
                    <th>Contact</th>
                    <th>Status</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="resident-tbody"></tbody>
              </table>
            </div>
          </div>

          <!-- ══ BLOTTER MODULE ══ -->
          <div id="module-blotter" class="module">
            <div class="module-header">
              <div>
                <h1 class="module-title">Blotter & Incident Reports</h1>
                <p class="module-desc">Track complaints, incidents, and case resolutions</p>
              </div>
              <div class="module-actions">
                <a href="api/reports/export_data.php?type=blotter" class="btn-secondary" data-export-module="blotter">
                  <svg viewBox="0 0 24 24">
                    <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" fill="currentColor" />
                  </svg>
                  Export Excel
                </a>
                <button class="btn-primary" onclick="openAddBlotterModal()">
                  <svg viewBox="0 0 24 24">
                    <path d="M14 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V8l-6-6zm-1 7V3.5L18.5 9H13z"
                      fill="currentColor" />
                  </svg>
                  New Blotter Record
                </button>
              </div>
            </div>
            <div class="module-toolbar">
              <div class="search-box">
                <svg viewBox="0 0 24 24">
                  <path
                    d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"
                    fill="currentColor" />
                </svg>
                <input type="text" id="blotter-search" placeholder="Search by complainant, type, location…"
                  oninput="filterBlotter()" />
              </div>
              <select id="blot-filter-type" class="filter-select" onchange="filterBlotter()">
                <option value="">All Types</option>
                <option>Domestic Dispute</option>
                <option>Physical Injury</option>
                <option>Property Damage</option>
                <option>Noise Complaint</option>
                <option>Theft</option>
                <option>Trespassing</option>
              </select>
              <select id="blot-filter-status" class="filter-select" onchange="filterBlotter()">
                <option value="">All Status</option>
                <option>Under Investigation</option>
                <option>Settled</option>
                <option>Dismissed</option>
                <option>Escalated</option>
              </select>
              <span class="record-count" id="blotter-count"></span>
            </div>
            <div class="table-container">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Case #</th>
                    <th>Complaint Type</th>
                    <th>Complainant</th>
                    <th>Person Reported</th>
                    <th>Date/Time</th>
                    <th>Location</th>
                    <th>Status</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="blotter-tbody"></tbody>
              </table>
            </div>
          </div>

          <!-- ══ CLEARANCE MODULE ══ -->
          <div id="module-clearance" class="module">
            <div class="module-header">
              <div>
                <h1 class="module-title">Clearance & Certificate Issuance</h1>
                <p class="module-desc">Manage barangay clearances and official certificates</p>
              </div>
              <div class="module-actions">
                <a href="api/reports/export_data.php?type=clearance" class="btn-secondary" data-export-module="clearance">
                  <svg viewBox="0 0 24 24">
                    <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" fill="currentColor" />
                  </svg>
                  Export Excel
                </a>
                <button class="btn-primary" onclick="openAddClearanceModal()">
                  <svg viewBox="0 0 24 24">
                    <path d="M14 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V8l-6-6zm-1 7V3.5L18.5 9H13z"
                      fill="currentColor" />
                  </svg>
                  Record Issuance
                </button>
              </div>
            </div>
            <div class="module-toolbar">
              <div class="search-box">
                <svg viewBox="0 0 24 24">
                  <path
                    d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"
                    fill="currentColor" />
                </svg>
                <input type="text" id="clearance-search" placeholder="Search by name, document type…"
                  oninput="filterClearance()" />
              </div>
              <select id="clear-filter-type" class="filter-select" onchange="filterClearance()">
                <option value="">All Document Types</option>
                <option>Barangay Clearance</option>
                <option>Certificate of Indigency</option>
                <option>Certificate of Residency</option>
                <option>Business Clearance</option>
                <option>Good Moral Certificate</option>
              </select>
              <span class="record-count" id="clearance-count"></span>
            </div>
            <div class="table-container">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Control #</th>
                    <th>Requestor</th>
                    <th>Document Type</th>
                    <th>Purpose</th>
                    <th>Date Issued</th>
                    <th>Fee (₱)</th>

                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="clearance-tbody"></tbody>
              </table>
            </div>
          </div>

          <!-- ══ EMERGENCY MODULE ══ -->
          <div id="module-emergency" class="module">
            <div class="module-header">
              <div>
                <h1 class="module-title">Emergency Incidents</h1>
                <p class="module-desc">Track and manage barangay emergency response and incident logs</p>
              </div>
              <div class="module-actions">
                <a href="api/reports/export_data.php?type=emergency" class="btn-secondary" data-export-module="emergency">
                  <svg viewBox="0 0 24 24">
                    <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" fill="currentColor" />
                  </svg>
                  Export Excel
                </a>
                <button class="btn-primary" onclick="openAddEmergencyModal()">
                  <svg viewBox="0 0 24 24">
                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 14.5v-9l6 4.5-6 4.5z"
                      fill="currentColor" />
                  </svg>
                  Log Emergency
                </button>
              </div>
            </div>

            <div class="module-toolbar">
              <div class="search-box">
                <svg viewBox="0 0 24 24">
                  <path
                    d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"
                    fill="currentColor" />
                </svg>
                <input type="text" placeholder="Search emergency incidents…" oninput="filterEmergency(this.value)" />
              </div>
              <select class="filter-select" onchange="filterEmergency(document.querySelector('#module-emergency input').value)">
                <option value="">All Types</option>
                <option>Fire</option>
                <option>Flood</option>
                <option>Accident</option>
                <option>Medical</option>
                <option>Crime</option>
              </select>
            </div>
            <div class="table-container">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Incident #</th>
                    <th>Type</th>
                    <th>Date/Time</th>
                    <th>Location</th>
                    <th>Description</th>
                    <th>Responders</th>
                    <th>Action Taken</th>
                    <th>Status</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="emergency-tbody"></tbody>
              </table>
            </div>
          </div>

          <!-- ══ CURFEW MODULE ══ -->
          <div id="module-curfew" class="module">
            <div class="module-header">
              <div>
                <h1 class="module-title">Curfew Violations</h1>
                <p class="module-desc">Record and track nighttime curfew violations and actions taken</p>
              </div>
              <div class="module-actions">
                <a href="api/reports/export_data.php?type=curfew" class="btn-secondary" data-export-module="curfew">
                  <svg viewBox="0 0 24 24">
                    <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" fill="currentColor" />
                  </svg>
                  Export Excel
                </a>
                <button class="btn-primary" onclick="openAddCurfewModal()">
                  <svg viewBox="0 0 24 24">
                    <path
                      d="M15 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm-9-2V7H4v3H1v2h3v3h2v-3h3v-2H6zm9 4c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"
                      fill="currentColor" />
                  </svg>
                  Log Curfew Violation
                </button>
              </div>
            </div>

            <div class="module-toolbar">
              <div class="search-box">
                <svg viewBox="0 0 24 24">
                  <path
                    d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"
                    fill="currentColor" />
                </svg>
                <input type="text" placeholder="Search curfew violations…" oninput="filterCurfew(this.value)" />
              </div>
            </div>
            <div class="table-container">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Record #</th>
                    <th>Name</th>
                    <th>Age</th>
                    <th>Date/Time</th>
                    <th>Location</th>
                    <th>Action Taken</th>
                    <th>Guardian Notified</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="curfew-tbody"></tbody>
              </table>
            </div>
          </div>

          <!-- ══ ABOUT MODULE ══ -->
          <div id="module-about" class="module">
            <div class="module-header">
              <div>
                <h1 class="module-title">About BarangayHub</h1>
                <p class="module-desc">System information, version details, and developer credits</p>
              </div>
            </div>
            <div class="about-grid">
              <div class="about-card about-main">
                <div class="about-seal"
                  style="background: var(--primary); display: flex; align-items: center; justify-content: center; width: 100px; height: 100px; border-radius: 50%;">
                  <img src="city-hall.png" alt="BarangayHub"
                    style="width: 60px; height: 60px; object-fit: contain; filter: brightness(0) invert(1);" />
                </div>
                <div class="about-main-text">
                  <h2>Barangay Information and Services Management System</h2>
                  <span class="about-version-badge">Version 2.1.0 — April 2025</span>
                  <p>BarangayHub is a comprehensive digital governance platform designed to modernize
                    barangay-level
                    administration in the Philippines. It centralizes resident records, incident management, document
                    issuance, and operational reporting into a single, efficient web-based interface.</p>
                  <p>Built to align with the Department of the Interior and Local Government (DILG) digitalization
                    initiatives, BarangayHub empowers barangay officials to serve their constituents faster, more
                    accurately,
                    and with greater accountability.</p>
                </div>
              </div>
              <div class="about-card">
                <h3>System Purpose</h3>
                <ul class="about-list">
                  <li>Centralized management of resident profiles and household data</li>
                  <li>Digital recording and tracking of blotter and incident cases</li>
                  <li>Streamlined issuance of barangay clearances and certificates</li>
                  <li>Real-time monitoring of emergency incidents and curfew violations</li>
                  <li>Data-driven reporting for barangay council decision-making</li>
                  <li>Compliance with DILG digitalization mandates and standards</li>
                </ul>
              </div>
              <div class="about-card">
                <h3>Technical Information</h3>
                <table class="about-table">
                  <tr>
                    <td>System Name</td>
                    <td><strong>BarangayHub v2.1.0</strong></td>
                  </tr>
                  <tr>
                    <td>Platform</td>
                    <td>Web-Based (HTML5 / CSS3 / JS)</td>
                  </tr>
                  <tr>
                    <td>Architecture</td>
                    <td>Single-Page Application (SPA)</td>
                  </tr>
                  <tr>
                    <td>Data Storage</td>
                    <td>Client-Side (Static Dataset)</td>
                  </tr>
                  <tr>
                    <td>Compatibility</td>
                    <td>Chrome, Firefox, Edge, Safari</td>
                  </tr>
                  <tr>
                    <td>Last Updated</td>
                    <td>April 20, 2025</td>
                  </tr>
                  <tr>
                    <td>License</td>
                    <td>Government Use — LGU Philippines</td>
                  </tr>
                </table>
              </div>
              <div class="about-card">
                <h3>Developer Information</h3>
                <div class="dev-info">
                  <div class="dev-avatar">LGU</div>
                  <div>
                    <strong>LGU Digital Services Division</strong>
                    <span>Information Technology Office</span>
                    <span>Local Government Unit — Barangay Operations</span>
                    <span>Bicol Region, Philippines</span>
                  </div>
                </div>
                <div class="about-contact">
                  <span>📧 itsupport@barangay.gov.ph</span>
                  <span>📞 (054) 123-4567</span>
                  <span>🌐 www.barangay.gov.ph/barangayconnect</span>
                </div>
              </div>
            </div>
          </div>

        </div><!-- /content-main -->

        <!-- RIGHT CONTEXT PANEL -->
        <div class="context-panel" id="context-panel">
          <div class="panel-header">
            <h3 id="panel-title">Record Inspector</h3>
            <button class="btn-icon" onclick="closePanel()">
              <svg viewBox="0 0 24 24">
                <path
                  d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"
                  fill="currentColor" />
              </svg>
            </button>
          </div>
          <div id="panel-content" class="panel-content">
            <div class="panel-placeholder">
              <svg viewBox="0 0 24 24">
                <path
                  d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"
                  fill="currentColor" />
              </svg>
              <p>Select a record to view details here</p>
            </div>
          </div>
        </div>
      </div><!-- /content-wrap -->
    </div><!-- /main-wrapper -->
  </div><!-- /page-app -->

  <!-- ═══════════════════════════════════════════════
     MODALS
═══════════════════════════════════════════════ -->
  <div class="modal-overlay" id="modal-overlay" onclick="closeAllModals()"></div>

  <!-- Add Resident Modal -->
  <div class="modal" id="modal-add-resident">
    <div class="modal-header">
      <h2 id="modal-resident-title">Add New Resident</h2>
      <button onclick="closeAllModals()" class="modal-close">×</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="m-res-id" />
      <div class="form-section">
        <h4 class="form-section-title">Basic Information</h4>
        <div class="form-row">
          <div class="form-group"><label>First Name *</label><input type="text" id="m-res-fname" placeholder="Juan" />
          </div>
          <div class="form-group"><label>Middle Name</label><input type="text" id="m-res-mname" placeholder="Rizal" />
          </div>
        </div>
        <div class="form-row">
          <div class="form-group"><label>Last Name *</label><input type="text" id="m-res-lname"
              placeholder="Dela Cruz" /></div>
          <div class="form-group"><label>Suffix</label>
            <select id="m-res-suffix">
              <option value="">None</option>
              <option>Jr.</option>
              <option>Sr.</option>
              <option>II</option>
              <option>III</option>
              <option>IV</option>
              <option>V</option>
              <option>MD</option>
              <option>PhD</option>
              <option>DDS</option>
              <option>DVM</option>
              <option>CPA</option>
              <option>RN</option>
              <option>Esq.</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group"><label>Date of Birth *</label><input type="date" id="m-res-dob"
              onchange="handleAgeChange()" /></div>
          <div class="form-group"><label>Sex *</label>
            <select id="m-res-sex">
              <option>Male</option>
              <option>Female</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group"><label>Civil Status</label>
            <select id="m-res-civil" onchange="handleCivilStatusChange()">
              <option>Single</option>
              <option>Married</option>
              <option>Widowed</option>
              <option>Separated</option>
            </select>
          </div>
          <div class="form-group"><label>Status</label>
            <select id="m-res-status">
              <option>Active</option>
              <option>Inactive</option>
              <option>Deceased</option>
            </select>
          </div>
        </div>

        <!-- Parent Info (Minors) -->
        <div id="parent-info-container"
          style="display:none; padding:12px; background:var(--gray-50); border-radius:6px; margin-bottom:12px;">
          <h4 style="margin-bottom:8px; font-size:14px; color:var(--gray-700)">Parent / Guardian Information</h4>
          <div class="form-group" style="position:relative;">
            <label>Search Resident or Type Name</label>
            <input type="text" id="m-res-parent-name" placeholder="Search parent name..." oninput="searchParent()" />
            <input type="hidden" id="m-res-parent-id" />
            <div id="parent-search-results" class="search-results"
              style="display:none; position:absolute; top:100%; left:0; width:100%; z-index:10; background:#fff; border:1px solid var(--border); border-radius:4px; max-height:150px; overflow-y:auto; box-shadow:0 4px 6px rgba(0,0,0,0.1);">
            </div>
          </div>
        </div>

        <!-- Partner Info -->
        <div id="partner-info-container"
          style="display:none; padding:12px; background:var(--gray-50); border-radius:6px; margin-bottom:12px;">
          <h4 style="margin-bottom:8px; font-size:14px; color:var(--gray-700)">Partner Information</h4>
          <div class="form-group" style="position:relative;">
            <label>Search Resident or Type Name</label>
            <input type="text" id="m-res-partner-name" placeholder="Search partner name..." oninput="searchPartner()" />
            <input type="hidden" id="m-res-partner-id" />
            <div id="partner-search-results" class="search-results"
              style="display:none; position:absolute; top:100%; left:0; width:100%; z-index:10; background:#fff; border:1px solid var(--border); border-radius:4px; max-height:150px; overflow-y:auto; box-shadow:0 4px 6px rgba(0,0,0,0.1);">
            </div>
          </div>
        </div>
      </div>

      <div class="form-section">
        <h4 class="form-section-title">Contact Details</h4>
        <div class="form-row">
          <div class="form-group"><label>Purok/Zone *</label>
            <select id="m-res-purok">
              <option>Purok 1</option>
              <option>Purok 2</option>
              <option>Purok 3</option>
              <option>Purok 4</option>
              <option>Purok 5</option>
            </select>
          </div>
          <div class="form-group"><label>Household ID</label><input type="text" id="m-res-hhid" placeholder="HH-001" />
          </div>
        </div>
        <div class="form-group"><label>Street/Full Address</label><input type="text" id="m-res-address"
            placeholder="123 Rizal Street" /></div>
        <div class="form-group"><label>Contact Number</label><input type="text" id="m-res-contact"
            placeholder="09XXXXXXXXX" /></div>
      </div>

      <div class="form-section">
        <h4 class="form-section-title">Work Information</h4>
        <div class="form-group"><label>Occupation Status</label>
          <select id="m-res-occ-status" onchange="handleOccupationChange()">
            <option>Unemployed</option>
            <option>Employed</option>
            <option>Self-Employed</option>
            <option>Student</option>
            <option>Other</option>
          </select>
        </div>

        <!-- Occupation Details -->
        <div id="occ-details-container"
          style="display:none; padding:12px; background:var(--gray-50); border-radius:6px; margin-top:12px;">
          <div id="occ-employer-group" style="display:none;">
            <div class="form-group">
              <label>Job Title / Specification</label>
              <input type="text" id="m-res-occ" placeholder="e.g. Farmer, Vendor, Manager" />
            </div>
            <div class="form-group">
              <label>Employer / Company</label>
              <input type="text" id="m-res-employer" placeholder="Company Name" />
            </div>
          </div>
          <div id="occ-school-group" style="display:none;">
            <div class="form-group">
              <label>School Name</label>
              <input type="text" id="m-res-school-name" placeholder="School Name" />
            </div>
            <div class="form-group">
              <label>School Address</label>
              <input type="text" id="m-res-school-address" placeholder="School Address" />
            </div>
          </div>
          <div id="occ-other-group" style="display:none;">
            <div class="form-group">
              <label>Specification (Please specify)</label>
              <input type="text" id="m-res-occ-other" placeholder="e.g. Freelancer, Part-time" />
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn-ghost" onclick="closeAllModals()">Cancel</button>
      <button class="btn-primary" id="btn-save-resident" onclick="saveResident()">Save Resident</button>
    </div>

  </div>

  <!-- Add Blotter Modal -->
  <div class="modal" id="modal-add-blotter">
    <div class="modal-header">
      <h2 id="modal-blotter-title">New Blotter Record</h2>
      <button onclick="closeAllModals()" class="modal-close">×</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="m-blot-id" />
      <div class="form-row">
        <div class="form-group"><label>Complaint Type *</label>
          <select id="m-blot-type">
            <option>Domestic Dispute</option>
            <option>Physical Injury</option>
            <option>Property Damage</option>
            <option>Noise Complaint</option>
            <option>Theft</option>
            <option>Trespassing</option>
            <option>Other</option>
          </select>
        </div>
        <div class="form-group"><label>Date/Time *</label><input type="datetime-local" id="m-blot-datetime" /></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Complainant *</label><input type="text" id="m-blot-complainant"
            placeholder="Full name" /></div>
        <div class="form-group"><label>Person Reported *</label><input type="text" id="m-blot-respondent"
            placeholder="Full name of person reported" /></div>
      </div>
      <div class="form-group"><label>Location</label><input type="text" id="m-blot-location"
          placeholder="Exact location of incident" /></div>
      <div class="form-group"><label>Incident Narrative</label><textarea id="m-blot-narrative" rows="3"
          placeholder="Describe the incident…"></textarea></div>
      <div class="form-group"><label>Status</label>
        <select id="m-blot-status">
          <option>Under Investigation</option>
          <option>Settled</option>
          <option>Dismissed</option>
          <option>Escalated</option>
        </select>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn-ghost" onclick="closeAllModals()">Cancel</button>
      <button class="btn-primary" onclick="saveBlotter()">File Blotter</button>
    </div>
  </div>

  <!-- Add Clearance Modal -->
  <div class="modal" id="modal-add-clearance">
    <div class="modal-header">
      <h2 id="modal-clearance-title">Record Issuance</h2>
      <button onclick="closeAllModals()" class="modal-close">×</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="m-clr-id" />
      <div class="form-row">
        <div class="form-group" style="position:relative;">
          <label>Requestor *</label>
          <input type="text" id="m-clr-name" placeholder="Search resident name..." oninput="searchClearanceRequestor()"
            autocomplete="off" />
          <input type="hidden" id="m-clr-resident-id" />
          <div id="clr-requestor-results"
            style="display:none; position:absolute; top:100%; left:0; width:100%; z-index:10; background:#fff; border:1px solid var(--gray-200); border-radius:4px; max-height:150px; overflow-y:auto; box-shadow:0 4px 6px rgba(0,0,0,0.1);">
          </div>
        </div>
        <div class="form-group"><label>Document Type *</label>
          <select id="m-clr-type">
            <option>Barangay Clearance</option>
            <option>Certificate of Indigency</option>
            <option>Certificate of Residency</option>
            <option>Business Clearance</option>
            <option>Good Moral Certificate</option>
          </select>
        </div>
      </div>
      <div class="form-group"><label>Purpose *</label><input type="text" id="m-clr-purpose"
          placeholder="e.g. Employment, Scholarship, Loan" /></div>
      <div class="form-row">
        <div class="form-group"><label>Date Issued</label><input type="date" id="m-clr-date" /></div>
        <div class="form-group"><label>Fee (₱)</label><input type="number" id="m-clr-fee" placeholder="0.00" value="50"
            step="0.01" /></div>
      </div>

    </div>
    <div class="modal-footer">
      <button class="btn-ghost" onclick="closeAllModals()">Cancel</button>
      <button class="btn-primary" id="btn-save-clearance" onclick="saveClearance()">Issue Document</button>
    </div>
  </div>

  <!-- Add Emergency Modal -->
  <div class="modal" id="modal-add-emergency">
    <div class="modal-header">
      <h2 id="modal-emg-title">Log Emergency Incident</h2>
      <button onclick="closeAllModals()" class="modal-close">×</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="m-emg-id" />
      <div class="form-row">
        <div class="form-group"><label>Incident Type *</label>
          <select id="m-emg-type">
            <option>Fire</option>
            <option>Flood</option>
            <option>Accident</option>
            <option>Medical</option>
            <option>Crime</option>
          </select>
        </div>
        <div class="form-group"><label>Date/Time</label><input type="datetime-local" id="m-emg-datetime" /></div>
      </div>
      <div class="form-group"><label>Location *</label><input type="text" id="m-emg-location"
          placeholder="Exact location" /></div>
      <div class="form-group"><label>Description</label><textarea id="m-emg-desc" rows="2"
          placeholder="Briefly describe the incident…"></textarea></div>
      <div class="form-row">
        <div class="form-group"><label>Responders</label><input type="text" id="m-emg-responders"
            placeholder="BFP, BDRRMC, etc." /></div>
        <div class="form-group"><label>Status</label>
          <select id="m-emg-status">
            <option>Ongoing</option>
            <option>Contained</option>
            <option>Resolved</option>
          </select>
        </div>
      </div>
      <div class="form-group"><label>Action Taken</label><input type="text" id="m-emg-action"
          placeholder="Describe response actions" /></div>
    </div>
    <div class="modal-footer">
      <button class="btn-ghost" onclick="closeAllModals()">Cancel</button>
      <button class="btn-primary" onclick="saveEmergency()">Log Incident</button>
    </div>
  </div>

  <!-- Add Curfew Modal -->
  <div class="modal" id="modal-add-curfew">
    <div class="modal-header">
      <h2 id="modal-crf-title">Log Curfew Violation</h2>
      <button onclick="closeAllModals()" class="modal-close">×</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="m-crf-id" />
      <div class="form-row">
        <div class="form-group"><label>Name of Violator *</label><input type="text" id="m-crf-name"
            placeholder="Full name" /></div>
        <div class="form-group"><label>Age</label><input type="number" id="m-crf-age" placeholder="Age" /></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Date/Time</label><input type="datetime-local" id="m-crf-datetime" /></div>
        <div class="form-group"><label>Location</label><input type="text" id="m-crf-location"
            placeholder="Where apprehended" /></div>
      </div>
      <div class="form-group"><label>Action Taken</label><input type="text" id="m-crf-action"
          placeholder="e.g. Released to guardian, Warning issued" /></div>
      <div class="form-group"><label>Guardian Notified</label>
        <select id="m-crf-guardian">
          <option>Yes</option>
          <option>No</option>
          <option>N/A</option>
        </select>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn-ghost" onclick="closeAllModals()">Cancel</button>
      <button class="btn-primary" onclick="saveCurfew()">Save Record</button>
    </div>
  </div>

  <!-- Toast Notification -->
  <div id="toast" class="toast hidden"></div>

  <script src="assets/js/script.js"></script>
</body>

</html>