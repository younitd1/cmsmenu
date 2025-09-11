<?php
if (!defined('CMS_ADMIN')) {
    die('Direct access not allowed');
}

/**
 * Admin utility functions
 */

/**
 * Redirect with message
 */
function redirect($url, $message = '', $type = 'success') {
    if ($message) {
        $_SESSION['flash_message'] = $message;
        $_SESSION['flash_type'] = $type;
    }
    header('Location: ' . $url);
    exit;
}

/**
 * Display flash message
 */
function displayFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = $_SESSION['flash_type'] ?? 'info';
        
        echo '<div class="alert alert-' . htmlspecialchars($type) . ' alert-dismissible fade show" role="alert">';
        echo htmlspecialchars($message);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        echo '</div>';
        
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);
    }
}

/**
 * Format file size
 */
function formatFileSize($size) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $power = $size > 0 ? floor(log($size, 1024)) : 0;
    return number_format($size / pow(1024, $power), 2, '.', ',') . ' ' . $units[$power];
}

/**
 * Format date for display
 */
function formatDate($date, $format = 'M j, Y g:i A') {
    if (!$date || $date === '0000-00-00 00:00:00') {
        return 'Never';
    }
    return date($format, strtotime($date));
}

/**
 * Upload file with validation
 */
function uploadFile($file, $uploadDir, $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'], $maxSize = MAX_FILE_SIZE) {
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        throw new Exception('No file uploaded');
    }
    
    // Check file size
    if ($file['size'] > $maxSize) {
        throw new Exception('File size exceeds limit of ' . formatFileSize($maxSize));
    }
    
    // Check file type
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowedTypes)) {
        throw new Exception('File type not allowed. Allowed types: ' . implode(', ', $allowedTypes));
    }
    
    // Generate unique filename
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filepath = $uploadDir . $filename;
    
    // Ensure upload directory exists
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        throw new Exception('Failed to move uploaded file');
    }
    
    return $filename;
}

/**
 * Delete file safely
 */
function deleteFile($filepath) {
    if (file_exists($filepath) && is_file($filepath)) {
        return unlink($filepath);
    }
    return true;
}

/**
 * Generate breadcrumb navigation
 */
function generateBreadcrumb($items) {
    echo '<nav aria-label="breadcrumb">';
    echo '<ol class="breadcrumb">';
    
    $itemCount = count($items);
    foreach ($items as $index => $item) {
        $isLast = ($index === $itemCount - 1);
        
        echo '<li class="breadcrumb-item' . ($isLast ? ' active' : '') . '">';
        if (!$isLast && isset($item['url'])) {
            echo '<a href="' . htmlspecialchars($item['url']) . '">' . htmlspecialchars($item['title']) . '</a>';
        } else {
            echo htmlspecialchars($item['title']);
        }
        echo '</li>';
    }
    
    echo '</ol>';
    echo '</nav>';
}

/**
 * Generate pagination
 */
function generatePagination($currentPage, $totalPages, $baseUrl, $queryParams = []) {
    if ($totalPages <= 1) {
        return '';
    }
    
    $html = '<nav aria-label="Page navigation">';
    $html .= '<ul class="pagination justify-content-center">';
    
    // Previous button
    if ($currentPage > 1) {
        $prevUrl = $baseUrl . '?' . http_build_query(array_merge($queryParams, ['page' => $currentPage - 1]));
        $html .= '<li class="page-item"><a class="page-link" href="' . $prevUrl . '">Previous</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">Previous</span></li>';
    }
    
    // Page numbers
    $start = max(1, $currentPage - 2);
    $end = min($totalPages, $currentPage + 2);
    
    if ($start > 1) {
        $firstUrl = $baseUrl . '?' . http_build_query(array_merge($queryParams, ['page' => 1]));
        $html .= '<li class="page-item"><a class="page-link" href="' . $firstUrl . '">1</a></li>';
        if ($start > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }
    
    for ($i = $start; $i <= $end; $i++) {
        if ($i == $currentPage) {
            $html .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
        } else {
            $pageUrl = $baseUrl . '?' . http_build_query(array_merge($queryParams, ['page' => $i]));
            $html .= '<li class="page-item"><a class="page-link" href="' . $pageUrl . '">' . $i . '</a></li>';
        }
    }
    
    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        $lastUrl = $baseUrl . '?' . http_build_query(array_merge($queryParams, ['page' => $totalPages]));
        $html .= '<li class="page-item"><a class="page-link" href="' . $lastUrl . '">' . $totalPages . '</a></li>';
    }
    
    // Next button
    if ($currentPage < $totalPages) {
        $nextUrl = $baseUrl . '?' . http_build_query(array_merge($queryParams, ['page' => $currentPage + 1]));
        $html .= '<li class="page-item"><a class="page-link" href="' . $nextUrl . '">Next</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">Next</span></li>';
    }
    
    $html .= '</ul>';
    $html .= '</nav>';
    
    return $html;
}

/**
 * Validate email address
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Generate secure random string
 */
function generateRandomString($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Log admin action
 */
function logAdminAction($action, $details = '') {
    try {
        $user = Auth::getUser();
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'user_id' => $user['id'] ?? 0,
            'username' => $user['username'] ?? 'system',
            'action' => $action,
            'details' => $details,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ];
        
        $logFile = ROOT_PATH . 'logs/admin_actions.log';
        file_put_contents($logFile, json_encode($logEntry) . "\n", FILE_APPEND | LOCK_EX);
    } catch (Exception $e) {
        // Fail silently
    }
}

/**
 * Get system statistics
 */
function getSystemStats() {
    try {
        $db = Database::getInstance();
        
        $stats = [
            'total_products' => 0,
            'total_categories' => 0,
            'total_modules' => 0,
            'active_modules' => 0,
            'total_users' => 0
        ];
        
        // Count products
        $result = $db->fetch("SELECT COUNT(*) as count FROM products");
        $stats['total_products'] = $result['count'] ?? 0;
        
        // Count categories
        $result = $db->fetch("SELECT COUNT(*) as count FROM categories");
        $stats['total_categories'] = $result['count'] ?? 0;
        
        // Count modules
        $result = $db->fetch("SELECT COUNT(*) as count FROM modules");
        $stats['total_modules'] = $result['count'] ?? 0;
        
        // Count active modules
        $result = $db->fetch("SELECT COUNT(*) as count FROM modules WHERE is_active = 1");
        $stats['active_modules'] = $result['count'] ?? 0;
        
        // Count users
        $result = $db->fetch("SELECT COUNT(*) as count FROM users");
        $stats['total_users'] = $result['count'] ?? 0;
        
        return $stats;
        
    } catch (Exception $e) {
        return [
            'total_products' => 0,
            'total_categories' => 0,
            'total_modules' => 0,
            'active_modules' => 0,
            'total_users' => 0
        ];
    }
}

/**
 * Check if table exists
 */
function tableExists($tableName) {
    try {
        $db = Database::getInstance();
        $result = $db->fetch("SHOW TABLES LIKE ?", [$tableName]);
        return !empty($result);
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Check if system is properly installed
 */
function isSystemInstalled() {
    try {
        $requiredTables = ['users', 'site_settings', 'categories', 'products', 'modules'];
        
        foreach ($requiredTables as $table) {
            if (!tableExists($table)) {
                return false;
            }
        }
        
        // Check if admin user exists
        $db = Database::getInstance();
        $result = $db->fetch("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
        return ($result['count'] ?? 0) > 0;
        
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Create default admin user if none exists
 */
function createDefaultAdmin() {
    try {
        $db = Database::getInstance();
        
        // Check if admin exists
        $result = $db->fetch("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
        if (($result['count'] ?? 0) > 0) {
            return false; // Admin already exists
        }
        
        // Create default admin
        $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $db->query(
            "INSERT INTO users (username, email, password, full_name, role, status) VALUES (?, ?, ?, ?, ?, ?)",
            ['admin', 'admin@localhost.com', $hashedPassword, 'Administrator', 'admin', 'active']
        );
        
        return true;
        
    } catch (Exception $e) {
        return false;
    }
}
?>
