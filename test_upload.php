<?php
require_once 'config/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['test_file'])) {
    $upload_result = upload_file($_FILES['test_file'], 'uploads/products/');
    
    if ($upload_result) {
        echo "<h3>✅ Upload Successful!</h3>";
        echo "<p>File saved as: " . htmlspecialchars($upload_result) . "</p>";
        echo "<img src='uploads/products/" . htmlspecialchars($upload_result) . "' style='max-width: 300px;'>";
    } else {
        echo "<h3>❌ Upload Failed!</h3>";
        echo "<p>Error details:</p>";
        echo "<pre>";
        print_r($_FILES['test_file']);
        echo "</pre>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Upload</title>
</head>
<body>
    <h1>File Upload Test</h1>
    
    <form method="POST" enctype="multipart/form-data">
        <input type="file" name="test_file" accept="image/*" required>
        <button type="submit">Upload</button>
    </form>
    
    <hr>
    
    <h3>Upload Directory Status:</h3>
    <p>uploads/products exists: <?php echo file_exists('uploads/products') ? '✅ Yes' : '❌ No'; ?></p>
    <p>uploads/products writable: <?php echo is_writable('uploads/products') ? '✅ Yes' : '❌ No'; ?></p>
    
    <h3>PHP Upload Settings:</h3>
    <p>upload_max_filesize: <?php echo ini_get('upload_max_filesize'); ?></p>
    <p>post_max_size: <?php echo ini_get('post_max_size'); ?></p>
    <p>max_file_uploads: <?php echo ini_get('max_file_uploads'); ?></p>
</body>
</html>
