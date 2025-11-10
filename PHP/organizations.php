<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include 'db_connect.php';

$login_page_path = 'http://localhost/FinalProject1/PHP/login.php';

// Handle logout
if (isset($_GET['logout'])) {
    session_regenerate_id(true);
    session_unset();
    session_destroy();
    header("Location: " . $login_page_path);
    exit();
}

// Check if user is logged in
$allowed_roles = ['student', 'org_rep', 'admin'];
$user_id = $_SESSION['user_id'] ?? null;
$role = $_SESSION['role'] ?? null;
$userName = $_SESSION['fullname'] ?? 'Architecture Student';
$userAffiliation = 'TIP Manila';

if (empty($user_id) || empty($role) || !in_array($role, $allowed_roles)) {
    session_unset();
    session_destroy();
    header("Location: " . $login_page_path);
    exit();
}

$role = (string)$role;

// Determine dashboard link based on role
$homeLink = '#';
$pageTitle = 'Organizations';
switch ($role) {
    case 'student':
        $homeLink = 'Student_db.php';
        break;
    case 'org_rep':
        $homeLink = 'OrgRep_db.php';
        break;
    case 'admin':
        $homeLink = 'Admin_db.php';
        break;
}

$userAvatarText = strtoupper(substr($userName, 0, 1));

// Fetch organizations from database
try {
    // TEMPORARY: Using mock data until you have organizations table
    $organizations = [
        [
            'id' => 1,
            'name' => 'Architectural Students\' Association of the Philippines - TIP Manila',
            'acronym' => 'ASAPHIL',
            'logo_path' => '../Images/ASPHIL.jpg',
            'description' => 'The official organization for architecture students promoting excellence in design and professional development.',
            'members_count' => 0,
            'upcoming_events' => 1
        ],
        [
            'id' => 2,
            'name' => 'UAPSA TIP - Manila',
            'acronym' => 'UAPSA',
            'logo_path' => '../Images/UAPSA.jpg',
            'description' => 'United Architects of the Philippines Student Auxiliary connecting future architects with industry professionals.',
            'members_count' => 0,
            'upcoming_events' => 0
        ],
        [
            'id' => 3,
            'name' => 'Architecture Capstone Exhibit TIP Manila',
            'acronym' => 'ACE',
            'logo_path' => '../Images/ACE.jpg',
            'description' => 'Showcasing the best architectural thesis projects and celebrating student achievements.',
            'members_count' => 0,
            'upcoming_events' => 0
        ],
        [
            'id' => 4,
            'name' => 'Architectural Exploration - TIP Manila',
            'acronym' => 'AE',
            'logo_path' => '../Images/AE.jpg',
            'description' => 'Exploring architectural innovations, sustainable design, and contemporary trends.',
            'members_count' => 0,
            'upcoming_events' => 0
        ],
    ];

} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage();
    exit();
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
        /* Override sidebar styles to match student_db.php */
        .nav-link {
            font-weight: 500 !important;
        }
        
        .nav-link.sub-link-item {
            font-weight: 600 !important;
        }
        
        .nav-link.active {
            font-weight: 600 !important;
        }

        /* Organizations Page Styles */
        .orgs-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0;
        }

        .page-intro {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .page-intro h3 {
            font-size: 2.0rem;
            color: #a43825;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .page-intro p {
            font-size: 1rem;
            color: #6b7280;
        }

        .search-filter-bar {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border: 1px solid #e5e7eb;
        }

        .search-input {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 1.5px solid #e5e7eb;
            border-radius: 8px;
            font-size: 0.9375rem;
            transition: all 0.2s ease;
            background: #fafafa;
        }

        .search-input:focus {
            outline: none;
            border-color: #a43825;
            background: white;
            box-shadow: 0 0 0 3px rgba(164, 56, 37, 0.1);
        }

        .search-input::placeholder {
            color: #9ca3af;
        }

        .organizations-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .org-card {
            background: white;
            border-radius: 12px;
            padding: 1.75rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            border: 1px solid #e5e7eb;
        }

        .org-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(164, 56, 37, 0.15);
            border-color: #a43825;
        }

        .org-card-logo {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 1.25rem;
            border: 3px solid #f3f4f6;
            transition: all 0.3s ease;
        }

        .org-card:hover .org-card-logo {
            border-color: #a43825;
        }

        .org-card-acronym {
            font-size: 1.25rem;
            font-weight: 700;
            color: #a43825;
            margin-bottom: 0.5rem;
        }

        .org-card-name {
            font-size: 0.875rem;
            color: #6b7280;
            margin-bottom: 1rem;
            line-height: 1.5;
            min-height: 42px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .org-card-description {
            font-size: 0.8125rem;
            color: #9ca3af;
            margin-bottom: 1.25rem;
            flex-grow: 1;
            line-height: 1.6;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .org-card-stats {
            display: flex;
            justify-content: space-around;
            gap: 1rem;
            margin-bottom: 1.25rem;
            font-size: 0.8125rem;
            color: #6b7280;
            width: 100%;
            padding: 1rem 0;
            border-top: 1px solid #f3f4f6;
            border-bottom: 1px solid #f3f4f6;
        }

        .org-card-stat {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.375rem;
        }

        .org-card-stat i {
            color: #a43825;
            font-size: 1.125rem;
        }

        .org-card-stat-number {
            font-weight: 700;
            font-size: 1.125rem;
            color: #1f2937;
        }

        .org-card-stat-label {
            font-size: 0.75rem;
            color: #9ca3af;
        }

        .org-card-actions {
            display: flex;
            width: 100%;
        }

        .org-card-button {
            background: #a43825;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9375rem;
            cursor: pointer;
            transition: all 0.3s ease;
            flex: 1;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .org-card-button:hover {
            background: #8a2e1f;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(164, 56, 37, 0.3);
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #9ca3af;
            grid-column: 1 / -1;
        }

        .empty-state i {
            font-size: 3rem;
            color: #d1d5db;
            margin-bottom: 1rem;
        }

        .empty-state p {
            font-size: 1rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .organizations-grid {
                grid-template-columns: 1fr;
            }

            .page-intro h3 {
                font-size: 1.25rem;
            }

            .page-intro p {
                font-size: 0.875rem;
            }

            .search-filter-bar {
                padding: 1.25rem;
            }
        }

        @media (max-width: 480px) {
            .org-card {
                padding: 1.5rem;
            }

            .org-card-logo {
                width: 80px;
                height: 80px;
            }
        }
    </style>
</head>
<body>

<div class="dashboard-container" id="dashboard-container">
    
    <!-- LEFT SIDEBAR -->
    <aside class="sidebar" id="left-sidebar" style="overflow: hidden;">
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
            
            <a href="organizations.php" class="nav-link sub-link-item active" title="Organization Directory">
                <i class="fas fa-users" aria-hidden="true"></i>
                <span class="link-text">Organizations</span>
            </a>
            <a href="registered_events.php" class="nav-link sub-link-item" title="My Saved Events">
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

        <div class="orgs-container">
            
            <!-- Page Intro -->
            <div class="page-intro">
                <h3>Explore Student Organizations</h3>
                <p>Discover and join organizations that match your interests and goals</p>
            </div>

            <!-- Search Bar -->
            <div class="search-filter-bar">
                <input type="text" class="search-input" id="org-search" placeholder="Search organizations">
            </div>

            <!-- Organizations Grid -->
            <div class="organizations-grid" id="organizations-grid">
                <?php if (!empty($organizations)): ?>
                    <?php foreach ($organizations as $org): ?>
                        <div class="org-card" data-name="<?php echo htmlspecialchars(strtolower($org['name'] . ' ' . $org['acronym'])); ?>">
                            <img class="org-card-logo" src="<?php echo htmlspecialchars($org['logo_path']); ?>" alt="<?php echo htmlspecialchars($org['acronym']); ?> Logo" onerror="this.src='https://placehold.co/90x90/a43825/white?text=<?php echo htmlspecialchars($org['acronym']); ?>'">
                            <div class="org-card-acronym"><?php echo htmlspecialchars($org['acronym']); ?></div>
                            <div class="org-card-name"><?php echo htmlspecialchars($org['name']); ?></div>
                            <div class="org-card-description"><?php echo htmlspecialchars($org['description']); ?></div>
                            
                            <div class="org-card-stats">
                                <div class="org-card-stat">
                                    <i class="fas fa-users"></i>
                                    <div class="org-card-stat-number"><?php echo htmlspecialchars($org['members_count']); ?></div>
                                    <div class="org-card-stat-label">Members</div>
                                </div>
                                <div class="org-card-stat">
                                    <i class="fas fa-calendar-alt"></i>
                                    <div class="org-card-stat-number"><?php echo htmlspecialchars($org['upcoming_events']); ?></div>
                                    <div class="org-card-stat-label">Events</div>
                                </div>
                            </div>

                            <div class="org-card-actions">
                                <a href="organizations_details.php?id=<?php echo $org['id']; ?>" class="org-card-button">
                                    Learn More <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-folder-open"></i>
                        <p>No organizations found.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <div class="overlay" id="mobile-overlay"></div>

</div>

<script src="../JavaScript/Student_ds.js"></script>
<script>
// Search functionality
document.getElementById('org-search').addEventListener('input', function(e) {
    const searchTerm = e.target.value.toLowerCase();
    const orgCards = document.querySelectorAll('.org-card');
    let visibleCount = 0;
    
    orgCards.forEach(card => {
        const name = card.getAttribute('data-name');
        if (name.includes(searchTerm)) {
            card.style.display = 'flex';
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });
    
    // Show/hide empty state
    const emptyState = document.querySelector('.empty-state');
    if (emptyState) {
        emptyState.style.display = visibleCount === 0 ? 'block' : 'none';
    }
});
</script>

</body>
</html>