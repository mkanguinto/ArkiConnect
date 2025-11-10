<?php
// --- Session and Role Handling ---
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include 'db_connect.php';

$login_page_path = 'http://localhost/FinalProject1/PHP/login.php';

if (isset($_GET['logout'])) {
    session_regenerate_id(true);
    session_unset();
    session_destroy();
    header("Location: " . $login_page_path);
    exit();
}

$allowed_roles = ['student', 'org_rep', 'admin'];
$user_id = $_SESSION['user_id'] ?? null;
$role = $_SESSION['role'] ?? null;
$userName = $_SESSION['fullname'] ?? 'Architecture Student';
$userAffiliation = 'TIP Manila';

if (empty($user_id) || empty($role) || !in_array($role, $allowed_roles)) {
    session_unset();
    session_destroy();
    header("Location: " . $login_page_path);
    exit();
}

$role = (string)$role;

switch ($role) {
    case 'student':
        $homeLink = 'Student_db.php';
        $pageTitle = 'Settings';
        break;
    case 'org_rep':
        $homeLink = 'OrgRep_db.php';
        $pageTitle = 'Settings';
        break;
    case 'admin':
        $homeLink = 'Admin_db.php';
        $pageTitle = 'Settings';
        break;
    default:
        $homeLink = '#';
        $pageTitle = 'Settings';
}

$userAvatarText = strtoupper(substr($userName, 0, 1)); 

// --- User Profile Data (for display) ---
$userEmail = $_SESSION['email'] ?? 'student@tip.edu.ph';
$userRole = $_SESSION['role'] ?? 'Student';
$userAffiliationFull = 'Technological Institute of the Philippines - Manila'; // Static example
$userYear = '2nd Year'; // Static example
$userCourse = 'BS Architecture'; // Static example
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../CSS/Student_db.css">
    <style>
        /* Base styles from previous version (kept for consistency with Student_db.css) */
        .nav-link { font-weight: 500 !important; }
        .nav-link.sub-link-item { font-weight: 600 !important; }
        .nav-link.active { font-weight: 600 !important; }

        .settings-container { max-width: 1400px; margin: 0 auto; }
        .settings-tabs { display: flex; gap: 0; border-bottom: 2px solid #e5e7eb; margin-bottom: 2.5rem; overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .tab-btn { padding: 1rem 1.75rem; background: none; border: none; color: #6b7280; font-size: 0.9375rem; font-weight: 500; cursor: pointer; position: relative; transition: all 0.2s ease; white-space: nowrap; }
        .tab-btn:hover { color: #a43825; background: #fef7f5; }
        .tab-btn.active { color: #a43825; font-weight: 600; }
        .tab-content { display: none; animation: fadeIn 0.3s ease; }
        .tab-content.active { display: block; }

        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        .settings-section { background: white; border-radius: 12px; border: 1px solid #e5e7eb; padding: 0; margin-bottom: 1.5rem; overflow: hidden; }
        .section-header { padding: 1.25rem 1.5rem; background: #fafbfc; border-bottom: 1px solid #e5e7eb; }
        .section-title { font-size: 1rem; font-weight: 600; color: #1f2937; margin: 0; }
        .section-description { font-size: 0.875rem; color: #6b7280; margin: 0.25rem 0 0 0; }
        .section-content { padding: 1.5rem; }

        /* --- UPDATED: Removed left aside. Form now full width inside account tab --- */

        .account-layout {
            display: block; /* single column, no left aside */
            gap: 1.5rem;
            align-items: start;
        }

        /* Right side: form panel */
        .account-form-panel {
            background: white;
            border: 1px solid #e6e9ee;
            border-radius: 12px;
            padding: 1.25rem 1.5rem;
        }

        .avatar-row {
            display: flex;
            align-items: center;
            gap: 1.25rem;
            margin-bottom: 1.25rem;
            flex-wrap: wrap;
        }

        .avatar-circle {
            width: 96px;
            height: 96px;
            border-radius: 50%;
            background: linear-gradient(135deg, #a43825 0%, #8b2f1e 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.25rem;
            font-weight: 700;
            box-shadow: 0 6px 18px rgba(0,0,0,0.08);
            border: 4px solid rgba(255,255,255,0.08);
        }

        .avatar-actions {
            display: flex;
            gap: 0.6rem;
            align-items: center;
            flex-wrap: wrap;
        }

/* Shared base style */
.btn-upload,
.btn-delete-avatar {
    padding: 0.6rem 0.9rem;
    font-size: 0.875rem;
    font-weight: 700;
    border-radius: 8px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    white-space: nowrap;
    min-height: 40px; /* ensures consistent height */
    line-height: 1.2;
}

/* Upload button specific */
.btn-upload {
    background: #1f318e;
    color: white;
    border: none;
    box-shadow: 0 6px 12px rgba(31,49,142,0.12);
}

/* Delete button specific */
.btn-delete-avatar {
    background: #eef2ff;
    color: #374151;
    border: 1px solid #e6e9ee;
}


        .btn-upload:hover { transform: translateY(-2px); }


        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0,1fr));
            gap: 1rem 1.25rem;
            margin-top: 0.75rem;
        }

        .form-grid .form-field {
            margin-bottom: 0;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        /* Reuse existing modern form inputs */
        .field-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-input {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.2s ease;
            font-family: inherit;
            background: #fafbfc;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            margin-top: 1.25rem;
        }

        /* small helper styling */
        .hint {
            font-size: 0.85rem;
            color: #6b7280;
            margin-top: 0.25rem;
        }

        /* Dark Mode Adjustments */
        body.dark-mode .settings-section,
        body.dark-mode .modern-form-section { 
            background: #2d2d2d; 
            border-color: #404040; 
        }
        body.dark-mode .section-header,
        body.dark-mode .form-header { 
            background: #242424; 
            border-color: #404040; 
        }
        body.dark-mode .profile-card {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }
        body.dark-mode .info-item {
            background: rgba(255, 255, 255, 0.15);
        }
        body.dark-mode .form-header h3,
        body.dark-mode .field-label { 
            color: #f3f4f6; 
        }
        body.dark-mode .form-header p { 
            color: #9ca3af; 
        }
        body.dark-mode .form-body {
            background: #2d2d2d;
        }
        body.dark-mode .form-input {
            background: #1a1a1a;
            border-color: #404040;
            color: #e5e7eb;
        }

        /* Inline save button (small, placed next to inputs) */
.btn-inline-save {
    padding: 0.5rem 0.9rem;
    background: #a43825;
    border: 2px solid #a43825;
    color: #ffffff;
    border-radius: 8px;
    font-weight: 600;
    font-size: 0.875rem;
    cursor: pointer;
    transition: transform 0.14s ease, background-color 0.14s ease, color 0.14s ease, box-shadow 0.14s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    white-space: nowrap;
}

/* Hover / active / focus states */
.btn-inline-save:hover {
    background: #a43825;
    color: #ffffff;
    transform: translateY(-2px);
    box-shadow: 0 6px 12px rgba(164,56,37,0.18);
}
.btn-inline-save:active {
    transform: translateY(0);
    box-shadow: none;
}
.btn-inline-save:focus {
    outline: none;
    box-shadow: 0 0 0 4px rgba(164,56,37,0.08);
}

.btn-primary {
    background: #1f318e;
    color: white;
    box-shadow: var(--shadow-sm);
}

/* Disabled */
.btn-inline-save[disabled],
.btn-inline-save:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

/* Change password primary button (larger and prominent) */
.btn-change-password {
    padding: 0.75rem 1rem;
    background: #a43825;
    color: #ffffff;
    border: none;
    border-radius: 8px;
    font-weight: 700;
    font-size: 0.9rem;
    cursor: pointer;
    transition: transform 0.14s ease, background-color 0.14s ease, box-shadow 0.14s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    white-space: nowrap;
    
}

/* Hover / active / focus states */
.btn-change-password:hover {
    background: #8b2f1e;
    transform: translateY(-2px);
    box-shadow: 0 8px 18px rgba(164,56,37,0.22);
}
.btn-change-password:active {
    transform: translateY(0);
    box-shadow: none;
}
.btn-change-password:focus {
    outline: none;
    box-shadow: 0 0 0 4px rgba(164,56,37,0.12);
}

/* Disabled */
.btn-change-password[disabled],
.btn-change-password:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    box-shadow: none;
}

/* Dark mode variants */
body.dark-mode .btn-inline-save {
    background: #1f2937; /* dark subtle */
    border-color: #f59e0b;
    color: #f59e0b;
}
body.dark-mode .btn-inline-save:hover {
    background: #f59e0b;
    color: #1a1a1a;
    box-shadow: 0 6px 12px rgba(245,158,11,0.18);
}
body.dark-mode .btn-change-password {
    background: #f59e0b;
    color: #1a1a1a;
}
body.dark-mode .btn-change-password:hover {
    background: #d97706;
    box-shadow: 0 8px 18px rgba(217,119,6,0.18);
}

/* --- Change Password Modal (replacement styles) --- */
/* Place these inside the existing <style> tag (or merge into your CSS) */
#passwordModal {
  display: none;
  position: fixed;
  z-index: 1000;
  left: 0;
  top: 0;
  width: 100%;
  height: 100%;
  overflow: auto;
  background-color: rgba(15, 23, 42, 0.45);
  justify-content: center;
  align-items: center;
  padding: 2rem;
}

#passwordModal .modal-inner {
  width: 100%;
  max-width: 520px;
  background-color: #ffffff;
  border-radius: 14px;
  box-shadow: 0 20px 60px rgba(2,6,23,0.18);
  overflow: hidden;
  animation: modalPop 220ms cubic-bezier(.2,.9,.3,1);
  font-family: 'Inter', system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial;
}

@keyframes modalPop {
  from { opacity: 0; transform: translateY(8px) scale(.995); }
  to   { opacity: 1; transform: translateY(0) scale(1); }
}

/* Header */
#passwordModal .modal-header {
  display: flex;
  gap: 12px;
  align-items: center;
  padding: 20px 22px;
  border-bottom: 1px solid #eef2f6;
  background: linear-gradient(180deg, rgba(250,250,251,1), rgba(250,250,251,1));
}

#passwordModal .modal-icon {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  display:flex;
  align-items:center;
  justify-content:center;
  background: #f3f4f6;
  color: #374151;
  font-size: 20px;
  flex-shrink: 0;
}

#passwordModal .modal-title {
  margin: 0;
  font-size: 1.125rem;
  font-weight: 700;
  color: #0f172a;
}

#passwordModal .modal-sub {
  margin: 2px 0 0 0;
  font-size: 0.95rem;
  color: #6b7280;
  font-weight: 500;
}

/* Body */
#passwordModal .modal-body {
  padding: 18px 22px 14px 22px;
}

#passwordModal .form-group-item {
  margin-bottom: 12px;
}

#passwordModal label {
  display:block;
  margin-bottom: 8px;
  font-size: 0.9rem;
  color: #111827;
  font-weight: 600;
}

/* Reuse .form-input styles but ensure spacing */
#passwordModal .form-input {
  width: 100%;
  padding: 0.75rem 1rem;
  border: 1px solid #e6e9ee;
  border-radius: 10px;
  font-size: 0.95rem;
  background:#fff;
  transition: border-color .16s ease, box-shadow .16s ease;
}

/* input focus */
#passwordModal .form-input:focus {
  outline: none;
  border-color: #2563eb;
  box-shadow: 0 6px 18px rgba(37,99,235,0.08);
}

/* password wrapper (eye icon) */
.password-wrapper {
  position: relative;
  display:flex;
  align-items:center;
}

.password-wrapper input.form-input {
  padding-right: 44px;
}

.toggle-password {
  position: absolute;
  right: 8px;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  color: #6b7280;
  padding: 6px;
  font-size: 0.95rem;
  cursor: pointer;
  border-radius: 6px;
}
.toggle-password:hover { color: #2563eb; }

/* Strength bar */
.strength-bar {
  height: 6px;
  background: #eef2f6;
  border-radius: 6px;
  overflow: hidden;
  margin-top: 10px;
}

.strength-bar > .strength-fill {
  height: 100%;
  width: 0%;
  background: linear-gradient(90deg,#ef4444,#f59e0b,#10b981);
  transition: width 180ms ease;
}

/* Checklist */
.password-checklist {
  margin-top: 12px;
  font-size: 0.92rem;
  color: #374151;
  line-height: 1.5;
}

.password-checklist li {
  display:flex;
  gap: 10px;
  align-items:center;
  list-style: none;
  margin: 6px 0;
  color: #6b7280;
}

.password-checklist li.valid {
  color: #059669; /* green */
}
.password-checklist li.invalid {
  color: #ef4444; /* red */
}

.password-checklist li i {
  width: 20px;
  text-align:center;
  font-size: 0.95rem;
}

/* Footer with actions */
#passwordModal .modal-footer {
  display:flex;
  justify-content: space-between;
  gap: 12px;
  padding: 16px 22px;
  border-top: 1px solid #eef2f6;
  background: #fff;
}

.btn-discard {
  background: #ffffff;
  color: #374151;
  border: 1px solid #e6e9ee;
  padding: 10px 14px;
  border-radius: 10px;
  font-weight: 600;
  cursor: pointer;
}

.btn-apply {
  background: linear-gradient(180deg,#2563eb,#1e40af);
  color: #ffffff;
  padding: 10px 16px;
  border-radius: 10px;
  font-weight: 700;
  border: none;
  cursor: pointer;
  box-shadow: 0 8px 28px rgba(37,99,235,0.18);
  transition: transform .12s ease, box-shadow .12s ease, opacity .12s ease;
}
.btn-apply:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  box-shadow: none;
  transform: none;
}

/* responsive */
@media (max-width: 520px) {
  #passwordModal .modal-inner { margin: 0 10px; max-width: 100%; }
  #passwordModal .modal-header { padding: 14px 16px; }
  #passwordModal .modal-body { padding: 14px 16px; }
  #passwordModal .modal-footer { padding: 12px 16px; flex-direction: column-reverse; gap:10px; }
  .btn-discard, .btn-apply { width: 100%; }
}

.notification-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: #f8fafc;
  border: 1px solid #e5e7eb;
  border-radius: 10px;
  padding: 1rem 1.25rem;
  margin-bottom: 1rem;
  gap: 1rem;
  flex-wrap: wrap;
}


.notification-info {
  max-width: 80%;
}

.notification-title {
  font-size: 1rem;
  font-weight: 600;
  color: #a43825;
  margin-bottom: 0.25rem;
}

.notification-description {
  font-size: 0.875rem;
  color: #6b7280;
  margin: 0;
}

/* Static switch styling */
.switch {
  position: relative;
  display: inline-block;
  width: 48px;
  height: 24px;
  flex-shrink: 0;
}

.switch input {
  opacity: 0;
  width: 0;
  height: 0;
}

.switch-slider.static-switch {
  position: absolute;
  top: 0; left: 0;
  right: 0; bottom: 0;
  background-color: #d1d5db;
  border-radius: 24px;
  cursor: not-allowed !important;
  transition: none !important;
}

.switch-slider.static-switch::before {
  content: "";
  position: absolute;
  height: 18px;
  width: 18px;
  bottom: 3px;
  background-color: white;
  border-radius: 50%;
  transition: none !important;
}

/* Static ON state */
input:checked + .switch-slider.static-switch {
  background-color: #a43825;
}

input:checked + .switch-slider.static-switch::before {
  left: 24px;
  transform: none;
}



.switch-slider.static-switch {
  transition: none !important;
}

.switch-slider.static-switch::before {
  transition: none !important;
}

/* Static ON state */
input:checked + .switch-slider.static-switch {
  background-color: #a43825;
}

input:checked + .switch-slider.static-switch::before {
  transform: none;
  left: 24px;
}

/* Static OFF state */
input:not(:checked) + .switch-slider.static-switch {
  background-color: #d1d5db;
}

input:not(:checked) + .switch-slider.static-switch::before {
  left: 3px;
}



.privacy-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: #f8fafc;
  border: 1px solid #e5e7eb;
  border-radius: 10px;
  padding: 1rem 1.25rem;
  margin-bottom: 1rem;
  gap: 1rem;
  flex-wrap: wrap;
}

.privacy-info {
  max-width: 80%;
}

.privacy-title {
  font-size: 1rem;
  font-weight: 600;
  color: #a43825;
  margin-bottom: 0.25rem;
}

.privacy-description {
  font-size: 0.875rem;
  color: #6b7280;
  margin: 0;
}

/* Switch styling */
.switch {
  position: relative;
  display: inline-block;
  width: 48px;
  height: 24px;
  flex-shrink: 0;
}

.switch input {
  opacity: 0;
  width: 0;
  height: 0;
}

.switch-slider {
  position: absolute;
  cursor: not-allowed;
  top: 0; left: 0;
  right: 0; bottom: 0;
  background-color: #d1d5db;
  border-radius: 24px;
  transition: background-color 0.2s ease;
}

.switch-slider::before {
  content: "";
  position: absolute;
  height: 18px;
  width: 18px;
  left: 3px;
  bottom: 3px;
  background-color: white;
  border-radius: 50%;
  transition: transform 0.2s ease;
}

.switch input:checked + .switch-slider {
  background-color: #a43825;
}

.switch input:checked + .switch-slider::before {
  transform: translateX(24px);
}

</style>
</head>
<body>

<div class="dashboard-container" id="dashboard-container">
    
    <aside class="sidebar" id="left-sidebar" style="overflow: hidden;">
        <div class="sidebar-top-icons">
            <button class="menu-toggle-desktop" id="collapse-toggle" title="Collapse sidebar">
                <i class="fas fa-bars"></i>
            </button>
            
            <div class="header-container">
                <div class="logo">
                    <a href="<?php echo htmlspecialchars($homeLink); ?>">
                        <img src="../Images/arkiconnect.png" alt="Arki Connect Logo">
                    </a>
                </div>
            </div>
        </div>

        <div class="nav-section">
            <a href="<?php echo htmlspecialchars($homeLink); ?>" class="nav-link" title="Go to Dashboard">
                <i class="fas fa-home" aria-hidden="true"></i>
                <span class="link-text">Dashboard</span>
            </a>
            
            <hr class="separator">
            
            <a href="organizations.php" class="nav-link sub-link-item" title="Organization Directory">
                <i class="fas fa-users" aria-hidden="true"></i>
                <span class="link-text">Organizations</span>
            </a>
            <a href="registered_events.php" class="nav-link sub-link-item" title="My Saved Events">
                <i class="fas fa-bookmark" aria-hidden="true"></i>
                <span class="link-text">Registered Events</span>
            </a>
            <a href="event_calendar.php" class="nav-link sub-link-item" title="Event Calendar">
                <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                <span class="link-text">Event Calendar</span>
            </a>

            <hr class="separator">

            <a href="helpcenter.php" class="nav-link" title="Help Center (FAQ)">
                <i class="fas fa-life-ring" aria-hidden="true"></i>
                <span class="link-text">Help Center</span>
            </a>

            <a href="settings.php" class="nav-link active" title="Settings">
                <i class="fas fa-cog" aria-hidden="true"></i>
                <span class="link-text">Settings</span>
            </a>
            
            <a href="login.php?logout=true" class="nav-link" title="Logout">
                <i class="fas fa-sign-out-alt"></i>
                <span class="link-text">Logout</span>
            </a>
        </div>

        <div class="user-profile">
            <img src="https://placehold.co/40x40/A43825/white?text=<?php echo htmlspecialchars($userAvatarText); ?>" alt="User Avatar" loading="lazy">
            <div class="user-info">
                <div class="name"><?php echo htmlspecialchars($userName); ?></div>
                <div class="role"><?php echo htmlspecialchars($userAffiliation); ?></div>
            </div>
        </div>
    </aside>

    <main class="content-area" id="content-area">
        <header class="content-header">
            <button id="menu-toggle-left" class="menu-toggle" title="Open Navigation">
                <i class="fas fa-bars"></i>
            </button>
            <h2><?php echo htmlspecialchars($pageTitle); ?></h2>
        </header>

        <div class="settings-container">
            
            <div class="settings-tabs">
                <button class="tab-btn active" data-tab="account">Account</button>
                <button class="tab-btn" data-tab="notifications">Notifications</button>
                <button class="tab-btn" data-tab="privacy">Privacy & Security</button>
            </div>

            <div class="tab-content active" id="account-tab">
                
                <!-- UPDATED: Removed left aside; form occupies full width -->
                <div class="account-layout">

                    <!-- Right side: main form and profile card (only content kept) -->
                    <section class="account-form-panel" aria-labelledby="profile-heading">
                        
                        <!-- Top avatar + name area -->
                        <div class="avatar-row">
                            <div class="avatar-circle" aria-hidden="true"><?php echo htmlspecialchars($userAvatarText); ?></div>
                            <div style="flex:1; min-width:200px;">
                                <h3 id="profile-heading" style="margin:0; font-size:1.25rem; font-weight:700; color:#a43825;"><?php echo htmlspecialchars($userName); ?></h3>
                                <div class="hint"><?php echo htmlspecialchars($userAffiliationFull); ?></div>
                                <div style="margin-top:0.6rem;" class="avatar-actions">
                                    <label class="btn-upload">
    <i class="fas fa-upload"></i> Upload New
    <input type="file" id="avatarUpload" accept="image/*" style="display: none;">
</label>

                                    <button type="button" class="btn-delete-avatar"><i class="fas fa-trash"></i> Delete avatar</button>
                                </div>
                            </div>
                        </div>

                        

                        <!-- Informational grid showing account role/course/year/institution -->
                        <div class="form-grid" style="margin-bottom:1rem;">
                            <div class="info-item" style="background:#f8fafc; padding:0.75rem; border-radius:8px;">
                                <div class="info-label" style="margin-bottom:0.25rem; font-weight:700; color:#374151;">Account Role</div>
                                <div class="info-value" id="account-role" style="font-weight:600; color:#a43825; "><?php echo htmlspecialchars($userRole); ?></div>
                            </div>
                            <div class="info-item" style="background:#f8fafc; padding:0.75rem; border-radius:8px;">
                                <div class="info-label" style="margin-bottom:0.25rem; font-weight:700; color:#374151;">Program</div>
                                <div class="info-value" id="account-course" style="font-weight:600; color:#a43825;"><?php echo htmlspecialchars($userCourse); ?></div>
                            </div>
                            <div class="info-item" style="background:#f8fafc; padding:0.75rem; border-radius:8px;">
                                <div class="info-label" style="margin-bottom:0.25rem; font-weight:700; color:#374151;">Year Level</div>
                                <div class="info-value" id="account-year" style="font-weight:600; color:#a43825;"><?php echo htmlspecialchars($userYear); ?></div>
                            </div>
                            <div class="info-item" style="background:#f8fafc; padding:0.75rem; border-radius:8px;">
                                <div class="info-label" style="margin-bottom:0.25rem; font-weight:700; color:#374151;">Institution</div>
                                <div class="info-value" id="account-institution" style="font-weight:600; color:#a43825;">TIP Manila</div>
                            </div>
                        </div>

                        <!-- Editable Profile Form (kept same inputs and IDs as before) -->
                        <div style="border-top:1px solid #eef2f6; padding-top:1rem;">
                            <form id="editableAccountForm">
                                <div class="form-grid">
                                    <div class="form-field">
                                        <label class="field-label">
                                            <i class="fas fa-user"></i>
                                            Full Name
                                        </label>
                                        <div style="display:flex; gap:0.75rem;">
                                            <input type="text" class="form-input" id="editableName" name="editableName" value="<?php echo htmlspecialchars($userName); ?>" required>
                                            <button type="button" class="btn-inline-save" onclick="updateField('name')">Save
                                            </button>
                                        </div>
                                    </div>

                                    <div class="form-field">
                                        <label class="field-label">
                                            <i class="fas fa-envelope"></i>
                                            Email Address
                                        </label>
                                        <div style="display:flex; gap:0.75rem;">
                                            <input type="email" class="form-input" id="editableEmail" name="editableEmail" value="<?php echo htmlspecialchars($userEmail); ?>" required>
                                            <button type="button" class="btn-inline-save" onclick="updateField('email')">Save
                                            </button>
                                        </div>
                                    </div>

                                    <div class="form-field">
                                        <label class="field-label">
                                            <i class="fas fa-lock"></i>
                                            Password
                                        </label>
                                        <div style="display:flex; gap:0.75rem;">
                                            <input type="password" class="form-input" id="currentPassword" name="currentPassword" value="••••••••" disabled>
                                            <button type="button" class="btn-change-password" onclick="openChangePasswordModal()">Change Password
                                            </button>
                                        </div>
                                    </div>


                                </div>

                                <div class="form-actions">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-check-circle"></i> Save All Changes
                                    </button>
                                </div>
                            </form>
                        </div>

                    </section>

                </div>
                <!-- End of account-layout -->

            </div>

    <div class="tab-content" id="notifications-tab">
  <div class="settings-section">
    <div class="section-header">
      <h3 class="section-title">Notification Preferences</h3>
      <p class="section-description">Manage how you receive notifications.</p>
    </div>
    <div class="section-content">

      <div class="privacy-item">
        <div class="privacy-info">
          <div class="privacy-title">Email Notifications</div>
          <div class="privacy-description">Receive email updates about your activity.</div>
        </div>
        <div class="switch">
          <input type="checkbox" id="notif-email" checked >
          <label for="notif-email" class="switch-slider"></label>
        </div>
      </div>

      <div class="privacy-item">
        <div class="privacy-info">
          <div class="privacy-title">Event Reminders</div>
          <div class="privacy-description">Get reminded about upcoming events you registered for.</div>
        </div>
        <div class="switch">
          <input type="checkbox" id="notif-events" checked >
          <label for="notif-events" class="switch-slider"></label>
        </div>
      </div>

      <div class="privacy-item">
        <div class="privacy-info">
          <div class="privacy-title">Organization Announcements</div>
          <div class="privacy-description">Receive updates from organizations you follow.</div>
        </div>
        <div class="switch">
          <input type="checkbox" id="notif-orgs"  checked>
          <label for="notif-orgs" class="switch-slider"></label>
        </div>
      </div>

    </div>
    <div class="action-buttons-container" style="background: #fafbfc; border-top: 1px solid #e5e7eb; padding: 1.25rem 1.5rem; justify-content: flex-end;">
      <button type="button" class="btn btn-primary" onclick="showToast('Notification preferences saved!', 'success')">
        <i class="fas fa-check"></i> Save Preferences
      </button>
    </div>
  </div>
</div>



                <div class="tab-content" id="privacy-tab">
  <div class="settings-section">
    <div class="section-header">
      <h3 class="section-title">Privacy & Data Security</h3>
      <p class="section-description">Control your profile visibility and security settings.</p>
    </div>
    <div class="section-content">

      <div class="privacy-item">
        <div class="privacy-info">
          <div class="privacy-title">Show Profile on Event Registration</div>
          <div class="privacy-description">Allow event organizers to view your name, course, and year level when you register for an event.</div>
        </div>
        <div class="switch">
          <input type="checkbox" id="privacy-visibility" checked>
          <label for="privacy-visibility" class="switch-slider"></label>
        </div>
      </div>

      <div class="privacy-item">
        <div class="privacy-info">
          <div class="privacy-title">Receive Event Invitations</div>
          <div class="privacy-description">Allow Organization Representatives to send you event invitations.</div>
        </div>
        <div class="switch">
          <input type="checkbox" id="privacy-invitations" checked>
          <label for="privacy-invitations" class="switch-slider"></label>
        </div>
      </div>

      <div class="privacy-item">
        <div class="privacy-info">
          <div class="privacy-title">Two-Factor Authentication</div>
          <div class="privacy-description">Add an extra layer of security to your account.</div>
        </div>
        <button type="button" class="btn btn-secondary" onclick="showToast('2FA setup requires backend configuration.', 'info')">Enable 2FA</button>
      </div>

    </div>
    <div class="action-buttons-container" style="background: #fafbfc; border-top: 1px solid #e5e7eb; padding: 1.25rem 1.5rem; justify-content: flex-end;">
      <button type="button" class="btn btn-primary" onclick="showToast('Privacy settings saved!', 'success')">
        <i class="fas fa-check"></i> Save Privacy
      </button>
    </div>
  </div>
</div>

        </main>

        <div class="overlay" id="mobile-overlay"></div>

        
        <div class="toast" id="toast">
            <i class="fas fa-check-circle"></i>
            <span id="toastMessage"></span>
        </div>

        <div id="passwordModal" class="modal" aria-hidden="true" role="dialog" aria-modal="true">
  <div class="modal-inner" role="document" aria-labelledby="changePasswordTitle">
    <div class="modal-header">
      <div class="modal-icon" aria-hidden="true">
        <i class="fas fa-lock"></i>
      </div>
      <div>
        <h3 id="changePasswordTitle" class="modal-title">Change Password</h3>
        <div class="modal-sub">Update password for enhanced account security.</div>
      </div>
      <button class="close" onclick="closeChangePasswordModal()" aria-label="Close" style="margin-left:auto; background:none; border:none; color:#9ca3af; font-size:20px; cursor:pointer;">&times;</button>
    </div>

    <div class="modal-body">
      <form id="changePasswordForm" class="change-password-container" novalidate>
        <div class="form-group-item">
          <label for="oldPassword">Current Password</label>
          <div class="password-wrapper">
            <input type="password" id="oldPassword" name="oldPassword" class="form-input" autocomplete="current-password" required>
            <button type="button" class="toggle-password" aria-label="Toggle current password visibility" onclick="togglePassword('oldPassword', this)"><i class="fas fa-eye"></i></button>
          </div>
        </div>

        <div class="form-group-item">
          <label for="newPassword">New Password</label>
          <div class="password-wrapper">
            <input type="password" id="newPassword" name="newPassword" class="form-input" autocomplete="new-password" required>
            <button type="button" class="toggle-password" aria-label="Toggle new password visibility" onclick="togglePassword('newPassword', this)"><i class="fas fa-eye"></i></button>
          </div>
        </div>

        <div class="form-group-item">
          <label for="confirmNewPassword">Confirm New Password</label>
          <div class="password-wrapper">
            <input type="password" id="confirmNewPassword" name="confirmNewPassword" class="form-input" autocomplete="new-password" required>
            <button type="button" class="toggle-password" aria-label="Toggle confirm password visibility" onclick="togglePassword('confirmNewPassword', this)"><i class="fas fa-eye"></i></button>
          </div>

          <div class="strength-bar" aria-hidden="true">
            <div class="strength-fill" id="strengthFill"></div>
          </div>

          <ul class="password-checklist" id="passwordChecklist" aria-live="polite">
            <li id="checkUpper" class="invalid"><i class="fas fa-times-circle"></i> At least 1 uppercase</li>
            <li id="checkNumber" class="invalid"><i class="fas fa-times-circle"></i> At least 1 number</li>
            <li id="checkLength" class="invalid"><i class="fas fa-times-circle"></i> At least 8 characters</li>
          </ul>
        </div>

        <div class="modal-footer">
          <button type="submit" class="btn-apply" id="applyPasswordBtn" disabled>Apply Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="../JavaScript/Student_ds.js"></script>
<script>
// Consolidated Change Password modal script
// Replace the existing modal-related <script> block with this entire file.

(function () {
  // Utility: safe toast (falls back to alert if showToast not available)
  const toast = (...args) => {
    if (typeof window.showToast === 'function') return window.showToast(...args);
    // fallback
    const [msg] = args;
    alert(msg);
  };

  // Run after DOM ready
  function init() {
    const modal = document.getElementById('passwordModal');
    const form = document.getElementById('changePasswordForm');
    const oldInput = document.getElementById('oldPassword');
    const newInput = document.getElementById('newPassword');
    const confirmInput = document.getElementById('confirmNewPassword');
    const strengthFill = document.getElementById('strengthFill');
    const applyBtn = document.getElementById('applyPasswordBtn');
    const checkUpper = document.getElementById('checkUpper');
    const checkNumber = document.getElementById('checkNumber');
    const checkLength = document.getElementById('checkLength');

    // If required modal elements are missing, expose safe no-op globals and exit.
    if (!modal || !form || !newInput || !confirmInput || !applyBtn) {
      window.openChangePasswordModal = function () { console.warn('openChangePasswordModal: modal elements missing'); };
      window.closeChangePasswordModal = function () { console.warn('closeChangePasswordModal: modal elements missing'); };
      window.togglePassword = function () { console.warn('togglePassword: modal elements missing'); };
      return;
    }

    // initial state
    applyBtn.disabled = true;

    // Keep track of last focused element to restore focus after closing modal
    let lastActiveElement = null;

    // Focus trap helpers
    function getFocusableElements(container) {
      return Array.from(container.querySelectorAll('a[href], button:not([disabled]), textarea, input:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])'))
        .filter(el => el.offsetWidth > 0 || el.offsetHeight > 0 || el === document.activeElement);
    }

    function trapFocus(e) {
      if (!modal.contains(e.target)) {
        const focusable = getFocusableElements(modal);
        if (focusable.length) focusable[0].focus();
      }
    }

    function handleKeydown(e) {
      if (e.key === 'Escape') {
        closeChangePasswordModal();
      } else if (e.key === 'Tab') {
        // Basic tabbable loop (keeps focus inside modal)
        const focusable = getFocusableElements(modal);
        if (focusable.length === 0) return;
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        }
      }
    }

    // Expose global open/close/toggle functions (keep names used in HTML)
    window.openChangePasswordModal = function () {
      lastActiveElement = document.activeElement;
      modal.style.display = 'flex';
      modal.setAttribute('aria-hidden', 'false');
      // allow CSS animation then focus
      setTimeout(() => {
        if (oldInput) oldInput.focus();
      }, 120);

      document.addEventListener('focus', trapFocus, true);
      document.addEventListener('keydown', handleKeydown);
    };

    window.closeChangePasswordModal = function () {
      modal.style.display = 'none';
      modal.setAttribute('aria-hidden', 'true');
      try { form.reset(); } catch (err) {}
      updateStrengthUI(0, false, false, false);
      if (applyBtn) {
        applyBtn.disabled = true;
        // restore button label if it was changed
        if (applyBtn.getAttribute('data-default-text')) {
          applyBtn.textContent = applyBtn.getAttribute('data-default-text');
        }
      }
      document.removeEventListener('focus', trapFocus, true);
      document.removeEventListener('keydown', handleKeydown);

      // restore focus to the element that opened the modal (if possible)
      try {
        if (lastActiveElement && typeof lastActiveElement.focus === 'function') lastActiveElement.focus();
      } catch (err) {}
    };

    window.togglePassword = function (fieldId, toggleBtn) {
      const input = document.getElementById(fieldId);
      if (!input) return;
      const icon = toggleBtn && toggleBtn.querySelector ? toggleBtn.querySelector('i') : null;
      if (input.type === 'password') {
        input.type = 'text';
        if (icon) { icon.classList.remove('fa-eye'); icon.classList.add('fa-eye-slash'); }
      } else {
        input.type = 'password';
        if (icon) { icon.classList.remove('fa-eye-slash'); icon.classList.add('fa-eye'); }
      }
      // preserve caret/focus
      try { input.focus(); } catch (err) {}
    };

    // Password strength calculation
    function calculatePasswordScore(pw) {
      const hasUpper = /[A-Z]/.test(pw);
      const hasNumber = /[0-9]/.test(pw);
      const hasLength = pw.length >= 8;
      let score = 0;
      if (hasUpper) score += 33;
      if (hasNumber) score += 33;
      if (hasLength) score += 34;
      return { score, hasUpper, hasNumber, hasLength };
    }

    // Update UI: progress fill and checklist
    function updateStrengthUI(score, hasUpper, hasNumber, hasLength) {
      if (strengthFill) {
        strengthFill.style.width = score + '%';
        if (score <= 33) strengthFill.style.background = 'linear-gradient(90deg,#ef4444,#f97316)';
        else if (score <= 66) strengthFill.style.background = 'linear-gradient(90deg,#f97316,#f59e0b)';
        else strengthFill.style.background = 'linear-gradient(90deg,#10b981,#06b6d4)';
      }

      if (checkUpper) updateChecklistItem(checkUpper, hasUpper);
      if (checkNumber) updateChecklistItem(checkNumber, hasNumber);
      if (checkLength) updateChecklistItem(checkLength, hasLength);

      const newVal = newInput.value || '';
      const confirmVal = confirmInput.value || '';
      applyBtn.disabled = !(hasUpper && hasNumber && hasLength && newVal.length && newVal === confirmVal);
    }

    function updateChecklistItem(liElem, isValid) {
      if (!liElem) return;
      const icon = liElem.querySelector('i');
      if (isValid) {
        liElem.classList.remove('invalid');
        liElem.classList.add('valid');
        if (icon) icon.className = 'fas fa-check-circle';
      } else {
        liElem.classList.remove('valid');
        liElem.classList.add('invalid');
        if (icon) icon.className = 'fas fa-times-circle';
      }
    }

    // handlers for input events
    function handleNewInput() {
      const pw = newInput.value || '';
      const calc = calculatePasswordScore(pw);
      updateStrengthUI(calc.score, calc.hasUpper, calc.hasNumber, calc.hasLength);
    }

    function handleConfirmInput() {
      // just re-evaluate the same calculation to update Apply button state
      const pw = newInput.value || '';
      const calc = calculatePasswordScore(pw);
      updateStrengthUI(calc.score, calc.hasUpper, calc.hasNumber, calc.hasLength);
    }

    newInput.addEventListener('input', handleNewInput);
    confirmInput.addEventListener('input', handleConfirmInput);

    // preserve original button text for UX when showing "Applying..."
    if (!applyBtn.getAttribute('data-default-text')) {
      applyBtn.setAttribute('data-default-text', applyBtn.textContent.trim() || 'Apply Changes');
    }

    // Robust form submit handler
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();

      const newPass = newInput.value || '';
      const confirmPass = confirmInput.value || '';

      if (newPass !== confirmPass) {
        toast('New password and confirmation do not match.', 'error');
        return;
      }

      const calc = calculatePasswordScore(newPass);
      if (!calc.hasUpper || !calc.hasNumber || !calc.hasLength) {
        toast('Password does not meet the required complexity.', 'error');
        return;
      }

      // disable UI while "submitting"
      applyBtn.disabled = true;
      applyBtn.textContent = 'Applying...';

      // TODO: Replace with real AJAX to server endpoint.
      // Example (uncomment & adapt):
      // fetch('/path/to/change_password.php', { method: 'POST', body: new FormData(form) })
      //  .then(r => r.json()).then(resp => { ... }).catch(err => { ... });

      // Simulate network delay for demo
      setTimeout(() => {
        applyBtn.textContent = applyBtn.getAttribute('data-default-text') || 'Apply Changes';
        // Close modal and show success
        window.closeChangePasswordModal();
        toast('Password updated successfully!', 'success');
      }, 800);
    });

    // Hide modal if it was left visible accidentally
    if (modal.style.display === 'flex' || modal.getAttribute('aria-hidden') === 'false') {
      modal.style.display = 'none';
      modal.setAttribute('aria-hidden', 'true');
    }
  } // end init

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();

document.addEventListener('DOMContentLoaded', function () {
    const tabButtons = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');

    tabButtons.forEach(button => {
        button.addEventListener('click', () => {
            const targetTab = button.getAttribute('data-tab');

            // Remove active class from all buttons and contents
            tabButtons.forEach(btn => btn.classList.remove('active'));
            tabContents.forEach(content => content.classList.remove('active'));

            // Add active class to clicked button and corresponding content
            button.classList.add('active');
            document.getElementById(`${targetTab}-tab`).classList.add('active');
        });
    });
});

document.addEventListener('DOMContentLoaded', function () {
    const avatarUpload = document.getElementById('avatarUpload');
    const avatarCircle = document.querySelector('.avatar-circle');

    avatarUpload.addEventListener('change', function () {
        const file = avatarUpload.files[0];
        if (file && file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function (e) {
                avatarCircle.style.backgroundImage = `url('${e.target.result}')`;
                avatarCircle.style.backgroundSize = 'cover';
                avatarCircle.style.backgroundPosition = 'center';
                avatarCircle.textContent = ''; // remove initial letter
            };
            reader.readAsDataURL(file);
        } else {
            alert('Please select a valid image file.');
        }
    });
});

document.addEventListener('DOMContentLoaded', function () {
    const avatarCircle = document.querySelector('.avatar-circle');
    const deleteBtn = document.querySelector('.btn-delete-avatar');

    deleteBtn.addEventListener('click', function () {
        // Reset avatar to initial letter
        const userInitial = '<?php echo strtoupper(substr($userName, 0, 1)); ?>';
        avatarCircle.style.backgroundImage = 'none';
        avatarCircle.textContent = userInitial;
        avatarCircle.style.background = 'linear-gradient(135deg, #a43825 0%, #8b2f1e 100%)';
        avatarCircle.style.color = 'white';
        avatarCircle.style.fontSize = '2.25rem';
        avatarCircle.style.fontWeight = '700';
    });
});
</script>
</body>
</html>