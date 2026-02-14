<?php
require_once 'config/config.php';

// Redirect to admin dashboard
if (is_logged_in() && is_admin()) {
    redirect('admin/dashboard.php');
} else {
    redirect('admin/auth/login.php');
}
?>
