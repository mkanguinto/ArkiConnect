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
    
    header("Location: " . $login_page_path); 
    exit(); 
}

// Redirect if not logged in: Use strict checks and define allowed roles.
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

// Ensure role is a string for the switch statement.
$role = (string)$role;

// --- Role-based Link Configuration ---

// Determine dashboard link based on role
$homeLink = '#';
switch ($role) {
    case 'student':
        $homeLink = 'Student_db.php';
        $pageTitle = 'Help Center';
        break;
    case 'org_rep':
        $homeLink = 'OrgRep_db.php';
        $pageTitle = 'Help Center';
        break;
    case 'admin':
        $homeLink = 'Admin_db.php';
        $pageTitle = 'Help Center';
        break;
    default:
        $homeLink = '#';
        $pageTitle = 'Help Center';
}

// Data for the avatar placeholder
$userAvatarText = strtoupper(substr($userName, 0, 1));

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
            
            <a href="helpcenter_org.php" class="nav-link  active" title="Help Center (FAQ)">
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

    <main class="content-area" id="content-area">
        <header class="content-header">
            <button id="menu-toggle-left" class="menu-toggle" title="Open Navigation">
                <i class="fas fa-bars"></i>
            </button>
            <h2><?php echo htmlspecialchars($pageTitle); ?></h2> 
            
            <a href="mailto:arkiconnect.support@tip.edu.ph" class="card-icon-button" style="text-decoration: none; display: flex; align-items: center; gap: 8px; padding: 8px 16px; background: #a43825; color: white; border-radius: 8px; font-weight: 600;">
                Get in touch
            </a>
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

                /* Hero Section */
                .hero {
                    background: 
                linear-gradient(rgba(0, 0, 0, 0.3), rgba(0, 0, 0, 0.3)),
                linear-gradient(135deg, #a43825 0%, #fdf3e7 50%, #a43825 100%);
            
                    border-radius: 16px;
                    padding: 60px 40px;
                    color: white;
                    text-align: center;
                    margin-bottom: 40px;
                    position: relative;
                    overflow: hidden;
                }

                .hero-content {
                    position: relative;
                    z-index: 1;
                    max-width: 700px;
                    margin: 0 auto;
                }

                .hero h2 {
                    font-size: 2.2rem;
                    font-weight: 700;
                    margin-bottom: 24px;
                    line-height: 1.2;
                }

                .search-form {
                    display: flex;
                    gap: 12px;
                    justify-content: center;
                    flex-wrap: wrap;
                }

                .search-input {
                    flex: 1;
                    min-width: 300px;
                    padding: 14px 20px;
                    border: none;
                    border-radius: 8px;
                    font-size: 1rem;
                    font-family: inherit;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                }

                .search-input::placeholder {
                    color: var(--text-muted);
                }

                .search-btn {
                    background: #a43825;
                    color: white;
                    border: none;
                    padding: 14px 32px;
                    border-radius: 8px;
                    font-weight: 700;
                    cursor: pointer;
                    transition: all 0.3s;
                    font-size: 1rem;
                    box-shadow: 0 4px 12px rgba(255, 107, 107, 0.3);
                }

                .search-btn:hover {
                    background: var(--primary-dark);
                    transform: translateY(-2px);
                    box-shadow: 0 6px 16px rgba(255, 107, 107, 0.4);
                }

                /* Categories Section */
                .categories-section {
                    margin-bottom: 50px;
                }

                .categories-header {
                    text-align: center;
                    margin-bottom: 40px;
                }

                .categories-header h2 {
                    font-size: 1.8rem;
                    font-weight: 700;
                    color: var(--text-dark);
                    margin-bottom: 12px;
                }

                .categories-header p {
                    font-size: 1rem;
                    color: var(--text-muted);
                }

                .categories-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
                    gap: 24px;
                }

                .category-card {
                    background: var(--card-bg);
                    border-radius: 12px;
                    padding: 30px 24px;
                    text-align: center;
                    box-shadow: var(--shadow-lg);
                    transition: all 0.3s ease;
                    cursor: pointer;
                    border-top: 4px solid transparent;
                }

                .category-card:hover {
                    transform: translateY(-8px);
                    box-shadow: 0 12px 32px rgba(0,0,0,0.15);
                    border-top-color: var(--primary);
                }

                .category-icon {
                    width: 80px;
                    height: 80px;
                    margin: 0 auto 20px;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 2rem;
                    transition: transform 0.3s;
                }

                .category-card:nth-child(1) .category-icon {
                    background: rgba(255, 182, 193, 0.3);
                    color: #a43825;
                }

                .category-card:nth-child(2) .category-icon {
                    background: rgba(238, 224, 144, 0.3);
                    color: #ffc107;
                }

                .category-card:nth-child(3) .category-icon {
                    background: rgba(173, 216, 230, 0.3);
                    color: #4169e1;
                }

                .category-card:hover .category-icon {
                    transform: scale(1.1);
                }

                .category-card h3 {
                    font-size: 1.2rem;
                    font-weight: 700;
                    color: var(--text-dark);
                    margin-bottom: 8px;
                }

                .category-card p {
                    color: var(--text-muted);
                    font-size: 0.9rem;
                    line-height: 1.6;
                }

                /* FAQ Section */
                .faq-section {
                    background: var(--card-bg);
                    border-radius: 12px;
                    box-shadow: var(--shadow-lg);
                    overflow: hidden;
                    margin-bottom: 30px;
                }

                .section-header {
                    padding: 25px 30px;
                    border-bottom: 2px solid var(--border);
                    background: linear-gradient(135deg, rgba(164, 56, 37, 0.05) 0%, rgba(164, 56, 37, 0.02) 100%);
                }

                .section-header h2 {
                    font-size: 1.3rem;
                    color: var(--primary);
                    margin: 0;
                    display: flex;
                    align-items: center;
                    gap: 12px;
                    font-weight: 700;
                }

                .section-header i {
                    font-size: 1.4rem;
                }

                .faq-items {
                    padding: 0;
                }

                .faq-item {
                    border-bottom: 1px solid var(--border);
                    transition: all 0.3s;
                }

                .faq-item:last-child {
                    border-bottom: none;
                }

                .faq-item:hover {
                    background: rgba(164, 56, 37, 0.02);
                }

                .faq-question {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    font-weight: 600;
                    color: var(--text-dark);
                    font-size: 1rem;
                    padding: 20px 30px;
                    cursor: pointer;
                    user-select: none;
                    transition: all 0.3s;
                }

                .faq-question span {
                    flex: 1;
                }

                .faq-question i {
                    color: var(--primary);
                    margin-left: 16px;
                    transition: transform 0.3s;
                    font-size: 1.2rem;
                }

                .faq-item.active .faq-question i {
                    transform: rotate(180deg);
                }

                .faq-answer {
                    display: none;
                    padding: 0 30px 20px 30px;
                    color: var(--text-muted);
                    font-size: 0.95rem;
                    line-height: 1.8;
                }

                .faq-item.active .faq-answer {
                    display: block;
                }
                
               
                .faq-item[style*="display: none"] {
                    display: none !important; 
                }


                .faq-answer a {
                    color: var(--primary);
                    text-decoration: none;
                    font-weight: 600;
                    transition: all 0.3s;
                }

                .faq-answer a:hover {
                    text-decoration: underline;
                    opacity: 0.8;
                }

                @media (max-width: 768px) {
                    .hero {
                        padding: 40px 20px;
                    }

                    .hero h2 {
                        font-size: 1.8rem;
                    }

                    .search-input {
                        min-width: 100%;
                    }

                    .categories-grid {
                        grid-template-columns: 1fr;
                    }

                    .faq-question {
                        padding: 16px 20px;
                        font-size: 0.95rem;
                    }

                    .faq-answer {
                        padding: 0 20px 16px 20px;
                    }
                }
            </style>

            <div class="hero">
                <div class="hero-content">
                    <h2>What can we help you with?</h2>
                    <form class="search-form" onsubmit="event.preventDefault(); searchFAQ();">
                        <input type="text" class="search-input" id="heroSearch" placeholder="Type your question here...">
                        <button type="submit" class="search-btn">Search articles</button>
                    </form>
                </div>
            </div>

            <div class="categories-section">
                <div class="categories-header">
                    <h2>Browse by Category</h2>
                </div>

                <div class="categories-grid">
                    <div class="category-card" onclick="filterByCategory('events')">
                        <div class="category-icon"><i class="fas fa-calendar-alt"></i></div>
                        <h3>Events & Registration</h3>
                        <p>5 articles</p>
                    </div>

                    <div class="category-card" onclick="filterByCategory('profile')">
                        <div class="category-icon"><i class="fas fa-user-circle"></i></div>
                        <h3>Profile & Account</h3>
                        <p>3 articles</p> </div>

                    <div class="category-card" onclick="filterByCategory('support')">
                        <div class="category-icon"><i class="fas fa-cog"></i></div>
                        <h3>Technical Support</h3>
                        <p>2 articles</p>
                    </div>
                </div>
            </div>

       <div class="faq-section">
  <div class="section-header">
    <h2><i class="fas fa-book"></i> Frequently Asked Questions</h2>
  </div>

  <div class="faq-items">
    <!-- EVENTS -->
    <div class="faq-item" data-category="events">
      <div class="faq-question">
        <span>How can I create an event from the website?</span>
        <i class="fas fa-chevron-down"></i>
      </div>
      <div class="faq-answer">
        On the <strong>Dashboard page</strong>, click the <strong>'Create Event'</strong> button. You’ll need to provide the event title, date, time, and upload necessary files including the event poster and authorization paper signed by upper management.
      </div>
    </div>

    <div class="faq-item" data-category="events">
      <div class="faq-question">
        <span>What are the requirements needed when creating an event?</span>
        <i class="fas fa-chevron-down"></i>
      </div>
      <div class="faq-answer">
        You must submit: <strong>Event title, description, date and time, authorization paper signed by upper management, and optionally an event poster.</strong>
      </div>
    </div>

    <div class="faq-item" data-category="events">
      <div class="faq-question">
        <span>Can I see the number of participants in my organization's events?</span>
        <i class="fas fa-chevron-down"></i>
      </div>
      <div class="faq-answer">
        Yes, go to the <strong>'My Events'</strong> section to view participant counts.
      </div>
    </div>

    <div class="faq-item" data-category="events">
      <div class="faq-question">
        <span>Are submitted events verified before posting?</span>
        <i class="fas fa-chevron-down"></i>
      </div>
      <div class="faq-answer">
        Yes, all events go through moderation by the admin team to ensure accuracy and compliance.
      </div>
    </div>

    <div class="faq-item" data-category="events">
      <div class="faq-question">
        <span>Where can I see the pending events that I created?</span>
        <i class="fas fa-chevron-down"></i>
      </div>
      <div class="faq-answer">
        Pending events are listed in the <strong>'My Events'</strong> section of your dashboard.
      </div>
    </div>

    <!-- PROFILE -->
    <div class="faq-item" data-category="profile">
      <div class="faq-question">
        <span>How can I retrieve my account if I forgot my email or password?</span>
        <i class="fas fa-chevron-down"></i>
      </div>
      <div class="faq-answer">
        On the login page, click <strong>'Forgot Password?'</strong> and follow the recovery steps.
      </div>
    </div>

    <div class="faq-item" data-category="profile">
      <div class="faq-question">
        <span>Can I edit my profile information?</span>
        <i class="fas fa-chevron-down"></i>
      </div>
      <div class="faq-answer">
        Yes! Go to <strong>Settings</strong> > <strong>Account</strong> to update your name, email, or password.
      </div>
    </div>

    <div class="faq-item" data-category="profile">
      <div class="faq-question">
        <span>How do I delete my profile?</span>
        <i class="fas fa-chevron-down"></i>
      </div>
      <div class="faq-answer">
        Email <a href="mailto:arkiconnect.support@tip.edu.ph">arkiconnect.support@tip.edu.ph</a> with your full name and student ID. This action is permanent.
      </div>
    </div>

    <!-- SUPPORT -->
    <div class="faq-item" data-category="support">
      <div class="faq-question">
        <span>Who can I contact for technical support?</span>
        <i class="fas fa-chevron-down"></i>
      </div>
      <div class="faq-answer">
        Contact the <strong>ArkiConnect Support Team</strong> at <a href="mailto:arkiconnect.support@tip.edu.ph">arkiconnect.support@tip.edu.ph</a> or use the "Get in touch" button.
      </div>
    </div>

    <div class="faq-item" data-category="support">
      <div class="faq-question">
        <span>What browsers are supported?</span>
        <i class="fas fa-chevron-down"></i>
      </div>
      <div class="faq-answer">
        ArkiConnect works best on the latest versions of <strong>Chrome, Firefox, Safari, and Edge</strong>.
      </div>
    </div>
  </div>
</div>


            <script>
                const faqItems = document.querySelectorAll('.faq-item');
                const heroSearch = document.getElementById('heroSearch');
                const faqSection = document.querySelector('.faq-section');

                // I-alis ang .hidden class sa lahat ng items
                function resetAllFAQDisplay() {
                    faqItems.forEach(item => {
                        // FIX: Ibalik sa default display (dapat visible ang lahat)
                        item.style.display = 'block'; 
                        item.classList.remove('active'); // Isara lahat ng answers
                    });
                }
                
                // FAQ Toggle - Ipinapakita/Tinatago ang sagot
                faqItems.forEach(item => {
                    item.addEventListener('click', (e) => {
                        // Tiyakin na ang click ay sa '.faq-question' nag-umpisa, pero hindi sa anchor tags sa loob
                        if (e.target.closest('.faq-question') && !e.target.closest('a')) {
                            // Only toggle if the item is visible.
                            if (item.style.display !== 'none') {
                                item.classList.toggle('active');
                            }
                        }
                    });
                });

                // Function para sa Search
                function searchFAQ() {
                    const searchValue = heroSearch.value.toLowerCase();
                    let matchFound = false;
                    
                    // Kung walang laman ang search, ibalik lahat at umalis
                    if (searchValue.length === 0) {
                        resetAllFAQDisplay();
                        return;
                    }

                    faqItems.forEach(item => {
                        const questionText = item.querySelector('.faq-question span').textContent.toLowerCase();
                        const answerText = item.querySelector('.faq-answer').textContent.toLowerCase();
                        const isMatch = questionText.includes(searchValue) || answerText.includes(searchValue);
                        
                        // I-set ang display style
                        item.style.display = isMatch ? 'block' : 'none';
                        
                        // I-expand ang sagot kung may match, at isara kung wala
                        if (isMatch) {
                            item.classList.add('active');
                            matchFound = true;
                        } else {
                            item.classList.remove('active');
                        }
                    });

                    // Scroll down to the list only if results are expected
                    if (matchFound) {
                         faqSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                }

                // Function para sa Category Filtering - KICKSTARTER for the fix!
                function filterByCategory(category) {
                    faqItems.forEach(item => {
                        const isMatch = item.dataset.category === category;
                        
                        // I-set ang display style para makita ang category
                        item.style.display = isMatch ? 'block' : 'none';
                        item.classList.remove('active'); // Siguraduhin na sarado ang answers
                    });
                    
                    faqSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
                
                // Initialize: Tiyakin na visible ang lahat sa una
                // FIX: Kopyahin ang logic para masigurado na visible lahat sa page load
                resetAllFAQDisplay();


                // Allow searching from hero by pressing Enter
                heroSearch.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        searchFAQ();
                    }
                });

                document.addEventListener('DOMContentLoaded', () => {
  const collapseToggle = document.getElementById('collapse-toggle');
  const leftSidebar = document.getElementById('left-sidebar');
  const dashboardContainer = document.getElementById('dashboard-container');

  if (collapseToggle && leftSidebar && dashboardContainer) {
    collapseToggle.addEventListener('click', () => {
      leftSidebar.classList.toggle('collapsed');
      dashboardContainer.classList.toggle('sidebar-collapsed');
    });
  }
});
            </script>
        </section>
        
    </main>

    <div class="overlay" id="mobile-overlay"></div>

</div> 

<script src="../JavaScript/Orgrep_db.js"></script>

</body>
</html>