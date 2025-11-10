<?php
require 'email_config.php';

$result = sendEmail(
    'your-test-email@gmail.com',
    'PHPMailer Test - Arki Connect',
    '<h2>Test Email</h2><p>If you see this, PHPMailer is working!</p>'
);

if ($result) {
    echo "✓ Success! Email sent.";
} else {
    echo "✗ Failed. Check error logs at C:\\xampp\\php\\logs\\";
}
?>