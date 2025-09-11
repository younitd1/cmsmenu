<?php
define('CMS_ADMIN', true);
session_start();

// Check if system is installed
if (!file_exists('includes/config.php')) {
    header('Location: ../install/install.php');
    exit;
}

require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/modules.php';

// Create default admin if none exists (for initial setup)
if (!isSystemInstalled()) {
    createDefaultAdmin();
}

// If already logged in, redirect to dashboard
if (Auth::isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';

if ($_POST && isset($_POST['login'])) {
    // Validate CSRF token
    if (!Auth::validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Security token mismatch. Please try again.';
    } else {
        $username = Auth::sanitizeInput($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            $error = 'Please enter both username and password.';
        } else {
            // Simple captcha check (in production, use Google reCAPTCHA)
            $captcha = $_POST['captcha'] ?? '';
            $expected_captcha = $_SESSION['captcha'] ?? '';
            
            if (strtolower($captcha) !== strtolower($expected_captcha)) {
                $error = 'Invalid captcha. Please try again.';
            } else {
                if (Auth::login($username, $password)) {
                    header('Location: dashboard.php');
                    exit;
                } else {
                    $error = 'Invalid username or password.';
                }
            }
        }
    }
}

// Generate simple captcha
$captcha_code = substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 5);
$_SESSION['captcha'] = $captcha_code;

// Get theme settings for logo
$themeSettings = CMS::getThemeSettings();
$loginLogo = $themeSettings['login_logo'] ?? null;

// Enable error display if in debug mode
if (defined('DEBUG_MODE') && DEBUG_MODE) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - <?php echo htmlspecialchars(CMS::getSetting('site_name', 'CMS Admin')); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #d5dce5;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .login-container {
            background: transparent;
            max-width: 400px;
            width: 100%;
            text-align: center;
        }
        
        .logo-section {
            background: transparent;
            padding: 20px;
            margin-bottom: 20px;
            max-width: 370px;
            max-height: 170px;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .logo-section img {
            max-width: 100%;
            max-height: 150px;
            object-fit: contain;
        }
        
        .default-logo {
            font-size: 2.5em;
            font-weight: bold;
            color: #1a269b;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
        }
        
        .login-form {
            background: #fbfbfb;
            padding: 40px;
            border-radius: 25px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        .form-title {
            color: #1a269b;
            font-size: 2em;
            margin-bottom: 30px;
            font-weight: 600;
        }
        
        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #374151;
            font-weight: 500;
        }
        
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: white;
        }
        
        input[type="text"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #1a269b;
            box-shadow: 0 0 0 3px rgba(26, 38, 155, 0.1);
        }
        
        .captcha-group {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .captcha-code {
            background: linear-gradient(45deg, #1a269b, #3d4ed8);
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            font-family: monospace;
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 3px;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
            min-width: 120px;
        }
        
        .captcha-input {
            flex: 1;
        }
        
        .btn {
            width: 100%;
            padding: 14px 20px;
            background: linear-gradient(135deg, #1a269b 0%, #3d4ed8 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(26, 38, 155, 0.3);
        }
        
        .btn:active {
            transform: translateY(0);
        }
        
        .forgot-password {
            margin-top: 20px;
        }
        
        .forgot-password a {
            color: #1a269b;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }
        
        .forgot-password a:hover {
            color: #3d4ed8;
            text-decoration: underline;
        }
        
        .alert {
            padding: 12px 16px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-weight: 500;
        }
        
        .alert-danger {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        .footer-text {
            color: #6b7280;
            font-size: 14px;
            margin-top: 10px;
        }
        
        .footer-text a {
            color: #1a269b;
            text-decoration: none;
        }
        
        .setup-info {
            background: #e0f2fe;
            color: #0277bd;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #b3e5fc;
        }
        
        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
            
            .login-form {
                padding: 30px 20px;
            }
            
            .form-title {
                font-size: 1.8em;
            }
            
            .logo-section {
                max-width: 300px;
                max-height: 120px;
            }
            
            .captcha-group {
                flex-direction: column;
                gap: 10px;
            }
            
            .captcha-code {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Logo Section -->
        <div class="logo-section">
            <?php if ($loginLogo && file_exists(UPLOAD_PATH . 'theme/' . $loginLogo)): ?>
                <img src="<?php echo UPLOAD_URL . 'theme/' . htmlspecialchars($loginLogo); ?>" alt="Logo">
            <?php else: ?>
                <div class="default-logo">CMS Admin</div>
            <?php endif; ?>
        </div>
        
        <!-- Login Form -->
        <div class="login-form">
            <h2 class="form-title">Welcome Back</h2>
            
            <?php if (!isSystemInstalled()): ?>
                <div class="setup-info">
                    <strong>First Time Setup:</strong><br>
                    Default login credentials have been created:<br>
                    Username: <strong>admin</strong><br>
                    Password: <strong>admin123</strong><br>
                    <small>Please change these after first login!</small>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo Auth::generateCSRFToken(); ?>">
                
                <div class="form-group">
                    <label for="username">Username or Email</label>
                    <input type="text" id="username" name="username" required 
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <div class="form-group">
                    <label for="captcha">Enter Captcha Code</label>
                    <div class="captcha-group">
                        <div class="captcha-code"><?php echo $captcha_code; ?></div>
                        <input type="text" id="captcha" name="captcha" class="captcha-input" required 
                               placeholder="Enter code">
                    </div>
                </div>
                
                <button type="submit" name="login" class="btn">Sign In</button>
                
                <div class="forgot-password">
                    <a href="#" onclick="alert('Contact administrator to reset password.')">Forgot Password?</a>
                </div>
            </form>
        </div>
        
        <!-- Footer -->
        <div class="footer-text">
            By <a href="https://ydmultimedia.com" target="_blank">YD Multimedia</a> <?php echo date('Y'); ?>
        </div>
    </div>

    <script>
        // Auto-focus on username field
        document.getElementById('username').focus();
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;
            const captcha = document.getElementById('captcha').value.trim();
            
            if (!username || !password || !captcha) {
                e.preventDefault();
                alert('Please fill in all required fields.');
                return;
            }
            
            if (captcha.length !== 5) {
                e.preventDefault();
                alert('Please enter the 5-character captcha code.');
                return;
            }
        });
        
        // Clear error messages after 5 seconds
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s';
                setTimeout(() => alert.remove(), 500);
            }, 5000);
        });
    </script>
</body>
</html>
