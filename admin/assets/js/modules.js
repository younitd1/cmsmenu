/**
 * Module Management JavaScript
 * Handles module interactions, drag & drop, and AJAX operations
 */

document.addEventListener('DOMContentLoaded', function() {
    initializeModules();
});

function initializeModules() {
    // Initialize sortable functionality if available
    if (typeof Sortable !== 'undefined' && document.getElementById('modules-list')) {
        initializeSortable();
    }
    
    // Initialize module toggles
    initializeModuleToggles();
    
    // Initialize quick edit functionality
    initializeQuickEdit();
    
    // Initialize bulk actions
    initializeBulkActions();
    
    // Initialize search and filters
    initializeSearch();
}

/**
 * Initialize drag & drop sorting for modules
 */
function initializeSortable() {
    const modulesList = document.getElementById('modules-list');
    
    if (!modulesList) return;
    
    new Sortable(modulesList, {
        handle: '.drag-handle',
        animation: 150,
        ghostClass: 'sortable-ghost',
        chosenClass: 'sortable-chosen',
        dragClass: 'sortable-drag',
        onEnd: function(evt) {
            updateModuleOrder(evt);
        }
    });
}

/**
 * Update module order via AJAX
 */
async function updateModuleOrder(evt) {
    const modulesList = document.getElementById('modules-list');
    const moduleIds = Array.from(modulesList.children).map(row => {
        return parseInt(row.getAttribute('data-module-id'));
    });
    
    try {
        const response = await fetch('ajax/reorder.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                module_ids: moduleIds
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Module order updated successfully', 'success');
        } else {
            showNotification('Error updating module order: ' + result.message, 'error');
            // Revert the change
            evt.from.insertBefore(evt.item, evt.from.children[evt.oldIndex]);
        }
    } catch (error) {
        showNotification('Error updating module order', 'error');
        // Revert the change
        evt.from.insertBefore(evt.item, evt.from.children[evt.oldIndex]);
    }
}

/**
 * Initialize module on/off toggles
 */
function initializeModuleToggles() {
    const toggles = document.querySelectorAll('.module-toggle');
    
    toggles.forEach(toggle => {
        toggle.addEventListener('change', function() {
            const moduleId = this.getAttribute('data-module-id');
            const isActive = this.checked;
            
            updateModuleStatus(moduleId, isActive, this);
        });
    });
}

/**
 * Update module active status via AJAX
 */
async function updateModuleStatus(moduleId, isActive, toggleElement) {
    const originalState = !isActive; // Store original state for rollback
    
    try {
        const response = await fetch('ajax/toggle_status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                module_id: moduleId,
                is_active: isActive
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Update the status badge
            const statusBadge = document.querySelector(`[data-module-id="${moduleId}"] .status-badge`);
            if (statusBadge) {
                statusBadge.className = `status-badge ${isActive ? 'active' : 'inactive'}`;
                statusBadge.textContent = isActive ? 'Active' : 'Inactive';
            }
            
            showNotification(`Module ${isActive ? 'activated' : 'deactivated'} successfully`, 'success');
        } else {
            // Revert the toggle
            toggleElement.checked = originalState;
            showNotification('Error updating module status: ' + result.message, 'error');
        }
    } catch (error) {
        // Revert the toggle
        toggleElement.checked = originalState;
        showNotification('Error updating module status', 'error');
    }
}

/**
 * Initialize quick edit functionality
 */
function initializeQuickEdit() {
    const quickEditButtons = document.querySelectorAll('.quick-edit-btn');
    
    quickEditButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const moduleId = this.getAttribute('data-module-id');
            openQuickEditModal(moduleId);
        });
    });
}

/**
 * Open quick edit modal
 */
async function openQuickEditModal(moduleId) {
    try {
        const response = await fetch(`ajax/get_module.php?id=${moduleId}`);
        const module = await response.json();
        
        if (module.success) {
            showQuickEditModal(module.data);
        } else {
            showNotification('Error loading module data', 'error');
        }
    } catch (error) {
        showNotification('Error loading module data', 'error');
    }
}

/**
 * Show quick edit modal
 */
function showQuickEditModal(moduleData) {
    const modalHtml = `
        <div class="modal-overlay" id="quick-edit-modal">
            <div class="modal-container">
                <div class="modal-header">
                    <h3>Quick Edit Module</h3>
                    <button type="button" class="modal-close">&times;</button>
                </div>
                <div class="modal-body">
                    <form id="quick-edit-form">
                        <input type="hidden" name="module_id" value="${moduleData.id}">
                        
                        <div class="form-group">
                            <label for="module_name">Module Name</label>
                            <input type="text" id="module_name" name="name" value="${escapeHtml(moduleData.name)}" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="module_position">Position</label>
                            <select id="module_position" name="position">
                                <option value="header" ${moduleData.position === 'header' ? 'selected' : ''}>Header</option>
                                <option value="footer" ${moduleData.position === 'footer' ? 'selected' : ''}>Footer</option>
                                <option value="sidebar" ${moduleData.position === 'sidebar' ? 'selected' : ''}>Sidebar</option>
                                <option value="content" ${moduleData.position === 'content' ? 'selected' : ''}>Content</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="module_status">Status</label>
                            <select id="module_status" name="is_active">
                                <option value="1" ${moduleData.is_active ? 'selected' : ''}>Active</option>
                                <option value="0" ${!moduleData.is_active ? 'selected' : ''}>Inactive</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="module_description">Description</label>
                            <textarea id="module_description" name="description" rows="3">${escapeHtml(moduleData.description || '')}</textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-gray modal-cancel">Cancel</button>
                    <button type="button" class="btn btn-blue" onclick="saveQuickEdit()">Save Changes</button>
                </div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', modalHtml);
    
    // Add event listeners
    document.getElementById('quick-edit-modal').addEventListener('click', function(e) {
        if (e.target === this || e.target.classList.contains('modal-close') || e.target.classList.contains('modal-cancel')) {
            this.remove();
        }
    });
}

/**
 * Save quick edit changes
 */
async function saveQuickEdit() {
    const form = document.getElementById('quick-edit-form');
    const formData = new FormData(form);
    
    try {
        const response = await fetch('ajax/update_module.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Module updated successfully', 'success');
            document.getElementById('quick-edit-modal').remove();
            // Reload the page to show changes
            window.location.reload();
        } else {
            showNotification('Error updating module: ' + result.message, 'error');
        }
    } catch (error) {
        showNotification('Error updating module', 'error');
    }
}

/**
 * Initialize bulk actions
 */
function initializeBulkActions() {
    const selectAllCheckbox = document.getElementById('select-all');
    const moduleCheckboxes = document.querySelectorAll('.module-checkbox');
    const bulkActionSelect = document.getElementById('bulk-action');
    const applyBulkButton = document.getElementById('apply-bulk');
    
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            moduleCheckboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            updateBulkActionState();
        });
    }
    
    moduleCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateBulkActionState);
    });
    
    if (applyBulkButton) {
        applyBulkButton.addEventListener('click', function() {
            const selectedModules = getSelectedModules();
            const action = bulkActionSelect.value;
            
            if (selectedModules.length === 0) {
                showNotification('Please select at least one module', 'warning');
                return;
            }
            
            if (!action) {
                showNotification('Please select an action', 'warning');
                return;
            }
            
            applyBulkAction(action, selectedModules);
        });
    }
}

/**
 * Update bulk action button state
 */
function updateBulkActionState() {
    const selectedModules = getSelectedModules();
    const applyButton = document.getElementById('apply-bulk');
    const bulkActionSelect = document.getElementById('bulk-action');
    
    if (applyButton && bulkActionSelect) {
        const hasSelection = selectedModules.length > 0;
        applyButton.disabled = !hasSelection;
        bulkActionSelect.disabled = !hasSelection;
        
        // Update select all checkbox state
        const selectAllCheckbox = document.getElementById('select-all');
        const moduleCheckboxes = document.querySelectorAll('.module-checkbox');
        
        if (selectAllCheckbox && moduleCheckboxes.length > 0) {
            const checkedCount = selectedModules.length;
            const totalCount = moduleCheckboxes.length;
            
            selectAllCheckbox.checked = checkedCount === totalCount;
            selectAllCheckbox.indeterminate = checkedCount > 0 && checkedCount < totalCount;
        }
    }
}

/**
 * Get selected module IDs
 */
function getSelectedModules() {
    const checkboxes = document.querySelectorAll('.module-checkbox:checked');
    return Array.from(checkboxes).map(cb => parseInt(cb.value));
}

/**
 * Apply bulk action
 */
async function applyBulkAction(action, moduleIds) {
    if (!confirm(`Are you sure you want to ${action} ${moduleIds.length} module(s)?`)) {
        return;
    }
    
    try {
        const response = await fetch('ajax/bulk_action.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: action,
                module_ids: moduleIds
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification(`Bulk action completed successfully`, 'success');
            window.location.reload();
        } else {
            showNotification('Error performing bulk action: ' + result.message, 'error');
        }
    } catch (error) {
        showNotification('Error performing bulk action', 'error');
    }
}

/**
 * Initialize search and filter functionality
 */
function initializeSearch() {
    const searchInput = document.getElementById('search-modules');
    const filterType = document.getElementById('filter-type');
    const filterStatus = document.getElementById('filter-status');
    const filterPosition = document.getElementById('filter-position');
    
    if (searchInput) {
        let searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                filterModules();
            }, 300);
        });
    }
    
    [filterType, filterStatus, filterPosition].forEach(filter => {
        if (filter) {
            filter.addEventListener('change', filterModules);
        }
    });
}

/**
 * Filter modules based on search and filters
 */
function filterModules() {
    const searchTerm = document.getElementById('search-modules')?.value.toLowerCase() || '';
    const typeFilter = document.getElementById('filter-type')?.value || '';
    const statusFilter = document.getElementById('filter-status')?.value || '';
    const positionFilter = document.getElementById('filter-position')?.value || '';
    
    const moduleRows = document.querySelectorAll('.module-row');
    let visibleCount = 0;
    
    moduleRows.forEach(row => {
        const name = row.querySelector('.module-name')?.textContent.toLowerCase() || '';
        const description = row.querySelector('.module-description')?.textContent.toLowerCase() || '';
        const type = row.getAttribute('data-module-type') || '';
        const status = row.querySelector('.status-badge')?.textContent.toLowerCase() || '';
        const position = row.getAttribute('data-module-position') || '';
        
        const matchesSearch = !searchTerm || 
            name.includes(searchTerm) || 
            description.includes(searchTerm);
        
        const matchesType = !typeFilter || type === typeFilter;
        const matchesStatus = !statusFilter || 
            (statusFilter === 'active' && status.includes('active')) ||
            (statusFilter === 'inactive' && status.includes('inactive'));
        const matchesPosition = !positionFilter || position === positionFilter;
        
        const shouldShow = matchesSearch && matchesType && matchesStatus && matchesPosition;
        
        row.style.display = shouldShow ? '' : 'none';
        if (shouldShow) visibleCount++;
    });
    
    // Update results count
    const resultsCount = document.getElementById('results-count');
    if (resultsCount) {
        resultsCount.textContent = `${visibleCount} module(s) found`;
    }
    
    // Show no results message
    const noResults = document.getElementById('no-results');
    if (noResults) {
        noResults.style.display = visibleCount === 0 ? 'block' : 'none';
    }
}

/**
 * Preview module content
 */
function previewModule(moduleId) {
    // Implementation for module preview
    fetch(`ajax/preview_module.php?id=${moduleId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showPreviewModal(data.preview);
            } else {
                showNotification('Error loading preview', 'error');
            }
        })
        .catch(error => {
            showNotification('Error loading preview', 'error');
        });
}

/**
 * Show preview modal
 */
function showPreviewModal(previewHtml) {
    const modalHtml = `
        <div class="modal-overlay" id="preview-modal">
            <div class="modal-container modal-large">
                <div class="modal-header">
                    <h3>Module Preview</h3>
                    <button type="button" class="modal-close">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="preview-container">
                        ${previewHtml}
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-gray modal-close">Close</button>
                </div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', modalHtml);
    
    // Add event listeners
    document.getElementById('preview-modal').addEventListener('click', function(e) {
        if (e.target === this || e.target.classList.contains('modal-close')) {
            this.remove();
        }
    });
}

/**
 * Duplicate module
 */
async function duplicateModule(moduleId) {
    if (!confirm('Are you sure you want to duplicate this module?')) {
        return;
    }
    
    try {
        const response = await fetch('ajax/duplicate_module.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                module_id: moduleId
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Module duplicated successfully', 'success');
            window.location.reload();
        } else {
            showNotification('Error duplicating module: ' + result.message, 'error');
        }
    } catch (error) {
        showNotification('Error duplicating module', 'error');
    }
}

/**
 * Export module
 */
function exportModule(moduleId) {
    window.location.href = `ajax/export_module.php?id=${moduleId}`;
}

/**
 * Show notification
 */
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <span class="notification-message">${escapeHtml(message)}</span>
        <button type="button" class="notification-close">&times;</button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.classList.add('notification-fade-out');
            setTimeout(() => notification.remove(), 300);
        }
    }, 5000);
    
    // Manual close
    notification.querySelector('.notification-close').addEventListener('click', () => {
        notification.classList.add('notification-fade-out');
        setTimeout(() => notification.remove(), 300);
    });
}

/**
 * Escape HTML to prevent XSS
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

/**
 * Initialize module type specific functionality
 */
function initializeModuleTypes() {
    // Initialize image upload for image modules
    const imageUploads = document.querySelectorAll('.image-upload');
    imageUploads.forEach(upload => {
        upload.addEventListener('change', handleImageUpload);
    });
    
    // Initialize rich text editors for text modules
    if (typeof tinymce !== 'undefined') {
        tinymce.init({
            selector: '.rich-text-editor',
            height: 300,
            plugins: 'advlist autolink lists link image charmap print preview anchor',
            toolbar: 'undo redo | formatselect | bold italic backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | help',
            content_style: 'body { font-family:Helvetica,Arial,sans-serif; font-size:14px }'
        });
    }
}

/**
 * Handle image upload
 */
function handleImageUpload(event) {
    const file = event.target.files[0];
    if (!file) return;
    
    const formData = new FormData();
    formData.append('image', file);
    formData.append('type', 'module');
    
    fetch('ajax/upload_image.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update preview
            const preview = event.target.parentNode.querySelector('.image-preview');
            if (preview) {
                preview.src = data.url;
                preview.style.display = 'block';
            }
            
            // Update hidden input
            const hiddenInput = event.target.parentNode.querySelector('input[type="hidden"]');
            if (hiddenInput) {
                hiddenInput.value = data.filename;
            }
        } else {
            showNotification('Error uploading image: ' + data.message, 'error');
        }
    })
    .catch(error => {
        showNotification('Error uploading image', 'error');
    });
}

// Initialize module types when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    initializeModuleTypes();
});