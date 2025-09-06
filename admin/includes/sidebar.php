<?php
if (!defined('ADMIN_ACCESS')) {
    die('Direct access not permitted');
}
?>

<div class="sidebar">
    <div class="sidebar-header">
        <h3>CMS Admin</h3>
    </div>
    
    <nav class="sidebar-nav">
        <ul>
            <li class="nav-item <?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : ''; ?>">
                <a href="dashboard.php" class="nav-link">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            
            <li class="nav-item <?php echo (strpos($_SERVER['REQUEST_URI'], '/products/') !== false) ? 'active' : ''; ?>">
                <a href="products/index.php" class="nav-link">
                    <i class="fas fa-box"></i>
                    <span>Products</span>
                </a>
            </li>
            
            <li class="nav-item <?php echo (strpos($_SERVER['REQUEST_URI'], '/categories/') !== false) ? 'active' : ''; ?>">
                <a href="categories/index.php" class="nav-link">
                    <i class="fas fa-tags"></i>
                    <span>Categories</span>
                </a>
            </li>
            
            <li class="nav-item <?php echo (strpos($_SERVER['REQUEST_URI'], '/modules/') !== false) ? 'active' : ''; ?>">
                <a href="modules/index.php" class="nav-link">
                    <i class="fas fa-puzzle-piece"></i>
                    <span>Modules</span>
                </a>
            </li>
            
            <li class="nav-item <?php echo (strpos($_SERVER['REQUEST_URI'], '/theme/') !== false) ? 'active' : ''; ?>">
                <a href="theme/index.php" class="nav-link">
                    <i class="fas fa-paint-brush"></i>
                    <span>Theme</span>
                </a>
            </li>
            
            <li class="nav-item <?php echo (strpos($_SERVER['REQUEST_URI'], '/settings/') !== false) ? 'active' : ''; ?>">
                <a href="settings/index.php" class="nav-link">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
            </li>
        </ul>
    </nav>
    
    <div class="sidebar-footer">
        <a href="logout.php" class="logout-link">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</div>

<style>
.sidebar {
    width: 250px;
    background: #2c3e50;
    color: white;
    height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    z-index: 1000;
    display: flex;
    flex-direction: column;
}

.sidebar-header {
    padding: 20px;
    background: #34495e;
    text-align: center;
    border-bottom: 1px solid #1a252f;
}

.sidebar-header h3 {
    margin: 0;
    font-size: 1.5rem;
    font-weight: 600;
}

.sidebar-nav {
    flex: 1;
    padding: 20px 0;
}

.sidebar-nav ul {
    list-style: none;
    margin: 0;
    padding: 0;
}

.nav-item {
    margin-bottom: 2px;
}

.nav-link {
    display: flex;
    align-items: center;
    padding: 15px 20px;
    color: #bdc3c7;
    text-decoration: none;
    transition: all 0.3s ease;
    position: relative;
}

.nav-link:hover,
.nav-item.active .nav-link {
    background: #3498db;
    color: white;
}

.nav-link i {
    width: 20px;
    margin-right: 12px;
    font-size: 16px;
}

.nav-link span {
    font-size: 14px;
    font-weight: 500;
}

.sidebar-footer {
    padding: 20px;
    border-top: 1px solid #1a252f;
}

.logout-link {
    display: flex;
    align-items: center;
    padding: 10px;
    color: #e74c3c;
    text-decoration: none;
    border-radius: 5px;
    transition: all 0.3s ease;
}

.logout-link:hover {
    background: #e74c3c;
    color: white;
}

.logout-link i {
    width: 20px;
    margin-right: 12px;
    font-size: 16px;
}

/* Mobile responsive */
@media (max-width: 768px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
        display: none;
    }
    
    .sidebar.show {
        display: block;
    }
}
</style>