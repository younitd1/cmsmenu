<?php
define('CMS_ADMIN', true);
session_start();

require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Check if user is logged in
Auth::requireLogin();

$user = Auth::getUser();
$stats = getSystemStats();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - CMS Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
            line-height: 1.6;
        }
        
        .header {
            background: #1a269b;
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .header h1 {
            font-size: 1.8rem;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .logout-btn {
            background: #dc3545;
            color: white;
            padding: 0.5rem 1rem;
            text-decoration: none;
            border-radius: 4px;
            transition: background 0.3s;
        }
        
        .logout-btn:hover {
            background: #c82333;
        }
        
        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        
        .welcome-card {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #1a269b;
            display: block;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }
        
        .quick-actions {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .quick-actions h3 {
            margin-bottom: 1rem;
            color: #1a269b;
        }
        
        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .action-btn {
            display: block;
            background: #28a745;
            color: white;
            padding: 1rem;
            text-decoration: none;
            border-radius: 8px;
            text-align: center;
            transition: all 0.3s;
        }
        
        .action-btn:hover {
            background: #218838;
            transform: translateY(-2px);
        }
        
        .action-btn.secondary {
            background: #6c757d;
        }
        
        .action-btn.secondary:hover {
            background: #5a6268;
        }
        
        .alert {
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 4px;
            border: 1px solid transparent;
        }
        
        .alert-info {
            background-color: #d1ecf1;
            border-color: #bee5eb;
            color: #0c5460;
        }
        
        @media (max-width: 768px) {
            .header {
                padding: 1rem;
                flex-direction: column;
                gap: 1rem;
            }
            
            .container {
                margin: 1rem auto;
                padding: 0 0.5rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .action-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>CMS Dashboard</h1>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <?php displayFlashMessage(); ?>
        
        <div class="welcome-card">
            <h2>Welcome to your CMS Dashboard</h2>
            <p>Manage your website content, products, categories, and settings from here.</p>
            
            <?php if (!isSystemInstalled()): ?>
                <div class="alert alert-info">
                    <strong>Setup Complete!</strong> Your CMS is now ready to use. 
                    We recommend changing your default password in the settings.
                </div>
            <?php endif; ?>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-number"><?php echo $stats['total_products']; ?></span>
                <div class="stat-label">Total Products</div>
            </div>
            
            <div class="stat-card">
                <span class="stat-number"><?php echo $stats['total_categories']; ?></span>
                <div class="stat-label">Categories</div>
            </div>
            
            <div class="stat-card">
                <span class="stat-number"><?php echo $stats['active_modules']; ?></span>
                <div class="stat-label">Active Modules</div>
            </div>
            
            <div class="stat-card">
                <span class="stat-number"><?php echo $stats['total_users']; ?></span>
                <div class="stat-label">Total Users</div>
            </div>
        </div>
        
        <div class="quick-actions">
            <h3>Quick Actions</h3>
            <div class="action-grid">
                <a href="products/add.php" class="action-btn">Add New Product</a>
                <a href="categories/add.php" class="action-btn">Add New Category</a>
                <a href="modules/add.php" class="action-btn">Add New Module</a>
                <a href="products/" class="action-btn secondary">Manage Products</a>
                <a href="categories/" class="action-btn secondary">Manage Categories</a>
                <a href="modules/" class="action-btn secondary">Manage Modules</a>
                <a href="settings/" class="action-btn secondary">Settings</a>
                <a href="../" target="_blank" class="action-btn secondary">View Website</a>
            </div>
        </div>
    </div>
</body>
</html>
