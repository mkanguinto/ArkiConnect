<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'db_connect.php'; 
session_start();

// SECURITY CHECK
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'org_rep') {
    header("Location: login.php?error=unauthorized_script_access");
    exit;
}

$userName = $_SESSION['fullname'] ?? 'User';
$user_id = $_SESSION['user_id'];
$userAvatarText = strtoupper(substr($userName, 0, 1));

// ===== FETCH REAL DATA FROM DATABASE - APPROVED EVENTS ONLY =====
$reports = [];
try {
    $query = "
        SELECT 
            e.id,
            e.title as event,
            e.event_date as date,
            e.status,
            (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id AND status = 'confirmed') as registered
        FROM events e
        WHERE e.created_by = ? 
        AND e.status IN ('approved', 'upcoming', 'ongoing', 'completed')
        ORDER BY e.event_date DESC
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $reports[] = [
            'id' => (int)$row['id'],
            'event' => $row['event'],
            'date' => $row['date'],
            'registered' => (int)$row['registered'],
            'status' => ucfirst($row['status'])
        ];
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("Error fetching events: " . $e->getMessage());
    $reports = [];
}

function h($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Registration Reports</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous">
<link rel="stylesheet" href="../CSS/OrgRep_db.css">
<style>
    :root{
        --sidebar-width: 280px;
        --sidebar-width-collapsed: 70px;
        --bg:#f4f6fb;
        --card:#ffffff;
        --primary:#a43825;
        --muted:#6b7280;
        --border:#e6e9ef;
        --radius:12px;
        --shadow: 0 10px 30px rgba(20,24,31,0.06);
        --gap:16px;
        --spacing-xl:32px;
        --spacing-lg:24px;
    }
    *{box-sizing:border-box}
    body{
        margin:0;
        font-family: "Inter", "Segoe UI", Arial, sans-serif;
        background:var(--bg);
        color:#1f2937;
        -webkit-font-smoothing:antialiased;
    }

    .dashboard-container { display:flex; min-height:100vh; }
    .dashboard-container.sidebar-collapsed .content-area {
        margin-left: var(--sidebar-width-collapsed);
    }

    /* LEFT SIDEBAR */
    .sidebar {
        width: var(--sidebar-width);
        background-color: #a43825;
        color: #E0E0E0;
        display: flex;
        flex-direction: column;
        padding: 24px 0;
        position: sticky;
        top: 0;
        left: 0;
        height: 100vh;
        transition: width .25s ease, transform .25s ease;
        flex-shrink: 0;
        overflow-y: auto;
        z-index: 100;
        box-shadow: 4px 0 12px rgba(0, 0, 0, 0.15);
        border-right: 1px solid rgba(255,255,255,0.1);
        transform: translateX(0);
    }

    body.sidebar-open .content-area {
        margin-left: 0;
    }

    .sidebar.active {
        position: fixed;
        left: 0;
        top: 0;
        transform: translateX(0);
        height: 100vh;
        z-index: 220;
        width: var(--sidebar-width);
    }

    .sidebar-top-icons {
        display:flex;
        justify-content:space-between;
        flex-direction:row-reverse;
        align-items:center;
        padding:0 24px;
        margin-bottom:28px;
    }
    .sidebar-top-icons button {
        background: rgba(255,255,255,0.1);
        border:1px solid rgba(255,255,255,0.2);
        color: #E0E0E0;
        font-size: 16px;
        cursor:pointer;
        padding:6px;
        border-radius:8px;
        width:36px; height:36px;
        display:flex; align-items:center; justify-content:center;
    }
    .logo { display:flex; align-items:center; padding-left: 18px; }
    .logo img { height:75px; filter: brightness(0) invert(1); }

    .nav-section { flex-grow:1; padding: 0 8px; }
    .nav-link {
        display:flex; align-items:center; padding:12px 24px; color: rgba(255,255,255,0.9);
        text-decoration:none; font-size:14px; font-weight:500; transition:all .12s; margin:4px 8px; border-radius:12px;
    }
    .nav-link i:first-child { width:20px; text-align:center; margin-right:16px; }
    .nav-link:hover { background: rgba(255,255,255,0.06); transform: translateX(6px); }
    .nav-link.active { background: rgba(255,255,255,0.15); color:#fff; font-weight:600; box-shadow: 0 6px 18px rgba(0,0,0,0.08); }

    .separator { border:0; height:1px; background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent); margin:20px 18px; }

    .user-profile {
        background: rgba(0,0,0,0.12);
        display:flex; align-items:center; padding:16px; margin:0 12px 18px; border-radius:12px;
    }
    .user-profile img { width:44px; height:44px; border-radius:50%; margin-right:12px; object-fit:cover; border:2px solid rgba(255,255,255,0.2); }
    .user-info .name { font-weight:600; font-size:14px; }
    .user-info .role { font-size:12px; color: rgba(255,255,255,0.8); }

    .overlay {
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.45);
        display: none;
        z-index: 200;
        transition: opacity .2s ease;
    }
    .overlay.active { display:block; }

    /* MAIN CONTENT */
    .content-area {
        flex: 1;
        width: 100%;
        min-height: 100vh;
        overflow-y: auto;
        background: linear-gradient(135deg, #fafafa 0%, #ffffff 100%);
        transition: all 0.25s ease;
        padding: 32px 40px;
        box-sizing: border-box;
    }

    .content-header {
        display:flex;
        align-items:center;
        justify-content:space-between;
        margin-bottom: var(--spacing-lg);
        padding-bottom: var(--spacing-lg);
        border-bottom: 2px solid #e5e7eb;
    }
    .content-header .header-left h1 { margin:0; color:var(--primary); font-size:1.9rem; font-weight: 700; }
    .content-header .header-left p { margin:6px 0 0 0; color:var(--muted); }

    .controls {
        display:flex;
        gap:12px;
        align-items:center;
    }
    .controls .btn {
        padding:10px 14px;
        border-radius:8px;
        border:1px solid var(--border);
        background:#fff;
        cursor:pointer;
        font-weight:600;
        color:#1f2937;
        display:inline-flex;
        gap:8px;
        align-items:center;
    }
    .controls .btn.primary {
        background:var(--primary);
        color:#fff;
        border-color:transparent;
    }

    .filters {
        display:flex; gap:12px; align-items:center; margin:20px 0; flex-wrap:wrap;
    }
    .filters select, .filters input[type="date"] {
        padding:10px 12px; border-radius:8px; border:1px solid var(--border); background:#fff;
        font-size:0.95rem;
    }

    .report-card { background:#fff; border-radius:12px; box-shadow:var(--shadow); border:1px solid var(--border); padding:18px; }

    .report-summary {
        display:flex; gap:18px; margin-bottom:16px;
    }
    .summary-item {
        background:#fff; border-radius:10px; padding:14px; flex:1; border:1px solid #f0f3f6;
        display:flex; flex-direction:column; gap:6px;
    }
    .summary-item .num { font-size:1.5rem; font-weight:800; color:var(--primary); }
    .summary-item .label { color:var(--muted); font-weight:600; }

    .report-table-wrap { overflow:auto; }
    table.report-table { width:100%; border-collapse:collapse; margin-top:12px; }
    table.report-table th, table.report-table td { padding:12px 10px; text-align:left; border-bottom:1px dashed #eef1f6; }
    table.report-table th { color:var(--muted); font-weight:700; font-size:0.9rem; }

    .actions-right { display:flex; gap:10px; align-items:center; }

    .report-status-card {
        background: #fff;
        border-radius: 12px;
        box-shadow: var(--shadow);
        border: 1px solid var(--border);
        padding: 24px;
        margin-top: 32px;
    }

    .report-status-card h2 {
        margin-bottom: 16px;
        font-size: 1.2rem;
        color: var(--primary);
    }

    .report-status-card table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 12px;
    }

    .report-status-card th,
    .report-status-card td {
        padding: 12px 10px;
        text-align: left;
        border-bottom: 1px dashed #eef1f6;
    }

    .report-status-card th {
        color: var(--muted);
        font-weight: 700;
        font-size: 0.9rem;
    }

    #applyFilterBtn {
        padding: 9px 16px;
        background-color: var(--primary);
        color: #fff;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        font-size: 0.95rem;
        cursor: pointer;
        transition: background 0.2s ease, box-shadow 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    #applyFilterBtn:hover {
        background-color: #8f2f1f;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
    }

    .btn.view {
        background-color: #f3f4f6;
        color: #1f2937;
        border: 1px solid var(--border);
        padding: 8px 14px;
        border-radius: 8px;
        font-size: 0.9rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: background 0.2s ease, box-shadow 0.2s ease;
    }

    .btn.view i {
        color: var(--primary);
    }

    .btn.view:hover {
        background-color: #e5e7eb;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
    }
    
    #refreshBtn {
        padding: 10px 16px;
        background-color: #f3f4f6;
        color: #1f2937;
        border: 1px solid var(--border);
        border-radius: 8px;
        font-weight: 600;
        font-size: 0.95rem;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: background 0.2s ease, box-shadow 0.2s ease;
    }

    #refreshBtn i {
        color: var(--primary);
        font-size: 1rem;
    }

    #refreshBtn:hover {
        background-color: #e5e7eb;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
    }

    .no-events {
        text-align: center;
        padding: 40px 20px;
        color: #9ca3af;
    }

    .no-events i {
        font-size: 3rem;
        color: #e5e7eb;
        margin-bottom: 15px;
        display: block;
    }

    @media (max-width:1000px){
        .sidebar { transform: translateX(-100%); position:fixed; left:0; top:0; height:100%; width:var(--sidebar-width); }
        .sidebar.active { transform: translateX(0); }
        .content-area { padding:16px; margin-left: 0; }
        .filters { flex-direction:column; align-items:stretch; }
    }
</style>
</head>
<body>
<div class="dashboard-container" id="dashboard-container">

    <!-- LEFT SIDEBAR -->
    <aside class="sidebar" id="left-sidebar">
        <div class="sidebar-top-icons">
            <button class="menu-toggle-desktop" id="collapse-toggle" title="Collapse sidebar">
                <i class="fas fa-bars"></i>
            </button>
            <div class="header-container">
                <div class="logo">
                    <a href="OrgRep_db.php">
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

            <a href="my_events.php" class="nav-link" title="My Events List & Calendar">
                <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                <span class="link-text">My Events</span>
            </a>

            <a href="registration_reports.php" class="nav-link active" title="Registration Reports & Export">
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
    <main class="content-area" id="content-area">
        <header class="content-header" role="banner">
            <div class="header-left" style="margin-left:12px;">
                <h1>Registration Reports</h1>
            </div>
            <div class="header-right actions-right" style="margin-left:auto;">
                <button class="btn" id="refreshBtn"><i class="fas fa-sync-alt"></i> Refresh</button>
            </div>
        </header>

        <div class="content-inner">
            <?php if (empty($reports)): ?>
                <div class="report-card">
                    <div class="no-events">
                        <i class="fas fa-calendar-times"></i>
                        <h3>No Approved Events Yet</h3>
                        <p>Once your events are approved by admin, they will appear here.</p>
                        <a href="create_event.php" style="color: var(--primary); text-decoration: none; font-weight: 600; margin-top: 10px; display: inline-block;">
                            <i class="fas fa-plus-circle"></i> Create Event
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="report-card" role="region" aria-label="Reports">
                    <div class="report-table-wrap">
                        <table class="report-table" aria-label="Registration reports table">
                            <thead>
                                <tr>
                                    <th>Event</th>
                                    <th>Date</th>
                                    <th>Registrants</th>
                                    <th style="text-align:right">Action</th>
                                </tr>
                            </thead>
                            <tbody id="reportBody">
                                <?php foreach($reports as $r): ?>
                                    <tr data-event-id="<?php echo h($r['id']); ?>" data-date="<?php echo h($r['date']); ?>">
                                        <td><?php echo h($r['event']); ?></td>
                                        <td><?php echo date("F j, Y", strtotime($r['date'])); ?></td>
                                        <td><?php echo h($r['registered']); ?></td>
                                        <td style="text-align:right">
                                            <button class="btn view" onclick="viewEventRegistrants(<?php echo h($r['id']); ?>)">
                                                <i class="fas fa-eye"></i> View
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Event Status Overview -->
                <div class="report-status-card" role="region" aria-label="Event status overview">
                    <h2 style="margin-bottom:16px; color:var(--primary); font-size:1.2rem;">Event Status Overview</h2>
                    <table class="report-table" aria-label="Event status table">
                        <thead>
                            <tr>
                                <th>Event</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($reports as $r): 
                                $status = strtolower($r['status']);
                                $color = $status === 'upcoming' ? '#3b82f6' : ($status === 'ongoing' ? '#10b981' : ($status === 'completed' ? '#6b7280' : '#ef4444'));
                            ?>
                                <tr>
                                    <td><?php echo h($r['event']); ?></td>
                                    <td><?php echo date("F j, Y", strtotime($r['date'])); ?></td>
                                    <td>
                                        <span style="font-weight:600; color:<?php echo $color; ?>"><?php echo h($r['status']); ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Overlay for mobile menu -->
<div id="mobile-overlay" class="overlay" aria-hidden="true"></div>

<script src="../JavaScript/OrgRep_db.js"></script>
<script>
    function viewEventRegistrants(eventId) {
        window.location.href = `event_registrants.php?id=${eventId}`;
    }

    document.addEventListener('DOMContentLoaded', () => {
        const collapseToggle = document.getElementById('collapse-toggle');
        const leftSidebar = document.getElementById('left-sidebar');
        const dashboardContainer = document.getElementById('dashboard-container');
        const refreshBtn = document.getElementById('refreshBtn');

        if (collapseToggle && leftSidebar && dashboardContainer) {
            collapseToggle.addEventListener('click', () => {
                leftSidebar.classList.toggle('collapsed');
                dashboardContainer.classList.toggle('sidebar-collapsed');
            });
        }

        // Refresh button
        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => {
                location.reload();
            });
        }
    });

    // Auto-refresh every 30 seconds to check for new approved events
    setInterval(() => {
        location.reload();
    }, 30000);
</script>

</body>
</html>