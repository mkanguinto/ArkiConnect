<?php
// (1) DEBUGGING: I-enable ang error reporting para makita ang anumang Fatal o Warning errors
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'db_connect.php'; 
session_start();

$user_role_lower = strtolower($_SESSION['role'] ?? '');

// SECURITY CHECK
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'org_rep') {
    header("Location: login.php?error=unauthorized_script_access");
    exit;
}

// Mock data for ASAPHIL
$current_org = [
    'id' => 1,
    'name' => 'Architectural Students\' Association of the Philippines - TIP Manila',
    'acronym' => 'ASAPHIL',
    'logo_path' => '../Images/ASPHIL.jpg',
    'description' => 'Embark on an unimaginable adventure with us, the Architectural Students Association of the Philippines, Incorporated - Technological Institute of the Philippines Manila (ASAPhil, Inc. - TIPM) Chapter, towards boundless exploration, and limitless possibilities, as Isagani leads our way to a world where imagination and unforeseen grounds of architecture coalesced.
Fan the flames of curiosity and venture an adventure like no other!',
    'members_count' => 0,
    'upcoming_events' => 1,
    'founded' => '2014',
    'contact_email' => 'asaphiltipmanila@gmail.com',
    'contact_phone' => '0908 211 7835',
    'images' => ['../Images/Image1.jpg', '../Images/Image2.jpg', '../Images/Image3.jpg']
];

$current_upcoming_events = [
    ['title' => 'ARCHINEXT 2026', 'date' => '2026-1-1', 'desc' => 'The ARCHINEXT competition is back, searching for the next generation of innovators. This isnt just a contest, its your chance to build, create, and make your mark!', 'img' => '../Images/Archinext.jpg'],
];

$current_past_events = [
    ['title' => 'ArkiFeud', 'date' => '2024-11-26', 'desc' => '𝐂𝐦𝐨𝐧 𝐀𝐫𝐤𝐢𝐝𝐬, 𝐋𝐞𝐭𝐬 𝐠𝐞𝐭 𝐠𝐮𝐞𝐬𝐬𝐢𝐧𝐠!
Gather your teammates and get ready to bring the heat as we take the fun to a whole new level!, 𝗔𝗦𝗔𝗣𝗛𝗜𝗟-𝗧𝗜𝗣 introduces 𝗔𝗿𝗸𝗶𝗙𝗲𝘂𝗱. This isnt just a game – its a battle of wits, teamwork, and quick thinking.', 'img' => '../Images/ArkiFeud.jpg'],
    ['title' => 'Liwayway', 'date' => '2024-11-26', 'desc' => 'Rising above the challenge of designing spaces, 𝗔𝗦𝗔𝗣𝗛𝗜𝗟-𝗧𝗜𝗣 introduces a typhoon-resilient housing design competition entitled 𝗟𝗜𝗪𝗔𝗬𝗪𝗔𝗬: 𝗖𝗿𝗮𝗳𝘁𝗶𝗻𝗴 𝗩𝗶𝘀𝗶𝗼𝗻𝘀 𝗧𝗵𝗿𝗼𝘂𝗴𝗵 𝗚𝗿𝗲𝗮𝘁𝗲𝗿 𝗛𝗲𝗶𝗴𝗵𝘁𝘀.  Join us as a celebration for 𝗔𝗥𝗘𝗫 & 𝗡𝗔𝗪 𝟮𝟬𝟮𝟰, in reimagining the role of architecture in disaster preparedness and recovery.', 'img' => '../Images/Liwayway.jpg'],
];

$current_officers = [
    ['name' => 'Reign Sieltel Agtagma', 'position' => 'Chapter Chairperson', 'img' => '../Images/Asaphil2.jpg'],
    ['name' => 'Yvonne Gwen Rosco', 'position' => 'Vice President in Academic Affairs', 'img' => '../Images/Asaphil3.jpg'],
    ['name' => 'Aleah Hope Arbolado', 'position' => 'Vice President in Internal Affairs', 'img' => '../Images/Asaphil4.jpg'],
    ['name' => 'Cyan Manalese', 'position' => 'Vice President in External Affairs', 'img' => '../Images/Asaphil6.jpg'],
    ['name' => 'Misha Angela Chua', 'position' => 'Chapter Secretary', 'img' => '../Images/Asaphil7.jpg'],
    ['name' => 'Franz Shane Ranola', 'position' => 'Associate Secretary', 'img' => '../Images/Asaphil8.jpg'],
    ['name' => 'Rhizza Garbee Ladines', 'position' => 'Chapter Treasurer', 'img' => '../Images/Asaphil9.jpg'],
    ['name' => 'Jasmine Batalla', 'position' => 'Audit Director', 'img' => '../Images/Asaphil10.jpg'],
    ['name' => 'Lezlei Joi Del Mundo', 'position' => 'Membership Directress', 'img' => '../Images/Asaphil12.jpg'],
    ['name' => 'Aaron Roxas', 'position' => 'Creative Director', 'img' => '../Images/Asaphil13.jpg'],
    ['name' => 'Devaki Dasi Quiambao', 'position' => 'Creative Media Staff', 'img' => '../Images/Asaphil14.jpg'],
    ['name' => 'Aaron Jarred Doria', 'position' => 'Creative Media Staff', 'img' => '../Images/Asaphil15.jpg'],
    ['name' => 'Jana Monique Tarayao', 'position' => 'Photo Documentation', 'img' => '../Images/Asaphil16.jpg'],
    ['name' => 'Yuriel Rani Benitiz', 'position' => 'Photo Documentation', 'img' => '../Images/Asaphil17.jpg'],
    ['name' => 'Ivy Figuracion ', 'position' => 'Social Media Directress', 'img' => '../Images/Asaphil18.jpg'],
    ['name' => 'Shaine Alcaide', 'position' => 'Commissioner on Social Media', 'img' => '../Images/Asaphil19.jpg'],
    ['name' => 'Jhustine Ogario', 'position' => 'Commissioner on Logistics', 'img' => '../Images/Asaphil20.jpg'],
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Organization - Org Representative</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../CSS/OrgRep_db.css"> 
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --primary: #a43825;
            --primary-dark: #8a2e1f;
            --accent: #ffc107;
            --bg: #f5f7fa;
            --card-bg: #ffffff;
            --text-dark: #1a1a1a;
            --text-muted: #6c757d;
            --border: #e9ecef;
            --success: #10b981;
            --shadow: 0 2px 8px rgba(0,0,0,0.08);
            --shadow-lg: 0 8px 24px rgba(0,0,0,0.12);
        }

        .content-area {
            margin-right: 0 !important;
        }

        .container-custom {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Hero Section */
        .hero-section {
            background: var(--card-bg);
            padding: 40px;
            border-radius: 12px;
            box-shadow: var(--shadow);
            margin-bottom: 40px;
            display: flex;
            gap: 40px;
            align-items: flex-start;
        }

        .hero-logo {
            width: 180px;
            height: 180px;
            border-radius: 50%;
            border: 5px solid var(--primary);
            object-fit: cover;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .hero-content {
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .hero-content h2 {
            font-size: 2rem;
            margin-bottom: 8px;
            color: var(--primary-dark);
        }

        .hero-acronym {
            display: inline-block;
            background: var(--primary);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.9rem;
            margin-bottom: 16px;
            width: fit-content;
        }

.hero-stats {
  display: flex;
  justify-content: space-between;
  gap: 24px;
  margin-top: 24px;
  padding-top: 24px;
  border-top: 1px solid var(--border);
  flex-wrap: wrap;
}

.stat {
  flex: 1;
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  text-align: center;
  padding: 16px;
  height: 110px;
  min-width: 120px;
}


.stat-value {
  font-size: 1.8rem;
  font-weight: 700;
  color: var(--primary);
  margin: 0;
}

.stat-label {
  font-size: 0.85rem;
  color: var(--text-muted);
  margin-top: 4px;
}




        .hero-actions {
            margin-top: 20px;
            display: flex;
            gap: 12px;
        }

        /* Main Grid */
        .main-grid {
            display: grid;
            grid-template-columns: 1fr 320px;
            gap: 30px;
            margin-bottom: 40px;
        }

        /* Sections */
        .section {
            background: var(--card-bg);
            padding: 30px;
            border-radius: 12px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
            width: 135%;
            
        }

        .section h3 {
            font-size: 1.4rem;
            margin-bottom: 20px;
            color: var(--primary);
            padding-bottom: 12px;
            border-bottom: 2px solid var(--accent);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-header-flex {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--accent);
        }

        .section-header-flex h3 {
            margin: 0;
            padding: 0;
            border: none;
        }

        /* Events Grid */
        .events-grid {
            display: grid;
            gap: 20px;
        }

        .event-item {
            background: #f9f9f9;
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 16px;
            display: flex;
            gap: 16px;
            transition: all 0.3s;
        }

        .event-item:hover {
            background: #fffcfc;
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        .event-image {
            width: 100px;
            height: 100px;
            border-radius: 8px;
            object-fit: cover;
            flex-shrink: 0;
            border: 2px solid var(--accent);
        }

        .event-content h4 {
            font-size: 1rem;
            margin-bottom: 6px;
            color: var(--text-dark);
        }

        .event-content p {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin: 4px 0;
        }

        .event-date {
            color: var(--primary);
            font-weight: 600;
        }

        /* Gallery */
        .gallery {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
        }

        .gallery-item {
            aspect-ratio: 1;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: transform 0.3s;
            position: relative;
        }

        .gallery-item:hover {
            transform: scale(1.05);
        }

        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .gallery-item .delete-btn {
            position: absolute;
            top: 8px;
            right: 8px;
            background: rgba(220, 53, 69, 0.9);
            color: white;
            border: none;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            cursor: pointer;
            display: none;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
        }

        .gallery-item:hover .delete-btn {
            display: flex;
        }

        .upload-box {
            aspect-ratio: 1;
            border: 2px dashed var(--border);
            border-radius: 8px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
            background: #fafafa;
        }

        .upload-box:hover {
            border-color: var(--primary);
            background: #fff;
        }

        .upload-box i {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 8px;
        }

        /* Sidebar */
        .sidebar-card {
            background: var(--card-bg);
            padding: 24px;
            border-radius: 12px;
            box-shadow: var(--shadow);
            height: fit-content;
            margin-bottom: 30px;
        }

        .sidebar-card h4 {
            font-size: 1.1rem;
            color: var(--primary);
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--accent);
        }

        .contact-info {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .contact-item {
            font-size: 0.9rem;
            display: flex;
            gap: 10px;
            align-items: flex-start;
        }

        .contact-item i {
            color: var(--primary);
            margin-top: 2px;
            min-width: 18px;
        }

        /* Officers */
        .officers-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
            max-height: 915px;
            overflow-y: auto;
            overflow-x: hidden;
            padding-right: 5px;
        }

        .officers-grid::-webkit-scrollbar {
            width: 6px;
        }

        .officers-grid::-webkit-scrollbar-thumb {
            background: #bbb;
            border-radius: 4px;
        }

        .officer-card {
            text-align: center;
            padding: 16px;
            background: #f9f9f9;
            border-radius: 8px;
            transition: all 0.3s;
            position: relative;
        }

        .officer-card:hover {
            background: #f0f0f0;
            transform: translateY(-2px);
        }

        .officer-image {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            border: 3px solid var(--accent);
            object-fit: cover;
            margin: 0 auto 12px;
        }

        .officer-name {
            font-weight: 700;
            font-size: 0.95rem;
            color: var(--text-dark);
            margin-bottom: 4px;
        }

        .officer-position {
            font-size: 0.85rem;
            color: var(--primary);
            font-weight: 600;
        }

        .officer-actions {
            position: absolute;
            top: 8px;
            right: 8px;
            display: none;
            gap: 4px;
        }

        .officer-card:hover .officer-actions {
            display: flex;
        }

        .officer-actions button {
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid var(--border);
            border-radius: 4px;
            padding: 4px 8px;
            cursor: pointer;
            font-size: 0.75rem;
            transition: all 0.2s;
        }

        .officer-actions button:hover {
            background: var(--primary);
            color: white;
        }

        /* Buttons */
.btn {
  padding: 12px 28px;
  font-size: 0.95rem;
  font-weight: 600;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.3s;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  margin: 0;
}

.edit-actions {
  display: flex;
  justify-content: flex-start; /* aligns button to the left */
  align-items: center;
  margin-top: 20px;
  margin-bottom: 40px;
}



        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-secondary {
            background: var(--accent);
            color: var(--text-dark);
        }

        .btn-secondary:hover {
            background: #e0ac00;
        }

        .btn-small {
            padding: 6px 12px;
            font-size: 0.85rem;
        }

        /* Edit Mode */
        .editable-field {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-family: inherit;
            font-size: inherit;
            transition: all 0.3s;
        }

        .editable-field:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(164, 56, 37, 0.1);
        }

        textarea.editable-field {
            resize: vertical;
            min-height: 100px;
        }

        .edit-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 15px;
        }

        @media (max-width: 768px) {
            .hero-section {
                flex-direction: column;
                text-align: center;
                padding: 24px;
            }

            .hero-logo {
                margin: 0 auto;
            }

            .hero-stats {
                grid-template-columns: 1fr;
            }

            .main-grid {
                grid-template-columns: 1fr;
            }

            .gallery {
                grid-template-columns: repeat(2, 1fr);
            }

            .officers-grid {
                grid-template-columns: 1fr;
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
            
            <a href="my_organization.php" class="nav-link active" title="About My Organization">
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
            <img src="https://placehold.co/40x40/A43825/white?text=Org" alt="Organization Avatar" loading="lazy"> 
            <div class="user-info">
                <div class="name">User </div>
                <div class="role">ASAPHIL - TIP Manila</div>
            </div>
        </div>

    </aside>

    <main class="content-area" id="content-area">
        <header class="content-header">
         
            <h2>My Organization</h2>
            
        </header>

        <section class="main-content-layout">
            <div class="container-custom">
                
                <!-- Hero Section (Editable) -->
                <div class="hero-section">
                    <div style="position: relative;">
                        <img src="<?php echo htmlspecialchars($current_org['logo_path']); ?>" alt="<?php echo htmlspecialchars($current_org['acronym']); ?>" class="hero-logo" id="heroLogo">
                    
                        <input type="file" id="logoUploadHero" accept="image/*" style="display: none;" onchange="previewHeroLogo(event)">
                    </div>
                    
                    <div class="hero-content">
                        <h2 id="orgNameDisplay"><?php echo htmlspecialchars($current_org['name']); ?></h2>
                        <span class="hero-acronym"><?php echo htmlspecialchars($current_org['acronym']); ?></span>
                        
                        <div class="hero-stats">
                            <div class="stat">
                                <div class="stat-value"><?php echo $current_org['members_count']; ?></div>
                                <div class="stat-label">Members</div>
                            </div>
                            <div class="stat">
                                <div class="stat-value"><?php echo $current_org['upcoming_events']; ?></div>
                                <div class="stat-label">Upcoming Events</div>
                            </div>
                            <div class="stat">
                                <div class="stat-value"><?php echo $current_org['founded']; ?></div>
                                <div class="stat-label">Founded</div>
                            </div>
                        </div>

                        <div class="hero-actions">
                            <button class="btn btn-primary" onclick="toggleEditMode('hero')">
                                <i class="fas fa-edit"></i> Edit Organization Info
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Main Content -->
                <div class="main-grid">
                    <div>
                        <!-- About (Editable) -->
                        <div class="section">
                            <div class="section-header-flex">
                                <h3>About</h3>
                                <button class="btn btn-secondary btn-small" onclick="toggleEditMode('about')">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                            </div>
                            <div id="aboutView">
                                <p style="color: #666; line-height: 1.6; white-space: pre-wrap;"><?php echo htmlspecialchars($current_org['description']); ?></p>
                            </div>
                            <div id="aboutEdit" style="display: none;">
                                <textarea class="editable-field" id="aboutText"><?php echo htmlspecialchars($current_org['description']); ?></textarea>
                                <div class="edit-actions">
                                    <button class="btn btn-secondary btn-small" onclick="cancelEdit('about')">Cancel</button>
                                    <button class="btn btn-primary btn-small" onclick="saveAbout()">Save</button>
                                </div>
                            </div>
                        </div>

                        <!-- Upcoming Events -->
                        <div class="section">
                            <h3> Upcoming Events</h3>
                            <div class="events-grid">
                                <?php if (!empty($current_upcoming_events)): ?>
                                    <?php foreach ($current_upcoming_events as $event): ?>
                                        <div class="event-item">
                                            <img src="<?php echo htmlspecialchars($event['img']); ?>" alt="<?php echo htmlspecialchars($event['title']); ?>" class="event-image">
                                            <div class="event-content">
                                                <h4><?php echo htmlspecialchars($event['title']); ?></h4>
                                                <p class="event-date"><i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($event['date'])); ?></p>
                                                <p><?php echo htmlspecialchars($event['desc']); ?></p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p style="color: var(--text-muted);">No upcoming events scheduled.</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Past Events -->
                        <?php if (!empty($current_past_events)): ?>
                            <div class="section">
                                <h3> Past Events</h3>
                                <div class="events-grid">
                                    <?php foreach ($current_past_events as $event): ?>
                                        <div class="event-item">
                                            <img src="<?php echo htmlspecialchars($event['img']); ?>" alt="<?php echo htmlspecialchars($event['title']); ?>" class="event-image">
                                            <div class="event-content">
                                                <h4><?php echo htmlspecialchars($event['title']); ?></h4>
                                                <p class="event-date"><i class="fas fa-calendar"></i> <?php echo date('M Y', strtotime($event['date'])); ?></p>
                                                <p><?php echo htmlspecialchars($event['desc']); ?></p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                       <!-- Gallery (Editable) -->
<div class="section">
  <div class="section-header-flex">
    <h3>Organization Gallery</h3>
    <button class="btn btn-secondary btn-small" onclick="document.getElementById('galleryUpload').click()">
      <i class="fas fa-upload"></i> Add Image
    </button>
    <input type="file" id="galleryUpload" accept="image/*" style="display: none;">
  </div>
  <div class="gallery">
    <?php foreach ($current_org['images'] as $img): ?>
      <div class="gallery-item">
        <img src="<?php echo htmlspecialchars($img); ?>" alt="Gallery Image">
        <button class="delete-btn"><i class="fas fa-trash-alt"></i></button>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- Officers Section -->
<div class="section">
  <div class="section-header-flex">
    <h3> Officers</h3>
    <button class="btn btn-secondary btn-small" onclick="alert('Officer editing coming soon!')">
      <i class="fas fa-edit"></i> Edit Officers
    </button>
  </div>
  <div class="officers-grid">
    <?php foreach ($current_officers as $officer): ?>
      <div class="officer-card">
        <img src="<?php echo htmlspecialchars($officer['img']); ?>" alt="<?php echo htmlspecialchars($officer['name']); ?>" class="officer-image">
        <div class="officer-name"><?php echo htmlspecialchars($officer['name']); ?></div>
        <div class="officer-position"><?php echo htmlspecialchars($officer['position']); ?></div>
        <div class="officer-actions">
          <button>Edit</button>
          <button>Remove</button>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- Save Changes Button -->

 </div>
                </div>
            </div>

        </section>
        
    </main>

    <div class="overlay" id="mobile-overlay"></div>

</div>

<script src="../JavaScript/OrgRep_db.js"></script>

<script>
  // Client-side handlers for main content buttons (hero, about, gallery, officers, save-all).
// I implemented functions for each button in the main content area only — I did NOT change or touch sidebar behavior.

// Exposed globally because HTML uses inline onclick for some buttons (toggleEditMode, cancelEdit, saveAbout)
(function () {
    // Helpers
    function el(selector, root = document) { return root.querySelector(selector); }
    function els(selector, root = document) { return Array.from((root || document).querySelectorAll(selector)); }

    // Preview hero logo when user selects file
    window.previewHeroLogo = function (evt) {
        const input = evt.target;
        if (!input || !input.files || !input.files[0]) return;
        const file = input.files[0];

        // Basic validation
        if (!file.type.startsWith('image/')) {
            alert('Please select an image file.');
            input.value = '';
            return;
        }

        const img = el('#heroLogo');
        if (!img) return;

        const objectUrl = URL.createObjectURL(file);
        img.src = objectUrl;

        // Revoke objectURL after image loads to free memory
        img.onload = () => {
            URL.revokeObjectURL(objectUrl);
        };
    };

    // Toggle edit mode for various sections
    window.toggleEditMode = function (mode) {
        if (mode === 'about') {
            const view = el('#aboutView');
            const edit = el('#aboutEdit');
            if (!view || !edit) return;
            const visible = getComputedStyle(edit).display !== 'none';
            if (visible) {
                // if currently shown, hide and show view
                edit.style.display = 'none';
                view.style.display = '';
            } else {
                edit.style.display = '';
                view.style.display = 'none';
                // focus textarea
                setTimeout(() => el('#aboutText')?.focus(), 50);
            }
            return;
        }

        if (mode === 'hero') {
            // create or toggle an inline hero edit form below the hero content
            const heroSec = el('.hero-section');
            if (!heroSec) return;
            let container = el('#heroEditContainer');
            if (container) {
                // toggle off
                container.remove();
                return;
            }

            // Build edit container
            container = document.createElement('div');
            container.id = 'heroEditContainer';
            container.style.marginTop = '14px';
            container.style.paddingTop = '12px';
            container.style.borderTop = '1px dashed #e9ecef';
            container.innerHTML = `
                <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
                  <div style="flex:1;min-width:200px;">
                    <label style="display:block;font-weight:600;margin-bottom:6px; color: black;">Organization Name</label>
                    <input id="heroNameInput" class="editable-field" type="text" value="${(el('#orgNameDisplay')?.textContent || '').trim()}">
                  </div>
                  <div style="min-width:140px;">
                    <label style="display:block;font-weight:600;margin-bottom:6px; color: black;">Acronym</label>
                    <input id="heroAcronymInput" class="editable-field" type="text" value="${(el('.hero-acronym')?.textContent || '').trim()}">
                  </div>
                  <div style="min-width:180px;">
                    <label style="display:block;font-weight:600;margin-bottom:6px; color: black;">Logo</label>
                    <div style="display:flex;gap:8px;align-items:center;">
                      <button type="button" class="btn btn-secondary btn-small" id="heroLogoPickBtn"><i class="fas fa-camera"></i> Choose</button>
                      <input type="file" id="heroLogoUploadInline" accept="image/*" style="display:none;">
                      <span id="heroLogoFilename" style="font-size:.85rem;color:#666"></span>
                    </div>
                  </div>
                </div>
                <div class="edit-actions" style="margin-top:12px;">
                  <button class="btn btn-secondary btn-small" id="heroCancelBtn">Cancel</button>
                  <button class="btn btn-primary btn-small" id="heroSaveBtn">Save</button>
                </div>
            `;
            heroSec.appendChild(container);

            // Wire up inline upload button
            const pickBtn = el('#heroLogoPickBtn', container);
            const fileInput = el('#heroLogoUploadInline', container);
            const filenameSpan = el('#heroLogoFilename', container);

            pickBtn?.addEventListener('click', () => fileInput.click());
            fileInput?.addEventListener('change', (e) => {
                if (!fileInput.files || !fileInput.files[0]) {
                    filenameSpan.textContent = '';
                    return;
                }
                const f = fileInput.files[0];
                filenameSpan.textContent = f.name;
                // show preview immediately
                const evtLike = { target: fileInput };
                window.previewHeroLogo(evtLike);
            });

            // cancel & save buttons
            el('#heroCancelBtn', container)?.addEventListener('click', () => {
                // revert preview by reloading page or removing edit container
                // We'll remove the hero edit container and optionally reload the original image if needed.
                container.remove();
            });

            el('#heroSaveBtn', container)?.addEventListener('click', () => {
                // Apply values to UI
                const newName = (el('#heroNameInput', container)?.value || '').trim();
                const newAcr = (el('#heroAcronymInput', container)?.value || '').trim();
                if (newName) el('#orgNameDisplay').textContent = newName;
                if (newAcr) el('.hero-acronym').textContent = newAcr;

                // TODO: Upload logo file to server if user selected one. For now we only preview locally.
                // You can implement an AJAX upload endpoint and send the file here.

                // Remove edit container
                container.remove();
                // Provide user feedback
                showTemporaryMessage('Organization info updated (local preview). Use "Save All Changes" to persist.');
            });
        }
    };

    // Cancel edit for about section (called inline from HTML)
    window.cancelEdit = function (mode) {
        if (mode === 'about') {
            const view = el('#aboutView');
            const edit = el('#aboutEdit');
            if (!view || !edit) return;
            // Reset textarea to current view content
            const p = view.querySelector('p');
            const text = p ? p.textContent : '';
            el('#aboutText').value = text;
            edit.style.display = 'none';
            view.style.display = '';
        }
    };

    // Save about content (called inline from HTML)
    window.saveAbout = function () {
        const textarea = el('#aboutText');
        const view = el('#aboutView');
        const edit = el('#aboutEdit');
        if (!textarea || !view || !edit) return;
        const newText = textarea.value.trim();
        // Update view
        view.innerHTML = `<p style="color: #666; line-height: 1.6; white-space: pre-wrap;">${escapeHtml(newText)}</p>`;
        // Hide edit
        edit.style.display = 'none';
        view.style.display = '';
        showTemporaryMessage('About updated (local preview). Use "Save All Changes" to persist.');
    };

    // Gallery upload handler (adds images to gallery UI)
    function handleGalleryUpload(evt) {
        const input = evt.target;
        if (!input || !input.files || input.files.length === 0) return;
        const gallery = el('.gallery');
        if (!gallery) return;

        Array.from(input.files).forEach((file) => {
            if (!file.type.startsWith('image/')) return;
            const objectUrl = URL.createObjectURL(file);

            const item = document.createElement('div');
            item.className = 'gallery-item';
            item.innerHTML = `
                <img src="${objectUrl}" alt="Gallery Image">
                <button class="delete-btn" title="Remove image"><i class="fas fa-trash-alt"></i></button>
            `;
            gallery.appendChild(item);

            const img = item.querySelector('img');
            img.onload = () => URL.revokeObjectURL(objectUrl);
        });

        // Reset input so same file can be selected again if needed
        input.value = '';
        showTemporaryMessage('Image(s) added to gallery (local preview). Use "Save All Changes" to persist.');
    }

    // Delete gallery image (event delegation handler)
    function deleteGalleryImage(evt) {
        const btn = evt.target.closest('.delete-btn');
        if (!btn) return;
        const item = btn.closest('.gallery-item');
        if (!item) return;
        if (!confirm('Remove this image from the gallery?')) return;
        item.remove();
    }

    // Officer actions (edit/remove) - event delegation inside officers-grid
    function handleOfficerActions(evt) {
        const btn = evt.target.closest('button');
        if (!btn) return;
        const card = btn.closest('.officer-card');
        if (!card) return;
        const nameEl = card.querySelector('.officer-name');
        const posEl = card.querySelector('.officer-position');

        const label = (btn.textContent || '').trim().toLowerCase();
        if (label === 'edit') {
            // quick inline prompts (lightweight)
            const newName = prompt('Edit officer name:', nameEl.textContent || '');
            if (newName === null) return; // cancelled
            const newPos = prompt('Edit officer position:', posEl.textContent || '');
            if (newPos === null) return;
            nameEl.textContent = newName.trim() || nameEl.textContent;
            posEl.textContent = newPos.trim() || posEl.textContent;
            showTemporaryMessage('Officer updated (local preview). Use "Save All Changes" to persist.');
        } else if (label === 'remove') {
            if (!confirm('Remove this officer?')) return;
            card.remove();
            showTemporaryMessage('Officer removed (local preview). Use "Save All Changes" to persist.');
        }
    }

    // Save All Changes - collects current state and (for now) logs it. Replace with AJAX to persist.
    function saveAllChangesHandler(evt) {
        // Gather data from UI
        const orgName = (el('#orgNameDisplay')?.textContent || '').trim();
        const orgAcr = (el('.hero-acronym')?.textContent || '').trim();
        const aboutText = (el('#aboutView')?.textContent || '') .trim();
        const galleryImgs = els('.gallery .gallery-item img').map(i => i.src);
        const officers = els('.officers-grid .officer-card').map(card => ({
            name: (card.querySelector('.officer-name')?.textContent || '').trim(),
            position: (card.querySelector('.officer-position')?.textContent || '').trim()
        }));

        const payload = {
            orgName, orgAcr, aboutText, galleryImgs, officers
        };

        // For now just log — replace with fetch to server endpoint to save.
        console.log('Save All payload:', payload);

        // Example: send to server (uncomment and adapt endpoint when ready)
        /*
        fetch('save_organization.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(payload)
        }).then(res => res.json()).then(data => {
            showTemporaryMessage('Saved successfully.');
        }).catch(err => {
            console.error(err);
            showTemporaryMessage('Error saving changes. Check console for details.');
        });
        */

        showTemporaryMessage('All changes prepared locally. Open network tab or implement server endpoint to persist.');
    }

    // Small UX helper to show a temporary message at top-right
    function showTemporaryMessage(msg, timeout = 2500) {
        let box = el('#tempMsgBox');
        if (!box) {
            box = document.createElement('div');
            box.id = 'tempMsgBox';
            box.style.position = 'fixed';
            box.style.top = '18px';
            box.style.right = '18px';
            box.style.background = 'rgba(26,26,26,0.9)';
            box.style.color = 'white';
            box.style.padding = '10px 14px';
            box.style.borderRadius = '8px';
            box.style.zIndex = 9999;
            box.style.boxShadow = '0 6px 24px rgba(0,0,0,0.2)';
            document.body.appendChild(box);
        }
        box.textContent = msg;
        box.style.opacity = '1';
        clearTimeout(box._t);
        box._t = setTimeout(() => {
            box.style.opacity = '0';
            // remove after fade
            setTimeout(() => box.remove(), 400);
        }, timeout);
    }

    // Very small escape function (for about content)
    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/[&<>"']/g, function (m) {
            return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]);
        });
    }

    // Attach top-level listeners on DOMContentLoaded
    document.addEventListener('DOMContentLoaded', function () {
        // wire up hero inline file input (the one in markup)
        el('#logoUploadHero')?.addEventListener('change', previewHeroLogo);

        // gallery upload
        el('#galleryUpload')?.addEventListener('change', handleGalleryUpload);

        // gallery delete (delegation)
        el('.gallery')?.addEventListener('click', function (e) {
            if (e.target.closest('.delete-btn')) deleteGalleryImage(e);
        });

        // officers grid actions (delegation)
        el('.officers-grid')?.addEventListener('click', handleOfficerActions);

        // Save All Changes button: find the specific button that visually says "Save All Changes"
        const saveAllBtn = els('button.btn.btn-primary').find(b => (b.textContent || '').includes('Save All Changes'));
        if (saveAllBtn) {
            saveAllBtn.addEventListener('click', saveAllChangesHandler);
        } else {
            // fallback: the last primary in the document
            const allPrimary = els('button.btn.btn-primary');
            if (allPrimary.length) {
                allPrimary[allPrimary.length - 1].addEventListener('click', saveAllChangesHandler);
            }
        }

        // Ensure the about textarea & view exist; if inline 'Edit' used, their inline onclick uses our functions already.
    });

})();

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

</body>
</html>