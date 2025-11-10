<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include 'db_connect.php';

// Security check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?error=not_logged_in");
    exit;
}

$userName = $_SESSION['fullname'] ?? 'Student';
$user_id = $_SESSION['user_id'];
$pageTitle = 'Upcoming Events';

// Fetch events from database
$events = [];
try {
    $query = "
        SELECT 
            e.id,
            e.title,
            e.description,
            e.event_date,
            e.event_time,
            e.image_path,
            e.location,
            e.status,
            u.fullname as organizer,
            (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id AND status = 'confirmed') as registrants,
            (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id AND user_id = ? AND status = 'confirmed') as is_registered
        FROM events e
        LEFT JOIN users u ON e.created_by = u.id
        WHERE e.status IN ('approved', 'upcoming', 'ongoing')
        AND e.event_date >= CURDATE()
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
            'date' => $row['event_date'],
            'time' => $row['event_time'],
            'description' => $row['description'],
            'image_path' => $row['image_path'],
            'location' => $row['location'],
            'organizer' => $row['organizer'],
            'registrants' => (int)$row['registrants'],
            'is_registered' => (int)$row['is_registered'] > 0
        ];
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("Error fetching events: " . $e->getMessage());
    $events = [];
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
    <style>
        .upcoming-events-container {
            padding: 30px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .events-list {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        .event-list-item {
            display: flex;
            gap: 30px;
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            border-left: 5px solid #a43825;
        }

        .event-list-item:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }

        .event-list-item img {
            width: 200px;
            height: 200px;
            object-fit: cover;
            border-radius: 8px;
            flex-shrink: 0;
        }

        .event-details {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 15px;
        }

        .event-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: #1f2937;
            margin: 0;
            line-height: 1.3;
        }

        .event-meta {
            font-size: 0.9rem;
            color: #6b7280;
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }

        .event-meta span {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
        }

        .event-meta i {
            color: #a43825;
            width: 18px;
            text-align: center;
        }

        .event-datetime {
            font-size: 1rem;
            color: #a43825;
            font-weight: 600;
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .event-datetime span {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .event-datetime i {
            font-size: 1.1rem;
        }

        .event-description {
            font-size: 1rem;
            color: #6b7280;
            line-height: 1.6;
            margin: 0;
        }

        .event-actions {
            display: flex;
            gap: 15px;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid #e5e7eb;
        }

        .register-btn {
            background: #a43825;
            color: white;
            border: none;
            padding: 14px 28px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.2s;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }

        .register-btn:hover:not(:disabled) {
            background: #8a2d1e;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(164, 56, 37, 0.3);
        }

        .register-btn:disabled {
            background: #10b981;
            cursor: default;
        }

        .register-btn.loading {
            opacity: 0.7;
            pointer-events: none;
        }

        .save-btn {
            background: #f3f4f6;
            color: #a43825;
            border: 2px solid #a43825;
            padding: 12px 24px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.2s;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }

        .save-btn:hover {
            background: #ffe0e0;
            border-color: #8a2d1e;
        }

        .registrant-count {
            font-size: 0.95rem;
            color: #a43825;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            margin-left: auto;
        }

        .registrant-count i {
            color: #a43825;
            font-size: 1.1rem;
        }

        .no-events {
            text-align: center;
            padding: 80px 20px;
            color: #9ca3af;
        }

        .no-events i {
            font-size: 4rem;
            color: #e5e7eb;
            margin-bottom: 20px;
            display: block;
        }

        .no-events h3 {
            font-size: 1.5rem;
            color: #6b7280;
            margin-bottom: 10px;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 30px;
            color: #a43825;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s;
            padding: 10px 16px;
            border-radius: 6px;
            font-size: 1rem;
        }

        .back-button:hover {
            background: #fff5f5;
            transform: translateX(-4px);
        }

        .page-title {
            font-size: 2.2rem;
            font-weight: 700;
            color: #1f2937;
            margin: 0 0 10px 0;
        }

        .page-subtitle {
            font-size: 1rem;
            color: #6b7280;
            margin: 0;
        }

        .success-alert {
            background: #dcfce7;
            border: 1px solid #bbf7d0;
            border-left: 4px solid #15803d;
            border-radius: 8px;
            padding: 16px 20px;
            margin-bottom: 20px;
            color: #15803d;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.3s ease;
            position: fixed;
            top: 100px;
            right: 20px;
            max-width: 450px;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(21, 128, 61, 0.2);
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(100px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .success-alert i {
            color: #15803d;
            flex-shrink: 0;
            font-size: 1.3rem;
        }

        .error-alert {
            background: #fee2e2;
            border: 1px solid #fecaca;
            border-left: 4px solid #dc2626;
            border-radius: 8px;
            padding: 16px 20px;
            margin-bottom: 20px;
            color: #991b1b;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 12px;
            position: fixed;
            top: 100px;
            right: 20px;
            max-width: 450px;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.2);
        }

        .error-alert i {
            color: #dc2626;
            flex-shrink: 0;
            font-size: 1.3rem;
        }

        @media (max-width: 768px) {
            .upcoming-events-container {
                padding: 16px;
            }

            .event-list-item {
                flex-direction: column;
                gap: 16px;
                padding: 16px;
            }

            .event-list-item img {
                width: 100%;
                height: 200px;
            }

            .event-actions {
                flex-wrap: wrap;
            }

            .registrant-count {
                margin-left: 0;
                width: 100%;
            }

            .page-title {
                font-size: 1.5rem;
            }

            .success-alert,
            .error-alert {
                right: 10px;
                left: 10px;
                max-width: none;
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
                    <a href="Student_db.php">
                        <img src="../Images/arkiconnect.png" alt="Arki Connect Logo">
                    </a>
                </div>
            </div>
        </div>

        <div class="nav-section">
            <a href="Student_db.php" class="nav-link" title="Go to Dashboard">
                <i class="fas fa-home" aria-hidden="true"></i>
                <span class="link-text">Dashboard</span>
            </a>
            
            <hr class="separator"> 
            
            <a href="organizations.php" class="nav-link sub-link-item" title="Organization Directory">
                <i class="fas fa-users" aria-hidden="true"></i>
                <span class="link-text">Organizations</span>
            </a>
            <a href="registered_events.php" class="nav-link sub-link-item" title="My Registered Events">
                <i class="fas fa-bookmark" aria-hidden="true"></i>
                <span class="link-text">Registered Events</span>
            </a>
            <a href="event_calendar.php" class="nav-link sub-link-item" title="Event Calendar">
                <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                <span class="link-text">Event Calendar</span>
            </a>
            
            <hr class="separator"> 
            
            <a href="helpcenter.php" class="nav-link" title="Help Center">
                <i class="fas fa-life-ring" aria-hidden="true"></i>
                <span class="link-text">Help Center</span>
            </a>
            
            <hr class="separator"> 
            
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
            <img src="https://placehold.co/40x40/A43825/white?text=<?php echo htmlspecialchars(substr($userName, 0, 1)); ?>" alt="User Avatar" loading="lazy"> 
            <div class="user-info">
                <div class="name"><?php echo htmlspecialchars($userName); ?></div>
                <div class="role">TIP Manila</div>
            </div>
        </div>
    </aside>

    <main class="content-area" id="content-area">
        <header class="content-header">
            <button id="menu-toggle-left" class="menu-toggle" title="Open Navigation">
                <i class="fas fa-bars"></i>
            </button>
            <h2><?php echo htmlspecialchars($pageTitle); ?></h2>
            
            <button id="menu-toggle-right" class="menu-toggle" style="margin-left: auto;" title="Open Notifications">
                <i class="fas fa-bell"></i>
            </button>
        </header>

        <section class="main-content-layout">
            <div class="upcoming-events-container">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
                    <div>
                        <h1 class="page-title">Upcoming Events</h1>
                        <p class="page-subtitle">Discover and register for events created by organizations</p>
                    </div>
                    <a href="Student_db.php" class="back-button">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>

                <div id="alert-container"></div>

                <?php if (empty($events)): ?>
                    <div class="events-list">
                        <div class="no-events">
                            <i class="fas fa-calendar-times"></i>
                            <h3>No upcoming events</h3>
                            <p>Check back later for new events from organizations!</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="events-list">
                        <?php foreach ($events as $event): 
                            $eventDate = date('M d, Y', strtotime($event['date']));
                            $eventTime = (!empty($event['time']) && $event['time'] !== 'TBD') ? date('g:i A', strtotime($event['time'])) : 'Time TBD';
                            $imageSrc = !empty($event['image_path']) && file_exists($event['image_path']) 
                                ? htmlspecialchars($event['image_path']) 
                                : 'https://placehold.co/400x200/a43825/white?text=' . urlencode(substr($event['title'], 0, 10));
                            $buttonDisabled = $event['is_registered'] ? 'disabled' : '';
                            $buttonText = $event['is_registered'] ? '<i class="fas fa-check"></i> Registered' : '<i class="fas fa-check"></i> Register Now';
                        ?>
                            <div class="event-list-item">
                                <img src="<?php echo $imageSrc; ?>" 
                                     alt="<?php echo htmlspecialchars($event['title']); ?>"
                                     onerror="this.src='https://placehold.co/400x200/a43825/white?text=Event';">
                                
                                <div class="event-details">
                                    <div>
                                        <h3 class="event-title"><?php echo htmlspecialchars($event['title']); ?></h3>
                                        
                                        <div class="event-meta">
                                            <span><i class="fas fa-building"></i> <?php echo htmlspecialchars($event['organizer'] ?? 'Unknown Organization'); ?></span>
                                            <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($event['location'] ?? 'Location TBD'); ?></span>
                                            <span><i class="fas fa-calendar"></i> <?php echo $eventDate; ?></span>
                                            <span><i class="fas fa-clock"></i> <?php echo $eventTime; ?></span>
                                        </div>
                                        
                                        <p class="event-description">
                                            <?php echo htmlspecialchars($event['description']); ?>
                                        </p>
                                    </div>
                                    
                                    <div class="event-actions">
                                        <button class="register-btn" 
                                                onclick="registerForEvent(<?php echo $event['id']; ?>, this)" 
                                                <?php echo $buttonDisabled; ?>>
                                            <?php echo $buttonText; ?>
                                        </button>
                                        <div class="registrant-count">
                                            <i class="fas fa-users"></i>
                                            <span id="count-<?php echo $event['id']; ?>"><?php echo $event['registrants']; ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <div class="overlay" id="mobile-overlay"></div>
</div>

<script>
async function registerForEvent(eventId, buttonElement) {
    buttonElement.disabled = true;
    buttonElement.classList.add('loading');
    const originalHTML = buttonElement.innerHTML;
    buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Registering...';

    try {
        const response = await fetch('event_api.php?action=register', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ event_id: eventId })
        });

        const data = await response.json();

        if (data.success) {
            buttonElement.innerHTML = '<i class="fas fa-check"></i> Registered!';
            buttonElement.style.backgroundColor = '#10b981';
            
            // Update registrant count
            const countEl = document.getElementById(`count-${eventId}`);
            if (countEl) {
                countEl.textContent = parseInt(countEl.textContent) + 1;
            }

            showAlert('✅ Registration successful! Check your email for confirmation.', 'success');
            console.log('✅ Registration confirmed for event:', eventId);
        } else {
            buttonElement.disabled = false;
            buttonElement.classList.remove('loading');
            buttonElement.innerHTML = originalHTML;
            showAlert(data.error || 'Registration failed', 'error');
            console.error('❌ Registration error:', data.error);
        }
    } catch (error) {
        console.error('❌ Error:', error);
        buttonElement.disabled = false;
        buttonElement.classList.remove('loading');
        buttonElement.innerHTML = originalHTML;
        showAlert('Connection error. Please try again.', 'error');
    }
}

function showAlert(message, type) {
    const alertContainer = document.getElementById('alert-container');
    const alert = document.createElement('div');
    alert.className = type === 'success' ? 'success-alert' : 'error-alert';
    alert.innerHTML = `
        <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
        <span>${message}</span>
    `;
    alertContainer.appendChild(alert);

    setTimeout(() => {
        alert.style.opacity = '0';
        alert.style.transition = 'opacity 0.3s ease';
        setTimeout(() => alert.remove(), 300);
    }, 4000);
}

// Sidebar toggle functionality
document.addEventListener('DOMContentLoaded', () => {
    const collapseToggle = document.getElementById('collapse-toggle');
    const leftSidebar = document.getElementById('left-sidebar');
    const menuToggleLeft = document.getElementById('menu-toggle-left');
    const overlay = document.getElementById('mobile-overlay');

    if (collapseToggle) {
        collapseToggle.addEventListener('click', () => {
            leftSidebar.classList.toggle('collapsed');
        });
    }

    if (menuToggleLeft && overlay) {
        menuToggleLeft.addEventListener('click', () => {
            leftSidebar.classList.add('active');
            overlay.classList.add('active');
        });
    }

    if (overlay) {
        overlay.addEventListener('click', () => {
            leftSidebar.classList.remove('active');
            overlay.classList.remove('active');
        });
    }
});
</script>

</body>
</html>