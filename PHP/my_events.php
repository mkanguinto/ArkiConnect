<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'db_connect.php'; 
session_start();

$user_role_lower = strtolower($_SESSION['role'] ?? '');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'org_rep') {
    header("Location: login.php?error=unauthorized_script_access");
    exit;
}

// Get user info from session
$userName = $_SESSION['fullname'] ?? 'User';
$user_id = $_SESSION['user_id'];
$userAvatarText = strtoupper(substr($userName, 0, 1));

// Fetch REAL events from database - only approved and upcoming events
$events = [];
try {
    $query = "
        SELECT 
            e.id,
            e.title,
            e.description,
            e.event_date,
            e.event_time,
            e.location,
            e.status
        FROM events e
        WHERE e.created_by = ? 
        AND e.status IN ('approved', 'upcoming', 'ongoing')
        ORDER BY e.event_date ASC
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $events[] = [
            'id' => (int)$row['id'],
            'title' => $row['title'],
            'description' => $row['description'],
            'date' => $row['event_date'],
            'time' => $row['event_time'] ?? '00:00:00',
            'location' => $row['location'],
            'status' => $row['status']
        ];
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("Error fetching events: " . $e->getMessage());
    $events = [];
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Events - Org Representative</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-color: #a43825;
            --body-bg: #fafafa;
            --sidebar-bg: #a43825;
            --text-light: #E0E0E0;
            --text-dark: #333333;
            --text-muted: #999999;
            --sidebar-width: 280px;
            --sidebar-width-collapsed: 70px;
            --spacing-xs: 8px;
            --spacing-sm: 12px;
            --spacing-md: 20px;
            --spacing-lg: 24px;
            --spacing-xl: 32px;
            --border-radius-sm: 8px;
            --border-radius: 12px;
            --border-radius-lg: 16px;
            --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.1);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --transition-fast: 0.15s ease-out;
            --transition: 0.25s ease-out;
            --font-xs: 0.75rem;
            --font-sm: 0.875rem;
            --font-base: 1rem;
            --font-lg: 1.125rem;
            --font-xl: 1.25rem;
            --font-2xl: 1.5rem;
            --font-3xl: 1.875rem;
            --leading-tight: 1.25;
            --leading-normal: 1.5;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--body-bg);
            color: var(--text-dark);
            line-height: var(--leading-normal);
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            overflow-x: hidden;
        }

        .dashboard-container {
            display: flex;
            max-width: 100vw;
            width: 100%;
            min-height: 100vh;
        }

        /* LEFT SIDEBAR */
        .sidebar.collapsed {
            width: var(--sidebar-width-collapsed);
            overflow: hidden;
        }

        .sidebar.collapsed .link-text,
        .sidebar.collapsed .user-info,
        .sidebar.collapsed .logo-text,
        .sidebar.collapsed .header-container {
            display: none;
        }

        .sidebar.collapsed .sidebar-top-icons,
        .sidebar.collapsed .user-profile {
            justify-content: center;
            padding: var(--spacing-sm) 0;
        }

        .sidebar.collapsed .user-profile img {
            margin: 0;
            width: 40px;
            height: 40px;
        }

        .sidebar.collapsed .nav-link {
            justify-content: center;
            padding: var(--spacing-sm) 0;
            margin: 4px var(--spacing-xs);
        }

        .sidebar.collapsed .nav-link i:first-child {
            margin: 0;
            width: auto;
        }

        .sidebar.collapsed .separator {
            margin: var(--spacing-md) var(--spacing-xs);
        }

        .sidebar {
            width: var(--sidebar-width);
            background-color: var(--sidebar-bg);
            color: var(--text-light);
            display: flex;
            flex-direction: column;
            padding: var(--spacing-lg) 0;
            position: sticky;
            top: 0;
            height: 100vh;
            transition: width var(--transition);
            flex-shrink: 0;
            overflow-y: auto;
            z-index: 100;
            box-shadow: 4px 0 12px rgba(0, 0, 0, 0.15);
            border-right: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-top-icons {
            display: flex;
            justify-content: space-between;
            flex-direction: row-reverse;
            align-items: center;
            padding: 0 var(--spacing-lg);
            margin-bottom: var(--spacing-xl);
        }

        .sidebar-top-icons button {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: var(--text-light);
            font-size: var(--font-lg);
            cursor: pointer;
            padding: var(--spacing-xs);
            border-radius: var(--border-radius-sm);
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all var(--transition-fast);
        }

        .sidebar-top-icons button:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-1px);
        }

        .sidebar-top-icons .logo img {
            height: 75px;
            width: auto;
            transition: all var(--transition-fast);
            filter: brightness(0) invert(1) !important;
        }

        .nav-section {
            flex-grow: 1;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: var(--spacing-sm) var(--spacing-lg);
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            font-size: var(--font-sm);
            font-weight: 500;
            transition: all var(--transition-fast);
            margin: 4px var(--spacing-sm);
            border-radius: var(--border-radius);
            white-space: nowrap;
            position: relative;
            overflow: hidden;
        }

        .nav-link i:first-child {
            width: 20px;
            text-align: center;
            font-size: var(--font-base);
            margin-right: var(--spacing-md);
            flex-shrink: 0;
            z-index: 1;
            position: relative;
        }

        .nav-link .link-text {
            z-index: 1;
            position: relative;
        }

        .nav-link.active {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            font-weight: 600;
            box-shadow: var(--shadow-md);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .nav-link:hover:not(.active) {
            color: white;
            transform: translateX(4px);
        }

        .separator {
            border: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            margin: var(--spacing-md) var(--spacing-lg);
        }

        .user-profile {
            background: rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(10px);
            display: flex;
            align-items: center;
            padding: var(--spacing-md);
            margin: 0 var(--spacing-sm) var(--spacing-md);
            border-radius: var(--border-radius);
            white-space: nowrap;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all var(--transition-fast);
        }

        .user-profile:hover {
            background: rgba(0, 0, 0, 0.3);
            transform: translateY(-2px);
        }

        .user-profile img {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            margin-right: var(--spacing-sm);
            object-fit: cover;
            border: 2px solid rgba(255, 255, 255, 0.2);
        }

        .user-info .name {
            font-weight: 600;
            font-size: var(--font-sm);
            line-height: var(--leading-tight);
            margin-bottom: 2px;
        }

        .user-info .role {
            font-size: var(--font-xs);
            color: rgba(255, 255, 255, 0.7);
        }

        /* MAIN CONTENT */
        .content-area {
            flex: 1;
            padding: var(--spacing-xl);
            min-height: 100vh;
            overflow-y: auto;
            background: linear-gradient(135deg, #fafafa 0%, #ffffff 100%);
        }

        .content-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: var(--spacing-xl);
            padding-bottom: var(--spacing-lg);
            border-bottom: 2px solid #e5e7eb;
        }

        .header-left {
            display: flex;
            flex-direction: column;
            gap: var(--spacing-xs);
        }

        .header-left h1 {
            font-size: var(--font-3xl);
            font-weight: 700;
            color: var(--primary-color);
            letter-spacing: -0.025em;
        }

        .header-left p {
            font-size: var(--font-sm);
            color: var(--text-muted);
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
        }

        .time-display {
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
            padding: var(--spacing-sm) var(--spacing-md);
            background: white;
            border-radius: var(--border-radius);
            border: 1px solid #e5e7eb;
            box-shadow: var(--shadow-sm);
        }

        .time-display i {
            color: var(--primary-color);
            font-size: var(--font-lg);
        }

        .time-text {
            font-size: var(--font-lg);
            font-weight: 700;
            color: var(--text-dark);
        }

        .main-layout {
            display: grid;
            grid-template-columns: 320px 1fr;
            gap: var(--spacing-xl);
        }

        /* UPCOMING EVENTS LIST */
        .events-sidebar {
            background: white;
            border-radius: var(--border-radius-lg);
            padding: var(--spacing-lg);
            box-shadow: var(--shadow-md);
            height: fit-content;
            max-height: calc(100vh - 200px);
            overflow-y: auto;
        }

        .events-sidebar h2 {
            font-size: var(--font-xl);
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: var(--spacing-lg);
            display: flex;
            align-items: center;
            gap: var(--spacing-xs);
        }

        .events-sidebar h2 i {
            color: var(--primary-color);
        }

        .event-item {
            padding: var(--spacing-md);
            border-radius: var(--border-radius);
            margin-bottom: var(--spacing-sm);
            cursor: pointer;
            transition: all var(--transition-fast);
            border: 2px solid transparent;
            background: #fff9f0;
            border-left: 4px solid var(--primary-color);
        }

        .event-item:hover {
            box-shadow: var(--shadow-md);
            transform: translateX(4px);
        }

        .event-item.active {
            background: #fef2f2;
            border-color: var(--primary-color);
        }

        .event-time {
            display: flex;
            align-items: center;
            gap: var(--spacing-xs);
            color: var(--text-muted);
            font-size: var(--font-xs);
            margin-bottom: var(--spacing-xs);
        }

        .event-time i {
            color: var(--primary-color);
        }

        .event-title {
            font-weight: 600;
            font-size: var(--font-sm);
            color: var(--text-dark);
            margin-bottom: var(--spacing-xs);
        }

        .event-location {
            font-size: var(--font-xs);
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: var(--spacing-xs);
        }

        .event-location i {
            color: var(--primary-color);
        }

        /* CALENDAR */
        .calendar-container {
            background: white;
            border-radius: var(--border-radius-lg);
            padding: var(--spacing-xl);
            box-shadow: var(--shadow-md);
        }

        .calendar-header {
            background: linear-gradient(rgba(0, 0, 0, 0.3), rgba(0, 0, 0, 0.3)),
                        linear-gradient(135deg, #a43825 0%, #fdf3e7 50%, #a43825 100%);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            border-radius: var(--border-radius);
            margin-bottom: var(--spacing-xl);
        }

        .calendar-title {
            font-size: var(--font-2xl);
            font-weight: 700;
        }

        .calendar-nav {
            display: flex;
            gap: var(--spacing-sm);
        }

        .calendar-nav button {
            width: 36px;
            height: 36px;
            border: none;
            background: white;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all var(--transition-fast);
            color: var(--text-dark);
            font-weight: 600;
        }

        .calendar-nav button:hover {
            background: #ffc107;
            transform: scale(1.05);
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 1px;
            background: #f3f4f6;
            border-radius: var(--border-radius);
            overflow: hidden;
        }

        .day-header {
            background: #f8f8f8;
            padding: var(--spacing-md);
            text-align: center;
            font-weight: 600;
            font-size: var(--font-sm);
            color: var(--primary-color);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .calendar-day {
            background: white;
            padding: var(--spacing-md);
            min-height: 120px;
            cursor: pointer;
            transition: all var(--transition-fast);
            position: relative;
            display: flex;
            flex-direction: column;
        }

        .calendar-day:hover {
            background: #fff9f0;
        }

        .calendar-day.other-month {
            background: #fafafa;
            opacity: 0.5;
        }

        .calendar-day.empty {
            background: #f9fafb;
            cursor: default;
        }

        .day-number {
            font-size: var(--font-sm);
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: var(--spacing-xs);
        }

        .calendar-day.today {
            border: 2.5px solid var(--primary-color);
            background: linear-gradient(120deg, #fff5ea 70%, #fff1ed 100%);
            box-shadow: 0 0 0 4px #fdeee7;
            animation: popIn 0.28s;
        }

        .calendar-day.today .day-number {
            background: var(--primary-color);
            color: white;
            border-radius: 50%;
            padding: 7px 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            box-shadow: 0 2px 8px rgba(164, 56, 37, 0.14);
        }

        @keyframes popIn {
            from { transform: scale(0.9); }
            to { transform: scale(1); }
        }

        .event-name {
            font-size: 0.7rem;
            color: white;
            font-weight: 500;
            background: var(--primary-color);
            padding: 3px 5px;
            border-radius: 3px;
            margin-top: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            cursor: pointer;
            transition: all var(--transition-fast);
        }

        .event-name:hover {
            white-space: normal;
            z-index: 100;
            position: relative;
            box-shadow: 0 2px 8px rgba(164, 56, 37, 0.3);
        }

        /* EVENT MODAL */
        .event-modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.6);
            justify-content: center;
            align-items: center;
        }

        .event-modal.show {
            display: flex;
        }

        .event-modal-content {
            background: white;
            padding: var(--spacing-xl);
            border-radius: var(--border-radius-lg);
            width: 90%;
            max-width: 500px;
            box-shadow: var(--shadow-lg);
            animation: fadeIn 0.3s ease;
            position: relative;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .event-modal-close {
            position: absolute;
            right: var(--spacing-lg);
            top: var(--spacing-lg);
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--primary-color);
            transition: all var(--transition-fast);
        }

        .event-modal-close:hover {
            transform: scale(1.1);
            color: var(--primary-color);
        }

        .event-modal-content h2 {
            color: var(--primary-color);
            margin-top: 0;
            margin-bottom: var(--spacing-lg);
            font-size: var(--font-2xl);
        }

        .event-modal-content p {
            margin: var(--spacing-sm) 0;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
        }

        .event-modal-content i {
            color: var(--primary-color);
            width: 20px;
        }

        /* Modal action link/button */
        .modal-actions {
            margin-top: var(--spacing-lg);
            display: flex;
            gap: var(--spacing-sm);
            justify-content: flex-end;
        }
        .btn {
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            background: white;
            color: var(--text-dark);
            text-decoration: none;
            cursor: pointer;
        }
        .btn.primary {
            background: var(--primary-color);
            color: #fff;
            border-color: var(--primary-color);
        }

        .no-events-message {
            text-align: center;
            padding: 40px 20px;
            color: #9ca3af;
        }

        .no-events-message i {
            font-size: 3rem;
            color: #e5e7eb;
            margin-bottom: 15px;
            display: block;
        }

        @media (max-width: 1200px) {
            .main-layout {
                grid-template-columns: 1fr;
            }

            .events-sidebar {
                max-height: 400px;
            }
        }

        @media (max-width: 768px) {
            .content-area {
                padding: var(--spacing-md);
            }

            .header-left h1 {
                font-size: var(--font-2xl);
            }

            .calendar-day {
                min-height: 80px;
                padding: var(--spacing-sm);
            }

            .event-name {
                font-size: 0.6rem;
                padding: 2px 4px;
            }
        }
    </style>
</head>
<body>

<div class="dashboard-container">
    
    <!-- LEFT SIDEBAR -->
    <aside class="sidebar" id="left-sidebar">
        <div class="sidebar-top-icons">
            <button class="menu-toggle-desktop" id="collapse-toggle" title="Collapse sidebar">
                <i class="fas fa-bars"></i>
            </button>
            
            <div class="header-container">
                <div class="logo">
                    <a href="index.php">
                        <img src="../Images/arkiconnect.png" alt="Arki Connect Logo">
                    </a>
                </div>
            </div>
        </div>

        <div class="nav-section">
            <a href="OrgRep_db.php" class="nav-link" title="Org Dashboard">
                <i class="fas fa-chart-line" aria-hidden="true"></i>
                <span class="link-text">Dashboard</span>
            </a>
            
            <a href="create_event.php" class="nav-link" title="Create New Event">
                <i class="fas fa-plus-circle" aria-hidden="true"></i>
                <span class="link-text">Create Event</span>
            </a>

            <a href="my_events.php" class="nav-link active" title="My Events List & Calendar">
                <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                <span class="link-text">My Events</span>
            </a>

            <a href="registration_reports.php" class="nav-link" title="Registration Reports & Export">
                <i class="fas fa-file-export" aria-hidden="true"></i>
                <span class="link-text">Registration Reports</span>
            </a>
            
            <hr class="separator"> 
            
            <a href="my_organization.php" class="nav-link" title="About My Organization">
                <i class="fas fa-info-circle" aria-hidden="true"></i>
                <span class="link-text">My Organization</span>
            </a>
            
            <a href="helpcenter_org.php" class="nav-link" title="Help Center (FAQ)">
                <i class="fas fa-life-ring" aria-hidden="true"></i>
                <span class="link-text">Help Center</span>
            </a>
            
            <hr class="separator"> 
            
            <a href="settings_org.php" class="nav-link" title="Settings">
                <i class="fas fa-cog" aria-hidden="true"></i>
                <span class="link-text">Settings</span>
            </a>
            
            <a href="login.php?logout=true" class="nav-link logout-link" title="Sign out">
                <i class="fas fa-sign-out-alt" aria-hidden="true"></i>
                <span class="link-text">Logout</span>
            </a>
        </div>
        
        <div class="user-profile">
            <img src="https://placehold.co/40x40/A43825/white?text=<?php echo htmlspecialchars($userAvatarText); ?>" alt="Organization Avatar" loading="lazy"> 
            <div class="user-info">
                <div class="name"><?php echo htmlspecialchars($userName); ?></div>
                <div class="role">ASAPHIL - TIP Manila</div>
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="content-area">
        <header class="content-header">
            <div class="header-left">
                <h1>My Events</h1>
                <p>Manage and view all your organization's events</p>
            </div>
            <div class="header-right">
                <div class="time-display">
                    <i class="fas fa-clock"></i>
                    <span class="time-text">08:20 PM</span>
                </div>
            </div>
        </header>

        <div class="main-layout">
            <!-- UPCOMING EVENTS SIDEBAR -->
            <div class="events-sidebar">
                <h2><i class="fas fa-bell"></i> Upcoming Events</h2>
                
                <div id="upcomingEventsList">
                    <!-- Events will be populated by JavaScript -->
                </div>
            </div>

            <!-- CALENDAR -->
            <div class="calendar-container">
                <div class="calendar-header">
                    <h2 class="calendar-title" id="calendar-month-display">October 2025</h2>
                    <div class="calendar-nav">
                        <button id="prev-month-btn"><i class="fas fa-chevron-left"></i></button>
                        <button id="next-month-btn"><i class="fas fa-chevron-right"></i></button>
                    </div>
                </div>

                <div class="calendar-grid" id="calendar-grid">
                    <!-- Calendar will be generated by JavaScript -->
                </div>
            </div>
        </div>
    </main>

</div>

<!-- EVENT MODAL -->
<div id="event-modal" class="event-modal">
    <div class="event-modal-content">
        <span class="event-modal-close">&times;</span>
        <h2 id="modal-event-title">Event Title</h2>
        <p><i class="fas fa-calendar-alt"></i> <span id="modal-event-date"></span></p>
        <p><i class="fas fa-clock"></i> <span id="modal-event-time"></span></p>
        <p><i class="fas fa-map-marker-alt"></i> <span id="modal-event-location"></span></p>
        <p id="modal-event-description" style="margin-top: var(--spacing-lg); padding-top: var(--spacing-lg); border-top: 1px solid #e5e7eb;"></p>

        <div class="modal-actions">
            <a id="modal-view-link" class="btn primary" href="#" role="button">View / Edit</a>
            <a class="btn" href="my_events.php">Close</a>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const collapseToggle = document.getElementById('collapse-toggle');
  const leftSidebar = document.getElementById('left-sidebar');
  const dashboardContainer = document.querySelector('.dashboard-container');

  if (collapseToggle && leftSidebar && dashboardContainer) {
    collapseToggle.addEventListener('click', () => {
      leftSidebar.classList.toggle('collapsed');
    });
  }
});

// Real-time events data from PHP
const eventsData = <?php echo json_encode($events); ?>;

// Convert events to calendar format
const calendarEvents = {};
eventsData.forEach(event => {
    const date = new Date(event.date);
    const day = date.getDate();
    if (!calendarEvents[day]) {
        calendarEvents[day] = [];
    }
    calendarEvents[day].push({
        id: event.id,
        title: event.title,
        time: event.time,
        location: event.location,
        description: event.description,
        date: event.date
    });
});

// Populate upcoming events sidebar
function populateUpcomingEvents() {
    const listContainer = document.getElementById('upcomingEventsList');
    
    if (eventsData.length === 0) {
        listContainer.innerHTML = `
            <div class="no-events-message">
                <i class="fas fa-calendar-times"></i>
                <p>No upcoming events</p>
            </div>
        `;
        return;
    }

    // Sort events by date
    const sortedEvents = [...eventsData].sort((a, b) => new Date(a.date) - new Date(b.date));
    
    listContainer.innerHTML = sortedEvents.map(event => `
        <div class="event-item" 
             data-event-id="${event.id}"
             data-event-title="${event.title}" 
             data-event-date="${new Date(event.date).toLocaleDateString('en-US', {year: 'numeric', month: 'short', day: 'numeric'})}"
             data-event-time="${formatTime(event.time)}"
             data-event-location="${event.location}"
             data-event-description="${event.description}">
            <div class="event-time">
                <i class="fas fa-clock"></i>
                ${formatTime(event.time)}
            </div>
            <div class="event-title">${event.title}</div>
            <div class="event-location">
                <i class="fas fa-map-marker-alt"></i>
                ${event.location}
            </div>
        </div>
    `).join('');

    // Add event listeners
    document.querySelectorAll('.event-item').forEach(item => {
        item.addEventListener('click', function() {
            document.querySelectorAll('.event-item').forEach(i => i.classList.remove('active'));
            this.classList.add('active');
            showEventModal(this);
        });
    });
}

function formatTime(time) {
    if (!time) return 'TBD';
    const [hours, minutes] = time.split(':');
    const h = parseInt(hours);
    const ampm = h >= 12 ? 'PM' : 'AM';
    const displayHours = h % 12 || 12;
    return `${displayHours}:${minutes} ${ampm}`;
}

// Calendar functionality
let currentMonth = new Date().getMonth();
let currentYear = new Date().getFullYear();

function generateCalendar(month, year) {
    const calendarGrid = document.getElementById('calendar-grid');
    const monthDisplay = document.getElementById('calendar-month-display');
    
    const monthNames = ['January', 'February', 'March', 'April', 'May', 'June',
                       'July', 'August', 'September', 'October', 'November', 'December'];
    
    monthDisplay.textContent = `${monthNames[month]} ${year}`;
    calendarGrid.innerHTML = '';
    
    // Add day headers
    const dayHeaders = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    dayHeaders.forEach(day => {
        const header = document.createElement('div');
        header.className = 'day-header';
        header.textContent = day;
        calendarGrid.appendChild(header);
    });
    
    // Get first day of month and number of days
    const firstDay = new Date(year, month, 1).getDay();
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const daysInPrevMonth = new Date(year, month, 0).getDate();
    
    // Adjust for Monday start
    const startDay = firstDay === 0 ? 6 : firstDay - 1;
    
    // Get today's date
    const today = new Date();
    const isCurrentMonth = (month === today.getMonth() && year === today.getFullYear());
    const todayDate = today.getDate();
    
    // Add previous month's days
    for (let i = startDay - 1; i >= 0; i--) {
        const day = daysInPrevMonth - i;
        const dayCell = document.createElement('div');
        dayCell.className = 'calendar-day other-month';
        dayCell.innerHTML = `<div class="day-number">${day}</div>`;
        calendarGrid.appendChild(dayCell);
    }
    
    // Add current month's days
    for (let day = 1; day <= daysInMonth; day++) {
        const dayCell = document.createElement('div');
        dayCell.className = 'calendar-day';
        
        if (isCurrentMonth && day === todayDate) {
            dayCell.classList.add('today');
        }
        
        const dayNumber = document.createElement('div');
        dayNumber.className = 'day-number';
        dayNumber.textContent = day;
        dayCell.appendChild(dayNumber);
        
        // Add events if they exist for this day
        if (calendarEvents[day]) {
            calendarEvents[day].forEach(evt => {
                const eventName = document.createElement('div');
                eventName.className = 'event-name';
                eventName.textContent = evt.title;
                eventName.onclick = (e) => {
                    e.stopPropagation();
                    showEventModalFromCalendar(evt);
                };
                dayCell.appendChild(eventName);
            });
        }
        
        calendarGrid.appendChild(dayCell);
    }
    
    // Add next month's days
    const totalCells = calendarGrid.children.length - 7;
    const remainingCells = 42 - totalCells;
    
    for (let day = 1; day <= remainingCells; day++) {
        const dayCell = document.createElement('div');
        dayCell.className = 'calendar-day other-month';
        dayCell.innerHTML = `<div class="day-number">${day}</div>`;
        calendarGrid.appendChild(dayCell);
    }
}

function showEventModal(eventItem) {
    const modal = document.getElementById('event-modal');
    
    document.getElementById('modal-event-title').textContent = eventItem.dataset.eventTitle;
    document.getElementById('modal-event-date').textContent = eventItem.dataset.eventDate;
    document.getElementById('modal-event-time').textContent = eventItem.dataset.eventTime;
    document.getElementById('modal-event-location').textContent = eventItem.dataset.eventLocation;
    document.getElementById('modal-event-description').textContent = eventItem.dataset.eventDescription;
    
    const viewLink = document.getElementById('modal-view-link');
    viewLink.href = `event_detailsedit.php?id=${encodeURIComponent(eventItem.dataset.eventId)}`;

    modal.classList.add('show');
}

function showEventModalFromCalendar(evt) {
    const modal = document.getElementById('event-modal');
    const monthNames = ['January', 'February', 'March', 'April', 'May', 'June',
                       'July', 'August', 'September', 'October', 'November', 'December'];
    const date = new Date(evt.date);
    
    document.getElementById('modal-event-title').textContent = evt.title;
    document.getElementById('modal-event-date').textContent = `${monthNames[date.getMonth()]} ${date.getDate()}, ${date.getFullYear()}`;
    document.getElementById('modal-event-time').textContent = formatTime(evt.time);
    document.getElementById('modal-event-location').textContent = evt.location;
    document.getElementById('modal-event-description').textContent = evt.description;
    
    const viewLink = document.getElementById('modal-view-link');
    viewLink.href = `event_detailsedit.php?id=${encodeURIComponent(evt.id)}`;

    modal.classList.add('show');
}

// Close modal
document.querySelector('.event-modal-close').addEventListener('click', () => {
    document.getElementById('event-modal').classList.remove('show');
});

document.getElementById('event-modal').addEventListener('click', (e) => {
    if (e.target.id === 'event-modal') {
        document.getElementById('event-modal').classList.remove('show');
    }
});

// Navigation buttons
document.getElementById('prev-month-btn').addEventListener('click', () => {
    currentMonth--;
    if (currentMonth < 0) {
        currentMonth = 11;
        currentYear--;
    }
    generateCalendar(currentMonth, currentYear);
});

document.getElementById('next-month-btn').addEventListener('click', () => {
    currentMonth++;
    if (currentMonth > 11) {
        currentMonth = 0;
        currentYear++;
    }
    generateCalendar(currentMonth, currentYear);
});

// Update time display
function updateTime() {
    const now = new Date();
    let hours = now.getHours();
    const minutes = String(now.getMinutes()).padStart(2, '0');
    const ampm = hours >= 12 ? 'PM' : 'AM';
    hours = hours % 12 || 12;
    document.querySelector('.time-text').textContent = `${String(hours).padStart(2, '0')}:${minutes} ${ampm}`;
}

// Initialize
updateTime();
setInterval(updateTime, 60000);
populateUpcomingEvents();
generateCalendar(currentMonth, currentYear);

// Auto-refresh every 30 seconds to check for new approved events
setInterval(() => {
    location.reload();
}, 30000);
</script>

</body>
</html>