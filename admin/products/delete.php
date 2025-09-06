<?php
define('CMS_ADMIN', true);
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Check if user has permission to delete products
if (!isset($_SESSION['admin_role']) || !in_array($_SESSION['admin_role'], ['admin', 'editor'])) {
    $_SESSION['error'] = 'You do not have permission to delete products.';
    header('Location: index.php');
    exit;
}

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$product_id) {
    $_SESSION['error'] = 'Invalid product ID.';
    header('Location: index.php');
    exit;
}

// Check if product exists
try {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        $_SESSION['error'] = 'Product not found.';
        header('Location: index.php');
        exit;
    }
} catch (Exception $e) {
    $_SESSION['error'] = 'Error finding product: ' . $e->getMessage();
    header('Location: index.php');
    exit;
}

// Handle deletion
if ($_POST && isset($_POST['confirm_delete'])) {
    try {
        $pdo->beginTransaction();
        
        // Delete product image if exists
        if ($product['image'] && file_exists(UPLOADS_PATH . '/products/' . $product['image'])) {
            unlink(UPLOADS_PATH . '/products/' . $product['image']);
        }
        
        // Delete product gallery images if any
        if ($product['gallery']) {
            $gallery_images = json_decode($product['gallery'], true);
            if (is_array($gallery_images)) {
                foreach ($gallery_images as $image) {
                    $image_path = UPLOADS_PATH . '/products/' . $image;
                    if (file_exists($image_path)) {
                        unlink($image_path);
                    }
                }
            }
        }
        
        // Delete the product from database
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        
        $pdo->commit();
        
        // Log the action
        logAdminAction('Delete Product', "Product ID: {$product_id}, Name: {$product['name']}");
        
        $_SESSION['success'] = 'Product deleted successfully.';
        header('Location: index.php');
        exit;
        
    } catch (Exception $e) {
        $pdo->rollback();
        $_SESSION['error'] = 'Error deleting product: ' . $e->getMessage();
        header('Location: index.php');
        exit;
    }
}

require_once '../includes/header.php';
?>

<div class="admin-content">
    <div class="content-header">
        <h1 class="page-title">Delete Product</h1>
        <nav class="breadcrumb">
            <a href="../dashboard.php">Dashboard</a>
            <span class="separator">/</span>
            <a href="index.php">Products</a>
            <span class="separator">/</span>
            <span>Delete Product</span>
        </nav>
    </div>
    
    <div class="content-body">
        <div class="card">
            <div class="card-header">
                <h3>Confirm Product Deletion</h3>
            </div>
            
            <div class="card-body">
                <div class="delete-confirmation">
                    <div class="alert alert-danger">
                        <h4><i class="icon-warning"></i> Warning: This action cannot be undone!</h4>
                        <p>You are about to permanently delete the following product:</p>
                    </div>
                    
                    <div class="product-details">
                        <div class="product-preview">
                            <?php if ($product['image']): ?>
                                <img src="<?php echo UPLOADS_URL; ?>/products/<?php echo h($product['image']); ?>" alt="Product Image" class="product-image">
                            <?php else: ?>
                                <div class="no-image">
                                    <i class="icon-image"></i>
                                    <span>No Image</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="product-info">
                            <h4><?php echo h($product['name']); ?></h4>
                            <p class="product-meta">
                                <strong>SKU:</strong> <?php echo h($product['sku'] ?? 'N/A'); ?><br>
                                <strong>Category:</strong> 
                                <?php 
                                if ($product['category_id']) {
                                    $cat_stmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
                                    $cat_stmt->execute([$product['category_id']]);
                                    $category = $cat_stmt->fetch();
                                    echo h($category['name'] ?? 'Uncategorized');
                                } else {
                                    echo 'Uncategorized';
                                }
                                ?><br>
                                <strong>Price:</strong> $<?php echo number_format($product['price'], 2); ?><br>
                                <strong>Status:</strong> 
                                <span class="status <?php echo $product['status']; ?>"><?php echo ucfirst($product['status']); ?></span><br>
                                <strong>Created:</strong> <?php echo date('M j, Y g:i A', strtotime($product['created_at'])); ?>
                            </p>
                            
                            <?php if ($product['description']): ?>
                                <div class="product-description">
                                    <strong>Description:</strong>
                                    <p><?php echo nl2br(h(substr($product['description'], 0, 200))); ?><?php echo strlen($product['description']) > 200 ? '...' : ''; ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="deletion-effects">
                        <h5>What will be deleted:</h5>
                        <ul>
                            <li>Product information and description</li>
                            <?php if ($product['image']): ?>
                                <li>Product main image</li>
                            <?php endif; ?>
                            <?php if ($product['gallery']): ?>
                                <li>Product gallery images (<?php echo count(json_decode($product['gallery'], true) ?: []); ?> images)</li>
                            <?php endif; ?>
                            <li>All associated product data</li>
                        </ul>
                    </div>
                    
                    <form method="POST" class="delete-form">
                        <input type="hidden" name="confirm_delete" value="1">
                        
                        <div class="form-actions">
                            <a href="index.php" class="btn btn-gray">
                                <i class="icon-arrow-left"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-red" onclick="return confirm('Are you absolutely sure you want to delete this product? This action cannot be undone.')">
                                <i class="icon-trash"></i> Delete Product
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
    max-width: 800px;
}

.product-details {
    display: flex;
    gap: 20px;
    margin: 20px 0;
    padding: 20px;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    background: #f8f9fa;
}

.product-preview {
    flex-shrink: 0;
}

.product-image {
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
    background: #f0f0f0;
    border: 1px solid #ddd;
    border-radius: 8px;
    color: #999;
}

.no-image i {
    font-size: 24px;
    margin-bottom: 8px;
}

.product-info {
    flex: 1;
}

.product-info h4 {
    margin: 0 0 15px 0;
    color: #333;
}

.product-meta {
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

.status.published {
    background: #d4edda;
    color: #155724;
}

.status.draft {
    background: #fff3cd;
    color: #856404;
}

.status.inactive {
    background: #f8d7da;
    color: #721c24;
}

.product-description {
    margin-top: 15px;
}

.product-description p {
    margin: 5px 0 0 0;
    color: #555;
    font-size: 14px;
}

.deletion-effects {
    margin: 20px 0;
    padding: 15px;
    background: #fff3cd;
    border: 1px solid #ffeaa7;
    border-radius: 4px;
}

.deletion-effects h5 {
    margin: 0 0 10px 0;
    color: #856404;
}

.deletion-effects ul {
    margin: 0;
    padding-left: 20px;
    color: #856404;
}

.deletion-effects li {
    margin-bottom: 5px;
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

.btn-red {
    background-color: #dc3545;
    color: white;
}

.btn-red:hover {
    background-color: #c82333;
}

/* Mobile responsive */
@media (max-width: 768px) {
    .product-details {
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