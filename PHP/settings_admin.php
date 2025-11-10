<?php
session_start();
$pageTitle = 'Admin Settings';

// Mockup data - no database connection needed
$userName = 'Admin User'; 
$userAvatarText = 'A';
$userEmail = 'admin@university.edu';
$userRole = 'Administrator';
$userAffiliation = 'System Administrator';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background-color: #f3f4f6;
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles - Same as manage_events.php */
        .sidebar {
            width: 270px;
            background: linear-gradient(180deg, #2d2d2d 0%, #1a1a1a 100%);
            color: #f1f1f1;
            padding: 30px 20px;
            display: flex;
            flex-direction: column;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }

        .sidebar-header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header img {
            border-radius: 50%;
            width: 70px;
            height: 70px;
            object-fit: cover;
            border: 3px solid #A43825;
            margin-bottom: 15px;
        }

        .sidebar-header .username {
            font-weight: 700;
            font-size: 1.2rem;
            margin-bottom: 5px;
        }

        .sidebar-header .affiliation {
            font-size: 0.9rem;
            color: #c1c1c1;
        }

        .nav-section {
            flex-grow: 1;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 14px 18px;
            margin: 8px 0;
            border-radius: 10px;
            color: #f1f1f1;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .nav-link i {
            margin-right: 14px;
            font-size: 1.1rem;
            width: 20px;
        }

        .nav-link:hover, .nav-link.active {
            background-color: #A43825;
            transform: translateX(5px);
        }

        .separator {
            border: none;
            border-top: 1px solid rgba(255,255,255,0.1);
            margin: 20px 0;
        }

        /* Main Content */
        .content-area {
            flex-grow: 1;
            padding: 40px 50px;
            overflow-y: auto;
        }

        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 35px;
        }

        .content-header h2 {
            color: #1f2937;
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
        }

        .header-actions {
            display: flex;
            gap: 12px;
        }

        .card-icon-button {
            width: 45px;
            height: 45px;
            border-radius: 10px;
            border: none;
            background: white;
            color: #A43825;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .card-icon-button:hover {
            background-color: #fff5f5;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(164,56,37,0.2);
        }

        /* Settings Container */
        .settings-container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .settings-tabs {
            display: flex;  
            gap: 0;
            border-bottom: 2px solid #e5e7eb;
            margin-bottom: -0.5rem;
            overflow-x: auto;
            background: white;
            border-radius: 12px 12px 0 0;
            padding: 0 20px;
        }

        .tab-btn {
            padding: 1rem 1.75rem;
            background: none;
            border: none;
            color: #6b7280;
            font-size: 0.9375rem;
            font-weight: 500;
            cursor: pointer;
            position: relative;
            transition: all 0.2s ease;
            white-space: nowrap;
            border-bottom: 3px solid transparent;
        }

        .tab-btn:hover {
            color: #A43825;
            background: #fef7f5;
        }

        .tab-btn.active {
            color: #A43825;
            font-weight: 600;
            border-bottom-color: #A43825;
        }

        .tab-content {
            display: none;
            animation: fadeIn 0.3s ease;
        }

        .tab-content.active {
            display: block;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .settings-section {
            background: white;
           
            border: 1px solid #e5e7eb;
            padding: 0;
            margin-bottom: 1.5rem;
            overflow: hidden;
        }

        .section-header {
            padding: 1.25rem 1.5rem;
            background: #fafbfc;
            border-bottom: 1px solid #e5e7eb;
        }

        .section-title {
            font-size: 1rem;
            font-weight: 600;
            color: #1f2937;
            margin: 0;
        }

        .section-description {
            font-size: 0.875rem;
            color: #6b7280;
            margin: 0.25rem 0 0 0;
        }

        .section-content {
            padding: 1.5rem;
        }

        /* Account Form Panel */
        .account-form-panel {
            background: white;
            border: 1px solid #e6e9ee;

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
            min-height: 40px;
            line-height: 1.2;
            transition: all 0.3s ease;
        }

        .btn-upload {
            background: #1f318e;
            color: white;
            border: none;
            box-shadow: 0 6px 12px rgba(31,49,142,0.12);
        }

        .btn-upload:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(31,49,142,0.18);
        }

        .btn-delete-avatar {
            background: #eef2ff;
            color: #374151;
            border: 1px solid #e6e9ee;
        }

        .btn-delete-avatar:hover {
            background: #fee2e2;
            color: #dc2626;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0,1fr));
            gap: 1rem 1.25rem;
            margin-top: 0.75rem;
        }

        .form-field {
            margin-bottom: 0;
        }

        .full-width {
            grid-column: 1 / -1;
        }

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

        .form-input:focus {
            outline: none;
            border-color: #A43825;
            background: white;
        }

        .hint {
            font-size: 0.85rem;
            color: #6b7280;
            margin-top: 0.25rem;
        }

        .info-item {
            background: #f8fafc;
            padding: 0.75rem;
            border-radius: 8px;
        }

        .info-label {
            margin-bottom: 0.25rem;
            font-weight: 700;
            color: #374151;
            font-size: 0.875rem;
        }

        .info-value {
            font-weight: 600;
            color: #A43825;
        }

        .btn-inline-save {
            padding: 0.5rem 0.9rem;
            background: #A43825;
            border: 2px solid #A43825;
            color: #ffffff;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            white-space: nowrap;
        }

        .btn-inline-save:hover {
            background: #8b2f1e;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(164,56,37,0.18);
        }

        .btn-change-password {
            padding: 0.75rem 1rem;
            background: #A43825;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            white-space: nowrap;
        }

        .btn-change-password:hover {
            background: #8b2f1e;
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(164,56,37,0.22);
        }

        .btn {
            padding: 0.75rem 1.25rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-primary {
            background: #1f318e;
            color: white;
            box-shadow: 0 2px 8px rgba(31,49,142,0.15);
        }

        .btn-primary:hover {
            background: #172560;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(31,49,142,0.25);
        }

        .btn-secondary {
            background: #eef2ff;
            color: #374151;
            border: 1px solid #e6e9ee;
        }

        .btn-secondary:hover {
            background: #dbeafe;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            margin-top: 1.25rem;
        }

        /* Privacy Items */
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
            color: #A43825;
            margin-bottom: 0.25rem;
        }

        .privacy-description {
            font-size: 0.875rem;
            color: #6b7280;
            margin: 0;
        }

        /* Switch Styling */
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
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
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
            background-color: #A43825;
        }

        .switch input:checked + .switch-slider::before {
            transform: translateX(24px);
        }

        .action-buttons-container {
            background: #fafbfc;
            border-top: 1px solid #e5e7eb;
            padding: 1.25rem 1.5rem;
            display: flex;
            justify-content: flex-end;
        }

        @media (max-width: 900px) {
            body {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                padding: 15px;
            }

            .sidebar-header {
                display: none;
            }

            .nav-section {
                display: flex;
                overflow-x: auto;
            }

            .nav-link {
                white-space: nowrap;
            }

            .content-area {
                padding: 20px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-header">
            <img src="https://placehold.co/70x70/A43825/ffffff?text=<?php echo htmlspecialchars($userAvatarText); ?>" alt="Admin Avatar">
            <div class="username"><?php echo htmlspecialchars($userName); ?></div>
            <div class="affiliation">System Administrator</div>
        </div>

        <div class="nav-section">
            <a href="Admin_db.php" class="nav-link">
                <i class="fas fa-chart-line"></i>
                Dashboard
            </a>
            <a href="manage_events.php" class="nav-link">
                <i class="fas fa-calendar-alt"></i>
                Manage Events
            </a>
             <a href="event_reports.php" class="nav-link">
                <i class="fas fa-file-alt"></i>
                Event Reports
            </a>

            <hr class="separator">
            
            <a href="settings_admin.php" class="nav-link active">
                <i class="fas fa-cog"></i>
                Settings
            </a>
            <a href="login.php?logout=true" class="nav-link">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>
        </div>
    </aside>

    <main class="content-area">
        <div class="content-header">
            <h2>Settings</h2>
        
        </div>

        <div class="settings-container">
            
            <div class="settings-tabs">
                <button class="tab-btn active" data-tab="account">Account</button>
                <button class="tab-btn" data-tab="notifications">Notifications</button>
                <button class="tab-btn" data-tab="privacy">Privacy & Security</button>
            </div>

            <!-- Account Tab -->
            <div class="tab-content active" id="account-tab">
                <section class="account-form-panel">
                    <!-- Avatar and Name -->
                    <div class="avatar-row">
                        <div class="avatar-circle"><?php echo htmlspecialchars($userAvatarText); ?></div>
                        <div style="flex:1; min-width:200px;">
                            <h3 style="margin:0; font-size:1.25rem; font-weight:700; color:#A43825;"><?php echo htmlspecialchars($userName); ?></h3>
                            <div class="hint"><?php echo htmlspecialchars($userAffiliation); ?></div>
                            
                        </div>
                    </div>

                    <!-- Info Grid -->
                    <div class="form-grid" style="margin-bottom:1rem;">
                        <div class="info-item">
                            <div class="info-label">Account Role</div>
                            <div class="info-value"><?php echo htmlspecialchars($userRole); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Access Level</div>
                            <div class="info-value">Full Access</div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Department</div>
                            <div class="info-value">Administration</div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Institution</div>
                            <div class="info-value">TIP Manila</div>
                        </div>
                    </div>

                    <!-- Editable Form -->
                    <div style="border-top:1px solid #eef2f6; padding-top:1rem;">
                        <form id="editableAccountForm">
                            <div class="form-grid">
                                <div class="form-field">
                                    <label class="field-label">
                                        <i class="fas fa-user"></i>
                                        Full Name
                                    </label>
                                    <div style="display:flex; gap:0.75rem;">
                                        <input type="text" class="form-input" id="editableName" value="<?php echo htmlspecialchars($userName); ?>" required>
                                        <button type="button" class="btn-inline-save">Save</button>
                                    </div>
                                </div>

                                <div class="form-field">
                                    <label class="field-label">
                                        <i class="fas fa-envelope"></i>
                                        Email Address
                                    </label>
                                    <div style="display:flex; gap:0.75rem;">
                                        <input type="email" class="form-input" id="editableEmail" value="<?php echo htmlspecialchars($userEmail); ?>" required>
                                        <button type="button" class="btn-inline-save">Save</button>
                                    </div>
                                </div>

                                <div class="form-field">
                                    <label class="field-label">
                                        <i class="fas fa-lock"></i>
                                        Password
                                    </label>
                                    <div style="display:flex; gap:0.75rem;">
                                        <input type="password" class="form-input" value="••••••••" disabled>
                                        <button type="button" class="btn-change-password" onclick="alert('Change password modal would open here')">Change Password</button>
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

            <!-- Notifications Tab -->
            <div class="tab-content" id="notifications-tab">
                <div class="settings-section">
                    <div class="section-header">
                        <h3 class="section-title">Notification Preferences</h3>
                        <p class="section-description">Manage how you receive notifications</p>
                    </div>
                    <div class="section-content">
                        <div class="privacy-item">
                            <div class="privacy-info">
                                <div class="privacy-title">Email Notifications</div>
                                <div class="privacy-description">Receive email updates about system activity</div>
                            </div>
                            <div class="switch">
                                <input type="checkbox" id="notif-email" checked>
                                <label for="notif-email" class="switch-slider"></label>
                            </div>
                        </div>

                        <div class="privacy-item">
                            <div class="privacy-info">
                                <div class="privacy-title">Event Approvals</div>
                                <div class="privacy-description">Get notified when events need approval</div>
                            </div>
                            <div class="switch">
                                <input type="checkbox" id="notif-events" checked>
                                <label for="notif-events" class="switch-slider"></label>
                            </div>
                        </div>

              

                        <div class="privacy-item">
                            <div class="privacy-info">
                                <div class="privacy-title">System Alerts</div>
                                <div class="privacy-description">Important system updates and security alerts</div>
                            </div>
                            <div class="switch">
                                <input type="checkbox" id="notif-system" checked>
                                <label for="notif-system" class="switch-slider"></label>
                            </div>
                        </div>
                    </div>
                    <div class="action-buttons-container">
                        <button type="button" class="btn btn-primary" onclick="alert('Notification preferences saved!')">
                            <i class="fas fa-check"></i> Save Preferences
                        </button>
                    </div>
                </div>
            </div>

            <!-- Privacy & Security Tab -->
            <div class="tab-content" id="privacy-tab">
                <div class="settings-section">
                    <div class="section-header">
                        <h3 class="section-title">Privacy & Data Security</h3>
                        <p class="section-description">Control security settings and data access</p>
                    </div>
                    <div class="section-content">
                        <div class="privacy-item">
                            <div class="privacy-info">
                                <div class="privacy-title">Activity Logging</div>
                                <div class="privacy-description">Track all admin actions and system changes</div>
                            </div>
                            <div class="switch">
                                <input type="checkbox" id="privacy-logging" checked>
                                <label for="privacy-logging" class="switch-slider"></label>
                            </div>
                        </div>

                        <div class="privacy-item">
                            <div class="privacy-info">
                                <div class="privacy-title">Two-Factor Authentication</div>
                                <div class="privacy-description">Add an extra layer of security to your admin account</div>
                            </div>
                            <button type="button" class="btn btn-secondary" onclick="alert('2FA setup requires backend configuration')">Enable 2FA</button>
                        </div>

                        <div class="privacy-item">
                            <div class="privacy-info">
                                <div class="privacy-title">Session Timeout</div>
                                <div class="privacy-description">Automatically log out after 30 minutes of inactivity</div>
                            </div>
                            <div class="switch">
                                <input type="checkbox" id="privacy-timeout" checked>
                                <label for="privacy-timeout" class="switch-slider"></label>
                            </div>
                        </div>

                        <div class="privacy-item">
                            <div class="privacy-info">
                                <div class="privacy-title">Data Export</div>
                                <div class="privacy-description">Download all system data and user information</div>
                            </div>
                            <button type="button" class="btn btn-secondary" onclick="alert('Data export functionality')">Export Data</button>
                        </div>
                    </div>
                    <div class="action-buttons-container">
                        <button type="button" class="btn btn-primary" onclick="alert('Privacy settings saved!')">
                            <i class="fas fa-check"></i> Save Security Settings
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <script>
        // Tab functionality
        document.addEventListener('DOMContentLoaded', function () {
            const tabButtons = document.querySelectorAll('.tab-btn');
            const tabContents = document.querySelectorAll('.tab-content');

            tabButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const targetTab = button.getAttribute('data-tab');

                    tabButtons.forEach(btn => btn.classList.remove('active'));
                    tabContents.forEach(content => content.classList.remove('active'));

                    button.classList.add('active');
                    document.getElementById(`${targetTab}-tab`).classList.add('active');
                });
            });
        });

        // Avatar upload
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
                        avatarCircle.textContent = '';
                    };
                    reader.readAsDataURL(file);
                } else {
                    alert('Please select a valid image file.');
                }
            });
        });

        // Delete avatar
        document.addEventListener('DOMContentLoaded', function () {
            const avatarCircle = document.querySelector('.avatar-circle');
            const deleteBtn = document.querySelector('.btn-delete-avatar');

            deleteBtn.addEventListener('click', function () {
                const userInitial = '<?php echo htmlspecialchars($userAvatarText); ?>';
                avatarCircle.style.backgroundImage = 'none';
                avatarCircle.textContent = userInitial;
                avatarCircle.style.background = 'linear-gradient(135deg, #a43825 0%, #8b2f1e 100%)';
                avatarCircle.style.color = 'white';
                avatarCircle.style.fontSize = '2.25rem';
                avatarCircle.style.fontWeight = '700';
                alert('Avatar deleted successfully!');
            });
        });

        // Save individual fields
        document.querySelectorAll('.btn-inline-save').forEach(btn => {
            btn.addEventListener('click', function() {
                const input = this.previousElementSibling;
                if (input && input.value) {
                    alert(`${input.id} saved: ${input.value}`);
                }
            });
        });

        // Form submit
        document.getElementById('editableAccountForm').addEventListener('submit', function(e) {
            e.preventDefault();
            alert('All changes saved successfully! (This is a mockup)');
        });
    </script>

</body>
</html>