<?php
if (!defined('CMS_ADMIN')) {
    die('Direct access not allowed');
}

class Auth {
    private static $sessionKey = 'cms_admin_user';
    
    /**
     * Attempt to log in a user
     */
    public static function login($username, $password) {
        try {
            $db = Database::getInstance();
            
            // Check login attempts first
            if (self::isLocked($username)) {
                return false;
            }
            
            // Find user by username or email
            $user = $db->fetch(
                "SELECT * FROM users WHERE (username = ? OR email = ?) AND status = 'active'",
                [$username, $username]
            );
            
            if (!$user) {
                self::recordFailedAttempt($username);
                return false;
            }
            
            // Verify password
            if (!password_verify($password, $user['password'])) {
                self::recordFailedAttempt($username);
                return false;
            }
            
            // Clear failed attempts and update last login
            self::clearFailedAttempts($user['id']);
            $db->query(
                "UPDATE users SET last_login = NOW(), login_attempts = 0, locked_until = NULL WHERE id = ?",
                [$user['id']]
            );
            
            // Start session
            self::startSession($user);
            
            return true;
            
        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Start user session
     */
    private static function startSession($user) {
        session_regenerate_id(true);
        $_SESSION[self::$sessionKey] = [
            'id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'full_name' => $user['full_name'],
            'role' => $user['role'],
            'login_time' => time()
        ];
        $_SESSION['last_activity'] = time();
    }
    
    /**
     * Check if user is logged in
     */
    public static function isLoggedIn() {
        if (!isset($_SESSION[self::$sessionKey])) {
            return false;
        }
        
        // Check session timeout
        if (isset($_SESSION['last_activity'])) {
            if (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
                self::logout();
                return false;
            }
            $_SESSION['last_activity'] = time();
        }
        
        return true;
    }
    
    /**
     * Get current user data
     */
    public static function getUser() {
        if (self::isLoggedIn()) {
            return $_SESSION[self::$sessionKey];
        }
        return null;
    }
    
    /**
     * Logout user
     */
    public static function logout() {
        unset($_SESSION[self::$sessionKey]);
        unset($_SESSION['last_activity']);
        session_destroy();
    }
    
    /**
     * Check if user account is locked due to failed attempts
     */
    private static function isLocked($username) {
        try {
            $db = Database::getInstance();
            $user = $db->fetch(
                "SELECT login_attempts, locked_until FROM users WHERE username = ? OR email = ?",
                [$username, $username]
            );
            
            if (!$user) {
                return false;
            }
            
            if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
                return true;
            }
            
            return $user['login_attempts'] >= MAX_LOGIN_ATTEMPTS;
            
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Record failed login attempt
     */
    private static function recordFailedAttempt($username) {
        try {
            $db = Database::getInstance();
            $user = $db->fetch(
                "SELECT id, login_attempts FROM users WHERE username = ? OR email = ?",
                [$username, $username]
            );
            
            if ($user) {
                $attempts = $user['login_attempts'] + 1;
                $lockedUntil = null;
                
                if ($attempts >= MAX_LOGIN_ATTEMPTS) {
                    $lockedUntil = date('Y-m-d H:i:s', time() + LOCKOUT_TIME);
                }
                
                $db->query(
                    "UPDATE users SET login_attempts = ?, locked_until = ? WHERE id = ?",
                    [$attempts, $lockedUntil, $user['id']]
                );
            }
        } catch (Exception $e) {
            error_log("Failed to record login attempt: " . $e->getMessage());
        }
    }
    
    /**
     * Clear failed login attempts
     */
    private static function clearFailedAttempts($userId) {
        try {
            $db = Database::getInstance();
            $db->query(
                "UPDATE users SET login_attempts = 0, locked_until = NULL WHERE id = ?",
                [$userId]
            );
        } catch (Exception $e) {
            error_log("Failed to clear login attempts: " . $e->getMessage());
        }
    }
    
    /**
     * Generate CSRF token
     */
    public static function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Validate CSRF token
     */
    public static function validateCSRFToken($token) {
        if (!isset($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Sanitize input
     */
    public static function sanitizeInput($input) {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Check if user has permission
     */
    public static function hasPermission($permission) {
        $user = self::getUser();
        if (!$user) {
            return false;
        }
        
        // Admin has all permissions
        if ($user['role'] === 'admin') {
            return true;
        }
        
        // Define role permissions
        $permissions = [
            'editor' => ['manage_content', 'manage_modules', 'manage_categories'],
            'author' => ['manage_content'],
            'subscriber' => []
        ];
        
        $userPermissions = $permissions[$user['role']] ?? [];
        return in_array($permission, $userPermissions);
    }
    
    /**
     * Require login - redirect if not logged in
     */
    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            header('Location: ' . ADMIN_URL . 'index.php');
            exit;
        }
    }
    
    /**
     * Require permission - show error if no permission
     */
    public static function requirePermission($permission) {
        self::requireLogin();
        if (!self::hasPermission($permission)) {
            die('Access denied. You do not have permission to access this resource.');
        }
    }
}
?>
