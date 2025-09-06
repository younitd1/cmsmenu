<?php
require_once '../includes/auth.php';
require_once '../includes/header.php';

// Get product ID
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$product_id) {
    header('Location: index.php?error=Invalid product ID');
    exit;
}

// Fetch product data
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: index.php?error=Product not found');
    exit;
}

// Fetch categories for dropdown
$stmt = $pdo->query("SELECT id, name FROM categories WHERE is_published = 1 ORDER BY name");
$categories = $stmt->fetchAll();

// Handle form submission
if ($_POST) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = trim($_POST['price']);
    $category_id = (int)$_POST['category_id'];
    $sku = trim($_POST['sku']);
    $stock_quantity = (int)$_POST['stock_quantity'];
    $is_published = isset($_POST['is_published']) ? 1 : 0;
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $meta_title = trim($_POST['meta_title']);
    $meta_description = trim($_POST['meta_description']);
    
    if (empty($name)) {
        $error = "Product name is required.";
    } elseif (empty($price) || !is_numeric($price) || $price < 0) {
        $error = "Valid price is required.";
    } elseif (!empty($sku)) {
        // Check if SKU already exists (excluding current product)
        $stmt = $pdo->prepare("SELECT id FROM products WHERE sku = ? AND id != ?");
        $stmt->execute([$sku, $product_id]);
        if ($stmt->fetch()) {
            $error = "A product with this SKU already exists.";
        }
    }
    
    if (!isset($error)) {
        // Handle image upload
        $image_path = $product['image']; // Keep existing image by default
        
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../../uploads/products/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $new_filename = uniqid() . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    // Delete old image if exists
                    if ($product['image'] && file_exists('../../uploads/products/' . $product['image'])) {
                        unlink('../../uploads/products/' . $product['image']);
                    }
                    $image_path = $new_filename;
                } else {
                    $error = "Error uploading image.";
                }
            } else {
                $error = "Invalid image format. Please use JPG, PNG, GIF, or WebP.";
            }
        }
        
        if (!isset($error)) {
            // Update product
            $stmt = $pdo->prepare("UPDATE products SET name = ?, description = ?, price = ?, category_id = ?, sku = ?, stock_quantity = ?, image = ?, is_published = ?, is_featured = ?, meta_title = ?, meta_description = ?, updated_at = NOW() WHERE id = ?");
            
            if ($stmt->execute([$name, $description, $price, $category_id, $sku, $stock_quantity, $image_path, $is_published, $is_featured, $meta_title, $meta_description, $product_id])) {
                if (isset($_POST['save_and_close'])) {
                    header('Location: index.php?success=Product updated successfully');
                    exit;
                } else {
                    $success = "Product updated successfully!";
                    // Refresh product data
                    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
                    $stmt->execute([$product_id]);
                    $product = $stmt->fetch();
                }
            } else {
                $error = "Error updating product. Please try again.";
            }
        }
    }
}
?>

<div class="admin-content">
    <h1 class="page-title">Edit Product</h1>
    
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
    
    <form method="POST" enctype="multipart/form-data" class="admin-form">
        <div class="form-row">
            <div class="form-group col-md-8">
                <label for="name">Product Name *</label>
                <input type="text" id="name" name="name" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : htmlspecialchars($product['name']); ?>" required>
            </div>
            
            <div class="form-group col-md-4">
                <label for="sku">SKU</label>
                <input type="text" id="sku" name="sku" value="<?php echo isset($_POST['sku']) ? htmlspecialchars($_POST['sku']) : htmlspecialchars($product['sku']); ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="6"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : htmlspecialchars($product['description']); ?></textarea>
        </div>
        
        <div class="form-row">
            <div class="form-group col-md-4">
                <label for="price">Price *</label>
                <input type="number" step="0.01" id="price" name="price" value="<?php echo isset($_POST['price']) ? htmlspecialchars($_POST['price']) : htmlspecialchars($product['price']); ?>" required>
            </div>
            
            <div class="form-group col-md-4">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id">
                    <option value="0">No Category</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>" <?php echo (isset($_POST['category_id']) ? ($_POST['category_id'] == $category['id'] ? 'selected' : '') : ($product['category_id'] == $category['id'] ? 'selected' : '')); ?>>
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group col-md-4">
                <label for="stock_quantity">Stock Quantity</label>
                <input type="number" id="stock_quantity" name="stock_quantity" value="<?php echo isset($_POST['stock_quantity']) ? htmlspecialchars($_POST['stock_quantity']) : htmlspecialchars($product['stock_quantity']); ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label for="image">Product Image</label>
            <?php if ($product['image']): ?>
                <div class="current-image">
                    <img src="../../uploads/products/<?php echo htmlspecialchars($product['image']); ?>" alt="Current image" style="max-width: 200px; height: auto; margin-bottom: 10px; border-radius: 4px;">
                    <p><small>Current image</small></p>
                </div>
            <?php endif; ?>
            <input type="file" id="image" name="image" accept="image/*">
            <small>Allowed formats: JPG, PNG, GIF, WebP. Max size: 5MB</small>
        </div>
        
        <div class="form-row">
            <div class="form-group col-md-6">
                <label class="checkbox-label">
                    <input type="checkbox" name="is_published" value="1" <?php echo (isset($_POST['is_published']) ? ($_POST['is_published'] ? 'checked' : '') : ($product['is_published'] ? 'checked' : '')); ?>>
                    <span class="checkmark"></span>
                    Published
                </label>
            </div>
            
            <div class="form-group col-md-6">
                <label class="checkbox-label">
                    <input type="checkbox" name="is_featured" value="1" <?php echo (isset($_POST['is_featured']) ? ($_POST['is_featured'] ? 'checked' : '') : ($product['is_featured'] ? 'checked' : '')); ?>>
                    <span class="checkmark"></span>
                    Featured Product
                </label>
            </div>
        </div>
        
        <!-- SEO Section -->
        <div class="seo-section">
            <h3>SEO Settings</h3>
            
            <div class="form-group">
                <label for="meta_title">Meta Title</label>
                <input type="text" id="meta_title" name="meta_title" value="<?php echo isset($_POST['meta_title']) ? htmlspecialchars($_POST['meta_title']) : htmlspecialchars($product['meta_title']); ?>">
                <small>Recommended: 50-60 characters</small>
            </div>
            
            <div class="form-group">
                <label for="meta_description">Meta Description</label>
                <textarea id="meta_description" name="meta_description" rows="3"><?php echo isset($_POST['meta_description']) ? htmlspecialchars($_POST['meta_description']) : htmlspecialchars($product['meta_description']); ?></textarea>
                <small>Recommended: 150-160 characters</small>
            </div>
        </div>
        
        <div class="product-info">
            <p><strong>Created:</strong> <?php echo date('M d, Y H:i', strtotime($product['created_at'])); ?></p>
            <?php if ($product['updated_at']): ?>
                <p><strong>Last Updated:</strong> <?php echo date('M d, Y H:i', strtotime($product['updated_at'])); ?></p>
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
    max-width: 900px;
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

.form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 25px;
    flex: 1;
}

.col-md-4 { flex: 0 0 calc(33.333% - 14px); }
.col-md-6 { flex: 0 0 calc(50% - 10px); }
.col-md-8 { flex: 0 0 calc(66.667% - 6px); }

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #555;
}

.form-group input[type="text"],
.form-group input[type="number"],
.form-group input[type="file"],
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 2px solid #e0e0e0;
    border-radius: 4px;
    font-size: 14px;
    transition: border-color 0.3s ease;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    outline: none;
    border-color: #007bff;
}

.form-group small {
    display: block;
    margin-top: 5px;
    color: #666;
    font-size: 12px;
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

.current-image {
    margin-bottom: 15px;
}

.current-image img {
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.seo-section {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 4px;
    margin: 30px 0;
    border-left: 4px solid #007bff;
}

.seo-section h3 {
    margin: 0 0 20px 0;
    color: #333;
    font-size: 1.2rem;
}

.product-info {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 4px;
    margin-bottom: 25px;
    border-left: 4px solid #00b894;
}

.product-info p {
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
    
    .form-row {
        flex-direction: column;
        gap: 0;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
        margin-bottom: 10px;
    }
    
    .seo-section {
        padding: 15px;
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
    
    .current-image img {
        max-width: 150px;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>