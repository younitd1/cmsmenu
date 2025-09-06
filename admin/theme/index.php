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
    $theme_settings = [
        'site_name' => trim($_POST['site_name'] ?? ''),
        'site_tagline' => trim($_POST['site_tagline'] ?? ''),
        'logo' => '',
        'favicon' => '',
        'primary_color' => $_POST['primary_color'] ?? '#3498db',
        'secondary_color' => $_POST['secondary_color'] ?? '#2c3e50',
        'accent_color' => $_POST['accent_color'] ?? '#e74c3c',
        'background_color' => $_POST['background_color'] ?? '#ffffff',
        'text_color' => $_POST['text_color'] ?? '#333333',
        'header_style' => $_POST['header_style'] ?? 'default',
        'footer_style' => $_POST['footer_style'] ?? 'default',
        'layout_width' => $_POST['layout_width'] ?? 'container',
        'enable_animations' => isset($_POST['enable_animations']) ? 1 : 0,
        'enable_dark_mode' => isset($_POST['enable_dark_mode']) ? 1 : 0,
        'custom_css' => trim($_POST['custom_css'] ?? ''),
        'custom_js' => trim($_POST['custom_js'] ?? ''),
        'google_fonts' => trim($_POST['google_fonts'] ?? ''),
        'social_facebook' => trim($_POST['social_facebook'] ?? ''),
        'social_twitter' => trim($_POST['social_twitter'] ?? ''),
        'social_instagram' => trim($_POST['social_instagram'] ?? ''),
        'social_youtube' => trim($_POST['social_youtube'] ?? ''),
        'social_linkedin' => trim($_POST['social_linkedin'] ?? ''),
        'contact_email' => trim($_POST['contact_email'] ?? ''),
        'contact_phone' => trim($_POST['contact_phone'] ?? ''),
        'contact_address' => trim($_POST['contact_address'] ?? ''),
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    // Handle logo upload
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (in_array($_FILES['logo']['type'], $allowed_types)) {
            $upload_dir = '../../uploads/theme/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
            $logo_name = 'logo_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $logo_name;
            
            if (move_uploaded_file($_FILES['logo']['tmp_name'], $upload_path)) {
                // Delete old logo
                $old_logo = getSetting('logo');
                if ($old_logo && file_exists($upload_dir . $old_logo)) {
                    unlink($upload_dir . $old_logo);
                }
                $theme_settings['logo'] = $logo_name;
            }
        }
    } else {
        // Keep existing logo
        $theme_settings['logo'] = getSetting('logo');
    }
    
    // Handle favicon upload
    if (isset($_FILES['favicon']) && $_FILES['favicon']['error'] == 0) {
        $allowed_types = ['image/x-icon', 'image/vnd.microsoft.icon', 'image/png'];
        if (in_array($_FILES['favicon']['type'], $allowed_types)) {
            $upload_dir = '../../uploads/theme/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = pathinfo($_FILES['favicon']['name'], PATHINFO_EXTENSION);
            $favicon_name = 'favicon_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $favicon_name;
            
            if (move_uploaded_file($_FILES['favicon']['tmp_name'], $upload_path)) {
                // Delete old favicon
                $old_favicon = getSetting('favicon');
                if ($old_favicon && file_exists($upload_dir . $old_favicon)) {
                    unlink($upload_dir . $old_favicon);
                }
                $theme_settings['favicon'] = $favicon_name;
            }
        }
    } else {
        // Keep existing favicon
        $theme_settings['favicon'] = getSetting('favicon');
    }
    
    // Save settings to database
    try {
        foreach ($theme_settings as $key => $value) {
            $stmt = $pdo->prepare("
                INSERT INTO settings (setting_key, setting_value) 
                VALUES (?, ?) 
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
            ");
            $stmt->execute([$key, $value]);
        }
        
        if (isset($_POST['action']) && $_POST['action'] == 'save_close') {
            header('Location: ../dashboard.php?success=Theme settings saved successfully');
            exit();
        } else {
            $success_message = "Theme settings saved successfully!";
        }
    } catch (Exception $e) {
        $error_message = "Error saving settings: " . $e->getMessage();
    }
}

// Get current settings
function getSetting($key, $default = '') {
    global $pdo;
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $result = $stmt->fetch();
    return $result ? $result['setting_value'] : $default;
}

require_once '../includes/header.php';
?>

<div class="main-content">
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div class="content-wrapper">
        <div class="content-header">
            <h1>Theme Settings</h1>
        </div>
        
        <div class="content-body">
            <?php if ($success_message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-error"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <div class="theme-settings-container">
                <form method="POST" enctype="multipart/form-data" class="theme-form">
                    <!-- Settings Tabs -->
                    <div class="settings-tabs">
                        <button type="button" class="tab-button active" data-tab="general">
                            <i class="fas fa-cog"></i> General
                        </button>
                        <button type="button" class="tab-button" data-tab="colors">
                            <i class="fas fa-palette"></i> Colors
                        </button>
                        <button type="button" class="tab-button" data-tab="layout">
                            <i class="fas fa-layout"></i> Layout
                        </button>
                        <button type="button" class="tab-button" data-tab="social">
                            <i class="fas fa-share-alt"></i> Social
                        </button>
                        <button type="button" class="tab-button" data-tab="custom">
                            <i class="fas fa-code"></i> Custom Code
                        </button>
                    </div>
                    
                    <!-- General Settings -->
                    <div class="tab-content active" id="general">
                        <div class="settings-section">
                            <h3>Site Information</h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="site_tagline">Site Tagline</label>
                                    <input type="text" id="site_tagline" name="site_tagline" class="form-control"
                                           value="<?php echo htmlspecialchars(getSetting('site_tagline', 'Your website description')); ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="logo">Logo</label>
                                    <div class="file-upload-section">
                                        <input type="file" id="logo" name="logo" class="file-input" accept="image/*">
                                        <div class="current-file">
                                            <?php if (getSetting('logo')): ?>
                                                <img src="../../uploads/theme/<?php echo htmlspecialchars(getSetting('logo')); ?>" 
                                                     alt="Current Logo" class="current-logo">
                                                <span>Current logo</span>
                                            <?php else: ?>
                                                <span class="no-file">No logo uploaded</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="favicon">Favicon</label>
                                    <div class="file-upload-section">
                                        <input type="file" id="favicon" name="favicon" class="file-input" accept=".ico,.png">
                                        <div class="current-file">
                                            <?php if (getSetting('favicon')): ?>
                                                <img src="../../uploads/theme/<?php echo htmlspecialchars(getSetting('favicon')); ?>" 
                                                     alt="Current Favicon" class="current-favicon">
                                                <span>Current favicon</span>
                                            <?php else: ?>
                                                <span class="no-file">No favicon uploaded</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="google_fonts">Google Fonts</label>
                                <input type="text" id="google_fonts" name="google_fonts" class="form-control"
                                       placeholder="e.g., Roboto:300,400,500,700|Open+Sans:300,400,600"
                                       value="<?php echo htmlspecialchars(getSetting('google_fonts')); ?>">
                                <small class="form-help">Enter Google Fonts URL parameters. Leave empty to use default fonts.</small>
                            </div>
                        </div>
                        
                        <div class="settings-section">
                            <h3>Contact Information</h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="contact_email">Contact Email</label>
                                    <input type="email" id="contact_email" name="contact_email" class="form-control"
                                           value="<?php echo htmlspecialchars(getSetting('contact_email')); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="contact_phone">Contact Phone</label>
                                    <input type="text" id="contact_phone" name="contact_phone" class="form-control"
                                           value="<?php echo htmlspecialchars(getSetting('contact_phone')); ?>">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="contact_address">Contact Address</label>
                                <textarea id="contact_address" name="contact_address" class="form-control" rows="3"
                                          placeholder="Enter full contact address..."><?php echo htmlspecialchars(getSetting('contact_address')); ?></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Colors Settings -->
                    <div class="tab-content" id="colors">
                        <div class="settings-section">
                            <h3>Color Scheme</h3>
                            
                            <div class="color-grid">
                                <div class="color-group">
                                    <label for="primary_color">Primary Color</label>
                                    <div class="color-input-group">
                                        <input type="color" id="primary_color" name="primary_color" class="color-picker"
                                               value="<?php echo getSetting('primary_color', '#3498db'); ?>">
                                        <input type="text" class="color-text" value="<?php echo getSetting('primary_color', '#3498db'); ?>"
                                               onchange="document.getElementById('primary_color').value = this.value">
                                    </div>
                                </div>
                                
                                <div class="color-group">
                                    <label for="secondary_color">Secondary Color</label>
                                    <div class="color-input-group">
                                        <input type="color" id="secondary_color" name="secondary_color" class="color-picker"
                                               value="<?php echo getSetting('secondary_color', '#2c3e50'); ?>">
                                        <input type="text" class="color-text" value="<?php echo getSetting('secondary_color', '#2c3e50'); ?>"
                                               onchange="document.getElementById('secondary_color').value = this.value">
                                    </div>
                                </div>
                                
                                <div class="color-group">
                                    <label for="accent_color">Accent Color</label>
                                    <div class="color-input-group">
                                        <input type="color" id="accent_color" name="accent_color" class="color-picker"
                                               value="<?php echo getSetting('accent_color', '#e74c3c'); ?>">
                                        <input type="text" class="color-text" value="<?php echo getSetting('accent_color', '#e74c3c'); ?>"
                                               onchange="document.getElementById('accent_color').value = this.value">
                                    </div>
                                </div>
                                
                                <div class="color-group">
                                    <label for="background_color">Background Color</label>
                                    <div class="color-input-group">
                                        <input type="color" id="background_color" name="background_color" class="color-picker"
                                               value="<?php echo getSetting('background_color', '#ffffff'); ?>">
                                        <input type="text" class="color-text" value="<?php echo getSetting('background_color', '#ffffff'); ?>"
                                               onchange="document.getElementById('background_color').value = this.value">
                                    </div>
                                </div>
                                
                                <div class="color-group">
                                    <label for="text_color">Text Color</label>
                                    <div class="color-input-group">
                                        <input type="color" id="text_color" name="text_color" class="color-picker"
                                               value="<?php echo getSetting('text_color', '#333333'); ?>">
                                        <input type="text" class="color-text" value="<?php echo getSetting('text_color', '#333333'); ?>"
                                               onchange="document.getElementById('text_color').value = this.value">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="color-preview">
                                <h4>Preview</h4>
                                <div class="preview-box" id="colorPreview">
                                    <div class="preview-header">Header Area</div>
                                    <div class="preview-content">
                                        <h3>Sample Heading</h3>
                                        <p>This is sample text content to show how your colors will look.</p>
                                        <button class="preview-btn-primary">Primary Button</button>
                                        <button class="preview-btn-secondary">Secondary Button</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Layout Settings -->
                    <div class="tab-content" id="layout">
                        <div class="settings-section">
                            <h3>Layout Options</h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="layout_width">Layout Width</label>
                                    <select id="layout_width" name="layout_width" class="form-control">
                                        <option value="container" <?php echo getSetting('layout_width') == 'container' ? 'selected' : ''; ?>>
                                            Container (1200px max)
                                        </option>
                                        <option value="container-fluid" <?php echo getSetting('layout_width') == 'container-fluid' ? 'selected' : ''; ?>>
                                            Full Width
                                        </option>
                                        <option value="boxed" <?php echo getSetting('layout_width') == 'boxed' ? 'selected' : ''; ?>>
                                            Boxed (1000px max)
                                        </option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="header_style">Header Style</label>
                                    <select id="header_style" name="header_style" class="form-control">
                                        <option value="default" <?php echo getSetting('header_style') == 'default' ? 'selected' : ''; ?>>
                                            Default
                                        </option>
                                        <option value="centered" <?php echo getSetting('header_style') == 'centered' ? 'selected' : ''; ?>>
                                            Centered
                                        </option>
                                        <option value="minimal" <?php echo getSetting('header_style') == 'minimal' ? 'selected' : ''; ?>>
                                            Minimal
                                        </option>
                                        <option value="sticky" <?php echo getSetting('header_style') == 'sticky' ? 'selected' : ''; ?>>
                                            Sticky
                                        </option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="footer_style">Footer Style</label>
                                <select id="footer_style" name="footer_style" class="form-control">
                                    <option value="default" <?php echo getSetting('footer_style') == 'default' ? 'selected' : ''; ?>>
                                        Default
                                    </option>
                                    <option value="minimal" <?php echo getSetting('footer_style') == 'minimal' ? 'selected' : ''; ?>>
                                        Minimal
                                    </option>
                                    <option value="columns" <?php echo getSetting('footer_style') == 'columns' ? 'selected' : ''; ?>>
                                        Multi-Column
                                    </option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <div class="checkbox-group">
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="enable_animations" value="1" 
                                               <?php echo getSetting('enable_animations') ? 'checked' : ''; ?>>
                                        <span class="checkmark"></span>
                                        Enable Animations
                                    </label>
                                    <small>Enable CSS animations and transitions</small>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <div class="checkbox-group">
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="enable_dark_mode" value="1" 
                                               <?php echo getSetting('enable_dark_mode') ? 'checked' : ''; ?>>
                                        <span class="checkmark"></span>
                                        Enable Dark Mode Toggle
                                    </label>
                                    <small>Allow users to switch between light and dark themes</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Social Settings -->
                    <div class="tab-content" id="social">
                        <div class="settings-section">
                            <h3>Social Media Links</h3>
                            
                            <div class="form-group">
                                <label for="social_facebook">Facebook URL</label>
                                <input type="url" id="social_facebook" name="social_facebook" class="form-control"
                                       placeholder="https://facebook.com/yourpage"
                                       value="<?php echo htmlspecialchars(getSetting('social_facebook')); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="social_twitter">Twitter URL</label>
                                <input type="url" id="social_twitter" name="social_twitter" class="form-control"
                                       placeholder="https://twitter.com/youraccount"
                                       value="<?php echo htmlspecialchars(getSetting('social_twitter')); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="social_instagram">Instagram URL</label>
                                <input type="url" id="social_instagram" name="social_instagram" class="form-control"
                                       placeholder="https://instagram.com/youraccount"
                                       value="<?php echo htmlspecialchars(getSetting('social_instagram')); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="social_youtube">YouTube URL</label>
                                <input type="url" id="social_youtube" name="social_youtube" class="form-control"
                                       placeholder="https://youtube.com/c/yourchannel"
                                       value="<?php echo htmlspecialchars(getSetting('social_youtube')); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="social_linkedin">LinkedIn URL</label>
                                <input type="url" id="social_linkedin" name="social_linkedin" class="form-control"
                                       placeholder="https://linkedin.com/company/yourcompany"
                                       value="<?php echo htmlspecialchars(getSetting('social_linkedin')); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Custom Code Settings -->
                    <div class="tab-content" id="custom">
                        <div class="settings-section">
                            <h3>Custom CSS</h3>
                            
                            <div class="form-group">
                                <label for="custom_css">Additional CSS</label>
                                <textarea id="custom_css" name="custom_css" class="form-control code-editor" rows="10"
                                          placeholder="Enter your custom CSS here..."><?php echo htmlspecialchars(getSetting('custom_css')); ?></textarea>
                                <small class="form-help">This CSS will be added to the head of your website</small>
                            </div>
                        </div>
                        
                        <div class="settings-section">
                            <h3>Custom JavaScript</h3>
                            
                            <div class="form-group">
                                <label for="custom_js">Additional JavaScript</label>
                                <textarea id="custom_js" name="custom_js" class="form-control code-editor" rows="10"
                                          placeholder="Enter your custom JavaScript here..."><?php echo htmlspecialchars(getSetting('custom_js')); ?></textarea>
                                <small class="form-help">This JavaScript will be added before the closing body tag</small>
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
                        <a href="../dashboard.php" class="btn btn-danger">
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

.theme-settings-container {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    overflow: hidden;
}

.settings-tabs {
    display: flex;
    background: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

.tab-button {
    flex: 1;
    padding: 15px 20px;
    border: none;
    background: none;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    color: #6c757d;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.tab-button:hover {
    color: #495057;
    background: #e9ecef;
}

.tab-button.active {
    color: #3498db;
    background: white;
    border-bottom: 3px solid #3498db;
}

.tab-content {
    display: none;
    padding: 30px;
}

.tab-content.active {
    display: block;
}

.settings-section {
    margin-bottom: 40px;
    padding: 20px;
    border: 1px solid #eee;
    border-radius: 8px;
    background: #fafafa;
}

.settings-section h3 {
    margin: 0 0 20px 0;
    color: #2c3e50;
    font-size: 1.3rem;
    border-bottom: 2px solid #3498db;
    padding-bottom: 10px;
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

.file-upload-section {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.current-file {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px;
    background: #f8f9fa;
    border-radius: 5px;
}

.current-logo {
    max-width: 100px;
    max-height: 50px;
}

.current-favicon {
    width: 32px;
    height: 32px;
}

.no-file {
    color: #6c757d;
    font-style: italic;
}

.color-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.color-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.color-input-group {
    display: flex;
    gap: 10px;
    align-items: center;
}

.color-picker {
    width: 60px;
    height: 40px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

.color-text {
    flex: 1;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-family: monospace;
    font-size: 14px;
}

.color-preview {
    margin-top: 30px;
}

.preview-box {
    border: 1px solid #ddd;
    border-radius: 8px;
    overflow: hidden;
    margin-top: 15px;
}

.preview-header {
    padding: 15px 20px;
    font-weight: 600;
    border-bottom: 1px solid #eee;
}

.preview-content {
    padding: 20px;
}

.preview-content h3 {
    margin: 0 0 10px 0;
}

.preview-content p {
    margin-bottom: 15px;
}

.preview-btn-primary, .preview-btn-secondary {
    padding: 8px 16px;
    border: none;
    border-radius: 5px;
    margin-right: 10px;
    cursor: pointer;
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

.code-editor {
    font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
    font-size: 13px;
    line-height: 1.5;
}

.form-actions {
    display: flex;
    gap: 15px;
    justify-content: flex-start;
    padding: 20px 30px;
    background: #f8f9fa;
    border-top: 1px solid #dee2e6;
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
    
    .settings-tabs {
        flex-wrap: wrap;
    }
    
    .tab-button {
        flex: 1 1 50%;
        min-width: 120px;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .color-grid {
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
    .tab-content {
        padding: 15px;
    }
    
    .settings-section {
        padding: 15px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Tab functionality
    const tabButtons = document.querySelectorAll('.tab-button');
    const tabContents = document.querySelectorAll('.tab-content');

    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetTab = this.dataset.tab;
            
            // Remove active class from all tabs and contents
            tabButtons.forEach(btn => btn.classList.remove('active'));
            tabContents.forEach(content => content.classList.remove('active'));
            
            // Add active class to clicked tab and corresponding content
            this.classList.add('active');
            document.getElementById(targetTab).classList.add('active');
        });
    });

    // Color picker sync
    const colorPickers = document.querySelectorAll('.color-picker');
    colorPickers.forEach(picker => {
        picker.addEventListener('change', function() {
            const textInput = this.parentNode.querySelector('.color-text');
            if (textInput) {
                textInput.value = this.value;
            }
            updateColorPreview();
        });
    });

    // Color text input sync
    const colorTextInputs = document.querySelectorAll('.color-text');
    colorTextInputs.forEach(input => {
        input.addEventListener('change', function() {
            updateColorPreview();
        });
    });

    // Update color preview
    function updateColorPreview() {
        const preview = document.getElementById('colorPreview');
        const primaryColor = document.getElementById('primary_color').value;
        const secondaryColor = document.getElementById('secondary_color').value;
        const accentColor = document.getElementById('accent_color').value;
        const backgroundColor = document.getElementById('background_color').value;
        const textColor = document.getElementById('text_color').value;

        if (preview) {
            preview.style.backgroundColor = backgroundColor;
            preview.style.color = textColor;
            
            const header = preview.querySelector('.preview-header');
            if (header) {
                header.style.backgroundColor = secondaryColor;
                header.style.color = 'white';
            }
            
            const primaryBtn = preview.querySelector('.preview-btn-primary');
            if (primaryBtn) {
                primaryBtn.style.backgroundColor = primaryColor;
                primaryBtn.style.color = 'white';
            }
            
            const secondaryBtn = preview.querySelector('.preview-btn-secondary');
            if (secondaryBtn) {
                secondaryBtn.style.backgroundColor = accentColor;
                secondaryBtn.style.color = 'white';
            }
        }
    }

    // Initialize color preview
    updateColorPreview();

    // File input labels
    const fileInputs = document.querySelectorAll('.file-input');
    fileInputs.forEach(input => {
        input.addEventListener('change', function() {
            const fileName = this.files[0]?.name || 'No file chosen';
            const currentFile = this.parentNode.querySelector('.current-file span');
            if (currentFile && this.files[0]) {
                currentFile.textContent = `Selected: ${fileName}`;
            }
        });
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>site_name">Site Name</label>
                                    <input type="text" id="site_name" name="site_name" class="form-control"
                                           value="<?php echo htmlspecialchars(getSetting('site_name', 'My CMS Site')); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="