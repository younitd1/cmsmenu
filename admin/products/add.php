<?php
define('ADMIN_ACCESS', true);
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: ../index.php');
    exit();
}

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $category_id = (int)($_POST['category_id'] ?? 0);
    $status = (int)($_POST['status'] ?? 0);
    $meta_title = trim($_POST['meta_title'] ?? '');
    $meta_description = trim($_POST['meta_description'] ?? '');
    $featured = (int)($_POST['featured'] ?? 0);
    
    // Validation
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Product name is required.";
    }
    
    if ($price < 0) {
        $errors[] = "Price must be a positive number.";
    }
    
    // Handle image upload
    $image_name = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($_FILES['image']['type'], $allowed_types)) {
            $errors[] = "Invalid image type. Only JPG, PNG, GIF, and WebP are allowed.";
        }
        
        if ($_FILES['image']['size'] > $max_size) {
            $errors[] = "Image size must be less than 5MB.";
        }
        
        if (empty($errors)) {
            $upload_dir = '../../uploads/products/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $image_name = uniqid() . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $image_name;
            
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $errors[] = "Failed to upload image.";
            }
        }
    }
    
    // If no validation errors, insert product
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO products (name, description, price, category_id, image, status, meta_title, meta_description, featured, created_at, updated_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ");
            
            $category_id = $category_id > 0 ? $category_id : null;
            
            if ($stmt->execute([$name, $description, $price, $category_id, $image_name, $status, $meta_title, $meta_description, $featured])) {
                if (isset($_POST['action']) && $_POST['action'] == 'save_close') {
                    header('Location: index.php?success=Product added successfully');
                    exit();
                } else {
                    $success_message = "Product added successfully!";
                    // Clear form data for new entry
                    $name = $description = $meta_title = $meta_description = '';
                    $price = $category_id = $status = $featured = 0;
                }
            } else {
                $error_message = "Error adding product.";
            }
        } catch (Exception $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    } else {
        $error_message = implode('<br>', $errors);
    }
}

// Get categories for dropdown
$categories_stmt = $pdo->query("SELECT id, name FROM categories WHERE status = 1 ORDER BY name");
$categories = $categories_stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="main-content">
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div class="content-wrapper">
        <div class="content-header">
            <h1>Add New Product</h1>
        </div>
        
        <div class="content-body">
            <?php if ($success_message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-error"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <div class="form-container">
                <form method="POST" enctype="multipart/form-data" class="admin-form">
                    <div class="form-grid">
                        <!-- Left Column -->
                        <div class="form-column">
                            <div class="form-section">
                                <h3>Product Information</h3>
                                
                                <div class="form-group">
                                    <label for="name">Product Name *</label>
                                    <input type="text" id="name" name="name" class="form-control" required
                                           value="<?php echo htmlspecialchars($name ?? ''); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="description">Description</label>
                                    <textarea id="description" name="description" class="form-control" rows="5"
                                              placeholder="Enter product description..."><?php echo htmlspecialchars($description ?? ''); ?></textarea>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="price">Price *</label>
                                        <input type="number" id="price" name="price" class="form-control" 
                                               step="0.01" min="0" required
                                               value="<?php echo $price ?? ''; ?>">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="category_id">Category</label>
                                        <select id="category_id" name="category_id" class="form-control">
                                            <option value="">Select Category</option>
                                            <?php foreach ($categories as $category): ?>
                                                <option value="<?php echo $category['id']; ?>"
                                                        <?php echo (isset($category_id) && $category_id == $category['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($category['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="image">Product Image</label>
                                    <div class="file-upload-area">
                                        <input type="file" id="image" name="image" class="file-input" accept="image/*">
                                        <div class="file-upload-text">
                                            <i class="fas fa-cloud-upload-alt"></i>
                                            <span>Choose image or drag and drop</span>
                                            <small>Maximum file size: 5MB. Supported formats: JPG, PNG, GIF, WebP</small>
                                        </div>
                                        <div class="image-preview" style="display: none;">
                                            <img src="" alt="Preview" class="preview-image">
                                            <button type="button" class="remove-image">×</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Right Column -->
                        <div class="form-column">
                            <div class="form-section">
                                <h3>Settings</h3>
                                
                                <div class="form-group">
                                    <label for="status">Status</label>
                                    <select id="status" name="status" class="form-control">
                                        <option value="0" <?php echo (isset($status) && $status == 0) ? 'selected' : ''; ?>>Unpublished</option>
                                        <option value="1" <?php echo (isset($status) && $status == 1) ? 'selected' : ''; ?>>Published</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <div class="checkbox-group">
                                        <label class="checkbox-label">
                                            <input type="checkbox" name="featured" value="1" 
                                                   <?php echo (isset($featured) && $featured == 1) ? 'checked' : ''; ?>>
                                            <span class="checkmark"></span>
                                            Featured Product
                                        </label>
                                        <small>Featured products appear in special sections</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-section">
                                <h3>SEO Settings</h3>
                                
                                <div class="form-group">
                                    <label for="meta_title">Meta Title</label>
                                    <input type="text" id="meta_title" name="meta_title" class="form-control"
                                           maxlength="60" value="<?php echo htmlspecialchars($meta_title ?? ''); ?>">
                                    <small class="form-help">Recommended length: 50-60 characters</small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="meta_description">Meta Description</label>
                                    <textarea id="meta_description" name="meta_description" class="form-control" 
                                              rows="3" maxlength="160"
                                              placeholder="Brief description for search engines..."><?php echo htmlspecialchars($meta_description ?? ''); ?></textarea>
                                    <small class="form-help">Recommended length: 150-160 characters</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="form-actions">
                        <button type="submit" name="action" value="save" class="btn btn-blue">
                            <i class="fas fa-save"></i> Save
                        </button>
                        <button type="submit" name="action" value="save_close" class="btn btn-success">
                            <i class="fas fa-save"></i> Save and Close
                        </button>
                        <a href="index.php" class="btn btn-danger">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.main-content {
    display: flex;
}

.content-wrapper {
    flex: 1;
    margin-left: 250px;
    padding: 20px;
    min-height: 100vh;
    background: #f8f9fa;
}

.content-header h1 {
    font-size: 2rem;
    margin-bottom: 30px;
    color: #2c3e50;
}

.form-container {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    overflow: hidden;
}

.admin-form {
    padding: 30px;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 350px;
    gap: 30px;
    margin-bottom: 30px;
}

.form-section {
    margin-bottom: 30px;
    padding: 20px;
    border: 1px solid #eee;
    border-radius: 8px;
    background: #fafafa;
}

.form-section h3 {
    margin: 0 0 20px 0;
    color: #2c3e50;
    font-size: 1.2rem;
    border-bottom: 2px solid #3498db;
    padding-bottom: 8px;
}

.form-group {
    margin-bottom: 20px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #2c3e50;
}

.form-control {
    width: 100%;
    padding: 12px;
    border: 2px solid #ddd;
    border-radius: 6px;
    font-size: 14px;
    transition: border-color 0.3s ease;
}

.form-control:focus {
    outline: none;
    border-color: #3498db;
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
}

.form-help {
    display: block;
    margin-top: 5px;
    font-size: 12px;
    color: #6c757d;
}

.file-upload-area {
    position: relative;
    border: 2px dashed #ddd;
    border-radius: 8px;
    padding: 20px;
    text-align: center;
    transition: border-color 0.3s ease;
    cursor: pointer;
}

.file-upload-area:hover {
    border-color: #3498db;
}

.file-upload-area.dragover {
    border-color: #27ae60;
    background: rgba(39, 174, 96, 0.05);
}

.file-input {
    position: absolute;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    cursor: pointer;
}

.file-upload-text i {
    font-size: 2rem;
    color: #3498db;
    margin-bottom: 10px;
}

.file-upload-text span {
    display: block;
    font-size: 16px;
    font-weight: 500;
    color: #2c3e50;
    margin-bottom: 5px;
}

.file-upload-text small {
    font-size: 12px;
    color: #6c757d;
}

.image-preview {
    position: relative;
    margin-top: 15px;
}

.preview-image {
    max-width: 200px;
    max-height: 200px;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.remove-image {
    position: absolute;
    top: -10px;
    right: -10px;
    width: 25px;
    height: 25px;
    background: #e74c3c;
    color: white;
    border: none;
    border-radius: 50%;
    cursor: pointer;
    font-size: 16px;
    line-height: 1;
}

.checkbox-group {
    margin-bottom: 10px;
}

.checkbox-label {
    display: flex;
    align-items: center;
    cursor: pointer;
    font-weight: normal;
    margin-bottom: 5px;
}

.checkbox-label input[type="checkbox"] {
    margin-right: 10px;
    transform: scale(1.2);
}

.checkbox-label small {
    display: block;
    color: #6c757d;
    font-size: 12px;
    margin-left: 25px;
}

.form-actions {
    display: flex;
    gap: 15px;
    justify-content: flex-start;
    padding: 20px;
    background: #f8f9fa;
    border-top: 1px solid #eee;
    margin: -30px -30px 0 -30px;
}

.btn {
    padding: 12px 24px;
    border: none;
    border-radius: 6px;
    text-decoration: none;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
}

/* Button Colors as per Instructions */
.btn-success {
    background: #27ae60;
    color: white;
}

.btn-danger {
    background: #e74c3c;
    color: white;
}

.btn-blue {
    background: #3498db;
    color: white;
}

.btn:hover {
    opacity: 0.9;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

.alert {
    padding: 15px 20px;
    border-radius: 6px;
    margin-bottom: 20px;
    border-left: 4px solid;
}

.alert-success {
    background: #d4edda;
    color: #155724;
    border-left-color: #27ae60;
}

.alert-error {
    background: #f8d7da;
    color: #721c24;
    border-left-color: #e74c3c;
}

/* Mobile responsive */
@media (max-width: 768px) {
    .content-wrapper {
        margin-left: 0;
        padding: 10px;
    }
    
    .form-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .form-actions {
        flex-direction: column;
        gap: 10px;
    }
    
    .btn {
        justify-content: center;
    }
}

@media (max-width: 480px) {
    .admin-form {
        padding: 15px;
    }
    
    .form-section {
        padding: 15px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // File upload functionality
    const fileInput = document.getElementById('image');
    const fileUploadArea = document.querySelector('.file-upload-area');
    const fileUploadText = document.querySelector('.file-upload-text');
    const imagePreview = document.querySelector('.image-preview');
    const previewImage = document.querySelector('.preview-image');
    const removeImageBtn = document.querySelector('.remove-image');

    // Handle file selection
    fileInput.addEventListener('change', handleFileSelect);
    
    // Handle drag and drop
    fileUploadArea.addEventListener('dragover', function(e) {
        e.preventDefault();
        this.classList.add('dragover');
    });
    
    fileUploadArea.addEventListener('dragleave', function(e) {
        e.preventDefault();
        this.classList.remove('dragover');
    });
    
    fileUploadArea.addEventListener('drop', function(e) {
        e.preventDefault();
        this.classList.remove('dragover');
        
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            fileInput.files = files;
            handleFileSelect();
        }
    });
    
    function handleFileSelect() {
        const file = fileInput.files[0];
        if (file) {
            // Validate file type
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                alert('Please select a valid image file (JPG, PNG, GIF, WebP)');
                fileInput.value = '';
                return;
            }
            
            // Validate file size (5MB)
            if (file.size > 5 * 1024 * 1024) {
                alert('File size must be less than 5MB');
                fileInput.value = '';
                return;
            }
            
            // Show preview
            const reader = new FileReader();
            reader.onload = function(e) {
                previewImage.src = e.target.result;
                fileUploadText.style.display = 'none';
                imagePreview.style.display = 'block';
            };
            reader.readAsDataURL(file);
        }
    }
    
    // Remove image functionality
    removeImageBtn.addEventListener('click', function() {
        fileInput.value = '';
        fileUploadText.style.display = 'block';
        imagePreview.style.display = 'none';
        previewImage.src = '';
    });
    
    // Character count for meta fields
    const metaTitle = document.getElementById('meta_title');
    const metaDescription = document.getElementById('meta_description');
    
    if (metaTitle) {
        metaTitle.addEventListener('input', function() {
            updateCharacterCount(this, 60);
        });
        updateCharacterCount(metaTitle, 60);
    }
    
    if (metaDescription) {
        metaDescription.addEventListener('input', function() {
            updateCharacterCount(this, 160);
        });
        updateCharacterCount(metaDescription, 160);
    }
    
    function updateCharacterCount(element, maxLength) {
        const current = element.value.length;
        const helpText = element.nextElementSibling;
        if (helpText && helpText.classList.contains('form-help')) {
            const color = current > maxLength ? '#e74c3c' : '#6c757d';
            helpText.style.color = color;
            helpText.textContent = `${current}/${maxLength} characters`;
        }
    }
    
    // Form validation
    const form = document.querySelector('.admin-form');
    form.addEventListener('submit', function(e) {
        const name = document.getElementById('name').value.trim();
        const price = document.getElementById('price').value;
        
        if (!name) {
            e.preventDefault();
            alert('Product name is required');
            document.getElementById('name').focus();
            return;
        }
        
        if (price < 0) {
            e.preventDefault();
            alert('Price must be a positive number');
            document.getElementById('price').focus();
            return;
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>