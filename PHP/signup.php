<?php
require __DIR__ . '/../vendor/autoload.php';
include 'db_connect.php';

// Disable error reporting for production
error_reporting(0);
ini_set('display_errors', 0);

// To handle form submission
$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $conn = new mysqli("localhost", "root", "", "user_db"); 
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Get form data with proper validation
    $fullname = trim($_POST['signupName']);
    $studentnum = trim($_POST['signupStudentNumber']);
    $email = trim($_POST['signupEmail']);
    $password = $_POST['signupPassword'];
    $confirmPassword = $_POST['confirmPassword'];

    // validation
    if (empty($fullname) || empty($studentnum) || empty($email) || empty($password)) {
        $message = "All fields are required!";
        $message_type = "error";
    } elseif (!preg_match('/^[0-9]{6,15}$/', $studentnum)) {
        $message = "Invalid student number!";
        $message_type = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address!";
        $message_type = "error";
    } elseif ($password !== $confirmPassword) {
        $message = "Passwords do not match!";
        $message_type = "error";
    } elseif (strlen($password) < 6) {
        $message = "Password must be at least 6 characters long!";
        $message_type = "error";
    } else {

        // Check if student number or email already exists
        $checkSql = "SELECT studentnum, email FROM users WHERE studentnum = ? OR email = ?";
        $checkStmt = $conn->prepare($checkSql);
        
        if (!$checkStmt) {
            $message = "Database error occurred";
            $message_type = "error";
        } else {
            $checkStmt->bind_param("ss", $studentnum, $email);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();

            if ($checkResult->num_rows > 0) {
                $message = "Student number or email already exists!";
                $message_type = "error";
            } else {
                // Hash password for security
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                // Generate verification token
                $verification_token = bin2hex(random_bytes(32));

                // Insert new user with email_verified = 0 and status = 'inactive'
                $sql = "INSERT INTO users (fullname, studentnum, email, password, email_verified, status, created_at) 
                        VALUES (?, ?, ?, ?, 0, 'inactive', NOW())";
                $stmt = $conn->prepare($sql);
                
                if (!$stmt) {
                    $message = "Database error occurred";
                    $message_type = "error";
                } else {
                    $stmt->bind_param("ssss", $fullname, $studentnum, $email, $hashedPassword);
                    
                    if ($stmt->execute()) {
                        $user_id = $stmt->insert_id;
                        
                        // Store verification token in email_verifications table
                        $tokenSql = "INSERT INTO email_verifications (user_id, token, expires_at, created_at) 
                                     VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR), NOW())";
                        $tokenStmt = $conn->prepare($tokenSql);
                        $tokenStmt->bind_param("is", $user_id, $verification_token);
                        $tokenStmt->execute();
                        $tokenStmt->close();
                        
                        // Send verification email
                        $verification_link = "http://localhost/FinalProject1/PHP/verify_email.php?token=" . $verification_token;
                        $email_body = getVerificationEmailTemplate($fullname, $verification_link);
                        
                        if (sendEmail($email, "Verify Your Arki Connect Account", $email_body)) {
                            $message = "Registration successful! Please check your email to verify your account.";
                            $message_type = "success";
                        } else {
                            $message = "Account created but email verification failed. Please contact support.";
                            $message_type = "warning";
                        }
                    } else {
                        $message = "Registration failed. Please try again.";
                        $message_type = "error";
                    }
                    $stmt->close();
                }
            }
            $checkStmt->close();
        }
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arki Connect - Sign Up</title>
    <link rel="stylesheet" href="../CSS/style.css">
    <style>
        /* Add some basic styling for messages */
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
        .message.warning {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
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
            
            <div class="auth-buttons">
                <a href="login.php" class="btn login-btn">Log In</a>
                <a href="signup.php" class="btn signup-btn active">Sign Up</a>
            </div>
        </div>
    </header>

    <main class="main-content">
        <div class="login-section show">
            <h2 class="form-title">Sign Up</h2>
            
            <?php if (!empty($message)): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <form id="signupForm" method="POST" action="signup.php">
                <div class="form-group">
                    <input type="text" name="signupName" id="signupName" placeholder="Full Name" 
                           value="<?php echo isset($_POST['signupName']) ? htmlspecialchars($_POST['signupName']) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <input type="text" name="signupStudentNumber" id="signupStudentNumber" placeholder="Student Number" 
                           value="<?php echo isset($_POST['signupStudentNumber']) ? htmlspecialchars($_POST['signupStudentNumber']) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <input type="email" name="signupEmail" id="signupEmail" placeholder="Email" 
                           value="<?php echo isset($_POST['signupEmail']) ? htmlspecialchars($_POST['signupEmail']) : ''; ?>" required>
                </div>
                <div class="form-group password-group">
                    <input type="password" name="signupPassword" id="signupPassword" placeholder="Password" required>
                    <span class="toggle-password" onclick="togglePassword('signupPassword')"></span>
                </div>
                <div class="form-group password-group">
                    <input type="password" name="confirmPassword" id="confirmPassword" placeholder="Confirm Password" required>
                    <span class="toggle-password" onclick="togglePassword('confirmPassword')"></span>
                </div>
                <button type="submit" class="submit-btn">Sign Up</button>
                <a href="index.php" class="submit-btn back-btn">Back to Home</a>
            </form>
            
            <div style="text-align: center; margin-top: 20px;">
                <p>Already have an account? <a href="login.php">Log In</a> </p>
            </div>
        </div>
    </main>

    <script src="../JavaScript/script1.js"></script>
</body>
</html>