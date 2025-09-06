<?php
require_once '../includes/auth.php';
require_once '../includes/header.php';

// Get category ID
$category_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$category_id) {
    header('Location: index.php?error=Invalid category ID');
    exit;
}

// Fetch category data
$stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
$stmt->execute([$category_id]);
$category = $stmt->fetch();

if (!$category) {
    header('Location: index.php?error=Category not found');
    exit;
}

// Handle form submission
if ($_POST) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $is_published = isset($_POST['is_published']) ? 1 : 0;
    
    if (empty($name)) {
        $error = "Category name is required.";
    } else {
        // Check if category name already exists (excluding current category)
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ? AND id != ?");
        $stmt->execute([$name, $category_id]);
        
        if ($stmt->fetch()) {
            $error = "A category with this name already exists.";
        } else {
            // Update category
            $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ?, is_published = ?, updated_at = NOW() WHERE id = ?");
            
            if ($stmt->execute([$name, $description, $is_published, $category_id])) {
                if (isset($_POST['save_and_close'])) {
                    header('Location: index.php?success=Category updated successfully');
                    exit;
                } else {
                    $success = "Category updated successfully!";
                    // Refresh category data
                    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
                    $stmt->execute([$category_id]);
                    $category = $stmt->fetch();
                }
            } else {
                $error = "Error updating category. Please try again.";
            }
        }
    }
}
?>

<div class="admin-content">
    <h1 class="page-title">Edit Category</h1>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" class="admin-form">
        <div class="form-group">
            <label for="name">Category Name *</label>
            <input type="text" id="name" name="name" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : htmlspecialchars($category['name']); ?>" required>
        </div>
        
        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="4"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : htmlspecialchars($category['description']); ?></textarea>
        </div>
        
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="is_published" value="1" <?php echo (isset($_POST['is_published']) ? ($_POST['is_published'] ? 'checked' : '') : ($category['is_published'] ? 'checked' : '')); ?>>
                <span class="checkmark"></span>
                Published
            </label>
        </div>
        
        <div class="category-info">
            <p><strong>Created:</strong> <?php echo date('M d, Y H:i', strtotime($category['created_at'])); ?></p>
            <?php if ($category['updated_at']): ?>
                <p><strong>Last Updated:</strong> <?php echo date('M d, Y H:i', strtotime($category['updated_at'])); ?></p>
            <?php endif; ?>
        </div>
        
        <div class="form-actions">
            <button type="submit" name="save" class="btn btn-blue">Save</button>
            <button type="submit" name="save_and_close" class="btn btn-green">Save and Close</button>
            <a href="index.php" class="btn btn-red">Cancel</a>
        </div>
    </form>
</div>

<style>
.admin-content {
    padding: 20px;
    max-width: 800px;
}

.page-title {
    font-size: 2rem;
    margin-bottom: 30px;
    color: #333;
    border-bottom: 2px solid #e0e0e0;
    padding-bottom: 10px;
}

.alert {
    padding: 12px 16px;
    margin-bottom: 20px;
    border-radius: 4px;
    border: 1px solid;
}

.alert-error {
    background-color: #ffeaea;
    color: #d63031;
    border-color: #d63031;
}

.alert-success {
    background-color: #eafaf1;
    color: #00b894;
    border-color: #00b894;
}

.admin-form {
    background: #fff;
    padding: 30px;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.form-group {
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #555;
}

.form-group input[type="text"],
.form-group textarea {
    width: 100%;
    padding: 12px;
    border: 2px solid #e0e0e0;
    border-radius: 4px;
    font-size: 14px;
    transition: border-color 0.3s ease;
}

.form-group input[type="text"]:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #007bff;
}

.checkbox-label {
    display: flex;
    align-items: center;
    cursor: pointer;
    font-weight: normal;
}

.checkbox-label input[type="checkbox"] {
    margin-right: 10px;
    transform: scale(1.2);
}

.category-info {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 4px;
    margin-bottom: 25px;
    border-left: 4px solid #007bff;
}

.category-info p {
    margin: 5px 0;
    color: #666;
    font-size: 14px;
}

.form-actions {
    display: flex;
    gap: 12px;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #e0e0e0;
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
}

.btn-green {
    background-color: #00b894;
    color: white;
}

.btn-green:hover {
    background-color: #00a085;
}

.btn-blue {
    background-color: #007bff;
    color: white;
}

.btn-blue:hover {
    background-color: #0056b3;
}

.btn-red {
    background-color: #d63031;
    color: white;
}

.btn-red:hover {
    background-color: #b71c1c;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .admin-content {
        padding: 15px;
    }
    
    .page-title {
        font-size: 1.5rem;
    }
    
    .admin-form {
        padding: 20px;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
        margin-bottom: 10px;
    }
    
    .category-info {
        padding: 10px;
    }
}

@media (max-width: 480px) {
    .admin-content {
        padding: 10px;
    }
    
    .page-title {
        font-size: 1.3rem;
    }
    
    .admin-form {
        padding: 15px;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>