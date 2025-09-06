<?php
if (!defined('DB_HOST')) {
    require_once 'config.php';
}

class FrontendCMS {
    private static $pdo = null;
    
    private static function getConnection() {
        if (self::$pdo === null) {
            try {
                self::$pdo = new PDO(
                    "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                    DB_USER,
                    DB_PASS,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false
                    ]
                );
            } catch (PDOException $e) {
                error_log("Database connection failed: " . $e->getMessage());
                throw new Exception("Database connection failed");
            }
        }
        return self::$pdo;
    }
    // Categories Management
    public static function getCategories($activeOnly = true) {
        try {
            $pdo = self::getConnection();
            
            $sql = "SELECT * FROM categories WHERE 1=1";
            if ($activeOnly) {
                $sql .= " AND is_active = 1";
            }
            $sql .= " ORDER BY created_at ASC";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Get categories error: " . $e->getMessage());
            return [];
        }
    }
    
    public static function getCategory($slug) {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->prepare("SELECT * FROM categories WHERE slug = ? AND is_active = 1");
            $stmt->execute([$slug]);
            return $stmt->fetch();
        } catch (Exception $e) {
            error_log("Get category error: " . $e->getMessage());
            return false;
        }
    }
    
    // Products Management
    public static function getProducts($activeOnly = true, $categoryId = null) {
        try {
            $pdo = self::getConnection();
            
            $sql = "SELECT p.*, c.title as category_title, c.slug as category_slug 
                    FROM products p 
                    LEFT JOIN categories c ON p.category_id = c.id 
                    WHERE 1=1";
            $params = [];
            
            if ($activeOnly) {
                $sql .= " AND p.is_active = 1 AND c.is_active = 1";
            }
            
            if ($categoryId) {
                $sql .= " AND p.category_id = ?";
                $params[] = $categoryId;
            }
            
            $sql .= " ORDER BY p.created_at DESC";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Get products error: " . $e->getMessage());
            return [];
        }
    }
    
    public static function getProduct($slug) {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->prepare("
                SELECT p.*, c.title as category_title, c.slug as category_slug 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.slug = ? AND p.is_active = 1 AND c.is_active = 1
            ");
            $stmt->execute([$slug]);
            return $stmt->fetch();
        } catch (Exception $e) {
            error_log("Get product error: " . $e->getMessage());
            return false;
        }
    }
    
    // Modules Management
    public static function getModules($activeOnly = true, $position = null) {
        try {
            $pdo = self::getConnection();
            
            $sql = "SELECT * FROM modules WHERE 1=1";
            $params = [];
            
            if ($activeOnly) {
                $sql .= " AND is_active = 1";
            }
            
            if ($position) {
                $sql .= " AND module_position = ?";
                $params[] = $position;
            }
            
            $sql .= " ORDER BY sort_order ASC, created_at ASC";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Get modules error: " . $e->getMessage());
            return [];
        }
    }
    
    // Module Rendering
    public static function renderModule($module) {
        $output = '<div class="module module-' . htmlspecialchars($module['module_type']) . ' module-position-' . htmlspecialchars($module['module_position']) . '"';
        
        // Add background styles
        $styles = [];
        if ($module['background_image']) {
            $styles[] = "background-image: url('" . UPLOAD_URL . 'modules/' . htmlspecialchars($module['background_image']) . "')";
            $styles[] = "background-size: cover";
            $styles[] = "background-position: center";
            $styles[] = "background-repeat: no-repeat";
        }
        if ($module['background_color']) {
            $styles[] = "background-color: " . htmlspecialchars($module['background_color']);
        }
        if (!empty($styles)) {
            $output .= ' style="' . implode('; ', $styles) . '"';
        }
        
        $output .= '>';
        
        // Add module content based on type
        switch ($module['module_type']) {
            case 'rich_text':
                $output .= self::renderRichTextModule($module);
                break;
            case 'custom_html':
                $output .= self::renderCustomHtmlModule($module);
                break;
            case 'banner':
                $output .= self::renderBannerModule($module);
                break;
            case 'image':
                $output .= self::renderImageModule($module);
                break;
            case 'slideshow':
                $output .= self::renderSlideshowModule($module);
                break;
            case 'menu':
                $output .= self::renderMenuModule($module);
                break;
            default:
                $output .= '<div class="module-content">' . htmlspecialchars($module['content']) . '</div>';
        }
        
        $output .= '</div>';
        
        return $output;
    }
    
    private static function renderRichTextModule($module) {
        $output = '<div class="rich-text-module">';
        if ($module['title']) {
            $output .= '<h3 class="module-title">' . htmlspecialchars($module['title']) . '</h3>';
        }
        if ($module['description']) {
            $output .= '<div class="module-description">' . htmlspecialchars($module['description']) . '</div>';
        }
        $output .= '<div class="module-content">' . $module['content'] . '</div>';
        $output .= '</div>';
        
        return $output;
    }
    
    private static function renderCustomHtmlModule($module) {
        $output = '<div class="custom-html-module">';
        if ($module['title']) {
            $output .= '<h3 class="module-title">' . htmlspecialchars($module['title']) . '</h3>';
        }
        if ($module['description']) {
            $output .= '<div class="module-description">' . htmlspecialchars($module['description']) . '</div>';
        }
        $output .= '<div class="module-content">' . $module['content'] . '</div>';
        $output .= '</div>';
        
        return $output;
    }
    
    private static function renderBannerModule($module) {
        $output = '<div class="banner-module">';
        
        $settings = json_decode($module['settings'] ?? '{}', true);
        $image = $settings['image'] ?? null;
        
        if ($image) {
            $output .= '<div class="banner-image">';
            $output .= '<img src="' . UPLOAD_URL . 'modules/' . htmlspecialchars($image) . '" alt="' . htmlspecialchars($module['title']) . '">';
            $output .= '</div>';
        }
        
        if ($module['title'] || $module['description']) {
            $output .= '<div class="banner-content">';
            if ($module['title']) {
                $output .= '<h3 class="banner-title">' . htmlspecialchars($module['title']) . '</h3>';
            }
            if ($module['description']) {
                $output .= '<div class="banner-description">' . htmlspecialchars($module['description']) . '</div>';
            }
            $output .= '</div>';
        }
        
        $output .= '</div>';
        
        return $output;
    }
    
    private static function renderImageModule($module) {
        $output = '<div class="image-module">';
        
        $settings = json_decode($module['settings'] ?? '{}', true);
        $image = $settings['image'] ?? null;
        $width = $settings['width'] ?? '100';
        $isBackground = $settings['is_background'] ?? false;
        
        if ($image) {
            if ($isBackground) {
                $output .= '<div class="image-background" style="background-image: url(\'' . UPLOAD_URL . 'modules/' . htmlspecialchars($image) . '\'); height: 350px; background-size: ' . ($settings['background_size'] ?? 'cover') . '; background-position: ' . ($settings['background_position'] ?? 'center') . ';">';
                if ($module['title']) {
                    $output .= '<div class="image-overlay">';
                    $output .= '<h3 class="image-title">' . htmlspecialchars($module['title']) . '</h3>';
                    $output .= '</div>';
                }
                $output .= '</div>';
            } else {
                $output .= '<div class="image-container">';
                $output .= '<img src="' . UPLOAD_URL . 'modules/' . htmlspecialchars($image) . '" alt="' . htmlspecialchars($module['title']) . '" style="width: ' . (int)$width . '%;">';
                if ($module['title']) {
                    $output .= '<h3 class="image-title">' . htmlspecialchars($module['title']) . '</h3>';
                }
                $output .= '</div>';
            }
        }
        
        if ($module['description']) {
            $output .= '<div class="image-description">' . htmlspecialchars($module['description']) . '</div>';
        }
        
        $output .= '</div>';
        
        return $output;
    }
    
    private static function renderSlideshowModule($module) {
        $output = '<div class="slideshow-module">';
        
        if ($module['title']) {
            $output .= '<h3 class="slideshow-title">' . htmlspecialchars($module['title']) . '</h3>';
        }
        
        $settings = json_decode($module['settings'] ?? '{}', true);
        $images = $settings['images'] ?? [];
        
        if (!empty($images)) {
            $slideshowId = 'slideshow-' . $module['id'];
            $output .= '<div class="slideshow-container" id="' . $slideshowId . '">';
            $output .= '<div class="slides-wrapper">';
            
            foreach ($images as $index => $image) {
                $active = $index === 0 ? ' active' : '';
                $output .= '<div class="slide' . $active . '">';
                $output .= '<img src="' . UPLOAD_URL . 'modules/' . htmlspecialchars($image['url']) . '" alt="' . htmlspecialchars($image['caption'] ?? '') . '">';
                if (!empty($image['caption'])) {
                    $output .= '<div class="slide-caption">' . htmlspecialchars($image['caption']) . '</div>';
                }
                $output .= '</div>';
            }
            
            $output .= '</div>';
            
            // Navigation arrows
            $output .= '<button class="slide-prev" onclick="changeSlide(\'' . $slideshowId . '\', -1)">❮</button>';
            $output .= '<button class="slide-next" onclick="changeSlide(\'' . $slideshowId . '\', 1)">❯</button>';
            
            // Dots indicator
            if (count($images) > 1) {
                $output .= '<div class="slide-dots">';
                foreach ($images as $index => $image) {
                    $active = $index === 0 ? ' active' : '';
                    $output .= '<span class="dot' . $active . '" onclick="currentSlide(\'' . $slideshowId . '\', ' . ($index + 1) . ')"></span>';
                }
                $output .= '</div>';
            }
            
            $output .= '</div>';
        }
        
        if ($module['description']) {
            $output .= '<div class="slideshow-description">' . htmlspecialchars($module['description']) . '</div>';
        }
        
        $output .= '</div>';
        
        return $output;
    }
    
    private static function renderMenuModule($module) {
        $categories = self::getCategories(true);
        
        $output = '<nav id="navigation-menu" class="navigation-menu">';
        $output .= '<div class="menu-container">';
        
        // Mobile hamburger button
        $output .= '<button class="hamburger-menu" onclick="toggleMobileMenu()">';
        $output .= '<span class="hamburger-line"></span>';
        $output .= '<span class="hamburger-line"></span>';
        $output .= '<span class="hamburger-line"></span>';
        $output .= '</button>';
        
        // Menu items
        $output .= '<ul class="menu-list">';
        
        foreach ($categories as $category) {
            $output .= '<li class="menu-item">';
            $output .= '<a href="#' . htmlspecialchars($category['slug']) . '" class="menu-link">' . htmlspecialchars($category['title']) . '</a>';
            $output .= '</li>';
        }
        
        $output .= '</ul>';
        $output .= '</div>';
        $output .= '</nav>';
        
        return $output;
    }
    
    // Theme Management
    public static function getThemeSettings() {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->prepare("SELECT * FROM theme_settings ORDER BY id DESC LIMIT 1");
            $stmt->execute();
            $settings = $stmt->fetch();
            
            if (!$settings) {
                // Return default settings
                return [
                    'full_bg_image' => null,
                    'full_bg_color' => '#1a269b',
                    'store_logo' => null,
                    'main_font' => 'Arial, sans-serif',
                    'h1_font' => 'Arial, sans-serif',
                    'h1_color' => '#ffcc3f',
                    'h1_size' => 32,
                    'h2_font' => 'Arial, sans-serif',
                    'h2_color' => '#ffcc3f',
                    'h2_size' => 28,
                    'h3_font' => 'Arial, sans-serif',
                    'h3_color' => '#ffffff',
                    'h3_size' => 24,
                    'h4_font' => 'Arial, sans-serif',
                    'h4_color' => '#ffffff',
                    'h4_size' => 20,
                    'h5_font' => 'Arial, sans-serif',
                    'h5_color' => '#ffffff',
                    'h5_size' => 16,
                    'links_color' => '#ffcc3f',
                    'product_margin' => 20,
                    'product_padding' => 15,
                    'category_margin' => 20,
                    'category_padding' => 15
                ];
            }
            
            return $settings;
        } catch (Exception $e) {
            error_log("Get theme settings error: " . $e->getMessage());
            return [];
        }
    }
    
    // Analytics and Tracking
    public static function trackVisitor($ipAddress, $userAgent, $pageUrl) {
        try {
            $pdo = self::getConnection();
            
            // Simple visitor tracking
            $stmt = $pdo->prepare("
                INSERT INTO visitors (ip_address, user_agent, visit_date, visit_time, page_url) 
                VALUES (?, ?, CURDATE(), CURTIME(), ?)
            ");
            return $stmt->execute([$ipAddress, $userAgent, $pageUrl]);
        } catch (Exception $e) {
            error_log("Track visitor error: " . $e->getMessage());
            return false;
        }
    }
    
    public static function trackClick($elementId, $elementType, $ipAddress) {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->prepare("
                INSERT INTO click_tracking (element_id, element_type, ip_address, click_date, click_time) 
                VALUES (?, ?, ?, CURDATE(), CURTIME())
            ");
            return $stmt->execute([$elementId, $elementType, $ipAddress]);
        } catch (Exception $e) {
            error_log("Track click error: " . $e->getMessage());
            return false;
        }
    }
    
    // Utility Functions
    public static function formatBytes($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, $precision) . ' ' . $units[$i];
    }
    
    public static function timeAgo($datetime) {
        $time = time() - strtotime($datetime);
        
        if ($time < 60) return 'just now';
        if ($time < 3600) return floor($time/60) . ' minutes ago';
        if ($time < 86400) return floor($time/3600) . ' hours ago';
        if ($time < 2592000) return floor($time/86400) . ' days ago';
        if ($time < 31536000) return floor($time/2592000) . ' months ago';
        
        return floor($time/31536000) . ' years ago';
    }
    
    public static function truncateText($text, $length = 100, $suffix = '...') {
        if (strlen($text) <= $length) {
            return $text;
        }
        
        return substr($text, 0, $length) . $suffix;
    }
}
?>