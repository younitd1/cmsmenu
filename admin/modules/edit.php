<?php
require_once '../includes/auth.php';
require_once '../includes/header.php';

// Get module ID
$module_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$module_id) {
    header('Location: index.php?error=Invalid module ID');
    exit;
}

// Fetch module data
$stmt = $pdo->prepare("SELECT * FROM modules WHERE id = ?");
$stmt->execute([$module_id]);
$module = $stmt->fetch();

if (!$module) {
    header('Location: index.php?error=Module not found');
    exit;
}

// Handle form submission
if ($_POST) {
    $name = trim($_POST['name']);
    $type = trim($_POST['type']);
    $content = trim($_POST['content']);
    $custom_html = trim($_POST['custom_html']);
    $image_path = $module['image']; // Keep existing image by default
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $position = (int)$_POST['position'];
    $css_classes = trim($_POST['css_classes']);
    
    if (empty($name)) {
        $error = "Module name is required.";
    } elseif (empty($type)) {
        $error = "Module type is required.";
    } else {
        // Handle image upload for image modules
        if ($type === 'image' && isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../../uploads/modules/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $new_filename = uniqid() . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    // Delete old image if exists
                    if ($module['image'] && file_exists('../../uploads/modules/' . $module['image'])) {
                        unlink('../../uploads/modules/' . $module['image']);
                    }
                    $image_path = $new_filename;
                } else {
                    $error = "Error uploading image.";
                }
            } else {
                $error = "Invalid image format. Please use JPG, PNG, GIF, WebP, or SVG.";
            }
        }
        
        if (!isset($error)) {
            // Update module
            $stmt = $pdo->prepare("UPDATE modules SET name = ?, type = ?, content = ?, custom_html = ?, image = ?, is_active = ?, sort_order = ?, css_classes = ?, updated_at = NOW() WHERE id = ?");
            
            if ($stmt->execute([$name, $type, $content, $custom_html, $image_path, $is_active, $position, $css_classes, $module_id])) {
                if (isset($_POST['save_and_close'])) {
                    header('Location: index.php?success=Module updated successfully');
                    exit;
                } else {
                    $success = "Module updated successfully!";
                    // Refresh module data
                    $stmt = $pdo->prepare("SELECT * FROM modules WHERE id = ?");
                    $stmt->execute([$module_id]);
                    $module = $stmt->fetch();
                }
            } else {
                $error = "Error updating module. Please try again.";
            }
        }
    }
}
?>

<div class="admin-content">
    <h1 class="page-title">Edit Module</h1>
    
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
                <label for="name">Module Name *</label>
                <input type="text" id="name" name="name" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : htmlspecialchars($module['name']); ?>" required>
            </div>
            
            <div class="form-group col-md-4">
                <label for="type">Module Type *</label>
                <select id="type" name="type" required onchange="toggleModuleFields()">
                    <option value="">Select Type</option>
                    <option value="text" <?php echo (isset($_POST['type']) ? ($_POST['type'] === 'text' ? 'selected' : '') : ($module['type'] === 'text' ? 'selected' : '')); ?>>Text</option>
                    <option value="rich_text" <?php echo (isset($_POST['type']) ? ($_POST['type'] === 'rich_text' ? 'selected' : '') : ($module['type'] === 'rich_text' ? 'selected' : '')); ?>>Rich Text</option>
                    <option value="image" <?php echo (isset($_POST['type']) ? ($_POST['type'] === 'image' ? 'selected' : '') : ($module['type'] === 'image' ? 'selected' : '')); ?>>Image</option>
                    <option value="html" <?php echo (isset($_POST['type']) ? ($_POST['type'] === 'html' ? 'selected' : '') : ($module['type'] === 'html' ? 'selected' : '')); ?>>Custom HTML</option>
                    <option value="gallery" <?php echo (isset($_POST['type']) ? ($_POST['type'] === 'gallery' ? 'selected' : '') : ($module['type'] === 'gallery' ? 'selected' : '')); ?>>Gallery</option>
                    <option value="video" <?php echo (isset($_POST['type']) ? ($_POST['type'] === 'video' ? 'selected' : '') : ($module['type'] === 'video' ? 'selected' : '')); ?>>Video</option>
                </select>
            </div>
        </div>
        
        <div class="form-group" id="content-field">
            <label for="content">Content</label>
            <textarea id="content" name="content" rows="6" placeholder="Enter your content here..."><?php echo isset($_POST['content']) ? htmlspecialchars($_POST['content']) : htmlspecialchars($module['content']); ?></textarea>
            <small id="content-help">Enter the main content for this module</small>
        </div>
        
        <div class="form-group" id="html-field" style="display: none;">
            <label for="custom_html">Custom HTML</label>
            <textarea id="custom_html" name="custom_html" rows="8" placeholder="<div>Your custom HTML code here...</div>"><?php echo isset($_POST['custom_html']) ? htmlspecialchars($_POST['custom_html']) : htmlspecialchars($module['custom_html']); ?></textarea>
            <small>Enter custom HTML code for this module</small>
        </div>
        
        <div class="form-group" id="image-field" style="display: none;">
            <label for="image">Module Image</label>
            <?php if ($module['image']): ?>
                <div class="current-image">
                    <img src="../../uploads/modules/<?php echo htmlspecialchars($module['image']); ?>" alt="Current image" style="max-width: 300px; height: auto; margin-bottom: 10px; border-radius: 4px;">
                    <p><small>Current image</small></p>
                </div>
            <?php endif; ?>
            <input type="file" id="image" name="image" accept="image/*">
            <small>Allowed formats: JPG, PNG, GIF, WebP, SVG. Max size: 10MB</small>
        </div>
        
        <div class="form-row">
            <div class="form-group col-md-6">
                <label for="position">Display Position</label>
                <input type="number" id="position" name="position" value="<?php echo isset($_POST['position']) ? htmlspecialchars($_POST['position']) : htmlspecialchars($module['sort_order']); ?>" min="1">
                <small>Order in which this module appears</small>
            </div>
            
            <div class="form-group col-md-6">
                <label for="css_classes">CSS Classes</label>
                <input type="text" id="css_classes" name="css_classes" value="<?php echo isset($_POST['css_classes']) ? htmlspecialchars($_POST['css_classes']) : htmlspecialchars($module['css_classes']); ?>" placeholder="class1 class2">
                <small>Additional CSS classes for styling</small>
            </div>
        </div>
        
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="is_active" value="1" <?php echo (isset($_POST['is_active']) ? ($_POST['is_active'] ? 'checked' : '') : ($module['is_active'] ? 'checked' : '')); ?>>
                <span class="checkmark"></span>
                Active (Show on website)
            </label>
        </div>
        
        <!-- Module Preview -->
        <div class="module-preview" id="module-preview">
            <h3>Live Preview</h3>
            <div class="preview-content" id="preview-content">
                <!-- Preview will be generated here -->
            </div>
        </div>
        
        <div class="module-info">
            <p><strong>Created:</strong> <?php echo date('M d, Y H:i', strtotime($module['created_at'])); ?></p>
            <?php if ($module['updated_at']): ?>
                <p><strong>Last Updated:</strong> <?php echo date('M d, Y H:i', strtotime($module['updated_at'])); ?></p>
            <?php endif; ?>
            <p><strong>Status:</strong> 
                <span class="status <?php echo $module['is_active'] ? 'active' : 'inactive'; ?>">
                    <?php echo $module['is_active'] ? 'Active' : 'Inactive'; ?>
                </span>
            </p>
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

.module-preview {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 4px;
    margin: 30px 0;
    border-left: 4px solid #007bff;
}

.module-preview h3 {
    margin: 0 0 15px 0;
    color: #333;
    font-size: 1.1rem;
}

.preview-content {
    background: #fff;
    padding: 15px;
    border-radius: 4px;
    border: 1px solid #ddd;
    min-height: 50px;
}

.module-info {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 4px;
    margin-bottom: 25px;
    border-left: 4px solid #00b894;
}

.module-info p {
    margin: 5px 0;
    color: #666;
    font-size: 14px;
}

.status {
    padding: 3px 8px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
}

.status.active {
    background-color: #d4edda;
    color: #155724;
}

.status.inactive {
    background-color: #f8d7da;
    color: #721c24;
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
    
    .module-preview {
        padding: 15px;
    }
    
    .current-image img {
        max-width: 200px;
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

<script>
function toggleModuleFields() {
    const type = document.getElementById('type').value;
    const contentField = document.getElementById('content-field');
    const htmlField = document.getElementById('html-field');
    const imageField = document.getElementById('image-field');
    const contentHelp = document.getElementById('content-help');
    
    // Hide all fields first
    contentField.style.display = 'block';
    htmlField.style.display = 'none';
    imageField.style.display = 'none';
    
    // Show relevant fields based on type
    switch(type) {
        case 'text':
            contentHelp.textContent = 'Enter plain text content';
            break;
        case 'rich_text':
            contentHelp.textContent = 'Enter rich text content (supports basic formatting)';
            break;
        case 'image':
            contentHelp.textContent = 'Enter alt text or caption for the image';
            imageField.style.display = 'block';
            break;
        case 'html':
            contentField.style.display = 'none';
            htmlField.style.display = 'block';
            break;
        case 'gallery':
            contentHelp.textContent = 'Enter gallery description or instructions';
            break;
        case 'video':
            contentHelp.textContent = 'Enter video URL (YouTube, Vimeo) or embed code';
            break;
        default:
            contentHelp.textContent = 'Enter the main content for this module';
    }
    
    updatePreview();
}

function updatePreview() {
    const type = document.getElementById('type').value;
    const content = document.getElementById('content').value;
    const customHtml = document.getElementById('custom_html').value;
    const previewContent = document.getElementById('preview-content');
    
    if (!type) {
        previewContent.innerHTML = '<em>Select a module type to see preview</em>';
        return;
    }
    
    switch(type) {
        case 'text':
            previewContent.innerHTML = `<p>${content || 'Your text content will appear here...'}</p>`;
            break;
        case 'rich_text':
            previewContent.innerHTML = `<div>${content || 'Your rich text content will appear here...'}</div>`;
            break;
        case 'image':
            previewContent.innerHTML = `<div style="text-align: center; padding: 20px; border: 2px dashed #ccc;">
                <i style="font-size: 48px; color: #ccc;">🖼️</i><br>
                <small>${content || 'Image will be displayed here'}</small>
            </div>`;
            break;
        case 'html':
            previewContent.innerHTML = customHtml || '<em>Your custom HTML will appear here...</em>';
            break;
        case 'gallery':
            previewContent.innerHTML = `<div style="display: flex; gap: 10px; justify-content: center;">
                <div style="width: 60px; height: 60px; background: #eee; border: 1px solid #ddd;"></div>
                <div style="width: 60px; height: 60px; background: #eee; border: 1px solid #ddd;"></div>
                <div style="width: 60px; height: 60px; background: #eee; border: 1px solid #ddd;"></div>
            </div>
            <p><small>${content || 'Gallery preview'}</small></p>`;
            break;
        case 'video':
            previewContent.innerHTML = `<div style="text-align: center; padding: 20px; border: 2px dashed #ccc; background: #f8f9fa;">
                <i style="font-size: 48px; color: #ccc;">▶️</i><br>
                <small>${content || 'Video will be embedded here'}</small>
            </div>`;
            break;
        default:
            previewContent.innerHTML = '<em>Select a module type to see preview</em>';
    }
}

// Add event listeners for real-time preview
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('content').addEventListener('input', updatePreview);
    document.getElementById('custom_html').addEventListener('input', updatePreview);
    
    // Initialize based on current selection
    toggleModuleFields();
});
</script>

<?php require_once '../includes/footer.php'; ?>