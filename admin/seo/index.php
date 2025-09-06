<!-- URL Redirects Tab -->
            <div class="tab-content" id="redirects-tab">
                <h3>URL Redirects Manager</h3>
                <p>Manage 301 redirects to maintain SEO value when URLs change.</p>
                
                <div class="redirects-container">
                    <div class="redirects-header">
                        <button class="btn btn-green" onclick="showAddRedirectModal()">+ Add Redirect</button>
                        <button class="btn btn-gray" onclick="refreshRedirects()">Refresh List</button>
                        <button class="btn btn-light" onclick="importRedirects()">Import CSV</button>
                        <button class="btn btn-light" onclick="exportRedirects()">Export CSV</button>
                    </div>
                    
                    <div class="redirects-stats" id="redirects-stats">
                        <div class="stat-item">
                            <span class="stat-number" id="total-redirects">0</span>
                            <span class="stat-label">Total Redirects</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number" id="active-redirects">0</span>
                            <span class="stat-label">Active</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number" id="total-hits">0</span>
                            <span class="stat-label">Total Hits</span>
                        </div>
                    </div>
                    
                    <div class="redirects-table">
                        <table class="data-table" id="redirects-table">
                            <thead>
                                <tr>
                                    <th>From URL</th>
                                    <th>To URL</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Hits</th>
                                    <th>Last Access</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="redirects-list">
                                <tr class="loading-row">
                                    <td colspan="8" class="text-center">Loading redirects...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="pagination-container" id="redirects-pagination" style="display: none;">
                        <!-- Pagination will be inserted here -->
                    </div>
                </div>
                
                <div class="redirects-tips">
                    <h4>💡 Redirect Best Practices:</h4>
                    <ul>
                        <li><strong>Use 301 redirects</strong> for permanent URL changes to preserve SEO value</li>
                        <li><strong>Avoid redirect chains</strong> (A→B→C) - redirect directly from A to C</li>
                        <li><strong>Monitor performance</strong> regularly and remove unused redirects</li>
                        <li><strong>Update internal links</strong> instead of relying on redirects when possible</li>
                        <li><strong>Test redirects</strong> after implementation to ensure they work correctly</li>
                        <li><strong>Keep redirects simple</strong> - use relative URLs when redirecting within your site</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Redirect Modal -->
<div id="add-redirect-modal" class="modal-overlay" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Add URL Redirect</h3>
            <button class="modal-close" onclick="closeAddRedirectModal()">&times;</button>
        </div>
        <form id="add-redirect-form">
            <div class="modal-body">
                <div class="form-group">
                    <label for="from_url">From URL *</label>
                    <input type="text" id="from_url" name="from_url" placeholder="/old-page" required>
                    <small>Enter the old URL path (e.g., /old-page or /category/old-category)</small>
                </div>
                
                <div class="form-group">
                    <label for="to_url">To URL *</label>
                    <input type="text" id="to_url" name="to_url" placeholder="/new-page" required>
                    <small>Enter the new URL path or full URL (e.g., /new-page or https://external.com)</small>
                </div>
                
                <div class="form-group">
                    <label for="redirect_type">Redirect Type</label>
                    <select id="redirect_type" name="redirect_type">
                        <option value="301">301 - Permanent Redirect (Recommended)</option>
                        <option value="302">302 - Temporary Redirect</option>
                    </select>
                    <small>301 redirects transfer SEO value, 302 redirects are temporary</small>
                </div>
                
                <div class="url-preview" id="url-preview">
                    <h4>Preview:</h4>
                    <div class="redirect-flow">
                        <span class="from-url">https://yoursite.com/old-page</span>
                        <span class="redirect-arrow">→</span>
                        <span class="to-url">https://yoursite.com/new-page</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-green">Add Redirect</button>
                <button type="button" class="btn btn-gray" onclick="closeAddRedirectModal()">Cancel</button>
            </div>
        </form>
    </div>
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

.seo-container {
    display: flex;
    flex-direction: column;
    gap: 30px;
}

.seo-overview {
    background: #fff;
    padding: 25px;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.seo-overview h2 {
    margin: 0 0 20px 0;
    color: #333;
    font-size: 1.3rem;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.stat-card {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
    border-left: 4px solid #007bff;
}

.stat-icon {
    font-size: 2rem;
}

.stat-number {
    font-size: 2rem;
    font-weight: bold;
    color: #007bff;
}

.stat-label {
    font-size: 1rem;
    font-weight: 600;
    color: #333;
    margin: 5px 0;
}

.stat-detail {
    font-size: 0.85rem;
    color: #666;
}

.seo-tools {
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    overflow: hidden;
}

.tab-navigation {
    display: flex;
    background: #f8f9fa;
    border-bottom: 1px solid #e0e0e0;
    overflow-x: auto;
}

.tab-link {
    padding: 15px 20px;
    background: none;
    border: none;
    color: #666;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    white-space: nowrap;
    border-bottom: 3px solid transparent;
}

.tab-link:hover,
.tab-link.active {
    color: #007bff;
    background: #fff;
    border-bottom-color: #007bff;
}

.tab-content {
    display: none;
    padding: 30px;
}

.tab-content.active {
    display: block;
}

.tab-content h3 {
    margin: 0 0 10px 0;
    color: #333;
    font-size: 1.3rem;
}

.tab-content p {
    margin: 0 0 25px 0;
    color: #666;
    line-height: 1.6;
}

.sitemap-info {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin: 20px 0;
}

.info-row {
    margin-bottom: 15px;
}

.info-row:last-child {
    margin-bottom: 0;
}

.info-row ul {
    margin: 10px 0 0 20px;
}

.status-success {
    color: #00b894;
    font-weight: 600;
}

.status-warning {
    color: #f39c12;
    font-weight: 600;
}

.sitemap-tips,
.robots-tips,
.redirects-tips {
    background: #e8f4f8;
    padding: 20px;
    border-radius: 8px;
    border-left: 4px solid #17a2b8;
    margin-top: 25px;
}

.sitemap-tips h4,
.robots-tips h4,
.redirects-tips h4 {
    margin: 0 0 15px 0;
    color: #333;
}

.sitemap-tips ol,
.redirects-tips ul {
    margin: 0;
    padding-left: 20px;
}

.sitemap-tips a,
.robots-tips a {
    color: #007bff;
    text-decoration: none;
}

.sitemap-tips a:hover,
.robots-tips a:hover {
    text-decoration: underline;
}

.form-group {
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #555;
}

.form-group input,
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 2px solid #e0e0e0;
    border-radius: 4px;
    font-size: 14px;
    transition: border-color 0.3s ease;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    outline: none;
    border-color: #007bff;
}

.form-group small {
    display: block;
    margin-top: 5px;
    color: #666;
    font-size: 12px;
}

.code-textarea {
    font-family: 'Courier New', monospace;
    font-size: 13px;
    line-height: 1.4;
}

.code-examples {
    margin-top: 15px;
}

.code-example {
    margin-bottom: 10px;
    padding: 10px;
    background: #f8f9fa;
    border-radius: 4px;
}

.code-example code {
    background: #e9ecef;
    padding: 2px 6px;
    border-radius: 3px;
    font-family: monospace;
    font-size: 13px;
}

.bulk-meta-form {
    max-width: 800px;
}

.meta-section {
    margin-bottom: 40px;
    padding: 25px;
    background: #f8f9fa;
    border-radius: 8px;
    border-left: 4px solid #28a745;
}

.meta-section h4 {
    margin: 0 0 20px 0;
    color: #333;
}

.meta-preview {
    background: #fff;
    padding: 20px;
    border-radius: 8px;
    border: 1px solid #e0e0e0;
    margin: 25px 0;
}

.serp-preview {
    max-width: 600px;
    font-family: arial, sans-serif;
}

.serp-title {
    color: #1a0dab;
    font-size: 18px;
    line-height: 1.3;
    margin-bottom: 2px;
    cursor: pointer;
}

.serp-title:hover {
    text-decoration: underline;
}

.serp-url {
    color: #006621;
    font-size: 14px;
    margin-bottom: 2px;
}

.serp-description {
    color: #545454;
    font-size: 14px;
    line-height: 1.4;
}

.seo-checklist {
    max-width: 800px;
}

.checklist-item {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
    margin-bottom: 15px;
}

.check-status {
    font-size: 1.5rem;
    min-width: 30px;
}

.check-content strong {
    color: #333;
    font-size: 1.1rem;
}

.check-content p {
    margin: 5px 0 0 0;
    color: #666;
    font-size: 14px;
}

.seo-recommendations {
    background: #fff3cd;
    padding: 20px;
    border-radius: 8px;
    border-left: 4px solid #ffc107;
    margin-top: 25px;
}

.seo-recommendations h4 {
    margin: 0 0 15px 0;
    color: #333;
}

.seo-recommendations ul {
    margin: 0;
    padding-left: 20px;
}

.seo-recommendations li {
    margin-bottom: 8px;
    color: #666;
}

.redirects-container {
    max-width: 1100px;
}

.redirects-header {
    display: flex;
    gap: 12px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.redirects-stats {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
}

.redirects-stats .stat-item {
    text-align: center;
    flex: 1;
}

.redirects-stats .stat-number {
    display: block;
    font-size: 1.8rem;
    font-weight: bold;
    color: #007bff;
}

.redirects-stats .stat-label {
    display: block;
    font-size: 0.9rem;
    color: #666;
    margin-top: 5px;
}

.redirects-table {
    background: #fff;
    border-radius: 8px;
    overflow: hidden;
    border: 1px solid #e0e0e0;
    overflow-x: auto;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 800px;
}

.data-table th,
.data-table td {
    padding: 12px 15px;
    text-align: left;
    border-bottom: 1px solid #e0e0e0;
}

.data-table th {
    background-color: #f8f9fa;
    font-weight: 600;
    color: #555;
    font-size: 13px;
    text-transform: uppercase;
}

.data-table td {
    font-size: 14px;
}

.loading-row td,
.empty-row td {
    text-align: center;
    color: #666;
    font-style: italic;
    padding: 40px;
}

.status-badge {
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
}

.status-badge.active {
    background: #d4edda;
    color: #155724;
}

.status-badge.inactive {
    background: #f8d7da;
    color: #721c24;
}

.redirect-type {
    font-family: monospace;
    background: #e9ecef;
    padding: 2px 6px;
    border-radius: 3px;
    font-size: 12px;
}

.redirect-url {
    font-family: monospace;
    font-size: 13px;
    color: #333;
    word-break: break-all;
}

.btn {
    padding: 10px 20px;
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

.btn-large {
    padding: 15px 25px;
    font-size: 16px;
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
    transform: translateY(-1px);
}

.btn-blue {
    background-color: #007bff;
    color: white;
}

.btn-blue:hover {
    background-color: #0056b3;
    transform: translateY(-1px);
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

.btn-light {
    background-color: #f8f9fa;
    color: #333;
    border: 1px solid #dee2e6;
}

.btn-light:hover {
    background-color: #e9ecef;
}

.text-center {
    text-align: center;
}

/* Modal Styles */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.modal-content {
    background: white;
    border-radius: 8px;
    width: 90%;
    max-width: 600px;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 25px;
    border-bottom: 1px solid #e0e0e0;
}

.modal-header h3 {
    margin: 0;
    color: #333;
}

.modal-close {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: #666;
    line-height: 1;
}

.modal-close:hover {
    color: #333;
}

.modal-body {
    padding: 25px;
}

.modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 20px 25px;
    border-top: 1px solid #e0e0e0;
    background: #f8f9fa;
}

.url-preview {
    margin-top: 20px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 4px;
    border-left: 4px solid #007bff;
}

.url-preview h4 {
    margin: 0 0 10px 0;
    font-size: 14px;
    color: #333;
}

.redirect-flow {
    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.from-url,
.to-url {
    font-family: monospace;
    background: #fff;
    padding: 8px 12px;
    border-radius: 4px;
    border: 1px solid #dee2e6;
    font-size: 13px;
}

.redirect-arrow {
    font-size: 1.2rem;
    color: #007bff;
    font-weight: bold;
}

.pagination-container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    background: #f8f9fa;
    border-top: 1px solid #e0e0e0;
}

.pagination {
    display: flex;
    gap: 5px;
}

.pagination .btn {
    padding: 8px 12px;
    font-size: 13px;
}

.character-count {
    font-size: 12px;
    color: #666;
    margin-top: 5px;
    text-align: right;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .admin-content {
        padding: 15px;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .stat-card {
        flex-direction: column;
        text-align: center;
    }
    
    .tab-navigation {
        flex-wrap: wrap;
    }
    
    .tab-link {
        flex: 1;
        text-align: center;
        min-width: 120px;
    }
    
    .tab-content {
        padding: 20px;
    }
    
    .checklist-item {
        flex-direction: column;
        text-align: center;
    }
    
    .redirects-header {
        flex-direction: column;
    }
    
    .redirects-stats {
        flex-direction: column;
        gap: 10px;
    }
    
    .data-table {
        font-size: 12px;
        min-width: 600px;
    }
    
    .data-table th,
    .data-table td {
        padding: 8px 10px;
    }
    
    .modal-content {
        width: 95%;
        margin: 20px;
    }
    
    .modal-body,
    .modal-footer {
        padding: 15px;
    }
    
    .redirect-flow {
        flex-direction: column;
        align-items: stretch;
    }
    
    .redirect-arrow {
        text-align: center;
        transform: rotate(90deg);
    }
}

@media (max-width: 480px) {
    .admin-content {
        padding: 10px;
    }
    
    .page-title {
        font-size: 1.5rem;
    }
    
    .tab-content {
        padding: 15px;
    }
    
    .tab-navigation {
        display: block;
    }
    
    .tab-link {
        display: block;
        border-bottom: 1px solid #e0e0e0;
        border-right: none;
        min-width: auto;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Tab switching functionality
    const tabLinks = document.querySelectorAll('.tab-link');
    const tabContents = document.querySelectorAll('.tab-content');
    
    tabLinks.forEach(link => {
        link.addEventListener('click', function() {
            const targetTab = this.dataset.tab;
            
            // Remove active class from all tabs and contents
            tabLinks.forEach(l => l.classList.remove('active'));
            tabContents.forEach(c => c.classList.remove('active'));
            
            // Add active class to clicked tab and corresponding content
            this.classList.add('active');
            document.getElementById(targetTab + '-tab').classList.add('active');
            
            // Load redirects when redirects tab is activated
            if (targetTab === 'redirects') {
                loadRedirects();
            }
        });
    });
    
    // Meta template preview functionality
    const productTitleTemplate = document.getElementById('products_meta_template');
    const productDescTemplate = document.getElementById('products_meta_description_template');
    const serpPreview = document.getElementById('serp-preview');
    
    function updatePreview() {
        const title = productTitleTemplate.value.replace('{name}', 'Sample Product') || 'Sample Product - Buy Online | Your Store Name';
        const description = productDescTemplate.value.replace('{name}', 'Sample Product') || 'Shop Sample Product at competitive prices. High quality products with fast shipping and excellent customer service.';
        
        if (serpPreview) {
            serpPreview.querySelector('.serp-title').textContent = title;
            serpPreview.querySelector('.serp-description').textContent = description;
        }
    }
    
    if (productTitleTemplate) {
        productTitleTemplate.addEventListener('input', updatePreview);
    }
    if (productDescTemplate) {
        productDescTemplate.addEventListener('input', updatePreview);
    }
    
    // Character count for meta fields
    function addCharacterCount(element, maxLength) {
        const counter = document.createElement('div');
        counter.className = 'character-count';
        
        function updateCount() {
            const length = element.value.length;
            counter.textContent = `${length}/${maxLength} characters`;
            counter.style.color = length > maxLength ? '#d63031' : '#666';
        }
        
        element.addEventListener('input', updateCount);
        element.parentNode.appendChild(counter);
        updateCount();
    }
    
    // Add character counters to meta fields
    const metaTitleInputs = document.querySelectorAll('input[name$="_meta_template"]');
    const metaDescInputs = document.querySelectorAll('textarea[name$="_meta_description_template"]');
    
    metaTitleInputs.forEach(input => addCharacterCount(input, 60));
    metaDescInputs.forEach(input => addCharacterCount(input, 160));
    
    // Add redirect form handling
    const addRedirectForm = document.getElementById('add-redirect-form');
    if (addRedirectForm) {
        addRedirectForm.addEventListener('submit', handleAddRedirect);
        
        // URL preview updates
        const fromUrlInput = document.getElementById('from_url');
        const toUrlInput = document.getElementById('to_url');
        const urlPreview = document.getElementById('url-preview');
        
        function updateUrlPreview() {
            const fromUrl = fromUrlInput.value || '/old-page';
            const toUrl = toUrlInput.value || '/new-page';
            const baseUrl = window.location.origin;
            
            urlPreview.querySelector('.from-url').textContent = baseUrl + fromUrl;
            urlPreview.querySelector('.to-url').textContent = toUrl.startsWith('http') ? toUrl : baseUrl + toUrl;
        }
        
        fromUrlInput.addEventListener('input', updateUrlPreview);
        toUrlInput.addEventListener('input', updateUrlPreview);
    }
});

// Redirect management functions
let currentPage = 1;

function showAddRedirectModal() {
    document.getElementById('add-redirect-modal').style.display = 'flex';
    document.getElementById('from_url').focus();
}

function closeAddRedirectModal() {
    document.getElementById('add-redirect-modal').style.display = 'none';
    document.getElementById('add-redirect-form').reset();
}

function handleAddRedirect(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    formData.append('action', 'add_redirect');
    
    fetch('../ajax/seo.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeAddRedirectModal();
            loadRedirects();
            showNotification('Redirect added successfully!', 'success');
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        showNotification('Error adding redirect: ' + error.message, 'error');
    });
}

function loadRedirects(page = 1) {
    currentPage = page;
    const tbody = document.getElementById('redirects-list');
    tbody.innerHTML = '<tr class="loading-row"><td colspan="8" class="text-center">Loading redirects...</td></tr>';
    
    const formData = new FormData();
    formData.append('action', 'get_redirects');
    formData.append('page', page);
    
    fetch('../ajax/seo.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayRedirects(data.redirects);
            updateRedirectsStats(data.redirects);
            updatePagination(data.pagination);
        } else {
            tbody.innerHTML = '<tr class="empty-row"><td colspan="8" class="text-center">Error loading redirects</td></tr>';
        }
    })
    .catch(error => {
        tbody.innerHTML = '<tr class="empty-row"><td colspan="8" class="text-center">Network error loading redirects</td></tr>';
    });
}

function displayRedirects(redirects) {
    const tbody = document.getElementById('redirects-list');
    
    if (redirects.length === 0) {
        tbody.innerHTML = '<tr class="empty-row"><td colspan="8" class="text-center">No redirects found. <a href="#" onclick="showAddRedirectModal()">Add your first redirect</a>.</td></tr>';
        return;
    }
    
    tbody.innerHTML = '';
    
    redirects.forEach(redirect => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td><span class="redirect-url">${escapeHtml(redirect.from_url)}</span></td>
            <td><span class="redirect-url">${escapeHtml(redirect.to_url)}</span></td>
            <td><span class="redirect-type">${redirect.redirect_type}</span></td>
            <td>
                <span class="status-badge ${redirect.is_active ? 'active' : 'inactive'}">
                    ${redirect.is_active ? 'Active' : 'Inactive'}
                </span>
            </td>
            <td>${redirect.hit_count || 0}</td>
            <td>${redirect.last_accessed_formatted}</td>
            <td>${redirect.created_at_formatted}</td>
            <td>
                <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                    <button class="btn btn-sm ${redirect.is_active ? 'btn-gray' : 'btn-green'}" 
                            onclick="toggleRedirect(${redirect.id}, ${redirect.is_active ? 0 : 1})">
                        ${redirect.is_active ? 'Disable' : 'Enable'}
                    </button>
                    <button class="btn btn-sm btn-red" onclick="deleteRedirect(${redirect.id})">Delete</button>
                </div>
            </td>
        `;
        tbody.appendChild(row);
    });
}

function updateRedirectsStats(redirects) {
    const totalRedirects = redirects.length;
    const activeRedirects = redirects.filter(r => r.is_active).length;
    const totalHits = redirects.reduce((sum, r) => sum + (parseInt(r.hit_count) || 0), 0);
    
    document.getElementById('total-redirects').textContent = totalRedirects;
    document.getElementById('active-redirects').textContent = activeRedirects;
    document.getElementById('total-hits').textContent = totalHits;
}

function updatePagination(pagination) {
    const container = document.getElementById('redirects-pagination');
    
    if (pagination.total_pages <= 1) {
        container.style.display = 'none';
        return;
    }
    
    container.style.display = 'flex';
    
    let html = `
        <div>Showing page ${pagination.current_page} of ${pagination.total_pages} (${pagination.total} total)</div>
        <div class="pagination">
    `;
    
    if (pagination.current_page > 1) {
        html += `<button class="btn btn-sm" onclick="loadRedirects(${pagination.current_page - 1})">Previous</button>`;
    }
    
    for (let i = Math.max(1, pagination.current_page - 2); i <= Math.min(pagination.total_pages, pagination.current_page + 2); i++) {
        if (i === pagination.current_page) {
            html += `<button class="btn btn-sm btn-blue">${i}</button>`;
        } else {
            html += `<button class="btn btn-sm" onclick="loadRedirects(${i})">${i}</button>`;
        }
    }
    
    if (pagination.current_page < pagination.total_pages) {
        html += `<button class="btn btn-sm" onclick="loadRedirects(${pagination.current_page + 1})">Next</button>`;
    }
    
    html += '</div>';
    container.innerHTML = html;
}

function toggleRedirect(id, isActive) {
    const formData = new FormData();
    formData.append('action', 'toggle_redirect');
    formData.append('id', id);
    formData.append('is_active', isActive);
    
    fetch('../ajax/seo.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            loadRedirects(currentPage);
            showNotification(data.message, 'success');
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        showNotification('Error updating redirect: ' + error.message, 'error');
    });
}

function deleteRedirect(id) {
    if (!confirm('Are you sure you want to delete this redirect? This action cannot be undone.')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'delete_redirect');
    formData.append('id', id);
    
    fetch('../ajax/seo.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            loadRedirects(currentPage);
            showNotification('Redirect deleted successfully', 'success');
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        showNotification('Error deleting redirect: ' + error.message, 'error');
    });
}

function refreshRedirects() {
    loadRedirects(currentPage);
}

function importRedirects() {
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = '.csv';
    input.onchange = function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(event) {
                const csv = event.target.result;
                const lines = csv.split('\n');
                const redirects = [];
                
                // Skip header row
                for (let i = 1; i < lines.length; i++) {
                    const line = lines[i].trim();
                    if (line) {
                        const [fromUrl, toUrl, type] = line.split(',').map(s => s.trim().replace(/"/g, ''));
                        if (fromUrl && toUrl) {
                            redirects.push({
                                from_url: fromUrl,
                                to_url: toUrl,
                                redirect_type: type || '301'
                            });
                        }
                    }
                }
                
                if (redirects.length > 0 && confirm(`Import ${redirects.length} redirects?`)) {
                    // Here you would send the redirects to the server for bulk import
                    showNotification(`CSV import functionality would import ${redirects.length} redirects`, 'info');
                }
            };
            reader.readAsText(file);
        }
    };
    input.click();
}

function exportRedirects() {
    // Create CSV content
    let csv = 'From URL,To URL,Type,Status,Hits,Created\n';
    
    const rows = document.querySelectorAll('#redirects-list tr:not(.empty-row):not(.loading-row)');
    rows.forEach(row => {
        const cells = row.querySelectorAll('td');
        if (cells.length >= 7) {
            const fromUrl = cells[0].textContent.trim();
            const toUrl = cells[1].textContent.trim();
            const type = cells[2].textContent.trim();
            const status = cells[3].textContent.trim();
            const hits = cells[4].textContent.trim();
            const created = cells[6].textContent.trim();
            
            csv += `"${fromUrl}","${toUrl}","${type}","${status}","${hits}","${created}"\n`;
        }
    });
    
    // Download CSV
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'redirects_export_' + new Date().toISOString().split('T')[0] + '.csv';
    a.click();
    window.URL.revokeObjectURL(url);
}

function showNotification(message, type) {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `alert alert-${type === 'error' ? 'error' : 'success'}`;
    notification.style.position = 'fixed';
    notification.style.top = '20px';
    notification.style.right = '20px';
    notification.style.zIndex = '10000';
    notification.style.maxWidth = '400px';
    notification.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
    notification.textContent = message;
    
    // Add to page
    document.body.appendChild(notification);
    
    // Remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.parentNode.removeChild(notification);
        }
    }, 5000);
}

function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, function(m) { return map[m]; });
}

// Close modal on escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeAddRedirectModal();
    }
});

// Close modal on background click
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        closeAddRedirectModal();
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>        $sitemap .= "    <changefreq>weekly</changefreq>\n";
        $sitemap .= "    <priority>1.0</priority>\n";
        $sitemap .= "  </url>\n";
        
        // Add products
        $stmt = $pdo->query("SELECT id, name, slug, updated_at FROM products WHERE is_published = 1 ORDER BY updated_at DESC");
        while ($product = $stmt->fetch()) {
            $url = $base_url . '/product/' . ($product['slug'] ?: $product['id']);
            $lastmod = date('Y-m-d', strtotime($product['updated_at'] ?: $product['created_at']));
            
            $sitemap .= "  <url>\n";
            $sitemap .= "    <loc>" . htmlspecialchars($url) . "</loc>\n";
            $sitemap .= "    <lastmod>{$lastmod}</lastmod>\n";
            $sitemap .= "    <changefreq>monthly</changefreq>\n";
            $sitemap .= "    <priority>0.8</priority>\n";
            $sitemap .= "  </url>\n";
        }
        
        // Add categories
        $stmt = $pdo->query("SELECT id, name, slug, updated_at, created_at FROM categories WHERE is_published = 1 ORDER BY updated_at DESC");
        while ($category = $stmt->fetch()) {
            $url = $base_url . '/category/' . ($category['slug'] ?: $category['id']);
            $lastmod = date('Y-m-d', strtotime($category['updated_at'] ?: $category['created_at']));
            
            $sitemap .= "  <url>\n";
            $sitemap .= "    <loc>" . htmlspecialchars($url) . "</loc>\n";
            $sitemap .= "    <lastmod>{$lastmod}</lastmod>\n";
            $sitemap .= "    <changefreq>monthly</changefreq>\n";
            $sitemap .= "    <priority>0.7</priority>\n";
            $sitemap .= "  </url>\n";
        }
        
        // Add galleries
        $stmt = $pdo->query("SELECT id, name, slug, updated_at, created_at FROM galleries WHERE is_active = 1 ORDER BY updated_at DESC");
        while ($gallery = $stmt->fetch()) {
            $url = $base_url . '/gallery/' . ($gallery['slug'] ?: $gallery['id']);
            $lastmod = date('Y-m-d', strtotime($gallery['updated_at'] ?: $gallery['created_at']));
            
            $sitemap .= "  <url>\n";
            $sitemap .= "    <loc>" . htmlspecialchars($url) . "</loc>\n";
            $sitemap .= "    <lastmod>{$lastmod}</lastmod>\n";
            $sitemap .= "    <changefreq>monthly</changefreq>\n";
            $sitemap .= "    <priority>0.6</priority>\n";
            $sitemap .= "  </url>\n";
        }
        
        $sitemap .= '</urlset>';
        
        // Save sitemap
        if (file_put_contents('../../sitemap.xml', $sitemap)) {
            // Update sitemap last generated time
            $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('sitemap_last_generated', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $stmt->execute([date('Y-m-d H:i:s')]);
            
            return ['success' => true, 'message' => 'Sitemap generated successfully! Contains ' . (substr_count($sitemap, '<url>')) . ' URLs.'];
        } else {
            return ['success' => false, 'message' => 'Failed to write sitemap file. Check permissions.'];
        }
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Error generating sitemap: ' . $e->getMessage()];
    }
}

function getBaseURL() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $path = str_replace('/admin/seo/index.php', '', $_SERVER['REQUEST_URI']);
    return $protocol . '://' . $host . rtrim($path, '/');
}

function getDefaultRobots() {
    $base_url = getBaseURL();
    return "User-agent: *
Disallow: /admin/
Disallow: /includes/
Disallow: /cache/
Disallow: /logs/
Disallow: /uploads/
Allow: /uploads/products/
Allow: /uploads/galleries/

Sitemap: {$base_url}/sitemap.xml";
}

function getSEOStatistics($pdo) {
    $stats = [];
    
    // Products SEO stats
    $stmt = $pdo->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN meta_title IS NOT NULL AND meta_title != '' THEN 1 ELSE 0 END) as with_meta_title,
        SUM(CASE WHEN meta_description IS NOT NULL AND meta_description != '' THEN 1 ELSE 0 END) as with_meta_description,
        SUM(CASE WHEN is_published = 1 THEN 1 ELSE 0 END) as published
        FROM products");
    $stats['products'] = $stmt->fetch();
    
    // Categories SEO stats
    $stmt = $pdo->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN meta_title IS NOT NULL AND meta_title != '' THEN 1 ELSE 0 END) as with_meta_title,
        SUM(CASE WHEN meta_description IS NOT NULL AND meta_description != '' THEN 1 ELSE 0 END) as with_meta_description,
        SUM(CASE WHEN is_published = 1 THEN 1 ELSE 0 END) as published
        FROM categories");
    $stats['categories'] = $stmt->fetch();
    
    // Galleries SEO stats
    $stmt = $pdo->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active
        FROM galleries");
    $stats['galleries'] = $stmt->fetch();
    
    // Modules stats
    $stmt = $pdo->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active
        FROM modules");
    $stats['modules'] = $stmt->fetch();
    
    return $stats;
}
?>

<div class="admin-content">
    <h1 class="page-title">SEO Tools & Analytics</h1>
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    
    <div class="seo-container">
        <!-- SEO Overview Stats -->
        <div class="seo-overview">
            <h2>SEO Overview</h2>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">📄</div>
                    <div class="stat-info">
                        <div class="stat-number"><?php echo $seo_stats['products']['total']; ?></div>
                        <div class="stat-label">Total Products</div>
                        <div class="stat-detail">
                            <?php echo $seo_stats['products']['published']; ?> published • 
                            <?php echo $seo_stats['products']['with_meta_title']; ?> with meta titles
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">📂</div>
                    <div class="stat-info">
                        <div class="stat-number"><?php echo $seo_stats['categories']['total']; ?></div>
                        <div class="stat-label">Categories</div>
                        <div class="stat-detail">
                            <?php echo $seo_stats['categories']['published']; ?> published • 
                            <?php echo $seo_stats['categories']['with_meta_title']; ?> with meta titles
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">🖼️</div>
                    <div class="stat-info">
                        <div class="stat-number"><?php echo $seo_stats['galleries']['total']; ?></div>
                        <div class="stat-label">Galleries</div>
                        <div class="stat-detail">
                            <?php echo $seo_stats['galleries']['active']; ?> active galleries
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">🧩</div>
                    <div class="stat-info">
                        <div class="stat-number"><?php echo $seo_stats['modules']['total']; ?></div>
                        <div class="stat-label">Content Modules</div>
                        <div class="stat-detail">
                            <?php echo $seo_stats['modules']['active']; ?> active modules
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- SEO Tools Tabs -->
        <div class="seo-tools">
            <div class="tab-navigation">
                <button class="tab-link active" data-tab="sitemap">Sitemap Generator</button>
                <button class="tab-link" data-tab="robots">Robots.txt</button>
                <button class="tab-link" data-tab="meta">Meta Tags Bulk Update</button>
                <button class="tab-link" data-tab="analysis">SEO Analysis</button>
                <button class="tab-link" data-tab="redirects">URL Redirects</button>
            </div>
            
            <!-- Sitemap Generator Tab -->
            <div class="tab-content active" id="sitemap-tab">
                <h3>XML Sitemap Generator</h3>
                <p>Generate an XML sitemap for search engines to better crawl and index your website.</p>
                
                <div class="sitemap-info">
                    <div class="info-row">
                        <strong>Current Sitemap:</strong>
                        <?php if (file_exists('../../sitemap.xml')): ?>
                            <span class="status-success">
                                <a href="../../sitemap.xml" target="_blank">sitemap.xml</a> 
                                (Last updated: <?php echo date('M d, Y H:i', filemtime('../../sitemap.xml')); ?>)
                            </span>
                        <?php else: ?>
                            <span class="status-warning">No sitemap found</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="info-row">
                        <strong>Included URLs:</strong>
                        <ul>
                            <li>Homepage (Priority: 1.0)</li>
                            <li>Published Products (Priority: 0.8)</li>
                            <li>Published Categories (Priority: 0.7)</li>
                            <li>Active Galleries (Priority: 0.6)</li>
                        </ul>
                    </div>
                </div>
                
                <form method="POST">
                    <button type="submit" name="generate_sitemap" class="btn btn-green btn-large">
                        🗂️ Generate Sitemap
                    </button>
                </form>
                
                <div class="sitemap-tips">
                    <h4>📋 Next Steps:</h4>
                    <ol>
                        <li>Submit your sitemap to <a href="https://search.google.com/search-console" target="_blank">Google Search Console</a></li>
                        <li>Add sitemap URL to your <a href="#robots">robots.txt</a> file</li>
                        <li>Monitor indexing status in search console</li>
                        <li>Regenerate sitemap when you add new content</li>
                    </ol>
                </div>
            </div>
            
            <!-- Robots.txt Tab -->
            <div class="tab-content" id="robots-tab">
                <h3>Robots.txt Editor</h3>
                <p>Configure which parts of your website search engines should crawl or ignore.</p>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="robots_content">robots.txt Content</label>
                        <textarea id="robots_content" name="robots_content" rows="15" class="code-textarea"><?php echo htmlspecialchars($robots_content); ?></textarea>
                        <small>Configure crawling permissions for search engine bots</small>
                    </div>
                    
                    <button type="submit" name="update_robots" class="btn btn-blue">
                        🤖 Update robots.txt
                    </button>
                </form>
                
                <div class="robots-tips">
                    <h4>💡 Common Robots.txt Directives:</h4>
                    <div class="code-examples">
                        <div class="code-example">
                            <strong>Block admin area:</strong>
                            <code>Disallow: /admin/</code>
                        </div>
                        <div class="code-example">
                            <strong>Allow specific files:</strong>
                            <code>Allow: /uploads/images/</code>
                        </div>
                        <div class="code-example">
                            <strong>Set crawl delay:</strong>
                            <code>Crawl-delay: 1</code>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Meta Tags Bulk Update Tab -->
            <div class="tab-content" id="meta-tab">
                <h3>Bulk Meta Tags Update</h3>
                <p>Automatically generate meta titles and descriptions for items that don't have them.</p>
                
                <form method="POST" class="bulk-meta-form">
                    <div class="meta-section">
                        <h4>Products Meta Templates</h4>
                        <div class="form-group">
                            <label for="products_meta_template">Meta Title Template</label>
                            <input type="text" id="products_meta_template" name="products_meta_template" placeholder="{name} - Buy Online | Your Store Name">
                            <small>Use {name} as placeholder for product name</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="products_meta_description_template">Meta Description Template</label>
                            <textarea id="products_meta_description_template" name="products_meta_description_template" rows="2" placeholder="Shop {name} at competitive prices. High quality products with fast shipping and excellent customer service."></textarea>
                            <small>Use {name} as placeholder. Keep under 160 characters.</small>
                        </div>
                    </div>
                    
                    <div class="meta-section">
                        <h4>Categories Meta Templates</h4>
                        <div class="form-group">
                            <label for="categories_meta_template">Meta Title Template</label>
                            <input type="text" id="categories_meta_template" name="categories_meta_template" placeholder="{name} Products - Shop Online | Your Store">
                        </div>
                        
                        <div class="form-group">
                            <label for="categories_meta_description_template">Meta Description Template</label>
                            <textarea id="categories_meta_description_template" name="categories_meta_description_template" rows="2" placeholder="Browse our {name} collection. Premium quality products at great prices with free shipping on orders over $50."></textarea>
                        </div>
                    </div>
                    
                    <div class="meta-preview">
                        <h4>Preview</h4>
                        <div class="serp-preview" id="serp-preview">
                            <div class="serp-title">Sample Product - Buy Online | Your Store Name</div>
                            <div class="serp-url">yoursite.com › product › sample-product</div>
                            <div class="serp-description">Shop Sample Product at competitive prices. High quality products with fast shipping and excellent customer service.</div>
                        </div>
                    </div>
                    
                    <button type="submit" name="bulk_update_meta" class="btn btn-green btn-large">
                        🏷️ Update Meta Tags
                    </button>
                </form>
            </div>
            
            <!-- SEO Analysis Tab -->
            <div class="tab-content" id="analysis-tab">
                <h3>SEO Analysis</h3>
                <p>Analyze your content for SEO optimization opportunities.</p>
                
                <div class="seo-checklist">
                    <h4>SEO Health Check</h4>
                    
                    <div class="checklist-item">
                        <div class="check-status <?php echo file_exists('../../sitemap.xml') ? 'success' : 'warning'; ?>">
                            <?php echo file_exists('../../sitemap.xml') ? '✅' : '⚠️'; ?>
                        </div>
                        <div class="check-content">
                            <strong>XML Sitemap</strong>
                            <p><?php echo file_exists('../../sitemap.xml') ? 'Sitemap exists and is accessible' : 'No sitemap found - generate one in the Sitemap tab'; ?></p>
                        </div>
                    </div>
                    
                    <div class="checklist-item">
                        <div class="check-status <?php echo file_exists('../../robots.txt') ? 'success' : 'warning'; ?>">
                            <?php echo file_exists('../../robots.txt') ? '✅' : '⚠️'; ?>
                        </div>
                        <div class="check-content">
                            <strong>Robots.txt</strong>
                            <p><?php echo file_exists('../../robots.txt') ? 'Robots.txt file exists' : 'No robots.txt found - create one in the Robots tab'; ?></p>
                        </div>
                    </div>
                    
                    <div class="checklist-item">
                        <div class="check-status <?php echo ($seo_stats['products']['with_meta_title'] / max($seo_stats['products']['total'], 1) > 0.8) ? 'success' : 'warning'; ?>">
                            <?php echo ($seo_stats['products']['with_meta_title'] / max($seo_stats['products']['total'], 1) > 0.8) ? '✅' : '⚠️'; ?>
                        </div>
                        <div class="check-content">
                            <strong>Product Meta Tags</strong>
                            <p><?php echo round(($seo_stats['products']['with_meta_title'] / max($seo_stats['products']['total'], 1)) * 100); ?>% of products have meta titles</p>
                        </div>
                    </div>
                    
                    <div class="checklist-item">
                        <div class="check-status <?php echo ($seo_stats['categories']['with_meta_title'] / max($seo_stats['categories']['total'], 1) > 0.8) ? 'success' : 'warning'; ?>">
                            <?php echo ($seo_stats['categories']['with_meta_title'] / max($seo_stats['categories']['total'], 1) > 0.8) ? '✅' : '⚠️'; ?>
                        </div>
                        <div class="check-content">
                            <strong>Category Meta Tags</strong>
                            <p><?php echo round(($seo_stats['categories']['with_meta_title'] / max($seo_stats['categories']['total'], 1)) * 100); ?>% of categories have meta titles</p>
                        </div>
                    </div>
                </div>
                
                <div class="seo-recommendations">
                    <h4>🎯 SEO Recommendations</h4>
                    <ul>
                        <?php if ($seo_stats['products']['with_meta_title'] < $seo_stats['products']['total']): ?>
                        <li>Add meta titles to <?php echo $seo_stats['products']['total'] - $seo_stats['products']['with_meta_title']; ?> products</li>
                        <?php endif; ?>
                        
                        <?php if ($seo_stats['categories']['with_meta_title'] < $seo_stats['categories']['total']): ?>
                        <li>Add meta titles to <?php echo $seo_stats['categories']['total'] - $seo_stats['categories']['with_meta_title']; ?> categories</li>
                        <?php endif; ?>
                        
                        <li>Optimize image alt texts for better accessibility and SEO</li>
                        <li>Create internal links between related content</li>
                        <li>Monitor page loading speed and Core Web Vitals</li>
                        <li>Set up Google Analytics and Search Console</li>
                    </ul>
                </div>
            </div>
            
            <!-- URL Redirects Tab -->
            <div class="tab-content" id="redirects-tab">
                <h3>URL Redirects Manager</h3>
                <p>Manage 301 redirects to maintain SEO value when URLs change.</p>
                
                <div class="redirects-container">
                    <div class="redirects-header">
                        <button class="btn btn-green" onclick="addRedirect()">+ Add Redirect</button>
                        <button class="btn btn-gray" onclick="importRedirects()">Import CSV</button>
                    </div>
                    
                    <div class="redirects-table">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>From URL</th>
                                    <th>To URL</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="redirects-list">
                                <tr class="empty-row">
                                    <td colspan="6">No redirects configured. Add your first redirect above.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="redirects-tips">
                    <h4>💡 Redirect Best Practices:</h4>
                    <ul>
                        <li>Use 301 redirects for permanent URL changes</li>
                        <li>Avoid redirect chains (A→B→C), redirect directly</li>
                        <li>Monitor redirect performance and remove unused ones</li>
                        <li>Update internal links instead of relying on redirects</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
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

.seo-container {
    display: flex;
    flex-direction: column;
    gap: 30px;
}

.seo-overview {
    background: #fff;
    padding: 25px;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.seo-overview h2 {
    margin: 0 0 20px 0;
    color: #333;
    font-size: 1.3rem;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.stat-card {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
    border-left: 4px solid #007bff;
}

.stat-icon {
    font-size: 2rem;
}

.stat-number {
    font-size: 2rem;
    font-weight: bold;
    color: #007bff;
}

.stat-label {
    font-size: 1rem;
    font-weight: 600;
    color: #333;
    margin: 5px 0;
}

.stat-detail {
    font-size: 0.85rem;
    color: #666;
}

.seo-tools {
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    overflow: hidden;
}

.tab-navigation {
    display: flex;
    background: #f8f9fa;
    border-bottom: 1px solid #e0e0e0;
    overflow-x: auto;
}

.tab-link {
    padding: 15px 20px;
    background: none;
    border: none;
    color: #666;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    white-space: nowrap;
    border-bottom: 3px solid transparent;
}

.tab-link:hover,
.tab-link.active {
    color: #007bff;
    background: #fff;
    border-bottom-color: #007bff;
}

.tab-content {
    display: none;
    padding: 30px;
}

.tab-content.active {
    display: block;
}

.tab-content h3 {
    margin: 0 0 10px 0;
    color: #333;
    font-size: 1.3rem;
}

.tab-content p {
    margin: 0 0 25px 0;
    color: #666;
    line-height: 1.6;
}

.sitemap-info {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin: 20px 0;
}

.info-row {
    margin-bottom: 15px;
}

.info-row:last-child {
    margin-bottom: 0;
}

.info-row ul {
    margin: 10px 0 0 20px;
}

.status-success {
    color: #00b894;
    font-weight: 600;
}

.status-warning {
    color: #f39c12;
    font-weight: 600;
}

.sitemap-tips,
.robots-tips,
.redirects-tips {
    background: #e8f4f8;
    padding: 20px;
    border-radius: 8px;
    border-left: 4px solid #17a2b8;
    margin-top: 25px;
}

.sitemap-tips h4,
.robots-tips h4,
.redirects-tips h4 {
    margin: 0 0 15px 0;
    color: #333;
}

.sitemap-tips ol,
.redirects-tips ul {
    margin: 0;
    padding-left: 20px;
}

.sitemap-tips a,
.robots-tips a {
    color: #007bff;
    text-decoration: none;
}

.sitemap-tips a:hover,
.robots-tips a:hover {
    text-decoration: underline;
}

.form-group {
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #555;
}

.form-group input,
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 2px solid #e0e0e0;
    border-radius: 4px;
    font-size: 14px;
    transition: border-color 0.3s ease;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    outline: none;
    border-color: #007bff;
}

.form-group small {
    display: block;
    margin-top: 5px;
    color: #666;
    font-size: 12px;
}

.code-textarea {
    font-family: 'Courier New', monospace;
    font-size: 13px;
    line-height: 1.4;
}

.code-examples {
    margin-top: 15px;
}

.code-example {
    margin-bottom: 10px;
    padding: 10px;
    background: #f8f9fa;
    border-radius: 4px;
}

.code-example code {
    background: #e9ecef;
    padding: 2px 6px;
    border-radius: 3px;
    font-family: monospace;
    font-size: 13px;
}

.bulk-meta-form {
    max-width: 800px;
}

.meta-section {
    margin-bottom: 40px;
    padding: 25px;
    background: #f8f9fa;
    border-radius: 8px;
    border-left: 4px solid #28a745;
}

.meta-section h4 {
    margin: 0 0 20px 0;
    color: #333;
}

.meta-preview {
    background: #fff;
    padding: 20px;
    border-radius: 8px;
    border: 1px solid #e0e0e0;
    margin: 25px 0;
}

.serp-preview {
    max-width: 600px;
    font-family: arial, sans-serif;
}

.serp-title {
    color: #1a0dab;
    font-size: 18px;
    line-height: 1.3;
    margin-bottom: 2px;
    cursor: pointer;
}

.serp-title:hover {
    text-decoration: underline;
}

.serp-url {
    color: #006621;
    font-size: 14px;
    margin-bottom: 2px;
}

.serp-description {
    color: #545454;
    font-size: 14px;
    line-height: 1.4;
}

.seo-checklist {
    max-width: 800px;
}

.checklist-item {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
    margin-bottom: 15px;
}

.check-status {
    font-size: 1.5rem;
    min-width: 30px;
}

.check-content strong {
    color: #333;
    font-size: 1.1rem;
}

.check-content p {
    margin: 5px 0 0 0;
    color: #666;
    font-size: 14px;
}

.seo-recommendations {
    background: #fff3cd;
    padding: 20px;
    border-radius: 8px;
    border-left: 4px solid #ffc107;
    margin-top: 25px;
}

.seo-recommendations h4 {
    margin: 0 0 15px 0;
    color: #333;
}

.seo-recommendations ul {
    margin: 0;
    padding-left: 20px;
}

.seo-recommendations li {
    margin-bottom: 8px;
    color: #666;
}

.redirects-container {
    max-width: 1000px;
}

.redirects-header {
    display: flex;
    gap: 12px;
    margin-bottom: 20px;
}

.redirects-table {
    background: #fff;
    border-radius: 8px;
    overflow: hidden;
    border: 1px solid #e0e0e0;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
}

.data-table th,
.data-table td {
    padding: 12px 15px;
    text-align: left;
    border-bottom: 1px solid #e0e0e0;
}

.data-table th {
    background-color: #f8f9fa;
    font-weight: 600;
    color: #555;
}

.empty-row td {
    text-align: center;
    color: #666;
    font-style: italic;
    padding: 40px;
}

.btn {
    padding: 10px 20px;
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

.btn-large {
    padding: 15px 25px;
    font-size: 16px;
}

.btn-green {
    background-color: #00b894;
    color: white;
}

.btn-green:hover {
    background-color: #00a085;
    transform: translateY(-1px);
}

.btn-blue {
    background-color: #007bff;
    color: white;
}

.btn-blue:hover {
    background-color: #0056b3;
    transform: translateY(-1px);
}

.btn-gray {
    background-color: #6c757d;
    color: white;
}

.btn-gray:hover {
    background-color: #5a6268;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .admin-content {
        padding: 15px;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .stat-card {
        flex-direction: column;
        text-align: center;
    }
    
    .tab-navigation {
        flex-direction: column;
    }
    
    .tab-link {
        text-align: center;
        border-bottom: 1px solid #e0e0e0;
        border-right: none;
    }
    
    .tab-content {
        padding: 20px;
    }
    
    .checklist-item {
        flex-direction: column;
        text-align: center;
    }
    
    .redirects-header {
        flex-direction: column;
    }
    
    .data-table {
        font-size: 12px;
    }
    
    .data-table th,
    .data-table td {
        padding: 8px 10px;
    }
}

@media (max-width: 480px) {
    .admin-content {
        padding: 10px;
    }
    
    .page-title {
        font-size: 1.5rem;
    }
    
    .tab-content {
        padding: 15px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Tab switching functionality
    const tabLinks = document.querySelectorAll('.tab-link');
    const tabContents = document.querySelectorAll('.tab-content');
    
    tabLinks.forEach(link => {
        link.addEventListener('click', function() {
            const targetTab = this.dataset.tab;
            
            // Remove active class from all tabs and contents
            tabLinks.forEach(l => l.classList.remove('active'));
            tabContents.forEach(c => c.classList.remove('active'));
            
            // Add active class to clicked tab and corresponding content
            this.classList.add('active');
            document.getElementById(targetTab + '-tab').classList.add('active');
        });
    });
    
    // Meta template preview functionality
    const productTitleTemplate = document.getElementById('products_meta_template');
    const productDescTemplate = document.getElementById('products_meta_description_template');
    const serpPreview = document.getElementById('serp-preview');
    
    function updatePreview() {
        const title = productTitleTemplate.value.replace('{name}', 'Sample Product') || 'Sample Product - Buy Online | Your Store Name';
        const description = productDescTemplate.value.replace('{name}', 'Sample Product') || 'Shop Sample Product at competitive prices. High quality products with fast shipping and excellent customer service.';
        
        if (serpPreview) {
            serpPreview.querySelector('.serp-title').textContent = title;
            serpPreview.querySelector('.serp-description').textContent = description;
        }
    }
    
    if (productTitleTemplate) {
        productTitleTemplate.addEventListener('input', updatePreview);
    }
    if (productDescTemplate) {
        productDescTemplate.addEventListener('input', updatePreview);
    }
    
    // Character count for meta fields
    function addCharacterCount(element, maxLength) {
        const counter = document.createElement('div');
        counter.className = 'character-count';
        counter.style.fontSize = '12px';
        counter.style.color = '#666';
        counter.style.marginTop = '5px';
        counter.style.textAlign = 'right';
        
        function updateCount() {
            const length = element.value.length;
            counter.textContent = `${length}/${maxLength} characters`;
            counter.style.color = length > maxLength ? '#d63031' : '#666';
        }
        
        element.addEventListener('input', updateCount);
        element.parentNode.appendChild(counter);
        updateCount();
    }
    
    // Add character counters to meta fields
    const metaTitleInputs = document.querySelectorAll('input[name$="_meta_template"]');
    const metaDescInputs = document.querySelectorAll('textarea[name$="_meta_description_template"]');
    
    metaTitleInputs.forEach(input => addCharacterCount(input, 60));
    metaDescInputs.forEach(input => addCharacterCount(input, 160));
});

// Redirect management functions
function addRedirect() {
    const modal = document.createElement('div');
    modal.className = 'modal-overlay';
    modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add URL Redirect</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="redirect-form">
                    <div class="form-group">
                        <label for="from_url">From URL</label>
                        <input type="text" id="from_url" name="from_url" placeholder="/old-page" required>
                        <small>Enter the old URL path (e.g., /old-page)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="to_url">To URL</label>
                        <input type="text" id="to_url" name="to_url" placeholder="/new-page" required>
                        <small>Enter the new URL path or full URL</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="redirect_type">Redirect Type</label>
                        <select id="redirect_type" name="redirect_type">
                            <option value="301">301 - Permanent</option>
                            <option value="302">302 - Temporary</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-green" onclick="saveRedirect()">Save Redirect</button>
                <button type="button" class="btn btn-gray" onclick="closeModal()">Cancel</button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
}

function saveRedirect() {
    const form = document.getElementById('redirect-form');
    const formData = new FormData(form);
    
    // In a real implementation, you would send this data to the server
    console.log('Saving redirect:', Object.fromEntries(formData));
    
    // Add to table (demo)
    const tbody = document.querySelector('#redirects-list');
    const emptyRow = tbody.querySelector('.empty-row');
    
    if (emptyRow) {
        emptyRow.remove();
    }
    
    const newRow = document.createElement('tr');
    newRow.innerHTML = `
        <td>${formData.get('from_url')}</td>
        <td>${formData.get('to_url')}</td>
        <td>${formData.get('redirect_type')}</td>
        <td><span class="status-badge active">Active</span></td>
        <td>${new Date().toLocaleDateString()}</td>
        <td>
            <button class="btn btn-sm btn-red" onclick="deleteRedirect(this)">Delete</button>
        </td>
    `;
    
    tbody.appendChild(newRow);
    closeModal();
}

function deleteRedirect(button) {
    if (confirm('Delete this redirect?')) {
        button.closest('tr').remove();
        
        // Check if table is empty
        const tbody = document.querySelector('#redirects-list');
        if (tbody.children.length === 0) {
            tbody.innerHTML = '<tr class="empty-row"><td colspan="6">No redirects configured. Add your first redirect above.</td></tr>';
        }
    }
}

function importRedirects() {
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = '.csv';
    input.onchange = function(e) {
        const file = e.target.files[0];
        if (file) {
            // In a real implementation, you would parse the CSV and import redirects
            alert('CSV import functionality would be implemented here');
        }
    };
    input.click();
}

function closeModal() {
    const modal = document.querySelector('.modal-overlay');
    if (modal) {
        modal.remove();
    }
}

// Modal styles
const modalStyles = `
<style>
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.modal-content {
    background: white;
    border-radius: 8px;
    width: 90%;
    max-width: 500px;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    border-bottom: 1px solid #e0e0e0;
}

.modal-header h3 {
    margin: 0;
}

.modal-close {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: #666;
}

.modal-body {
    padding: 20px;
}

.modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 20px;
    border-top: 1px solid #e0e0e0;
}

.status-badge {
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
}

.status-badge.active {
    background: #d4edda;
    color: #155724;
}

.btn-sm {
    padding: 6px 12px;
    font-size: 12px;
}
</style>
`;

document.head.insertAdjacentHTML('beforeend', modalStyles);
</script>

<?php require_once '../includes/footer.php'; ?><?php
require_once '../includes/auth.php';
require_once '../includes/header.php';

// Handle sitemap generation
if (isset($_POST['generate_sitemap'])) {
    $sitemap_result = generateSitemap($pdo);
    if ($sitemap_result['success']) {
        $success = $sitemap_result['message'];
    } else {
        $error = $sitemap_result['message'];
    }
}

// Handle robots.txt update
if (isset($_POST['update_robots'])) {
    $robots_content = trim($_POST['robots_content']);
    if (file_put_contents('../../robots.txt', $robots_content)) {
        $success = "robots.txt updated successfully!";
    } else {
        $error = "Failed to update robots.txt. Check file permissions.";
    }
}

// Handle meta tags bulk update
if (isset($_POST['bulk_update_meta'])) {
    $updated_count = 0;
    
    // Update products meta
    if (!empty($_POST['products_meta_template'])) {
        $stmt = $pdo->query("SELECT id, name FROM products WHERE (meta_title IS NULL OR meta_title = '') OR (meta_description IS NULL OR meta_description = '')");
        while ($product = $stmt->fetch()) {
            $meta_title = str_replace('{name}', $product['name'], $_POST['products_meta_template']);
            $meta_description = str_replace('{name}', $product['name'], $_POST['products_meta_description_template'] ?? '');
            
            $update_stmt = $pdo->prepare("UPDATE products SET meta_title = ?, meta_description = ? WHERE id = ?");
            if ($update_stmt->execute([$meta_title, $meta_description, $product['id']])) {
                $updated_count++;
            }
        }
    }
    
    // Update categories meta
    if (!empty($_POST['categories_meta_template'])) {
        $stmt = $pdo->query("SELECT id, name FROM categories WHERE (meta_title IS NULL OR meta_title = '') OR (meta_description IS NULL OR meta_description = '')");
        while ($category = $stmt->fetch()) {
            $meta_title = str_replace('{name}', $category['name'], $_POST['categories_meta_template']);
            $meta_description = str_replace('{name}', $category['name'], $_POST['categories_meta_description_template'] ?? '');
            
            $update_stmt = $pdo->prepare("UPDATE categories SET meta_title = ?, meta_description = ? WHERE id = ?");
            if ($update_stmt->execute([$meta_title, $meta_description, $category['id']])) {
                $updated_count++;
            }
        }
    }
    
    $success = "Updated meta tags for {$updated_count} items.";
}

// Get current robots.txt content
$robots_content = file_exists('../../robots.txt') ? file_get_contents('../../robots.txt') : getDefaultRobots();

// Get SEO statistics
$seo_stats = getSEOStatistics($pdo);

function generateSitemap($pdo) {
    try {
        $sitemap = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $sitemap .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        
        $base_url = getBaseURL();
        
        // Add homepage
        $sitemap .= "  <url>\n";
        $sitemap .= "    <loc>{$base_url}</loc>\n";
        $sitemap .= "    <lastmod>" . date('Y-m-d') . "</lastmod>\n";
        $sitemap .= "