<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

include 'db_connect.php';
session_start();

// Check if user is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit;
}

$action = $_GET['action'] ?? '';

if ($action === 'approve') {
    // Handle approve request
    $event_id = $_POST['event_id'] ?? null;
    
    if (!$event_id) {
        echo json_encode(['success' => false, 'error' => 'Event ID missing']);
        exit;
    }

    try {
        $query = "
            UPDATE events 
            SET status = 'upcoming', 
                approved_by = ?, 
                approved_at = NOW()
            WHERE id = ? AND status = 'pending'
        ";
        
        $stmt = $conn->prepare($query);
        $admin_id = $_SESSION['user_id'];
        $stmt->bind_param("ii", $admin_id, $event_id);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            // Get event details for notification
            $eventQuery = $conn->prepare("SELECT title, created_by FROM events WHERE id = ?");
            $eventQuery->bind_param("i", $event_id);
            $eventQuery->execute();
            $eventResult = $eventQuery->get_result();
            $eventData = $eventResult->fetch_assoc();

            // Create notification for org rep
            if ($eventData) {
                $notifQuery = $conn->prepare("
                    INSERT INTO notifications 
                    (event_id, user_id, recipient_id, notification_type, message) 
                    VALUES (?, ?, ?, 'event_approved', ?)
                ");
                $message = "Your event \"" . $eventData['title'] . "\" has been approved!";
                $notifQuery->bind_param("iis", $event_id, $admin_id, $eventData['created_by'], $message);
                $notifQuery->execute();
            }

            echo json_encode(['success' => true, 'message' => 'Event approved successfully']);
        } else {
            echo json_encode(['success' => false, 'error' => 'Event not found or already processed']);
        }
        
        $stmt->close();
    } catch (Exception $e) {
        error_log("Approve error: " . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'Database error']);
    }
}
elseif ($action === 'reject') {
    // Handle reject request
    $data = json_decode(file_get_contents('php://input'), true);
    $event_id = $data['event_id'] ?? null;
    $reason = $data['reason'] ?? '';

    if (!$event_id) {
        echo json_encode(['success' => false, 'error' => 'Event ID missing']);
        exit;
    }

    try {
        $query = "
            UPDATE events 
            SET status = 'rejected', 
                approved_by = ?, 
                approved_at = NOW(),
                rejection_reason = ?
            WHERE id = ? AND status = 'pending'
        ";
        
        $stmt = $conn->prepare($query);
        $admin_id = $_SESSION['user_id'];
        $stmt->bind_param("isi", $admin_id, $reason, $event_id);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            // Get event details for notification
            $eventQuery = $conn->prepare("SELECT title, created_by FROM events WHERE id = ?");
            $eventQuery->bind_param("i", $event_id);
            $eventQuery->execute();
            $eventResult = $eventQuery->get_result();
            $eventData = $eventResult->fetch_assoc();

            // Create notification for org rep
            if ($eventData) {
                $notifQuery = $conn->prepare("
                    INSERT INTO notifications 
                    (event_id, user_id, recipient_id, notification_type, message) 
                    VALUES (?, ?, ?, 'event_rejected', ?)
                ");
                $message = "Your event \"" . $eventData['title'] . "\" has been rejected. Reason: " . $reason;
                $notifQuery->bind_param("iis", $event_id, $admin_id, $eventData['created_by'], $message);
                $notifQuery->execute();
            }

            echo json_encode(['success' => true, 'message' => 'Event rejected successfully']);
        } else {
            echo json_encode(['success' => false, 'error' => 'Event not found or already processed']);
        }
        
        $stmt->close();
    } catch (Exception $e) {
        error_log("Reject error: " . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'Database error']);
    }
}
else {
    echo json_encode(['success' => false, 'error' => 'Invalid action']);
}

$conn->close();
?>