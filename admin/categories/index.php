<?php
define('ADMIN_ACCESS', true);
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: ../index.php');
    exit();
}

// Handle delete action
if (isset($_POST['delete_category']) && isset($_POST['category_id'])) {
    $category_id = (int)$_POST['category_id'];
    
    // Check if category has products
    $products_stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
    $products_stmt->execute([$category_id]);
    $products_count = $products_stmt->fetchColumn();
    
    if ($products_count > 0) {
        $error_message = "Cannot delete category. It has $products_count products assigned to it.";
    } else {
        // Get category image before deletion
        $stmt = $pdo->prepare("SELECT image FROM categories WHERE id = ?");
        $stmt->execute([$category_id]);
        $category = $stmt->fetch();
        
        if ($category) {
            // Delete category from database
            $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
            if ($stmt->execute([$category_id])) {
                // Delete category image if exists
                if ($category['image'] && file_exists("../../uploads/categories/" . $category['image'])) {
                    unlink("../../uploads/categories/" . $category['image']);
                }
                $success_message = "Category deleted successfully!";
            } else {
                $error_message = "Error deleting category.";
            }
        }
    }
}

// Get filter parameters
$search = $_GET['search'] ?? '';
$sort_by = $_GET['sort_by'] ?? 'created_at';
$order = $_GET['order'] ?? 'DESC';
$status_filter = $_GET['status'] ?? '';
$per_page = (int)($_GET['per_page'] ?? 10);
$page = (int)($_GET['page'] ?? 1);

// Build query with filters
$where_conditions = [];
$params = [];

if ($search) {
    $where_conditions[] = "(name LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status_filter !== '') {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
}

$where_clause = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count for pagination
$count_sql = "SELECT COUNT(*) FROM categories $where_clause";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_categories = $count_stmt->fetchColumn();

// Calculate pagination
$offset = ($page - 1) * $per_page;
$total_pages = ceil($total_categories / $per_page);

// Get categories with pagination
$valid_sort_columns = ['name', 'status', 'created_at'];
$sort_by = in_array($sort_by, $valid_sort_columns) ? $sort_by : 'created_at';
$order = in_array(strtoupper($order), ['ASC', 'DESC']) ? $order : 'DESC';

$sql = "SELECT c.*, 
               (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) as products_count
        FROM categories c 
        $where_clause 
        ORDER BY $sort_by $order 
        LIMIT $per_page OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$categories = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="main-content">
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div class="content-wrapper">
        <div class="content-header">
            <h1>Categories Management</h1>
        </div>
        
        <div class="content-body">
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>
            
            <!-- Action Buttons -->
            <div class="action-buttons">
                <a href="add.php" class="btn btn-success">
                    <i class="fas fa-plus"></i> Add New Category
                </a>
                <button type="button" class="btn btn-danger" id="deleteSelectedBtn" disabled>
                    <i class="fas fa-trash"></i> Delete Selected
                </button>
            </div>
            
            <!-- Search and Filter Area -->
            <div class="filter-section">
                <form method="GET" class="filter-form">
                    <div class="filter-row">
                        <div class="filter-group">
                            <input type="text" name="search" placeholder="Search categories..." 
                                   value="<?php echo htmlspecialchars($search); ?>" class="form-control">
                        </div>
                        
                        <div class="filter-group">
                            <select name="sort_by" class="form-control">
                                <option value="created_at" <?php echo $sort_by == 'created_at' ? 'selected' : ''; ?>>Creation Date</option>
                                <option value="name" <?php echo $sort_by == 'name' ? 'selected' : ''; ?>>Name</option>
                                <option value="status" <?php echo $sort_by == 'status' ? 'selected' : ''; ?>>Status</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <select name="order" class="form-control">
                                <option value="DESC" <?php echo $order == 'DESC' ? 'selected' : ''; ?>>Descending</option>
                                <option value="ASC" <?php echo $order == 'ASC' ? 'selected' : ''; ?>>Ascending</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <select name="status" class="form-control">
                                <option value="">All Status</option>
                                <option value="1" <?php echo $status_filter === '1' ? 'selected' : ''; ?>>Published</option>
                                <option value="0" <?php echo $status_filter === '0' ? 'selected' : ''; ?>>Unpublished</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <select name="per_page" class="form-control">
                                <option value="10" <?php echo $per_page == 10 ? 'selected' : ''; ?>>10 per page</option>
                                <option value="25" <?php echo $per_page == 25 ? 'selected' : ''; ?>>25 per page</option>
                                <option value="50" <?php echo $per_page == 50 ? 'selected' : ''; ?>>50 per page</option>
                                <option value="100" <?php echo $per_page == 100 ? 'selected' : ''; ?>>100 per page</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i> Filter
                            </button>
                            <a href="index.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Clear
                            </a>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Results Area -->
            <div class="results-section">
                <div class="results-info">
                    <p>Showing <?php echo number_format($total_categories); ?> categories</p>
                </div>
                
                <form id="bulkActionForm" method="POST">
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th width="40">
                                        <input type="checkbox" id="selectAll">
                                    </th>
                                    <th width="60">Image</th>
                                    <th>Name</th>
                                    <th>Description</th>
                                    <th width="80">Products</th>
                                    <th width="80">Status</th>
                                    <th width="100">Created</th>
                                    <th width="120">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($categories)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center">No categories found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($categories as $category): ?>
                                        <tr>
                                            <td>
                                                <input type="checkbox" name="selected_categories[]" 
                                                       value="<?php echo $category['id']; ?>" class="category-checkbox">
                                            </td>
                                            <td>
                                                <?php if ($category['image']): ?>
                                                    <img src="../../uploads/categories/<?php echo htmlspecialchars($category['image']); ?>" 
                                                         alt="Category Image" class="category-thumbnail">
                                                <?php else: ?>
                                                    <div class="no-image">No Image</div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($category['name']); ?></strong>
                                                <?php if ($category['slug']): ?>
                                                    <br><small class="text-muted">
                                                        Slug: <?php echo htmlspecialchars($category['slug']); ?>
                                                    </small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($category['description']): ?>
                                                    <?php echo htmlspecialchars(substr($category['description'], 0, 80)) . '...'; ?>
                                                <?php else: ?>
                                                    <span class="text-muted">No description</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <span class="products-count">
                                                    <?php echo $category['products_count']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="status-badge status-<?php echo $category['status'] ? 'active' : 'inactive'; ?>">
                                                    <?php echo $category['status'] ? 'Published' : 'Unpublished'; ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($category['created_at'])); ?></td>
                                            <td class="actions">
                                                <a href="edit.php?id=<?php echo $category['id']; ?>" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-danger delete-category-btn" 
                                                        data-id="<?php echo $category['id']; ?>" 
                                                        data-name="<?php echo htmlspecialchars($category['name']); ?>"
                                                        data-products="<?php echo $category['products_count']; ?>">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </form>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination-wrapper">
                        <nav class="pagination">
                            <?php
                            $query_params = $_GET;
                            
                            // Previous page
                            if ($page > 1):
                                $query_params['page'] = $page - 1;
                                $prev_url = '?' . http_build_query($query_params);
                            ?>
                                <a href="<?php echo $prev_url; ?>" class="page-link">&laquo; Previous</a>
                            <?php endif; ?>
                            
                            <!-- Page numbers -->
                            <?php
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $page + 2);
                            
                            for ($i = $start_page; $i <= $end_page; $i++):
                                $query_params['page'] = $i;
                                $page_url = '?' . http_build_query($query_params);
                            ?>
                                <a href="<?php echo $page_url; ?>" 
                                   class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>
                            
                            <!-- Next page -->
                            <?php if ($page < $total_pages):
                                $query_params['page'] = $page + 1;
                                $next_url = '?' . http_build_query($query_params);
                            ?>
                                <a href="<?php echo $next_url; ?>" class="page-link">Next &raquo;</a>
                            <?php endif; ?>
                        </nav>
                        
                        <div class="pagination-info">
                            Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Confirm Deletion</h3>
            <span class="close">&times;</span>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to delete the category "<span id="categoryName"></span>"?</p>
            <p id="productsWarning" class="warning" style="display: none;">
                This category has <span id="productsCount"></span> products assigned to it. 
                You must move or delete those products first.
            </p>
            <p class="warning">This action cannot be undone.</p>
        </div>
        <div class="modal-footer">
            <form method="POST" id="deleteForm">
                <input type="hidden" name="category_id" id="deleteCategoryId">
                <input type="hidden" name="delete_category" value="1">
                <button type="button" class="btn btn-secondary cancel-btn">Cancel</button>
                <button type="submit" class="btn btn-danger" id="deleteSubmitBtn">Delete Category</button>
            </form>
        </div>
    </div>
</div>

<style>
.main-content {
    display: flex;
}

.content-wrapper {
    flex: 1;
    margin-left: 250px;
    padding: 20px;
    min-height: 100vh;
    background: #f8f9fa;
}

.content-header h1 {
    font-size: 2rem;
    margin-bottom: 30px;
    color: #2c3e50;
}

.action-buttons {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}

.btn {
    padding: 10px 20px;
    border: none;
    border-radius: 5px;
    text-decoration: none;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: all 0.3s ease;
}

.btn-success {
    background: #27ae60;
    color: white;
}

.btn-danger {
    background: #e74c3c;
    color: white;
}

.btn-primary {
    background: #3498db;
    color: white;
}

.btn-secondary {
    background: #95a5a6;
    color: white;
}

.btn:hover {
    opacity: 0.9;
    transform: translateY(-2px);
}

.btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    transform: none;
}

.btn-sm {
    padding: 5px 10px;
    font-size: 12px;
}

.filter-section {
    background: white;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.filter-row {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    align-items: end;
}

.filter-group {
    flex: 1;
    min-width: 150px;
}

.form-control {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 14px;
}

.results-section {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    overflow: hidden;
}

.results-info {
    padding: 20px;
    border-bottom: 1px solid #eee;
}

.table-responsive {
    overflow-x: auto;
}

.admin-table {
    width: 100%;
    border-collapse: collapse;
}

.admin-table th,
.admin-table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.admin-table th {
    background: #f8f9fa;
    font-weight: 600;
    color: #2c3e50;
}

.category-thumbnail {
    width: 50px;
    height: 50px;
    object-fit: cover;
    border-radius: 5px;
}

.no-image {
    width: 50px;
    height: 50px;
    background: #ecf0f1;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 10px;
    color: #7f8c8d;
    border-radius: 5px;
}

.status-badge {
    padding: 4px 8px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 500;
}

.status-active {
    background: #d5edda;
    color: #155724;
}

.status-inactive {
    background: #f8d7da;
    color: #721c24;
}

.products-count {
    background: #3498db;
    color: white;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 500;
}

.actions {
    white-space: nowrap;
}

.actions .btn {
    margin-right: 5px;
}

.text-muted {
    color: #6c757d;
}

.text-center {
    text-align: center;
}

.pagination-wrapper {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    border-top: 1px solid #eee;
}

.pagination {
    display: flex;
    gap: 5px;
}

.page-link {
    padding: 8px 12px;
    text-decoration: none;
    border: 1px solid #ddd;
    border-radius: 5px;
    color: #3498db;
}

.page-link:hover,
.page-link.active {
    background: #3498db;
    color: white;
}

.alert {
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
}

.alert-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    z-index: 2000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.modal-content {
    background-color: #fefefe;
    margin: 15% auto;
    border-radius: 8px;
    width: 400px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    border-bottom: 1px solid #eee;
}

.modal-header h3 {
    margin: 0;
    color: #2c3e50;
}

.close {
    font-size: 24px;
    cursor: pointer;
    color: #aaa;
}

.close:hover {
    color: #000;
}

.modal-body {
    padding: 20px;
}

.modal-body .warning {
    color: #e74c3c;
    font-weight: 500;
    margin-top: 10px;
}

.modal-footer {
    padding: 20px;
    border-top: 1px solid #eee;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

/* Mobile responsive */
@media (max-width: 768px) {
    .content-wrapper {
        margin-left: 0;
        padding: 10px;
    }
    
    .filter-row {
        flex-direction: column;
    }
    
    .filter-group {
        min-width: 100%;
    }
    
    .pagination-wrapper {
        flex-direction: column;
        gap: 10px;
    }
    
    .admin-table {
        font-size: 12px;
    }
    
    .modal-content {
        width: 90%;
        margin: 10% auto;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Select all functionality
    const selectAllCheckbox = document.getElementById('selectAll');
    const categoryCheckboxes = document.querySelectorAll('.category-checkbox');
    const deleteSelectedBtn = document.getElementById('deleteSelectedBtn');

    selectAllCheckbox.addEventListener('change', function() {
        categoryCheckboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
        });
        updateDeleteButtonState();
    });

    categoryCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateDeleteButtonState);
    });

    function updateDeleteButtonState() {
        const checkedBoxes = document.querySelectorAll('.category-checkbox:checked');
        deleteSelectedBtn.disabled = checkedBoxes.length === 0;
    }

    // Delete category modal functionality
    const modal = document.getElementById('deleteModal');
    const deleteButtons = document.querySelectorAll('.delete-category-btn');
    const closeBtn = document.querySelector('.close');
    const cancelBtn = document.querySelector('.cancel-btn');
    const deleteSubmitBtn = document.getElementById('deleteSubmitBtn');

    deleteButtons.forEach(button => {
        button.addEventListener('click', function() {
            const categoryId = this.dataset.id;
            const categoryName = this.dataset.name;
            const productsCount = parseInt(this.dataset.products);
            
            document.getElementById('deleteCategoryId').value = categoryId;
            document.getElementById('categoryName').textContent = categoryName;
            
            const productsWarning = document.getElementById('productsWarning');
            const productsCountSpan = document.getElementById('productsCount');
            
            if (productsCount > 0) {
                productsCountSpan.textContent = productsCount;
                productsWarning.style.display = 'block';
                deleteSubmitBtn.disabled = true;
                deleteSubmitBtn.textContent = 'Cannot Delete';
            } else {
                productsWarning.style.display = 'none';
                deleteSubmitBtn.disabled = false;
                deleteSubmitBtn.textContent = 'Delete Category';
            }
            
            modal.style.display = 'block';
        });
    });

    closeBtn.addEventListener('click', () => modal.style.display = 'none');
    cancelBtn.addEventListener('click', () => modal.style.display = 'none');

    window.addEventListener('click', function(event) {
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    });

    // Auto-submit filter form on select changes
    const filterSelects = document.querySelectorAll('.filter-form select');
    filterSelects.forEach(select => {
        select.addEventListener('change', function() {
            this.form.submit();
        });
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>