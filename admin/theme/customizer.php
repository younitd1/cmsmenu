<?php
require_once '../includes/auth.php';
require_once '../includes/header.php';

// Handle form submission
if ($_POST) {
    $theme_settings = [
        // Colors
        'primary_color' => $_POST['primary_color'] ?? '#007bff',
        'secondary_color' => $_POST['secondary_color'] ?? '#6c757d',
        'accent_color' => $_POST['accent_color'] ?? '#28a745',
        'background_color' => $_POST['background_color'] ?? '#ffffff',
        'text_color' => $_POST['text_color'] ?? '#333333',
        'link_color' => $_POST['link_color'] ?? '#007bff',
        
        // Typography
        'font_family' => $_POST['font_family'] ?? 'Inter',
        'font_size' => $_POST['font_size'] ?? '16',
        'heading_font' => $_POST['heading_font'] ?? 'Inter',
        'line_height' => $_POST['line_height'] ?? '1.6',
        
        // Layout
        'container_width' => $_POST['container_width'] ?? '1200',
        'header_height' => $_POST['header_height'] ?? '80',
        'sidebar_width' => $_POST['sidebar_width'] ?? '300',
        'border_radius' => $_POST['border_radius'] ?? '8',
        
        // Header & Navigation
        'header_style' => $_POST['header_style'] ?? 'default',
        'nav_style' => $_POST['nav_style'] ?? 'horizontal',
        'logo_position' => $_POST['logo_position'] ?? 'left',
        'show_search' => isset($_POST['show_search']) ? 1 : 0,
        
        // Footer
        'footer_style' => $_POST['footer_style'] ?? 'default',
        'show_footer_widgets' => isset($_POST['show_footer_widgets']) ? 1 : 0,
        'footer_columns' => $_POST['footer_columns'] ?? '3',
        
        // Advanced
        'custom_css' => $_POST['custom_css'] ?? '',
        'custom_js' => $_POST['custom_js'] ?? '',
        'dark_mode_enabled' => isset($_POST['dark_mode_enabled']) ? 1 : 0,
        'animations_enabled' => isset($_POST['animations_enabled']) ? 1 : 0,
    ];
    
    // Save each setting
    foreach ($theme_settings as $key => $value) {
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $stmt->execute(['theme_' . $key, $value]);
    }
    
    // Generate CSS file
    generateThemeCSS($theme_settings);
    
    $success = "Theme settings saved successfully!";
}

// Fetch current theme settings
$stmt = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'theme_%'");
$current_settings = [];
while ($row = $stmt->fetch()) {
    $key = str_replace('theme_', '', $row['setting_key']);
    $current_settings[$key] = $row['setting_value'];
}

// Default values if settings don't exist
$defaults = [
    'primary_color' => '#007bff',
    'secondary_color' => '#6c757d',
    'accent_color' => '#28a745',
    'background_color' => '#ffffff',
    'text_color' => '#333333',
    'link_color' => '#007bff',
    'font_family' => 'Inter',
    'font_size' => '16',
    'heading_font' => 'Inter',
    'line_height' => '1.6',
    'container_width' => '1200',
    'header_height' => '80',
    'sidebar_width' => '300',
    'border_radius' => '8',
    'header_style' => 'default',
    'nav_style' => 'horizontal',
    'logo_position' => 'left',
    'show_search' => '1',
    'footer_style' => 'default',
    'show_footer_widgets' => '1',
    'footer_columns' => '3',
    'custom_css' => '',
    'custom_js' => '',
    'dark_mode_enabled' => '0',
    'animations_enabled' => '1',
];

$settings = array_merge($defaults, $current_settings);

function generateThemeCSS($settings) {
    $css = "/* Auto-generated Theme CSS */\n";
    $css .= ":root {\n";
    $css .= "  --primary-color: {$settings['primary_color']};\n";
    $css .= "  --secondary-color: {$settings['secondary_color']};\n";
    $css .= "  --accent-color: {$settings['accent_color']};\n";
    $css .= "  --background-color: {$settings['background_color']};\n";
    $css .= "  --text-color: {$settings['text_color']};\n";
    $css .= "  --link-color: {$settings['link_color']};\n";
    $css .= "  --font-family: '{$settings['font_family']}', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;\n";
    $css .= "  --heading-font: '{$settings['heading_font']}', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;\n";
    $css .= "  --font-size: {$settings['font_size']}px;\n";
    $css .= "  --line-height: {$settings['line_height']};\n";
    $css .= "  --container-width: {$settings['container_width']}px;\n";
    $css .= "  --header-height: {$settings['header_height']}px;\n";
    $css .= "  --sidebar-width: {$settings['sidebar_width']}px;\n";
    $css .= "  --border-radius: {$settings['border_radius']}px;\n";
    $css .= "}\n\n";
    
    // Base styles
    $css .= "body {\n";
    $css .= "  font-family: var(--font-family);\n";
    $css .= "  font-size: var(--font-size);\n";
    $css .= "  line-height: var(--line-height);\n";
    $css .= "  color: var(--text-color);\n";
    $css .= "  background-color: var(--background-color);\n";
    $css .= "}\n\n";
    
    $css .= "h1, h2, h3, h4, h5, h6 {\n";
    $css .= "  font-family: var(--heading-font);\n";
    $css .= "}\n\n";
    
    $css .= "a { color: var(--link-color); }\n";
    $css .= ".container { max-width: var(--container-width); }\n";
    $css .= ".site-header { height: var(--header-height); }\n";
    $css .= ".btn-primary { background-color: var(--primary-color); }\n";
    $css .= ".btn-secondary { background-color: var(--secondary-color); }\n";
    $css .= ".btn, .card { border-radius: var(--border-radius); }\n\n";
    
    // Dark mode styles
    if ($settings['dark_mode_enabled']) {
        $css .= "@media (prefers-color-scheme: dark) {\n";
        $css .= "  :root {\n";
        $css .= "    --background-color: #1a1a1a;\n";
        $css .= "    --text-color: #ffffff;\n";
        $css .= "    --secondary-color: #404040;\n";
        $css .= "  }\n";
        $css .= "}\n\n";
    }
    
    // Animation styles
    if ($settings['animations_enabled']) {
        $css .= "* {\n";
        $css .= "  transition: all 0.3s ease;\n";
        $css .= "}\n\n";
        
        $css .= "@keyframes fadeInUp {\n";
        $css .= "  from { opacity: 0; transform: translateY(20px); }\n";
        $css .= "  to { opacity: 1; transform: translateY(0); }\n";
        $css .= "}\n\n";
        
        $css .= ".animate-on-scroll {\n";
        $css .= "  animation: fadeInUp 0.6s ease forwards;\n";
        $css .= "}\n\n";
    }
    
    // Custom CSS
    if (!empty($settings['custom_css'])) {
        $css .= "/* Custom CSS */\n";
        $css .= $settings['custom_css'] . "\n";
    }
    
    // Save CSS file
    $css_file = '../../assets/css/theme.css';
    file_put_contents($css_file, $css);
}
?>

<div class="admin-content">
    <h1 class="page-title">Theme Customizer</h1>
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>
    
    <div class="customizer-container">
        <!-- Left Panel - Controls -->
        <div class="customizer-panel">
            <form method="POST" class="customizer-form">
                
                <!-- Colors Section -->
                <div class="customizer-section">
                    <h3 class="section-title">Colors</h3>
                    
                    <div class="color-controls">
                        <div class="form-group">
                            <label for="primary_color">Primary Color</label>
                            <div class="color-input-group">
                                <input type="color" id="primary_color" name="primary_color" value="<?php echo $settings['primary_color']; ?>" class="color-picker">
                                <input type="text" value="<?php echo $settings['primary_color']; ?>" class="color-text" readonly>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="secondary_color">Secondary Color</label>
                            <div class="color-input-group">
                                <input type="color" id="secondary_color" name="secondary_color" value="<?php echo $settings['secondary_color']; ?>" class="color-picker">
                                <input type="text" value="<?php echo $settings['secondary_color']; ?>" class="color-text" readonly>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="accent_color">Accent Color</label>
                            <div class="color-input-group">
                                <input type="color" id="accent_color" name="accent_color" value="<?php echo $settings['accent_color']; ?>" class="color-picker">
                                <input type="text" value="<?php echo $settings['accent_color']; ?>" class="color-text" readonly>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="background_color">Background Color</label>
                            <div class="color-input-group">
                                <input type="color" id="background_color" name="background_color" value="<?php echo $settings['background_color']; ?>" class="color-picker">
                                <input type="text" value="<?php echo $settings['background_color']; ?>" class="color-text" readonly>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="text_color">Text Color</label>
                            <div class="color-input-group">
                                <input type="color" id="text_color" name="text_color" value="<?php echo $settings['text_color']; ?>" class="color-picker">
                                <input type="text" value="<?php echo $settings['text_color']; ?>" class="color-text" readonly>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="link_color">Link Color</label>
                            <div class="color-input-group">
                                <input type="color" id="link_color" name="link_color" value="<?php echo $settings['link_color']; ?>" class="color-picker">
                                <input type="text" value="<?php echo $settings['link_color']; ?>" class="color-text" readonly>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Typography Section -->
                <div class="customizer-section">
                    <h3 class="section-title">Typography</h3>
                    
                    <div class="form-group">
                        <label for="font_family">Body Font</label>
                        <select id="font_family" name="font_family">
                            <option value="Inter" <?php echo $settings['font_family'] === 'Inter' ? 'selected' : ''; ?>>Inter</option>
                            <option value="Roboto" <?php echo $settings['font_family'] === 'Roboto' ? 'selected' : ''; ?>>Roboto</option>
                            <option value="Open Sans" <?php echo $settings['font_family'] === 'Open Sans' ? 'selected' : ''; ?>>Open Sans</option>
                            <option value="Lato" <?php echo $settings['font_family'] === 'Lato' ? 'selected' : ''; ?>>Lato</option>
                            <option value="Montserrat" <?php echo $settings['font_family'] === 'Montserrat' ? 'selected' : ''; ?>>Montserrat</option>
                            <option value="Poppins" <?php echo $settings['font_family'] === 'Poppins' ? 'selected' : ''; ?>>Poppins</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="heading_font">Heading Font</label>
                        <select id="heading_font" name="heading_font">
                            <option value="Inter" <?php echo $settings['heading_font'] === 'Inter' ? 'selected' : ''; ?>>Inter</option>
                            <option value="Roboto" <?php echo $settings['heading_font'] === 'Roboto' ? 'selected' : ''; ?>>Roboto</option>
                            <option value="Open Sans" <?php echo $settings['heading_font'] === 'Open Sans' ? 'selected' : ''; ?>>Open Sans</option>
                            <option value="Lato" <?php echo $settings['heading_font'] === 'Lato' ? 'selected' : ''; ?>>Lato</option>
                            <option value="Montserrat" <?php echo $settings['heading_font'] === 'Montserrat' ? 'selected' : ''; ?>>Montserrat</option>
                            <option value="Poppins" <?php echo $settings['heading_font'] === 'Poppins' ? 'selected' : ''; ?>>Poppins</option>
                        </select>
                    </div>