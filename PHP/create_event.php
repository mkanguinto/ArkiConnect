<?php
session_start(); 

// Define $created_by immediately after session_start
$created_by = $_SESSION['user_id'] ?? 0;

$conn = new mysqli('localhost', 'root', '', 'user_db');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$editId = isset($_GET['editId']) ? intval($_GET['editId']) : 0;
$error = '';
$success = '';
$event = [
    'title' => '',
    'event_date' => '',
    'event_time' => '',
    'end_time' => '',
    'description' => '',
    'image_path' => '',
    'pdf_path' => ''
];

// Create uploads directory if it doesn't exist
$upload_dir = __DIR__ . '/uploads/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Load event data if editing
if ($editId && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = $conn->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->bind_param("i", $editId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $event = $result->fetch_assoc();
    } else {
        $error = "Event not found.";
    }
    $stmt->close();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['event-title']);
    $date = trim($_POST['event-date']);
    $start_time = !empty($_POST['event-start-time']) ? trim($_POST['event-start-time']) : null;
    $end_time = !empty($_POST['event-end-time']) ? trim($_POST['event-end-time']) : null;
    $description = trim($_POST['event-desc']);

    // Validation
    if (empty($title)) {
        $error = "Event title is required.";
    } elseif (empty($date)) {
        $error = "Event date is required.";
    } elseif (empty($description)) {
        $error = "Event description is required.";
    }
    
    // Validate time logic - both times must be provided if either is provided
    if (!$error && ($start_time || $end_time)) {
        if (!$start_time) {
            $error = "Please provide a start time when specifying an end time.";
        } elseif (!$end_time) {
            $error = "Please provide an end time when specifying a start time.";
        } elseif ($end_time <= $start_time) {
            $error = "End time must be after the start time (cannot be the same or earlier).";
        }
    }
    
    // Check for duplicate events with same title, date, and times
    if (!$error) {
        $check_stmt = $conn->prepare("
            SELECT COUNT(*) as count FROM events 
            WHERE title = ? AND event_date = ? AND created_by = ? AND id != ?
        ");
        $check_id = $editId ?: 0;
        $check_stmt->bind_param("ssii", $title, $date, $created_by, $check_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $check_row = $check_result->fetch_assoc();
        
        if ($check_row['count'] > 0) {
            $error = "An event with this title and date already exists. Please use a different title or date.";
        }
        $check_stmt->close();
    }

    $image_path = $event['image_path'] ?? '';
    $pdf_path = $event['pdf_path'] ?? '';

    // Handle image upload
    if (!$error && isset($_FILES['event-image']) && $_FILES['event-image']['error'] == UPLOAD_ERR_OK) {
        $tmp_name = $_FILES['event-image']['tmp_name'];
        $original_name = basename($_FILES['event-image']['name']);
        $file_ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
        
        // Generate unique filename
        $new_filename = time() . '_' . uniqid() . '.' . $file_ext;
        $target_file = $upload_dir . $new_filename;
        
        // Validate file type
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        $mime_types = ['image/jpeg', 'image/png', 'image/gif'];
        
        if (!in_array($file_ext, $allowed_types) || !in_array($_FILES['event-image']['type'], $mime_types)) {
            $error = "Invalid image file type. Only JPG, PNG, and GIF are allowed.";
        } elseif ($_FILES['event-image']['size'] > 5000000) { // 5MB limit
            $error = "Image file is too large. Maximum 5MB allowed.";
        } else {
            if (move_uploaded_file($tmp_name, $target_file)) {
                // Delete old image if editing
                if ($editId && !empty($event['image_path']) && file_exists($event['image_path'])) {
                    unlink($event['image_path']);
                }
                $image_path = $target_file;
            } else {
                $error = "Failed to upload image. Please check folder permissions.";
            }
        }
    } elseif (!$error && isset($_FILES['event-image']) && $_FILES['event-image']['error'] != UPLOAD_ERR_NO_FILE) {
        $error = "Image upload error: " . $_FILES['event-image']['error'];
    }

    // Handle PDF upload
    if (!$error && isset($_FILES['signed-pdf']) && $_FILES['signed-pdf']['error'] == UPLOAD_ERR_OK) {
        $pdf_tmp = $_FILES['signed-pdf']['tmp_name'];
        $pdf_name = basename($_FILES['signed-pdf']['name']);
        $pdf_ext = strtolower(pathinfo($pdf_name, PATHINFO_EXTENSION));
        
        // Generate unique filename
        $pdf_filename = time() . '_' . uniqid() . '.' . $pdf_ext;
        $pdf_target = $upload_dir . $pdf_filename;
        
        if ($pdf_ext !== 'pdf') {
            $error = "Only PDF files are allowed.";
        } elseif ($_FILES['signed-pdf']['size'] > 10000000) { // 10MB limit
            $error = "PDF file is too large. Maximum 10MB allowed.";
        } else {
            if (move_uploaded_file($pdf_tmp, $pdf_target)) {
                // Delete old PDF if editing
                if ($editId && !empty($event['pdf_path']) && file_exists($event['pdf_path'])) {
                    unlink($event['pdf_path']);
                }
                $pdf_path = $pdf_target;
            } else {
                $error = "Failed to upload PDF. Please check folder permissions.";
            }
        }
    } elseif (!$error && isset($_FILES['signed-pdf']) && $_FILES['signed-pdf']['error'] != UPLOAD_ERR_NO_FILE) {
        $error = "PDF upload error: " . $_FILES['signed-pdf']['error'];
    }

    // Insert or update if no errors
    if (empty($error)) {
        if ($editId) {
            // Update existing event
            $stmt = $conn->prepare("
                UPDATE events 
                SET title = ?, description = ?, event_date = ?, start_time = ?, 
                    end_time = ?, location = ?, organizer = ?, image_path = ?, pdf_path = ?, updated_at = NOW()
                WHERE id = ? AND created_by = ?
            ");
            
            $location = "TBD";
            $organizer = "Admin";
            
            $stmt->bind_param(
                "sssssssssii", 
                $title, $description, $date, $start_time, $end_time,
                $location, $organizer, $image_path, $pdf_path, $editId, $created_by
            );
        } else {
            // Insert new event
            $stmt = $conn->prepare("
                INSERT INTO events (title, description, event_date, start_time, end_time, location, organizer, status, created_by, image_path, pdf_path, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?, NOW())
            ");
            
            $location = "TBD";
            $organizer = "Admin";
            
            $stmt->bind_param(
                "sssssssiss", 
                $title, $description, $date, $start_time, $end_time,
                $location, $organizer, $created_by, $image_path, $pdf_path
            );
        }

        if ($stmt->execute()) {
            $stmt->close();
            $event_id = $editId ?: $conn->insert_id;
            
            // Create notification for new events
            if (!$editId) {
                $notif_query = $conn->prepare("
                    INSERT INTO notifications (event_id, user_id, notification_type, message, recipient_id, created_at, is_read)
                    VALUES (?, ?, 'new_event', ?, 0, NOW(), 0)
                ");
                $notif_message = "Admin created a new event: " . $title;
                $notif_query->bind_param("iis", $event_id, $created_by, $notif_message);
                $notif_query->execute();
                $notif_query->close();
            }
            
            header("Location: OrgRep_db.php?success=1");
            exit();
        } else {
            $error = "Database error: " . $stmt->error;
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $editId ? "Edit Event" : "Create New Event" ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-color: #3B82F6;
            --dashboard-red: #a43825;
            --border-radius: 12px;
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e9ecef 100%);
            color: #333;
            min-height: 100vh;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            margin: 0;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 40px 20px;
        }

        .form-main-wrapper {
            width: 100%;
            max-width: 720px;
            background: white;
            padding: 40px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-lg);
        }

        .form-header {
            text-align: left;
            margin-bottom: 30px;
            border-bottom: 3px solid var(--dashboard-red);
            padding-bottom: 15px;
        }

        .form-header h2 {
            color: var(--dashboard-red);
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
        }

        .error-message {
            background-color: #fee;
            color: #c33;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #c33;
            font-weight: 600;
        }

        .success-message {
            background-color: #efe;
            color: #3a3;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #3a3;
            font-weight: 600;
        }

        .form-layout-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .form-group {
            margin-bottom: 24px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #444;
            font-size: 0.95rem;
        }

        input[type="text"], 
        input[type="date"], 
        input[type="time"], 
        textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            background: #fafafa;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        input:focus, 
        textarea:focus {
            border-color: var(--primary-color);
            outline: none;
            background: white;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
        }

        textarea {
            resize: vertical;
            min-height: 120px;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 35px;
            padding-top: 25px;
            border-top: 2px solid #f0f0f0;
        }

        .submit-btn, 
        .back-btn {
            padding: 14px 32px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .submit-btn {
            background-color: var(--dashboard-red);
            color: white;
            box-shadow: 0 4px 6px rgba(164, 56, 37, 0.2);
        }

        .submit-btn:hover {
            background-color: #8a2d1f;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(164, 56, 37, 0.3);
        }

        .back-btn {
            background: #f4f4f4;
            color: #666;
            border: 2px solid #ddd;
        }

        .back-btn:hover {
            background: #e9e9e9;
            border-color: #ccc;
            transform: translateY(-1px);
        }

        /* Upload boxes */
        .media-upload-box,
        .pdf-upload-box {
            border: 3px dashed #cbd5e1;
            background: #f9fafb;
            border-radius: 12px;
            padding: 32px;
            text-align: center;
            cursor: pointer;
            position: relative;
            transition: all 0.3s ease;
        }

        .media-upload-box:hover,
        .pdf-upload-box:hover {
            border-color: var(--primary-color);
            background: #f0f7ff;
        }

        .media-upload-box.dragover,
        .pdf-upload-box.dragover {
            border-color: var(--dashboard-red);
            background: #fff5f5;
            transform: scale(1.02);
        }

        .media-upload-box input[type="file"],
        .pdf-upload-box input[type="file"] {
            display: none;
        }

        .media-upload-box .icon,
        .pdf-upload-box .icon {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 12px;
        }

        .upload-text {
            font-size: 1.1rem;
            color: #555;
        }

        .browse-btn {
            background: none;
            border: none;
            color: var(--primary-color);
            cursor: pointer;
            text-decoration: underline;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .browse-btn:hover {
            color: var(--dashboard-red);
        }

        .filename {
            margin-top: 12px;
            font-size: 0.95rem;
            color: #444;
            font-weight: 600;
            padding: 8px 12px;
            background: #e8f4ff;
            border-radius: 6px;
            display: none;
            width: fit-content;
            margin-left: auto;
            margin-right: auto;
        }

        .img-preview {
            margin-top: 15px;
            text-align: center;
        }

        .img-preview img {
            max-width: 200px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            border: 3px solid #e0e0e0;
        }

        @media (max-width: 768px) {
            body {
                padding: 20px 10px;
            }

            .form-main-wrapper {
                padding: 25px 20px;
            }

            .form-header h2 {
                font-size: 1.5rem;
            }

            .form-layout-row {
                grid-template-columns: 1fr;
            }

            .form-actions {
                flex-direction: column-reverse;
            }

            .submit-btn, 
            .back-btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="form-main-wrapper">
        <div class="form-header">
            <h2><?= $editId ? "Edit Existing Event" : "Create New Event" ?></h2>
        </div>

        <?php if ($error): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <form id="event-creation-form" method="POST" enctype="multipart/form-data" autocomplete="off">
            <div class="form-group">
                <label for="event-title">Event Title *</label>
                <input type="text" id="event-title" name="event-title" 
                       placeholder="Enter event title" required 
                       value="<?= htmlspecialchars($event['title']) ?>">
            </div>

            <div class="form-layout-row">
                <div class="form-group">
                    <label for="event-date">Date *</label>
                    <input type="date" id="event-date" name="event-date" required 
                           value="<?= htmlspecialchars($event['event_date']) ?>">
                </div>
                <div class="form-group">
                    <label for="event-start-time">Start Time</label>
                    <input type="time" id="event-start-time" name="event-start-time" 
                           value="<?= htmlspecialchars($event['event_time'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="event-end-time">End Time</label>
                    <input type="time" id="event-end-time" name="event-end-time" 
                           value="<?= htmlspecialchars($event['end_time'] ?? '') ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="event-desc">Description *</label>
                <textarea id="event-desc" name="event-desc" rows="5" 
                          placeholder="Describe the event's purpose and details." 
                          required><?= htmlspecialchars($event['description']) ?></textarea>
            </div>

            <div class="form-group">
                <label>Event Poster/Image</label>
                <div class="media-upload-box" id="mediaUploadBox">
                    <div class="icon"><i class="fas fa-cloud-upload-alt"></i></div>
                    <div class="upload-text">
                        Drag your image here or 
                        <button type="button" id="mediaBrowseBtn" class="browse-btn">Browse</button>
                    </div>
                    <input type="file" id="event-image" name="event-image" accept=".jpg,.jpeg,.png,.gif">
                    <div class="filename" id="mediaFilename"></div>
                </div>
                <?php if (!empty($event['image_path']) && file_exists($event['image_path'])): ?>
                    <div class="img-preview">
                        <img src="<?= htmlspecialchars($event['image_path']) ?>" alt="Current Event Image">
                        <p style="font-size: 0.85rem; color: #999; margin-top: 8px;">Current Image</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="signed-pdf">Signed PDF Document</label>
                <div class="pdf-upload-box" id="pdfUploadBox">
                    <div class="icon"><i class="fas fa-file-signature"></i></div>
                    <div class="upload-text">
                        Drag your signed PDF here or 
                        <button type="button" id="pdfBrowseBtn" class="browse-btn">Browse</button>
                    </div>
                    <input type="file" id="signed-pdf" name="signed-pdf" accept=".pdf">
                    <div class="filename" id="pdfFilename"></div>
                </div>
                <?php if (!empty($event['pdf_path']) && file_exists($event['pdf_path'])): ?>
                    <div style="margin-top: 10px; text-align: center;">
                        <a href="<?= htmlspecialchars($event['pdf_path']) ?>" target="_blank" 
                           style="color: var(--primary-color); text-decoration: none;">
                            <i class="fas fa-file-pdf"></i> View Current PDF
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <button type="button" class="back-btn" onclick="window.location.href='OrgRep_db.php';">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </button>
                <button type="submit" class="submit-btn">
                    <i class="fas fa-save"></i>
                    <?= $editId ? "Save Changes" : "Create Event" ?>
                </button>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Media upload UI
            const uploadBox = document.getElementById('mediaUploadBox');
            const browseBtn = document.getElementById('mediaBrowseBtn');
            const fileInput = document.getElementById('event-image');
            const filenameLabel = document.getElementById('mediaFilename');

            browseBtn.addEventListener('click', function(e) {
                e.preventDefault();
                fileInput.click();
            });

            uploadBox.addEventListener('dragover', function(e) {
                e.preventDefault();
                e.stopPropagation();
                uploadBox.classList.add('dragover');
            });

            uploadBox.addEventListener('dragleave', function(e) {
                e.preventDefault();
                uploadBox.classList.remove('dragover');
            });

            uploadBox.addEventListener('drop', function(e) {
                e.preventDefault();
                e.stopPropagation();
                uploadBox.classList.remove('dragover');
                if (e.dataTransfer.files.length) {
                    fileInput.files = e.dataTransfer.files;
                    showFileInfo(fileInput.files[0], filenameLabel);
                }
            });

            fileInput.addEventListener('change', function() {
                if (fileInput.files.length) showFileInfo(fileInput.files[0], filenameLabel);
            });

            // PDF upload UI
            const pdfBox = document.getElementById('pdfUploadBox');
            const pdfBrowseBtn = document.getElementById('pdfBrowseBtn');
            const pdfInput = document.getElementById('signed-pdf');
            const pdfFilenameLabel = document.getElementById('pdfFilename');

            pdfBrowseBtn.addEventListener('click', function(e) {
                e.preventDefault();
                pdfInput.click();
            });

            pdfBox.addEventListener('dragover', function(e) {
                e.preventDefault();
                e.stopPropagation();
                pdfBox.classList.add('dragover');
            });

            pdfBox.addEventListener('dragleave', function(e) {
                e.preventDefault();
                pdfBox.classList.remove('dragover');
            });

            pdfBox.addEventListener('drop', function(e) {
                e.preventDefault();
                e.stopPropagation();
                pdfBox.classList.remove('dragover');
                if (e.dataTransfer.files.length) {
                    pdfInput.files = e.dataTransfer.files;
                    showFileInfo(pdfInput.files[0], pdfFilenameLabel);
                }
            });

            pdfInput.addEventListener('change', function() {
                if (pdfInput.files.length) showFileInfo(pdfInput.files[0], pdfFilenameLabel);
            });

            function showFileInfo(file, label) {
                label.textContent = '✓ ' + file.name + ' (' + formatFileSize(file.size) + ')';
                label.style.display = 'inline-block';
            }

            function formatFileSize(bytes) {
                if (bytes === 0) return '0 Bytes';
                const k = 1024;
                const sizes = ['Bytes', 'KB', 'MB'];
                const i = Math.floor(Math.log(bytes) / Math.log(k));
                return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
            }

            // Client-side time validation
            const startTimeInput = document.getElementById('event-start-time');
            const endTimeInput = document.getElementById('event-end-time');
            const form = document.getElementById('event-creation-form');

            function validateTimes() {
                if (startTimeInput.value && endTimeInput.value) {
                    if (endTimeInput.value <= startTimeInput.value) {
                        endTimeInput.style.borderColor = '#c33';
                        return false;
                    } else {
                        endTimeInput.style.borderColor = '#e0e0e0';
                        return true;
                    }
                }
                return true;
            }

            startTimeInput.addEventListener('change', validateTimes);
            endTimeInput.addEventListener('change', validateTimes);
            
            form.addEventListener('submit', function(e) {
                if (startTimeInput.value && endTimeInput.value) {
                    if (endTimeInput.value <= startTimeInput.value) {
                        e.preventDefault();
                        endTimeInput.style.borderColor = '#c33';
                        alert('End time must be after start time');
                        return false;
                    }
                }
            });
        });
    </script>
</body>
</html>