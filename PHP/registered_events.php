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
    session_regenerate_id(true); 
    session_unset();
    session_destroy();
    header("Location: " . $login_page_path); 
    exit(); 
}

// Redirect if not logged in: Use strict checks and define allowed roles.
$allowed_roles = ['student', 'org_rep', 'admin'];
$user_id = $_SESSION['user_id'] ?? null;
$role = $_SESSION['role'] ?? null;
$userName = $_SESSION['fullname'] ?? 'Architecture Student'; 
$userAffiliation = 'TIP Manila'; // You can make this dynamic if needed

if (empty($user_id) || empty($role) || !in_array($role, $allowed_roles)) {
    session_unset();
    session_destroy();
    header("Location: " . $login_page_path); 
    exit();
}

$role = (string)$role;

// --- Role-based Link Configuration ---

$homeLink = '#';
switch ($role) {
    case 'student':
        $homeLink = 'Student_db.php';
        $pageTitle = 'Registered Events';
        break;
    case 'org_rep':
        $homeLink = 'OrgRep_db.php';
        $pageTitle = 'Registered Events';
        break;
    case 'admin':
        $homeLink = 'Admin_db.php';
        $pageTitle = 'Registered Events';
        break;
    default:
        $homeLink = '#';
        $pageTitle = 'Registered Events';
}

$userAvatarText = strtoupper(substr($userName, 0, 1));

// ===== FETCH REGISTERED EVENTS FROM DATABASE =====
$registered_events = [];

try {
    // FIXED: Removed status = 'approved' filter to show all registered events
    // Events will show regardless of their approval status
    $query = "
    SELECT 
        e.id,
        e.title as event_name,
        e.description as event_description,
        e.event_date,
        e.event_time as time,
        e.image_path as event_image,
        e.location,
        u.fullname as organizer,
        er.registration_date,
        er.status,
        e.status as event_status
    FROM event_registrations er
    INNER JOIN events e ON er.event_id = e.id
    LEFT JOIN users u ON e.created_by = u.id
    WHERE er.user_id = ?
    ORDER BY e.event_date ASC
";
    
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $registered_events[] = [
            'id' => (int)$row['id'],
            'event_name' => $row['event_name'],
            'event_date' => $row['event_date'],
            'event_description' => $row['event_description'],
            'event_image' => $row['event_image'] ?? '../Images/default-event.jpg',
            'location' => $row['location'] ?? 'TBA',
            'time' => $row['time'] ? date('g:i A', strtotime($row['time'])) : 'TBA',
            'organizer' => $row['organizer'] ?? 'Unknown Organization',
            'registered_date' => $row['registration_date'],
            'registration_status' => $row['status'],
            'event_status' => $row['event_status']
        ];
    }
    
    $stmt->close();
} catch (Exception $e) {
    error_log("Error fetching registered events: " . $e->getMessage());
    $registered_events = [];
}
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
            <a href="registered_events.php" class="nav-link sub-link-item active active-toggle" title="My Saved Events">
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
        </header>

        <section class="main-content-layout">
            <style>
                :root {
                  --primary: #a43825;
                  --primary-dark: #832f1e;
                  --accent: #ffc107;
                  --bg: #f5f7fa;
                  --card-bg: #ffffff;
                  --text-dark: #1a1a1a;
                  --text-muted: #6c757d;
                  --border: #e9ecef;
                  --success: #10b981;
                  --danger: #ef4444;
                  --shadow: 0 2px 8px rgba(0,0,0,0.08);
                  --shadow-lg: 0 8px 24px rgba(0,0,0,0.12);
                }

                /* Stats Bar */
                .stats-bar {
                  background: 
                    linear-gradient(rgba(0, 0, 0, 0.3), rgba(0, 0, 0, 0.5)),
                    linear-gradient(135deg, #a43825 0%, #fdf3e7 50%, #a43825 100%);
                  color: white;
                  padding: 30px;
                  border-radius: 12px;
                  box-shadow: var(--shadow-lg);
                  margin-bottom: 30px;
                  display: grid;
                  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
                  gap: 30px;
                }

                .stat-item {
                  text-align: center;
                  padding: 10px 0;
                }

                .stat-value {
                  font-size: 2.5rem;
                  font-weight: 700;
                  color: white;
                  margin-bottom: 8px;
                }

                .stat-label {
                  font-size: 0.95rem;
                  color: white;
                  font-weight: 700;
                  text-transform: uppercase;
                  letter-spacing: 0.5px;
                }

                /* Top Bar */
                .top-bar {
                  display: flex;
                  justify-content: space-between;
                  align-items: center;
                  margin-bottom: 30px;
                  padding: 20px;
                  background: var(--card-bg);
                  border-radius: 12px;
                  box-shadow: var(--shadow);
                  flex-wrap: wrap;
                  gap: 16px;
                }

                .filter-controls {
                  display: flex;
                  gap: 12px;
                  align-items: center;
                  flex-wrap: wrap;
                }

                .filter-btn {
                  background: var(--bg);
                  color: var(--text-dark);
                  border: 1px solid var(--border);
                  padding: 8px 16px;
                  border-radius: 6px;
                  cursor: pointer;
                  font-weight: 500;
                  transition: all 0.3s;
                  font-size: 0.9rem;
                }

                .filter-btn:hover,
                .filter-btn.active {
                  background: var(--primary);
                  color: white;
                  border-color: var(--primary);
                }

                .sort-controls {
                  display: flex;
                  gap: 8px;
                  align-items: center;
                }

                .sort-controls select {
                  padding: 8px 12px;
                  border: 1px solid var(--border);
                  border-radius: 6px;
                  background: var(--card-bg);
                  color: var(--text-dark);
                  font-weight: 500;
                  cursor: pointer;
                  font-size: 0.9rem;
                }

                /* Events Grid */
                .events-container {
                  display: grid;
                  grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
                  gap: 24px;
                  margin-bottom: 40px;
                }

                .event-card {
                  background: var(--card-bg);
                  border-radius: 12px;
                  box-shadow: var(--shadow);
                  overflow: hidden;
                  transition: all 0.3s ease;
                  display: flex;
                  flex-direction: column;
                  border-left: 5px solid var(--primary);
                }

                .event-card:hover {
                  transform: translateY(-8px);
                  box-shadow: var(--shadow-lg);
                }

                .event-image-wrapper {
                  position: relative;
                  height: 200px;
                  overflow: hidden;
                }

                .event-card img {
                  width: 100%;
                  height: 100%;
                  object-fit: cover;
                  transition: transform 0.3s;
                }

                .event-card:hover img {
                  transform: scale(1.08);
                }

                .event-badge {
                  position: absolute;
                  top: 12px;
                  right: 12px;
                  background: var(--accent);
                  color: var(--text-dark);
                  padding: 6px 14px;
                  border-radius: 20px;
                  font-size: 0.85rem;
                  font-weight: 600;
                  box-shadow: var(--shadow);
                }

                .event-days-left {
                  position: absolute;
                  bottom: 12px;
                  left: 12px;
                  background: rgba(0,0,0,0.7);
                  color: white;
                  padding: 6px 12px;
                  border-radius: 6px;
                  font-size: 0.85rem;
                  font-weight: 600;
                }

                .event-content {
                  padding: 20px;
                  flex: 1;
                  display: flex;
                  flex-direction: column;
                }

                .event-content h2 {
                  font-size: 1.2rem;
                  color: var(--primary);
                  margin-bottom: 8px;
                  line-height: 1.3;
                }

                .event-meta {
                  display: flex;
                  flex-direction: column;
                  gap: 8px;
                  margin-bottom: 16px;
                  padding-bottom: 16px;
                  border-bottom: 1px solid var(--border);
                  font-size: 0.9rem;
                }

                .meta-item {
                  display: flex;
                  align-items: center;
                  gap: 8px;
                  color: var(--text-muted);
                }

                .meta-item i {
                  color: var(--primary);
                  min-width: 18px;
                }

                .event-content p {
                  font-size: 0.95rem;
                  color: var(--text-muted);
                  line-height: 1.5;
                  margin-bottom: 16px;
                  flex: 1;
                }

                .event-organizer {
                  display: inline-block;
                  background: var(--bg);
                  color: var(--primary);
                  padding: 4px 10px;
                  border-radius: 6px;
                  font-size: 0.85rem;
                  font-weight: 600;
                  margin-bottom: 12px;
                }

                .event-actions {
                  display: flex;
                  gap: 8px;
                }

                .event-btn {
                  flex: 1;
                  padding: 10px;
                  border: none;
                  border-radius: 6px;
                  cursor: pointer;
                  font-weight: 600;
                  font-size: 0.9rem;
                  transition: all 0.3s;
                  display: flex;
                  align-items: center;
                  justify-content: center;
                  gap: 6px;
                }

                .btn-primary {
                  background: var(--primary);
                  color: white;
                }

                .btn-primary:hover {
                  background: var(--primary-dark);
                }

                .btn-secondary {
                  background: var(--bg);
                  color: var(--primary);
                  border: 2px solid var(--primary);
                }

                .btn-secondary:hover {
                  background: var(--primary);
                  color: white;
                }

                /* Status Badge */
                .status-badge {
                  display: inline-block;
                  padding: 4px 10px;
                  border-radius: 6px;
                  font-size: 0.75rem;
                  font-weight: 600;
                  text-transform: capitalize;
                  margin-bottom: 8px;
                }

                .status-pending {
                  background: #fef3c7;
                  color: #92400e;
                }

                .status-approved {
                  background: #d1fae5;
                  color: #065f46;
                }

                .status-upcoming {
                  background: #dbeafe;
                  color: #1e40af;
                }

                .status-ongoing {
                  background: #fcd34d;
                  color: #78350f;
                }

                .status-completed {
                  background: #e0e7ff;
                  color: #3730a3;
                }

                /* Empty State */
                .empty-state {
                  text-align: center;
                  padding: 80px 20px;
                  background: var(--card-bg);
                  border-radius: 12px;
                  box-shadow: var(--shadow-lg);
                }

                .empty-icon {
                  font-size: 4rem;
                  color: var(--text-muted);
                  margin-bottom: 16px;
                }

                .empty-state h2 {
                  font-size: 1.6rem;
                  color: var(--text-dark);
                  margin-bottom: 8px;
                }

                .empty-state p {
                  color: var(--text-muted);
                  margin-bottom: 24px;
                  font-size: 1rem;
                }

                .empty-btn {
                  background: var(--primary);
                  color: white;
                  padding: 12px 28px;
                  border: none;
                  border-radius: 6px;
                  cursor: pointer;
                  font-weight: 600;
                  transition: all 0.3s;
                  display: inline-flex;
                  align-items: center;
                  gap: 8px;
                }

                .empty-btn:hover {
                  background: var(--primary-dark);
                  transform: translateY(-2px);
                  box-shadow: var(--shadow-lg);
                }

                /* Toast Notification */
                .toast {
                  position: fixed;
                  bottom: 20px;
                  right: 20px;
                  background: var(--success);
                  color: white;
                  padding: 16px 24px;
                  border-radius: 8px;
                  box-shadow: var(--shadow-lg);
                  display: none;
                  align-items: center;
                  gap: 12px;
                  z-index: 1000;
                  animation: slideIn 0.3s ease;
                }

                .toast.show {
                  display: flex;
                }

                @keyframes slideIn {
                  from {
                    transform: translateX(400px);
                    opacity: 0;
                  }
                  to {
                    transform: translateX(0);
                    opacity: 1;
                  }
                }
            </style>

            <?php
            function daysUntilEvent($event_date) {
                $now = new DateTime();
                $event = new DateTime($event_date);
                $interval = $now->diff($event);

                if ($interval->invert === 1) return "Ended";
                if ($interval->days === 0) return "Today";
                if ($interval->days === 1) return "Tomorrow";
                return $interval->days . " days away";
            }
            ?>

            <?php if (!empty($registered_events)): ?>

                <!-- Stats Bar -->
                <div class="stats-bar">
                  <div class="stat-item">
                    <div class="stat-value"><?php echo count($registered_events); ?></div>
                    <div class="stat-label">Total Registered</div>
                  </div>
                  <div class="stat-item">
                    <div class="stat-value"><?php echo count(array_filter($registered_events, fn($e) => daysUntilEvent($e['event_date']) !== "Ended")); ?></div>
                    <div class="stat-label">Upcoming</div>
                  </div>
                  <div class="stat-item">
                    <div class="stat-value"><?php echo count(array_filter($registered_events, fn($e) => daysUntilEvent($e['event_date']) === "Ended")); ?></div>
                    <div class="stat-label">Past Events</div>
                  </div>
                </div>

                <!-- Filter and Sort -->
                <div class="top-bar">
                  <div class="filter-controls">
                    <button class="filter-btn active" onclick="filterEvents(event, 'all')">
                       All Events
                    </button>
                    <button class="filter-btn" onclick="filterEvents(event, 'upcoming')">
                      Upcoming
                    </button>
                    <button class="filter-btn" onclick="filterEvents(event, 'past')">
                       Past
                    </button>
                  </div>
                  <div class="sort-controls">
                    <label for="sortBy" style="font-weight: 600; color: var(--text-muted);">Sort by:</label>
                    <select id="sortBy" onchange="sortEvents(this.value)">
                      <option value="date-asc">Date (Earliest)</option>
                      <option value="date-desc">Date (Latest)</option>
                    </select>
                  </div>
                </div>

                <!-- Events Grid -->
                <div class="events-container" id="eventsGrid">
                  <?php foreach ($registered_events as $event): ?>
                    <?php $days_left = daysUntilEvent($event['event_date']); ?>
                    <div class="event-card" data-event-date="<?php echo htmlspecialchars($event['event_date']); ?>" data-event-status="<?php echo ($days_left === 'Ended') ? 'past' : 'upcoming'; ?>" data-event-id="<?php echo htmlspecialchars($event['id']); ?>">
                      <div class="event-image-wrapper">
                        <img src="<?php echo htmlspecialchars($event['event_image']); ?>" alt="<?php echo htmlspecialchars($event['event_name']); ?>" onerror="this.src='https://placehold.co/400x200/a43825/white?text=Event'">
                        <span class="status-badge status-<?php echo strtolower($event['event_status']); ?>"><?php echo htmlspecialchars($event['event_status']); ?></span>
                        <div class="event-badge"><?php echo ($days_left === 'Ended') ? 'Past Event' : 'Upcoming'; ?></div>
                        <div class="event-days-left"><i class="fas fa-clock"></i> <?php echo htmlspecialchars($days_left); ?></div>
                      </div>
                      <div class="event-content">
                        <h2><?php echo htmlspecialchars($event['event_name']); ?></h2>
                        <span class="event-organizer"><?php echo htmlspecialchars($event['organizer']); ?></span>
                        <div class="event-meta">
                          <div class="meta-item"><i class="fas fa-calendar-alt"></i> <span><?php echo date('F j, Y', strtotime($event['event_date'])); ?></span></div>
                          <div class="meta-item"><i class="fas fa-clock"></i> <span><?php echo htmlspecialchars($event['time']); ?></span></div>
                          <div class="meta-item"><i class="fas fa-map-marker-alt"></i> <span><?php echo htmlspecialchars($event['location']); ?></span></div>
                        </div>
                        <p><?php echo htmlspecialchars(substr($event['event_description'], 0, 100)) . '...'; ?></p>
                        <div class="event-actions">
                          <button class="event-btn btn-primary"><i class="fas fa-check-circle"></i> Registered</button>
                        </div>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>

              <?php else: ?>
                <div class="empty-state">
                  <div class="empty-icon"><i class="fas fa-calendar-check"></i></div>
                  <h2>No Registered Events Yet</h2>
                  <p>You haven't registered for any events yet. Explore and join upcoming activities!</p>
                  <button class="empty-btn" onclick="window.location.href='Student_db.php'">
                    <i class="fas fa-search"></i> Browse Events
                  </button>
                </div>
              <?php endif; ?>

              <div class="toast" id="toast">
                <i class="fas fa-check-circle"></i>
                <span id="toastMessage"></span>
              </div>

              <script>
              function filterEvents(e, filter) {
                const cards = document.querySelectorAll('.event-card');
                const buttons = document.querySelectorAll('.filter-btn');
                buttons.forEach(btn => btn.classList.remove('active'));
                e.target.closest('.filter-btn').classList.add('active');
                cards.forEach(card => {
                  const status = card.dataset.eventStatus;
                  card.style.display = (filter === 'all' || filter === status) ? '' : 'none';
                });
              }

              function sortEvents(sortType) {
                const container = document.getElementById('eventsGrid');
                const cards = Array.from(container.querySelectorAll('.event-card'));
                cards.sort((a, b) => {
                  const dateA = new Date(a.dataset.eventDate);
                  const dateB = new Date(b.dataset.eventDate);
                  if (sortType === 'date-asc') return dateA - dateB;
                  if (sortType === 'date-desc') return dateB - dateA;
                });
                cards.forEach(card => container.appendChild(card));
              }

              function showToast(message) {
                const toast = document.getElementById('toast');
                document.getElementById('toastMessage').textContent = message;
                toast.classList.add('show');
                setTimeout(() => {
                  toast.classList.remove('show');
                }, 3000);
              }
              </script>
        </section>
    </main>
    <div class="overlay" id="mobile-overlay"></div>
</div> 
<script src="../JavaScript/Student_ds.js"></script>
</body>
</html>