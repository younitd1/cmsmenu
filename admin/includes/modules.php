<?php
/**
 * Module management functions
 */

/**
 * Get all active modules
 */
function getActiveModules($position = null) {
    global $pdo;
    
    try {
        if ($position) {
            $stmt = $pdo->prepare("SELECT * FROM modules WHERE module_position = ? AND is_active = 1 ORDER BY sort_order ASC");
            $stmt->execute([$position]);
        } else {
            $stmt = $pdo->query("SELECT * FROM modules WHERE is_active = 1 ORDER BY sort_order ASC");
        }
        
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error getting modules: " . $e->getMessage());
        return [];
    }
}

/**
 * Render all modules
 */
function renderAllModules() {
    $modules = getActiveModules();
    $output = '';
    
    if (empty($modules)) {
        return $output;
    }
    
    $positions = [
        'top-module-1' => 'Top Module 1',
        'top-module-2' => 'Top Module 2', 
        'top-module-3' => 'Top Module 3',
        'top-module-4' => 'Top Module 4',
        'bottom-module-1' => 'Bottom Module 1',
        'bottom-module-2' => 'Bottom Module 2',
        'bottom-module-3' => 'Bottom Module 3', 
        'bottom-module-4' => 'Bottom Module 4',
        'footer-module-1' => 'Footer Module 1',
        'footer-module-2' => 'Footer Module 2',
        'footer-module-3' => 'Footer Module 3',
        'footer-module-4' => 'Footer Module 4'
    ];
    
    foreach ($positions as $position => $label) {
        $positionModules = getActiveModules($position);
        if (!empty($positionModules)) {
            $output .= '<div class="module-position module-' . $position . '">';
            foreach ($positionModules as $module) {
                $output .= renderModule($module);
            }
            $output .= '</div>';
        }
    }
    
    return $output;
}

/**
 * Render individual module
 */
function renderModule($module) {
    if (!$module || !$module['is_active']) {
        return '';
    }
    
    $content = $module['content'];
    $styles = '';
    $classes = 'module module-' . $module['module_type'] . ' module-position-' . $module['module_position'];
    
    // Add background styling if set
    if (!empty($module['background_color']) || !empty($module['background_image'])) {
        $styles .= 'style="';
        if (!empty($module['background_color'])) {
            $styles .= 'background-color: ' . htmlspecialchars($module['background_color']) . ';';
        }
        if (!empty($module['background_image'])) {
            $styles .= 'background-image: url(' . htmlspecialchars($module['background_image']) . ');';
        }
        $styles .= '"';
    }
    
    return '<div class="' . $classes . '" ' . $styles . '>' . $content . '</div>';
}

/**
 * Get module CSS
 */
function getModuleCSS() {
    $css = '<style>';
    $css .= '
    .module {
        margin: 20px 0;
        padding: 15px;
    }
    .module-position {
        margin: 30px 0;
    }
    .module-rich_text, .module-custom_html {
        background: rgba(255,255,255,0.9);
        border-radius: 8px;
        padding: 30px;
    }
    .module-banner {
        padding: 60px 30px;
        text-align: center;
        background-size: cover;
        background-position: center;
    }
    .module-image {
        text-align: center;
    }
    .module-image img {
        max-width: 100%;
        height: auto;
        border-radius: 8px;
    }
    ';
    $css .= '</style>';
    
    return $css;
}

/**
 * Get module JavaScript
 */
function getModuleJS() {
    return '<script>console.log("Module JS loaded");</script>';
}

/**
 * Get current URL
 */
function getCurrentURL() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    return $protocol . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
}
?>