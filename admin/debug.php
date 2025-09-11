<?php
// Simple debug dashboard - no redirects, just basic checks
session_start();

echo "<h1>Debug Information</h1>";

// Check if session exists
echo "<h2>Session Status:</h2>";
echo "Session ID: " . session_id() . "<br>";
echo "Session started: " . (session_status() === PHP_SESSION_ACTIVE ? "Yes" : "No") . "<br>";

// Check session variables
echo "<h2>Session Variables:</h2>";
if (isset($_SESSION['user_id'])) {
    echo "User ID: " . $_SESSION['user_id'] . "<br>";
    echo "Username: " . ($_SESSION['username'] ?? 'Not set') . "<br>";
    echo "Role: " . ($_SESSION['role'] ?? 'Not set') . "<br>";
    echo "Login time: " . ($_SESSION['login_time'] ?? 'Not set') . "<br>";
} else {
    echo "No user session found<br>";
}

// Show all session data
echo "<h2>All Session Data:</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

// Test database connection
echo "<h2>Database Test:</h2>";
try {
    require_once 'includes/config.php';
    echo "Config loaded successfully<br>";
    
    if (isset($pdo)) {
        echo "Database connection: OK<br>";
        
        // Test a simple query
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM cms_users");
        $result = $stmt->fetch();
        echo "Users in database: " . $result['count'] . "<br>";
    } else {
        echo "Database connection: Failed - \$pdo not set<br>";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
}

// Check if Auth class loads
echo "<h2>Auth Class Test:</h2>";
try {
    require_once 'includes/auth.php';
    echo "Auth class loaded successfully<br>";
    
    if (class_exists('Auth')) {
        echo "Auth class exists<br>";
        
        // Test isLoggedIn without redirect
        if (method_exists('Auth', 'isLoggedIn')) {
            $isLoggedIn = Auth::isLoggedIn();
            echo "Is logged in: " . ($isLoggedIn ? "Yes" : "No") . "<br>";
        }
    }
} catch (Exception $e) {
    echo "Auth class error: " . $e->getMessage() . "<br>";
}

echo "<h2>Actions:</h2>";
echo '<a href="index.php">Go to Login</a><br>';
echo '<a href="logout.php">Logout</a><br>';

// If user is logged in, show a safe dashboard link
if (isset($_SESSION['user_id'])) {
    echo '<a href="dashboard.php">Try Dashboard Again</a><br>';
}
?>