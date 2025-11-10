<?php
// organization_details.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

$login_page_path = 'http://localhost/FinalProject1/PHP/login.php';

if (isset($_GET['logout'])) {
    session_regenerate_id(true);
    session_unset();
    session_destroy();
    header("Location: " . $login_page_path);
    exit();
}

$allowed_roles = ['student', 'org_rep', 'admin'];
$user_id = $_SESSION['user_id'] ?? null;
$role = $_SESSION['role'] ?? null;
$userName = $_SESSION['fullname'] ?? 'Architecture Student';

if (empty($user_id) || empty($role) || !in_array($role, $allowed_roles)) {
    session_unset();
    session_destroy();
    header("Location: " . $login_page_path);
    exit();
}

// Mock data
$organizations = [
    1 => [
        'id' => 1,
        'name' => 'Architectural Students\' Association of the Philippines - TIP Manila',
        'acronym' => 'ASAPHIL',
        'logo_path' => '../Images/ASPHIL.jpg',
        'description' => '
Embark on an unimaginable adventure with us, the Architectural Students Association of the Philippines, Incorporated - Technological Institute of the Philippines Manila (ASAPhil, Inc. - TIPM) Chapter, towards boundless exploration, and limitless possibilities, as Isagani leads our way to a world where imagination and unforeseen grounds of architecture coalesced.
 Fan the flames of curiosity and venture an adventure like no other!
',
        'members_count' => 0,
        'upcoming_events' => 1,
        'president' => 'Juan Dela Cruz',
        'vice_president' => 'Maria Santos',
        'founded' => '2014',
        'contact_email' => 'asaphiltipmanila@gmail.com',
        'contact_phone' => '0908 211 7835',
        'images' => ['../Images/Image1.jpg', '../Images/Image2.jpg', '../Images/Image3.jpg' ]
    ],
    2 => [
        'id' => 2,
        'name' => 'UAPSA TIP - Manila',
        'acronym' => 'UAPSA',
        'logo_path' => '../Images/UAPSA.jpg',
        'description' => 'The United Architects of the Philippines Student Auxiliary also known as UAPSA is a recognized student organization under the United Architects of the Philippines (UAP) whose aim is to gear up Architecture Students towards professionalism, camaderie, and selfless service.',
        'members_count' => 0,
        'upcoming_events' => 0,
        'president' => 'Carlos Rodriguez',
        'vice_president' => 'Anna Gonzales',
        'founded' => '2013',
        'contact_email' => 'tipmanilauapsa@gmail.com',
        'contact_phone' => '(02) 8555-0001',
        'images' => ['../Images/Image4.jpg', '../Images/Image5.jpg', '../Images/Image6.jpg' ]
    ]
];


$upcoming_events_mock = [
    1 => [
        ['title' => 'ARCHINEXT 2026', 'date' => '2026-1-1', 'desc' => 'The ARCHINEXT competition is back, searching for the next generation of innovators. This isnt just a contest, its your chance to build, create, and make your mark! 
', 'img' => '../Images/Archinext.jpg'],
    ]

];

$past_events_mock = [
    1 => [
        ['title' => 'ArkiFeud', 'date' => '2024-11-26', 'desc' => '𝐂𝐦𝐨𝐧 𝐀𝐫𝐤𝐢𝐝𝐬, 𝐋𝐞𝐭𝐬 𝐠𝐞𝐭 𝐠𝐮𝐞𝐬𝐬𝐢𝐧𝐠!
Gather your teammates and get ready to bring the heat as we take the fun to a whole new level!, 𝗔𝗦𝗔𝗣𝗛𝗜𝗟-𝗧𝗜𝗣 introduces 𝗔𝗿𝗸𝗶𝗙𝗲𝘂𝗱. This isnt just a game – its a battle of wits, teamwork, and quick thinking.
', 'img' => '../Images/ArkiFeud.jpg'],
        ['title' => 'Liwayway', 'date' => '2024-11-26', 'desc' => 'Rising above the challenge of designing spaces, 𝗔𝗦𝗔𝗣𝗛𝗜𝗟-𝗧𝗜𝗣 introduces a typhoon-resilient housing design competition entitled 𝗟𝗜𝗪𝗔𝗬𝗪𝗔𝗬: 𝗖𝗿𝗮𝗳𝘁𝗶𝗻𝗴 𝗩𝗶𝘀𝗶𝗼𝗻𝘀 𝗧𝗵𝗿𝗼𝘂𝗴𝗵 𝗚𝗿𝗲𝗮𝘁𝗲𝗿 𝗛𝗲𝗶𝗴𝗵𝘁𝘀.  Join us as a celebration for 𝗔𝗥𝗘𝗫 & 𝗡𝗔𝗪 𝟮𝟬𝟮𝟰, in reimagining the role of architecture in disaster preparedness and recovery.
', 'img' => '../Images/Liwayway.jpg'],
    ],
    2 => [
        ['title' => 'Verdantia', 'date' => '2025-03-25', 'desc' => '𝙒𝙚𝙡𝙘𝙤𝙢𝙚 𝙩𝙤 𝙑𝙚𝙧𝙙𝙖𝙣𝙩𝙞𝙖, 𝙩𝙝𝙚 𝙨𝙚𝙢𝙞𝙣𝙖𝙧 𝙬𝙝𝙚𝙧𝙚 𝙬𝙝𝙚𝙧𝙚 𝙞𝙣𝙣𝙤𝙫𝙖𝙩𝙞𝙫𝙚 𝙢𝙞𝙣𝙙𝙨 𝙘𝙤𝙢𝙚 𝙩𝙤𝙜𝙚𝙩𝙝𝙚𝙧 𝙩𝙤 𝙩𝙪𝙧𝙣 𝙩𝙝𝙖𝙩 𝙫𝙞𝙨𝙞𝙤𝙣 𝙞𝙣𝙩𝙤 𝙧𝙚𝙖𝙡𝙞𝙩𝙮!', 'img' => '../Images/Verdantia.jpg'],
        ['title' => 'NAW', 'date' => '2024-11-27', 'desc' => 'In this weeks 𝙘𝙚𝙡𝙚𝙗𝙧𝙖𝙩𝙞𝙤𝙣 𝙤𝙛 𝘼𝙍𝙀𝙓, we are formally inviting you to 𝙖𝙩𝙩𝙚𝙣𝙙 𝙩𝙝𝙚 𝙨𝙚𝙢𝙞𝙣𝙖𝙧 𝙞𝙣 𝙘𝙚𝙡𝙚𝙗𝙧𝙖𝙩𝙞𝙤𝙣 𝙤𝙛 𝙩𝙝𝙚 𝙉𝙖𝙩𝙞𝙤𝙣𝙖𝙡 𝘼𝙧𝙘𝙝𝙞𝙩𝙚𝙘𝙩𝙪𝙧𝙚 𝙒𝙚𝙚𝙠 with the theme: "𝑺𝒊𝒏𝒂𝒈 𝒏𝒈 𝑩𝒂𝒉𝒂𝒈𝒉𝒂𝒓𝒊: 𝑭𝒐𝒔𝒕𝒆𝒓𝒊𝒏𝒈 𝑻𝒉𝒆 𝑵𝒂𝒕𝒊𝒐𝒏-𝑩𝒖𝒊𝒍𝒅𝒊𝒏𝒈, 𝑯𝒐𝒑𝒆, 𝒂𝒏𝒅 𝑰𝒏𝒄𝒍𝒖𝒔𝒊𝒗𝒊𝒕𝒚 𝑻𝒉𝒓𝒐𝒖𝒈𝒉 𝑨𝒓𝒄𝒉𝒊𝒕𝒆𝒄𝒕𝒖𝒓𝒆 "', 'img' => '../Images/NAW.jpg'],
    ]
    
];

$officers_mock = [
    1 => [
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
    ],
     2 => [
        ['name' => 'Kristian Cabral', 'position' => 'Chapter President', 'img' => '../Images/UAPSA2.jpg'],
        ['name' => 'Ricja Alicia Dela Cruz', 'position' => 'Vice President For Planning and Development', 'img' => '../Images/UAPSA3.jpg'],
        ['name' => 'John Christian Miranda', 'position' => 'Vice President For Operations', 'img' => '../Images/UAPSA4.jpg'],
        ['name' => 'Vincent Nino Rull', 'position' => 'Secretary', 'img' => '../Images/UAPSA5.jpg'],
        ['name' => 'Hanne Broqueza', 'position' => 'Treasurer', 'img' => '../Images/UAPSA6.jpg'],
        ['name' => 'Kimberly Tayson', 'position' => 'Auditor', 'img' => '../Images/UAPSA7.jpg'],
        ['name' => 'Francis Andrei Gison', 'position' => 'Creative Director', 'img' => '../Images/UAPSA8.jpg'],
        ['name' => 'Dwight Ivan Mallillin ', 'position' => 'Creative Director', 'img' => '../Images/UAPSA9.jpg'],
        ['name' => 'Erika Shane Aoalin', 'position' => 'Creative Staff', 'img' => '../Images/UAPSA10.jpg'],
        ['name' => 'Jello Mae Abad', 'position' => 'Creative Staff', 'img' => '../Images/UAPSA11.jpg'],
        ['name' => 'Louise Jamilla Sy', 'position' => 'Creative Staff', 'img' => '../Images/UAPSA13.jpg'],
        ['name' => 'Fatima Paula de Torres', 'position' => 'Creative Staff', 'img' => '../Images/UAPSA14.jpg'],
        ['name' => 'Elisha Chloe Valera', 'position' => 'Photo Documentation', 'img' => '../Images/UAPSA15.jpg'],
        ['name' => 'Krizzchelle Dewdeah Agapolo', 'position' => 'Photo Documentation', 'img' => '../Images/UAPSA16.jpg'],
        ['name' => 'Ashiel Zai Valdecantos', 'position' => 'Photo Documentation', 'img' => '../Images/UAPSA17.jpg'],
    ],
];

$org_id_raw = $_GET['id'] ?? 1;
$org_id = is_numeric($org_id_raw) ? (int)$org_id_raw : 1;

if (!isset($organizations[$org_id])) {
    header("Location: organizations.php");
    exit();
}

$current_org = $organizations[$org_id];
$current_upcoming_events = $upcoming_events_mock[$org_id] ?? [];
$current_past_events = $past_events_mock[$org_id] ?? [];
$current_officers = $officers_mock[$org_id] ?? [];

$userAvatarText = strtoupper(substr($userName, 0, 1));
$pageTitle = $current_org['acronym'] . ' - Organization Details';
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

        body {
            background: var(--bg);
            color: var(--text-dark);
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header */
        .org-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 20px 0;
            box-shadow: var(--shadow);
            margin-bottom: 40px;
        }

        .org-header .container {
            display: flex;
            align-items: center;
            gap: 20px;
        }

    .back-btn {
      background: white;
      color: #a43825;
      border: 2px solid #a43825;
      border-radius: 8px;
      padding: 10px 20px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s;
    }

    .back-btn:hover {
      background: #a43825;
      color: white;
    }


        .org-header h1 {
            font-size: 1.8rem;
            font-weight: 700;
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
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 24px;
            padding-top: 24px;
            border-top: 1px solid var(--border);
        }

        .stat {
            text-align: center;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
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
        }

        .gallery-item:hover {
            transform: scale(1.05);
        }

        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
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

        .contact-item a {
            color: var(--primary);
            text-decoration: none;
        }

        .contact-item a:hover {
            text-decoration: underline;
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

        .officers-grid::-webkit-scrollbar-thumb:hover {
            background: #888;
        }

        .officer-card {
            text-align: center;
            padding: 16px;
            background: #f9f9f9;
            border-radius: 8px;
            transition: all 0.3s;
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

        /* Action Buttons */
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
            transform: translateY(-2px);
        }

       /* MODAL OVERLAY */
.modal {
  position: fixed;
  inset: 0; /* shorthand for top, right, bottom, left: 0 */
  display: none;
  justify-content: center;
  align-items: center;
  background: rgba(0, 0, 0, 0.45);
  backdrop-filter: blur(4px); /* adds nice glassy blur effect */
  z-index: 1000;
  animation: fadeIn 0.3s ease;
  padding: 1rem;
}

.modal.active {
  display: flex;
}

/* MODAL BOX */
.modal-content {
  background: var(--card-bg, #fff);
  border-radius: 25px;
  width: 100%;
  max-width: 1000px;
  box-shadow: 0 8px 30px rgba(0, 0, 0, 0.25);
  overflow: hidden;
  animation: popUp 0.3s ease;
  transform-origin: center;
  display: flex;
  flex-direction: column;
}

/* HEADER */
.modal-header {
  background: linear-gradient(135deg, var(--primary, #007bff), var(--primary-dark, #0056b3));
  color: #fff;
  padding: 1.25rem 1.5rem;
  display: flex;
  justify-content: space-between;
  align-items: center;
  border-radius: 10px;
}

.modal-header h2 {
  font-size: 1.25rem;
  font-weight: 700;
  margin: 0;
}

.modal-close {
  background: rgba(255, 255, 255, 0.2);
  border: none;
  color: white;
  font-size: 1.25rem;
  cursor: pointer;
  border-radius: 50%;
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s ease;
}

.modal-close:hover {
  background: rgba(255, 255, 255, 0.35);
  transform: rotate(90deg);
}

/* BODY */
.modal-body {
  padding: 2rem 3rem; /* mas balanced spacing for wider modal */
  overflow-y: auto;
  max-height: 75vh;
  color: var(--text-color, #333);
  text-align: left; /* keep text readable (default) */
  line-height: 1.6; /* better spacing between lines */
}


/* ANIMATIONS */
@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

@keyframes popUp {
  from {
    opacity: 0;
    transform: scale(0.95);
  }
  to {
    opacity: 1;
    transform: scale(1);
  }
}


        .org-info {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
            padding: 12px;
            background: var(--bg);
            border-radius: 8px;
        }

        .org-info img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            border: 3px solid var(--primary);
            object-fit: cover;
            flex-shrink: 0;
        }

        .org-info-text h3 {
            color: var(--text-dark);
            font-size: 1rem;
            margin-bottom: 2px;
        }

        .org-info-text p {
            color: var(--text-muted);
            font-size: 0.8rem;
            line-height: 1.3;
        }

        .form-group {
            margin-bottom: 14px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            color: var(--text-dark);
            font-size: 0.9rem;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-family: inherit;
            font-size: 0.9rem;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(164, 56, 37, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .checkbox-group {
            margin: 14px 0;
            padding: 12px;
            background: var(--bg);
            border-radius: 8px;
        }

        .checkbox-group p {
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-dark);
            font-size: 0.9rem;
        }

        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
        }

        .checkbox-item input[type="checkbox"] {
            width: 16px;
            height: 16px;
            cursor: pointer;
        }

        .checkbox-item label {
            margin: 0;
            cursor: pointer;
            font-weight: 400;
            font-size: 0.85rem;
        }

        .modal-footer {
            padding: 20px 30px;
            border-top: 1px solid var(--border);
            display: flex;
            gap: 12px;
            justify-content: flex-end;
        }

        .btn-cancel {
            background: var(--border);
            color: var(--text-dark);
        }

        .btn-cancel:hover {
            background: #d9dcdf;
        }

        .btn-submit {
            background: var(--primary);
            color: white;
        }

        .btn-submit:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        /* Success Modal */
        .success-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1001;
            align-items: center;
            justify-content: center;
        }

        .success-modal.active {
            display: flex;
        }

        .success-content {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 40px;
            text-align: center;
            max-width: 400px;
            box-shadow: var(--shadow-lg);
            animation: slideUp 0.3s ease;
        }

        .success-icon {
            width: 70px;
            height: 70px;
            background: var(--success);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            font-size: 2rem;
        }

        .success-content h3 {
            color: var(--text-dark);
            margin-bottom: 12px;
            font-size: 1.4rem;
        }

        .success-content p {
            color: var(--text-muted);
            margin-bottom: 24px;
            line-height: 1.6;
        }

        .success-content .btn {
            width: 100%;
            margin: 0;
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

            .hero-actions {
                flex-direction: column;
                width: 100%;
            }

            .hero-actions .btn {
                width: 100%;
                justify-content: center;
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

            .modal-footer {
                flex-direction: column;
            }

            .modal-footer .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>

<header class="org-header">
    <div class="container">
        <button class="back-btn" onclick="window.location.href='organizations.php'">
            <i class="fas fa-arrow-left"></i> Back
        </button>
        <h1><?php echo htmlspecialchars($current_org['acronym']); ?> Details</h1>
    </div>
</header>

<div class="container">
    <!-- Hero Section -->
    <div class="hero-section">
        <img src="<?php echo htmlspecialchars($current_org['logo_path']); ?>" alt="<?php echo htmlspecialchars($current_org['acronym']); ?>" class="hero-logo" onerror="this.src='https://placehold.co/180x180/a43825/white?text=<?php echo htmlspecialchars($current_org['acronym']); ?>'">
        
        <div class="hero-content">
            <h2><?php echo htmlspecialchars($current_org['name']); ?></h2>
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
                <button class="btn btn-primary" onclick="openJoinModal()">
                    <i class="fas fa-user-plus"></i> Join Organization
                </button>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-grid">
        <div>
            <!-- About -->
            <div class="section">
                <h3><i class="fas fa-info-circle"></i> About</h3>
                <p class="about-text"><?php echo htmlspecialchars($current_org['description']); ?></p>
            </div>

            <!-- Upcoming Events -->
            <div class="section">
                <h3><i class="fas fa-calendar-check"></i> Upcoming Events</h3>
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
                    <h3><i class="fas fa-history"></i> Past Events</h3>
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

            <!-- Gallery -->
            <?php if (!empty($current_org['images'])): ?>
                <div class="section">
                    <h3><i class="fas fa-images"></i> Gallery</h3>
                    <div class="gallery">
                        <?php foreach ($current_org['images'] as $image): ?>
                            <div class="gallery-item">
                                <img src="<?php echo htmlspecialchars($image); ?>" alt="Gallery" onerror="this.src='https://placehold.co/300x300/a43825/white?text=Image'">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Sidebar -->
        <div>
            <!-- Contact Info -->
            <div class="sidebar-card">
                <h4><i class="fas fa-address-card"></i> Contact</h4>
                <div class="contact-info">
                    <div class="contact-item">
                        <i class="fas fa-envelope"></i>
                        <a href="mailto:<?php echo htmlspecialchars($current_org['contact_email']); ?>"><?php echo htmlspecialchars($current_org['contact_email']); ?></a>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-phone"></i>
                        <span><?php echo htmlspecialchars($current_org['contact_phone']); ?></span>
                    </div>
                    <?php if (isset($current_org['room'])): ?>
                        <div class="contact-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <span><?php echo htmlspecialchars($current_org['room']); ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Officers -->
            <div class="sidebar-card">
                <h4><i class="fas fa-users"></i> Officers</h4>
                <div class="officers-grid">
                    <?php if (!empty($current_officers)): ?>
                        <?php foreach ($current_officers as $officer): ?>
                            <div class="officer-card">
                                <img src="<?php echo htmlspecialchars($officer['img']); ?>" alt="<?php echo htmlspecialchars($officer['name']); ?>" class="officer-image" onerror="this.src='https://placehold.co/80x80/a43825/white?text=<?php echo substr(htmlspecialchars($officer['name']), 0, 1); ?>'">
                                <div class="officer-name"><?php echo htmlspecialchars($officer['name']); ?></div>
                                <div class="officer-position"><?php echo htmlspecialchars($officer['position']); ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Join Organization Modal -->
    <div class="modal" id="joinModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Join Organization</h2>
                <button class="modal-close" onclick="closeJoinModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="modal-body">
                <!-- Organization Info -->
                <div class="org-info">
                    <img src="<?php echo htmlspecialchars($current_org['logo_path']); ?>" alt="<?php echo htmlspecialchars($current_org['acronym']); ?>" onerror="this.src='https://placehold.co/70x70/a43825/white?text=<?php echo htmlspecialchars($current_org['acronym']); ?>'">
                    <div class="org-info-text">
                        <h3><?php echo htmlspecialchars($current_org['acronym']); ?></h3>
                        <p><?php echo htmlspecialchars($current_org['name']); ?></p>
                    </div>
                </div>

                <!-- Form -->
                <form id="joinForm">
                    <div class="form-group">
                        <label for="fullname">Full Name</label>
                        <input type="text" id="fullname" placeholder="Enter your full name" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" placeholder="Enter your email" required>
                    </div>

                    <div class="form-group">
                        <label for="year">Year Level</label>
                        <select id="year" required>
                            <option value="">Select year level</option>
                            <option value="1st">1st Year</option>
                            <option value="2nd">2nd Year</option>
                            <option value="3rd">3rd Year</option>
                            <option value="4th">4th Year</option>
                            <option value="5th">5th Year</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="reason">Why do you want to join?</label>
                        <textarea id="reason" placeholder="Tell us why you're interested in joining this organization..." required></textarea>
                    </div>

                    <div class="checkbox-group">
                        <p>I agree to:</p>
                        <div class="checkbox-item">
                            <input type="checkbox" id="terms" required>
                            <label for="terms">Organization rules and code of conduct</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" id="updates">
                            <label for="updates">Receive organization announcements and updates</label>
                        </div>
                    </div>
                </form>
            </div>

            <div class="modal-footer">
                <button class="btn btn-cancel" onclick="closeJoinModal()">Cancel</button>
                <button class="btn btn-submit" onclick="submitJoinForm()">
                    <i class="fas fa-check"></i> Send Request
                </button>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div class="success-modal" id="successModal">
        <div class="success-content">
            <div class="success-icon">
                <i class="fas fa-check"></i>
            </div>
            <h3>Request Sent!</h3>
            <p>Your join request has been successfully sent to <?php echo htmlspecialchars($current_org['acronym']); ?>. You'll receive a notification once the organization reviews your application.</p>
            <button class="btn btn-primary" onclick="closeSuccessModal()">Back to Organization</button>
        </div>
    </div>

</div>

<script>
function openJoinModal() {
    document.getElementById('joinModal').classList.add('active');
}

function closeJoinModal() {
    document.getElementById('joinModal').classList.remove('active');
}

function submitJoinForm() {
    const fullname = document.getElementById('fullname').value;
    const email = document.getElementById('email').value;
    const year = document.getElementById('year').value;
    const reason = document.getElementById('reason').value;
    const terms = document.getElementById('terms').checked;

    if (!fullname || !email || !year || !reason || !terms) {
        alert('Please fill in all required fields and agree to the terms.');
        return;
    }

    closeJoinModal();
    showSuccessModal();
    document.getElementById('joinForm').reset();
}

function showSuccessModal() {
    document.getElementById('successModal').classList.add('active');
}

function closeSuccessModal() {
    document.getElementById('successModal').classList.remove('active');
}

document.getElementById('joinModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeJoinModal();
    }
});

document.getElementById('successModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeSuccessModal();
    }
});
</script>

</body>
</html>