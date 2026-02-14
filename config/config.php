<?php
// Configuration settings for Sirajganj Door and Furniture Website
session_start();

// Database configuration
require_once 'database.php';

// Site configuration
define('SITE_NAME', 'Sirajganj Door and Furniture');
define('SITE_URL', 'http://localhost/sirajganj%20door%20and%20furniture/');
define('UPLOAD_PATH', 'uploads/');
define('MAX_FILE_SIZE', 50 * 1024 * 1024); // 50MB

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Helper functions
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return isset($_SESSION['user_role']) && ($_SESSION['user_role'] === 'admin' || $_SESSION['user_role'] === 'super_admin');
}

function redirect($url) {
    header("Location: " . SITE_URL . $url);
    exit();
}

function get_settings($db) {
    $settings = [];
    $query = "SELECT setting_key, setting_value FROM settings";
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    
    return $settings;
}

// Load settings
$settings = get_settings($db);

// Currency formatting
function format_price($price, $currency = 'BDT') {
    // Check if price is a whole number
    if ($price == floor($price)) {
        return '৳' . number_format($price) . ' ' . $currency;
    } else {
        return '৳' . number_format($price, 2) . ' ' . $currency;
    }
}

// File upload helper
function upload_file($file, $destination) {
    // Check if file was uploaded
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return false;
    }
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    
    // Check file size (50MB max)
    if ($file['size'] > MAX_FILE_SIZE) {
        return false;
    }
    
    // Create destination directory if it doesn't exist
    if (!file_exists($destination)) {
        mkdir($destination, 0777, true);
    }
    
    // Generate unique filename
    $filename = uniqid() . '_' . basename($file['name']);
    $target_file = $destination . '/' . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return $filename;
    }
    
    return false;
}

// Email helper (basic implementation)
function send_email($to, $subject, $message) {
    $headers = "From: noreply@sirajganj.com\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    return mail($to, $subject, $message, $headers);
}
?>
