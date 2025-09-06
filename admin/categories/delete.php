<?php
require_once '../includes/auth.php';

// Get category ID
$category_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$category_id) {
    header('Location: index.php?error=Invalid category ID');
    exit;
}

// Fetch category data to verify it exists
$stmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
$stmt->execute([$category_id]);
$category = $stmt->fetch();

if (!$category) {
    header('Location: index.php?error=Category not found');
    exit;
}

// Check if category is being used by any products
$stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
$stmt->execute([$category_id]);
$product_count = $stmt->fetchColumn();

if ($product_count > 0) {
    header('Location: index.php?error=Cannot delete category. It is being used by ' . $product_count . ' product(s)');
    exit;
}

// Handle POST request (actual deletion)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token (you should implement this)
    if (!isset($_POST['confirm']) || $_POST['confirm'] !== 'yes') {
        header('Location: index.php?error=Deletion not confirmed');
        exit;
    }
    
    try {
        // Delete the category
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        
        if ($stmt->execute([$category_id])) {
            header('Location: index.php?success=Category "' . urlencode($category['name']) . '" deleted successfully');
            exit;
        } else {
            header('Location: index.php?error=Error deleting category');
            exit;
        }
    } catch (Exception $e) {
        header('Location: index.php?error=Database error occurred');
        exit;
    }
}

// If it's a GET request, show confirmation page
require_once '../includes/header.php';
?>

<div class="admin-content">
    <h1 class="page-title">Delete Category</h1>
    
    <div class="delete-confirmation">
        <div class="warning-icon">⚠️</div>
        <h2>Are you sure you want to delete this category?</h2>
        
        <div class="category-details">
            <p><strong>Category Name:</strong> <?php echo htmlspecialchars($category['name']); ?></p>
        </div>
        
        <div class="warning-message">
            <p>This action cannot be undone. The category will be permanently removed from the system.</p>
        </div>
        
        <div class="form-actions">
            <form method="POST" style="display: inline;">
                <input type="hidden" name="confirm" value="yes">
                <button type="submit" class="btn btn-red" onclick="return confirm('Are you absolutely sure? This cannot be undone!');">
                    Yes, Delete Category
                </button>
            </form>
            <a href="index.php" class="btn btn-gray">Cancel</a>
        </div>
    </div>
</div>

<style>
.admin-content {
    padding: 20px;
    max-width: 600px;
    margin: 0 auto;
}

.page-title {
    font-size: 2rem;
    margin-bottom: 30px;
    color: #333;
    border-bottom: 2px solid #e0e0e0;
    padding-bottom: 10px;
    text-align: center;
}

.delete-confirmation {
    background: #fff;
    padding: 40px;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    text-align: center;
    border: 2px solid #ffebee;
}

.warning-icon {
    font-size: 4rem;
    margin-bottom: 20px;
    display: block;
}

.delete-confirmation h2 {
    color: #d32f2f;
    margin-bottom: 30px;
    font-size: 1.5rem;
}

.category-details {
    background: #f5f5f5;
    padding: 20px;
    border-radius: 4px;
    margin: 20px 0;
    text-align: left;
}

.category-details p {
    margin: 0;
    font-size: 16px;
}

.warning-message {
    background: #fff3cd;
    border: 1px solid #ffeaa7;
    color: #856404;
    padding: 15px;
    border-radius: 4px;
    margin: 20px 0;
}

.warning-message p {
    margin: 0;
}

.form-actions {
    display: flex;
    justify-content: center;
    gap: 15px;
    margin-top: 30px;
}

.btn {
    padding: 12px 24px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    display: inline-block;
    transition: all 0.3s ease;
    text-align: center;
    min-width: 150px;
}

.btn-red {
    background-color: #d63031;
    color: white;
}

.btn-red:hover {
    background-color: #b71c1c;
    transform: translateY(-1px);
}

.btn-gray {
    background-color: #6c757d;
    color: white;
}

.btn-gray:hover {
    background-color: #5a6268;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .admin-content {
        padding: 15px;
    }
    
    .page-title {
        font-size: 1.5rem;
    }
    
    .delete-confirmation {
        padding: 25px;
    }
    
    .form-actions {
        flex-direction: column;
        align-items: center;
    }
    
    .btn {
        width: 100%;
        max-width: 250px;
        margin-bottom: 10px;
    }
    
    .warning-icon {
        font-size: 3rem;
    }
    
    .delete-confirmation h2 {
        font-size: 1.3rem;
    }
}

@media (max-width: 480px) {
    .admin-content {
        padding: 10px;
    }
    
    .delete-confirmation {
        padding: 20px;
    }
    
    .category-details {
        padding: 15px;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>