<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

include 'db_connect.php'; 

$login_page_path = 'http://localhost/FinalProject1/PHP/login.php'; 
$pageTitle = 'Admin Dashboard';

$user_id = $_SESSION['user_id'] ?? null;
$role = $_SESSION['role'] ?? null;

if ($role !== 'admin' || empty($user_id)) {
    session_unset();
    session_destroy();
    header("Location: " . $login_page_path); 
    exit();
}

// Fetch statistics - ONLY FOR APPROVED EVENTS
$total_events = 0;
$total_orgs = 0;
$pending_events = 0;

$result = $conn->query("SELECT COUNT(*) as count FROM events WHERE status = 'approved'");
if ($result) {
    $total_events = $result->fetch_assoc()['count'];
}

$result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'org_rep'");
if ($result) {
    $total_orgs = $result->fetch_assoc()['count'];
}

// Get PENDING events (waiting for approval)
$result = $conn->query("SELECT COUNT(*) as count FROM events WHERE status = 'pending'");
if ($result) {
    $pending_events = $result->fetch_assoc()['count'];
}

// Fetch PENDING events for approval
$recent_events = [];
$sql = "SELECT e.id, e.title, e.event_date, e.status, u.fullname as org_name, e.created_at, e.description
        FROM events e 
        LEFT JOIN users u ON e.created_by = u.id 
        WHERE e.status = 'pending'
        ORDER BY e.created_at DESC 
        LIMIT 10";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recent_events[] = $row;
    }
}

$userName = $_SESSION['fullname'] ?? 'Admin User'; 
$userAvatarText = strtoupper(substr($userName, 0, 1));

$conn->close();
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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: #A43825;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.95rem;
            font-weight: 500;
        }

        .alert-badge {
            background-color: #fef3c7;
            color: #92400e;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.9rem;
        }

        .events-container {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .events-container h3 {
            color: #1f2937;
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .events-container > p {
            color: #6b7280;
            font-size: 1rem;
            margin-bottom: 25px;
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
            padding: 16px;
            font-size: 0.875rem;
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
            padding: 16px;
            color: #374151;
            font-size: 0.9rem;
        }

        .status-badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.813rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-block;
        }

        .status-badge.pending {
            background-color: #fef3c7;
            color: #92400e;
        }

        .action-btn {
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            margin-right: 8px;
        }

        .btn-approve {
            background-color: #10b981;
            color: white;
        }

        .btn-approve:hover:not(:disabled) {
            background-color: #059669;
            transform: translateY(-2px);
        }

        .btn-decline {
            background-color: #ef4444;
            color: white;
        }

        .btn-decline:hover:not(:disabled) {
            background-color: #dc2626;
            transform: translateY(-2px);
        }

        .btn-approve:disabled,
        .btn-decline:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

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

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: white;
            margin: 10% auto;
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        }

        .modal-header {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 20px;
            color: #1f2937;
        }

        .modal-body {
            margin-bottom: 20px;
        }

        .modal-body label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #374151;
        }

        .modal-body textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-family: inherit;
            resize: vertical;
            min-height: 100px;
        }

        .modal-footer {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
        }

        .modal-btn {
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .modal-btn-cancel {
            background-color: #e5e7eb;
            color: #374151;
        }

        .modal-btn-cancel:hover {
            background-color: #d1d5db;
        }

        .modal-btn-submit {
            background-color: #ef4444;
            color: white;
        }

        .modal-btn-submit:hover {
            background-color: #dc2626;
        }

        .toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #10b981;
            color: white;
            padding: 16px 24px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 2000;
            display: none;
        }

        .toast.show {
            display: block;
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from {
                transform: translateY(100px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        @media (max-width: 900px) {
            .sidebar {
                width: 100%;
                padding: 15px;
                flex-direction: row;
                align-items: center;
            }

            .sidebar-header {
                margin: 0;
                padding: 0 20px;
                border: none;
            }

            .nav-section {
                display: flex;
                overflow-x: auto;
            }

            .content-area {
                padding: 20px;
            }

            .stats-grid {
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
            <div class="affiliation">System Admin</div>
        </div>

        <div class="nav-section">
            <a href="Admin_db.php" class="nav-link active">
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
            <h2>Dashboard</h2>
        </div>

        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div>
                    <div class="stat-label">Approved Events</div>
                    <div class="stat-value"><?php echo $total_events; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div>
                    <div class="stat-label">Organizations</div>
                    <div class="stat-value"><?php echo $total_orgs; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div>
                    <div class="stat-label">Pending Events</div>
                    <div class="stat-value" style="color: #f97316;"><?php echo $pending_events; ?></div>
                </div>
                <div class="alert-badge">
                    <i class="fas fa-exclamation-circle"></i> Needs Review
                </div>
            </div>
        </div>

        <!-- Pending Events Table -->
        <section class="events-container">
            <h3>
                <i class="fas fa-clock"></i> Events Pending Approval
            </h3>
            <p>Review and approve or decline event submissions from organizations</p>
            
            <?php if (empty($recent_events)): ?>
                <div class="no-data">
                    <i class="fas fa-check-circle"></i>
                    <h3>All Caught Up!</h3>
                    <p>No pending events to review</p>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Event Title</th>
                            <th>Organization</th>
                            <th>Date</th>
                            <th>Submitted</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_events as $event): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($event['title']) ?></strong>
                                <div style="font-size: 0.85rem; color: #6b7280; margin-top: 4px;">
                                    <?= htmlspecialchars(substr($event['description'], 0, 50)) . (strlen($event['description']) > 50 ? '...' : '') ?>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($event['org_name']) ?></td>
                            <td><?= date('M d, Y', strtotime($event['event_date'])) ?></td>
                            <td><?= date('M d, Y h:i A', strtotime($event['created_at'])) ?></td>
                            <td>
                                <button class="action-btn btn-approve" onclick="approveEvent(<?= $event['id'] ?>)" data-event-id="<?= $event['id'] ?>">
                                    <i class="fas fa-check"></i> Approve
                                </button>
                                <button class="action-btn btn-decline" onclick="openRejectModal(<?= $event['id'] ?>)">
                                    <i class="fas fa-times"></i> Reject
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
    </main>

    <!-- Reject Modal -->
    <div id="rejectModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <i class="fas fa-exclamation-circle" style="color: #ef4444;"></i> Reject Event
            </div>
            <div class="modal-body">
                <label for="rejectReason">Reason for Rejection *</label>
                <textarea id="rejectReason" placeholder="Explain why you're rejecting this event..."></textarea>
            </div>
            <div class="modal-footer">
                <button class="modal-btn modal-btn-cancel" onclick="closeRejectModal()">Cancel</button>
                <button class="modal-btn modal-btn-submit" onclick="submitReject()">Reject Event</button>
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div id="toast" class="toast">
        <i class="fas fa-check-circle"></i>
        <span id="toastMessage"></span>
    </div>

    <script>
        let currentEventId = null;

        function approveEvent(eventId) {
            const btn = document.querySelector(`[data-event-id="${eventId}"]`);
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Approving...';

            fetch('approve_event.php?action=approve', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'event_id=' + eventId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Event approved successfully!');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast('Error: ' + data.error, 'error');
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-check"></i> Approve';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Connection error. Please try again.', 'error');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check"></i> Approve';
            });
        }

        function openRejectModal(eventId) {
            currentEventId = eventId;
            document.getElementById('rejectModal').style.display = 'block';
            document.getElementById('rejectReason').value = '';
            document.getElementById('rejectReason').focus();
        }

        function closeRejectModal() {
            document.getElementById('rejectModal').style.display = 'none';
            currentEventId = null;
        }

        function submitReject() {
            const reason = document.getElementById('rejectReason').value.trim();
            
            if (!reason) {
                alert('Please provide a reason for rejection');
                return;
            }

            fetch('approve_event.php?action=reject', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    event_id: currentEventId,
                    reason: reason
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Event rejected successfully!');
                    closeRejectModal();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    alert('Error: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Connection error. Please try again.');
            });
        }

        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            const toastMessage = document.getElementById('toastMessage');
            toastMessage.textContent = message;
            
            if (type === 'error') {
                toast.style.background = '#ef4444';
            } else {
                toast.style.background = '#10b981';
            }
            
            toast.classList.add('show');
            setTimeout(() => toast.classList.remove('show'), 3000);
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('rejectModal');
            if (event.target === modal) {
                closeRejectModal();
            }
        }
    </script>

</body>
</html>