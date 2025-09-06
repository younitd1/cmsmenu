<?php
require_once '../../includes/auth.php';

header('Content-Type: application/json');

try {
    $stats = [
        'tables' => [],
        'database_size' => 0
    ];
    
    // Get all tables and their row counts
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($tables as $table) {
        try {
            $count_stmt = $pdo->query("SELECT COUNT(*) FROM `{$table}`");
            $count = $count_stmt->fetchColumn();
            $stats['tables'][$table] = number_format($count);
        } catch (Exception $e) {
            $stats['tables'][$table] = 'Error';
        }
    }
    
    // Get database size
    try {
        $size_stmt = $pdo->prepare("
            SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS 'Database Size (MB)'
            FROM information_schema.tables
            WHERE table_schema = ?
        ");
        $size_stmt->execute([DB_NAME]);
        $database_size = $size_stmt->fetchColumn();
        $stats['database_size'] = $database_size ? $database_size . ' MB' : 'Unknown';
    } catch (Exception $e) {
        $stats['database_size'] = 'Unknown';
    }
    
    // Get additional table information
    try {
        $table_info_stmt = $pdo->prepare("
            SELECT 
                table_name,
                ROUND(((data_length + index_length) / 1024 / 1024), 2) AS 'Size (MB)',
                table_rows,
                AUTO_INCREMENT as next_id
            FROM information_schema.tables
            WHERE table_schema = ?
            ORDER BY (data_length + index_length) DESC
        ");
        $table_info_stmt->execute([DB_NAME]);
        $table_info = $table_info_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $stats['table_details'] = $table_info;
    } catch (Exception $e) {
        $stats['table_details'] = [];
    }
    
    echo json_encode(['success' => true, 'stats' => $stats]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}