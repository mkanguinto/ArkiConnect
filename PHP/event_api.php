<?php
session_start();
header('Content-Type: application/json');

require_once 'email_config.php';

$conn = new mysqli('localhost', 'root', '', 'user_db');

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}

$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? '';

// ===== GET CALENDAR EVENTS =====
if ($action === 'get_calendar_events') {
    $year = (int)($_GET['year'] ?? date('Y'));
    $month = (int)($_GET['month'] ?? date('m'));
    
    $query = "SELECT 
        id,
        title,
        description,
        event_date as date,
        event_time as time,
        location
    FROM events
    WHERE status IN ('approved', 'upcoming') 
    AND YEAR(event_date) = ?
    AND MONTH(event_date) = ?
    ORDER BY event_date ASC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $year, $month);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $events = [];
    while ($row = $result->fetch_assoc()) {
        $date = $row['date'];
        if (!isset($events[$date])) {
            $events[$date] = [];
        }
        $events[$date][] = [
            'id' => $row['id'],
            'title' => $row['title'],
            'description' => $row['description'],
            'date' => $row['date'],
            'time' => $row['time'],
            'location' => $row['location']
        ];
    }
    
    echo json_encode(['success' => true, 'events' => $events]);
    exit;
}

// ===== GET UPCOMING EVENTS =====
if ($action === 'get_events') {
    $query = "SELECT 
        e.id,
        e.title,
        e.description,
        e.event_date as date,
        e.event_time,
        e.location,
        e.organizer as hostOrg,
        e.registrants,
        CASE WHEN er.user_id = ? THEN 1 ELSE 0 END as registered
    FROM events e
    LEFT JOIN event_registrations er ON e.id = er.event_id AND er.user_id = ?
    WHERE e.status IN ('approved', 'upcoming') 
    AND e.event_date >= CURDATE()
    ORDER BY e.event_date ASC
    LIMIT 10";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $events = [];
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
    
    echo json_encode(['success' => true, 'events' => $events]);
    exit;
}

// ===== REGISTER FOR EVENT =====
if ($action === 'register') {
    $data = json_decode(file_get_contents('php://input'), true);
    $event_id = (int)($data['event_id'] ?? 0);
    
    if (!$event_id) {
        echo json_encode(['success' => false, 'error' => 'Invalid event ID']);
        exit;
    }

    // Check if already registered
    $checkQuery = "SELECT id FROM event_registrations WHERE event_id = ? AND user_id = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param("ii", $event_id, $user_id);
    $checkStmt->execute();
    
    if ($checkStmt->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'error' => 'Already registered for this event']);
        exit;
    }

    // Get event and user details
    $eventQuery = "SELECT e.id, e.title, e.event_date, e.event_time, e.location, e.organizer, u.email, u.fullname 
                   FROM events e, users u 
                   WHERE e.id = ? AND u.id = ?";
    $eventStmt = $conn->prepare($eventQuery);
    $eventStmt->bind_param("ii", $event_id, $user_id);
    $eventStmt->execute();
    $eventResult = $eventStmt->get_result();
    
    if ($eventResult->num_rows === 0) {
        echo json_encode(['success' => false, 'error' => 'Event not found']);
        exit;
    }

    $eventData = $eventResult->fetch_assoc();

    // Register user
    $registerQuery = "INSERT INTO event_registrations (event_id, user_id, status) VALUES (?, ?, 'confirmed')";
    $registerStmt = $conn->prepare($registerQuery);
    $registerStmt->bind_param("ii", $event_id, $user_id);
    
    if ($registerStmt->execute()) {
        // Update registrants count
        $updateQuery = "UPDATE events SET registrants = registrants + 1 WHERE id = ?";
        $updateStmt = $conn->prepare($updateQuery);
        $updateStmt->bind_param("i", $event_id);
        $updateStmt->execute();

        // Send confirmation email
        $emailSent = sendRegistrationEmail(
            $eventData['email'], 
            $eventData['fullname'], 
            $eventData['title'],
            $eventData['event_date'],
            $eventData['event_time'],
            $eventData['location'],
            $eventData['organizer']
        );

        // Create notification for org rep
        $notifQuery = "INSERT INTO notifications (event_id, user_id, recipient_id, notification_type, message) 
                       VALUES (?, ?, ?, 'registration', ?)";
        $notifMessage = $eventData['fullname'] . " registered for " . $eventData['title'];
        
        // Get the event creator (org rep) ID
        $creatorQuery = "SELECT created_by FROM events WHERE id = ?";
        $creatorStmt = $conn->prepare($creatorQuery);
        $creatorStmt->bind_param("i", $event_id);
        $creatorStmt->execute();
        $creatorResult = $creatorStmt->get_result();
        $creatorData = $creatorResult->fetch_assoc();
        $recipient_id = $creatorData['created_by'] ?? 0;
        
        $notifStmt = $conn->prepare($notifQuery);
        $notifStmt->bind_param("iiis", $event_id, $user_id, $recipient_id, $notifMessage);
        $notifStmt->execute();

        echo json_encode([
            'success' => true, 
            'message' => 'Registration successful',
            'email_sent' => $emailSent
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Registration failed']);
    }
    exit;
}

// ===== GET NOTIFICATIONS FOR ORG REP ===== 
if ($action === 'get_org_notifications') {
    $query = "SELECT 
        n.id,
        n.event_id,
        n.user_id,
        n.notification_type,
        n.message,
        n.created_at,
        n.is_read,
        e.title as event_title,
        e.status as event_status,
        u.fullname as user_name
    FROM notifications n
    LEFT JOIN events e ON n.event_id = e.id
    LEFT JOIN users u ON n.user_id = u.id
    WHERE 
        (n.recipient_id = ? AND n.recipient_id != 0) 
        OR 
        (e.created_by = ? AND n.notification_type = 'event_approved')
    ORDER BY n.created_at DESC
    LIMIT 20";
    
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Prepare failed: ' . $conn->error]);
        exit;
    }
    
    $stmt->bind_param("ii", $user_id, $user_id);
    
    if (!$stmt->execute()) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Execute failed: ' . $stmt->error]);
        exit;
    }
    
    $result = $stmt->get_result();
    
    $notifications = [];
    while ($row = $result->fetch_assoc()) {
        $notifications[] = [
            'id' => (int)$row['id'],
            'type' => $row['notification_type'] ?? 'event_update',
            'message' => $row['message'] ?? 'Event notification',
            'timestamp' => $row['created_at'],
            'isRead' => (bool)$row['is_read'],
            'eventTitle' => $row['event_title'] ?? 'Event',
            'eventStatus' => $row['event_status'] ?? 'unknown',
            'userName' => $row['user_name'] ?? ''
        ];
    }
    
    $stmt->close();
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'count' => count($notifications),
        'notifications' => $notifications
    ]);
    exit;
}

// ===== GET NOTIFICATIONS =====
if ($action === 'get_notifications') {
    $query = "SELECT id, notification_type, message, created_at 
              FROM notifications 
              WHERE recipient_id = ? OR user_id = ?
              ORDER BY created_at DESC 
              LIMIT 10";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $notifications = [];
    while ($row = $result->fetch_assoc()) {
        $notifications[] = $row;
    }
    
    echo json_encode(['success' => true, 'notifications' => $notifications]);
    exit;
}

// ===== MARK NOTIFICATION AS READ =====
if ($action === 'mark_notification_read') {
    $data = json_decode(file_get_contents('php://input'), true);
    $notif_id = $data['notification_id'] ?? null;
    
    if ($notif_id) {
        $query = "UPDATE notifications SET is_read = 1 WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $notif_id);
        $stmt->execute();
    }
    
    echo json_encode(['success' => true]);
    exit;
}

// ===== GET REGISTERED EVENTS =====
if ($action === 'get_registered_events') {
    $query = "SELECT 
        e.id,
        e.title,
        e.event_date as date,
        e.organizer
    FROM events e
    INNER JOIN event_registrations er ON e.id = er.event_id
    WHERE er.user_id = ? AND e.event_date >= CURDATE()
    ORDER BY e.event_date ASC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $events = [];
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
    
    echo json_encode(['success' => true, 'events' => $events]);
    exit;
}

// ===== GET ATTENDED EVENTS =====
if ($action === 'get_attended_events') {
    $query = "SELECT 
        e.id,
        e.title,
        e.event_date as date,
        e.organizer
    FROM events e
    INNER JOIN event_registrations er ON e.id = er.event_id
    WHERE er.user_id = ? AND er.status = 'attended' AND e.event_date < CURDATE()
    ORDER BY e.event_date DESC
    LIMIT 5";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $events = [];
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
    
    echo json_encode(['success' => true, 'events' => $events]);
    exit;
}

// ===== SEND REGISTRATION EMAIL =====
function sendRegistrationEmail($email, $fullname, $eventTitle, $eventDate, $eventTime, $location, $organizer) {
    $subject = "Registration Confirmed - " . $eventTitle;
    
    $formattedDate = date('F j, Y', strtotime($eventDate));
    $formattedTime = $eventTime ? date('g:i A', strtotime($eventTime)) : 'TBA';
    
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #A43825 0%, #8b2f1f 100%); color: white; padding: 30px; border-radius: 8px 8px 0 0; text-align: center; }
            .header h1 { margin: 0; font-size: 24px; }
            .content { background: #f9f9f9; padding: 30px; border: 1px solid #e0e0e0; }
            .footer { background: #333; color: white; padding: 15px; text-align: center; border-radius: 0 0 8px 8px; font-size: 12px; }
            .button { background: #A43825; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 15px 0; }
            .info-box { background: white; padding: 20px; margin: 15px 0; border-left: 4px solid #A43825; border-radius: 4px; }
            .info-item { margin: 10px 0; }
            .info-label { font-weight: bold; color: #A43825; }
        </style>
    </head>
    <body>
        <div class=\"container\">
            <div class=\"header\">
                <h1>✓ Registration Confirmed!</h1>
            </div>
            <div class=\"content\">
                <p>Hi <strong>" . htmlspecialchars($fullname) . "</strong>,</p>
                
                <p>Great news! Your registration has been confirmed. We're excited to have you join us!</p>
                
                <div class=\"info-box\">
                    <h3 style=\"margin-top: 0; color: #A43825;\">📅 Event Details</h3>
                    
                    <div class=\"info-item\">
                        <span class=\"info-label\">Event:</span> " . htmlspecialchars($eventTitle) . "
                    </div>
                    
                    <div class=\"info-item\">
                        <span class=\"info-label\">Date:</span> " . $formattedDate . "
                    </div>
                    
                    <div class=\"info-item\">
                        <span class=\"info-label\">Time:</span> " . $formattedTime . "
                    </div>
                    
                    <div class=\"info-item\">
                        <span class=\"info-label\">Location:</span> " . htmlspecialchars($location) . "
                    </div>
                    
                    <div class=\"info-item\">
                        <span class=\"info-label\">Organized by:</span> " . htmlspecialchars($organizer) . "
                    </div>
                </div>
                
                <p style=\"background: #fff3b0; padding: 15px; border-radius: 5px; margin: 20px 0;\">
                    <strong>📌 Important:</strong> Please save this email for your records. You may need to present confirmation of registration at the event.
                </p>
                
                <p>You can view and manage all your registered events in your dashboard:</p>
                
                <center>
                    <a href=\"http://localhost/ArkiConnect/PHP/registered_events.php\" class=\"button\" style=\"color: white;\">View My Events</a>
                </center>
                
                <p style=\"margin-top: 30px;\">If you have any questions or need to cancel your registration, please contact the event organizers directly.</p>
                
                <p>See you at the event!</p>
                
                <p style=\"margin-top: 30px;\">Best regards,<br>
                <strong>Arki Connect Team</strong></p>
            </div>
            <div class=\"footer\">
                <p>&copy; 2025 Arki Connect. All rights reserved.</p>
                <p style=\"margin-top: 10px; font-size: 11px;\">TIP Manila Architecture Community Platform</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Use PHPMailer from email_config.php
    return sendEmail($email, $subject, $message);
}

$conn->close();
?>