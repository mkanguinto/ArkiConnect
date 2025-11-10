<?php
session_start();

$conn = new mysqli('localhost', 'root', '', 'user_db');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get logged-in user info
$created_by = $_SESSION['user_id'] ?? 0;
$user_name = $_SESSION['user_name'] ?? 'Guest';
$user_org = $_SESSION['user_org'] ?? 'Organization';

// Security check
if ($created_by === 0) {
    header("Location: login.php?error=session_expired");
    exit;
}

// Success message from create_event.php
$success_message = isset($_GET['success']) && $_GET['success'] == 1 
    ? "Event created successfully!" 
    : '';

// ===================================
// DASHBOARD STATISTICS QUERIES
// ===================================

// Total events created by this user
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM events WHERE created_by = ?");
$stmt->bind_param("i", $created_by);
$stmt->execute();
$total_events = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

// Total registrants for this user's events
// Temporarily set to 0 if event_registrations table doesn't exist yet
if ($conn->query("SHOW TABLES LIKE 'event_registrations'")->num_rows > 0) {
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count 
        FROM event_registrations er
        INNER JOIN events e ON er.event_id = e.id
        WHERE e.created_by = ?
    ");
    $stmt->bind_param("i", $created_by);
    $stmt->execute();
    $total_registrants = $stmt->get_result()->fetch_assoc()['count'];
    $stmt->close();
} else {
    $total_registrants = 0; // Table doesn't exist yet
}

// Ongoing events count
$stmt = $conn->prepare("
    SELECT COUNT(*) as count 
    FROM events 
    WHERE created_by = ? AND status = 'ongoing'
");
$stmt->bind_param("i", $created_by);
$stmt->execute();
$ongoing_events = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

// ===================================
// FETCH RECENT EVENTS FOR EVENT MANAGEMENT LIST
// ===================================
$stmt = $conn->prepare("
    SELECT id, title, event_date, event_time, status, image_path 
    FROM events 
    WHERE created_by = ? 
    ORDER BY created_at DESC 
    LIMIT 5
");
$stmt->bind_param("i", $created_by);
$stmt->execute();
$result = $stmt->get_result();

// ✅ FETCH ALL ROWS INTO ARRAY BEFORE CLOSING
$recent_events = [];
while ($row = $result->fetch_assoc()) {
    $recent_events[] = $row;
}

$stmt->close();

// Success message from create_event.php or delete_event.php
$success_message = '';
if (isset($_GET['success'])) {
    if ($_GET['success'] == 1) {
        $success_message = "Event created successfully!";
    } elseif ($_GET['success'] == 'deleted') {
        $success_message = "Event deleted successfully!";
    }
}

// Error messages
$error_message = '';
if (isset($_GET['error'])) {
    if ($_GET['error'] == 'unauthorized') {
        $error_message = "You don't have permission to delete that event.";
    } elseif ($_GET['error'] == 'delete_failed') {
        $error_message = "Failed to delete event. Please try again.";
    } elseif ($_GET['error'] == 'invalid_id') {
        $error_message = "Invalid event ID.";
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Org Representative Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../CSS/OrgRep_db.css"> 
    <style>
    /* Event Management List Styles */
    .event-management-list {
        display: flex;
        flex-direction: column;
        gap: 0;
    }

    .event-item {
        display: flex;
        align-items: center;
        padding: 20px;
        border-bottom: 1px solid #e5e7eb;
        transition: all 0.3s ease;
        gap: 20px;
        background: white;
    }

    .event-item:last-child {
        border-bottom: none;
    }

    .event-item:hover {
        background-color: #f9fafb;
        transform: translateX(5px);
        box-shadow: 0 2px 8px rgba(164, 56, 37, 0.1);
    }

    .event-image {
        flex-shrink: 0;
        width: 100px;
        height: 100px;
        border-radius: 12px;
        overflow: hidden;
        background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .event-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.3s ease;
    }

    .event-item:hover .event-image img {
        transform: scale(1.05);
    }

    .event-details {
        flex-grow: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .event-details h4 {
        margin: 0;
        font-size: 1.125rem;
        color: #1f2937;
        font-weight: 700;
        line-height: 1.4;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .event-date {
        margin: 0;
        font-size: 0.875rem;
        color: #6b7280;
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: 500;
    }

    .event-date i {
        color: #a43825;
        font-size: 1rem;
    }

    .status-badge {
        display: inline-block;
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 0.813rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        width: fit-content;
    }

    .status-badge.upcoming {
        background-color: #dbeafe;
        color: #1e40af;
        border: 1px solid #bfdbfe;
    }

    .status-badge.ongoing {
        background-color: #dcfce7;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }

    .status-badge.completed {
        background-color: #e5e7eb;
        color: #4b5563;
        border: 1px solid #d1d5db;
    }

    .event-actions {
        display: flex;
        gap: 10px;
        flex-shrink: 0;
        align-items: center;
    }

    .btn-edit, .btn-delete {
        padding: 10px 16px;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: none;
        font-size: 0.9rem;
        font-weight: 600;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
    }

    .btn-edit {
        background-color: #3b82f6;
        color: white;
    }

    .btn-edit:hover {
        background-color: #2563eb;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(59, 130, 246, 0.3);
    }

    .btn-delete {
        background-color: #ef4444;
        color: white;
    }

    .btn-delete:hover {
        background-color: #dc2626;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(239, 68, 68, 0.3);
    }

    .btn-edit i, .btn-delete i {
        font-size: 1rem;
    }

    .no-events-message {
        text-align: center;
        color: #9ca3af;
        padding: 60px 20px;
        font-size: 1rem;
        background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
        border-radius: 12px;
        margin: 10px;
    }

    .no-events-message i {
        font-size: 4rem;
        color: #d1d5db;
        margin-bottom: 20px;
        display: block;
        opacity: 0.5;
    }

    .no-events-message p {
        font-size: 1.05rem;
        font-weight: 500;
    }

    .success-alert {
        background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);
        border-left: 5px solid #15803d;
        color: #15803d;
        padding: 16px 20px;
        border-radius: 10px;
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        gap: 12px;
        animation: slideIn 0.4s ease;
        box-shadow: 0 4px 12px rgba(21, 128, 61, 0.15);
    }

    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(-20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .success-alert i {
        font-size: 1.5rem;
    }

    .success-alert span {
        font-weight: 600;
        font-size: 1rem;
    }

    /* Card Header Styling */
    .dashboard-card .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 20px 24px;
        border-bottom: 2px solid #f3f4f6;
        background: linear-gradient(135deg, #ffffff 0%, #f9fafb 100%);
    }

    .dashboard-card .card-header h3 {
        font-size: 1.25rem;
        font-weight: 700;
        color: #1f2937;
        margin: 0;
    }

    .view-all-link {
        color: #a43825;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.9rem;
        transition: all 0.3s ease;
        padding: 8px 16px;
        border-radius: 6px;
        background-color: #fff5f5;
    }

    .view-all-link:hover {
        background-color: #fee2e2;
        color: #7f1d1d;
        transform: translateX(3px);
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .event-item {
            flex-wrap: wrap;
            padding: 16px;
            gap: 12px;
        }

        .event-image {
            width: 80px;
            height: 80px;
        }

        .event-details h4 {
            font-size: 1rem;
        }

        .event-actions {
            width: 100%;
            justify-content: flex-end;
            margin-top: 8px;
            gap: 8px;
        }

        .btn-edit, .btn-delete {
            padding: 8px 12px;
            font-size: 0.85rem;
        }

        .status-badge {
            font-size: 0.75rem;
            padding: 4px 10px;
        }
    }

    @media (max-width: 480px) {
        .event-item {
            flex-direction: column;
            align-items: flex-start;
        }

        .event-image {
            width: 100%;
            height: 200px;
        }

        .event-actions {
            width: 100%;
            justify-content: stretch;
        }

        .btn-edit, .btn-delete {
            flex: 1;
        }
    }

    /* Event Management Table Styles */
.events-table-container {
    background: white;
    border-radius: 16px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    overflow: hidden;
    margin-top: 24px;
}

.table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 24px 28px;
    border-bottom: 1px solid #e5e7eb;
}

.table-header h2 {
    font-size: 1.5rem;
    font-weight: 700;
    color: #1f2937;
    margin: 0;
}

.table-controls {
    display: flex;
    gap: 12px;
    align-items: center;
}

.view-all-link {
    color: #a43825;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.9rem;
    transition: all 0.3s ease;
    padding: 8px 16px;
    border-radius: 6px;
    background-color: #fff5f5;
}

.view-all-link:hover {
    background-color: #fee2e2;
    color: #7f1d1d;
}

.events-table {
    width: 100%;
    border-collapse: collapse;
}

.events-table thead {
    background-color: #f9fafb;
    border-bottom: 1px solid #e5e7eb;
}

.events-table th {
    padding: 16px 24px;
    text-align: left;
    font-size: 0.75rem;
    font-weight: 600;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.events-table tbody tr {
    border-bottom: 1px solid #f3f4f6;
    transition: background-color 0.15s ease;
}

.events-table tbody tr:hover {
    background-color: #f9fafb;
}

.events-table tbody tr:last-child {
    border-bottom: none;
}

.events-table td {
    padding: 16px 24px;
    color: #374151;
    font-size: 0.875rem;
}

.event-name-cell {
    display: flex;
    align-items: center;
    gap: 12px;
}

.event-image-small {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    object-fit: cover;
    flex-shrink: 0;
}

.event-name-text {
    font-weight: 600;
    color: #1f2937;
}

.status-badge-table {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: capitalize;
}

.status-badge-table.accepted {
    background-color: #d1fae5;
    color: #065f46;
}

.status-badge-table.declined {
    background-color: #fee2e2;
    color: #991b1b;
}

.status-badge-table.ongoing,
.status-badge-table.on-progress,
.status-badge-table.on_progress {
    background-color: #fef3c7;
    color: #92400e;
}

.action-btn {
    color: #6b7280;
    cursor: pointer;
    padding: 8px;
    border-radius: 6px;
    transition: all 0.2s ease;
    text-decoration: none;
    display: inline-block;
}

.action-btn:hover {
    background-color: #f3f4f6;
    color: #374151;
}

.no-events-state {
    text-align: center;
    padding: 80px 20px;
    color: #9ca3af;
}

.no-events-state i {
    font-size: 4rem;
    color: #d1d5db;
    margin-bottom: 24px;
}

.no-events-state h3 {
    font-size: 1.25rem;
    color: #6b7280;
    margin-bottom: 12px;
}

.no-events-state p {
    font-size: 0.938rem;
}

/* Responsive Design */
@media (max-width: 768px) {
    .table-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 16px;
    }

    .events-table {
        display: block;
        overflow-x: auto;
    }

    .events-table thead {
        display: none;
    }

    .events-table tbody tr {
        display: block;
        margin-bottom: 16px;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 16px;
    }

    .events-table td {
        display: block;
        padding: 8px 0;
        border: none;
    }

    .events-table td:before {
        content: attr(data-label);
        font-weight: 600;
        color: #6b7280;
        display: block;
        margin-bottom: 4px;
        font-size: 0.75rem;
        text-transform: uppercase;
    }
}
</style>
</head>
<body>

<div class="dashboard-container" id="dashboard-container">
    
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
            
            <a href="OrgRep_db.php" class="nav-link active" title="Org Dashboard">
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
            <img src="https://placehold.co/40x40/A43825/white?text=<?= substr($user_name, 0, 1) ?>" alt="Organization Avatar" loading="lazy"> 
            <div class="user-info">
                <div class="name"><?= htmlspecialchars($user_name) ?></div>
                <div class="role"><?= htmlspecialchars($user_org) ?></div>
            </div>
        </div>

    </aside>

    <main class="content-area" id="content-area">
        <header class="content-header">
            
            <h2>Dashboard</h2>
            
           
            
           
        </header>

        <section class="main-content-layout">
            
            <?php if ($success_message): ?>
                <div class="success-alert">
                    <i class="fas fa-check-circle"></i>
                    <span><?= $success_message ?></span>
                </div>
            <?php endif; ?>

            <div class="dashboard-stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check" style="color: #a43825; font-size: 1.75rem;"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value" id="total-events-count"><?= $total_events ?></div>
                        <div class="stat-label">Total Events Created</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users" style="color: #a43825; font-size: 1.75rem;"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value" id="total-registrants-count"><?= $total_registrants ?></div>
                        <div class="stat-label">Registered Students</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-bullhorn" style="color: #a43825; font-size: 1.75rem;"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value" id="ongoing-events-count"><?= $ongoing_events ?></div>
                        <div class="stat-label">Ongoing Events</div>
                    </div>
                </div>
            </div>

            <a href="create_event.php" class="dashboard-card create-event-section" style="text-decoration: none;">
                <div style="display: flex; align-items: center; justify-content: center; height: 100%; flex-direction: column; text-align: center;">
                    <i class="fas fa-folder-plus" style="font-size: 2.5rem; color: #a43825; margin-bottom: 15px;"></i>
                    <h3 style="margin-bottom: 10px; color: #333;">Create a New Event</h3>
                    <p style="color: #666; font-size: 0.95rem;">Click here to create and publish a new event for the students.</p>
                    <button class="create-button" type="button" onclick="event.preventDefault(); window.location.href='create_event.php'">
                        <i class="fas fa-plus"></i> Create New Event
                    </button>
                </div>
            </a>

           <!-- Event Management Table -->
<div class="events-table-container">
    <div class="table-header">
        <h2>Event Management</h2>
        <div class="table-controls">
            <a href="event_management.php" class="view-all-link">Manage All</a>
        </div>
    </div>

    <?php if (count($recent_events) > 0): ?>
    <table class="events-table">
        <thead>
            <tr>
                <th>Event Name</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($recent_events as $event): ?>
            <tr>
                <td data-label="Event Name">
                    <div class="event-name-cell">
                        <?php if (!empty($event['image_path']) && file_exists($event['image_path'])): ?>
                            <img src="<?= htmlspecialchars($event['image_path']) ?>" alt="<?= htmlspecialchars($event['title']) ?>" class="event-image-small">
                        <?php else: ?>
                            <img src="https://placehold.co/40x40/a43825/white?text=<?= substr($event['title'], 0, 1) ?>" alt="Event" class="event-image-small">
                        <?php endif; ?>
                        <span class="event-name-text"><?= htmlspecialchars($event['title']) ?></span>
                    </div>
                </td>
                <td data-label="Status">
                    <span class="status-badge-table <?= strtolower(str_replace(' ', '-', $event['status'])) ?>">
                        <?= ucfirst($event['status']) ?>
                    </span>
                </td>
                <td data-label="Action">
                    <div style="display: flex; gap: 8px;">
                        <a href="create_event.php?editId=<?= $event['id'] ?>" class="action-btn" title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="delete_event.php?id=<?= $event['id'] ?>" class="action-btn" title="Delete" 
                           onclick="return confirm('Are you sure you want to delete this event?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="no-events-state">
        <i class="fas fa-calendar-times"></i>
        <h3>No events yet</h3>
        <p>Start creating your first event to engage with students</p>
    </div>
    <?php endif; ?>
</div>

            
        </section>
        
    </main>
    
<aside class="right-sidebar" id="right-sidebar">

        <h3 style="font-size: 1.5rem; font-weight: 700; margin-bottom: 20px; color: #a43825;">Organization Activity</h3>
        
        <section class="sidebar-section" id="approvals-section">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <h4 class="section-header">Event Approvals</h4>
                <a href="#" class="view-all-link">View all</a>
            </div>
            <div id="approvals-container">
                <p style="text-align: center; color: #666; padding: 10px;">Loading approvals...</p>
            </div>
        </section>

        <section class="sidebar-section">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <h4 class="section-header">Registrations Overview</h4>
                <a href="#" class="view-all-link">View All</a>
            </div>
            <ul class="event-list" id="registrations-list">
                <li style="text-align: center; color: #999; padding: 15px; font-size: 0.9rem;">
             Loading registrations...
                </li>
            </ul>
        </section>
        
        <section class="sidebar-section">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <h4 class="section-header">Recent Registrations</h4>
                <a href="#" class="view-all-link">View All</a>
            </div>
            <ul class="event-list" id="recent-registrations-list">
                <li style="text-align: center; color: #999; padding: 15px; font-size: 0.9rem;">
                Loading...
                </li>
            </ul>
        </section>

    </aside>

    <div class="overlay" id="mobile-overlay"></div>

</div>
<script src="../JavaScript/OrgRep_db.js"></script>
</body>
</html>