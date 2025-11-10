<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

include 'db_connect.php';

$user_id = $_SESSION['user_id'] ?? null;
$role = $_SESSION['role'] ?? null;

if ($role !== 'admin' || empty($user_id)) {
    header("Location: login.php");
    exit();
}

// Get organizations for filter
$orgs_result = $conn->query("SELECT id, fullname FROM users WHERE role = 'org_rep' ORDER BY fullname");
$organizations = $orgs_result->fetch_all(MYSQLI_ASSOC);

// Get filter parameters
$filter_status = $_GET['status'] ?? 'all';
$filter_org = $_GET['org'] ?? 'all';
$filter_date_from = $_GET['date_from'] ?? '';
$filter_date_to = $_GET['date_to'] ?? '';

// Build query with filters
$where_conditions = ["1=1"];
$params = [];
$param_types = '';

if ($filter_status !== 'all') {
    $where_conditions[] = "e.status = ?";
    $params[] = $filter_status;
    $param_types .= 's';
}

if ($filter_org !== 'all') {
    $where_conditions[] = "e.created_by = ?";
    $params[] = $filter_org;
    $param_types .= 'i';
}

if (!empty($filter_date_from)) {
    $where_conditions[] = "e.event_date >= ?";
    $params[] = $filter_date_from;
    $param_types .= 's';
}

if (!empty($filter_date_to)) {
    $where_conditions[] = "e.event_date <= ?";
    $params[] = $filter_date_to;
    $param_types .= 's';
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Get statistics
$stats_sql = "SELECT 
                COUNT(*) as total_events,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_events,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_events,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_events,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_events,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_events
              FROM events e
              {$where_clause}";

$stats_stmt = $conn->prepare($stats_sql);
if (!empty($params)) {
    $stats_stmt->bind_param($param_types, ...$params);
}
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

// Get events with details
$events_sql = "SELECT 
                e.id,
                e.title,
                e.description,
                e.event_date,
                e.event_time,
                e.location,
                e.status,
                e.created_at,
                e.approved_at,
                u.fullname as org_name,
                u.email as org_email,
                (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id AND status = 'confirmed') as total_registrations
              FROM events e
              LEFT JOIN users u ON e.created_by = u.id
              {$where_clause}
              ORDER BY e.created_at DESC";

$events_stmt = $conn->prepare($events_sql);
if (!empty($params)) {
    $events_stmt->bind_param($param_types, ...$params);
}
$events_stmt->execute();
$events_result = $events_stmt->get_result();
$events = $events_result->fetch_all(MYSQLI_ASSOC);

$userName = $_SESSION['fullname'] ?? 'Admin User';
$userAvatarText = strtoupper(substr($userName, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Reports - Admin Dashboard</title>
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

        .filter-section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .filter-section h3 {
            color: #1f2937;
            font-size: 1.2rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }

        .filter-group select,
        .filter-group input {
            padding: 10px 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: border-color 0.3s ease;
        }

        .filter-group select:focus,
        .filter-group input:focus {
            outline: none;
            border-color: #A43825;
        }

        .filter-actions {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background-color: #A43825;
            color: white;
        }

        .btn-primary:hover {
            background-color: #8a2f1e;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background-color: #e5e7eb;
            color: #374151;
        }

        .btn-secondary:hover {
            background-color: #d1d5db;
        }

        .btn-success {
            background-color: #10b981;
            color: white;
        }

        .btn-success:hover {
            background-color: #059669;
            transform: translateY(-2px);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            text-align: center;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: #A43825;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.9rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-card.approved .stat-value { color: #10b981; }
        .stat-card.pending .stat-value { color: #f59e0b; }
        .stat-card.rejected .stat-value { color: #ef4444; }
        .stat-card.cancelled .stat-value { color: #6b7280; }
        .stat-card.completed .stat-value { color: #3b82f6; }

        .table-container {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            overflow-x: auto;
        }

        .table-container h3 {
            color: #1f2937;
            font-size: 1.3rem;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background-color: #f9fafb;
            border-bottom: 2px solid #e5e7eb;
        }

        thead th {
            text-align: left;
            padding: 12px 16px;
            font-size: 0.85rem;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        tbody tr {
            border-bottom: 1px solid #f3f4f6;
            transition: background-color 0.15s ease;
        }

        tbody tr:hover {
            background-color: #f9fafb;
        }

        tbody td {
            padding: 14px 16px;
            color: #374151;
            font-size: 0.9rem;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-block;
        }

        .status-badge.approved { background-color: #d1fae5; color: #065f46; }
        .status-badge.pending { background-color: #fef3c7; color: #92400e; }
        .status-badge.rejected { background-color: #fee2e2; color: #991b1b; }
        .status-badge.cancelled { background-color: #f3f4f6; color: #374151; }
        .status-badge.completed { background-color: #dbeafe; color: #1e40af; }

        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: #9ca3af;
        }

        .no-data i {
            font-size: 4rem;
            color: #d1d5db;
            margin-bottom: 20px;
        }

        @media (max-width: 900px) {
            .sidebar {
                width: 100%;
                padding: 15px;
            }

            .content-area {
                padding: 20px;
            }

            .filter-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-header">
            <img src="https://placehold.co/70x70/A43825/ffffff?text=<?php echo htmlspecialchars($userAvatarText); ?>" alt="Admin Avatar">
            <div class="username"><?php echo htmlspecialchars($userName); ?></div>
            <div class="affiliation">System Admin</div>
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
            <a href="event_reports.php" class="nav-link active">
                <i class="fas fa-file-alt"></i>
                Event Reports
            </a>
            
            <hr class="separator">
            
            <a href="settings_admin.php" class="nav-link">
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
            <h2><i class="fas fa-file-chart-line"></i> Event Reports</h2>
        </div>

        <!-- Filter Section -->
        <section class="filter-section">
            <h3><i class="fas fa-filter"></i> Filter Reports</h3>
            <form method="GET" action="event_reports.php">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label for="status">Event Status</label>
                        <select name="status" id="status">
                            <option value="all" <?= $filter_status === 'all' ? 'selected' : '' ?>>All Statuses</option>
                            <option value="approved" <?= $filter_status === 'approved' ? 'selected' : '' ?>>Approved</option>
                            <option value="pending" <?= $filter_status === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="rejected" <?= $filter_status === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                            <option value="cancelled" <?= $filter_status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                            <option value="completed" <?= $filter_status === 'completed' ? 'selected' : '' ?>>Completed</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="org">Organization</label>
                        <select name="org" id="org">
                            <option value="all">All Organizations</option>
                            <?php foreach ($organizations as $org): ?>
                                <option value="<?= $org['id'] ?>" <?= $filter_org == $org['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($org['fullname']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="date_from">Date From</label>
                        <input type="date" name="date_from" id="date_from" value="<?= htmlspecialchars($filter_date_from) ?>">
                    </div>

                    <div class="filter-group">
                        <label for="date_to">Date To</label>
                        <input type="date" name="date_to" id="date_to" value="<?= htmlspecialchars($filter_date_to) ?>">
                    </div>
                </div>

                <div class="filter-actions">
                    <button type="button" class="btn btn-secondary" onclick="window.location.href='event_reports.php'">
                        <i class="fas fa-redo"></i> Reset
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Apply Filters
                    </button>
                    <button type="button" class="btn btn-success" onclick="exportReport('pdf')">
                        <i class="fas fa-file-pdf"></i> Export PDF
                    </button>
                    <button type="button" class="btn btn-success" onclick="exportReport('csv')">
                        <i class="fas fa-file-csv"></i> Export CSV
                    </button>
                </div>
            </form>
        </section>

        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?= $stats['total_events'] ?></div>
                <div class="stat-label">Total Events</div>
            </div>
            <div class="stat-card approved">
                <div class="stat-value"><?= $stats['approved_events'] ?></div>
                <div class="stat-label">Approved</div>
            </div>
            <div class="stat-card pending">
                <div class="stat-value"><?= $stats['pending_events'] ?></div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-card rejected">
                <div class="stat-value"><?= $stats['rejected_events'] ?></div>
                <div class="stat-label">Rejected</div>
            </div>
            <div class="stat-card cancelled">
                <div class="stat-value"><?= $stats['cancelled_events'] ?></div>
                <div class="stat-label">Cancelled</div>
            </div>
            <div class="stat-card completed">
                <div class="stat-value"><?= $stats['completed_events'] ?></div>
                <div class="stat-label">Completed</div>
            </div>
        </div>

        <!-- Events Table -->
        <section class="table-container">
            <h3><i class="fas fa-list"></i> Event Details</h3>
            
            <?php if (empty($events)): ?>
                <div class="no-data">
                    <i class="fas fa-inbox"></i>
                    <h3>No Events Found</h3>
                    <p>No events match your filter criteria</p>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Event ID</th>
                            <th>Event Title</th>
                            <th>Organization</th>
                            <th>Event Date</th>
                            <th>Location</th>
                            <th>Registrations</th>
                            <th>Status</th>
                            <th>Created At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($events as $event): ?>
                        <tr>
                            <td>#<?= $event['id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($event['title']) ?></strong>
                                <div style="font-size: 0.8rem; color: #6b7280;">
                                    <?= htmlspecialchars(substr($event['description'] ?? '', 0, 50)) ?>
                                    <?= strlen($event['description'] ?? '') > 50 ? '...' : '' ?>
                                </div>
                            </td>
                            <td>
                                <?= htmlspecialchars($event['org_name']) ?>
                                <div style="font-size: 0.8rem; color: #6b7280;">
                                    <?= htmlspecialchars($event['org_email']) ?>
                                </div>
                            </td>
                            <td><?= date('M d, Y', strtotime($event['event_date'])) ?></td>
                            <td><?= htmlspecialchars($event['location']) ?></td>
                            <td><strong><?= $event['total_registrations'] ?></strong></td>
                            <td>
                                <span class="status-badge <?= $event['status'] ?>">
                                    <?= $event['status'] ?>
                                </span>
                            </td>
                            <td><?= date('M d, Y', strtotime($event['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
    </main>

    <script>
        function exportReport(format) {
            const urlParams = new URLSearchParams(window.location.search);
            urlParams.set('export', format);
            window.location.href = 'generate_report.php?' + urlParams.toString();
        }
    </script>
</body>
</html>