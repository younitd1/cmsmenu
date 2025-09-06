<?php
define('ADMIN_ACCESS', true);
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$module_id = (int)($_POST['module_id'] ?? 0);
$direction = $_POST['direction'] ?? '';

if (!$module_id || !in_array($direction, ['up', 'down'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit();
}

try {
    // Get current module info
    $stmt = $pdo->prepare("SELECT position, sort_order FROM modules WHERE id = ?");
    $stmt->execute([$module_id]);
    $current_module = $stmt->fetch();
    
    if (!$current_module) {
        echo json_encode(['success' => false, 'message' => 'Module not found']);
        exit();
    }
    
    $current_position = $current_module['position'];
    $current_order = $current_module['sort_order'];
    
    if ($direction === 'up') {
        // Find the module with the next lower sort_order in the same position
        $stmt = $pdo->prepare("
            SELECT id, sort_order 
            FROM modules 
            WHERE position = ? AND sort_order < ? 
            ORDER BY sort_order DESC 
            LIMIT 1
        ");
        $stmt->execute([$current_position, $current_order]);
        $swap_module = $stmt->fetch();
        
        if (!$swap_module) {
            echo json_encode(['success' => false, 'message' => 'Module is already at the top']);
            exit();
        }
    } else {
        // Find the module with the next higher sort_order in the same position
        $stmt = $pdo->prepare("
            SELECT id, sort_order 
            FROM modules 
            WHERE position = ? AND sort_order > ? 
            ORDER BY sort_order ASC 
            LIMIT 1
        ");
        $stmt->execute([$current_position, $current_order]);
        $swap_module = $stmt->fetch();
        
        if (!$swap_module) {
            echo json_encode(['success' => false, 'message' => 'Module is already at the bottom']);
            exit();
        }
    }
    
    // Begin transaction
    $pdo->beginTransaction();
    
    // Swap the sort orders
    $stmt1 = $pdo->prepare("UPDATE modules SET sort_order = ? WHERE id = ?");
    $stmt1->execute([$swap_module['sort_order'], $module_id]);
    
    $stmt2 = $pdo->prepare("UPDATE modules SET sort_order = ? WHERE id = ?");
    $stmt2->execute([$current_order, $swap_module['id']]);
    
    // Commit transaction
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'Module order updated successfully']);
    
} catch (Exception $e) {
    // Rollback transaction on error
    if ($pdo->inTransaction()) {
        $pdo->rollback();
    }
    
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>