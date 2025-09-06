<?php
require_once '../includes/auth.php';
require_once '../includes/header.php';

// Handle search and filters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'created_at';
$sort_order = isset($_GET['order']) && $_GET['order'] === 'asc' ? 'ASC' : 'DESC';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 12;
$offset = ($page - 1) * $per_page;

// Build query
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(name LIKE ? OR description LIKE ?)";
    $search_term = '%' . $search . '%';
    $params = array_merge($params, [$search_term, $search_term]);
}

if (!empty($status_filter)) {
    $where_conditions[] = "is_active = ?";
    $params[] = $status_filter === 'active' ? 1 : 0;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) FROM galleries $where_clause";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_galleries = $stmt->fetchColumn();

// Get galleries with image count
$sql = "SELECT g.*, COUNT(gi.id) as image_count 
        FROM galleries g 
        LEFT JOIN gallery_images gi ON g.id = gi.gallery_id 
        $where_clause 
        GROUP BY g.id 
        ORDER BY $sort_by $sort_order 
        LIMIT ? OFFSET ?";
$params[] = $per_page;
$params[] = $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$galleries = $stmt->fetchAll();

// Calculate pagination
$total_pages = ceil($total_galleries / $per_page);
?>

<div class="admin-content">
    <h1 class="page-title">Galleries</h1>
    
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($_GET['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($_GET['error']); ?>
        </div>
    <?php endif; ?>
    
    <!-- Action Buttons -->
    <div class="action-buttons">
        <a href="add.php" class="btn btn-green">Add New Gallery</a>
        <button type="button" id="delete-selected" class="btn btn-red" disabled>Delete Selected</button>
    </div>
    
    <!-- Filters -->
    <div class="filters-section">
        <form method="GET" class="filters-form">
            <div class="filter-group">
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search galleries..." class="search-input">
            </div>
            
            <div class="filter-group">
                <select name="status">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            
            <div class="filter-group">
                <select name="sort">
                    <option value="created_at" <?php echo $sort_by === 'created_at' ? 'selected' : ''; ?>>Date Created</option>
                    <option value="name" <?php echo $sort_by === 'name' ? 'selected' : ''; ?>>Name</option>
                    <option value="updated_at" <?php echo $sort_by === 'updated_at' ? 'selected' : ''; ?>>Last Updated</option>
                </select>
            </div>
            
            <div class="filter-group">
                <select name="order">
                    <option value="desc" <?php echo $sort_order === 'DESC' ? 'selected' : ''; ?>>Descending</option>
                    <option value="asc" <?php echo $sort_order === 'ASC' ? 'selected' : ''; ?>>Ascending</option>
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="index.php" class="btn btn-gray">Reset</a>
        </form>
    </div>
    
    <!-- Galleries Grid -->
    <div class="galleries-container">
        <?php if (!empty($galleries)): ?>
            <div class="galleries-grid">
                <?php foreach ($galleries as $gallery): ?>
                <div class="gallery-card">
                    <input type="checkbox" class="gallery-checkbox" value="<?php echo $gallery['id']; ?>">
                    
                    <div class="gallery-preview">
                        <?php
                        // Get first image as thumbnail
                        $thumb_stmt = $pdo->prepare("SELECT filename FROM gallery_images WHERE gallery_id = ? ORDER BY sort_order ASC LIMIT 1");
                        $thumb_stmt->execute([$gallery['id']]);
                        $thumbnail = $thumb_stmt->fetchColumn();
                        ?>
                        
                        <?php if ($thumbnail): ?>
                            <img src="../../uploads/galleries/<?php echo htmlspecialchars($thumbnail); ?>" alt="Gallery thumbnail">
                        <?php else: ?>
                            <div class="no-image">
                                <i class="icon-image"></i>
                                <span>No Images</span>
                            </div>
                        <?php endif; ?>
                        
                        <div class="gallery-overlay">
                            <div class="image-count">
                                <i class="icon-images"></i>
                                <?php echo $gallery['image_count']; ?> images
                            </div>
                            <div class="gallery-status <?php echo $gallery['is_active'] ? 'active' : 'inactive'; ?>">
                                <?php echo $gallery['is_active'] ? 'Active' : 'Inactive'; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="gallery-info">
                        <h3><?php echo htmlspecialchars($gallery['name']); ?></h3>
                        <?php if ($gallery['description']): ?>
                            <p class="gallery-description"><?php echo htmlspecialchars(substr($gallery['description'], 0, 100)) . (strlen($gallery['description']) > 100 ? '...' : ''); ?></p>
                        <?php endif; ?>
                        
                        <div class="gallery-meta">
                            <span class="created-date">Created: <?php echo date('M d, Y', strtotime($gallery['created_at'])); ?></span>
                        </div>
                    </div>
                    
                    <div class="gallery-actions">
                        <a href="edit.php?id=<?php echo $gallery['id']; ?>" class="btn btn-sm btn-blue">Edit</a>
                        <a href="manage.php?id=<?php echo $gallery['id']; ?>" class="btn btn-sm btn-green">Manage Images</a>
                        <a href="delete.php?id=<?php echo $gallery['id']; ?>" class="btn btn-sm btn-red" onclick="return confirm('Are you sure?')">Delete</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">📸</div>
                <h3>No Galleries Found</h3>
                <p>Create your first gallery to organize and display your images.</p>
                <a href="add.php" class="btn btn-green">Create Gallery</a>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination-container">
        <div class="pagination-info">
            Showing <?php echo $offset + 1; ?>-<?php echo min($offset + $per_page, $total_galleries); ?> of <?php echo $total_galleries; ?> galleries
        </div>
        
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" class="btn btn-sm">Previous</a>
            <?php endif; ?>
            
            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                <?php if ($i == $page): ?>
                    <span class="btn btn-sm btn-primary"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" class="btn btn-sm"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            
            <?php if ($page < $total_pages): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" class="btn btn-sm">Next</a>
            <?php endif; ?>
        </div>
        
        <div class="per-page-selector">
            <form method="GET" class="per-page-form">
                <?php foreach ($_GET as $key => $value): ?>
                    <?php if ($key !== 'per_page'): ?>
                        <input type="hidden" name="<?php echo $key; ?>" value="<?php echo $value; ?>">
                    <?php endif; ?>
                <?php endforeach; ?>
                <select name="per_page" onchange="this.form.submit()">
                    <option value="12" <?php echo $per_page == 12 ? 'selected' : ''; ?>>12 per page</option>
                    <option value="24" <?php echo $per_page == 24 ? 'selected' : ''; ?>>24 per page</option>
                    <option value="36" <?php echo $per_page == 36 ? 'selected' : ''; ?>>36 per page</option>
                    <option value="48" <?php echo $per_page == 48 ? 'selected' : ''; ?>>48 per page</option>
                </select>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.admin-content {
    padding: 20px;
    max-width: 1200px;
}

.page-title {
    font-size: 2rem;
    margin-bottom: 30px;
    color: #333;
    border-bottom: 2px solid #e0e0e0;
    padding-bottom: 10px;
}

.alert {
    padding: 12px 16px;
    margin-bottom: 20px;
    border-radius: 4px;
    border: 1px solid;
}

.alert-success {
    background-color: #eafaf1;
    color: #00b894;
    border-color: #00b894;
}

.alert-error {
    background-color: #ffeaea;
    color: #d63031;
    border-color: #d63031;
}

.action-buttons {
    display: flex;
    gap: 12px;
    margin-bottom: 30px;
}

.filters-section {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 30px;
}

.filters-form {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    align-items: end;
}

.filter-group {
    flex: 1;
    min-width: 150px;
}

.filter-group input,
.filter-group select {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.search-input {
    min-width: 250px;
}

.galleries-container {
    margin-bottom: 30px;
}

.galleries-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 25px;
}

.gallery-card {
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    overflow: hidden;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    position: relative;
}

.gallery-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
}

.gallery-checkbox {
    position: absolute;
    top: 10px;
    left: 10px;
    z-index: 10;
    transform: scale(1.2);
}

.gallery-preview {
    position: relative;
    height: 200px;
    overflow: hidden;
}

.gallery-preview img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.gallery-card:hover .gallery-preview img {
    transform: scale(1.05);
}

.no-image {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    height: 100%;
    background: #f8f9fa;
    color: #6c757d;
    font-size: 48px;
}

.no-image span {
    font-size: 14px;
    margin-top: 10px;
}

.gallery-overlay {
    position: absolute;
    top: 0;
    right: 0;
    padding: 10px;
    display: flex;
    flex-direction: column;
    gap: 5px;
    align-items: flex-end;
}

.image-count {
    background: rgba(0, 0, 0, 0.7);
    color: white;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 12px;
    display: flex;
    align-items: center;
    gap: 4px;
}

.gallery-status {
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
}

.gallery-status.active {
    background: #d4edda;
    color: #155724;
}

.gallery-status.inactive {
    background: #f8d7da;
    color: #721c24;
}

.gallery-info {
    padding: 20px;
}

.gallery-info h3 {
    margin: 0 0 10px 0;
    color: #333;
    font-size: 1.2rem;
}

.gallery-description {
    color: #666;
    font-size: 14px;
    line-height: 1.4;
    margin: 0 0 15px 0;
}

.gallery-meta {
    font-size: 12px;
    color: #888;
}

.gallery-actions {
    padding: 15px 20px;
    background: #f8f9fa;
    border-top: 1px solid #e0e0e0;
    display: flex;
    gap: 8px;
    justify-content: center;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #666;
}

.empty-icon {
    font-size: 4rem;
    margin-bottom: 20px;
}

.empty-state h3 {
    margin: 0 0 10px 0;
    color: #333;
}

.empty-state p {
    margin: 0 0 30px 0;
}

.pagination-container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.pagination {
    display: flex;
    gap: 5px;
}

.per-page-form select {
    padding: 6px 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.btn {
    padding: 8px 16px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    display: inline-block;
    transition: all 0.3s ease;
    text-align: center;
}

.btn-sm {
    padding: 6px 12px;
    font-size: 12px;
}

.btn-green {
    background-color: #00b894;
    color: white;
}

.btn-green:hover {
    background-color: #00a085;
}

.btn-blue {
    background-color: #007bff;
    color: white;
}

.btn-blue:hover {
    background-color: #0056b3;
}

.btn-red {
    background-color: #d63031;
    color: white;
}

.btn-red:hover {
    background-color: #b71c1c;
}

.btn-gray {
    background-color: #6c757d;
    color: white;
}

.btn-gray:hover {
    background-color: #5a6268;
}

.btn-primary {
    background-color: #007bff;
    color: white;
}

.btn-primary:hover {
    background-color: #0056b3;
}

.btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .admin-content {
        padding: 15px;
    }
    
    .galleries-grid {
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 20px;
    }
    
    .filters-form {
        flex-direction: column;
    }
    
    .filter-group {
        min-width: 100%;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .pagination-container {
        flex-direction: column;
        text-align: center;
    }
    
    .gallery-actions {
        flex-direction: column;
    }
}

@media (max-width: 480px) {
    .galleries-grid {
        grid-template-columns: 1fr;
    }
    
    .gallery-preview {
        height: 150px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Select all functionality
    const selectAllBtn = document.createElement('input');
    selectAllBtn.type = 'checkbox';
    selectAllBtn.id = 'select-all';
    selectAllBtn.style.marginRight = '10px';
    
    const actionButtons = document.querySelector('.action-buttons');
    const selectAllContainer = document.createElement('div');
    selectAllContainer.style.display = 'flex';
    selectAllContainer.style.alignItems = 'center';
    selectAllContainer.innerHTML = '<input type="checkbox" id="select-all" style="margin-right: 10px;"><label for="select-all">Select All</label>';
    actionButtons.appendChild(selectAllContainer);
    
    const selectAll = document.getElementById('select-all');
    const galleryCheckboxes = document.querySelectorAll('.gallery-checkbox');
    const deleteButton = document.getElementById('delete-selected');
    
    selectAll.addEventListener('change', function() {
        galleryCheckboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
        });
        updateDeleteButton();
    });
    
    galleryCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateDeleteButton);
    });
    
    function updateDeleteButton() {
        const selected = document.querySelectorAll('.gallery-checkbox:checked');
        deleteButton.disabled = selected.length === 0;
    }
    
    // Bulk delete functionality
    deleteButton.addEventListener('click', function() {
        const selected = Array.from(document.querySelectorAll('.gallery-checkbox:checked'))
            .map(cb => cb.value);
        
        if (selected.length > 0 && confirm(`Delete ${selected.length} gallery(ies)?`)) {
            // You would implement bulk delete here
            console.log('Delete galleries:', selected);
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>