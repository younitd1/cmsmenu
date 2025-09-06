<?php
/**
 * Database Backup and Restore System
 * Handles database backup creation and restoration
 */

class BackupManager {
    private $pdo;
    private $backup_dir;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->backup_dir = '../../backups/';
        
        // Create backup directory if it doesn't exist
        if (!is_dir($this->backup_dir)) {
            mkdir($this->backup_dir, 0755, true);
        }
    }
    
    /**
     * Create a database backup
     */
    public function createBackup($include_data = true) {
        try {
            $timestamp = date('Y-m-d_H-i-s');
            $filename = "backup_{$timestamp}.sql";
            $filepath = $this->backup_dir . $filename;
            
            $backup_content = $this->generateBackupSQL($include_data);
            
            if (file_put_contents($filepath, $backup_content)) {
                return [
                    'success' => true,
                    'filename' => $filename,
                    'filepath' => $filepath,
                    'size' => filesize($filepath),
                    'message' => 'Backup created successfully'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to write backup file'
                ];
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Backup failed: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Generate SQL backup content
     */
    private function generateBackupSQL($include_data = true) {
        $sql = "-- Database Backup\n";
        $sql .= "-- Generated on: " . date('Y-m-d H:i:s') . "\n";
        $sql .= "-- MySQL Version: " . $this->pdo->query('SELECT VERSION()')->fetchColumn() . "\n\n";
        
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\n";
        $sql .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
        $sql .= "SET AUTOCOMMIT = 0;\n";
        $sql .= "START TRANSACTION;\n\n";
        
        // Get all tables
        $tables = $this->getTables();
        
        foreach ($tables as $table) {
            $sql .= $this->getTableStructure($table);
            
            if ($include_data) {
                $sql .= $this->getTableData($table);
            }
            
            $sql .= "\n";
        }
        
        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
        $sql .= "COMMIT;\n";
        
        return $sql;
    }
    
    /**
     * Get all tables in database
     */
    private function getTables() {
        $stmt = $this->pdo->query("SHOW TABLES");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    /**
     * Get table structure
     */
    private function getTableStructure($table) {
        $sql = "-- Table structure for `{$table}`\n";
        $sql .= "DROP TABLE IF EXISTS `{$table}`;\n";
        
        $stmt = $this->pdo->query("SHOW CREATE TABLE `{$table}`");
        $row = $stmt->fetch(PDO::FETCH_NUM);
        $sql .= $row[1] . ";\n\n";
        
        return $sql;
    }
    
    /**
     * Get table data
     */
    private function getTableData($table) {
        $sql = "-- Data for table `{$table}`\n";
        
        $stmt = $this->pdo->query("SELECT * FROM `{$table}`");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($rows)) {
            return $sql . "-- No data in table\n\n";
        }
        
        $columns = array_keys($rows[0]);
        $sql .= "INSERT INTO `{$table}` (`" . implode('`, `', $columns) . "`) VALUES\n";
        
        $values = [];
        foreach ($rows as $row) {
            $escaped_values = [];
            foreach ($row as $value) {
                if ($value === null) {
                    $escaped_values[] = 'NULL';
                } else {
                    $escaped_values[] = $this->pdo->quote($value);
                }
            }
            $values[] = '(' . implode(', ', $escaped_values) . ')';
        }
        
        $sql .= implode(",\n", $values) . ";\n\n";
        
        return $sql;
    }
    
    /**
     * Get list of existing backups
     */
    public function getBackupList() {
        $backups = [];
        $files = glob($this->backup_dir . 'backup_*.sql');
        
        foreach ($files as $file) {
            $filename = basename($file);
            $backups[] = [
                'filename' => $filename,
                'size' => filesize($file),
                'created' => filemtime($file),
                'path' => $file
            ];
        }
        
        // Sort by creation date (newest first)
        usort($backups, function($a, $b) {
            return $b['created'] - $a['created'];
        });
        
        return $backups;
    }
    
    /**
     * Delete a backup file
     */
    public function deleteBackup($filename) {
        $filepath = $this->backup_dir . $filename;
        
        if (!file_exists($filepath)) {
            return ['success' => false, 'message' => 'Backup file not found'];
        }
        
        if (unlink($filepath)) {
            return ['success' => true, 'message' => 'Backup deleted successfully'];
        } else {
            return ['success' => false, 'message' => 'Failed to delete backup file'];
        }
    }
    
    /**
     * Download a backup file
     */
    public function downloadBackup($filename) {
        $filepath = $this->backup_dir . $filename;
        
        if (!file_exists($filepath)) {
            return false;
        }
        
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($filepath));
        
        readfile($filepath);
        return true;
    }
    
    /**
     * Restore from backup (basic implementation)
     */
    public function restoreBackup($filename) {
        $filepath = $this->backup_dir . $filename;
        
        if (!file_exists($filepath)) {
            return ['success' => false, 'message' => 'Backup file not found'];
        }
        
        try {
            $sql_content = file_get_contents($filepath);
            
            // Split into individual queries
            $queries = $this->splitSQLQueries($sql_content);
            
            $this->pdo->beginTransaction();
            
            foreach ($queries as $query) {
                if (!empty(trim($query))) {
                    $this->pdo->exec($query);
                }
            }
            
            $this->pdo->commit();
            
            return ['success' => true, 'message' => 'Database restored successfully'];
            
        } catch (Exception $e) {
            $this->pdo->rollback();
            return ['success' => false, 'message' => 'Restore failed: ' . $e->getMessage()];
        }
    }
    
    /**
     * Split SQL content into individual queries
     */
    private function splitSQLQueries($sql) {
        // Simple query splitter - can be improved for complex cases
        $queries = explode(";\n", $sql);
        return array_filter($queries, function($query) {
            return !empty(trim($query)) && !preg_match('/^--/', trim($query));
        });
    }
    
    /**
     * Get database statistics
     */
    public function getDatabaseStats() {
        $stats = [];
        
        // Get table count and sizes
        $stmt = $this->pdo->query("
            SELECT 
                COUNT(*) as table_count,
                SUM(data_length + index_length) as total_size
            FROM information_schema.tables 
            WHERE table_schema = DATABASE()
        ");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $stats['table_count'] = $result['table_count'];
        $stats['total_size'] = $result['total_size'] ?: 0;
        
        // Get individual table stats
        $stmt = $this->pdo->query("
            SELECT 
                table_name,
                table_rows,
                data_length + index_length as size
            FROM information_schema.tables 
            WHERE table_schema = DATABASE()
            ORDER BY size DESC
        ");
        $stats['tables'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return $stats;
    }
}

/**
 * Email Testing System
 */
class EmailTester {
    private $smtp_settings;
    
    public function __construct($smtp_settings) {
        $this->smtp_settings = $smtp_settings;
    }
    
    /**
     * Send test email
     */
    public function sendTestEmail($recipient_email) {
        try {
            $subject = 'CMS Email Test - ' . date('Y-m-d H:i:s');
            $message = $this->getTestEmailTemplate();
            
            if ($this->sendEmail($recipient_email, $subject, $message)) {
                return ['success' => true, 'message' => 'Test email sent successfully'];
            } else {
                return ['success' => false, 'message' => 'Failed to send test email'];
            }
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Email test failed: ' . $e->getMessage()];
        }
    }
    
    /**
     * Send email using configured SMTP settings
     */
    private function sendEmail($to, $subject, $message) {
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . $this->smtp_settings['smtp_username'],
            'Reply-To: ' . $this->smtp_settings['smtp_username'],
            'X-Mailer: PHP/' . phpversion()
        ];
        
        // For production, you would use PHPMailer or similar
        // This is a basic implementation
        return mail($to, $subject, $message, implode("\r\n", $headers));
    }
    
    /**
     * Get test email template
     */
    private function getTestEmailTemplate() {
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>CMS Email Test</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #007bff; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f8f9fa; }
                .footer { text-align: center; padding: 10px; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>CMS Email Test</h1>
                </div>
                <div class="content">
                    <h2>Email Configuration Test</h2>
                    <p>This is a test email to verify that your CMS email configuration is working correctly.</p>
                    
                    <p><strong>Test Details:</strong></p>
                    <ul>
                        <li>Sent at: ' . date('Y-m-d H:i:s') . '</li>
                        <li>Server: ' . $_SERVER['SERVER_NAME'] . '</li>
                        <li>PHP Version: ' . phpversion() . '</li>
                    </ul>
                    
                    <p>If you received this email, your SMTP configuration is working properly!</p>
                </div>
                <div class="footer">
                    <p>This email was sent from your CMS system.</p>
                </div>
            </div>
        </body>
        </html>
        ';
    }
    
    /**
     * Validate SMTP settings
     */
    public function validateSettings() {
        $errors = [];
        
        if (empty($this->smtp_settings['smtp_host'])) {
            $errors[] = 'SMTP host is required';
        }
        
        if (empty($this->smtp_settings['smtp_port']) || !is_numeric($this->smtp_settings['smtp_port'])) {
            $errors[] = 'Valid SMTP port is required';
        }
        
        if (empty($this->smtp_settings['smtp_username'])) {
            $errors[] = 'SMTP username is required';
        }
        
        if (empty($this->smtp_settings['smtp_password'])) {
            $errors[] = 'SMTP password is required';
        }
        
        if (!filter_var($this->smtp_settings['smtp_username'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'SMTP username should be a valid email address';
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
}

/**
 * Cache Management System
 */
class CacheManager {
    private $cache_dir;
    
    public function __construct() {
        $this->cache_dir = '../../cache/';
        
        if (!is_dir($this->cache_dir)) {
            mkdir($this->cache_dir, 0755, true);
        }
    }
    
    /**
     * Clear all cache files
     */
    public function clearAllCache() {
        try {
            $files_deleted = 0;
            $total_size = 0;
            
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($this->cache_dir, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST
            );
            
            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $total_size += $file->getSize();
                    unlink($file->getRealPath());
                    $files_deleted++;
                } elseif ($file->isDir()) {
                    rmdir($file->getRealPath());
                }
            }
            
            return [
                'success' => true,
                'files_deleted' => $files_deleted,
                'space_freed' => $total_size,
                'message' => "Cleared {$files_deleted} cache files, freed " . $this->formatBytes($total_size)
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Cache clear failed: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Get cache statistics
     */
    public function getCacheStats() {
        $stats = [
            'file_count' => 0,
            'total_size' => 0,
            'oldest_file' => null,
            'newest_file' => null
        ];
        
        if (!is_dir($this->cache_dir)) {
            return $stats;
        }
        
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->cache_dir, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        
        $oldest_time = PHP_INT_MAX;
        $newest_time = 0;
        
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $stats['file_count']++;
                $stats['total_size'] += $file->getSize();
                
                $mtime = $file->getMTime();
                if ($mtime < $oldest_time) {
                    $oldest_time = $mtime;
                    $stats['oldest_file'] = $mtime;
                }
                if ($mtime > $newest_time) {
                    $newest_time = $mtime;
                    $stats['newest_file'] = $mtime;
                }
            }
        }
        
        return $stats;
    }
    
    /**
     * Format bytes to human readable format
     */
    private function formatBytes($size, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $size > 1024 && $i < count($units) - 1; $i++) {
            $size /= 1024;
        }
        
        return round($size, $precision) . ' ' . $units[$i];
    }
}
?>