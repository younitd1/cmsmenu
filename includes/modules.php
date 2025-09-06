<?php
/**
 * Front-end Module Rendering System
 * This file contains functions to render modules on the front-end
 * based on their type and status (active/inactive)
 */

/**
 * Get all active modules ordered by sort_order
 */
function getActiveModules() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM modules WHERE is_active = 1 ORDER BY sort_order ASC");
    return $stmt->fetchAll();
}

/**
 * Render a single module based on its type
 */
function renderModule($module) {
    if (!$module['is_active']) {
        return ''; // Don't render inactive modules
    }
    
    $output = '';
    $css_classes = !empty($module['css_classes']) ? ' ' . $module['css_classes'] : '';
    
    // Start module wrapper
    $output .= '<div class="module module-' . $module['type'] . $css_classes . '" data-module-id="' . $module['id'] . '">';
    
    switch ($module['type']) {
        case 'text':
            $output .= renderTextModule($module);
            break;
        case 'rich_text':
            $output .= renderRichTextModule($module);
            break;
        case 'image':
            $output .= renderImageModule($module);
            break;
        case 'html':
            $output .= renderHtmlModule($module);
            break;
        case 'gallery':
            $output .= renderGalleryModule($module);
            break;
        case 'video':
            $output .= renderVideoModule($module);
            break;
        default:
            $output .= '<p>Unknown module type: ' . htmlspecialchars($module['type']) . '</p>';
    }
    
    // End module wrapper
    $output .= '</div>';
    
    return $output;
}

/**
 * Render text module
 */
function renderTextModule($module) {
    return '<div class="text-content">' . nl2br(htmlspecialchars($module['content'])) . '</div>';
}

/**
 * Render rich text module
 */
function renderRichTextModule($module) {
    // For rich text, we allow basic HTML but sanitize it
    $allowed_tags = '<p><br><strong><b><em><i><u><ul><ol><li><a><h1><h2><h3><h4><h5><h6>';
    $content = strip_tags($module['content'], $allowed_tags);
    return '<div class="rich-text-content">' . $content . '</div>';
}

/**
 * Render image module
 */
function renderImageModule($module) {
    if (empty($module['image'])) {
        return '<div class="image-placeholder">No image available</div>';
    }
    
    $image_path = 'uploads/modules/' . $module['image'];
    $alt_text = !empty($module['content']) ? htmlspecialchars($module['content']) : 'Module Image';
    
    $output = '<div class="image-content">';
    $output .= '<img src="' . $image_path . '" alt="' . $alt_text . '" class="module-image">';
    
    if (!empty($module['content'])) {
        $output .= '<div class="image-caption">' . htmlspecialchars($module['content']) . '</div>';
    }
    
    $output .= '</div>';
    return $output;
}

/**
 * Render HTML module
 */
function renderHtmlModule($module) {
    // For custom HTML, we trust the admin input but wrap it safely
    return '<div class="html-content">' . $module['custom_html'] . '</div>';
}

/**
 * Render gallery module
 */
function renderGalleryModule($module) {
    // This is a placeholder for gallery functionality
    // You would expand this to handle multiple images
    $output = '<div class="gallery-content">';
    $output .= '<div class="gallery-placeholder">';
    $output .= '<p>Gallery Module</p>';
    if (!empty($module['content'])) {
        $output .= '<div class="gallery-description">' . htmlspecialchars($module['content']) . '</div>';
    }
    $output .= '</div>';
    $output .= '</div>';
    return $output;
}

/**
 * Render video module
 */
function renderVideoModule($module) {
    $content = trim($module['content']);
    
    if (empty($content)) {
        return '<div class="video-placeholder">No video URL provided</div>';
    }
    
    $output = '<div class="video-content">';
    
    // Check if it's a YouTube URL
    if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]+)/', $content, $matches)) {
        $video_id = $matches[1];
        $output .= '<div class="video-wrapper">';
        $output .= '<iframe src="https://www.youtube.com/embed/' . $video_id . '" frameborder="0" allowfullscreen></iframe>';
        $output .= '</div>';
    }
    // Check if it's a Vimeo URL
    elseif (preg_match('/vimeo\.com\/(\d+)/', $content, $matches)) {
        $video_id = $matches[1];
        $output .= '<div class="video-wrapper">';
        $output .= '<iframe src="https://player.vimeo.com/video/' . $video_id . '" frameborder="0" allowfullscreen></iframe>';
        $output .= '</div>';
    }
    // Check if it's already an embed code
    elseif (strpos($content, '<iframe') !== false) {
        $output .= '<div class="video-wrapper">' . $content . '</div>';
    }
    // Otherwise, treat as a regular video URL
    else {
        $output .= '<div class="video-wrapper">';
        $output .= '<video controls>';
        $output .= '<source src="' . htmlspecialchars($content) . '">';
        $output .= 'Your browser does not support the video tag.';
        $output .= '</video>';
        $output .= '</div>';
    }
    
    $output .= '</div>';
    return $output;
}

/**
 * Render all active modules
 */
function renderAllModules() {
    $modules = getActiveModules();
    $output = '';
    
    foreach ($modules as $module) {
        $output .= renderModule($module);
    }
    
    return $output;
}

/**
 * Get module CSS for front-end styling
 */
function getModuleCSS() {
    return '
<style>
/* Module Base Styles */
.module {
    margin-bottom: 30px;
    padding: 0;
}

.module:last-child {
    margin-bottom: 0;
}

/* Text Module */
.module-text .text-content {
    font-size: 16px;
    line-height: 1.6;
    color: #333;
}

/* Rich Text Module */
.module-rich_text .rich-text-content {
    font-size: 16px;
    line-height: 1.6;
    color: #333;
}

.module-rich_text .rich-text-content h1,
.module-rich_text .rich-text-content h2,
.module-rich_text .rich-text-content h3,
.module-rich_text .rich-text-content h4,
.module-rich_text .rich-text-content h5,
.module-rich_text .rich-text-content h6 {
    margin: 20px 0 10px 0;
    color: #2c3e50;
}

.module-rich_text .rich-text-content ul,
.module-rich_text .rich-text-content ol {
    padding-left: 30px;
    margin: 15px 0;
}

.module-rich_text .rich-text-content a {
    color: #007bff;
    text-decoration: none;
}

.module-rich_text .rich-text-content a:hover {
    text-decoration: underline;
}

/* Image Module */
.module-image .image-content {
    text-align: center;
}

.module-image .module-image {
    max-width: 100%;
    height: auto;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.module-image .image-caption {
    margin-top: 15px;
    font-style: italic;
    color: #666;
    font-size: 14px;
}

.module-image .image-placeholder {
    background: #f8f9fa;
    padding: 40px;
    text-align: center;
    color: #6c757d;
    border: 2px dashed #dee2e6;
    border-radius: 8px;
}

/* HTML Module */
.module-html .html-content {
    /* Let custom HTML define its own styles */
}

/* Gallery Module */
.module-gallery .gallery-content {
    text-align: center;
}

.module-gallery .gallery-placeholder {
    background: #f8f9fa;
    padding: 40px;
    border: 2px dashed #dee2e6;
    border-radius: 8px;
    color: #6c757d;
}

.module-gallery .gallery-description {
    margin-top: 15px;
    font-size: 14px;
    color: #666;
}

/* Video Module */
.module-video .video-content {
    text-align: center;
}

.module-video .video-wrapper {
    position: relative;
    padding-bottom: 56.25%; /* 16:9 aspect ratio */
    height: 0;
    overflow: hidden;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.module-video .video-wrapper iframe {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    border-radius: 8px;
}

.module-video .video-wrapper video {
    width: 100%;
    max-width: 100%;
    height: auto;
    border-radius: 8px;
}

.module-video .video-placeholder {
    background: #f8f9fa;
    padding: 40px;
    text-align: center;
    color: #6c757d;
    border: 2px dashed #dee2e6;
    border-radius: 8px;
}

/* Responsive Design */
@media (max-width: 768px) {
    .module {
        margin-bottom: 20px;
        padding: 0 15px;
    }
    
    .module-text .text-content,
    .module-rich_text .rich-text-content {
        font-size: 14px;
    }
    
    .module-video .video-wrapper {
        padding-bottom: 75%; /* Adjust aspect ratio for mobile */
    }
    
    .module-image .module-image {
        max-width: 100%;
        margin: 0 auto;
    }
}

@media (max-width: 480px) {
    .module {
        margin-bottom: 15px;
        padding: 0 10px;
    }
    
    .module-rich_text .rich-text-content ul,
    .module-rich_text .rich-text-content ol {
        padding-left: 20px;
    }
}

/* Animation Effects */
.module {
    opacity: 0;
    transform: translateY(20px);
    transition: all 0.6s ease;
}

.module.loaded {
    opacity: 1;
    transform: translateY(0);
}

/* Dark mode support */
@media (prefers-color-scheme: dark) {
    .module-text .text-content,
    .module-rich_text .rich-text-content {
        color: #e9ecef;
    }
    
    .module-rich_text .rich-text-content h1,
    .module-rich_text .rich-text-content h2,
    .module-rich_text .rich-text-content h3,
    .module-rich_text .rich-text-content h4,
    .module-rich_text .rich-text-content h5,
    .module-rich_text .rich-text-content h6 {
        color: #f8f9fa;
    }
    
    .module-image .image-caption {
        color: #adb5bd;
    }
    
    .module-gallery .gallery-description {
        color: #adb5bd;
    }
}
</style>
';
}

/**
 * Get module JavaScript for front-end functionality
 */
function getModuleJS() {
    return '
<script>
document.addEventListener("DOMContentLoaded", function() {
    // Add loaded class to modules for animations
    const modules = document.querySelectorAll(".module");
    const observerOptions = {
        threshold: 0.1,
        rootMargin: "0px 0px -50px 0px"
    };
    
    const moduleObserver = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add("loaded");
                moduleObserver.unobserve(entry.target);
            }
        });
    }, observerOptions);
    
    modules.forEach(module => {
        moduleObserver.observe(module);
    });
    
    // Handle responsive images
    const moduleImages = document.querySelectorAll(".module-image img");
    moduleImages.forEach(img => {
        img.addEventListener("load", function() {
            this.style.opacity = "1";
        });
    });
    
    // Handle video autoplay for mobile
    const videos = document.querySelectorAll(".module-video video");
    videos.forEach(video => {
        video.addEventListener("click", function() {
            if (this.paused) {
                this.play();
            } else {
                this.pause();
            }
        });
    });
});
</script>
';
}
?>