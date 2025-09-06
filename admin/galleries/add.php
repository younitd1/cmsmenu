<?php
require_once '../includes/auth.php';
require_once '../includes/header.php';

// Handle form submission
if ($_POST) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $slug = !empty($_POST['slug']) ? trim($_POST['slug']) : generateSlug($name);
    
    if (empty($name)) {
        $error = "Gallery name is required.";
    } else {
        // Check if slug already exists
        $stmt = $pdo->prepare("SELECT id FROM galleries WHERE slug = ?");
        $stmt->execute([$slug]);
        
        if ($stmt->fetch()) {
            $error = "A gallery with this URL slug already exists.";
        } else {
            // Create gallery
            $stmt = $pdo->prepare("INSERT INTO galleries (name, description, slug, is_active, created_at) VALUES (?, ?, ?, ?, NOW())");
            
            if ($stmt->execute([$name, $description, $slug, $is_active])) {
                $gallery_id = $pdo->lastInsertId();
                
                // Handle multiple image uploads
                if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
                    $upload_result = handleImageUploads($gallery_id, $_FILES['images'], $pdo);
                    
                    if (!$upload_result['success']) {
                        $error = $upload_result['message'];
                    }
                }
                
                if (!isset($error)) {
                    if (isset($_POST['save_and_close'])) {
                        header('Location: index.php?success=Gallery created successfully');
                        exit;
                    } else {
                        header('Location: manage.php?id=' . $gallery_id . '&success=Gallery created successfully');
                        exit;
                    }
                }
            } else {
                $error = "Error creating gallery. Please try again.";
            }
        }
    }
}

function generateSlug($text) {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    return $text;
}

function handleImageUploads($gallery_id, $files, $pdo) {
    $upload_dir = '../../uploads/galleries/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $uploaded_count = 0;
    $errors = [];
    
    for ($i = 0; $i < count($files['name']); $i++) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK) {
            continue;
        }
        
        $file_extension = strtolower(pathinfo($files['name'][$i], PATHINFO_EXTENSION));
        
        if (!in_array($file_extension, $allowed_extensions)) {
            $errors[] = "Invalid file format for " . $files['name'][$i];
            continue;
        }
        
        if ($files['size'][$i] > 10 * 1024 * 1024) { // 10MB limit
            $errors[] = "File too large: " . $files['name'][$i];
            continue;
        }
        
        $new_filename = uniqid() . '.' . $file_extension;
        $upload_path = $upload_dir . $new_filename;
        
        if (move_uploaded_file($files['tmp_name'][$i], $upload_path)) {
            // Get image dimensions
            $image_info = getimagesize($upload_path);
            $width = $image_info[0] ?? 0;
            $height = $image_info[1] ?? 0;
            
            // Insert into database
            $stmt = $pdo->prepare("INSERT INTO gallery_images (gallery_id, filename, original_name, width, height, filesize, sort_order, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            
            if ($stmt->execute([$gallery_id, $new_filename, $files['name'][$i], $width, $height, $files['size'][$i], $i + 1])) {
                $uploaded_count++;
            } else {
                unlink($upload_path);
                $errors[] = "Database error for " . $files['name'][$i];
            }
        } else {
            $errors[] = "Failed to upload " . $files['name'][$i];
        }
    }
    
    if (!empty($errors)) {
        return ['success' => false, 'message' => 'Some uploads failed: ' . implode(', ', $errors)];
    }
    
    return ['success' => true, 'uploaded' => $uploaded_count];
}
?>

<div class="admin-content">
    <h1 class="page-title">Add New Gallery</h1>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" enctype="multipart/form-data" class="admin-form">
        <div class="form-sections">
            <!-- Basic Information -->
            <div class="form-section">
                <h3>Gallery Information</h3>
                
                <div class="form-group">
                    <label for="name">Gallery Name *</label>
                    <input type="text" id="name" name="name" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="slug">URL Slug</label>
                    <input type="text" id="slug" name="slug" value="<?php echo isset($_POST['slug']) ? htmlspecialchars($_POST['slug']) : ''; ?>" placeholder="auto-generated-from-name">
                    <small>Leave empty to auto-generate from gallery name</small>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="4" placeholder="Describe this gallery..."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                </div>
                
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="is_active" value="1" <?php echo (isset($_POST['is_active']) || !isset($_POST['name'])) ? 'checked' : ''; ?>>
                        <span class="checkmark"></span>
                        Active (Show on website)
                    </label>
                </div>
            </div>
            
            <!-- Image Upload Section -->
            <div class="form-section">
                <h3>Upload Images</h3>
                <p>Select multiple images to add to this gallery. Supported formats: JPG, PNG, GIF, WebP</p>
                
                <div class="upload-area" id="upload-area">
                    <div class="upload-zone" id="upload-zone">
                        <div class="upload-icon">📁</div>
                        <div class="upload-text">
                            <p><strong>Click to select images</strong> or drag and drop</p>
                            <p>Multiple files supported • Max 10MB per file</p>
                        </div>
                        <input type="file" id="images" name="images[]" multiple accept="image/*" style="display: none;">
                    </div>
                    
                    <div class="upload-preview" id="upload-preview">
                        <!-- Preview images will be displayed here -->
                    </div>
                </div>
                
                <div class="upload-progress" id="upload-progress" style="display: none;">
                    <div class="progress-bar">
                        <div class="progress-fill" id="progress-fill"></div>
                    </div>
                    <div class="progress-text" id="progress-text">0% Complete</div>
                </div>
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" name="save" class="btn btn-blue">Save Gallery</button>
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

.admin-form {
    background: #fff;
    padding: 30px;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.form-sections {
    margin-bottom: 30px;
}

.form-section {
    margin-bottom: 40px;
    padding: 25px;
    background: #f8f9fa;
    border-radius: 6px;
    border-left: 4px solid #007bff;
}

.form-section h3 {
    margin: 0 0 20px 0;
    color: #333;
    font-size: 1.2rem;
}

.form-section p {
    margin: 0 0 20px 0;
    color: #666;
    font-size: 14px;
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

.form-group input:focus,
.form-group textarea:focus {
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

.upload-area {
    margin-top: 20px;
}

.upload-zone {
    border: 3px dashed #ddd;
    border-radius: 8px;
    padding: 40px 20px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
    background: #fff;
}

.upload-zone:hover {
    border-color: #007bff;
    background: #f8f9ff;
}

.upload-zone.dragover {
    border-color: #007bff;
    background: #f0f8ff;
    transform: scale(1.02);
}

.upload-icon {
    font-size: 3rem;
    margin-bottom: 15px;
    opacity: 0.7;
}

.upload-text p {
    margin: 5px 0;
    color: #666;
}

.upload-text strong {
    color: #333;
}

.upload-preview {
    margin-top: 20px;
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
    gap: 15px;
}

.preview-item {
    position: relative;
    background: #fff;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.preview-image {
    width: 100%;
    height: 120px;
    object-fit: cover;
}

.preview-info {
    padding: 10px;
    font-size: 12px;
}

.preview-name {
    font-weight: 600;
    color: #333;
    margin-bottom: 4px;
    word-break: break-all;
}

.preview-size {
    color: #666;
}

.remove-image {
    position: absolute;
    top: 5px;
    right: 5px;
    background: rgba(220, 53, 69, 0.9);
    color: white;
    border: none;
    border-radius: 50%;
    width: 24px;
    height: 24px;
    cursor: pointer;
    font-size: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.3s ease;
}

.remove-image:hover {
    background: rgba(220, 53, 69, 1);
}

.upload-progress {
    margin-top: 20px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 4px;
}

.progress-bar {
    width: 100%;
    height: 8px;
    background: #e9ecef;
    border-radius: 4px;
    overflow: hidden;
    margin-bottom: 10px;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #007bff, #0056b3);
    width: 0%;
    transition: width 0.3s ease;
    border-radius: 4px;
}

.progress-text {
    text-align: center;
    font-size: 14px;
    font-weight: 600;
    color: #666;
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
    
    .form-section {
        padding: 20px;
    }
    
    .upload-zone {
        padding: 30px 15px;
    }
    
    .upload-preview {
        grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
        gap: 10px;
    }
    
    .preview-image {
        height: 100px;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
        margin-bottom: 10px;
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
    
    .form-section {
        padding: 15px;
    }
    
    .upload-preview {
        grid-template-columns: repeat(auto-fill, minmax(80px, 1fr));
    }
    
    .preview-image {
        height: 80px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const nameInput = document.getElementById('name');
    const slugInput = document.getElementById('slug');
    const uploadZone = document.getElementById('upload-zone');
    const fileInput = document.getElementById('images');
    const uploadPreview = document.getElementById('upload-preview');
    const progressContainer = document.getElementById('upload-progress');
    const progressFill = document.getElementById('progress-fill');
    const progressText = document.getElementById('progress-text');
    
    let selectedFiles = [];
    
    // Auto-generate slug from name
    nameInput.addEventListener('input', function() {
        if (!slugInput.value || slugInput.dataset.autoGenerated) {
            const slug = generateSlug(this.value);
            slugInput.value = slug;
            slugInput.dataset.autoGenerated = 'true';
        }
    });
    
    slugInput.addEventListener('input', function() {
        this.dataset.autoGenerated = 'false';
    });
    
    function generateSlug(text) {
        return text.toLowerCase()
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-')
            .trim('-');
    }
    
    // File upload handling
    uploadZone.addEventListener('click', function() {
        fileInput.click();
    });
    
    uploadZone.addEventListener('dragover', function(e) {
        e.preventDefault();
        this.classList.add('dragover');
    });
    
    uploadZone.addEventListener('dragleave', function() {
        this.classList.remove('dragover');
    });
    
    uploadZone.addEventListener('drop', function(e) {
        e.preventDefault();
        this.classList.remove('dragover');
        
        const files = Array.from(e.dataTransfer.files);
        handleFiles(files);
    });
    
    fileInput.addEventListener('change', function() {
        const files = Array.from(this.files);
        handleFiles(files);
    });
    
    function handleFiles(files) {
        const validFiles = files.filter(file => {
            const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            const maxSize = 10 * 1024 * 1024; // 10MB
            
            if (!validTypes.includes(file.type)) {
                alert(`Invalid file type: ${file.name}`);
                return false;
            }
            
            if (file.size > maxSize) {
                alert(`File too large: ${file.name}`);
                return false;
            }
            
            return true;
        });
        
        selectedFiles = [...selectedFiles, ...validFiles];
        displayPreviews();
        updateFileInput();
    }
    
    function displayPreviews() {
        uploadPreview.innerHTML = '';
        
        selectedFiles.forEach((file, index) => {
            const previewItem = document.createElement('div');
            previewItem.className = 'preview-item';
            
            const img = document.createElement('img');
            img.className = 'preview-image';
            img.src = URL.createObjectURL(file);
            img.onload = () => URL.revokeObjectURL(img.src);
            
            const removeBtn = document.createElement('button');
            removeBtn.className = 'remove-image';
            removeBtn.innerHTML = '×';
            removeBtn.type = 'button';
            removeBtn.onclick = () => removeFile(index);
            
            const info = document.createElement('div');
            info.className = 'preview-info';
            info.innerHTML = `
                <div class="preview-name">${file.name}</div>
                <div class="preview-size">${formatFileSize(file.size)}</div>
            `;
            
            previewItem.appendChild(img);
            previewItem.appendChild(removeBtn);
            previewItem.appendChild(info);
            uploadPreview.appendChild(previewItem);
        });
        
        // Show/hide upload zone text based on files
        const uploadText = uploadZone.querySelector('.upload-text');
        const uploadIcon = uploadZone.querySelector('.upload-icon');
        
        if (selectedFiles.length > 0) {
            uploadText.innerHTML = `<p><strong>Click to add more images</strong></p><p>${selectedFiles.length} file(s) selected</p>`;
            uploadIcon.textContent = '📷';
        } else {
            uploadText.innerHTML = `<p><strong>Click to select images</strong> or drag and drop</p><p>Multiple files supported • Max 10MB per file</p>`;
            uploadIcon.textContent = '📁';
        }
    }
    
    function removeFile(index) {
        selectedFiles.splice(index, 1);
        displayPreviews();
        updateFileInput();
    }
    
    function updateFileInput() {
        // Create new DataTransfer object to update file input
        const dt = new DataTransfer();
        selectedFiles.forEach(file => dt.items.add(file));
        fileInput.files = dt.files;
    }
    
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
    
    // Form submission with progress
    document.querySelector('form').addEventListener('submit', function(e) {
        if (selectedFiles.length === 0) {
            return; // Allow submission without images
        }
        
        // Show progress bar
        progressContainer.style.display = 'block';
        
        // Simulate upload progress (in real implementation, you'd use XMLHttpRequest)
        let progress = 0;
        const interval = setInterval(() => {
            progress += Math.random() * 15;
            if (progress > 100) progress = 100;
            
            progressFill.style.width = progress + '%';
            progressText.textContent = Math.round(progress) + '% Complete';
            
            if (progress >= 100) {
                clearInterval(interval);
                progressText.textContent = 'Processing...';
            }
        }, 200);
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>