<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/modules.php';  // This file doesn't exist

// Require login
Auth::requireLogin();

// Get dashboard data
$weeklyVisitors = CMS::getWeeklyVisitors();
$weeklyOrderClicks = CMS::getWeeklyOrderClicks();
$productsCount = CMS::getProductsCount();
$activeModulesCount = CMS::getModulesCount(true);
$categoriesCount = CMS::getCategoriesCount();
$recentVisitors = CMS::getRecentVisitors(10);

// Get dashboard modules settings
$dashboardModules = CMS::getDashboardModules(true);

$pageTitle = 'Dashboard';
include 'includes/header.php';
?>

<div class="admin-content">
    <div class="content-header">
        <h1>Dashboard</h1>
        <p>Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>
    </div>
    
    <!-- Dashboard Metrics -->
    <div class="dashboard-metrics">
        <?php foreach ($dashboardModules as $module): ?>
            <?php
            switch ($module['module_name']) {
                case 'visitors_week':
                    $value = $weeklyVisitors;
                    $icon = '👥';
                    break;
                case 'order_clicks_week':
                    $value = $weeklyOrderClicks;
                    $icon = '🛒';
                    break;
                case 'products_count':
                    $value = $productsCount;
                    $icon = '📦';
                    break;
                case 'active_modules':
                    $value = $activeModulesCount;
                    $icon = '🧩';
                    break;
                case 'categories_count':
                    $value = $categoriesCount;
                    $icon = '📁';
                    break;
                default:
                    continue 2;
            }
            ?>
            <div class="metric-box">
                <div class="metric-value">
                    <span class="metric-icon"><?php echo $icon; ?></span>
                    <span class="metric-number"><?php echo number_format($value); ?></span>
                </div>
                <div class="metric-title"><?php echo htmlspecialchars($module['module_title']); ?></div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Recent Visitors Detail -->
    <div class="dashboard-section">
        <div class="section-header">
            <h2>Recent Visitors</h2>
            <div class="section-actions">
                <button onclick="refreshVisitors()" class="btn btn-sm btn-outline">
                    <i class="icon">🔄</i> Refresh
                </button>
            </div>
        </div>
        
        <div class="visitors-table-wrapper">
            <table class="data-table" id="visitors-table">
                <thead>
                    <tr>
                        <th>IP Address</th>
                        <th>Location</th>
                        <th>Date & Time</th>
                        <th>Page URL</th>
                        <th>User Agent</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentVisitors)): ?>
                        <tr>
                            <td colspan="5" class="text-center">No visitors recorded yet</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentVisitors as $visitor): ?>
                            <tr>
                                <td>
                                    <code><?php echo htmlspecialchars($visitor['ip_address']); ?></code>
                                </td>
                                <td>
                                    <?php 
                                    $location = [];
                                    if ($visitor['city']) $location[] = $visitor['city'];
                                    if ($visitor['state']) $location[] = $visitor['state'];
                                    if ($visitor['country']) $location[] = $visitor['country'];
                                    echo htmlspecialchars(implode(', ', $location) ?: 'Unknown');
                                    ?>
                                </td>
                                <td>
                                    <div class="datetime-cell">
                                        <div class="date"><?php echo date('M j, Y', strtotime($visitor['visit_date'])); ?></div>
                                        <div class="time"><?php echo date('g:i A', strtotime($visitor['visit_time'])); ?></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="url-cell">
                                        <?php if ($visitor['page_url']): ?>
                                            <a href="<?php echo htmlspecialchars($visitor['page_url']); ?>" target="_blank" class="page-url">
                                                <?php echo htmlspecialchars(CMS::truncateText($visitor['page_url'], 40)); ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="user-agent-cell" title="<?php echo htmlspecialchars($visitor['user_agent']); ?>">
                                        <?php echo htmlspecialchars(CMS::truncateText($visitor['user_agent'], 30)); ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="dashboard-section">
        <div class="section-header">
            <h2>Quick Actions</h2>
        </div>
        
        <div class="quick-actions">
            <a href="products/add.php" class="action-card">
                <div class="action-icon">📦</div>
                <div class="action-title">Add Product</div>
                <div class="action-description">Create a new product</div>
            </a>
            
            <a href="categories/add.php" class="action-card">
                <div class="action-icon">📁</div>
                <div class="action-title">Add Category</div>
                <div class="action-description">Create a new category</div>
            </a>
            
            <a href="modules/add.php" class="action-card">
                <div class="action-icon">🧩</div>
                <div class="action-title">Add Module</div>
                <div class="action-description">Create a new module</div>
            </a>
            
            <a href="theme/index.php" class="action-card">
                <div class="action-icon">🎨</div>
                <div class="action-title">Theme Settings</div>
                <div class="action-description">Customize appearance</div>
            </a>
            
            <a href="settings/index.php" class="action-card">
                <div class="action-icon">⚙️</div>
                <div class="action-title">Settings</div>
                <div class="action-description">Configure system</div>
            </a>
            
            <a href="<?php echo SITE_URL; ?>" target="_blank" class="action-card">
                <div class="action-icon">🌐</div>
                <div class="action-title">View Website</div>
                <div class="action-description">Open frontend</div>
            </a>
        </div>
    </div>
</div>

<script>
// Auto-refresh metrics every 30 seconds
setInterval(function() {
    refreshMetrics();
}, 30000);

function refreshMetrics() {
    // Update metric values via AJAX
    fetch('ajax/refresh_metrics.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateMetricValues(data.metrics);
            }
        })
        .catch(error => console.log('Error refreshing metrics:', error));
}

function updateMetricValues(metrics) {
    const metricBoxes = document.querySelectorAll('.metric-box');
    metricBoxes.forEach((box, index) => {
        const numberSpan = box.querySelector('.metric-number');
        if (numberSpan && metrics[index] !== undefined) {
            numberSpan.textContent = metrics[index].toLocaleString();
            
            // Add subtle animation
            numberSpan.style.transform = 'scale(1.1)';
            setTimeout(() => {
                numberSpan.style.transform = 'scale(1)';
            }, 200);
        }
    });
}

function refreshVisitors() {
    const tbody = document.querySelector('#visitors-table tbody');
    const refreshBtn = document.querySelector('[onclick="refreshVisitors()"]');
    
    // Show loading state
    refreshBtn.innerHTML = '<i class="icon">⏳</i> Loading...';
    refreshBtn.disabled = true;
    
    fetch('ajax/refresh_visitors.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                tbody.innerHTML = data.html;
            }
        })
        .catch(error => {
            console.log('Error refreshing visitors:', error);
        })
        .finally(() => {
            // Reset button state
            refreshBtn.innerHTML = '<i class="icon">🔄</i> Refresh';
            refreshBtn.disabled = false;
        });
}

// Add smooth animations to metric boxes on load
document.addEventListener('DOMContentLoaded', function() {
    const metricBoxes = document.querySelectorAll('.metric-box');
    metricBoxes.forEach((box, index) => {
        box.style.animationDelay = (index * 0.1) + 's';
        box.classList.add('metric-animate');
    });
});
</script>

<style>
.dashboard-metrics {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.metric-box {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 30px 20px;
    text-align: center;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.metric-box:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    border-color: #1a269b;
}

.metric-box::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #1a269b 0%, #3d4ed8 100%);
}

.metric-value {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    margin-bottom: 10px;
}

.metric-icon {
    font-size: 2em;
}

.metric-number {
    font-size: 2.5em;
    font-weight: 700;
    color: #1f2937;
    transition: all 0.2s ease;
}

.metric-title {
    font-size: 14px;
    color: #6b7280;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

@keyframes metricFadeIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.metric-animate {
    animation: metricFadeIn 0.6s ease forwards;
}

.dashboard-section {
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    margin-bottom: 30px;
    overflow: hidden;
}

.section-header {
    padding: 20px 30px;
    border-bottom: 1px solid #e5e7eb;
    background: #f9fafb;
    display: flex;
    justify-content: between;
    align-items: center;
}

.section-header h2 {
    margin: 0;
    color: #1f2937;
    font-size: 1.25em;
}

.section-actions {
    display: flex;
    gap: 10px;
}

.visitors-table-wrapper {
    overflow-x: auto;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
}

.data-table th,
.data-table td {
    padding: 12px 20px;
    text-align: left;
    border-bottom: 1px solid #e5e7eb;
}

.data-table th {
    background: #f9fafb;
    font-weight: 600;
    color: #374151;
    font-size: 14px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.data-table tbody tr:hover {
    background: #f9fafb;
}

.datetime-cell {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.date {
    font-weight: 500;
    color: #1f2937;
}

.time {
    font-size: 12px;
    color: #6b7280;
}

.url-cell .page-url {
    color: #1a269b;
    text-decoration: none;
}

.url-cell .page-url:hover {
    text-decoration: underline;
}

.user-agent-cell {
    font-family: monospace;
    font-size: 12px;
    color: #6b7280;
    cursor: help;
}

.quick-actions {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    padding: 30px;
}

.action-card {
    background: white;
    border: 2px solid #e5e7eb;
    border-radius: 12px;
    padding: 25px 20px;
    text-align: center;
    text-decoration: none;
    color: inherit;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.action-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    border-color: #1a269b;
    text-decoration: none;
}

.action-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(135deg, #1a269b 0%, #3d4ed8 100%);
    transform: scaleX(0);
    transition: transform 0.3s ease;
}

.action-card:hover::before {
    transform: scaleX(1);
}

.action-icon {
    font-size: 2.5em;
    margin-bottom: 15px;
}

.action-title {
    font-size: 1.1em;
    font-weight: 600;
    color: #1f2937;
    margin-bottom: 8px;
}

.action-description {
    font-size: 14px;
    color: #6b7280;
}

@media (max-width: 768px) {
    .dashboard-metrics {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .metric-box {
        padding: 20px 15px;
    }
    
    .metric-number {
        font-size: 2em;
    }
    
    .section-header {
        padding: 15px 20px;
        flex-direction: column;
        gap: 15px;
        align-items: stretch;
    }
    
    .data-table th,
    .data-table td {
        padding: 10px 15px;
        font-size: 14px;
    }
    
    .quick-actions {
        grid-template-columns: 1fr;
        padding: 20px;
        gap: 15px;
    }
    
    .action-card {
        padding: 20px 15px;
    }
}
</style>

<?php include 'includes/footer.php'; ?>