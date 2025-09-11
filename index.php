<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if config file exists
if (!file_exists('includes/config.php')) {
    die('Configuration file not found. Please run the installation first.');
}

// Include configuration
require_once 'includes/config.php';

// Define basic functions FIRST - before using them
function getSiteSettings($key = null) {
    global $pdo;
    try {
        if ($key) {
            $stmt = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
            $stmt->execute([$key]);
            $result = $stmt->fetch();
            return $result ? $result['setting_value'] : null;
        } else {
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
            $settings = [];
            while ($row = $stmt->fetch()) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
            return $settings;
        }
    } catch (PDOException $e) {
        error_log("Error getting site settings: " . $e->getMessage());
        return $key ? null : [];
    }
}

function getCurrentURL() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    return $protocol . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
}

function getModuleCSS() {
    return '<style>
    .module { margin: 20px 0; padding: 15px; }
    .module-rich_text, .module-custom_html { background: rgba(255,255,255,0.9); border-radius: 8px; padding: 30px; }
    </style>';
}

function renderAllModules() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT * FROM modules WHERE is_active = 1 ORDER BY sort_order ASC");
        $modules = $stmt->fetchAll();
        $output = '';
        foreach ($modules as $module) {
            $output .= '<div class="module">' . $module['content'] . '</div>';
        }
        return $output;
    } catch (PDOException $e) {
        return '<div class="module"><p>No modules available.</p></div>';
    }
}

function getActiveModules() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT * FROM modules WHERE is_active = 1 ORDER BY sort_order ASC");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

function getModuleJS() {
    return '<script>console.log("Module JS loaded");</script>';
}

// NOW we can safely call the functions
$site_settings = getSiteSettings();
$page_title = $site_settings['site_name'] ?? 'My CMS Website';
$meta_description = $site_settings['site_description'] ?? '';
$meta_keywords = $site_settings['meta_keywords'] ?? '';

// Rest of the HTML code remains the same...
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($siteName); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars(FrontendCMS::getSetting('site_description', '')); ?>">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    
    <!-- Dynamic Theme CSS -->
    <style>
        :root {
            --full-bg-color: <?php echo htmlspecialchars($themeSettings['full_bg_color']); ?>;
            --main-font: <?php echo htmlspecialchars($themeSettings['main_font']); ?>;
            --h1-font: <?php echo htmlspecialchars($themeSettings['h1_font']); ?>;
            --h1-color: <?php echo htmlspecialchars($themeSettings['h1_color']); ?>;
            --h1-size: <?php echo (int)$themeSettings['h1_size']; ?>px;
            --h2-font: <?php echo htmlspecialchars($themeSettings['h2_font']); ?>;
            --h2-color: <?php echo htmlspecialchars($themeSettings['h2_color']); ?>;
            --h2-size: <?php echo (int)$themeSettings['h2_size']; ?>px;
            --h3-font: <?php echo htmlspecialchars($themeSettings['h3_font']); ?>;
            --h3-color: <?php echo htmlspecialchars($themeSettings['h3_color']); ?>;
            --h3-size: <?php echo (int)$themeSettings['h3_size']; ?>px;
            --h4-font: <?php echo htmlspecialchars($themeSettings['h4_font']); ?>;
            --h4-color: <?php echo htmlspecialchars($themeSettings['h4_color']); ?>;
            --h4-size: <?php echo (int)$themeSettings['h4_size']; ?>px;
            --h5-font: <?php echo htmlspecialchars($themeSettings['h5_font']); ?>;
            --h5-color: <?php echo htmlspecialchars($themeSettings['h5_color']); ?>;
            --h5-size: <?php echo (int)$themeSettings['h5_size']; ?>px;
            --links-color: <?php echo htmlspecialchars($themeSettings['links_color']); ?>;
            --product-margin: <?php echo (int)$themeSettings['product_margin']; ?>px;
            --product-padding: <?php echo (int)$themeSettings['product_padding']; ?>px;
            --category-margin: <?php echo (int)$themeSettings['category_margin']; ?>px;
            --category-padding: <?php echo (int)$themeSettings['category_padding']; ?>px;
        }
        
        <?php if ($themeSettings['full_bg_image']): ?>
        .full-bg-image {
            background-image: url('<?php echo UPLOAD_URL . 'theme/' . htmlspecialchars($themeSettings['full_bg_image']); ?>');
        }
        <?php endif; ?>
    </style>
</head>
<body>
    <div class="full-bg-image full-bg-color">
        
        <!-- Top Modules -->
        <?php foreach (['top-module-1', 'top-module-2', 'top-module-3', 'top-module-4'] as $position): ?>
            <?php if (!empty($modules[$position])): ?>
                <?php foreach ($modules[$position] as $module): ?>
                    <?php echo FrontendCMS::renderModule($module); ?>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endforeach; ?>
        
        <!-- Products Content -->
        <div id="products-content" class="products-content">
            <?php if (!empty($categories)): ?>
                <?php foreach ($categories as $category): ?>
                    <div id="<?php echo htmlspecialchars($category['slug']); ?>" class="category-section">
                        <div class="category-header" <?php if ($category['background_image']): ?>style="background-image: url('<?php echo UPLOAD_URL . 'categories/' . htmlspecialchars($category['background_image']); ?>'); background-size: cover; background-repeat: no-repeat; background-position: center center; min-height: 250px;"<?php endif; ?>>
                            <div class="category-content">
                                <h1 class="category-title"><?php echo htmlspecialchars($category['title']); ?></h1>
                                <?php if ($category['description']): ?>
                                    <h4 class="category-description"><?php echo htmlspecialchars($category['description']); ?></h4>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="products-grid">
                            <?php 
                            $products = FrontendCMS::getProducts(true, $category['id']);
                            if (!empty($products)): 
                            ?>
                                <?php foreach ($products as $product): ?>
                                    <div class="product-item">
                                        <?php if ($product['image']): ?>
                                            <div class="product-image <?php echo $product['image_align']; ?>">
                                                <img src="<?php echo UPLOAD_URL . 'products/' . htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['title']); ?>">
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="product-content">
                                            <h2 class="product-title"><?php echo htmlspecialchars($product['title']); ?></h2>
                                            
                                            <?php if ($product['short_description']): ?>
                                                <div class="product-short-description">
                                                    <?php echo nl2br(htmlspecialchars($product['short_description'])); ?>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php if ($product['full_description']): ?>
                                                <div class="product-description">
                                                    <h5><?php echo nl2br(htmlspecialchars($product['full_description'])); ?></h5>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php if ($product['price'] > 0): ?>
                                                <div class="product-price">
                                                    $<?php echo number_format($product['price'], 2); ?>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <button class="order-now-btn" onclick="trackOrderClick('<?php echo htmlspecialchars($product['slug']); ?>')">
                                                Order Now
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="no-products">
                                    <p>No products available in this category.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-content">
                    <h2>Welcome to Our Store</h2>
                    <p>We're currently setting up our product catalog. Please check back soon!</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Bottom Modules -->
        <?php foreach (['bottom-module-1', 'bottom-module-2', 'bottom-module-3', 'bottom-module-4'] as $position): ?>
            <?php if (!empty($modules[$position])): ?>
                <?php foreach ($modules[$position] as $module): ?>
                    <?php echo FrontendCMS::renderModule($module); ?>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endforeach; ?>
        
        <!-- Main Footer -->
        <div id="main-footer" class="main-footer">
            <?php foreach (['footer-module-1', 'footer-module-2', 'footer-module-3', 'footer-module-4'] as $position): ?>
                <?php if (!empty($modules[$position])): ?>
                    <?php foreach ($modules[$position] as $module): ?>
                        <?php echo FrontendCMS::renderModule($module); ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        
    </div>
    
    <!-- Go to Top Button -->
    <button id="goToTop" class="go-to-top" onclick="scrollToTop()">
        ↑
    </button>
    
    <script src="assets/js/main.js"></script>
    <script src="assets/js/tracking.js"></script>

    <!-- JavaScript -->
    <script src="assets/js/main.js"></script>
    
    <!-- Module JavaScript -->
    <?php echo getModuleJS(); ?>
    
    <!-- Mobile Menu Script -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const mobileToggle = document.querySelector('.mobile-menu-toggle');
        const navMenu = document.querySelector('.nav-menu');
        
        mobileToggle.addEventListener('click', function() {
            navMenu.classList.toggle('active');
            mobileToggle.classList.toggle('active');
        });
        
        // Close mobile menu when clicking on links
        const navLinks = document.querySelectorAll('.nav-menu a');
        navLinks.forEach(link => {
            link.addEventListener('click', function() {
                navMenu.classList.remove('active');
                mobileToggle.classList.remove('active');
            });
        });
    });
    </script>
    
    <!-- Smooth Scrolling -->
    <script>
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
    </script>
</body>
</html>
