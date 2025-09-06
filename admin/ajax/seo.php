<?php
/**
 * AJAX handler for SEO tools
 */
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!isset($_POST['action'])) {
    echo json_encode(['success' => false, 'message' => 'No action specified']);
    exit;
}

$action = $_POST['action'];

try {
    switch ($action) {
        case 'add_redirect':
            handleAddRedirect();
            break;
            
        case 'delete_redirect':
            handleDeleteRedirect();
            break;
            
        case 'get_redirects':
            handleGetRedirects();
            break;
            
        case 'toggle_redirect':
            handleToggleRedirect();
            break;
            
        case 'analyze_content':
            handleAnalyzeContent();
            break;
            
        case 'generate_meta_preview':
            handleGenerateMetaPreview();
            break;
            
        case 'check_url_availability':
            handleCheckUrlAvailability();
            break;
            
        case 'get_seo_score':
            handleGetSeoScore();
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

/**
 * Add new URL redirect
 */
function handleAddRedirect() {
    global $pdo;
    
    $from_url = trim($_POST['from_url']);
    $to_url = trim($_POST['to_url']);
    $redirect_type = $_POST['redirect_type'] ?? '301';
    
    if (empty($from_url) || empty($to_url)) {
        echo json_encode(['success' => false, 'message' => 'From URL and To URL are required']);
        return;
    }
    
    // Validate URLs
    if (!preg_match('/^\//', $from_url)) {
        $from_url = '/' . ltrim($from_url, '/');
    }
    
    if (!filter_var($to_url, FILTER_VALIDATE_URL) && !preg_match('/^\//', $to_url)) {
        $to_url = '/' . ltrim($to_url, '/');
    }
    
    // Check if redirect already exists
    $stmt = $pdo->prepare("SELECT id FROM url_redirects WHERE from_url = ?");
    $stmt->execute([$from_url]);
    
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Redirect already exists for this URL']);
        return;
    }
    
    // Insert redirect
    $stmt = $pdo->prepare("INSERT INTO url_redirects (from_url, to_url, redirect_type, created_at, created_by) VALUES (?, ?, ?, NOW(), ?)");
    
    if ($stmt->execute([$from_url, $to_url, $redirect_type, $_SESSION['user_id']])) {
        echo json_encode([
            'success' => true, 
            'message' => 'Redirect added successfully',
            'redirect' => [
                'id' => $pdo->lastInsertId(),
                'from_url' => $from_url,
                'to_url' => $to_url,
                'redirect_type' => $redirect_type,
                'is_active' => 1,
                'hit_count' => 0,
                'created_at' => date('Y-m-d H:i:s')
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add redirect']);
    }
}

/**
 * Delete redirect
 */
function handleDeleteRedirect() {
    global $pdo;
    
    $id = (int)$_POST['id'];
    
    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'Invalid redirect ID']);
        return;
    }
    
    $stmt = $pdo->prepare("DELETE FROM url_redirects WHERE id = ?");
    
    if ($stmt->execute([$id])) {
        echo json_encode(['success' => true, 'message' => 'Redirect deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete redirect']);
    }
}

/**
 * Get all redirects
 */
function handleGetRedirects() {
    global $pdo;
    
    $page = (int)($_POST['page'] ?? 1);
    $per_page = 20;
    $offset = ($page - 1) * $per_page;
    
    // Get total count
    $stmt = $pdo->query("SELECT COUNT(*) FROM url_redirects");
    $total = $stmt->fetchColumn();
    
    // Get redirects
    $stmt = $pdo->prepare("SELECT * FROM url_redirects ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $stmt->execute([$per_page, $offset]);
    $redirects = $stmt->fetchAll();
    
    // Format dates
    foreach ($redirects as &$redirect) {
        $redirect['created_at_formatted'] = date('M d, Y', strtotime($redirect['created_at']));
        $redirect['last_accessed_formatted'] = $redirect['last_accessed'] ? 
            date('M d, Y H:i', strtotime($redirect['last_accessed'])) : 'Never';
    }
    
    echo json_encode([
        'success' => true,
        'redirects' => $redirects,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $per_page,
            'total' => $total,
            'total_pages' => ceil($total / $per_page)
        ]
    ]);
}

/**
 * Toggle redirect active status
 */
function handleToggleRedirect() {
    global $pdo;
    
    $id = (int)$_POST['id'];
    $is_active = (int)$_POST['is_active'];
    
    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'Invalid redirect ID']);
        return;
    }
    
    $stmt = $pdo->prepare("UPDATE url_redirects SET is_active = ? WHERE id = ?");
    
    if ($stmt->execute([$is_active, $id])) {
        echo json_encode([
            'success' => true, 
            'message' => 'Redirect ' . ($is_active ? 'activated' : 'deactivated') . ' successfully'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update redirect']);
    }
}

/**
 * Analyze content for SEO
 */
function handleAnalyzeContent() {
    global $pdo;
    
    $content_type = $_POST['content_type'] ?? '';
    $content_id = (int)($_POST['content_id'] ?? 0);
    
    if (!$content_type || !$content_id) {
        echo json_encode(['success' => false, 'message' => 'Content type and ID required']);
        return;
    }
    
    $analysis = performSeoAnalysis($content_type, $content_id, $pdo);
    
    echo json_encode([
        'success' => true,
        'analysis' => $analysis
    ]);
}

/**
 * Generate meta preview
 */
function handleGenerateMetaPreview() {
    $title_template = $_POST['title_template'] ?? '';
    $description_template = $_POST['description_template'] ?? '';
    $sample_name = $_POST['sample_name'] ?? 'Sample Product';
    $site_name = $_POST['site_name'] ?? 'Your Store';
    
    $title = str_replace(['{name}', '{site_name}'], [$sample_name, $site_name], $title_template);
    $description = str_replace(['{name}', '{site_name}'], [$sample_name, $site_name], $description_template);
    
    echo json_encode([
        'success' => true,
        'preview' => [
            'title' => $title ?: $sample_name . ' | ' . $site_name,
            'description' => $description ?: 'Quality products at great prices.',
            'url' => 'yoursite.com › product › ' . strtolower(str_replace(' ', '-', $sample_name))
        ]
    ]);
}

/**
 * Check if URL is available
 */
function handleCheckUrlAvailability() {
    global $pdo;
    
    $url = trim($_POST['url']);
    $exclude_id = (int)($_POST['exclude_id'] ?? 0);
    $content_type = $_POST['content_type'] ?? '';
    
    if (empty($url)) {
        echo json_encode(['success' => false, 'message' => 'URL is required']);
        return;
    }
    
    $available = true;
    $table = '';
    
    switch ($content_type) {
        case 'product':
            $table = 'products';
            break;
        case 'category':
            $table = 'categories';
            break;
        case 'gallery':
            $table = 'galleries';
            break;
    }
    
    if ($table) {
        $sql = "SELECT id FROM {$table} WHERE slug = ?";
        $params = [$url];
        
        if ($exclude_id) {
            $sql .= " AND id != ?";
            $params[] = $exclude_id;
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $available = !$stmt->fetch();
    }
    
    echo json_encode([
        'success' => true,
        'available' => $available,
        'message' => $available ? 'URL is available' : 'URL is already in use'
    ]);
}

/**
 * Get SEO score for content
 */
function handleGetSeoScore() {
    global $pdo;
    
    $content_type = $_POST['content_type'] ?? '';
    $content_id = (int)($_POST['content_id'] ?? 0);
    
    if (!$content_type || !$content_id) {
        echo json_encode(['success' => false, 'message' => 'Content type and ID required']);
        return;
    }
    
    $score = calculateSeoScore($content_type, $content_id, $pdo);
    
    echo json_encode([
        'success' => true,
        'score' => $score
    ]);
}

/**
 * Perform SEO analysis on content
 */
function performSeoAnalysis($content_type, $content_id, $pdo) {
    $analysis = [
        'score' => 0,
        'issues' => [],
        'recommendations' => []
    ];
    
    $table_map = [
        'product' => 'products',
        'category' => 'categories',
        'gallery' => 'galleries'
    ];
    
    if (!isset($table_map[$content_type])) {
        return $analysis;
    }
    
    $table = $table_map[$content_type];
    
    // Get content data
    $stmt = $pdo->prepare("SELECT * FROM {$table} WHERE id = ?");
    $stmt->execute([$content_id]);
    $content = $stmt->fetch();
    
    if (!$content) {
        return $analysis;
    }
    
    $score = 0;
    $max_score = 100;
    
    // Check meta title
    if (!empty($content['meta_title'])) {
        $title_length = strlen($content['meta_title']);
        if ($title_length >= 30 && $title_length <= 60) {
            $score += 20;
        } elseif ($title_length > 0) {
            $score += 10;
            $analysis['issues'][] = 'Meta title should be 30-60 characters (current: ' . $title_length . ')';
        }
    } else {
        $analysis['issues'][] = 'Missing meta title';
    }
    
    // Check meta description
    if (!empty($content['meta_description'])) {
        $desc_length = strlen($content['meta_description']);
        if ($desc_length >= 120 && $desc_length <= 160) {
            $score += 20;
        } elseif ($desc_length > 0) {
            $score += 10;
            $analysis['issues'][] = 'Meta description should be 120-160 characters (current: ' . $desc_length . ')';
        }
    } else {
        $analysis['issues'][] = 'Missing meta description';
    }
    
    // Check content length
    if (!empty($content['description'])) {
        $content_length = strlen(strip_tags($content['description']));
        if ($content_length >= 300) {
            $score += 15;
        } elseif ($content_length >= 150) {
            $score += 10;
            $analysis['recommendations'][] = 'Consider adding more content for better SEO (current: ' . $content_length . ' characters)';
        } else {
            $analysis['issues'][] = 'Content is too short for good SEO (current: ' . $content_length . ' characters)';
        }
    } else {
        $analysis['issues'][] = 'Missing content description';
    }
    
    // Check slug/URL
    if (!empty($content['slug'])) {
        $slug_length = strlen($content['slug']);
        if ($slug_length <= 60 && preg_match('/^[a-z0-9-]+$/', $content['slug'])) {
            $score += 15;
        } else {
            $analysis['recommendations'][] = 'URL slug should be lowercase, use hyphens, and be under 60 characters';
        }
    } else {
        $analysis['recommendations'][] = 'Consider adding a custom URL slug';
    }
    
    // Check if published/active
    $status_field = $content_type === 'gallery' ? 'is_active' : 'is_published';
    if (!empty($content[$status_field])) {
        $score += 10;
    } else {
        $analysis['issues'][] = 'Content is not published/active';
    }
    
    // Check for images (products only)
    if ($content_type === 'product' && !empty($content['image'])) {
        $score += 10;
    } elseif ($content_type === 'product') {
        $analysis['recommendations'][] = 'Add product images for better user experience';
    }
    
    // Additional checks for galleries
    if ($content_type === 'gallery') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM gallery_images WHERE gallery_id = ?");
        $stmt->execute([$content_id]);
        $image_count = $stmt->fetchColumn();
        
        if ($image_count > 0) {
            $score += 10;
        } else {
            $analysis['issues'][] = 'Gallery has no images';
        }
    }
    
    $analysis['score'] = min(100, $score);
    
    // Add general recommendations
    if ($analysis['score'] < 70) {
        $analysis['recommendations'][] = 'Focus on improving meta tags and content quality';
    }
    
    if ($analysis['score'] >= 80) {
        $analysis['recommendations'][] = 'Great SEO optimization! Consider internal linking and social sharing.';
    }
    
    return $analysis;
}

/**
 * Calculate SEO score for content
 */
function calculateSeoScore($content_type, $content_id, $pdo) {
    $analysis = performSeoAnalysis($content_type, $content_id, $pdo);
    return [
        'score' => $analysis['score'],
        'grade' => getSeoGrade($analysis['score']),
        'issues_count' => count($analysis['issues']),
        'recommendations_count' => count($analysis['recommendations'])
    ];
}

/**
 * Get SEO grade based on score
 */
function getSeoGrade($score) {
    if ($score >= 90) return 'A+';
    if ($score >= 80) return 'A';
    if ($score >= 70) return 'B+';
    if ($score >= 60) return 'B';
    if ($score >= 50) return 'C+';
    if ($score >= 40) return 'C';
    if ($score >= 30) return 'D';
    return 'F';
}
?>