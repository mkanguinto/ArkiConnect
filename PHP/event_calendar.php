<?php
// Fix: Added necessary error reporting and explicit type casting for better debugging and security.
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
// IMPORTANT: Ensure 'db_connect.php' uses prepared statements (e.g., PDO or mysqli)
include 'db_connect.php';

$login_page_path = 'http://localhost/FinalProject1/PHP/login.php'; 

// --- Security and Session Management ---

// Handle logout: Always exit after a header redirect.
if (isset($_GET['logout'])) {
    // Regenerate session ID before destroying the session to prevent session fixation.
    session_regenerate_id(true); 
    session_unset();
    session_destroy();
    
    // ⭐ LOGOUT REDIRECT: Gagamitin ang tamang full URL.
    header("Location: " . $login_page_path); 
    exit(); 
}

// Redirect if not logged in: Use strict checks and define allowed roles.
$allowed_roles = ['student', 'org_rep', 'admin'];
// Recommended: Use data from session, not just placeholders.
$user_id = $_SESSION['user_id'] ?? null;
$role = $_SESSION['role'] ?? null;
$userName = $_SESSION['fullname'] ?? 'Architecture Student'; 
$userAffiliation = 'TIP Manila'; // You can make this dynamic if needed

if (empty($user_id) || empty($role) || !in_array($role, $allowed_roles)) {
    // Fix: Clear session data even if role is invalid before redirecting.
    session_unset();
    session_destroy();
    // Gagamitin din ang ABSOLUTE URL dito.
    header("Location: " . $login_page_path); 
    exit();
}

// Ensure role is a string for the switch statement.
$role = (string)$role;

// --- Role-based Link Configuration ---

// Determine dashboard link based on role
$homeLink = '#'; // Default safe link
switch ($role) {
    case 'student':
        $homeLink = 'Student_db.php';
        $pageTitle = 'Event Calendar'; // Updated page title
        break;
    case 'org_rep':
        $homeLink = 'OrgRep_db.php';
        $pageTitle = 'Event Calendar';
        break;
    case 'admin':
        $homeLink = 'Admin_db.php';
        $pageTitle = 'Event Calendar';
        break;
    default:
        $homeLink = '#';
        $pageTitle = 'Event Calendar';
}

// Data for the avatar placeholder
$userAvatarText = strtoupper(substr($userName, 0, 1)); // First letter for avatar placeholder

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../CSS/Student_db.css"> 
</head>
<body>

<div class="dashboard-container" id="dashboard-container">
    
    <!-- LEFT SIDEBAR NAVIGATION -->
    <aside class="sidebar" id="left-sidebar">
        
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
            <a href="event_calendar.php" class="nav-link sub-link-item active active-toggle" title="Event Calendar">
                <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                <span class="link-text">Event Calendar</span>
            </a>
            
            <hr class="separator"> 
            
            <a href="helpcenter.php" class="nav-link" title="Help Center (FAQ)">
                <i class="fas fa-life-ring" aria-hidden="true"></i>
                <span class="link-text">Help Center</span>
            </a>
            
            
            <a href="settings.php" class="nav-link" title="Settings">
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

    <!-- MAIN CONTENT AREA -->
    <main class="content-area" id="content-area">
        <header class="content-header">
            <button id="menu-toggle-left" class="menu-toggle" title="Open Navigation">
                <i class="fas fa-bars"></i>
            </button>
            <h2><?php echo htmlspecialchars($pageTitle); ?></h2> 
            
            <button class="card-icon-button">
                <i class="fas fa-search" style="color: #a43825;"></i>
            </button>
        </header>

        <section class="main-content-layout">
            <style>
                :root {
                  --primary: #a43825;
                  --primary-dark: #8a2e1f;
                  --accent: #ffc107;
                  --bg: #f5f7fa;
                  --card-bg: #ffffff;
                  --text-dark: #1a1a1a;
                  --text-muted: #6c757d;
                  --border: #e9ecef;
                  --success: #10b981;
                  --shadow: 0 2px 8px rgba(0,0,0,0.08);
                  --shadow-lg: 0 8px 24px rgba(0,0,0,0.12);
                }

                /* Main Layout */
                .calendar-wrapper {
                  display: grid;
                  grid-template-columns: 1fr 300px;
                  gap: 24px;
                  margin-bottom: 40px;
                }

                /* Calendar */
                .calendar-container {
                  background: var(--card-bg);
                  border-radius: 12px;
                  box-shadow: var(--shadow);
                  overflow: visible;
                }

                .calendar-header {
                  background: 
                    linear-gradient(rgba(0, 0, 0, 0.3), rgba(0, 0, 0, 0.3)),
                    linear-gradient(135deg, #a43825 0%, #fdf3e7 50%, #a43825 100%);
                  color: white;
                  display: flex;
                  justify-content: space-between;
                  align-items: center;
                  padding: 20px;
                  border-radius: 6px;
                }

                .calendar-header h2 {
                  font-size: 1.3rem;
                  font-weight: 700;
                }

                .calendar-nav {
                  display: flex;
                  gap: 8px;
                }

                .nav-btn {
                  background: white;
                  color: var(--text-dark);
                  border: none;
                  padding: 8px 12px;
                  border-radius: 6px;
                  cursor: pointer;
                  font-weight: 600;
                  transition: all 0.3s;
                }

                .nav-btn:hover {
                  background: #e0ac00;
                  transform: scale(1.05);
                }

                /* Calendar Grid */
                .calendar-grid {
                  display: grid;
                  grid-template-columns: repeat(7, 1fr);
                }

                .day-header {
                  background: #f8f8f8;
                  font-weight: 600;
                  padding: 14px 12px;
                  text-align: center;
                  border-bottom: 1px solid var(--border);
                  color: var(--primary);
                  font-size: 0.9rem;
                }

                .date-cell {
                  border: 1px solid var(--border);
                  border-top: none;
                  padding: 12px;
                  min-height: 110px;
                  text-align: left;
                  position: relative;
                  transition: all 0.3s;
                  cursor: pointer;
                  background: var(--card-bg);
                  display: flex;
                  flex-direction: column;
                  align-items: flex-start;
                  justify-content: flex-start;
                }

                .date-cell:hover {
                  background: #fff9f0;
                }

                .date-cell.empty {
                  background: #f9fafb;
                  cursor: default;
                }

                .date-cell.empty:hover {
                  background: #f9fafb;
                }

                .date-number {
                  font-weight: 600;
                  color: var(--text-dark);
                  font-size: 1.05rem;
                  display: block;
                  margin-bottom: 6px;
                }

                .event-indicator {
                  width: 6px;
                  height: 6px;
                  background: var(--primary);
                  border-radius: 50%;
                  display: inline-block;
                  margin-right: 4px;
                }

                /* Sidebar */
                .events-sidebar {
                  background: var(--card-bg);
                  border-radius: 12px;
                  box-shadow: var(--shadow);
                  padding: 20px;
                  height: fit-content;
                  position: sticky;
                  top: 20px;
                }

                .events-sidebar h3 {
                  color: var(--primary);
                  font-size: 1.1rem;
                  font-weight: 600;
                  margin-bottom: 16px;
                  padding-bottom: 12px;
                  border-bottom: 2px solid var(--accent);
                  display: flex;
                  align-items: center;
                  gap: 8px;
                }

                .events-sidebar h3 i {
                  color: var(--primary);
                }

                .event-list {
                  display: flex;
                  flex-direction: column;
                  gap: 10px;
                  max-height: 650px;
                  overflow-y: auto;
                  padding-right: 4px;
                }

                .event-list::-webkit-scrollbar {
                  width: 5px;
                }

                .event-list::-webkit-scrollbar-thumb {
                  background: var(--border);
                  border-radius: 3px;
                }

                .event-list::-webkit-scrollbar-thumb:hover {
                  background: var(--text-muted);
                }

                .event-card {
                  background: #fff9f0;
                  border-left: 4px solid var(--primary);
                  padding: 12px;
                  border-radius: 8px;
                  transition: all 0.3s;
                }

                .event-card:hover {
                  box-shadow: var(--shadow);
                  transform: translateX(2px);
                }

                .event-card h4 {
                  color: var(--text-dark);
                  font-size: 0.9rem;
                  margin-bottom: 6px;
                  line-height: 1.3;
                  font-weight: 600;
                }

                .event-card p {
                  font-size: 0.8rem;
                  color: var(--text-muted);
                  margin: 3px 0;
                  display: flex;
                  align-items: center;
                  gap: 6px;
                }

                .event-card i {
                  color: var(--primary);
                  font-size: 0.8rem;
                  min-width: 14px;
                }

                /* Responsive */
                @media (max-width: 1024px) {
                  .calendar-wrapper {
                    grid-template-columns: 1fr;
                    gap: 24px;
                  }

                  .events-sidebar {
                    position: static;
                  }
                }

                @media (max-width: 768px) {
                  .date-cell {
                    min-height: 80px;
                    padding: 8px;
                    font-size: 0.9rem;
                  }

                  .date-number {
                    font-size: 0.95rem;
                  }

                  .calendar-wrapper {
                    grid-template-columns: 1fr;
                  }
                }
.event-name {
  font-size: 0.7rem;
  color: white !important;
  font-weight: 500;
  display: block;
  word-wrap: break-word;
  line-height: 1.2;
  background: var(--primary);
  padding: 3px 5px;
  border-radius: 3px;
  width: calc(100% - 4px);
  margin-top: 4px;
  margin-left: 2px;
  box-sizing: border-box;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.event-name:hover {
  white-space: normal;
  z-index: 100;
  position: relative;
  box-shadow: 0 2px 8px rgba(164, 56, 37, 0.3);
}

.event-modal {
  display: none; 
  position: fixed;
  z-index: 9999;
  left: 0; top: 0;
  width: 100%; height: 100%;
  background-color: rgba(0,0,0,0.6);
  justify-content: center; align-items: center;
}

.event-modal-content {
  background: #fff;
  padding: 24px;
  border-radius: 12px;
  width: 90%; max-width: 480px;
  box-shadow: 0 8px 24px rgba(0,0,0,0.2);
  animation: fadeIn 0.3s ease;
  color: #333;
}

.event-modal-close {
  float: right;
  font-size: 1.5rem;
  cursor: pointer;
  color: #a43825;
}

.event-modal-content h2 {
  color: #a43825;
  margin-top: 0;
}

@keyframes fadeIn {
  from {opacity: 0; transform: translateY(-10px);}
  to {opacity: 1; transform: translateY(0);}
}

.date-cell.today {
  border: 2.5px solid var(--primary);
  background: linear-gradient(120deg, #fff5ea 70%, #fff1ed 100%);
  color: var(--primary-dark);
  position: relative;
  z-index: 3;
  box-shadow: 0 0 0 4px #fdeee7;
  animation: popIn 0.28s;
}
.date-cell.today .date-number {
  background: var(--primary);
  color: #fff;
  border-radius: 50%;
  padding: 7px 12px;
  font-size: 1.13rem;
  box-shadow: 0 2px 8px rgba(164,56,37,0.14);
  margin-left: -3px;
  margin-top: -3px;
  transition: background 0.18s, color 0.18s;
}
@keyframes popIn {
  from {transform: scale(0.9);}
  to {transform: scale(1);}
}
            </style>

            <div class="calendar-wrapper">
              <div id="event-modal" class="event-modal">
  <div class="event-modal-content">
    <span class="event-modal-close">&times;</span>
    <h2 id="modal-event-title">Event Title</h2>
    <p><i class="fas fa-calendar-alt"></i> <span id="modal-event-date"></span></p>
    <p><i class="fas fa-clock"></i> <span id="modal-event-time"></span></p>
    <p><i class="fas fa-map-marker-alt"></i> <span id="modal-event-location"></span></p>
    <p id="modal-event-description"></p>
  </div>
</div>

                <!-- Calendar -->
                <div class="calendar-container">
                  <div class="calendar-header">
                    <h2 id="calendar-month-display">October 2025</h2>
                    <div class="calendar-nav">
                      <button class="nav-btn" id="prev-month-btn"><i class="fas fa-chevron-left"></i></button>
                      <button class="nav-btn" id="next-month-btn"><i class="fas fa-chevron-right"></i></button>
                    </div>
                  </div>

<div class="calendar-grid" id="calendar-grid">
  <!-- JS will generate the calendar here -->
</div>
              </div>


                <!-- Sidebar with Dynamic Events -->
                <aside class="events-sidebar">
                  <h3><i class="fas fa-bell"></i> Upcoming Events</h3>
                  <div class="event-list" id="upcoming-events-list">
                    <p style="color: #999; font-size: 0.85rem;">Loading events...</p>
                  </div>
                </aside>
            </div>

<script src="../JavaScript/calendar.js"></script>

</body>
</html>