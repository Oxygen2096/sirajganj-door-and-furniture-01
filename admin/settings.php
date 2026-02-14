<?php
require_once '../config/config.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    redirect('auth/login.php');
}

$message = '';
$error = '';

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST as $key => $value) {
        if ($key !== 'update_settings') {
            // Update setting in database
            $query = "UPDATE settings SET setting_value = :value WHERE setting_key = :key";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':value', $value);
            $stmt->bindParam(':key', $key);
            $stmt->execute();
        }
    }
    $message = 'Settings updated successfully!';
    
    // Reload settings
    $settings = get_settings($db);
}

// Handle category management
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $category_name = sanitize_input($_POST['category_name']);
    $category_description = sanitize_input($_POST['category_description']);
    
    if (!empty($category_name)) {
        $query = "INSERT INTO categories (name, description) VALUES (:name, :description)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':name', $category_name);
        $stmt->bindParam(':description', $category_description);
        
        if ($stmt->execute()) {
            $message = 'Category added successfully!';
        } else {
            $error = 'Failed to add category';
        }
    }
}

if (isset($_GET['delete_category']) && is_numeric($_GET['delete_category'])) {
    $category_id = (int)$_GET['delete_category'];
    
    // Check if category has products
    $query = "SELECT COUNT(*) FROM products WHERE category_id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $category_id);
    $stmt->execute();
    $product_count = $stmt->fetchColumn();
    
    if ($product_count == 0) {
        $query = "DELETE FROM categories WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $category_id);
        
        if ($stmt->execute()) {
            $message = 'Category deleted successfully!';
        } else {
            $error = 'Failed to delete category';
        }
    } else {
        $error = 'Cannot delete category with existing products';
    }
}

// Get all settings
$query = "SELECT * FROM settings ORDER BY setting_key";
$stmt = $db->prepare($query);
$stmt->execute();
$all_settings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories
$query = "SELECT * FROM categories ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group settings by category
$grouped_settings = [
    'general' => [],
    'content' => [],
    'contact' => [],
    'payment' => [],
    'email' => [],
    'other' => []
];

foreach ($all_settings as $setting) {
    $key = $setting['setting_key'];
    if (in_array($key, ['site_name', 'site_logo', 'currency', 'tax_rate'])) {
        $grouped_settings['general'][] = $setting;
    } elseif (in_array($key, ['about_us', 'about_description'])) {
        $grouped_settings['content'][] = $setting;
    } elseif (in_array($key, ['contact_phone', 'contact_email', 'contact_address'])) {
        $grouped_settings['contact'][] = $setting;
    } elseif (in_array($key, ['stripe_public_key', 'stripe_secret_key', 'razorpay_key_id', 'razorpay_key_secret', 'paypal_client_id', 'paypal_client_secret'])) {
        $grouped_settings['payment'][] = $setting;
    } elseif (in_array($key, ['email_from'])) {
        $grouped_settings['email'][] = $setting;
    } else {
        $grouped_settings['other'][] = $setting;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Admin - <?php echo SITE_NAME; ?></title>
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
        
        .settings-container {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .settings-section {
            padding: 2rem;
            border-bottom: 1px solid #eee;
        }
        
        .settings-section:last-child {
            border-bottom: none;
        }
        
        .section-title {
            font-size: 1.3rem;
            margin-bottom: 1.5rem;
            color: var(--primary-color);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-color);
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            font-size: 1rem;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        .help-text {
            font-size: 0.875rem;
            color: #666;
            margin-top: 0.25rem;
        }
        
        .password-field {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #666;
            cursor: pointer;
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
                    <a href="products.php">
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
                    <a href="settings.php" class="active">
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
                <h1 style="margin: 0; font-size: 2rem;">Settings</h1>
                <p style="margin: 0.5rem 0 0; color: #666;">Configure your website settings</p>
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
            
            <form method="POST">
                <div class="settings-container">
                    <!-- General Settings -->
                    <div class="settings-section">
                        <h3 class="section-title">
                            <i class="fas fa-globe"></i> General Settings
                        </h3>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="site_name">Site Name</label>
                                <input type="text" id="site_name" name="site_name" class="form-control" 
                                       value="<?php echo htmlspecialchars($settings['site_name'] ?? ''); ?>">
                                <div class="help-text">Your website name</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="currency">Default Currency</label>
                                <select id="currency" name="currency" class="form-control">
                                    <option value="BDT" <?php echo (isset($settings['currency']) && $settings['currency'] === 'BDT') ? 'selected' : ''; ?>>
                                        BDT - Bangladeshi Taka
                                    </option>
                                    <option value="USD" <?php echo (isset($settings['currency']) && $settings['currency'] === 'USD') ? 'selected' : ''; ?>>
                                        USD - US Dollar
                                    </option>
                                    <option value="EUR" <?php echo (isset($settings['currency']) && $settings['currency'] === 'EUR') ? 'selected' : ''; ?>>
                                        EUR - Euro
                                    </option>
                                </select>
                                <div class="help-text">Default currency for prices</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="tax_rate">Tax Rate (%)</label>
                                <input type="number" id="tax_rate" name="tax_rate" class="form-control" 
                                       value="<?php echo htmlspecialchars($settings['tax_rate'] ?? '0'); ?>" 
                                       step="0.01" min="0" max="100">
                                <div class="help-text">Tax percentage for orders</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Content Management -->
                    <div class="settings-section">
                        <h3 class="section-title">
                            <i class="fas fa-edit"></i> Content Management
                        </h3>
                        
                        <div class="form-grid">
                            <div class="form-group full-width">
                                <label for="about_us">About Us Title</label>
                                <input type="text" id="about_us" name="about_us" class="form-control" 
                                       value="<?php echo htmlspecialchars($settings['about_us'] ?? 'About Sirajganj Door and Furniture'); ?>">
                                <div class="help-text">Main title for About Us section</div>
                            </div>
                            
                            <div class="form-group full-width">
                                <label for="about_description">About Us Description</label>
                                <textarea id="about_description" name="about_description" class="form-control" 
                                          rows="4"><?php echo htmlspecialchars($settings['about_description'] ?? 'We are your trusted partner for premium quality doors and furniture designs in Sirajganj.'); ?></textarea>
                                <div class="help-text">Detailed description of your business</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Contact Information -->
                    <div class="settings-section">
                        <h3 class="section-title">
                            <i class="fas fa-phone"></i> Contact Information
                        </h3>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="contact_phone">Phone Number</label>
                                <input type="tel" id="contact_phone" name="contact_phone" class="form-control" 
                                       value="<?php echo htmlspecialchars($settings['contact_phone'] ?? '+880 1234-567890'); ?>">
                                <div class="help-text">Your business phone number</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="contact_email">Contact Email</label>
                                <input type="email" id="contact_email" name="contact_email" class="form-control" 
                                       value="<?php echo htmlspecialchars($settings['contact_email'] ?? 'info@sirajganj.com'); ?>">
                                <div class="help-text">Public contact email address</div>
                            </div>
                            
                            <div class="form-group full-width">
                                <label for="contact_address">Business Address</label>
                                <textarea id="contact_address" name="contact_address" class="form-control" 
                                          rows="3"><?php echo htmlspecialchars($settings['contact_address'] ?? 'Sirajganj, Bangladesh'); ?></textarea>
                                <div class="help-text">Your physical business address</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Categories Management -->
                    <div class="settings-section">
                        <h3 class="section-title">
                            <i class="fas fa-tags"></i> Categories Management
                        </h3>
                        
                        <div style="margin-bottom: 2rem;">
                            <h4 style="margin-bottom: 1rem;">Add New Category</h4>
                            <form method="POST" style="display: flex; gap: 1rem; align-items: end; flex-wrap: wrap;">
                                <div style="flex: 1; min-width: 200px;">
                                    <label for="category_name">Category Name</label>
                                    <input type="text" id="category_name" name="category_name" class="form-control" 
                                           placeholder="Enter category name" required>
                                </div>
                                <div style="flex: 2; min-width: 300px;">
                                    <label for="category_description">Description</label>
                                    <input type="text" id="category_description" name="category_description" class="form-control" 
                                           placeholder="Category description">
                                </div>
                                <button type="submit" name="add_category" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Add Category
                                </button>
                            </form>
                        </div>
                        
                        <div>
                            <h4 style="margin-bottom: 1rem;">Existing Categories</h4>
                            <?php if (count($categories) > 0): ?>
                                <div style="display: grid; gap: 0.5rem;">
                                    <?php foreach ($categories as $category): ?>
                                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 1rem; background: #f8f9fa; border-radius: var(--border-radius);">
                                            <div>
                                                <strong><?php echo htmlspecialchars($category['name']); ?></strong>
                                                <?php if (!empty($category['description'])): ?>
                                                    <div style="font-size: 0.875rem; color: #666;"><?php echo htmlspecialchars($category['description']); ?></div>
                                                <?php endif; ?>
                                            </div>
                                            <div style="display: flex; gap: 0.5rem; align-items: center;">
                                                <span style="font-size: 0.875rem; color: #666;">
                                                    <?php 
                                                    $query = "SELECT COUNT(*) FROM products WHERE category_id = :id";
                                                    $stmt = $db->prepare($query);
                                                    $stmt->bindParam(':id', $category['id']);
                                                    $stmt->execute();
                                                    $count = $stmt->fetchColumn();
                                                    echo $count . ' products';
                                                    ?>
                                                </span>
                                                <?php if ($count == 0): ?>
                                                    <a href="?delete_category=<?php echo $category['id']; ?>" 
                                                       class="btn btn-danger btn-sm"
                                                       onclick="return confirm('Are you sure you want to delete this category?')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p style="color: #666; text-align: center; padding: 2rem;">No categories found. Add your first category above.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Payment Settings -->
                    <div class="settings-section">
                        <h3 class="section-title">
                            <i class="fas fa-credit-card"></i> Payment Gateway Settings
                        </h3>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="stripe_public_key">Stripe Public Key</label>
                                <div class="password-field">
                                    <input type="text" id="stripe_public_key" name="stripe_public_key" class="form-control" 
                                           value="<?php echo htmlspecialchars($settings['stripe_public_key'] ?? ''); ?>">
                                    <button type="button" class="toggle-password" onclick="toggleFieldVisibility('stripe_public_key')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="help-text">Your Stripe public key</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="stripe_secret_key">Stripe Secret Key</label>
                                <div class="password-field">
                                    <input type="password" id="stripe_secret_key" name="stripe_secret_key" class="form-control" 
                                           value="<?php echo htmlspecialchars($settings['stripe_secret_key'] ?? ''); ?>">
                                    <button type="button" class="toggle-password" onclick="toggleFieldVisibility('stripe_secret_key')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="help-text">Your Stripe secret key (keep secure)</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="razorpay_key_id">Razorpay Key ID</label>
                                <div class="password-field">
                                    <input type="text" id="razorpay_key_id" name="razorpay_key_id" class="form-control" 
                                           value="<?php echo htmlspecialchars($settings['razorpay_key_id'] ?? ''); ?>">
                                    <button type="button" class="toggle-password" onclick="toggleFieldVisibility('razorpay_key_id')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="help-text">Your Razorpay key ID</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="razorpay_key_secret">Razorpay Key Secret</label>
                                <div class="password-field">
                                    <input type="password" id="razorpay_key_secret" name="razorpay_key_secret" class="form-control" 
                                           value="<?php echo htmlspecialchars($settings['razorpay_key_secret'] ?? ''); ?>">
                                    <button type="button" class="toggle-password" onclick="toggleFieldVisibility('razorpay_key_secret')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="help-text">Your Razorpay key secret (keep secure)</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Email Settings -->
                    <div class="settings-section">
                        <h3 class="section-title">
                            <i class="fas fa-envelope"></i> Email Settings
                        </h3>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="email_from">From Email Address</label>
                                <input type="email" id="email_from" name="email_from" class="form-control" 
                                       value="<?php echo htmlspecialchars($settings['email_from'] ?? ''); ?>">
                                <div class="help-text">Email address for sending notifications</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Save Button -->
                    <div class="settings-section">
                        <button type="submit" name="update_settings" class="btn btn-primary" style="padding: 0.75rem 2rem;">
                            <i class="fas fa-save"></i> Save Settings
                        </button>
                    </div>
                </div>
            </form>
        </main>
    </div>
    
    <script src="../assets/js/script.js"></script>
    <script>
        function toggleFieldVisibility(fieldId) {
            const field = document.getElementById(fieldId);
            const button = field.nextElementSibling;
            const icon = button.querySelector('i');
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.className = 'fas fa-eye-slash';
            } else {
                field.type = 'password';
                icon.className = 'fas fa-eye';
            }
        }
    </script>
</body>
</html>
