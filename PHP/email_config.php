<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require '../vendor/autoload.php';

function sendEmail($to, $subject, $body) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->Port = 587;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->SMTPAuth = true;
        
        // Gmail credentials - use app password (not regular password)
        $mail->Username = 'mslmagpayo@tip.edu.ph';
        $mail->Password = 'tvdi ipsa zsqo dgru'; // 16-char app password from Google
        
        // Disable SSL verification (if certificate still issues - temporary fix)
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => false
            )
        );

        // Recipients
        $mail->setFrom('mslmagpayo@tip.edu.ph', 'Arki Connect');
        $mail->addAddress($to);
        $mail->addReplyTo('mslmagpayo@tip.edu.ph', 'Arki Connect Support');

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->AltBody = strip_tags($body);
        
        // Send
        $mail->send();
        error_log("Email sent successfully to: $to");
        return true;
        
    } catch (Exception $e) {
        error_log("PHPMailer Error: " . $mail->ErrorInfo);
        error_log("Exception Message: " . $e->getMessage());
        return false;
    }
}

// Email template for verification
function getVerificationEmailTemplate($fullname, $verification_link) {
    return '
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; background-color: #f9fafb; margin: 0; padding: 0; }
            .container { max-width: 600px; margin: 40px auto; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .header { background-color: #A43825; padding: 30px; text-align: center; }
            .header h1 { color: white; margin: 0; font-size: 28px; }
            .content { padding: 40px 30px; }
            .content h2 { color: #333; margin-top: 0; }
            .content p { color: #666; line-height: 1.6; font-size: 15px; }
            .button { display: inline-block; background-color: #A43825; color: white; padding: 14px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; font-weight: bold; }
            .button:hover { background-color: #8b2f1f; }
            .footer { background-color: #f5f5f5; padding: 20px; text-align: center; color: #999; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>Welcome to Arki Connect!</h1>
            </div>
            <div class="content">
                <h2>Hello, ' . htmlspecialchars($fullname) . '!</h2>
                <p>Thank you for signing up for Arki Connect. We\'re excited to have you join our architecture community!</p>
                <p>To complete your registration and activate your account, please verify your email address by clicking the button below:</p>
                <center>
                    <a href="' . $verification_link . '" class="button">Verify Email Address</a>
                </center>
                <p>Or copy and paste this link into your browser:</p>
                <p style="word-break: break-all; color: #A43825;">' . $verification_link . '</p>
                <p>This verification link will expire in 24 hours for security purposes.</p>
                <p>If you did not create an account, please ignore this email.</p>
            </div>
            <div class="footer">
                <p>© ' . date('Y') . ' Arki Connect. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>';
}

// Email template for password reset
function getPasswordResetEmailTemplate($fullname, $reset_link) {
    return '
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; background-color: #f9fafb; margin: 0; padding: 0; }
            .container { max-width: 600px; margin: 40px auto; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .header { background-color: #A43825; padding: 30px; text-align: center; }
            .header h1 { color: white; margin: 0; font-size: 28px; }
            .content { padding: 40px 30px; }
            .content h2 { color: #333; margin-top: 0; }
            .content p { color: #666; line-height: 1.6; font-size: 15px; }
            .button { display: inline-block; background-color: #A43825; color: white; padding: 14px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; font-weight: bold; }
            .button:hover { background-color: #8b2f1f; }
            .warning { background-color: #fff3b0; border-left: 4px solid #856404; padding: 15px; margin: 20px 0; }
            .footer { background-color: #f5f5f5; padding: 20px; text-align: center; color: #999; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>Password Reset Request</h1>
            </div>
            <div class="content">
                <h2>Hello, ' . htmlspecialchars($fullname) . '</h2>
                <p>We received a request to reset your password for your Arki Connect account.</p>
                <p>Click the button below to reset your password:</p>
                <center>
                    <a href="' . $reset_link . '" class="button">Reset Password</a>
                </center>
                <p>Or copy and paste this link into your browser:</p>
                <p style="word-break: break-all; color: #A43825;">' . $reset_link . '</p>
                <div class="warning">
                    <strong>⚠️ Security Notice:</strong> This link will expire in 1 hour for your security.
                </div>
                <p>If you did not request a password reset, please ignore this email and your password will remain unchanged.</p>
            </div>
            <div class="footer">
                <p>© ' . date('Y') . ' Arki Connect. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>';
}
?>