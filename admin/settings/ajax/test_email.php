<?php
require_once '../../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!isset($_POST['action']) || $_POST['action'] !== 'test_email') {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;
}

// Get email configuration from form
$smtp_host = trim($_POST['smtp_host'] ?? '');
$smtp_port = intval($_POST['smtp_port'] ?? 587);
$smtp_username = trim($_POST['smtp_username'] ?? '');
$smtp_password = trim($_POST['smtp_password'] ?? '');

// Validate required fields
if (empty($smtp_host) || empty($smtp_username) || empty($smtp_password)) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all SMTP configuration fields']);
    exit;
}

try {
    // Use PHPMailer if available, otherwise use basic mail function
    if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        // PHPMailer implementation
        use PHPMailer\PHPMailer\PHPMailer;
        use PHPMailer\PHPMailer\SMTP;
        use PHPMailer\PHPMailer\Exception;

        $mail = new PHPMailer(true);
        
        // Server settings
        $mail->isSMTP();
        $mail->Host = $smtp_host;
        $mail->SMTPAuth = true;
        $mail->Username = $smtp_username;
        $mail->Password = $smtp_password;
        $mail->SMTPSecure = $smtp_port == 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $smtp_port;
        
        // Recipients
        $mail->setFrom($smtp_username, 'CMS Test');
        $mail->addAddress($smtp_username); // Send test email to sender
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'CMS Email Configuration Test';
        $mail->Body = '
            <h2>Email Configuration Test</h2>
            <p>This is a test email to verify your SMTP configuration is working correctly.</p>
            <p><strong>Test Details:</strong></p>
            <ul>
                <li>SMTP Host: ' . htmlspecialchars($smtp_host) . '</li>
                <li>SMTP Port: ' . $smtp_port . '</li>
                <li>Username: ' . htmlspecialchars($smtp_username) . '</li>
                <li>Sent at: ' . date('Y-m-d H:i:s') . '</li>
            </ul>
            <p>If you received this email, your configuration is working properly!</p>
        ';
        
        $mail->send();
        
    } else {
        // Fallback to basic mail function (less reliable for SMTP)
        $to = $smtp_username;
        $subject = 'CMS Email Configuration Test';
        $message = "
            Email Configuration Test
            
            This is a test email to verify your email configuration is working correctly.
            
            Test Details:
            - SMTP Host: {$smtp_host}
            - SMTP Port: {$smtp_port}
            - Username: {$smtp_username}
            - Sent at: " . date('Y-m-d H:i:s') . "
            
            If you received this email, your configuration is working properly!
        ";
        
        $headers = [
            'From: ' . $smtp_username,
            'Reply-To: ' . $smtp_username,
            'Content-Type: text/plain; charset=UTF-8'
        ];
        
        if (!mail($to, $subject, $message, implode("\r\n", $headers))) {
            throw new Exception('Failed to send test email using mail() function');
        }
    }
    
    echo json_encode([
        'success' => true, 
        'message' => 'Test email sent successfully to ' . $smtp_username
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Failed to send test email: ' . $e->getMessage()
    ]);
}