<?php
require_once '../../includes/auth.php';

header('Content-Type: application/json');

$cache_dir = '../../../cache';
if (!file_exists($cache_dir)) {
    mkdir($cache_dir, 0755, true);
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'clear':
            clearCache();
            break;
            
        case 'stats':
            getCacheStats();
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function clearCache() {
    global $cache_dir;
    
    $files_removed = 0;
    $total_size = 0;
    
    // Define cache subdirectories
    $cache_dirs = [
        $cache_dir,
        $cache_dir . '/templates',
        $cache_dir . '/images',
        $cache_dir . '/pages',
        $cache_dir . '/assets'
    ];
    
    foreach ($cache_dirs as $dir) {
        if (file_exists($dir)) {
            $files_removed += clearDirectory($dir);
        }
    }
    
    // Also clear PHP opcache if available
    if (function_exists('opcache_reset')) {
        opcache_reset();
    }
    
    echo json_encode([
        'success' => true,
        'files_removed' => $files_removed,
        'message' => "Successfully cleared cache. {$files_removed} files removed."
    ]);
}

function clearDirectory($dir) {
    $files_removed = 0;
    
    if (!is_dir($dir)) {
        return 0;
    }
    
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    
    foreach ($iterator as $file) {
        if ($file->isFile()) {
            // Skip .htaccess and index.php files
            if (in_array($file->getFilename(), ['.htaccess', 'index.php', '.gitkeep'])) {
                continue;
            }
            
            if (unlink($file->getPathname())) {
                $files_removed++;
            }
        } elseif ($file->isDir()) {
            // Remove empty directories (except the main cache dir)
            if ($file->getPathname() !== $dir) {
                @rmdir($file->getPathname());
            }
        }
    }
    
    return $files_removed;
}

function getCacheStats() {
    global $cache_dir;
    
    $stats = [
        'total_files' => 0,
        'total_size' => 0,
        'oldest_file' => null,
        'newest_file' => null
    ];
    
    if (!file_exists($cache_dir)) {
        echo json_encode([
            'success' => true,
            'stats' => [
                'total_files' => 0,
                'total_size' => formatBytes(0),
                'oldest_file' => 'No cache files'
            ]
        ]);
        return;
    }
    
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($cache_dir, RecursiveDirectoryIterator::SKIP_DOTS)
    );
    
    $oldest_time = null;
    $newest_time = null;
    
    foreach ($iterator as $file) {
        if ($file->isFile()) {
            // Skip system files
            if (in_array($file->getFilename(), ['.htaccess', 'index.php', '.gitkeep'])) {
                continue;
            }
            
            $stats['total_files']++;
            $stats['total_size'] += $file->getSize();
            
            $file_time = $file->getMTime();
            
            if ($oldest_time === null || $file_time < $oldest_time) {
                $oldest_time = $file_time;
            }
            
            if ($newest_time === null || $file_time > $newest_time) {
                $newest_time = $file_time;
            }
        }
    }
    
    // Format the results
    $stats['total_size'] = formatBytes($stats['total_size']);
    $stats['oldest_file'] = $oldest_time ? date('Y-m-d H:i:s', $oldest_time) : 'No files';
    $stats['newest_file'] = $newest_time ? date('Y-m-d H:i:s', $newest_time) : 'No files';
    
    echo json_encode(['success' => true, 'stats' => $stats]);
}

function formatBytes($size, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    for ($i = 0; $size >= 1024 && $i < count($units) - 1; $i++) {
        $size /= 1024;
    }
    
    return round($size, $precision) . ' ' . $units[$i];
}