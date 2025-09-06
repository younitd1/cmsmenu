<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'getdmenu_menucms');
define('DB_USER', 'getdmenu_ydmultim');
define('DB_PASS', '1921680@Gdm809');
define('DB_CHARSET', 'utf8mb4');

// Path Configuration
define('ROOT_PATH', __DIR__ . '/..');
define('INCLUDES_PATH', __DIR__);
define('ASSETS_PATH', ROOT_PATH . '/assets');
define('UPLOADS_PATH', ROOT_PATH . '/uploads');
define('CACHE_PATH', ROOT_PATH . '/cache');

// URL Configuration
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$script_dir = dirname($_SERVER['SCRIPT_NAME']);
if ($script_dir === '/' || $script_dir === '\\') $script_dir = '';
define('BASE_URL', $protocol . '://' . $host . $script_dir);
define('ASSETS_URL', BASE_URL . '/assets');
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
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
} catch (PDOException $e) {
    if (DEBUG_MODE) {
        die('Database connection failed: ' . $e->getMessage());
    } else {
        http_response_code(503);
        die('Website is temporarily unavailable.');
    }
}

date_default_timezone_set(TIMEZONE);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>