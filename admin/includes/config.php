<?php
if (!defined('CMS_ADMIN')) {
    die('Direct access not allowed');
}

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'getdmenu_menucms');
define('DB_USER', 'getdmenu_ydmultim');
define('DB_PASS', '1921680@Gdm809');
define('DB_CHARSET', 'utf8mb4');

// File Upload Configuration
define('UPLOAD_PATH', dirname(dirname(dirname(__FILE__))) . '/uploads/');
define('UPLOAD_URL', '/cms_project/uploads/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB

// Admin Configuration
define('ADMIN_PATH', dirname(dirname(__FILE__)) . '/');
define('ADMIN_URL', '/cms_project/admin/');
define('ROOT_PATH', dirname(dirname(dirname(__FILE__))) . '/');
define('ROOT_URL', '/cms_project/');

// Security Configuration
define('SESSION_TIMEOUT', 3600); // 1 hour
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900); // 15 minutes

// Debug mode (set to false in production)
define('DEBUG_MODE', true);

// Error reporting
if (DEBUG_MODE) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

// Database Connection Class
class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        } catch (PDOException $e) {
            if (DEBUG_MODE) {
                die("Connection failed: " . $e->getMessage());
            } else {
                die("Database connection failed. Please try again later.");
            }
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    public function query($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            if (DEBUG_MODE) {
                throw new Exception("Query failed: " . $e->getMessage() . " SQL: " . $sql);
            } else {
                throw new Exception("Database query failed");
            }
        }
    }
    
    public function fetchAll($sql, $params = []) {
        return $this->query($sql, $params)->fetchAll();
    }
    
    public function fetch($sql, $params = []) {
        return $this->query($sql, $params)->fetch();
    }
    
    public function execute($sql, $params = []) {
        return $this->query($sql, $params)->rowCount();
    }
    
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }
}

// CMS Core Class
class CMS {
    private static $settings = null;
    
    public static function getSetting($key, $default = null) {
        if (self::$settings === null) {
            self::loadSettings();
        }
        return self::$settings[$key] ?? $default;
    }
    
    public static function getSettings() {
        if (self::$settings === null) {
            self::loadSettings();
        }
        return self::$settings;
    }
    
    private static function loadSettings() {
        try {
            $db = Database::getInstance();
            $stmt = $db->query("SELECT setting_key, setting_value FROM site_settings");
            self::$settings = [];
            while ($row = $stmt->fetch()) {
                self::$settings[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Exception $e) {
            self::$settings = [
                'site_name' => 'CMS Admin',
                'site_email' => 'admin@localhost'
            ];
        }
    }
    
    public static function getThemeSettings() {
        try {
            $db = Database::getInstance();
            $result = $db->fetch("SELECT * FROM theme_settings ORDER BY id DESC LIMIT 1");
            return $result ?: [];
        } catch (Exception $e) {
            return [];
        }
    }
    
    public static function setSetting($key, $value) {
        try {
            $db = Database::getInstance();
            $db->query(
                "INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) 
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)",
                [$key, $value]
            );
            // Update cached settings
            if (self::$settings !== null) {
                self::$settings[$key] = $value;
            }
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
    
    public static function sanitize($input) {
        if (is_array($input)) {
            foreach ($input as $key => $value) {
                $input[$key] = self::sanitize($value);
            }
            return $input;
        }
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
    
    public static function generateSlug($text) {
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
        $text = preg_replace('/[\s-]+/', '-', $text);
        return trim($text, '-');
    }
}

// Create upload directories if they don't exist
$uploadDirs = [
    UPLOAD_PATH,
    UPLOAD_PATH . 'products/',
    UPLOAD_PATH . 'categories/',
    UPLOAD_PATH . 'modules/',
    UPLOAD_PATH . 'theme/',
    UPLOAD_PATH . 'galleries/',
    ROOT_PATH . 'cache/',
    ROOT_PATH . 'logs/'
];

foreach ($uploadDirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}
?>
