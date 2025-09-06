<?php
/**
 * AJAX endpoints for maintenance operations
 * Handles backup, restore, email testing, and cache management
 */

require_once '../includes/auth.php';
require_once '../includes/backup.php';

header('Content-Type: application/json');

if (!isset($_POST['action'])) {
    echo json_encode(['success' => false, 'message' => 'No action specified']);
    exit;
}

$action = $_POST['action'];

try {
    switch ($action) {
        case 'create_backup':
            handleCreateBackup();
            break;
            
        case 'get_backups':
            handleGetBackups();
            break;
            
        case 'download_backup':
            handleDownloadBackup();
            break;
            
        case 'delete_backup':
            handleDeleteBackup();
            break;
            
        case 'restore_backup':
            handleRestoreBackup();
            break;
            
        case 'test_email':
            handleTestEmail();
            break;
            
        case 'clear_cache':
            handleClearCache();
            break;
            
        case 'get_database_stats':
            handleGetDatabaseStats();
            break;
            
        case 'get_cache_stats':
            handleGetCacheStats();
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

/**
 * Create database backup
 */
function handleCreateBackup() {
    global $pdo;
    
    $include_data = isset($_POST['include_data']) ? (bool)$_POST['include_data'] : true;
    
    $backup_manager = new BackupManager($pdo);
    $result = $backup_manager->createBackup($include_data);
    
    if ($result['success']) {
        $result['size_formatted'] = formatBytes($result['size']);
    }
    
    echo json_encode($result);
}

/**
 * Get list of backups
 */
function handleGetBackups() {
    global $pdo;
    
    $backup_manager = new BackupManager($pdo);
    $backups = $backup_manager->getBackupList();
    
    // Format the backup data for display
    foreach ($backups as &$backup) {
        $backup['size_formatted'] = formatBytes($backup['size']);
        $backup['created_formatted'] = date('M d, Y H:i', $backup['created']);
    }
    
    echo json_encode(['success' => true, 'backups' => $backups]);
}

/**
 * Download backup file
 */
function handleDownloadBackup() {
    global $pdo;
    
    if (!isset($_POST['filename'])) {
        echo json_encode(['success' => false, 'message' => 'Filename is required']);
        return;
    }
    
    $filename = $_POST['filename'];
    $backup_manager = new BackupManager($pdo);
    
    if ($backup_manager->downloadBackup($filename)) {
        // File download handled by BackupManager
        exit;
    } else {
        echo json_encode(['success' => false, 'message' => 'Backup file not found']);
    }
}

/**
 * Delete backup file
 */
function handleDeleteBackup() {
    global $pdo;
    
    if (!isset($_POST['filename'])) {
        echo json_encode(['success' => false, 'message' => 'Filename is required']);
        return;
    }
    
    $filename = $_POST['filename'];
    $backup_manager = new BackupManager($pdo);
    $result = $backup_manager->deleteBackup($filename);
    
    echo json_encode($result);
}

/**
 * Restore from backup
 */
function handleRestoreBackup() {
    global $pdo;
    
    if (!isset($_POST['filename'])) {
        echo json_encode(['success' => false, 'message' => 'Filename is required']);
        return;
    }
    
    $filename = $_POST['filename'];
    $backup_manager = new BackupManager($pdo);
    $result = $backup_manager->restoreBackup($filename);
    
    echo json_encode($result);
}

/**
 * Test email configuration
 */
function handleTestEmail() {
    global $pdo;
    
    // Get SMTP settings
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('smtp_host', 'smtp_port', 'smtp_username', 'smtp_password', 'admin_email')");
    $settings = [];
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    
    $email_tester = new EmailTester($settings);
    
    // Validate settings first
    $validation = $email_tester->validateSettings();
    if (!$validation['valid']) {
        echo json_encode([
            'success' => false, 
            'message' => 'Email configuration is incomplete: ' . implode(', ', $validation['errors'])
        ]);
        return;
    }
    
    // Get test email address
    $test_email = isset($_POST['test_email']) ? $_POST['test_email'] : $settings['admin_email'];
    
    if (empty($test_email)) {
        echo json_encode(['success' => false, 'message' => 'Test email address is required']);
        return;
    }
    
    $result = $email_tester->sendTestEmail($test_email);
    echo json_encode($result);
}

/**
 * Clear cache
 */
function handleClearCache() {
    $cache_manager = new CacheManager();
    $result = $cache_manager->clearAllCache();
    
    echo json_encode($result);
}

/**
 * Get database statistics
 */
function handleGetDatabaseStats() {
    global $pdo;
    
    $backup_manager = new BackupManager($pdo);
    $stats = $backup_manager->getDatabaseStats();
    
    // Format the statistics
    $stats['total_size_formatted'] = formatBytes($stats['total_size']);
    
    foreach ($stats['tables'] as &$table) {
        $table['size_formatted'] = formatBytes($table['size']);
        $table['rows_formatted'] = number_format($table['table_rows']);
    }
    
    echo json_encode(['success' => true, 'stats' => $stats]);
}

/**
 * Get cache statistics
 */
function handleGetCacheStats() {
    $cache_manager = new CacheManager();
    $stats = $cache_manager->getCacheStats();
    
    // Format the statistics
    $stats['total_size_formatted'] = formatBytes($stats['total_size']);
    $stats['file_count_formatted'] = number_format($stats['file_count']);
    
    if ($stats['oldest_file']) {
        $stats['oldest_file_formatted'] = date('M d, Y H:i', $stats['oldest_file']);
    }
    
    if ($stats['newest_file']) {
        $stats['newest_file_formatted'] = date('M d, Y H:i', $stats['newest_file']);
    }
    
    echo json_encode(['success' => true, 'stats' => $stats]);
}

/**
 * Format bytes to human readable format
 */
function formatBytes($size, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    for ($i = 0; $size > 1024 && $i < count($units) - 1; $i++) {
        $size /= 1024;
    }
    
    return round($size, $precision) . ' ' . $units[$i];
}
?>