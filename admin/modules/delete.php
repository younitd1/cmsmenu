<?php
define('CMS_ADMIN', true);
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Check if user has permission to delete modules
if (!isset($_SESSION['admin_role']) || !in_array($_SESSION['admin_role'], ['admin'])) {
    $_SESSION['error'] = 'You do not have permission to delete modules.';
    header('Location: index.php');
    exit;
}

$module_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$module_id) {
    $_SESSION['error'] = 'Invalid module ID.';
    header('Location: index.php');
    exit;
}

// Check if module exists
try {
    $stmt = $pdo->prepare("SELECT * FROM modules WHERE id = ?");
    $stmt->execute([$module_id]);
    $module = $stmt->fetch();
    
    if (!$module) {
        $_SESSION['error'] = 'Module not found.';
        header('Location: index.php');
        exit;
    }
} catch (Exception $e) {
    $_SESSION['error'] = 'Error finding module: ' . $e->getMessage();
    header('Location: index.php');
    exit;
}

// Handle deletion
if ($_POST && isset($_POST['confirm_delete'])) {
    try {
        $pdo->beginTransaction();
        
        // Delete module files if they exist
        $module_files = [];
        
        // Check for image files
        if ($module['image'] && file_exists(UPLOADS_PATH . '/modules/' . $module['image'])) {
            $module_files[] = UPLOADS_PATH . '/modules/' . $module['image'];
        }
        
        // Check for additional files in module content
        if ($module['content']) {
            // Look for file references in content (basic implementation)
            preg_match_all('/uploads\/modules\/([^"\'>\s]+)/', $module['content'], $matches);
            if (!empty($matches[1])) {
                foreach ($matches[1] as $filename) {
                    $file_path = UPLOADS_PATH . '/modules/' . $filename;
                    if (file_exists($file_path) && !in_array($file_path, $module_files)) {
                        $module_files[] = $file_path;
                    }
                }
            }
        }
        
        // Delete the module from database first
        $stmt = $pdo->prepare("DELETE FROM modules WHERE id = ?");
        $stmt->execute([$module_id]);
        
        // If database deletion successful, delete files
        foreach ($module_files as $file_path) {
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
        
        $pdo->commit();
        
        // Log the action
        logAdminAction('Delete Module', "Module ID: {$module_id}, Name: {$module['name']}, Type: {$module['type']}");
        
        $_SESSION['success'] = 'Module deleted successfully.';
        header('Location: index.php');
        exit;
        
    } catch (Exception $e) {
        $pdo->rollback();
        $_SESSION['error'] = 'Error deleting module: ' . $e->getMessage();
        header('Location: index.php');
        exit;
    }
}

require_once '../includes/header.php';
?>

<div class="admin-content">
    <div class="content-header">
        <h1 class="page-title">Delete Module</h1>
        <nav class="breadcrumb">
            <a href="../dashboard.php">Dashboard</a>
            <span class="separator">/</span>
            <a href="index.php">Modules</a>
            <span class="separator">/</span>
            <span>Delete Module</span>
        </nav>
    </div>
    
    <div class="content-body">
        <div class="card">
            <div class="card-header">
                <h3>Confirm Module Deletion</h3>
            </div>
            
            <div class="card-body">
                <div class="delete-confirmation">
                    <div class="alert alert-danger">
                        <h4><i class="icon-warning"></i> Critical Warning: This action cannot be undone!</h4>
                        <p>You are about to permanently delete the following module. This will affect your website's front-end display if the module is currently active.</p>
                    </div>
                    
                    <div class="module-details">
                        <div class="module-preview">
                            <?php if ($module['image']): ?>
                                <img src="<?php echo UPLOADS_URL; ?>/modules/<?php echo h($module['image']); ?>" alt="Module Image" class="module-image">
                            <?php else: ?>
                                <div class="no-image module-type-<?php echo h($module['type']); ?>">
                                    <?php
                                    $type_icons = [
                                        'text' => 'icon-text',
                                        'image' => 'icon-image',
                                        'gallery' => 'icon-grid',
                                        'video' => 'icon-play',
                                        'html' => 'icon-code',
                                        'slider' => 'icon-carousel'
                                    ];
                                    $icon = $type_icons[$module['type']] ?? 'icon-module';
                                    ?>
                                    <i class="<?php echo $icon; ?>"></i>
                                    <span><?php echo ucfirst(h($module['type'])); ?> Module</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="module-info">
                            <h4><?php echo h($module['name']); ?></h4>
                            <p class="module-meta">
                                <strong>Type:</strong> <?php echo ucfirst(h($module['type'])); ?><br>
                                <strong>Status:</strong> 
                                <span class="status <?php echo $module['is_active'] ? 'active' : 'inactive'; ?>">
                                    <?php echo $module['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span><br>
                                <strong>Position:</strong> <?php echo ucfirst(h($module['position'])); ?><br>
                                <strong>Sort Order:</strong> <?php echo (int)$module['sort_order']; ?><br>
                                <strong>Created:</strong> <?php echo date('M j, Y g:i A', strtotime($module['created_at'])); ?>
                            </p>
                            
                            <?php if ($module['description']): ?>
                                <div class="module-description">
                                    <strong>Description:</strong>
                                    <p><?php echo nl2br(h(substr($module['description'], 0, 200))); ?><?php echo strlen($module['description']) > 200 ? '...' : ''; ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="impact-warning">
                        <?php if ($module['is_active']): ?>
                            <div class="alert alert-warning">
                                <h5><i class="icon-alert-triangle"></i> Active Module Warning</h5>
                                <p>This module is currently <strong>ACTIVE</strong> and visible on your website. Deleting it will immediately remove the content from the front-end.</p>
                            </div>
                        <?php endif; ?>
                        
                        <h5>What will be deleted:</h5>
                        <ul>
                            <li>Module configuration and content</li>
                            <li>Module description and settings</li>
                            <?php if ($module['image']): ?>
                                <li>Module image file</li>
                            <?php endif; ?>
                            <?php if ($module['content']): ?>
                                <li>All module content data</li>
                                <?php
                                // Check for embedded files
                                preg_match_all('/uploads\/modules\/([^"\'>\s]+)/', $module['content'], $matches);
                                if (!empty($matches[1])):
                                ?>
                                    <li>Associated files (<?php echo count($matches[1]); ?> files found in content)</li>
                                <?php endif; ?>
                            <?php endif; ?>
                            <li>Module positioning and display settings</li>
                        </ul>
                        
                        <?php if ($module['is_active']): ?>
                            <div class="recommendation">
                                <strong>Recommendation:</strong> Consider deactivating the module first to preview how your site will look without it, then return here to delete if you're sure.
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <form method="POST" class="delete-form">
                        <input type="hidden" name="confirm_delete" value="1">
                        
                        <div class="form-actions">
                            <a href="index.php" class="btn btn-gray">
                                <i class="icon-arrow-left"></i> Cancel
                            </a>
                            <?php if ($module['is_active']): ?>
                                <a href="edit.php?id=<?php echo $module_id; ?>" class="btn btn-blue">
                                    <i class="icon-settings"></i> Deactivate First
                                </a>
                            <?php endif; ?>
                            <button type="submit" class="btn btn-red" onclick="return confirm('Are you absolutely sure you want to delete this module? This action cannot be undone and may affect your website display.')">
                                <i class="icon-trash"></i> Delete Module
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.delete-confirmation {
    max-width: 900px;
}

.module-details {
    display: flex;
    gap: 20px;
    margin: 20px 0;
    padding: 20px;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    background: #f8f9fa;
}

.module-preview {
    flex-shrink: 0;
}

.module-image {
    width: 120px;
    height: 120px;
    object-fit: cover;
    border-radius: 8px;
    border: 1px solid #ddd;
}

.no-image {
    width: 120px;
    height: 120px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    border: 1px solid #ddd;
    border-radius: 8px;
    color: #666;
    font-size: 12px;
    text-align: center;
}

.module-type-text { background: linear-gradient(135deg, #74b9ff, #0984e3); color: white; }
.module-type-image { background: linear-gradient(135deg, #00b894, #00cec9); color: white; }
.module-type-gallery { background: linear-gradient(135deg, #fd79a8, #e84393); color: white; }
.module-type-video { background: linear-gradient(135deg, #fdcb6e, #e17055); color: white; }
.module-type-html { background: linear-gradient(135deg, #6c5ce7, #a29bfe); color: white; }
.module-type-slider { background: linear-gradient(135deg, #fd79a8, #fdcb6e); color: white; }

.no-image i {
    font-size: 28px;
    margin-bottom: 8px;
}

.module-info {
    flex: 1;
}

.module-info h4 {
    margin: 0 0 15px 0;
    color: #333;
}

.module-meta {
    line-height: 1.6;
    color: #666;
    margin-bottom: 15px;
}

.status {
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: bold;
    text-transform: uppercase;
}

.status.active {
    background: #d4edda;
    color: #155724;
}

.status.inactive {
    background: #f8d7da;
    color: #721c24;
}

.module-description {
    margin-top: 15px;
}

.module-description p {
    margin: 5px 0 0 0;
    color: #555;
    font-size: 14px;
}

.impact-warning {
    margin: 20px 0;
}

.impact-warning h5 {
    margin: 15px 0 10px 0;
    color: #856404;
}

.impact-warning ul {
    margin: 0;
    padding-left: 20px;
    color: #666;
}

.impact-warning li {
    margin-bottom: 5px;
}

.recommendation {
    margin: 15px 0;
    padding: 12px;
    background: #e7f3ff;
    border: 1px solid #b3d7ff;
    border-radius: 4px;
    color: #0c5460;
}

.alert {
    padding: 12px 16px;
    margin-bottom: 20px;
    border-radius: 4px;
    border: 1px solid;
}

.alert-danger {
    background-color: #f8d7da;
    color: #721c24;
    border-color: #f5c6cb;
}

.alert-warning {
    background-color: #fff3cd;
    color: #856404;
    border-color: #ffeaa7;
}

.alert h4, .alert h5 {
    margin: 0 0 8px 0;
}

.alert i {
    margin-right: 8px;
}

.delete-form {
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #e0e0e0;
}

.form-actions {
    display: flex;
    gap: 12px;
    justify-content: flex-end;
}

.btn {
    padding: 12px 24px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
}

.btn-gray {
    background-color: #6c757d;
    color: white;
}

.btn-gray:hover {
    background-color: #5a6268;
}

.btn-blue {
    background-color: #007bff;
    color: white;
}

.btn-blue:hover {
    background-color: #0056b3;
}

.btn-red {
    background-color: #dc3545;
    color: white;
}

.btn-red:hover {
    background-color: #c82333;
}

/* Mobile responsive */
@media (max-width: 768px) {
    .module-details {
        flex-direction: column;
        text-align: center;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
        justify-content: center;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>