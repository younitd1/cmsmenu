<?php
if (!defined('CMS_ADMIN')) {
    die('Direct access not allowed');
}

/**
 * Module management functions for admin panel
 */

class ModuleManager {
    
    /**
     * Get all modules
     */
    public static function getAllModules($filters = []) {
        try {
            $db = Database::getInstance();
            
            $sql = "SELECT * FROM modules";
            $params = [];
            $conditions = [];
            
            // Apply filters
            if (!empty($filters['search'])) {
                $conditions[] = "(title LIKE ? OR description LIKE ?)";
                $searchTerm = '%' . $filters['search'] . '%';
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            if (isset($filters['is_active'])) {
                $conditions[] = "is_active = ?";
                $params[] = $filters['is_active'];
            }
            
            if (!empty($filters['module_position'])) {
                $conditions[] = "module_position = ?";
                $params[] = $filters['module_position'];
            }
            
            if (!empty($conditions)) {
                $sql .= " WHERE " . implode(" AND ", $conditions);
            }
            
            // Order by
            $orderBy = $filters['order_by'] ?? 'sort_order';
            $orderDir = $filters['order_dir'] ?? 'ASC';
            $sql .= " ORDER BY " . $orderBy . " " . $orderDir;
            
            return $db->fetchAll($sql, $params);
            
        } catch (Exception $e) {
            error_log("Error getting modules: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get module by ID
     */
    public static function getModule($id) {
        try {
            $db = Database::getInstance();
            return $db->fetch("SELECT * FROM modules WHERE id = ?", [$id]);
        } catch (Exception $e) {
            return null;
        }
    }
    
    /**
     * Create new module
     */
    public static function createModule($data) {
        try {
            $db = Database::getInstance();
            
            $sql = "INSERT INTO modules (title, description, module_type, module_position, content, 
                    settings, background_image, background_color, is_active, sort_order) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $params = [
                $data['title'],
                $data['description'] ?? '',
                $data['module_type'],
                $data['module_position'],
                $data['content'] ?? '',
                $data['settings'] ?? '{}',
                $data['background_image'] ?? null,
                $data['background_color'] ?? null,
                $data['is_active'] ?? 1,
                $data['sort_order'] ?? 0
            ];
            
            $db->query($sql, $params);
            return $db->lastInsertId();
            
        } catch (Exception $e) {
            error_log("Error creating module: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update module
     */
    public static function updateModule($id, $data) {
        try {
            $db = Database::getInstance();
            
            $sql = "UPDATE modules SET title = ?, description = ?, module_type = ?, 
                    module_position = ?, content = ?, settings = ?, background_image = ?, 
                    background_color = ?, is_active = ?, sort_order = ?, updated_at = NOW() 
                    WHERE id = ?";
            
            $params = [
                $data['title'],
                $data['description'] ?? '',
                $data['module_type'],
                $data['module_position'],
                $data['content'] ?? '',
                $data['settings'] ?? '{}',
                $data['background_image'] ?? null,
                $data['background_color'] ?? null,
                $data['is_active'] ?? 1,
                $data['sort_order'] ?? 0,
                $id
            ];
            
            return $db->query($sql, $params)->rowCount() > 0;
            
        } catch (Exception $e) {
            error_log("Error updating module: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete module
     */
    public static function deleteModule($id) {
        try {
            $db = Database::getInstance();
            
            // Get module info for cleanup
            $module = self::getModule($id);
            if (!$module) {
                return false;
            }
            
            // Delete background image if exists
            if ($module['background_image']) {
                $imagePath = UPLOAD_PATH . 'modules/' . $module['background_image'];
                deleteFile($imagePath);
            }
            
            // Delete module
            return $db->query("DELETE FROM modules WHERE id = ?", [$id])->rowCount() > 0;
            
        } catch (Exception $e) {
            error_log("Error deleting module: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get available module positions
     */
    public static function getModulePositions() {
        return [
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
    }
    
    /**
     * Get available module types
     */
    public static function getModuleTypes() {
        return [
            'rich_text' => 'Rich Text Content',
            'custom_html' => 'Custom HTML',
            'banner' => 'Banner/Advertisement',
            'image' => 'Image Display',
            'slideshow' => 'Image Slideshow',
            'menu' => 'Navigation Menu'
        ];
    }
    
    /**
     * Toggle module status
     */
    public static function toggleModule($id) {
        try {
            $db = Database::getInstance();
            $module = self::getModule($id);
            
            if (!$module) {
                return false;
            }
            
            $newStatus = $module['is_active'] ? 0 : 1;
            return $db->query("UPDATE modules SET is_active = ? WHERE id = ?", [$newStatus, $id])->rowCount() > 0;
            
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Reorder modules
     */
    public static function reorderModules($moduleIds) {
        try {
            $db = Database::getInstance();
            
            foreach ($moduleIds as $order => $id) {
                $db->query("UPDATE modules SET sort_order = ? WHERE id = ?", [$order + 1, $id]);
            }
            
            return true;
            
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get modules by position for front-end display
     */
    public static function getModulesByPosition($position) {
        try {
            $db = Database::getInstance();
            return $db->fetchAll(
                "SELECT * FROM modules WHERE module_position = ? AND is_active = 1 ORDER BY sort_order ASC",
                [$position]
            );
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Render module content for front-end
     */
    public static function renderModule($module) {
        $html = '';
        
        try {
            // Start module wrapper
            $style = '';
            if ($module['background_color']) {
                $style .= 'background-color: ' . $module['background_color'] . ';';
            }
            if ($module['background_image']) {
                $bgImageUrl = UPLOAD_URL . 'modules/' . $module['background_image'];
                $style .= 'background-image: url(' . $bgImageUrl . '); background-size: cover; background-position: center;';
            }
            
            $html .= '<div class="module module-' . $module['module_type'] . ' module-' . $module['id'] . '"';
            if ($style) {
                $html .= ' style="' . $style . '"';
            }
            $html .= '>';
            
            // Render content based on module type
            switch ($module['module_type']) {
                case 'rich_text':
                    $html .= '<div class="module-content">' . $module['content'] . '</div>';
                    break;
                    
                case 'custom_html':
                    $html .= $module['content'];
                    break;
                    
                case 'banner':
                    $settings = json_decode($module['settings'] ?? '{}', true);
                    $html .= '<div class="banner-module">';
                    if (!empty($settings['link'])) {
                        $html .= '<a href="' . htmlspecialchars($settings['link']) . '"';
                        if (!empty($settings['target'])) {
                            $html .= ' target="' . htmlspecialchars($settings['target']) . '"';
                        }
                        $html .= '>';
                    }
                    $html .= $module['content'];
                    if (!empty($settings['link'])) {
                        $html .= '</a>';
                    }
                    $html .= '</div>';
                    break;
                    
                case 'image':
                    $settings = json_decode($module['settings'] ?? '{}', true);
                    $html .= '<div class="image-module">';
                    if (!empty($settings['link'])) {
                        $html .= '<a href="' . htmlspecialchars($settings['link']) . '">';
                    }
                    $html .= $module['content'];
                    if (!empty($settings['link'])) {
                        $html .= '</a>';
                    }
                    $html .= '</div>';
                    break;
                    
                case 'menu':
                    $html .= '<nav class="module-menu">' . $module['content'] . '</nav>';
                    break;
                    
                default:
                    $html .= '<div class="module-content">' . $module['content'] . '</div>';
            }
            
            $html .= '</div>';
            
        } catch (Exception $e) {
            $html = '<!-- Module error: ' . $e->getMessage() . ' -->';
        }
        
        return $html;
    }
}
?>
