<?php
if (!defined('DB_HOST')) {
    require_once 'config.php';
}

class CMS {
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
    
    // Settings Management
    public static function getSetting($key, $default = '') {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
            $stmt->execute([$key]);
            $result = $stmt->fetchColumn();
            return $result !== false ? $result : $default;
        } catch (Exception $e) {
            error_log("Get setting error: " . $e->getMessage());
            return $default;
        }
    }
    
    public static function setSetting($key, $value) {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->prepare("
                INSERT INTO site_settings (setting_key, setting_value) 
                VALUES (?, ?) 
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
            ");
            return $stmt->execute([$key, $value]);
        } catch (Exception $e) {
            error_log("Set setting error: " . $e->getMessage());
            return false;
        }
    }
    
    // Categories Management
    public static function getCategories($activeOnly = false, $limit = null, $offset = 0, $search = '', $orderBy = 'created_at DESC') {
        try {
            $pdo = self::getConnection();
            
            $sql = "SELECT * FROM categories WHERE 1=1";
            $params = [];
            
            if ($activeOnly) {
                $sql .= " AND is_active = 1";
            }
            
            if (!empty($search)) {
                $sql .= " AND (title LIKE ? OR description LIKE ?)";
                $searchTerm = '%' . $search . '%';
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            $sql .= " ORDER BY " . $orderBy;
            
            if ($limit) {
                $sql .= " LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
            }
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Get categories error: " . $e->getMessage());
            return [];
        }
    }
    
    public static function getCategory($id) {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (Exception $e) {
            error_log("Get category error: " . $e->getMessage());
            return false;
        }
    }
    
    public static function createCategory($data) {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->prepare("
                INSERT INTO categories (title, slug, description, background_image, is_active) 
                VALUES (?, ?, ?, ?, ?)
            ");
            return $stmt->execute([
                $data['title'],
                $data['slug'],
                $data['description'],
                $data['background_image'] ?? null,
                $data['is_active'] ?? 1
            ]);
        } catch (Exception $e) {
            error_log("Create category error: " . $e->getMessage());
            return false;
        }
    }
    
    public static function updateCategory($id, $data) {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->prepare("
                UPDATE categories 
                SET title = ?, slug = ?, description = ?, background_image = ?, is_active = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            return $stmt->execute([
                $data['title'],
                $data['slug'],
                $data['description'],
                $data['background_image'] ?? null,
                $data['is_active'] ?? 1,
                $id
            ]);
        } catch (Exception $e) {
            error_log("Update category error: " . $e->getMessage());
            return false;
        }
    }
    
    public static function deleteCategory($id) {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (Exception $e) {
            error_log("Delete category error: " . $e->getMessage());
            return false;
        }
    }
    
    public static function getCategoriesCount($activeOnly = false, $search = '') {
        try {
            $pdo = self::getConnection();
            
            $sql = "SELECT COUNT(*) FROM categories WHERE 1=1";
            $params = [];
            
            if ($activeOnly) {
                $sql .= " AND is_active = 1";
            }
            
            if (!empty($search)) {
                $sql .= " AND (title LIKE ? OR description LIKE ?)";
                $searchTerm = '%' . $search . '%';
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return (int)$stmt->fetchColumn();
        } catch (Exception $e) {
            error_log("Get categories count error: " . $e->getMessage());
            return 0;
        }
    }
    
    // Products Management
    public static function getProducts($activeOnly = false, $categoryId = null, $limit = null, $offset = 0, $search = '', $orderBy = 'created_at DESC') {
        try {
            $pdo = self::getConnection();
            
            $sql = "SELECT p.*, c.title as category_title FROM products p 
                    LEFT JOIN categories c ON p.category_id = c.id 
                    WHERE 1=1";
            $params = [];
            
            if ($activeOnly) {
                $sql .= " AND p.is_active = 1";
            }
            
            if ($categoryId) {
                $sql .= " AND p.category_id = ?";
                $params[] = $categoryId;
            }
            
            if (!empty($search)) {
                $sql .= " AND (p.title LIKE ? OR p.short_description LIKE ? OR p.full_description LIKE ?)";
                $searchTerm = '%' . $search . '%';
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            $sql .= " ORDER BY p." . $orderBy;
            
            if ($limit) {
                $sql .= " LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
            }
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Get products error: " . $e->getMessage());
            return [];
        }
    }
    
    public static function getProduct($id) {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->prepare("
                SELECT p.*, c.title as category_title 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.id = ?
            ");
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (Exception $e) {
            error_log("Get product error: " . $e->getMessage());
            return false;
        }
    }
    
    public static function createProduct($data) {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->prepare("
                INSERT INTO products (category_id, title, slug, short_description, full_description, price, image, image_align, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            return $stmt->execute([
                $data['category_id'],
                $data['title'],
                $data['slug'],
                $data['short_description'],
                $data['full_description'],
                $data['price'] ?? 0,
                $data['image'] ?? null,
                $data['image_align'] ?? 'none',
                $data['is_active'] ?? 1
            ]);
        } catch (Exception $e) {
            error_log("Create product error: " . $e->getMessage());
            return false;
        }
    }
    
    public static function updateProduct($id, $data) {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->prepare("
                UPDATE products 
                SET category_id = ?, title = ?, slug = ?, short_description = ?, full_description = ?, 
                    price = ?, image = ?, image_align = ?, is_active = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            return $stmt->execute([
                $data['category_id'],
                $data['title'],
                $data['slug'],
                $data['short_description'],
                $data['full_description'],
                $data['price'] ?? 0,
                $data['image'] ?? null,
                $data['image_align'] ?? 'none',
                $data['is_active'] ?? 1,
                $id
            ]);
        } catch (Exception $e) {
            error_log("Update product error: " . $e->getMessage());
            return false;
        }
    }
    
    public static function deleteProduct($id) {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (Exception $e) {
            error_log("Delete product error: " . $e->getMessage());
            return false;
        }
    }
    
    public static function getProductsCount($activeOnly = false, $categoryId = null, $search = '') {
        try {
            $pdo = self::getConnection();
            
            $sql = "SELECT COUNT(*) FROM products WHERE 1=1";
            $params = [];
            
            if ($activeOnly) {
                $sql .= " AND is_active = 1";
            }
            
            if ($categoryId) {
                $sql .= " AND category_id = ?";
                $params[] = $categoryId;
            }
            
            if (!empty($search)) {
                $sql .= " AND (title LIKE ? OR short_description LIKE ? OR full_description LIKE ?)";
                $searchTerm = '%' . $search . '%';
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return (int)$stmt->fetchColumn();
        } catch (Exception $e) {
            error_log("Get products count error: " . $e->getMessage());
            return 0;
        }
    }
    
    // Modules Management
    public static function getModules($activeOnly = false, $position = null, $limit = null, $offset = 0, $search = '', $orderBy = 'sort_order ASC') {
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
            
            if (!empty($search)) {
                $sql .= " AND (title LIKE ? OR description LIKE ?)";
                $searchTerm = '%' . $search . '%';
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            $sql .= " ORDER BY " . $orderBy;
            
            if ($limit) {
                $sql .= " LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
            }
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Get modules error: " . $e->getMessage());
            return [];
        }
    }
    
    public static function getModule($id) {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->prepare("SELECT * FROM modules WHERE id = ?");
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (Exception $e) {
            error_log("Get module error: " . $e->getMessage());
            return false;
        }
    }
    
    public static function createModule($data) {
        try {
            $pdo = self::getConnection();
            
            // Get next sort order for the position
            $stmt = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM modules WHERE module_position = ?");
            $stmt->execute([$data['module_position']]);
            $sortOrder = $stmt->fetchColumn();
            
            $stmt = $pdo->prepare("
                INSERT INTO modules (title, description, module_type, module_position, content, settings, 
                                   background_image, background_color, is_active, sort_order) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            return $stmt->execute([
                $data['title'],
                $data['description'],
                $data['module_type'],
                $data['module_position'],
                $data['content'] ?? '',
                $data['settings'] ?? '{}',
                $data['background_image'] ?? null,
                $data['background_color'] ?? null,
                $data['is_active'] ?? 1,
                $sortOrder
            ]);
        } catch (Exception $e) {
            error_log("Create module error: " . $e->getMessage());
            return false;
        }
    }
    
    public static function updateModule($id, $data) {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->prepare("
                UPDATE modules 
                SET title = ?, description = ?, module_type = ?, module_position = ?, content = ?, 
                    settings = ?, background_image = ?, background_color = ?, is_active = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            return $stmt->execute([
                $data['title'],
                $data['description'],
                $data['module_type'],
                $data['module_position'],
                $data['content'] ?? '',
                $data['settings'] ?? '{}',
                $data['background_image'] ?? null,
                $data['background_color'] ?? null,
                $data['is_active'] ?? 1,
                $id
            ]);
        } catch (Exception $e) {
            error_log("Update module error: " . $e->getMessage());
            return false;
        }
    }
    
    public static function deleteModule($id) {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->prepare("DELETE FROM modules WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (Exception $e) {
            error_log("Delete module error: " . $e->getMessage());
            return false;
        }
    }
    
    public static function updateModuleOrder($moduleId, $newOrder, $position) {
        try {
            $pdo = self::getConnection();
            $pdo->beginTransaction();
            
            // Get current order
            $stmt = $pdo->prepare("SELECT sort_order FROM modules WHERE id = ?");
            $stmt->execute([$moduleId]);
            $currentOrder = $stmt->fetchColumn();
            
            if ($currentOrder === false) {
                $pdo->rollBack();
                return false;
            }
            
            // Update other modules' orders
            if ($newOrder > $currentOrder) {
                $stmt = $pdo->prepare("UPDATE modules SET sort_order = sort_order - 1 WHERE module_position = ? AND sort_order > ? AND sort_order <= ?");
                $stmt->execute([$position, $currentOrder, $newOrder]);
            } else {
                $stmt = $pdo->prepare("UPDATE modules SET sort_order = sort_order + 1 WHERE module_position = ? AND sort_order >= ? AND sort_order < ?");
                $stmt->execute([$position, $newOrder, $currentOrder]);
            }
            
            // Update the module's order
            $stmt = $pdo->prepare("UPDATE modules SET sort_order = ? WHERE id = ?");
            $stmt->execute([$newOrder, $moduleId]);
            
            $pdo->commit();
            return true;
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Update module order error: " . $e->getMessage());
            return false;
        }
    }
    
    public static function getModulesCount($activeOnly = false, $position = null, $search = '') {
        try {
            $pdo = self::getConnection();
            
            $sql = "SELECT COUNT(*) FROM modules WHERE 1=1";
            $params = [];
            
            if ($activeOnly) {
                $sql .= " AND is_active = 1";
            }
            
            if ($position) {
                $sql .= " AND module_position = ?";
                $params[] = $position;
            }
            
            if (!empty($search)) {
                $sql .= " AND (title LIKE ? OR description LIKE ?)";
                $searchTerm = '%' . $search . '%';
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return (int)$stmt->fetchColumn();
        } catch (Exception $e) {
            error_log("Get modules count error: " . $e->getMessage());
            return 0;
        }
    }
    
    // Analytics and Tracking
    public static function trackVisitor($ipAddress, $userAgent, $pageUrl) {
        try {
            $pdo = self::getConnection();
            
            // Simple visitor tracking - in production you might want to use a service like MaxMind for geolocation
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
    
    public static function getWeeklyVisitors() {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->prepare("
                SELECT COUNT(DISTINCT ip_address) 
                FROM visitors 
                WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
            ");
            $stmt->execute();
            return (int)$stmt->fetchColumn();
        } catch (Exception $e) {
            error_log("Get weekly visitors error: " . $e->getMessage());
            return 0;
        }
    }
    
    public static function getWeeklyOrderClicks() {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM click_tracking 
                WHERE element_type = 'order_button' 
                AND click_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
            ");
            $stmt->execute();
            return (int)$stmt->fetchColumn();
        } catch (Exception $e) {
            error_log("Get weekly order clicks error: " . $e->getMessage());
            return 0;
        }
    }
    
    public static function getRecentVisitors($limit = 10) {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->prepare("
                SELECT ip_address, user_agent, visit_date, visit_time, page_url, country, state, city 
                FROM visitors 
                ORDER BY visit_date DESC, visit_time DESC 
                LIMIT ?
            ");
            $stmt->execute([$limit]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Get recent visitors error: " . $e->getMessage());
            return [];
        }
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
                    'login_logo' => null,
                    'admin_logo' => null,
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
    
    public static function updateThemeSettings($data) {
        try {
            $pdo = self::getConnection();
            
            // Check if settings exist
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM theme_settings");
            $stmt->execute();
            $exists = $stmt->fetchColumn() > 0;
            
            if ($exists) {
                $stmt = $pdo->prepare("
                    UPDATE theme_settings SET
                    full_bg_image = ?, full_bg_color = ?, store_logo = ?, login_logo = ?, admin_logo = ?,
                    main_font = ?, h1_font = ?, h1_color = ?, h1_size = ?, h2_font = ?, h2_color = ?, h2_size = ?,
                    h3_font = ?, h3_color = ?, h3_size = ?, h4_font = ?, h4_color = ?, h4_size = ?,
                    h5_font = ?, h5_color = ?, h5_size = ?, links_color = ?, product_margin = ?, product_padding = ?,
                    category_margin = ?, category_padding = ?, updated_at = NOW()
                ");
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO theme_settings 
                    (full_bg_image, full_bg_color, store_logo, login_logo, admin_logo, main_font, h1_font, h1_color, h1_size, 
                     h2_font, h2_color, h2_size, h3_font, h3_color, h3_size, h4_font, h4_color, h4_size, 
                     h5_font, h5_color, h5_size, links_color, product_margin, product_padding, category_margin, category_padding) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
            }
            
            return $stmt->execute([
                $data['full_bg_image'] ?? null,
                $data['full_bg_color'] ?? '#1a269b',
                $data['store_logo'] ?? null,
                $data['login_logo'] ?? null,
                $data['admin_logo'] ?? null,
                $data['main_font'] ?? 'Arial, sans-serif',
                $data['h1_font'] ?? 'Arial, sans-serif',
                $data['h1_color'] ?? '#ffcc3f',
                $data['h1_size'] ?? 32,
                $data['h2_font'] ?? 'Arial, sans-serif',
                $data['h2_color'] ?? '#ffcc3f',
                $data['h2_size'] ?? 28,
                $data['h3_font'] ?? 'Arial, sans-serif',
                $data['h3_color'] ?? '#ffffff',
                $data['h3_size'] ?? 24,
                $data['h4_font'] ?? 'Arial, sans-serif',
                $data['h4_color'] ?? '#ffffff',
                $data['h4_size'] ?? 20,
                $data['h5_font'] ?? 'Arial, sans-serif',
                $data['h5_color'] ?? '#ffffff',
                $data['h5_size'] ?? 16,
                $data['links_color'] ?? '#ffcc3f',
                $data['product_margin'] ?? 20,
                $data['product_padding'] ?? 15,
                $data['category_margin'] ?? 20,
                $data['category_padding'] ?? 15
            ]);
        } catch (Exception $e) {
            error_log("Update theme settings error: " . $e->getMessage());
            return false;
        }
    }
    
    // Dashboard Modules Management
    public static function getDashboardModules($activeOnly = true) {
        try {
            $pdo = self::getConnection();
            
            $sql = "SELECT * FROM dashboard_modules WHERE 1=1";
            if ($activeOnly) {
                $sql .= " AND is_active = 1";
            }
            $sql .= " ORDER BY sort_order ASC";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Get dashboard modules error: " . $e->getMessage());
            return [];
        }
    }
    
    public static function updateDashboardModule($id, $isActive) {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->prepare("UPDATE dashboard_modules SET is_active = ? WHERE id = ?");
            return $stmt->execute([$isActive, $id]);
        } catch (Exception $e) {
            error_log("Update dashboard module error: " . $e->getMessage());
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
    
    public static function slugExists($slug, $table, $excludeId = null) {
        try {
            $pdo = self::getConnection();
            $sql = "SELECT COUNT(*) FROM {$table} WHERE slug = ?";
            $params = [$slug];
            
            if ($excludeId) {
                $sql .= " AND id != ?";
                $params[] = $excludeId;
            }
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchColumn() > 0;
        } catch (Exception $e) {
            error_log("Check slug exists error: " . $e->getMessage());
            return false;
        }
    }
    
    public static function generateUniqueSlug($text, $table, $excludeId = null) {
        $baseSlug = Auth::generateSlug($text);
        $slug = $baseSlug;
        $counter = 1;
        
        while (self::slugExists($slug, $table, $excludeId)) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }
        
        return $slug;
    }
}
?>