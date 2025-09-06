<?php
if (!defined('DB_HOST')) {
    require_once 'config.php';
}

$currentUser = Auth::getCurrentUser();
$siteName = CMS::getSetting('site_name', 'CMS Admin');
$themeSettings = CMS::getThemeSettings();
$adminLogo = $themeSettings['admin_logo'] ?? null;

// Get current page for navigation highlighting
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$currentDir = basename(dirname($_SERVER['PHP_SELF']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - ' : ''; ?><?php echo htmlspecialchars($siteName); ?></title>
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="icon" type="image/x-icon" href="<?php echo SITE_URL; ?>/favicon.ico">
</head>
<body class="admin-body">
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <nav class="admin-sidebar" id="adminSidebar">
            <div class="sidebar-header">
                <div class="logo-container">
                    <?php if ($adminLogo && file_exists(UPLOAD_PATH . 'theme/' . $adminLogo)): ?>
                        <img src="<?php echo UPLOAD_URL . 'theme/' . htmlspecialchars($adminLogo); ?>" alt="Logo" class="admin-logo">
                    <?php else: ?>
                        <div class="admin-logo-text">
                            <span class="logo-main">CMS</span>
                            <span class="logo-sub">Admin</span>
                        </div>
                    <?php endif; ?>
                </div>
                <button class="sidebar-toggle" id="sidebarToggle">
                    <span class="toggle-icon"></span>
                </button>
            </div>
            
            <div class="sidebar-menu">
                <ul class="nav-list">
                    <li class="nav-item">
                        <a href="dashboard.php" class="nav-link <?php echo ($currentPage == 'dashboard') ? 'active' : ''; ?>">
                            <span class="nav-icon">📊</span>
                            <span class="nav-text">Dashboard</span>
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a href="products/index.php" class="nav-link <?php echo ($currentDir == 'products') ? 'active' : ''; ?>">
                            <span class="nav-icon">📦</span>
                            <span class="nav-text">Products</span>
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a href="categories/index.php" class="nav-link <?php echo ($currentDir == 'categories') ? 'active' : ''; ?>">
                            <span class="nav-icon">📁</span>
                            <span class="nav-text">Categories</span>
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a href="modules/index.php" class="nav-link <?php echo ($currentDir == 'modules') ? 'active' : ''; ?>">
                            <span class="nav-icon">🧩</span>
                            <span class="nav-text">Modules</span>
                        </a>
                    </li>
                    
                    <li class="nav-divider"></li>
                    
                    <li class="nav-item">
                        <a href="theme/index.php" class="nav-link <?php echo ($currentDir == 'theme') ? 'active' : ''; ?>">
                            <span class="nav-icon">🎨</span>
                            <span class="nav-text">Theme</span>
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a href="settings/index.php" class="nav-link <?php echo ($currentDir == 'settings') ? 'active' : ''; ?>">
                            <span class="nav-icon">⚙️</span>
                            <span class="nav-text">Settings</span>
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a href="logout.php" class="nav-link" onclick="return confirm('Are you sure you want to logout?')">
                            <span class="nav-icon">🚪</span>
                            <span class="nav-text">Logout</span>
                        </a>
                    </li>
                </ul>
            </div>
        </nav>
        
        <!-- Main Content -->
        <div class="admin-main">
            <!-- Top Header -->
            <header class="admin-header">
                <div class="header-left">
                    <button class="mobile-menu-toggle" id="mobileMenuToggle">
                        <span class="hamburger"></span>
                    </button>
                    <div class="breadcrumb">
                        <span class="breadcrumb-item">
                            <a href="<?php echo SITE_URL; ?>" target="_blank" class="site-link">
                                🌐 View Website
                            </a>
                        </span>
                    </div>
                </div>
                
                <div class="header-right">
                    <div class="user-menu">
                        <button class="user-dropdown-toggle" id="userDropdownToggle">
                            <div class="user-avatar">
                                <span class="avatar-text"><?php echo strtoupper(substr($currentUser['full_name'], 0, 2)); ?></span>
                            </div>
                            <div class="user-info">
                                <div class="user-name"><?php echo htmlspecialchars($currentUser['full_name']); ?></div>
                                <div class="user-role">Administrator</div>
                            </div>
                            <span class="dropdown-arrow">▼</span>
                        </button>
                        
                        <div class="user-dropdown" id="userDropdown">
                            <a href="settings/index.php?tab=user" class="dropdown-item">
                                <span class="dropdown-icon">👤</span>
                                Profile Settings
                            </a>
                            <a href="<?php echo SITE_URL; ?>" target="_blank" class="dropdown-item">
                                <span class="dropdown-icon">🌐</span>
                                View Website
                            </a>
                            <div class="dropdown-divider"></div>
                            <a href="logout.php" class="dropdown-item" onclick="return confirm('Are you sure you want to logout?')">
                                <span class="dropdown-icon">🚪</span>
                                Logout
                            </a>
                        </div>
                    </div>
                </div>
            </header>
            
            <!-- Main Content Area -->
            <main class="content-wrapper">