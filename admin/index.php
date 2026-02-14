<?php
require_once '../config/config.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    redirect('admin/auth/login.php');
}

// Redirect to dashboard
header('Location: dashboard.php');
exit();
?>
