<?php
session_start();
header('Content-Type: application/json');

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

// GET CALENDAR EVENTS
if ($action === 'get_calendar_events') {
    $year = $_GET['year'] ?? date('Y');
    $month = $_GET['month'] ?? date('m');
    
    // Get first and last day of the month
    $startDate = "$year-$month-01";
    $endDate = date('Y-m-t', strtotime($startDate));
    
    // Get all approved/upcoming events for the month
    $query = "SELECT 
        e.id,
        e.title,
        e.description,
        e.event_date,
        e.event_time,
        e.location,
        e.organizer,
        CASE WHEN er.user_id IS NOT NULL THEN 1 ELSE 0 END as is_registered
    FROM events e
    LEFT JOIN event_registrations er ON e.id = er.event_id AND er.user_id = ?
    WHERE e.event_date BETWEEN ? AND ?
    AND e.status IN ('approved', 'upcoming', 'ongoing')
    ORDER BY e.event_date ASC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iss", $user_id, $startDate, $endDate);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $events = [];
    while ($row = $result->fetch_assoc()) {
        $date = $row['event_date'];
        if (!isset($events[$date])) {
            $events[$date] = [];
        }
        $events[$date][] = $row;
    }
    
    echo json_encode(['success' => true, 'events' => $events]);
    exit;
}

$conn->close();