<?php
require_once '../includes/auth.php';
require_once '../includes/header.php';

// Get active tab
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'general';

// Handle form submission
if ($_POST) {
    $success_message = '';
    
    if ($active_tab === 'general') {
        $site_name = trim($_POST['site_name']);
        $site_description = trim($_POST['site_description']);
        $admin_email = trim($_POST['admin_email']);
        $timezone = $_POST['timezone'];
        
        // Update general settings
        $settings = [
            'site_name' => $site_name,
            'site_description' => $site_description,
            'admin_email' => $admin_email,
            'timezone' => $timezone
        ];
        
        foreach ($settings as $key => $value) {
            $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $stmt->execute([$key, $value]);
        }
        $success_message = 'General settings updated successfully!';
        
    } elseif ($active_tab === 'seo') {
        $meta_keywords = trim($_POST['meta_keywords']);
        $meta_description = trim($_POST['meta_description']);
        $google_analytics = trim($_POST['google_analytics']);
        
        // Update SEO settings
        $settings = [
            'meta_keywords' => $meta_keywords,
            'meta_description' => $meta_description,
            'google_analytics' => $google_analytics
        ];
        
        foreach ($settings as $key => $value) {
            $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $stmt->execute([$key, $value]);
        }
        $success_message = 'SEO settings updated successfully!';
        
    } elseif ($active_tab === 'email') {
        $smtp_host = trim($_POST['smtp_host']);
        $smtp_port = trim($_POST['smtp_port']);
        $smtp_username = trim($_POST['smtp_username']);
        $smtp_password = trim($_POST['smtp_password']);
        
        // Update email settings
        $settings = [
            'smtp_host' => $smtp_host,
            'smtp_port' => $smtp_port,
            'smtp_username' => $smtp_username,
            'smtp_password' => $smtp_password
        ];
        
        foreach ($settings as $key => $value) {
            $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $stmt->execute([$key, $value]);
        }
        $success_message = 'Email settings updated successfully!';
    }
}

// Fetch current settings
$stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
$settings = [];
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>

<div class="admin-content">
    <h1 class="page-title">Settings</h1>
    
    <?php if (isset($success_message)): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($success_message); ?>
        </div>
    <?php endif; ?>
    
    <div class="settings-container">
        <!-- Tab Navigation -->
        <div class="tab-navigation">
            <a href="?tab=general" class="tab-link <?php echo $active_tab === 'general' ? 'active' : ''; ?>">
                General
            </a>
            <a href="?tab=seo" class="tab-link <?php echo $active_tab === 'seo' ? 'active' : ''; ?>">
                SEO
            </a>
            <a href="?tab=email" class="tab-link <?php echo $active_tab === 'email' ? 'active' : ''; ?>">
                Email
            </a>
            <a href="?tab=maintenance" class="tab-link <?php echo $active_tab === 'maintenance' ? 'active' : ''; ?>">
                Maintenance
            </a>
        </div>
        
        <!-- Tab Content -->
        <div class="tab-content">
            <?php if ($active_tab === 'general'): ?>
                <form method="POST" class="settings-form">
                    <h2>General Settings</h2>
                    
                    <div class="form-group">
                        <label for="site_name">Site Name</label>
                        <input type="text" id="site_name" name="site_name" value="<?php echo htmlspecialchars($settings['site_name'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="site_description">Site Description</label>
                        <textarea id="site_description" name="site_description" rows="3"><?php echo htmlspecialchars($settings['site_description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="admin_email">Admin Email</label>
                        <input type="email" id="admin_email" name="admin_email" value="<?php echo htmlspecialchars($settings['admin_email'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="timezone">Timezone</label>
                        <select id="timezone" name="timezone">
                            <option value="UTC" <?php echo ($settings['timezone'] ?? '') === 'UTC' ? 'selected' : ''; ?>>UTC</option>
                            <option value="America/New_York" <?php echo ($settings['timezone'] ?? '') === 'America/New_York' ? 'selected' : ''; ?>>Eastern Time</option>
                            <option value="America/Chicago" <?php echo ($settings['timezone'] ?? '') === 'America/Chicago' ? 'selected' : ''; ?>>Central Time</option>
                            <option value="America/Denver" <?php echo ($settings['timezone'] ?? '') === 'America/Denver' ? 'selected' : ''; ?>>Mountain Time</option>
                            <option value="America/Los_Angeles" <?php echo ($settings['timezone'] ?? '') === 'America/Los_Angeles' ? 'selected' : ''; ?>>Pacific Time</option>
                        </select>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-blue">Save</button>
                    </div>
                </form>
                
            <?php elseif ($active_tab === 'seo'): ?>
                <form method="POST" class="settings-form">
                    <h2>SEO Settings</h2>
                    
                    <div class="form-group">
                        <label for="meta_keywords">Meta Keywords</label>
                        <input type="text" id="meta_keywords" name="meta_keywords" value="<?php echo htmlspecialchars($settings['meta_keywords'] ?? ''); ?>">
                        <small>Separate keywords with commas</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="meta_description">Meta Description</label>
                        <textarea id="meta_description" name="meta_description" rows="3"><?php echo htmlspecialchars($settings['meta_description'] ?? ''); ?></textarea>
                        <small>Recommended: 150-160 characters</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="google_analytics">Google Analytics Code</label>
                        <textarea id="google_analytics" name="google_analytics" rows="5" placeholder="Paste your Google Analytics tracking code here"><?php echo htmlspecialchars($settings['google_analytics'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-blue">Save</button>
                    </div>
                </form>
                
            <?php elseif ($active_tab === 'email'): ?>
                <form method="POST" class="settings-form">
                    <h2>Email Settings</h2>
                    
                    <div class="form-group">
                        <label for="smtp_host">SMTP Host</label>
                        <input type="text" id="smtp_host" name="smtp_host" value="<?php echo htmlspecialchars($settings['smtp_host'] ?? ''); ?>" placeholder="smtp.gmail.com">
                    </div>
                    
                    <div class="form-group">
                        <label for="smtp_port">SMTP Port</label>
                        <input type="number" id="smtp_port" name="smtp_port" value="<?php echo htmlspecialchars($settings['smtp_port'] ?? '587'); ?>" placeholder="587">
                    </div>
                    
                    <div class="form-group">
                        <label for="smtp_username">SMTP Username</label>
                        <input type="text" id="smtp_username" name="smtp_username" value="<?php echo htmlspecialchars($settings['smtp_username'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="smtp_password">SMTP Password</label>
                        <input type="password" id="smtp_password" name="smtp_password" value="<?php echo htmlspecialchars($settings['smtp_password'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-blue">Save</button>
                        <button type="button" class="btn btn-gray" onclick="testEmail()">Test Email</button>
                    </div>
                </form>
                
            <?php elseif ($active_tab === 'maintenance'): ?>
                <div class="settings-form">
                    <h2>Maintenance & Backup</h2>
                    
                    <div class="maintenance-section">
                        <h3>Database Backup</h3>
                        <p>Create a backup of your database to keep your data safe.</p>
                        <button type="button" class="btn btn-green" onclick="createBackup()">Create Backup</button>
                    </div>
                    
                    <div class="maintenance-section">
                        <h3>Cache Management</h3>
                        <p>Clear cached files to improve performance.</p>
                        <button type="button" class="btn btn-gray" onclick="clearCache()">Clear Cache</button>
                    </div>
                    
                    <div class="maintenance-section">
                        <h3>System Information</h3>
                        <div class="system-info">
                            <p><strong>PHP Version:</strong> <?php echo phpversion(); ?></p>
                            <p><strong>MySQL Version:</strong> <?php echo $pdo->query('SELECT VERSION()')->fetchColumn(); ?></p>
                            <p><strong>Server Software:</strong> <?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.admin-content {
    padding: 20px;
    max-width: 1000px;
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

.alert-success {
    background-color: #eafaf1;
    color: #00b894;
    border-color: #00b894;
}

.settings-container {
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    overflow: hidden;
}

.tab-navigation {
    display: flex;
    background: #f8f9fa;
    border-bottom: 1px solid #e0e0e0;
}

.tab-link {
    padding: 15px 25px;
    text-decoration: none;
    color: #666;
    font-weight: 500;
    border-bottom: 3px solid transparent;
    transition: all 0.3s ease;
}

.tab-link:hover {
    background: #e9ecef;
    color: #333;
}

.tab-link.active {
    color: #007bff;
    border-bottom-color: #007bff;
    background: #fff;
}

.tab-content {
    padding: 30px;
}

.settings-form h2 {
    margin: 0 0 30px 0;
    color: #333;
    font-size: 1.5rem;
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
.form-group input[type="email"],
.form-group input[type="number"],
.form-group input[type="password"],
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

.btn-blue {
    background-color: #007bff;
    color: white;
}

.btn-blue:hover {
    background-color: #0056b3;
}

.btn-green {
    background-color: #00b894;
    color: white;
}

.btn-green:hover {
    background-color: #00a085;
}

.btn-gray {
    background-color: #6c757d;
    color: white;
}

.btn-gray:hover {
    background-color: #5a6268;
}

.maintenance-section {
    margin-bottom: 40px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 4px;
    border-left: 4px solid #007bff;
}

.maintenance-section h3 {
    margin: 0 0 10px 0;
    color: #333;
}

.maintenance-section p {
    margin: 0 0 15px 0;
    color: #666;
}

.system-info {
    background: #fff;
    padding: 15px;
    border-radius: 4px;
    margin-top: 10px;
}

.system-info p {
    margin: 8px 0;
    font-size: 14px;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .admin-content {
        padding: 15px;
    }
    
    .page-title {
        font-size: 1.5rem;
    }
    
    .tab-navigation {
        flex-wrap: wrap;
    }
    
    .tab-link {
        flex: 1;
        text-align: center;
        padding: 12px 15px;
        font-size: 14px;
    }
    
    .tab-content {
        padding: 20px;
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
    
    .tab-navigation {
        display: block;
    }
    
    .tab-link {
        display: block;
        border-bottom: 1px solid #e0e0e0;
        border-right: none;
    }
    
    .tab-content {
        padding: 15px;
    }
    
    .maintenance-section {
        padding: 15px;
    }
}
/*EXTRA CODES*/
.btn-red {
    background-color: #dc3545;
    color: white;
}

.btn-red:hover {
    background-color: #c82333;
}

/* Additional backup and maintenance styles */
.backup-list-container {
    margin-top: 25px;
}

.backup-list-container h4 {
    margin-bottom: 15px;
    color: #333;
    font-size: 1.1rem;
}

.backup-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px;
    background: #fff;
    border: 1px solid #e0e0e0;
    border-radius: 6px;
    margin-bottom: 10px;
    transition: box-shadow 0.3s ease;
}

.backup-item:hover {
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.backup-info {
    flex: 1;
}

.backup-info strong {
    display: block;
    color: #333;
    font-size: 14px;
    margin-bottom: 4px;
}

.backup-info small {
    color: #666;
    font-size: 12px;
}

.backup-actions {
    display: flex;
    gap: 8px;
}

.backup-actions .btn {
    padding: 8px 16px;
    font-size: 12px;
    min-width: auto;
}

/* Status messages */
.status-message {
    padding: 12px 16px;
    border-radius: 4px;
    margin: 15px 0;
    border: 1px solid;
}

.status-success {
    background: #d4edda;
    color: #155724;
    border-color: #c3e6cb;
}

.status-error {
    background: #f8d7da;
    color: #721c24;
    border-color: #f5c6cb;
}

.status-info {
    background: #d1ecf1;
    color: #0c5460;
    border-color: #bee5eb;
}

.status-warning {
    background: #fff3cd;
    color: #856404;
    border-color: #ffeaa7;
}

/* Stats display */
.stats-display {
    background: #fff;
    padding: 20px;
    border-radius: 6px;
    border: 1px solid #e0e0e0;
    margin: 15px 0;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
}

.stat-item {
    text-align: center;
    padding: 20px 15px;
    background: #f8f9fa;
    border-radius: 6px;
    border: 1px solid #e9ecef;
    transition: transform 0.2s ease;
}

.stat-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.stat-value {
    font-size: 2rem;
    font-weight: bold;
    color: #007bff;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 0.9rem;
    color: #666;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* System info grid */
.system-info {
    background: #fff;
    padding: 20px;
    border-radius: 6px;
    border: 1px solid #e0e0e0;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 15px;
}

.info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 15px;
    background: #f8f9fa;
    border-radius: 4px;
    border-left: 3px solid #007bff;
}

.info-item strong {
    color: #333;
    font-weight: 600;
}

.info-item span {
    color: #666;
    font-family: monospace;
    font-size: 0.9rem;
}

/* Loading states */
.loading {
    text-align: center;
    color: #666;
    font-style: italic;
    padding: 20px;
}

/* Test results for email */
.test-results {
    margin-top: 20px;
    padding: 15px;
    border-radius: 4px;
    border: 1px solid #e0e0e0;
}

/* Enhanced mobile responsiveness */
@media (max-width: 768px) {
    .settings-container {
        margin: 0 -15px;
        border-radius: 0;
    }
    
    .tab-navigation {
        overflow-x: auto;
        white-space: nowrap;
        -webkit-overflow-scrolling: touch;
    }
    
    .tab-link {
        flex: none;
        min-width: 120px;
        padding: 12px 20px;
        font-size: 13px;
    }
    
    .backup-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }
    
    .backup-actions {
        width: 100%;
        justify-content: space-between;
    }
    
    .backup-actions .btn {
        flex: 1;
    }
    
    .stats-grid {
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 10px;
    }
    
    .stat-item {
        padding: 15px 10px;
    }
    
    .stat-value {
        font-size: 1.5rem;
    }
    
    .info-grid {
        grid-template-columns: 1fr;
    }
    
    .info-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
    
    .maintenance-section {
        padding: 20px 15px;
    }
    
    .backup-controls {
        flex-direction: column;
        gap: 8px;
    }
    
    .backup-controls .btn {
        width: 100%;
    }
}

@media (max-width: 480px) {
    .tab-content {
        padding: 15px;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .stat-value {
        font-size: 1.3rem;
    }
    
    .backup-actions {
        flex-direction: column;
        gap: 8px;
    }
}
</style>

<script>
// Email Configuration Test Function
async function testEmailConfiguration() {
    const resultsDiv = document.getElementById('email-test-results');
    const testButton = document.querySelector('button[onclick="testEmailConfiguration()"]');
    
    // Show loading state
    resultsDiv.style.display = 'block';
    resultsDiv.className = 'test-results status-info';
    resultsDiv.innerHTML = '<p>Testing email configuration...</p>';
    testButton.disabled = true;
    testButton.textContent = 'Testing...';
    
    try {
        const formData = new FormData();
        formData.append('action', 'test_email');
        formData.append('smtp_host', document.getElementById('smtp_host').value);
        formData.append('smtp_port', document.getElementById('smtp_port').value);
        formData.append('smtp_username', document.getElementById('smtp_username').value);
        formData.append('smtp_password', document.getElementById('smtp_password').value);
        
        const response = await fetch('ajax/test_email.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            resultsDiv.className = 'test-results status-success';
            resultsDiv.innerHTML = '<p><strong>Success!</strong> Test email sent successfully.</p>';
        } else {
            resultsDiv.className = 'test-results status-error';
            resultsDiv.innerHTML = '<p><strong>Error:</strong> ' + result.message + '</p>';
        }
    } catch (error) {
        resultsDiv.className = 'test-results status-error';
        resultsDiv.innerHTML = '<p><strong>Error:</strong> Failed to test email configuration.</p>';
    }
    
    // Reset button
    testButton.disabled = false;
    testButton.textContent = 'Test Email';
}

// Database Backup Functions
async function createBackup() {
    const statusDiv = document.getElementById('backup-status');
    const createButton = document.querySelector('button[onclick="createBackup()"]');
    
    // Show loading state
    statusDiv.style.display = 'block';
    statusDiv.className = 'status-message status-info';
    statusDiv.innerHTML = '<p>Creating backup...</p>';
    createButton.disabled = true;
    createButton.textContent = 'Creating...';
    
    try {
        const response = await fetch('ajax/backup.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ action: 'create' })
        });
        
        const result = await response.json();
        
        if (result.success) {
            statusDiv.className = 'status-message status-success';
            statusDiv.innerHTML = '<p><strong>Success!</strong> Backup created: ' + result.filename + '</p>';
            loadBackupList(); // Refresh the backup list
        } else {
            statusDiv.className = 'status-message status-error';
            statusDiv.innerHTML = '<p><strong>Error:</strong> ' + result.message + '</p>';
        }
    } catch (error) {
        statusDiv.className = 'status-message status-error';
        statusDiv.innerHTML = '<p><strong>Error:</strong> Failed to create backup.</p>';
    }
    
    // Reset button
    createButton.disabled = false;
    createButton.textContent = 'Create New Backup';
}

async function loadBackupList() {
    const backupListDiv = document.getElementById('backup-list');
    
    backupListDiv.innerHTML = '<p class="loading">Loading backups...</p>';
    
    try {
        const response = await fetch('ajax/backup.php?action=list');
        const result = await response.json();
        
        if (result.success && result.backups.length > 0) {
            let html = '';
            result.backups.forEach(backup => {
                html += `
                    <div class="backup-item">
                        <div class="backup-info">
                            <strong>${backup.filename}</strong>
                            <small>Created: ${backup.date} | Size: ${backup.size}</small>
                        </div>
                        <div class="backup-actions">
                            <button class="btn btn-blue" onclick="downloadBackup('${backup.filename}')">Download</button>
                            <button class="btn btn-red" onclick="deleteBackup('${backup.filename}')">Delete</button>
                        </div>
                    </div>
                `;
            });
            backupListDiv.innerHTML = html;
        } else if (result.success && result.backups.length === 0) {
            backupListDiv.innerHTML = '<p>No backups found. Create your first backup.</p>';
        } else {
            backupListDiv.innerHTML = '<p class="status-error">Failed to load backup list.</p>';
        }
    } catch (error) {
        backupListDiv.innerHTML = '<p class="status-error">Failed to load backup list.</p>';
    }
}

async function downloadBackup(filename) {
    window.location.href = `ajax/backup.php?action=download&filename=${encodeURIComponent(filename)}`;
}

async function deleteBackup(filename) {
    if (!confirm(`Are you sure you want to delete backup: ${filename}?`)) {
        return;
    }
    
    try {
        const response = await fetch('ajax/backup.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ 
                action: 'delete',
                filename: filename
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            loadBackupList(); // Refresh the backup list
        } else {
            alert('Error deleting backup: ' + result.message);
        }
    } catch (error) {
        alert('Failed to delete backup.');
    }
}

// Cache Management Functions
async function clearCache() {
    const statusDiv = document.getElementById('cache-status');
    const clearButton = document.querySelector('button[onclick="clearCache()"]');
    
    // Show loading state
    statusDiv.style.display = 'block';
    statusDiv.className = 'status-message status-info';
    statusDiv.innerHTML = '<p>Clearing cache...</p>';
    clearButton.disabled = true;
    clearButton.textContent = 'Clearing...';
    
    try {
        const response = await fetch('ajax/cache.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ action: 'clear' })
        });
        
        const result = await response.json();
        
        if (result.success) {
            statusDiv.className = 'status-message status-success';
            statusDiv.innerHTML = '<p><strong>Success!</strong> Cache cleared successfully. Files removed: ' + result.files_removed + '</p>';
            loadCacheStats(); // Refresh cache stats
        } else {
            statusDiv.className = 'status-message status-error';
            statusDiv.innerHTML = '<p><strong>Error:</strong> ' + result.message + '</p>';
        }
    } catch (error) {
        statusDiv.className = 'status-message status-error';
        statusDiv.innerHTML = '<p><strong>Error:</strong> Failed to clear cache.</p>';
    }
    
    // Reset button
    clearButton.disabled = false;
    clearButton.textContent = 'Clear All Cache';
}

async function loadCacheStats() {
    const cacheStatsDiv = document.getElementById('cache-stats');
    
    cacheStatsDiv.innerHTML = '<p class="loading">Loading cache statistics...</p>';
    
    try {
        const response = await fetch('ajax/cache.php?action=stats');
        const result = await response.json();
        
        if (result.success) {
            const stats = result.stats;
            const html = `
                <div class="stats-grid">
                    <div class="stat-item">
                        <div class="stat-value">${stats.total_files}</div>
                        <div class="stat-label">Cache Files</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value">${stats.total_size}</div>
                        <div class="stat-label">Total Size</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value">${stats.oldest_file}</div>
                        <div class="stat-label">Oldest File</div>
                    </div>
                </div>
            `;
            cacheStatsDiv.innerHTML = html;
        } else {
            cacheStatsDiv.innerHTML = '<p class="status-error">Failed to load cache statistics.</p>';
        }
    } catch (error) {
        cacheStatsDiv.innerHTML = '<p class="status-error">Failed to load cache statistics.</p>';
    }
}

async function loadDatabaseStats() {
    const dbStatsDiv = document.getElementById('database-stats');
    
    dbStatsDiv.innerHTML = '<p class="loading">Loading database statistics...</p>';
    
    try {
        const response = await fetch('ajax/database_stats.php');
        const result = await response.json();
        
        if (result.success) {
            const stats = result.stats;
            let html = '<div class="stats-grid">';
            
            Object.keys(stats.tables).forEach(table => {
                html += `
                    <div class="stat-item">
                        <div class="stat-value">${stats.tables[table]}</div>
                        <div class="stat-label">${table} Records</div>
                    </div>
                `;
            });
            
            html += `
                    <div class="stat-item">
                        <div class="stat-value">${stats.database_size}</div>
                        <div class="stat-label">Database Size</div>
                    </div>
                </div>
            `;
            
            dbStatsDiv.innerHTML = html;
        } else {
            dbStatsDiv.innerHTML = '<p class="status-error">Failed to load database statistics.</p>';
        }
    } catch (error) {
        dbStatsDiv.innerHTML = '<p class="status-error">Failed to load database statistics.</p>';
    }
}

// Load initial data when page loads
document.addEventListener('DOMContentLoaded', function() {
    // Load maintenance data if we're on the maintenance tab
    const currentTab = new URLSearchParams(window.location.search).get('tab');
    if (currentTab === 'maintenance') {
        loadBackupList();
        loadCacheStats();
        loadDatabaseStats();
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>