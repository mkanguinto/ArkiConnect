<?php
session_start();
$pageTitle = 'Manage Events';

// Database connection
$conn = new mysqli('localhost', 'root', '', 'user_db');

if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

// Get user info from session
$userId = $_SESSION['user_id'] ?? null;
$userName = $_SESSION['fullname'] ?? 'Admin User';
$userRole = $_SESSION['role'] ?? 'student';
$userAvatarText = substr($userName, 0, 1);

// Fetch real events from database
$query = "SELECT 
    e.id,
    e.title,
    e.description,
    e.event_date,
    e.location,
    e.status,
    e.organizer as org_name,
    e.created_at,
    COUNT(er.id) as registered_count,
    e.registrants as max_participants
FROM events e
LEFT JOIN event_registrations er ON e.id = er.event_id
GROUP BY e.id
ORDER BY e.created_at DESC";

$result = $conn->query($query);
$all_events = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $all_events[] = $row;
    }
}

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

        /* Sidebar Styles */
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

        /* Filter Section */
        .filter-section {
            background: white;
            border-radius: 16px;
            padding: 25px 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            display: flex;
            gap: 20px;
            align-items: center;
            flex-wrap: wrap;
        }

        .filter-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filter-group label {
            font-weight: 600;
            color: #374151;
            font-size: 0.9rem;
        }

        .filter-select {
            padding: 10px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 0.9rem;
            color: #374151;
            background-color: white;
            cursor: pointer;
            transition: border-color 0.3s ease;
        }

        .filter-select:focus {
            outline: none;
            border-color: #A43825;
        }

        .search-box {
            flex: 1;
            min-width: 250px;
            position: relative;
        }

        .search-box input {
            width: 100%;
            padding: 10px 16px 10px 42px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 0.9rem;
            transition: border-color 0.3s ease;
        }

        .search-box input:focus {
            outline: none;
            border-color: #A43825;
        }

        .search-box i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
        }

        /* Events Grid */
        .events-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .event-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .event-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.12);
            border-color: #A43825;
        }

        .event-card-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 16px;
        }

        .event-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 8px;
            line-height: 1.3;
        }

        .event-org {
            color: #6b7280;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .status-badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-block;
        }

        .status-badge.pending {
            background-color: #fef3c7;
            color: #92400e;
        }

        .status-badge.approved {
            background-color: #d1fae5;
            color: #065f46;
        }

        .status-badge.accepted {
            background-color: #d1fae5;
            color: #065f46;
        }

        .status-badge.upcoming {
            background-color: #bfdbfe;
            color: #1e40af;
        }

        .status-badge.ongoing {
            background-color: #fecaca;
            color: #7c2d12;
        }

        .status-badge.completed {
            background-color: #ddd6fe;
            color: #4c1d95;
        }

        .status-badge.cancelled {
            background-color: #fee2e2;
            color: #991b1b;
        }

        .status-badge.rejected {
            background-color: #fee2e2;
            color: #991b1b;
        }

        .event-details {
            margin: 20px 0;
        }

        .detail-row {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
            color: #4b5563;
            font-size: 0.9rem;
        }

        .detail-row i {
            width: 20px;
            color: #A43825;
        }

        .event-description {
            color: #6b7280;
            font-size: 0.9rem;
            line-height: 1.6;
            margin-bottom: 16px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .participants-info {
            background-color: #f9fafb;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .participants-info span {
            font-size: 0.875rem;
            color: #4b5563;
        }

        .participants-count {
            font-weight: 700;
            color: #A43825;
        }

        .event-actions {
            display: flex;
            gap: 10px;
            margin-top: 16px;
            flex-wrap: wrap;
        }

        .action-btn {
            flex: 1;
            min-width: 80px;
            padding: 10px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .btn-view {
            background-color: #3b82f6;
            color: white;
        }

        .btn-view:hover {
            background-color: #2563eb;
        }

        .btn-approve {
            background-color: #10b981;
            color: white;
        }

        .btn-approve:hover {
            background-color: #059669;
        }

        .btn-decline {
            background-color: #ef4444;
            color: white;
        }

        .btn-decline:hover {
            background-color: #dc2626;
        }

        .btn-sign-pdf {
            background-color: #8b5cf6;
            color: white;
        }

        .btn-sign-pdf:hover {
            background-color: #7c3aed;
        }

        .no-data {
            text-align: center;
            padding: 80px 20px;
            color: #9ca3af;
            background: white;
            border-radius: 16px;
        }

        .no-data i {
            font-size: 4rem;
            color: #d1d5db;
            margin-bottom: 20px;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.6);
            backdrop-filter: blur(4px);
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 0;
            border-radius: 16px;
            width: 90%;
            max-width: 700px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: modalSlideIn 0.3s ease;
        }

        @keyframes modalSlideIn {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            background: linear-gradient(135deg, #A43825 0%, #8b2f1f 100%);
            color: white;
            padding: 25px 30px;
            border-radius: 16px 16px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 1.5rem;
        }

        .close {
            color: white;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.3s ease;
        }

        .close:hover {
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 30px;
            max-height: 70vh;
            overflow-y: auto;
        }

        .modal-detail-row {
            margin-bottom: 20px;
        }

        .modal-detail-row label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }

        .modal-detail-row p {
            color: #4b5563;
            font-size: 0.95rem;
            line-height: 1.6;
        }

        .modal-actions {
            padding: 20px 30px;
            border-top: 2px solid #f3f4f6;
            display: flex;
            gap: 12px;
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

            .events-grid {
                grid-template-columns: 1fr;
            }

            .filter-section {
                flex-direction: column;
                align-items: stretch;
            }

            .search-box {
                min-width: 100%;
            }
        }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-header">
            <img src="https://placehold.co/70x70/A43825/ffffff?text=<?php echo htmlspecialchars($userAvatarText); ?>" alt="User Avatar">
            <div class="username"><?php echo htmlspecialchars($userName); ?></div>
            <div class="affiliation"><?php echo ucfirst($userRole); ?></div>
        </div>

        <div class="nav-section">
            <a href="Admin_db.php" class="nav-link">
                <i class="fas fa-chart-line"></i>
                Dashboard
            </a>
            <a href="manage_events.php" class="nav-link active">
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
            <h2>Manage Events</h2>
        </div>

        <!-- Filter Section -->
        <section class="filter-section">
            <div class="filter-group">
                <label>Status:</label>
                <select class="filter-select" id="statusFilter">
                    <option value="all">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="upcoming">Upcoming</option>
                    <option value="ongoing">Ongoing</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="rejected">Rejected</option>
                </select>
            </div>

            <div class="filter-group">
                <label>Sort By:</label>
                <select class="filter-select" id="sortFilter">
                    <option value="newest">Newest First</option>
                    <option value="oldest">Oldest First</option>
                    <option value="date">Event Date</option>
                </select>
            </div>

            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Search events by title or organization...">
            </div>
        </section>

        <!-- Events Grid -->
        <section class="events-grid">
            <?php if (count($all_events) > 0): ?>
                <?php foreach ($all_events as $event): ?>
                <div class="event-card" data-status="<?= strtolower($event['status']) ?>" data-date="<?= strtotime($event['event_date']) ?>">
                    <div class="event-card-header">
                        <div>
                            <h3 class="event-title"><?= htmlspecialchars($event['title']) ?></h3>
                            <div class="event-org">
                                <i class="fas fa-building"></i>
                                <?= htmlspecialchars($event['org_name'] ?? 'N/A') ?>
                            </div>
                        </div>
                        <span class="status-badge <?= strtolower($event['status']) ?>">
                            <?= ucfirst($event['status']) ?>
                        </span>
                    </div>

                    <p class="event-description"><?= htmlspecialchars($event['description'] ?? 'No description') ?></p>

                    <div class="event-details">
                        <div class="detail-row">
                            <i class="fas fa-calendar"></i>
                            <?= date('F d, Y', strtotime($event['event_date'])) ?>
                        </div>
                        <div class="detail-row">
                            <i class="fas fa-map-marker-alt"></i>
                            <?= htmlspecialchars($event['location'] ?? 'TBD') ?>
                        </div>
                        <div class="detail-row">
                            <i class="fas fa-clock"></i>
                            Created <?= date('M d, Y', strtotime($event['created_at'])) ?>
                        </div>
                    </div>

                    <div class="participants-info">
                        <span>Participants</span>
                        <span class="participants-count">
                            <?= $event['registered_count'] ?> / <?= $event['max_participants'] ?? '∞' ?>
                        </span>
                    </div>

                    <div class="event-actions">
                        <button class="action-btn btn-view" onclick="viewEventDetails(<?= $event['id'] ?>)">
                            <i class="fas fa-eye"></i> View
                        </button>
                        <?php if ($event['status'] === 'pending'): ?>
                            <button class="action-btn btn-approve" onclick="approveEvent(<?= $event['id'] ?>)">
                                <i class="fas fa-check"></i> Approve
                            </button>
                            <button class="action-btn btn-decline" onclick="declineEvent(<?= $event['id'] ?>)">
                                <i class="fas fa-times"></i> Decline
                            </button>
                        <?php elseif ($event['status'] === 'approved' || $event['status'] === 'upcoming'): ?>
                            <button class="action-btn btn-sign-pdf" onclick="signEventPDF(<?= $event['id'] ?>)">
                                <i class="fas fa-file-signature"></i> Sign PDF
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-data" style="grid-column: 1/-1;">
                    <i class="fas fa-calendar-times"></i>
                    <h3>No Events Found</h3>
                    <p>There are currently no events to manage.</p>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <!-- Event Details Modal -->
    <div id="eventModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Event Details</h3>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <div class="modal-body" id="modalBody">
                <!-- Event details will be loaded here -->
            </div>
            <div class="modal-actions">
                <button class="action-btn btn-decline" onclick="closeModal()">Close</button>
            </div>
        </div>
    </div>

    <script>
        // Store events data in JavaScript
        const eventsData = <?php echo json_encode($all_events); ?>;

        // Filter events by status
        document.getElementById('statusFilter').addEventListener('change', function() {
            filterAndSort();
        });

        // Sort events
        document.getElementById('sortFilter').addEventListener('change', function() {
            filterAndSort();
        });

        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function() {
            filterAndSort();
        });

        function filterAndSort() {
            const statusFilter = document.getElementById('statusFilter').value;
            const sortFilter = document.getElementById('sortFilter').value;
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const cards = document.querySelectorAll('.event-card');
            const visibleCards = [];

            cards.forEach(card => {
                const status = card.dataset.status;
                const title = card.querySelector('.event-title').textContent.toLowerCase();
                const org = card.querySelector('.event-org').textContent.toLowerCase();

                // Apply status filter
                if (statusFilter !== 'all' && status !== statusFilter) {
                    card.style.display = 'none';
                    return;
                }

                // Apply search filter
                if (searchTerm && !title.includes(searchTerm) && !org.includes(searchTerm)) {
                    card.style.display = 'none';
                    return;
                }

                card.style.display = 'block';
                visibleCards.push(card);
            });

            // Sort visible cards
            if (sortFilter === 'newest') {
                visibleCards.sort((a, b) => {
                    return new Date(b.dataset.date) - new Date(a.dataset.date);
                });
            } else if (sortFilter === 'oldest') {
                visibleCards.sort((a, b) => {
                    return new Date(a.dataset.date) - new Date(b.dataset.date);
                });
            } else if (sortFilter === 'date') {
                visibleCards.sort((a, b) => {
                    return new Date(a.dataset.date) - new Date(b.dataset.date);
                });
            }

            // Reorder DOM
            const grid = document.querySelector('.events-grid');
            visibleCards.forEach(card => {
                grid.appendChild(card);
            });
        }

        // View event details
        function viewEventDetails(eventId) {
            const event = eventsData.find(e => e.id === eventId);
            if (!event) return;

            document.getElementById('eventModal').style.display = 'block';
            document.getElementById('modalBody').innerHTML = `
                <div class="modal-detail-row">
                    <label>Event Title:</label>
                    <p>${event.title}</p>
                </div>
                <div class="modal-detail-row">
                    <label>Description:</label>
                    <p>${event.description || 'No description'}</p>
                </div>
                <div class="modal-detail-row">
                    <label>Event Date:</label>
                    <p>${new Date(event.event_date).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' })}</p>
                </div>
                <div class="modal-detail-row">
                    <label>Location:</label>
                    <p>${event.location || 'TBD'}</p>
                </div>
                <div class="modal-detail-row">
                    <label>Organization:</label>
                    <p>${event.org_name || 'N/A'}</p>
                </div>
                <div class="modal-detail-row">
                    <label>Status:</label>
                    <p>${event.status.charAt(0).toUpperCase() + event.status.slice(1)}</p>
                </div>
                <div class="modal-detail-row">
                    <label>Participants:</label>
                    <p>${event.registered_count} / ${event.max_participants || '∞'}</p>
                </div>
            `;
        }

        // Close modal
        function closeModal() {
            document.getElementById('eventModal').style.display = 'none';
        }

        // Approve event
        function approveEvent(eventId) {
            if (confirm('Are you sure you want to approve this event?')) {
                window.location.href = 'approve_event.php?id=' + eventId;
            }
        }

        // Decline event
        function declineEvent(eventId) {
            if (confirm('Are you sure you want to decline this event?')) {
                window.location.href = 'decline_event.php?id=' + eventId;
            }
        }

        // Sign event PDF
        function signEventPDF(eventId) {
            window.location.href = 'sign_event_pdf.php?id=' + eventId;
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('eventModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>

</body>
</html>