<?php
// Prevent direct access
if (!defined('CMS_ADMIN')) {
    die('Access denied');
}

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'getdmenu_menucms');
define('DB_USER', 'getdmenu_ydmultim');
define('DB_PASS', '1921680@Gdm809');
define('DB_CHARSET', 'utf8mb4');

// Security Configuration
define('ADMIN_SESSION_NAME', 'cms_admin_session');
define('ADMIN_COOKIE_LIFETIME', 3600 * 24 * 7);
define('LOGIN_ATTEMPTS_LIMIT', 5);
define('LOGIN_LOCKOUT_TIME', 900);

// File Upload Configuration
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024);
define('ALLOWED_IMAGE_TYPES', 'jpg,jpeg,png,gif,webp');
define('ALLOWED_FILE_TYPES', 'jpg,jpeg,png,gif,webp,pdf,doc,docx,txt');

// Path Configuration
define('ADMIN_PATH', dirname(__DIR__));
define('ROOT_PATH', dirname(ADMIN_PATH));
define('UPLOADS_PATH', ROOT_PATH . '/uploads');
define('CACHE_PATH', ROOT_PATH . '/cache');
define('LOGS_PATH', ROOT_PATH . '/logs');

// URL Configuration
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$script_dir = dirname(dirname($_SERVER['SCRIPT_NAME']));
if ($script_dir === '/' || $script_dir === '\\') $script_dir = '';
define('BASE_URL', $protocol . '://' . $host . $script_dir);
define('ADMIN_URL', BASE_URL . '/admin');
define('UPLOADS_URL', BASE_URL . '/uploads');

// System Configuration
define('CMS_VERSION', '1.0.0');
define('DEBUG_MODE', false);
define('TIMEZONE', 'UTC');

// Database Connection
try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES ' . DB_CHARSET
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    $pdo->exec('SET time_zone = "+00:00"');
    
} catch (PDOException $e) {
    if (DEBUG_MODE) {
        die('Database connection failed: ' . $e->getMessage());
    } else {
        die('Database connection failed. Please check your configuration.');
    }
}

// Error reporting
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

date_default_timezone_set(TIMEZONE);

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
ini_set('session.use_strict_mode', 1);
ini_set('session.name', ADMIN_SESSION_NAME);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>