<?php
require_once '../config/config.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    redirect('auth/login.php');
}

$product_id = $_GET['id'] ?? '';
$product = null;
$is_edit = !empty($product_id);

// Get categories
$query = "SELECT * FROM categories WHERE status = 'active' ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

$message = '';
$error = '';

if ($is_edit) {
    // Get existing product
    $query = "SELECT * FROM products WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $product_id);
    $stmt->execute();
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        $error = 'Product not found';
    }
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize_input($_POST['title']);
    $description = sanitize_input($_POST['description']);
    $price = (float)$_POST['price'];
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $status = $_POST['status'] ?? 'active';
    $featured = isset($_POST['featured']) ? 1 : 0;
    
    // Validate input
    if (empty($title) || empty($description) || $price <= 0) {
        $error = 'Please fill in all required fields';
    } else {
        try {
            if ($is_edit) {
                // Update existing product
                $query = "UPDATE products SET 
                          title = :title, 
                          description = :description, 
                          price = :price, 
                          category_id = :category_id, 
                          status = :status, 
                          featured = :featured,
                          updated_at = CURRENT_TIMESTAMP
                          WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $product_id);
            } else {
                // Create new product
                $query = "INSERT INTO products (title, description, price, category_id, status, featured) 
                          VALUES (:title, :description, :price, :category_id, :status, :featured)";
                $stmt = $db->prepare($query);
            }
            
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':price', $price);
            $stmt->bindParam(':category_id', $category_id);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':featured', $featured);
            
            if ($stmt->execute()) {
                if (!$is_edit) {
                    $product_id = $db->lastInsertId();
                }
                
                // Handle file uploads
                if (!empty($_FILES['product_file']['name'])) {
                    $upload_result = upload_file($_FILES['product_file'], '../uploads/products/files/');
                    if ($upload_result) {
                        $query = "UPDATE products SET file_path = :file_path WHERE id = :id";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':file_path', $upload_result);
                        $stmt->bindParam(':id', $product_id);
                        $stmt->execute();
                    }
                }
                
                // Handle screenshot uploads
                if (!empty($_FILES['screenshots']['name'][0])) {
                    $screenshots = [];
                    foreach ($_FILES['screenshots']['name'] as $key => $name) {
                        if (!empty($name)) {
                            $file = [
                                'name' => $name,
                                'type' => $_FILES['screenshots']['type'][$key],
                                'tmp_name' => $_FILES['screenshots']['tmp_name'][$key],
                                'error' => $_FILES['screenshots']['error'][$key],
                                'size' => $_FILES['screenshots']['size'][$key]
                            ];
                            
                            $upload_result = upload_file($file, '../uploads/products/');
                            if ($upload_result) {
                                $screenshots[] = $upload_result;
                            }
                        }
                    }
                    
                    if (!empty($screenshots)) {
                        // Get existing screenshots
                        if ($is_edit && $product) {
                            $existing_screenshots = json_decode($product['screenshots'] ?? '[]', true);
                            $screenshots = array_merge($existing_screenshots, $screenshots);
                        }
                        
                        $screenshots_json = json_encode($screenshots);
                        $query = "UPDATE products SET screenshots = :screenshots WHERE id = :id";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':screenshots', $screenshots_json);
                        $stmt->bindParam(':id', $product_id);
                        $stmt->execute();
                    }
                }
                
                $message = $is_edit ? 'Product updated successfully!' : 'Product created successfully!';
                
                // Refresh product data if editing
                if ($is_edit) {
                    $query = "SELECT * FROM products WHERE id = :id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':id', $product_id);
                    $stmt->execute();
                    $product = $stmt->fetch(PDO::FETCH_ASSOC);
                }
            } else {
                $error = 'Failed to save product';
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_edit ? 'Edit' : 'Add'; ?> Product - Admin - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .admin-layout {
            display: grid;
            grid-template-columns: 250px 1fr;
            min-height: 100vh;
        }
        
        .admin-sidebar {
            background: var(--primary-color);
            color: white;
            padding: 2rem 0;
        }
        
        .admin-sidebar ul {
            list-style: none;
            padding: 0;
        }
        
        .admin-sidebar li {
            margin-bottom: 0.5rem;
        }
        
        .admin-sidebar a {
            display: block;
            padding: 0.75rem 1.5rem;
            color: white;
            text-decoration: none;
            transition: var(--transition);
        }
        
        .admin-sidebar a:hover,
        .admin-sidebar a.active {
            background: rgba(255,255,255,0.1);
        }
        
        .admin-main {
            padding: 2rem;
            background: #f8f9fa;
        }
        
        .page-header {
            margin-bottom: 2rem;
        }
        
        .product-form {
            background: white;
            padding: 2rem;
            border-radius: var(--border-radius);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .file-upload {
            border: 2px dashed #ddd;
            border-radius: var(--border-radius);
            padding: 2rem;
            text-align: center;
            transition: var(--transition);
        }
        
        .file-upload:hover {
            border-color: var(--accent-color);
            background: #f8f9fa;
        }
        
        .screenshot-preview {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .screenshot-item {
            position: relative;
            border-radius: var(--border-radius);
            overflow: hidden;
        }
        
        .screenshot-item img {
            width: 100%;
            height: 100px;
            object-fit: cover;
        }
        
        .screenshot-item .remove-btn {
            position: absolute;
            top: 5px;
            right: 5px;
            background: var(--danger-color);
            color: white;
            border: none;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        @media (max-width: 768px) {
            .admin-layout {
                grid-template-columns: 1fr;
            }
            
            .admin-sidebar {
                display: none;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <!-- Admin Sidebar -->
        <aside class="admin-sidebar">
            <div style="padding: 0 1.5rem 2rem; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 1rem;">
                <h2 style="margin: 0; font-size: 1.2rem;">
                    <i class="fas fa-cogs"></i> Admin Panel
                </h2>
            </div>
            
            <ul>
                <li>
                    <a href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </li>
                <li>
                    <a href="products.php" class="active">
                        <i class="fas fa-box"></i> Products
                    </a>
                </li>
                <li>
                    <a href="orders.php">
                        <i class="fas fa-shopping-cart"></i> Orders
                    </a>
                </li>
                <li>
                    <a href="users.php">
                        <i class="fas fa-users"></i> Users
                    </a>
                </li>
                <li>
                    <a href="categories.php">
                        <i class="fas fa-tags"></i> Categories
                    </a>
                </li>
                <li>
                    <a href="coupons.php">
                        <i class="fas fa-ticket-alt"></i> Coupons
                    </a>
                </li>
                <li>
                    <a href="reports.php">
                        <i class="fas fa-chart-bar"></i> Reports
                    </a>
                </li>
                <li>
                    <a href="settings.php">
                        <i class="fas fa-cog"></i> Settings
                    </a>
                </li>
                <li style="margin-top: 2rem; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 1rem;">
                    <a href="../index.php">
                        <i class="fas fa-home"></i> View Site
                    </a>
                </li>
                <li>
                    <a href="../auth/logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </li>
            </ul>
        </aside>
        
        <!-- Main Content -->
        <main class="admin-main">
            <div class="page-header">
                <h1 style="margin: 0; font-size: 2rem;">
                    <?php echo $is_edit ? 'Edit Product' : 'Add New Product'; ?>
                </h1>
                <p style="margin: 0.5rem 0 0; color: #666;">
                    <a href="products.php" style="color: var(--accent-color); text-decoration: none;">
                        <i class="fas fa-arrow-left"></i> Back to Products
                    </a>
                </p>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <div class="product-form">
                <form method="POST" enctype="multipart/form-data" id="productForm">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="title" class="form-label">Product Title *</label>
                            <input type="text" id="title" name="title" class="form-control" 
                                   value="<?php echo htmlspecialchars($product['title'] ?? ''); ?>" 
                                   placeholder="Enter product title" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="price" class="form-label">Price (BDT) *</label>
                            <input type="number" id="price" name="price" class="form-control" 
                                   value="<?php echo htmlspecialchars($product['price'] ?? ''); ?>" 
                                   placeholder="0.00" step="0.01" min="0" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="category_id" class="form-label">Category</label>
                            <select id="category_id" name="category_id" class="form-control">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" 
                                            <?php echo (isset($product['category_id']) && $product['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="status" class="form-label">Status</label>
                            <select id="status" name="status" class="form-control">
                                <option value="active" <?php echo (isset($product['status']) && $product['status'] === 'active') ? 'selected' : ''; ?>>
                                    Active
                                </option>
                                <option value="inactive" <?php echo (isset($product['status']) && $product['status'] === 'inactive') ? 'selected' : ''; ?>>
                                    Inactive
                                </option>
                            </select>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="description" class="form-label">Description *</label>
                            <textarea id="description" name="description" class="form-control" 
                                      rows="5" placeholder="Enter product description" required><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-group full-width">
                            <label style="display: flex; align-items: center; cursor: pointer;">
                                <input type="checkbox" name="featured" value="1" 
                                       <?php echo (isset($product['featured']) && $product['featured']) ? 'checked' : ''; ?>>
                                <span style="margin-left: 0.5rem;">Featured Product</span>
                            </label>
                        </div>
                        
                        <div class="form-group full-width">
                            <label class="form-label">Product File (Digital Download)</label>
                            <div class="file-upload">
                                <i class="fas fa-cloud-upload-alt" style="font-size: 2rem; color: #ccc; margin-bottom: 1rem;"></i>
                                <p>Click to upload or drag and drop</p>
                                <p style="font-size: 0.875rem; color: #666;">PDF, ZIP, RAR (MAX. 50MB)</p>
                                <input type="file" name="product_file" style="display: none;" 
                                       accept=".pdf,.zip,.rar,.7z">
                            </div>
                            <?php if (isset($product['file_path']) && $product['file_path']): ?>
                                <p style="margin-top: 1rem; color: var(--success-color);">
                                    <i class="fas fa-check-circle"></i> 
                                    Current file: <?php echo htmlspecialchars($product['file_path']); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group full-width">
                            <label class="form-label">Product Screenshots</label>
                            <div class="file-upload">
                                <i class="fas fa-images" style="font-size: 2rem; color: #ccc; margin-bottom: 1rem;"></i>
                                <p>Upload product images</p>
                                <p style="font-size: 0.875rem; color: #666;">JPG, PNG, GIF (MAX. 5MB each)</p>
                                <input type="file" name="screenshots[]" multiple style="display: none;" 
                                       accept="image/*">
                            </div>
                            
                            <?php if (isset($product['screenshots']) && $product['screenshots']): ?>
                                <?php $screenshots = json_decode($product['screenshots'], true); ?>
                                <?php if (!empty($screenshots)): ?>
                                    <div class="screenshot-preview">
                                        <?php foreach ($screenshots as $screenshot): ?>
                                            <div class="screenshot-item">
                                                <img src="../uploads/products/<?php echo htmlspecialchars($screenshot); ?>" 
                                                     alt="Screenshot">
                                                <button type="button" class="remove-btn" onclick="removeScreenshot(this)">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                                <input type="hidden" name="existing_screenshots[]" 
                                                       value="<?php echo htmlspecialchars($screenshot); ?>">
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> 
                            <?php echo $is_edit ? 'Update Product' : 'Create Product'; ?>
                        </button>
                        <a href="products.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </main>
    </div>
    
    <script src="../assets/js/script.js"></script>
    <script>
        // File upload handling
        document.querySelectorAll('.file-upload').forEach(uploadArea => {
            const input = uploadArea.querySelector('input[type="file"]');
            
            uploadArea.addEventListener('click', () => input.click());
            
            uploadArea.addEventListener('dragover', (e) => {
                e.preventDefault();
                uploadArea.style.borderColor = 'var(--accent-color)';
                uploadArea.style.background = '#f8f9fa';
            });
            
            uploadArea.addEventListener('dragleave', () => {
                uploadArea.style.borderColor = '#ddd';
                uploadArea.style.background = 'transparent';
            });
            
            uploadArea.addEventListener('drop', (e) => {
                e.preventDefault();
                uploadArea.style.borderColor = '#ddd';
                uploadArea.style.background = 'transparent';
                
                if (input.multiple) {
                    input.files = e.dataTransfer.files;
                } else {
                    input.files = e.dataTransfer.files.slice(0, 1);
                }
            });
        });
        
        // Remove screenshot
        function removeScreenshot(btn) {
            if (confirm('Remove this screenshot?')) {
                btn.parentElement.remove();
            }
        }
        
        // Form validation
        document.getElementById('productForm').addEventListener('submit', function(e) {
            const title = document.getElementById('title').value.trim();
            const price = document.getElementById('price').value;
            const description = document.getElementById('description').value.trim();
            
            if (!title) {
                showError(document.getElementById('title'), 'Product title is required');
                e.preventDefault();
                return false;
            }
            
            if (!price || price <= 0) {
                showError(document.getElementById('price'), 'Please enter a valid price');
                e.preventDefault();
                return false;
            }
            
            if (!description) {
                showError(document.getElementById('description'), 'Product description is required');
                e.preventDefault();
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>
