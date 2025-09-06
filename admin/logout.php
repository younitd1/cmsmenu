<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Logout the user
Auth::logout();

// Redirect to login page
header('Location: index.php?message=logged_out');
exit;
?>