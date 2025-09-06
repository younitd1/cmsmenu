// Admin JavaScript - Enhanced functionality for CMS Admin Panel

class AdminPanel {
    constructor() {
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.setupDropdowns();
        this.setupForms();
        this.setupTables();
        this.setupImagePreview();
        this.setupAutoSlug();
        this.setupRichTextEditor();
        this.initializeTooltips();
    }

    setupEventListeners() {
        // Mobile menu toggle
        const mobileToggle = document.getElementById('mobileMenuToggle');
        const sidebar = document.getElementById('adminSidebar');
        const overlay = document.getElementById('sidebarOverlay');

        if (mobileToggle) {
            mobileToggle.addEventListener('click', () => {
                sidebar.classList.toggle('show');
                overlay.classList.toggle('show');
            });
        }

        if (overlay) {
            overlay.addEventListener('click', () => {
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
            });
        }

        // User dropdown
        const userDropdownToggle = document.getElementById('userDropdownToggle');
        const userDropdown = document.getElementById('userDropdown');

        if (userDropdownToggle && userDropdown) {
            userDropdownToggle.addEventListener('click', (e) => {
                e.stopPropagation();
                userDropdownToggle.classList.toggle('active');
                userDropdown.classList.toggle('show');
            });

            // Close dropdown when clicking outside
            document.addEventListener('click', () => {
                userDropdownToggle.classList.remove('active');
                userDropdown.classList.remove('show');
            });
        }

        // Escape key to close modals/dropdowns
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                // Close dropdowns
                document.querySelectorAll('.dropdown.show').forEach(dropdown => {
                    dropdown.classList.remove('show');
                });
                
                // Close sidebar on mobile
                if (window.innerWidth <= 1024) {
                    sidebar?.classList.remove('show');
                    overlay?.classList.remove('show');
                }
            }
        });
    }

    setupDropdowns() {
        document.querySelectorAll('.dropdown-toggle').forEach(toggle => {
            toggle.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                
                const dropdown = toggle.nextElementSibling;
                if (dropdown && dropdown.classList.contains('dropdown-menu')) {
                    dropdown.classList.toggle('show');
                }
            });
        });
    }

    setupForms() {
        // Form validation
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', (e) => {
                if (!this.validateForm(form)) {
                    e.preventDefault();
                }
            });
        });

        // Auto-save for forms
        this.setupAutoSave();
        
        // File upload handling
        this.setupFileUploads();
        
        // Switch toggles
        this.setupSwitches();
    }

    validateForm(form) {
        let isValid = true;
        
        // Clear previous errors
        form.querySelectorAll('.form-error').forEach(error => {
            error.remove();
        });
        
        form.querySelectorAll('.is-invalid').forEach(field => {
            field.classList.remove('is-invalid');
        });

        // Required field validation
        form.querySelectorAll('[required]').forEach(field => {
            if (!field.value.trim()) {
                this.showFieldError(field, 'This field is required');
                isValid = false;
            }
        });

        // Email validation
        form.querySelectorAll('input[type="email"]').forEach(field => {
            if (field.value && !this.isValidEmail(field.value)) {
                this.showFieldError(field, 'Please enter a valid email address');
                isValid = false;
            }
        });

        // URL validation
        form.querySelectorAll('input[type="url"]').forEach(field => {
            if (field.value && !this.isValidURL(field.value)) {
                this.showFieldError(field, 'Please enter a valid URL');
                isValid = false;
            }
        });

        // Password confirmation
        const password = form.querySelector('input[name="password"]');
        const confirmPassword = form.querySelector('input[name="confirm_password"]');
        
        if (password && confirmPassword && password.value !== confirmPassword.value) {
            this.showFieldError(confirmPassword, 'Passwords do not match');
            isValid = false;
        }

        return isValid;
    }

    showFieldError(field, message) {
        field.classList.add('is-invalid');
        
        const error = document.createElement('div');
        error.className = 'form-error';
        error.textContent = message;
        
        field.parentNode.appendChild(error);
    }

    isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    isValidURL(url) {
        try {
            new URL(url);
            return true;
        } catch {
            return false;
        }
    }

    setupAutoSave() {
        let autoSaveTimeout;
        const autoSaveDelay = 5000; // 5 seconds

        document.querySelectorAll('form[data-autosave]').forEach(form => {
            const inputs = form.querySelectorAll('input, textarea, select');
            
            inputs.forEach(input => {
                input.addEventListener('input', () => {
                    clearTimeout(autoSaveTimeout);
                    autoSaveTimeout = setTimeout(() => {
                        this.autoSaveForm(form);
                    }, autoSaveDelay);
                });
            });
        });
    }

    autoSaveForm(form) {
        const formData = new FormData(form);
        formData.append('auto_save', '1');

        fetch(form.action || window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                this.showNotification('Changes auto-saved', 'success', 2000);
            }
        })
        .catch(error => {
            console.log('Auto-save failed:', error);
        });
    }

    setupFileUploads() {
        document.querySelectorAll('input[type="file"]').forEach(input => {
            input.addEventListener('change', (e) => {
                this.handleFileUpload(e.target);
            });
        });

        // Drag and drop for file uploads
        document.querySelectorAll('.file-drop-zone').forEach(zone => {
            zone.addEventListener('dragover', (e) => {
                e.preventDefault();
                zone.classList.add('dragover');
            });

            zone.addEventListener('dragleave', () => {
                zone.classList.remove('dragover');
            });

            zone.addEventListener('drop', (e) => {
                e.preventDefault();
                zone.classList.remove('dragover');
                
                const fileInput = zone.querySelector('input[type="file"]');
                if (fileInput) {
                    fileInput.files = e.dataTransfer.files;
                    this.handleFileUpload(fileInput);
                }
            });
        });
    }

    handleFileUpload(input) {
        const files = Array.from(input.files);
        const maxSize = input.dataset.maxSize || 5242880; // 5MB default
        const allowedTypes = (input.dataset.allowedTypes || 'jpg,jpeg,png,gif').split(',');

        files.forEach(file => {
            // Validate file size
            if (file.size > maxSize) {
                this.showNotification(`File "${file.name}" is too large. Maximum size is ${this.formatBytes(maxSize)}.`, 'error');
                return;
            }

            // Validate file type
            const fileExtension = file.name.split('.').pop().toLowerCase();
            if (!allowedTypes.includes(fileExtension)) {
                this.showNotification(`File type "${fileExtension}" is not allowed.`, 'error');
                return;
            }

            // Preview image files
            if (file.type.startsWith('image/')) {
                this.previewImage(file, input);
            }
        });
    }

    previewImage(file, input) {
        const reader = new FileReader();
        
        reader.onload = (e) => {
            let preview = input.parentNode.querySelector('.image-preview');
            
            if (!preview) {
                preview = document.createElement('div');
                preview.className = 'image-preview';
                input.parentNode.appendChild(preview);
            }
            
            preview.innerHTML = `
                <img src="${e.target.result}" alt="Preview" style="max-width: 200px; max-height: 200px; object-fit: cover; border-radius: 8px;">
                <button type="button" class="btn btn-sm btn-danger remove-image" onclick="this.parentNode.remove()">Remove</button>
            `;
        };
        
        reader.readAsDataURL(file);
    }

    setupSwitches() {
        document.querySelectorAll('.switch-toggle').forEach(toggle => {
            toggle.addEventListener('change', (e) => {
                const switchElement = e.target.closest('.switch');
                if (switchElement) {
                    switchElement.classList.toggle('active', e.target.checked);
                }

                // Handle AJAX updates for switches
                if (e.target.dataset.ajax) {
                    this.updateSwitchAjax(e.target);
                }
            });
        });
    }

    updateSwitchAjax(switchElement) {
        const url = switchElement.dataset.ajax;
        const data = {
            id: switchElement.dataset.id,
            field: switchElement.dataset.field || 'is_active',
            value: switchElement.checked ? 1 : 0,
            csrf_token: document.querySelector('meta[name="csrf-token"]')?.content
        };

        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                this.showNotification('Updated successfully', 'success', 2000);
            } else {
                // Revert switch if update failed
                switchElement.checked = !switchElement.checked;
                this.showNotification(result.message || 'Update failed', 'error');
            }
        })
        .catch(error => {
            console.error('Switch update error:', error);
            switchElement.checked = !switchElement.checked;
            this.showNotification('Update failed', 'error');
        });
    }

    setupTables() {
        // Sortable tables
        document.querySelectorAll('.sortable-table').forEach(table => {
            this.makeSortable(table);
        });

        // Bulk actions
        this.setupBulkActions();
        
        // Row selection
        this.setupRowSelection();
    }

    makeSortable(table) {
        const headers = table.querySelectorAll('th[data-sortable]');
        
        headers.forEach(header => {
            header.style.cursor = 'pointer';
            header.addEventListener('click', () => {
                this.sortTable(table, header);
            });
        });
    }

    sortTable(table, header) {
        const columnIndex = Array.from(header.parentNode.children).indexOf(header);
        const isAscending = header.dataset.sortDirection !== 'asc';
        const tbody = table.querySelector('tbody');
        const rows = Array.from(tbody.querySelectorAll('tr'));

        rows.sort((a, b) => {
            const aValue = a.cells[columnIndex].textContent.trim();
            const bValue = b.cells[columnIndex].textContent.trim();
            
            // Try to parse as numbers
            const aNumber = parseFloat(aValue);
            const bNumber = parseFloat(bValue);
            
            if (!isNaN(aNumber) && !isNaN(bNumber)) {
                return isAscending ? aNumber - bNumber : bNumber - aNumber;
            }
            
            // String comparison
            return isAscending ? 
                aValue.localeCompare(bValue) : 
                bValue.localeCompare(aValue);
        });

        // Update table
        rows.forEach(row => tbody.appendChild(row));
        
        // Update sort indicators
        table.querySelectorAll('th').forEach(th => {
            th.classList.remove('sort-asc', 'sort-desc');
        });
        
        header.classList.add(isAscending ? 'sort-asc' : 'sort-desc');
        header.dataset.sortDirection = isAscending ? 'asc' : 'desc';
    }

    setupBulkActions() {
        const bulkActionSelect = document.getElementById('bulkAction');
        const applyBulkButton = document.getElementById('applyBulk');
        
        if (bulkActionSelect && applyBulkButton) {
            applyBulkButton.addEventListener('click', () => {
                const action = bulkActionSelect.value;
                const selectedIds = this.getSelectedRowIds();
                
                if (!action) {
                    this.showNotification('Please select an action', 'warning');
                    return;
                }
                
                if (selectedIds.length === 0) {
                    this.showNotification('Please select at least one item', 'warning');
                    return;
                }
                
                if (confirm(`Are you sure you want to ${action} ${selectedIds.length} item(s)?`)) {
                    this.executeBulkAction(action, selectedIds);
                }
            });
        }
    }

    setupRowSelection() {
        const selectAllCheckbox = document.getElementById('selectAll');
        const rowCheckboxes = document.querySelectorAll('.row-select');

        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', (e) => {
                rowCheckboxes.forEach(checkbox => {
                    checkbox.checked = e.target.checked;
                });
                this.updateBulkActionButton();
            });
        }

        rowCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', () => {
                this.updateBulkActionButton();
                
                // Update select all checkbox
                if (selectAllCheckbox) {
                    const allSelected = Array.from(rowCheckboxes).every(cb => cb.checked);
                    const someSelected = Array.from(rowCheckboxes).some(cb => cb.checked);
                    
                    selectAllCheckbox.checked = allSelected;
                    selectAllCheckbox.indeterminate = someSelected && !allSelected;
                }
            });
        });
    }

    getSelectedRowIds() {
        const selectedCheckboxes = document.querySelectorAll('.row-select:checked');
        return Array.from(selectedCheckboxes).map(cb => cb.value);
    }

    updateBulkActionButton() {
        const selectedIds = this.getSelectedRowIds();
        const bulkActionContainer = document.querySelector('.bulk-actions');
        
        if (bulkActionContainer) {
            bulkActionContainer.style.display = selectedIds.length > 0 ? 'block' : 'none';
        }
    }

    executeBulkAction(action, ids) {
        this.showLoading();
        
        const formData = new FormData();
        formData.append('bulk_action', action);
        formData.append('selected_ids', JSON.stringify(ids));
        formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content);

        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            this.hideLoading();
            
            if (result.success) {
                this.showNotification(result.message || 'Action completed successfully', 'success');
                setTimeout(() => window.location.reload(), 1500);
            } else {
                this.showNotification(result.message || 'Action failed', 'error');
            }
        })
        .catch(error => {
            this.hideLoading();
            console.error('Bulk action error:', error);
            this.showNotification('Action failed', 'error');
        });
    }

    setupImagePreview() {
        document.querySelectorAll('input[type="file"][accept*="image"]').forEach(input => {
            input.addEventListener('change', (e) => {
                const file = e.target.files[0];
                if (file) {
                    this.previewImage(file, input);
                }
            });
        });
    }

    setupAutoSlug() {
        document.querySelectorAll('[data-slug-source]').forEach(input => {
            const targetSelector = input.dataset.slugSource;
            const targetField = document.querySelector(targetSelector);
            
            if (targetField) {
                input.addEventListener('input', () => {
                    if (!targetField.hasAttribute('data-manual-edit')) {
                        targetField.value = this.generateSlug(input.value);
                    }
                });
                
                // Mark as manually edited when user types in slug field
                targetField.addEventListener('input', () => {
                    targetField.setAttribute('data-manual-edit', 'true');
                });
            }
        });
    }

    generateSlug(text) {
        return text
            .toLowerCase()
            .trim()
            .replace(/[^\w\s-]/g, '') // Remove special characters
            .replace(/[\s_-]+/g, '-') // Replace spaces and underscores with hyphens
            .replace(/^-+|-+$/g, ''); // Remove leading/trailing hyphens
    }

    setupRichTextEditor() {
        // Simple rich text editor functionality
        document.querySelectorAll('.rich-text-editor').forEach(editor => {
            this.initRichTextEditor(editor);
        });
    }

    initRichTextEditor(editor) {
        // Create toolbar
        const toolbar = document.createElement('div');
        toolbar.className = 'rich-text-toolbar';
        toolbar.innerHTML = `
            <button type="button" data-command="bold" title="Bold"><b>B</b></button>
            <button type="button" data-command="italic" title="Italic"><i>I</i></button>
            <button type="button" data-command="underline" title="Underline"><u>U</u></button>
            <button type="button" data-command="createLink" title="Link">🔗</button>
            <button type="button" data-command="insertUnorderedList" title="Bullet List">• List</button>
            <button type="button" data-command="insertOrderedList" title="Numbered List">1. List</button>
        `;
        
        // Make editor contenteditable
        editor.contentEditable = true;
        editor.style.border = '2px solid var(--gray-300)';
        editor.style.borderRadius = '8px';
        editor.style.padding = '12px';
        editor.style.minHeight = '150px';
        
        // Insert toolbar before editor
        editor.parentNode.insertBefore(toolbar, editor);
        
        // Toolbar event handlers
        toolbar.addEventListener('click', (e) => {
            if (e.target.dataset.command) {
                e.preventDefault();
                const command = e.target.dataset.command;
                
                if (command === 'createLink') {
                    const url = prompt('Enter URL:');
                    if (url) {
                        document.execCommand(command, false, url);
                    }
                } else {
                    document.execCommand(command, false, null);
                }
                
                editor.focus();
            }
        });
    }

    initializeTooltips() {
        document.querySelectorAll('[data-tooltip]').forEach(element => {
            const tooltip = document.createElement('div');
            tooltip.className = 'tooltip';
            tooltip.textContent = element.dataset.tooltip;
            document.body.appendChild(tooltip);
            
            element.addEventListener('mouseenter', (e) => {
                const rect = e.target.getBoundingClientRect();
                tooltip.style.left = rect.left + (rect.width / 2) + 'px';
                tooltip.style.top = (rect.top - tooltip.offsetHeight - 5) + 'px';
                tooltip.classList.add('show');
            });
            
            element.addEventListener('mouseleave', () => {
                tooltip.classList.remove('show');
            });
        });
    }

    // Utility functions
    showNotification(message, type = 'info', duration = 5000) {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <span class="notification-message">${message}</span>
            <button type="button" class="notification-close">&times;</button>
        `;
        
        // Add to page
        let container = document.querySelector('.notifications-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'notifications-container';
            document.body.appendChild(container);
        }
        
        container.appendChild(notification);
        
        // Auto-remove
        setTimeout(() => {
            notification.remove();
        }, duration);
        
        // Manual close
        notification.querySelector('.notification-close').addEventListener('click', () => {
            notification.remove();
        });
    }

    showLoading() {
        const spinner = document.getElementById('loadingSpinner');
        if (spinner) {
            spinner.classList.add('show');
        }
    }

    hideLoading() {
        const spinner = document.getElementById('loadingSpinner');
        if (spinner) {
            spinner.classList.remove('show');
        }
    }

    formatBytes(bytes, decimals = 2) {
        if (bytes === 0) return '0 Bytes';
        
        const k = 1024;
        const dm = decimals < 0 ? 0 : decimals;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        
        return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
    }

    // Public API methods
    updateMetric(selector, value) {
        const element = document.querySelector(selector);
        if (element) {
            element.textContent = value.toLocaleString();
            
            // Add animation
            element.style.transform = 'scale(1.1)';
            setTimeout(() => {
                element.style.transform = 'scale(1)';
            }, 200);
        }
    }

    refreshContent(url, targetSelector) {
        fetch(url)
            .then(response => response.text())
            .then(html => {
                const target = document.querySelector(targetSelector);
                if (target) {
                    target.innerHTML = html;
                }
            })
            .catch(error => {
                console.error('Content refresh error:', error);
                this.showNotification('Failed to refresh content', 'error');
            });
    }

    confirmDelete(message = 'Are you sure you want to delete this item?') {
        return confirm(message);
    }
}

// Initialize admin panel when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.adminPanel = new AdminPanel();
});

// Global utility functions
window.showNotification = function(message, type, duration) {
    window.adminPanel.showNotification(message, type, duration);
};

window.showLoading = function() {
    window.adminPanel.showLoading();
};

window.hideLoading = function() {
    window.adminPanel.hideLoading();
};

window.confirmDelete = function(message) {
    return window.adminPanel.confirmDelete(message);
};

// Additional CSS for notifications and rich text editor
const additionalStyles = `
<style>
.notifications-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 10000;
    pointer-events: none;
}

.notification {
    background: white;
    border: 1px solid var(--gray-200);
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    padding: 16px 20px;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    min-width: 300px;
    pointer-events: auto;
    animation: slideIn 0.3s ease;
}

.notification-success {
    border-left: 4px solid var(--success-green);
}

.notification-error {
    border-left: 4px solid var(--danger-red);
}

.notification-warning {
    border-left: 4px solid var(--warning-orange);
}

.notification-info {
    border-left: 4px solid var(--primary-blue);
}

.notification-message {
    flex: 1;
    font-weight: 500;
}

.notification-close {
    background: none;
    border: none;
    font-size: 18px;
    cursor: pointer;
    color: var(--gray-500);
    padding: 0;
    margin-left: 12px;
}

.notification-close:hover {
    color: var(--gray-800);
}

@keyframes slideIn {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

.rich-text-toolbar {
    display: flex;
    gap: 4px;
    margin-bottom: 8px;
    padding: 8px;
    background: var(--gray-100);
    border: 2px solid var(--gray-300);
    border-bottom: none;
    border-radius: 8px 8px 0 0;
}

.rich-text-toolbar button {
    padding: 6px 10px;
    border: 1px solid var(--gray-300);
    background: white;
    border-radius: 4px;
    cursor: pointer;
    font-size: 12px;
    transition: var(--transition);
}

.rich-text-toolbar button:hover {
    background: var(--gray-100);
    border-color: var(--primary-blue);
}

.tooltip {
    position: absolute;
    background: var(--gray-900);
    color: white;
    padding: 6px 10px;
    border-radius: 4px;
    font-size: 12px;
    z-index: 1000;
    opacity: 0;
    visibility: hidden;
    transition: var(--transition);
    pointer-events: none;
    white-space: nowrap;
}

.tooltip.show {
    opacity: 1;
    visibility: visible;
}

.tooltip::after {
    content: '';
    position: absolute;
    top: 100%;
    left: 50%;
    margin-left: -5px;
    border-width: 5px;
    border-style: solid;
    border-color: var(--gray-900) transparent transparent transparent;
}

.image-preview {
    margin-top: 10px;
    padding: 10px;
    border: 2px dashed var(--gray-300);
    border-radius: 8px;
    text-align: center;
}

.image-preview img {
    display: block;
    margin: 0 auto 10px;
}

.file-drop-zone {
    border: 2px dashed var(--gray-300);
    border-radius: 8px;
    padding: 40px 20px;
    text-align: center;
    transition: var(--transition);
    cursor: pointer;
}

.file-drop-zone:hover,
.file-drop-zone.dragover {
    border-color: var(--primary-blue);
    background: var(--gray-50);
}

.bulk-actions {
    display: none;
    padding: 15px;
    background: var(--gray-50);
    border: 1px solid var(--gray-200);
    border-radius: 8px;
    margin-bottom: 20px;
}

.switch {
    position: relative;
    display: inline-block;
    width: 50px;
    height: 24px;
}

.switch-toggle {
    opacity: 0;
    width: 0;
    height: 0;
}

.switch-slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: var(--gray-300);
    transition: var(--transition);
    border-radius: 24px;
}

.switch-slider:before {
    position: absolute;
    content: "";
    height: 18px;
    width: 18px;
    left: 3px;
    bottom: 3px;
    background-color: white;
    transition: var(--transition);
    border-radius: 50%;
}

.switch-toggle:checked + .switch-slider {
    background-color: var(--success-green);
}

.switch-toggle:checked + .switch-slider:before {
    transform: translateX(26px);
}
</style>
`;

// Inject additional styles
document.head.insertAdjacentHTML('beforeend', additionalStyles);