<?php   
session_start();
if (isset($_GET['logout']) && $_GET['logout'] == 'true') {
    $_SESSION = array(); 
    session_destroy();
    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    header("Location: login.php");
    exit();
}

if (isset($_SESSION['role'])) {
    
    $user_role_lower = strtolower($_SESSION['role']);

    if ($user_role_lower === 'admin') {
        header("Location: Admin_db.php");
        exit();
    } elseif ($user_role_lower === 'org_rep') {
        header("Location: OrgRep_db.php");
        exit();
    } else {
        header("Location: Student_db.php");
        exit();
    }
}

include 'db_connect.php';

error_reporting(0);
ini_set('display_errors', 0);
   
$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $conn = new mysqli("localhost", "root", "", "user_db"); 

    $studentnum = trim($_POST['studentnum']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $message = "Email and password are required!";
        $message_type = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address!";
        $message_type = "error";
    } else {
        $sql = "SELECT id, fullname, studentnum, email, password, status, role 
         FROM users 
         WHERE email = ?";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            $message = "Database error occurred";
            $message_type = "error";
        } else {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();

                if (password_verify($password, $user['password'])) {
                    if (!isset($user['status']) || $user['status'] === 'active' || $user['status'] === null) {

                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['studentnum'] = $user['studentnum'];
                        $_SESSION['fullname'] = $user['fullname'];
                        $_SESSION['email'] = $user['email'];
                        $_SESSION['role'] = $user['role'];
                        
                        $user_role_lower = strtolower($user['role']);
                        
                        if ($user_role_lower === 'admin') {
                            header("Location: Admin_db.php");
                            exit();
                        } elseif ($user_role_lower === 'org_rep') {
                            header("Location: OrgRep_db.php");
                            exit();
                        } else {
                            header("Location: Student_db.php");
                            exit();
                        }

                    } else {
                        $message = "Account is inactive. Please contact administrator.";
                        $message_type = "error";
                    }
                } else {
                    $message = "Incorrect password.";
                    $message_type = "error";
                }
            } else {
                $message = "No matching student found with those credentials.";
                $message_type = "error";
            }
            $stmt->close();
        }
        $conn->close();
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arki Connect - Login</title>
    <link rel="stylesheet" href="../CSS/style.css">
    <style>
        .message { padding: 10px; margin: 10px 0; border-radius: 4px; text-align: center; }
        .message.success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message.error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        #role { width: 100%; padding: 8px 14px; font-size: 14px; border: 1px solid #ccc; border-radius: 6px; background-color: #fff; color: #333; appearance: none; cursor: pointer; }
        #role:focus { border-color: #a43825; outline: none; }
        .select-wrapper { position: relative; }
        .select-wrapper::after { content: '▼'; position: absolute; top: 50%; right: 12px; transform: translateY(-50%); font-size: 12px; color: #666; pointer-events: none; }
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
                <a href="login.php" class="btn login-btn active">Log In</a>
                <a href="signup.php" class="btn signup-btn">Sign Up</a>
            </div>
        </div>
    </header>

    <main class="main-content">
        <div class="login-section show">
            <h2 class="form-title">Log In</h2>
            
            <?php if (!empty($message)): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
           <form id="loginForm" method="POST" action="login.php">

    <div class="form-group select-wrapper">
        <select id="role" name="role" onchange="toggleStudentField()">
            <option value="student" selected>Student</option>
            <option value="org_rep">Organization Representative</option>
            <option value="admin">Admin</option>
        </select>
    </div>

    <div class="form-group" id="studentNumberGroup">
        <input type="text" name="studentnum" id="studentNumber" placeholder="Student Number"
                value="<?php echo isset($_POST['studentnum']) ? htmlspecialchars($_POST['studentnum']) : ''; ?>">
    </div>

    <div class="form-group">
        <input type="email" name="email" id="email" placeholder="Email"
                value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
    </div>

    <div class="form-group password-group">
        <input type="password" name="password" id="password" placeholder="Password" required>
        <span class="toggle-password" onclick="togglePassword('password')"></span>
    </div>

    <div class="forgot-link">
        <a href="forgot_password.php">Forgot password?</a>
    </div>

    <button type="submit" class="submit-btn">Log In</button>
    <a href="index.php" class="submit-btn back-btn">Back to Home</a>
</form>
        </div>
    </main>

    <script src="../JavaScript/script.js"></script>
</body>
</html>