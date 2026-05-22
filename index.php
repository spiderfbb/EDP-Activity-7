<?php
session_start();
if (isset($_SESSION['user_id'])) {
    try {
        require_once __DIR__ . '/config/DatabaseConnection.php';
        $db = DatabaseConnection::getInstance();
        $stmt = $db->conn->prepare("
            SELECT u.role_id, r.role_name, r.permissions, u.first_name, u.last_name, u.email
            FROM users u
            JOIN roles r ON u.role_id = r.role_id
            WHERE u.user_id = ?
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $_SESSION['role_id'] = $row['role_id'];
            $_SESSION['role_name'] = $row['role_name'];
            $_SESSION['first_name'] = $row['first_name'];
            $_SESSION['last_name'] = $row['last_name'];
            $_SESSION['email'] = $row['email'];
            $_SESSION['permissions'] = json_decode($row['permissions'], true) ?: [];
        }
    } catch (Exception $e) {
        // Silently fail if DB connection issues occur during initial render
    }
}
?>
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
  <div id="page-landing" class="page <?php echo isset($_SESSION['user_id']) ? '' : 'active'; ?>">
    <div class="landing-bg">
      <div class="landing-overlay"></div>
      <div class="landing-content">
        <div class="landing-brand">
          <div class="brand-seal">
            <img src="assets/images/city-hall.png" alt="BarangayHub"
              style="width: 60px; height: 60px; object-fit: contain;" />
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
  <div id="page-app" class="page <?php echo isset($_SESSION['user_id']) ? 'active' : ''; ?>" <?php echo isset($_SESSION['user_id']) ? 'style="display: flex;"' : ''; ?>>

    <!-- LEFT SIDEBAR -->
    <aside class="sidebar" id="sidebar">
      <div class="sidebar-brand">
        <div class="sidebar-logo">
          <img src="assets/images/city-hall.png" alt="Logo"
            style="width: 30px; height: 30px; object-fit: contain;" />
        </div>
        <div>
          <span class="sidebar-title">BarangayHub</span>
          <span class="sidebar-subtitle">Barangay Portal</span>
        </div>
      </div>

      <nav class="sidebar-nav">
        <!-- MAIN GROUP -->
        <div class="sidebar-nav-group-label">MAIN</div>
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
          <span>Residents List</span>
        </a>
        <a href="#" class="nav-item" data-module="clearance" onclick="switchModule('clearance',this)">
          <svg viewBox="0 0 24 24">
            <path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z" fill="currentColor"/>
          </svg>
          <span>Document Issuance</span>
        </a>
 
        <!-- PEACE & ORDER GROUP -->
        <div class="sidebar-nav-group-label">PEACE & ORDER</div>
        <a href="#" class="nav-item" data-module="blotter" onclick="switchModule('blotter',this)">
          <svg viewBox="0 0 24 24">
            <path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-2 16l-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z"
              fill="currentColor" />
          </svg>
          <span>Incident Reports</span>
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
 
        <!-- SYSTEM SETTINGS GROUP -->
        <div class="sidebar-nav-group-label">SYSTEM SETTINGS</div>
        <?php if (isset($_SESSION['permissions']) && in_array('system_settings', $_SESSION['permissions'])): ?>
        <a href="#" class="nav-item" data-module="users" onclick="switchModule('users',this)">
          <svg viewBox="0 0 24 24">
            <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z" fill="currentColor"/>
          </svg>
          <span>User Management</span>
        </a>
        <a href="#" class="nav-item" data-module="roles" onclick="switchModule('roles',this)">
          <svg viewBox="0 0 24 24">
            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 17h-2v-2h2v2zm2.07-7.75l-.9.92C13.45 12.9 13 13.5 13 15h-2v-.5c0-1.1.45-2.1 1.17-2.83l1.24-1.26c.37-.36.59-.86.59-1.41 0-1.1-.9-2-2-2s-2 .9-2 2H7c0-2.76 2.24-5 5-5s5 2.24 5 5c0 1.04-.42 1.99-1.07 2.25z" fill="currentColor"/>
          </svg>
          <span>Roles & Permissions</span>
        </a>
        <a href="#" class="nav-item" data-module="audit" onclick="switchModule('audit',this)">
          <svg viewBox="0 0 24 24">
            <path d="M13 3c-4.97 0-9 4.03-9 9H1l3.89 3.89.07.14L9 12H6c0-3.87 3.13-7 7-7s7 3.13 7 7-3.13 7-7 7c-1.93 0-3.68-.79-4.94-2.06l-1.42 1.42C8.27 19.99 10.51 21 13 21c4.97 0 9-4.03 9-9s-4.03-9-9-9zm-1 5v5l4.28 2.54.72-1.21-3.5-2.08V8H12z" fill="currentColor"/>
          </svg>
          <span>Audit Logs</span>
        </a>
        <?php endif; ?>
 
        <a href="#" class="nav-item" data-module="about" onclick="switchModule('about',this)">
          <svg viewBox="0 0 24 24">
            <path d="M11 18h2v-2h-2v2zm1-16C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm0-14c-2.21 0-4 1.79-4 4h2c0-1.1.9-2 2-2s2 .9 2 2c0 2-3 1.75-3 5h2c0-2.25 3-2.5 3-5 0-2.21-1.79-4-4-4z" fill="currentColor"/>
          </svg>
          <span>About Portal</span>
        </a>
      </nav>

      <div class="sidebar-footer">
        <div class="sidebar-user">
          <div class="user-avatar" id="profile-avatar-display"><?php echo isset($_SESSION['first_name']) ? strtoupper(substr($_SESSION['first_name'], 0, 1)) : 'A'; ?></div>
          <div class="user-info">
            <span class="user-name" id="profile-name"><?php echo isset($_SESSION['first_name']) ? (htmlspecialchars($_SESSION['first_name']) . ' ' . htmlspecialchars($_SESSION['last_name'])) : 'Admin User'; ?></span>
            <span class="user-role"><?php echo isset($_SESSION['role_name']) ? htmlspecialchars($_SESSION['role_name']) : 'Barangay Secretary'; ?></span>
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
          <div class="topbar-date" id="topbar-date"></div>
        </div>
      </header>

      <!-- ─── CONTENT AREA ─── -->
      <div class="content-wrap">
        <div class="content-main" id="content-main">

          <!-- ══ DASHBOARD MODULE ══ -->
          <div id="module-dashboard" class="module active">
            <?php
            $config = [
              'id' => 'dashboard',
              'title' => 'Dashboard Overview',
              'description' => 'Real-time summary of barangay records and activities',
              'count_label' => 'active modules',
              'icon' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>',
              'hide_count' => true,
              'hide_refresh' => true,
              'hide_controls_row' => true
            ];
            include 'templates/toolbar.php';
            ?>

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
                      d="M14 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm0-4H8V8h8v2z"
                      fill="currentColor" />
                  </svg></div>
                <div class="kpi-data">
                  <span class="kpi-value" id="kpi-active-blotter">7</span>
                  <span class="kpi-label">Active Incident Reports</span>

                </div>
              </div>
              <div class="kpi-card kpi-orange">
                <div class="kpi-icon"><svg viewBox="0 0 24 24">
                    <path
                      d="M18 6h-2c0-2.66-2.24-5-5-5s-5 2.34-5 5H6c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-7-3c1.66 0 3 1.34 3 3H8c0-1.66 1.34-3 3-3zm7 15H6V8h12v10zm-6-3c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2z"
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
                      d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm3.5-9c.83 0 1.5-.67 1.5-1.5S16.33 8 15.5 8 14 8.67 14 9.5s.67 1.5 1.5 1.5zm-7 0c.83 0 1.5-.67 1.5-1.5S9.33 8 8.5 8 7 8.67 7 9.5 7.67 11 8.5 11zm3.5 6.5c2.33 0 4.31-1.46 5.11-3.5H6.89c.8 2.04 2.78 3.5 5.11 3.5z"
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
                      d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10 10-4.5 10-10S17.5 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67z"
                      fill="currentColor" />
                  </svg></div>
                <div class="kpi-data">
                  <span class="kpi-value" id="kpi-curfew">31</span>
                  <span class="kpi-label">Curfew Violations</span>

                </div>
              </div>
              <div class="kpi-card kpi-green">
                <div class="kpi-icon"><svg viewBox="0 0 24 24">
                    <path d="M17 10.5V7c0-.55-.45-1-1-1H4c-.55 0-1 .45-1 1v10c0 .55.45 1 1 1h12c.55 0 1-.45 1-1v-3.5l4 4v-11l-4 4z"
                      fill="currentColor" />
                  </svg></div>
                <div class="kpi-data">
                  <span class="kpi-value" id="kpi-emergency">89</span>
                  <span class="kpi-label">Emergency Recorded (Month)</span>

                </div>
              </div>
            </div>



            <!-- Charts Row (Merged Analytics) -->
            <div class="charts-row" style="margin-top: 24px;">
              <div class="chart-card">
                <div class="chart-header">
                  <h3 id="chart-title">Incident Reports</h3>
                  <div style="display: flex; gap: 8px;">
                    <select class="chart-filter" id="chart-data-type" onchange="renderBarChart()">
                      <option value="incident">Incident Reports</option>
                      <option value="emergency">Emergency Incidents</option>
                      <option value="curfew">Curfew Violations</option>
                    </select>
                    <select class="chart-filter" id="chart-period" onchange="renderBarChart()">
                      <option value="daily">Daily</option>
                      <option value="weekly" selected>Weekly</option>
                      <option value="monthly">Monthly</option>
                    </select>
                  </div>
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
          </div>

          <!-- ══ RESIDENTS MODULE ══ -->
          <div id="module-residents" class="module">
            <div class="sub-tabs-bar">
              <button id="btn-tab-residents" class="sub-tab-btn active" onclick="switchResidentsTab('residents')">All Residents</button>
              <button id="btn-tab-officials" class="sub-tab-btn" onclick="switchResidentsTab('officials')">Barangay Officials</button>
              <button id="btn-tab-households" class="sub-tab-btn" onclick="switchResidentsTab('households')">Household Units</button>
            </div>

            <!-- Tab 1: All Residents -->
            <div id="tab-residents-content" class="tab-content">
              <?php
              $config = [
                'id' => 'residents',
                'title' => 'Resident Management',
                'description' => 'Comprehensive registry of all active barangay citizens, personal profiles, and family links',
                'count_label' => 'residents',
                'icon' => '<svg viewBox="0 0 24 24" width="24" height="24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z" fill="currentColor"/></svg>',
                'search' => [
                  'id' => 'resident-search',
                  'placeholder' => 'Search by name, address, contact...'
                ],
                'filters' => [
                  [
                    'id' => 'res-filter-purok',
                    'default_label' => 'All Purok',
                    'options' => ['Purok 1', 'Purok 2', 'Purok 3', 'Purok 4', 'Purok 5']
                  ],
                  [
                    'id' => 'res-filter-status',
                    'default_label' => 'All Status',
                    'options' => ['Active', 'Inactive', 'Deceased']
                  ],
                  [
                    'id' => 'res-filter-age',
                    'default_label' => 'All Ages',
                    'options' => [
                      ['value' => 'Minor', 'label' => 'Minor (0-17)'],
                      ['value' => 'Adult', 'label' => 'Adult (18-59)'],
                      ['value' => 'Senior', 'label' => 'Senior (60+)']
                    ]
                  ]
                ],
                'sorting' => [
                  'id' => 'res-sort',
                  'options' => [
                    'az' => 'Name A–Z',
                    'za' => 'Name Z–A',
                    'newest' => 'Newest Added',
                    'oldest' => 'Oldest Added',
                    'youngest' => 'Youngest First',
                    'oldest-age' => 'Oldest First',
                    'purok' => 'Sort by Purok'
                  ]
                ],
                'actions' => [
                  'add' => [
                    'label' => 'Add Resident',
                    'onclick' => 'openAddResidentModal()',
                    'role_required' => ['System Administrator', 'Barangay Secretary', 'Barangay Captain', 'Barangay Admin']
                  ],
                  'export' => [
                    'url' => 'api/reports/export_data.php?type=residents',
                    'role_required' => ['System Administrator', 'Barangay Secretary', 'Barangay Captain', 'Barangay Admin']
                  ]
                ]
              ];
              include 'templates/toolbar.php';
              ?>
              <div class="table-container">
                <table class="data-table">
                  <thead>
                    <tr>
                      <th style="width: 40px; text-align: center;"><input type="checkbox" class="header-select" /></th>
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

            <!-- Tab 2: Barangay Officials -->
            <div id="tab-officials-content" class="tab-content" style="display: none;">
              <?php
              $config = [
                'id' => 'officials',
                'title' => 'Barangay Officials',
                'description' => 'Manage active officials, terms of office, leadership hierarchy, and roles',
                'count_label' => 'officials',
                'icon' => '<svg viewBox="0 0 24 24" width="24" height="24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z" fill="currentColor"/></svg>',
                'search' => [
                  'id' => 'officials-search',
                  'placeholder' => 'Search by name, position...'
                ],
                'filters' => [
                  [
                    'id' => 'officials-filter-position',
                    'default_label' => 'All Positions',
                    'options' => ['Punong Barangay', 'Barangay Kagawad', 'SK Chairperson', 'Barangay Secretary', 'Barangay Treasurer']
                  ],
                  [
                    'id' => 'officials-filter-status',
                    'default_label' => 'All Status',
                    'options' => ['Active', 'Inactive']
                  ]
                ],
                'sorting' => [
                  'id' => 'officials-sort',
                  'options' => [
                    'position' => 'Sort by Position',
                    'name' => 'Sort by Name A-Z'
                  ]
                ],
                'actions' => [
                  'add' => [
                    'label' => 'Add Official',
                    'onclick' => 'openAddOfficialModal()',
                    'role_required' => ['System Administrator', 'Barangay Secretary', 'Barangay Captain', 'Barangay Admin']
                  ]
                ]
              ];
              include 'templates/toolbar.php';
              ?>
              <div class="table-container">
                <table class="data-table">
                  <thead>
                    <tr>
                      <th>Official ID</th>
                      <th>Full Name</th>
                      <th>Position</th>
                      <th>Contact Number</th>
                      <th>Status</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody id="officials-tbody"></tbody>
                </table>
              </div>
            </div>

            <!-- Tab 3: Household Units -->
            <div id="tab-households-content" class="tab-content" style="display: none;">
              <?php
              $config = [
                'id' => 'households',
                'title' => 'Household Units',
                'description' => 'Manage registered family compounds, household counts, and residential directories',
                'count_label' => 'households',
                'icon' => '<svg viewBox="0 0 24 24" width="24" height="24"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z" fill="currentColor"/></svg>',
                'search' => [
                  'id' => 'households-search',
                  'placeholder' => 'Search by household code, head name...'
                ],
                'sorting' => [
                  'id' => 'households-sort',
                  'options' => [
                    'code' => 'Sort by Code',
                    'members' => 'Sort by Member Count'
                  ]
                ]
              ];
              include 'templates/toolbar.php';
              ?>
              <div class="table-container">
                <table class="data-table">
                  <thead>
                    <tr>
                      <th>Household Code</th>
                      <th>Member Count</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody id="households-tbody"></tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- ══ BLOTTER MODULE ══ -->
          <div id="module-blotter" class="module">
            <?php
            $config = [
              'id' => 'blotter',
              'title' => 'Incident Reports',
              'count_label' => 'records',
              'icon' => '<svg viewBox="0 0 24 24" width="24" height="24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-2 10H7v-2h10v2zm0-4H7V7h10v2zm0 8H7v-2h10v2z" fill="currentColor"/></svg>',
              'search' => [
                'id' => 'blotter-search',
                'placeholder' => 'Search by complainant, type, location...'
              ],
              'filters' => [
                [
                  'id' => 'blotter-filter-type',
                  'default_label' => 'All Types',
                  'options' => ['Domestic Dispute', 'Physical Injury', 'Property Damage', 'Noise Complaint', 'Theft', 'Trespassing']
                ],
                [
                  'id' => 'blotter-filter-status',
                  'default_label' => 'All Status',
                  'options' => ['Under Investigation', 'Settled', 'Dismissed', 'Escalated']
                ]
              ],
              'sorting' => [
                'id' => 'blotter-sort',
                'options' => [
                  'newest' => 'Newest First',
                  'oldest' => 'Oldest First',
                  'type' => 'Sort by Type',
                  'complainant' => 'Sort by Complainant'
                ]
              ],
              'actions' => [
                'add' => [
                  'label' => 'New Incident Report',
                  'onclick' => 'openAddBlotterModal()',
                  'role_required' => ['Barangay Admin', 'Barangay Secretary']
                ],
                'export' => [
                  'url' => 'api/reports/export_data.php?type=blotter',
                  'role_required' => ['Barangay Admin', 'Barangay Secretary']
                ]
              ]
            ];
            include 'templates/toolbar.php';
            ?>
            <div class="table-container">
              <table class="data-table">
                <thead>
                  <tr>
                    <th style="width: 40px; text-align: center;"><input type="checkbox" class="header-select" /></th>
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
            <?php
            $config = [
              'id' => 'clearance',
              'title' => 'Clearance & Certificate Issuance',
              'count_label' => 'records',
              'icon' => '<svg viewBox="0 0 24 24" width="24" height="24"><path d="M14 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-4H8V8h5v2z" fill="currentColor"/></svg>',
              'search' => [
                'id' => 'clearance-search',
                'placeholder' => 'Search by name, document type...'
              ],
              'filters' => [
                [
                  'id' => 'clearance-filter-type',
                  'default_label' => 'All Document Types',
                  'options' => ['Barangay Clearance', 'Certificate of Indigency', 'Certificate of Residency', 'Business Clearance', 'Good Moral Certificate']
                ],
                [
                  'id' => 'clearance-filter-status',
                  'default_label' => 'All Status',
                  'options' => ['Pending', 'Approved', 'Released', 'Cancelled']
                ]
              ],
              'sorting' => [
                'id' => 'clearance-sort',
                'options' => [
                  'newest' => 'Newest First',
                  'oldest' => 'Oldest First',
                  'fee-desc' => 'Fee: High to Low',
                  'fee-asc' => 'Fee: Low to High',
                  'requestor' => 'Sort by Requestor'
                ]
              ],
              'actions' => [
                'add' => [
                  'label' => 'Record Issuance',
                  'onclick' => 'openAddClearanceModal()',
                  'role_required' => ['Barangay Admin', 'Barangay Secretary']
                ],
                'export' => [
                  'url' => 'api/reports/export_data.php?type=clearance',
                  'role_required' => ['Barangay Admin', 'Barangay Secretary']
                ]
              ]
            ];
            include 'templates/toolbar.php';
            ?>
            <div class="table-container">
              <table class="data-table">
                <thead>
                  <tr>
                    <th style="width: 40px; text-align: center;"><input type="checkbox" class="header-select" /></th>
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
            <?php
            $config = [
              'id' => 'emergency',
              'title' => 'Emergency Incidents',
              'count_label' => 'incidents',
              'description' => 'Track and manage barangay emergency response and incident logs',
              'icon' => '<svg viewBox="0 0 24 24" width="24" height="24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z" fill="currentColor"/></svg>',
              'search' => [
                'id' => 'emergency-search',
                'placeholder' => 'Search emergency incidents...'
              ],
              'filters' => [
                [
                  'id' => 'emergency-filter-type',
                  'default_label' => 'All Emergency Types',
                  'options' => ['Fire', 'Flood', 'Accident', 'Medical', 'Crime']
                ]
              ],
              'actions' => [
                'add' => [
                  'label' => 'Log Emergency',
                  'onclick' => 'openAddEmergencyModal()',
                  'role_required' => ['Barangay Admin', 'Barangay Secretary']
                ],
                'export' => [
                  'url' => 'api/reports/export_data.php?type=emergency',
                  'role_required' => ['Barangay Admin', 'Barangay Secretary']
                ]
              ]
            ];
            include 'templates/toolbar.php';
            ?>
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
            <?php
            $config = [
              'id' => 'curfew',
              'title' => 'Curfew Violations',
              'count_label' => 'records',
              'description' => 'Record and track nighttime curfew violations and actions taken',
              'icon' => '<svg viewBox="0 0 24 24" width="24" height="24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm.5-13H11v6l5.2 3.15.8-.13-1.5-3.02V7z" fill="currentColor"/></svg>',
              'search' => [
                'id' => 'curfew-search',
                'placeholder' => 'Search curfew violations...'
              ],
              'filters' => [
                [
                  'id' => 'curfew-filter-type',
                  'default_label' => 'All Violation Types',
                  'options' => ['Curfew breach', 'Loitering', 'Unlawful Assembly', 'Other curfew violation']
                ],
                [
                  'id' => 'curfew-filter-status',
                  'default_label' => 'All Statuses',
                  'options' => ['Pending', 'Warning Issued', 'Resolved', 'Escalated']
                ]
              ],
              'actions' => [
                'add' => [
                  'label' => 'Log Curfew Violation',
                  'onclick' => 'openAddCurfewModal()',
                  'role_required' => ['Barangay Admin', 'Barangay Secretary']
                ],
                'export' => [
                  'url' => 'api/reports/export_data.php?type=curfew',
                  'role_required' => ['Barangay Admin', 'Barangay Secretary']
                ]
              ]
            ];
            include 'templates/toolbar.php';
            ?>
            <div class="table-container">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Violation Code</th>
                    <th>Violator(s) Involved</th>
                    <th>Violation Type</th>
                    <th>Date/Time</th>
                    <th>Location</th>
                    <th>Status</th>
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
                  <img src="assets/images/city-hall.png" alt="BarangayHub"
                    style="width: 60px; height: 60px; object-fit: contain;" />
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

          <!-- ══ USER MANAGEMENT MODULE ══ -->
          <div id="module-users" class="module">
            <?php
            $config = [
              'id' => 'users',
              'title' => 'User Management',
              'description' => 'Manage system users, staff accounts, access levels, and account activity.',
              'count_label' => 'users',
              'icon' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
              'search' => [
                'id' => 'users-search',
                'placeholder' => 'Search users...'
              ],
              'filters' => [
                [
                  'id' => 'users-filter-role',
                  'default_label' => 'Filter by Role',
                  'options' => [
                    ['value' => '1', 'label' => 'Barangay Admin'],
                    ['value' => '2', 'label' => 'Barangay Secretary']
                  ]
                ],
                [
                  'id' => 'users-filter-status',
                  'default_label' => 'Filter by Status',
                  'options' => [
                    ['value' => 'Active', 'label' => 'Active'],
                    ['value' => 'Inactive', 'label' => 'Inactive'],
                    ['value' => 'Suspended', 'label' => 'Suspended'],
                    ['value' => 'Pending Verification', 'label' => 'Pending Verification']
                  ]
                ]
              ],
              'sorting' => [
                'id' => 'users-sort',
                'options' => [
                  'newest' => 'Newest First',
                  'oldest' => 'Oldest First',
                  'alpha' => 'Alphabetical',
                  'recently_active' => 'Recently Active'
                ]
              ],
              'actions' => [
                'add' => [
                  'label' => 'Add User',
                  'onclick' => 'openAddUserModal()',
                  'role_required' => 'Barangay Admin'
                ]
              ],
              'hide_refresh' => false
            ];
            include 'templates/toolbar.php';
            ?>
            <div class="table-container">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Avatar</th>
                    <th>Full Name</th>
                    <th>Email Address</th>
                    <th>Access Role</th>
                    <th>Account Status</th>
                    <th>Last Active</th>
                    <th>Created Date</th>
                    <th style="text-align:right;">Actions</th>
                  </tr>
                </thead>
                <tbody id="users-tbody"></tbody>
              </table>
            </div>
          </div>

          <!-- ══ ROLES & PERMISSIONS MODULE ══ -->
          <div id="module-roles" class="module">
            <?php
            $config = [
              'id' => 'roles',
              'title' => 'Roles & Permissions',
              'description' => 'Manage role types, access levels, and module permissions throughout the system.',
              'count_label' => 'roles',
              'icon' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>',
              'search' => [
                'id' => 'roles-search',
                'placeholder' => 'Search roles...'
              ],
              'filters' => [
                [
                  'id' => 'roles-filter-level',
                  'default_label' => 'Filter by Level',
                  'options' => [
                    ['value' => 'admin', 'label' => 'Administrator Access'],
                    ['value' => 'staff', 'label' => 'Staff Access']
                  ]
                ]
              ],
              'sorting' => [
                'id' => 'roles-sort',
                'options' => [
                  'name_asc' => 'Role Name (A-Z)',
                  'name_desc' => 'Role Name (Z-A)'
                ]
              ],
              'actions' => [
                'custom' => [
                  [
                    'label' => 'Reset Permissions',
                    'onclick' => 'resetSystemPermissions()',
                    'class' => 'toolbar-btn-secondary',
                    'icon' => '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/></svg>',
                    'role_required' => 'Barangay Admin'
                  ]
                ],
                'add' => [
                  'label' => 'Add Role',
                  'onclick' => 'openAddRoleModal()',
                  'role_required' => 'Barangay Admin'
                ]
              ],
              'hide_refresh' => false
            ];
            include 'templates/toolbar.php';
            ?>
            <div class="roles-split-layout">
              <div class="roles-table-section">
                <div class="table-container">
                  <table class="data-table">
                    <thead>
                      <tr>
                        <th>Role Name</th>
                        <th>Description</th>
                        <th>Users</th>
                        <th>Access Level</th>
                        <th>Status</th>
                        <th style="text-align:right;">Actions</th>
                      </tr>
                    </thead>
                    <tbody id="roles-tbody"></tbody>
                  </table>
                </div>
              </div>
              
              <!-- Permissions Matrix Card Container -->
              <div class="matrix-card-container rounded-card">
                <div class="matrix-card-header">
                  <h3 id="matrix-selected-role-title">Select a Role to Manage Permissions</h3>
                  <p class="matrix-subtitle">Grant granular CRUD and manage privileges per system module</p>
                </div>
                <div class="matrix-table-wrapper">
                  <table class="matrix-table">
                    <thead>
                      <tr>
                        <th class="sticky-col">Module</th>
                        <th>View</th>
                        <th>Create</th>
                        <th>Edit</th>
                        <th>Delete</th>
                        <th>Export</th>
                        <th>Manage</th>
                      </tr>
                    </thead>
                    <tbody id="matrix-tbody">
                      <!-- Populated dynamically via JavaScript with Toggle Switches -->
                    </tbody>
                  </table>
                </div>
                <div class="matrix-footer" id="matrix-footer-actions" style="display:none; padding: 12px 16px; border-top: 1px solid var(--gray-200); text-align: right;">
                  <button class="btn-primary" onclick="savePermissionsMatrix()">Save Permission Changes</button>
                </div>
              </div>
            </div>
          </div>

          <!-- ══ AUDIT LOGS MODULE ══ -->
          <div id="module-audit" class="module">
            <?php
            $config = [
              'id' => 'audit',
              'title' => 'Audit Logs',
              'description' => 'Monitor activity and database modifications across the system.',
              'count_label' => 'entries',
              'icon' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
              'search' => [
                'id' => 'audit-search',
                'placeholder' => 'Search logs...'
              ],
              'filters' => [
                [
                  'id' => 'audit-filter-action',
                  'default_label' => 'Filter by Action',
                  'options' => [
                    ['value' => 'INSERT', 'label' => 'INSERT'],
                    ['value' => 'UPDATE', 'label' => 'UPDATE'],
                    ['value' => 'DELETE', 'label' => 'DELETE'],
                    ['value' => 'VIEW', 'label' => 'VIEW']
                  ]
                ],
                [
                  'id' => 'audit-filter-module',
                  'default_label' => 'Filter by Module',
                  'options' => [
                    ['value' => 'residents', 'label' => 'Residents'],
                    ['value' => 'blotter', 'label' => 'Incidents'],
                    ['value' => 'clearance', 'label' => 'Issuance'],
                    ['value' => 'curfew', 'label' => 'Curfew'],
                    ['value' => 'officials', 'label' => 'Officials'],
                    ['value' => 'households', 'label' => 'Households'],
                    ['value' => 'users', 'label' => 'Users'],
                    ['value' => 'roles', 'label' => 'Roles'],
                    ['value' => 'audit_logs', 'label' => 'Audit Logs']
                  ]
                ]
              ],
              'sorting' => [
                'id' => 'audit-sort',
                'options' => [
                  'newest' => 'Newest First',
                  'oldest' => 'Oldest First'
                ]
              ],
              'hide_refresh' => false
            ];
            include 'templates/toolbar.php';
            ?>

            <!-- Custom Audit Filters Sub-Row for Date Range and User dropdown -->
            <div class="audit-custom-filters" style="display: flex; gap: 16px; margin: 12px 0 20px 0; padding: 12px; background: white; border: 1px solid var(--gray-200); border-radius: 8px; flex-wrap: wrap; align-items: flex-end;">
              <div class="filter-group" style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-size: 11px; font-weight: 600; color: var(--gray-600); text-transform: uppercase;">Date From</label>
                <input type="date" id="audit-filter-start" class="toolbar-select" onchange="fetchAuditLogs()" style="padding: 6px 12px; height: 36px; border: 1px solid var(--gray-200); border-radius: 6px;" />
              </div>
              <div class="filter-group" style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-size: 11px; font-weight: 600; color: var(--gray-600); text-transform: uppercase;">Date To</label>
                <input type="date" id="audit-filter-end" class="toolbar-select" onchange="fetchAuditLogs()" style="padding: 6px 12px; height: 36px; border: 1px solid var(--gray-200); border-radius: 6px;" />
              </div>
              <div class="filter-group" style="display: flex; flex-direction: column; gap: 6px; min-width: 180px;">
                <label style="font-size: 11px; font-weight: 600; color: var(--gray-600); text-transform: uppercase;">Performer User</label>
                <select id="audit-filter-user" class="toolbar-select" onchange="fetchAuditLogs()" style="height: 36px;">
                  <option value="">All Performer Users</option>
                </select>
              </div>
            </div>

            <div class="table-container">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Log ID</th>
                    <th>Action</th>
                    <th>Performer</th>
                    <th>Target Module</th>
                    <th>Record ID</th>
                    <th>Description</th>
                    <th>IP Address</th>
                    <th>Timestamp</th>
                    <th style="text-align:right;">Database Changes</th>
                  </tr>
                </thead>
                <tbody id="audit-tbody"></tbody>
              </table>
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


        <!-- USER PROFILE CONTEXT PANEL (SIDE PANEL) -->
        <div class="context-panel" id="context-panel-user">
          <div class="panel-header">
            <h3>User Account Profile</h3>
            <button class="btn-icon" onclick="closeUserPanel()">
              <svg viewBox="0 0 24 24">
                <path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z" fill="currentColor" />
              </svg>
            </button>
          </div>
          <div id="user-panel-content" class="panel-content">
            <div class="panel-placeholder">
              <svg viewBox="0 0 24 24">
                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z" fill="currentColor" />
              </svg>
              <p>Select a user to view profile details here</p>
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

  <!-- Searchable Datalists for Autocomplete -->
  <datalist id="residents-datalist"></datalist>
  <datalist id="officials-datalist"></datalist>

  <!-- Add Blotter Modal -->
  <div class="modal" id="modal-add-blotter" style="width: 850px; max-width: calc(100vw - 32px);">
    <div class="modal-header">
      <h2 id="modal-blotter-title">New Incident Report</h2>
      <button onclick="closeAllModals()" class="modal-close">×</button>
    </div>
    <div class="modal-body" style="padding: 24px;">
      <input type="hidden" id="m-blot-id" />
      
      <!-- Section 1: Basic Case Details -->
      <div class="blotter-section-card" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; margin-bottom: 24px;">
        <h3 style="font-size: 15px; font-weight: 700; margin-bottom: 16px; color: var(--gray-900); display: flex; align-items: center; gap: 8px; margin-top: 0;">
          <span style="background: var(--primary-color); width: 8px; height: 8px; border-radius: 50%; display: inline-block;"></span>
          Case Metadata & Information
        </h3>
        
        <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
          <div class="form-group" style="margin-bottom: 0;">
            <label style="font-weight: 600; margin-bottom: 6px; display: block; font-size: 13px;">Complaint Type *</label>
            <select id="m-blot-type" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; height: 38px; background: white;">
              <option>Domestic Dispute</option>
              <option>Physical Injury</option>
              <option>Property Damage</option>
              <option>Noise Complaint</option>
              <option>Theft</option>
              <option>Trespassing</option>
              <option>Other</option>
            </select>
          </div>
          <div class="form-group" style="margin-bottom: 0;">
            <label style="font-weight: 600; margin-bottom: 6px; display: block; font-size: 13px;">Incident Date & Time *</label>
            <input type="datetime-local" id="m-blot-datetime" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; height: 38px;" />
          </div>
        </div>

        <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
          <div class="form-group" style="margin-bottom: 0;">
            <label style="font-weight: 600; margin-bottom: 6px; display: block; font-size: 13px;">Severity Level</label>
            <select id="m-blot-severity" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; height: 38px; background: white;">
              <option value="Low">Low</option>
              <option value="Medium" selected>Medium</option>
              <option value="High">High</option>
            </select>
          </div>
          <div class="form-group" style="margin-bottom: 0;">
            <label style="font-weight: 600; margin-bottom: 6px; display: block; font-size: 13px;">Assigned Officer</label>
            <select id="m-blot-officer" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; height: 38px; background: white;">
              <!-- Loaded dynamically -->
            </select>
          </div>
        </div>

        <div class="form-group" style="margin-bottom: 16px;">
          <label style="font-weight: 600; margin-bottom: 6px; display: block; font-size: 13px;">Location of Incident *</label>
          <input type="text" id="m-blot-location" placeholder="Exact location (e.g. Purok 3, Rizal St.)" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; height: 38px;" />
        </div>

        <div class="form-group" style="margin-bottom: 16px;">
          <label style="font-weight: 600; margin-bottom: 6px; display: block; font-size: 13px;">Incident Narrative / Description *</label>
          <textarea id="m-blot-narrative" rows="3" placeholder="Provide a detailed description of the incident..." style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-family: inherit; resize: vertical;"></textarea>
        </div>

        <div class="form-group" style="margin-bottom: 0;">
          <label style="font-weight: 600; margin-bottom: 6px; display: block; font-size: 13px;">Case Status</label>
          <select id="m-blot-status" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; height: 38px; background: white;">
            <option value="Pending">Pending</option>
            <option value="In Progress">In Progress</option>
            <option value="Resolved">Resolved</option>
            <option value="Closed">Closed</option>
          </select>
        </div>
      </div>

      <!-- Section 2: Complainants Section -->
      <div class="blotter-section-card" style="border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; margin-bottom: 24px; background: white; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px;">
          <h3 style="font-size: 15px; font-weight: 700; color: var(--gray-900); display: flex; align-items: center; gap: 8px; margin: 0;">
            <span style="background: #10b981; width: 8px; height: 8px; border-radius: 50%; display: inline-block;"></span>
            Complainants Involved *
          </h3>
          <button type="button" class="btn-ghost" onclick="addComplainantRow()" style="padding: 6px 12px; font-size: 12px; display: flex; align-items: center; gap: 4px; border: 1px solid #cbd5e1; border-radius: 6px; background: #f8fafc; cursor: pointer; font-weight: 600;">
            + Add Complainant
          </button>
        </div>
        <div id="complainants-container" style="display: flex; flex-direction: column; gap: 16px;">
          <!-- Dynamic complainants rows go here -->
        </div>
      </div>

      <!-- Section 3: Respondents Section -->
      <div class="blotter-section-card" style="border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; background: white; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px;">
          <h3 style="font-size: 15px; font-weight: 700; color: var(--gray-900); display: flex; align-items: center; gap: 8px; margin: 0;">
            <span style="background: #ef4444; width: 8px; height: 8px; border-radius: 50%; display: inline-block;"></span>
            Respondents / Accused *
          </h3>
          <button type="button" class="btn-ghost" onclick="addRespondentRow()" style="padding: 6px 12px; font-size: 12px; display: flex; align-items: center; gap: 4px; border: 1px solid #cbd5e1; border-radius: 6px; background: #f8fafc; cursor: pointer; font-weight: 600;">
            + Add Respondent
          </button>
        </div>
        <div id="respondents-container" style="display: flex; flex-direction: column; gap: 16px;">
          <!-- Dynamic respondents rows go here -->
        </div>
      </div>
    </div>
    
    <div class="modal-footer" style="padding: 16px 24px; border-top: 1px solid var(--gray-100); display: flex; justify-content: flex-end; gap: 12px;">
      <button class="btn-ghost" onclick="closeAllModals()">Cancel</button>
      <button class="btn-primary" onclick="saveBlotter()">File Incident</button>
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
  <div class="modal" id="modal-add-curfew" style="max-width:720px; width:90%;">
    <div class="modal-header">
      <h2 id="modal-crf-title">Log Curfew Violation</h2>
      <button onclick="closeAllModals()" class="modal-close">×</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="m-crf-id" />
      
      <div class="form-row">
        <div class="form-group">
          <label>Date & Time *</label>
          <input type="datetime-local" id="m-crf-datetime" required />
        </div>
        <div class="form-group">
          <label>Location *</label>
          <input type="text" id="m-crf-location" placeholder="Where apprehended" required />
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Violation Type *</label>
          <select id="m-crf-type">
            <option value="Curfew breach">Curfew breach</option>
            <option value="Loitering">Loitering</option>
            <option value="Unlawful Assembly">Unlawful Assembly</option>
            <option value="Other curfew violation">Other curfew violation</option>
          </select>
        </div>
        <div class="form-group">
          <label>Status *</label>
          <select id="m-crf-status">
            <option value="Pending">Pending</option>
            <option value="Warning Issued">Warning Issued</option>
            <option value="Resolved">Resolved</option>
            <option value="Escalated">Escalated</option>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label>Narrative / Case Description *</label>
        <textarea id="m-crf-description" rows="3" placeholder="Provide a detailed description of the violation..." required style="width:100%; border:1px solid #e2e8f0; border-radius:8px; padding:10px; font-family:inherit; font-size:13px; outline:none; box-sizing:border-box; resize:vertical;"></textarea>
      </div>

      <!-- Relational Violators Section -->
      <div style="margin-top:20px; border-top:1px solid #e2e8f0; padding-top:16px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
          <h4 style="margin:0; font-size:14px; font-weight:700; color:var(--gray-800);">Violators Involved</h4>
          <button type="button" class="btn-primary" onclick="addCurfewViolatorRow()" style="padding: 6px 12px; font-size: 12px; border-radius: 6px;">
            + Add Violator
          </button>
        </div>
        <div id="curfew-violators-container" style="display:flex; flex-direction:column; gap:12px;">
          <!-- Violator rows are dynamically injected here -->
        </div>
      </div>

    </div>
    <div class="modal-footer">
      <button class="btn-ghost" onclick="closeAllModals()">Cancel</button>
      <button class="btn-primary" onclick="saveCurfew()">Save Record</button>
    </div>
  </div>
  
  <!-- Add/Edit Barangay Official Modal -->
  <div class="modal" id="modal-add-official">
    <div class="modal-header">
      <h2 id="modal-official-title">Add Barangay Official</h2>
      <button onclick="closeAllModals()" class="modal-close">×</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="m-off-id" />
      <div class="form-row">
        <div class="form-group" style="position:relative;">
          <label>Select Resident *</label>
          <input type="text" id="m-off-name" placeholder="Search resident name..." oninput="searchOfficialResident()" autocomplete="off" />
          <input type="hidden" id="m-off-resident-id" />
          <div id="off-resident-results"
            style="display:none; position:absolute; top:100%; left:0; width:100%; z-index:10; background:#fff; border:1px solid var(--gray-200); border-radius:4px; max-height:150px; overflow-y:auto; box-shadow:0 4px 6px rgba(0,0,0,0.1);">
          </div>
        </div>
        <div class="form-group">
          <label>Position *</label>
          <select id="m-off-position">
            <option value="Barangay Captain">Barangay Captain</option>
            <option value="Barangay Secretary">Barangay Secretary</option>
            <option value="Barangay Treasurer">Barangay Treasurer</option>
            <option value="Barangay Kagawad">Barangay Kagawad</option>
            <option value="SK Chairman">SK Chairman</option>
            <option value="SK Kagawad">SK Kagawad</option>
            <option value="Chief Tanod">Chief Tanod</option>
            <option value="Barangay Tanod">Barangay Tanod</option>
            <option value="Barangay Clerk">Barangay Clerk</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Contact Number (Optional)</label>
          <input type="text" id="m-off-contact" placeholder="Leave blank to use resident contact" />
        </div>
        <div class="form-group">
          <label>Status *</label>
          <select id="m-off-status">
            <option value="Active">Active</option>
            <option value="Inactive">Inactive</option>
          </select>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn-ghost" onclick="closeAllModals()">Cancel</button>
      <button class="btn-primary" id="btn-save-official" onclick="saveOfficial()">Save Official</button>
    </div>
  </div>

  <!-- Edit User Modal -->
  <div class="modal" id="modal-edit-user">
    <div class="modal-header">
      <h2>Edit User Account</h2>
      <button onclick="closeAllModals()" class="modal-close">×</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="m-usr-id" />
      <div class="form-row">
        <div class="form-group">
          <label>First Name *</label>
          <input type="text" id="m-usr-fname" required />
        </div>
        <div class="form-group">
          <label>Last Name *</label>
          <input type="text" id="m-usr-lname" required />
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Email / Username *</label>
          <input type="email" id="m-usr-email" required />
        </div>
        <div class="form-group">
          <label>Reset Password (Optional)</label>
          <input type="password" id="m-usr-pw" placeholder="Enter new password to reset" />
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Role *</label>
          <select id="m-usr-role">
            <option value="1">Barangay Admin</option>
            <option value="2">Barangay Secretary</option>
          </select>
        </div>
        <div class="form-group">
          <label>Account Status *</label>
          <select id="m-usr-status">
            <option value="Active">Active</option>
            <option value="Inactive">Inactive</option>
            <option value="Suspended">Suspended</option>
            <option value="Pending Verification">Pending Verification</option>
          </select>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn-ghost" onclick="closeAllModals()">Cancel</button>
      <button class="btn-primary" onclick="saveUser()">Save Account</button>
    </div>
  </div>

  <!-- Add User Modal -->
  <div class="modal" id="modal-add-user">
    <div class="modal-header">
      <h2>Add New System User</h2>
      <button onclick="closeAllModals()" class="modal-close">×</button>
    </div>
    <div class="modal-body">
      <div class="form-row">
        <div class="form-group">
          <label>First Name *</label>
          <input type="text" id="m-add-usr-fname" placeholder="First Name" required />
        </div>
        <div class="form-group">
          <label>Last Name *</label>
          <input type="text" id="m-add-usr-lname" placeholder="Last Name" required />
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Email Address *</label>
          <input type="email" id="m-add-usr-email" placeholder="email@barangay.gov.ph" required />
        </div>
        <div class="form-group">
          <label>Initial Password *</label>
          <input type="password" id="m-add-usr-pw" placeholder="••••••••" required />
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>System Role *</label>
          <select id="m-add-usr-role">
            <option value="1">Barangay Admin</option>
            <option value="2" selected>Barangay Secretary</option>
          </select>
        </div>
        <div class="form-group">
          <label>Account Status *</label>
          <select id="m-add-usr-status">
            <option value="Active" selected>Active</option>
            <option value="Inactive">Inactive</option>
            <option value="Suspended">Suspended</option>
            <option value="Pending Verification">Pending Verification</option>
          </select>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn-ghost" onclick="closeAllModals()">Cancel</button>
      <button class="btn-primary" onclick="submitNewUser()">Create Account</button>
    </div>
  </div>

  <!-- User Audit Logs Modal -->
  <div class="modal" id="modal-user-logs" style="max-width: 800px;">
    <div class="modal-header">
      <h2>User Activity Logs</h2>
      <button onclick="closeAllModals()" class="modal-close">×</button>
    </div>
    <div class="modal-body" style="max-height: 450px; overflow-y: auto;">
      <p style="margin-bottom:12px; font-size:13px; color:var(--gray-600);">Showing audit history and actions performed under this user account.</p>
      <div class="table-container">
        <table class="data-table">
          <thead>
            <tr>
              <th style="width: 80px;">Log ID</th>
              <th>Action</th>
              <th style="width: 130px;">IP Address</th>
              <th style="width: 180px;">Timestamp</th>
            </tr>
          </thead>
          <tbody id="user-logs-tbody">
            <!-- Dynamically populated -->
          </tbody>
        </table>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn-ghost" onclick="closeAllModals()">Close</button>
  </div>

  <!-- Household Members Modal -->
  <div class="modal" id="modal-household-members" style="max-width: 500px;">
    <div class="modal-header">
      <h2>Household Members</h2>
      <button onclick="closeAllModals()" class="modal-close">×</button>
    </div>
    <div class="modal-body" style="padding-top: 10px;">
      <div style="margin-bottom: 16px; font-size: 14px; color: #64748b;">
        Household Code: <strong id="modal-hh-code" style="color: #0f172a; font-size: 16px;"></strong>
      </div>
      <div id="modal-hh-members-list" style="display:flex; flex-direction:column; gap:8px;">
        <!-- Dynamically populated -->
      </div>
    </div>
    <div class="modal-footer" style="padding-top: 12px; border-top: 1px solid #f1f5f9; display: flex; justify-content: flex-end;">
      <button class="btn-ghost" onclick="closeAllModals()">Close</button>
    </div>
  </div>

  <!-- Toast Notification -->
  <div id="toast" class="toast hidden"></div>

  <!-- Chart.js UMD Library -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
  <!-- Unified Toolbar state controller -->
  <script src="assets/js/toolbar.js"></script>
  <script src="assets/js/script.js"></script>
</body>

</html>