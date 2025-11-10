<?php
require_once 'email_config.php';

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    
    if (empty($email)) {
        $message = "Please enter your email address.";
        $message_type = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $message_type = "error";
    } else {
        $conn = new mysqli("localhost", "root", "", "user_db");
        
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }
        
        // Check if email exists
        $sql = "SELECT id, fullname, email FROM users WHERE email = ? AND status = 'active'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // Generate reset token
            $reset_token = bin2hex(random_bytes(32));
            
            // Delete old reset tokens for this email
            $deleteSql = "DELETE FROM password_resets WHERE email = ?";
            $deleteStmt = $conn->prepare($deleteSql);
            $deleteStmt->bind_param("s", $email);
            $deleteStmt->execute();
            $deleteStmt->close();
            
            // Insert new reset token
            $insertSql = "INSERT INTO password_resets (email, token, expires_at, created_at) 
                         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR), NOW())";
            $insertStmt = $conn->prepare($insertSql);
            $insertStmt->bind_param("ss", $email, $reset_token);
            $insertStmt->execute();
            $insertStmt->close();
            
            // Send reset email
            $reset_link = "http://localhost/FinalProject1/PHP/reset_password.php?token=" . $reset_token;
            $email_body = getPasswordResetEmailTemplate($user['fullname'], $reset_link);
            
            if (sendEmail($email, "Reset Your Arki Connect Password", $email_body)) {
                $message = "✅ Password reset link has been sent to your email.";
                $message_type = "success";
            } else {
                $message = "⚠️ Failed to send email. Please try again later.";
                $message_type = "error";
            }
        } else {
            $message = "✅ If an account exists with this email, you will receive a password reset link.";
            $message_type = "success";
        }
        
        $stmt->close();
        $conn->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Arki Connect</title>
    <link rel="stylesheet" href="../CSS/style.css">
    <style>
        .message {
            padding: 10px;
            margin: 10px 0;
            border-radius: 4px;
            text-align: center;
        }
        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .info-text {
            text-align: center;
            color: #666;
            font-size: 14px;
            margin: 15px 0;
        }
    </style>
</head>
<body>
    <header>
        <div class="header-container">
            <div class="logo">
                <a href="index.php">
                    <img src="../Images/arkiconnect.png" alt="Arki Connect Logo">
                </a>
            </div>
            
            <nav class="navlinks">
                <a href="index.php">Home</a>
                <a href="#events">Events</a>
                <a href="#calendar">Calendar</a>
                <a href="#announcements">Announcements</a>
            </nav>
            
            <div class="auth-buttons">
                <a href="login.php" class="btn login-btn">Log In</a>
                <a href="signup.php" class="btn signup-btn">Sign Up</a>
            </div>
        </div>
    </header>

    <main class="main-content">
        <div class="login-section show">
            <h2 class="form-title">Forgot Password?</h2>
            <p class="info-text">Enter your email address and we'll send you a link to reset your password.</p>
            
            <?php if (!empty($message)): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="forgot_password.php">
                <div class="form-group">
                    <input type="email" name="email" id="email" placeholder="Enter your email address" 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                </div>
                
                <button type="submit" class="submit-btn">Send Reset Link</button>
                <a href="login.php" class="submit-btn back-btn">Back to Login</a>
            </form>
        </div>
    </main>

    <script src="../JavaScript/script1.js"></script>
</body>
</html>