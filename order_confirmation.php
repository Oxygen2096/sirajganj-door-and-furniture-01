<?php
require_once 'config/config.php';

// Check if user is logged in
if (!is_logged_in()) {
    redirect('auth/login.php');
}

// Get order ID
$order_id = $_GET['order_id'] ?? '';
if (empty($order_id) || !is_numeric($order_id)) {
    redirect('products.php');
}

// Get order details
$query = "SELECT o.*, u.name as customer_name, u.email as customer_email 
          FROM orders o 
          LEFT JOIN users u ON o.user_id = u.id 
          WHERE o.id = :id AND o.user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $order_id);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    redirect('products.php');
}

// Get order items
$query = "SELECT oi.*, p.title, p.screenshots, p.file_path 
          FROM order_items oi 
          JOIN products p ON oi.product_id = p.id 
          WHERE oi.order_id = :order_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':order_id', $order_id);
$stmt->execute();
$order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Generate download links for completed orders
$download_links = [];
if ($order['status'] === 'completed') {
    foreach ($order_items as $item) {
        if (!empty($item['file_path'])) {
            // Generate download token
            $token = bin2hex(random_bytes(16));
            $expires = date('Y-m-d H:i:s', strtotime('+7 days'));
            
            // Store download token
            $query = "INSERT INTO downloads (user_id, product_id, order_id, download_token, expires_at) 
                      VALUES (:user_id, :product_id, :order_id, :token, :expires_at)
                      ON DUPLICATE KEY UPDATE download_token = :token, expires_at = :expires_at";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->bindParam(':product_id', $item['product_id']);
            $stmt->bindParam(':order_id', $order_id);
            $stmt->bindParam(':token', $token);
            $stmt->bindParam(':expires_at', $expires);
            $stmt->execute();
            
            $download_links[$item['product_id']] = $token;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .confirmation-page {
            padding: 2rem 0;
            min-height: calc(100vh - 200px);
        }
        
        .confirmation-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .success-message {
            background: linear-gradient(135deg, var(--success-color), #27ae60);
            color: white;
            padding: 3rem 2rem;
            border-radius: var(--border-radius);
            text-align: center;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(39, 174, 96, 0.3);
        }
        
        .success-message i {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
        
        .success-message h1 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        
        .order-details {
            background: var(--card-bg, white);
            border-radius: var(--border-radius);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #eee;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .order-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary-color);
        }
        
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-completed { background: #d4edda; color: #155724; }
        .status-processing { background: #cce5ff; color: #004085; }
        
        .order-item {
            display: flex;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid #eee;
        }
        
        .order-item:last-child {
            border-bottom: none;
        }
        
        .order-item-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: var(--border-radius);
        }
        
        .order-item-details {
            flex: 1;
        }
        
        .order-item-title {
            font-weight: 500;
            margin-bottom: 0.5rem;
        }
        
        .download-btn {
            background: var(--success-color);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: var(--transition);
        }
        
        .download-btn:hover {
            background: #229954;
            transform: translateY(-2px);
        }
        
        .order-summary {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            margin-top: 2rem;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        
        .summary-row:last-child {
            font-weight: bold;
            font-size: 1.2rem;
            padding-top: 0.5rem;
            border-top: 2px solid #ddd;
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }
        
        @media (max-width: 768px) {
            .order-header {
                flex-direction: column;
                text-align: center;
            }
            
            .order-item {
                flex-direction: column;
                text-align: center;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <nav class="navbar">
                <a href="index.php" class="logo">
                    <i class="fas fa-door-open"></i> <?php echo SITE_NAME; ?>
                </a>
                
                <ul class="nav-links" id="navLinks">
                    <li><a href="products.php">Products</a></li>
                    <li><a href="#categories">Categories</a></li>
                    <li><a href="#about">About</a></li>
                    <li><a href="#contact">Contact</a></li>
                    <?php if (is_logged_in()): ?>
                        <li><a href="auth/profile.php">Profile</a></li>
                        <li><a href="auth/logout.php">Logout</a></li>
                    <?php else: ?>
                        <li><a href="auth/login.php">Login</a></li>
                        <li><a href="auth/signup.php">Sign Up</a></li>
                    <?php endif; ?>
                </ul>
                
                <button class="mobile-menu-toggle" id="mobileMenuToggle">
                    <i class="fas fa-bars"></i>
                </button>
            </nav>
        </div>
    </header>

    <!-- Confirmation Page -->
    <section class="confirmation-page">
        <div class="container">
            <div class="confirmation-container">
                <!-- Success Message -->
                <div class="success-message">
                    <i class="fas fa-check-circle"></i>
                    <h1>Order Placed Successfully!</h1>
                    <p>Thank you for your purchase. Your order has been received and is being processed.</p>
                </div>
                
                <!-- Order Details -->
                <div class="order-details">
                    <div class="order-header">
                        <div>
                            <div class="order-number">Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></div>
                            <p style="margin: 0.5rem 0 0; color: #666;">
                                Placed on <?php echo date('F j, Y \a\t g:i A', strtotime($order['created_at'])); ?>
                            </p>
                        </div>
                        <div>
                            <span class="status-badge status-<?php echo $order['status']; ?>">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Order Items -->
                    <h3 style="margin-bottom: 1.5rem;">Order Items</h3>
                    <?php foreach ($order_items as $item): ?>
                        <?php 
                        $screenshots = json_decode($item['screenshots'] ?? '[]', true);
                        $image = !empty($screenshots) ? $screenshots[0] : 'default-product.jpg';
                        ?>
                        <div class="order-item">
                            <img src="uploads/products/<?php echo htmlspecialchars($image); ?>" 
                                 alt="<?php echo htmlspecialchars($item['title']); ?>" 
                                 class="order-item-image">
                            
                            <div class="order-item-details">
                                <div class="order-item-title"><?php echo htmlspecialchars($item['title']); ?></div>
                                <div style="color: #666; margin-bottom: 0.5rem;">
                                    Quantity: <?php echo $item['quantity']; ?> × 
                                    <?php echo format_price($item['price'], $settings['currency'] ?? 'USD'); ?>
                                </div>
                                <div style="font-weight: bold;">
                                    <?php echo format_price($item['price'] * $item['quantity'], $settings['currency'] ?? 'USD'); ?>
                                </div>
                                
                                <?php if ($order['status'] === 'completed' && !empty($item['file_path']) && isset($download_links[$item['product_id']])): ?>
                                    <div style="margin-top: 1rem;">
                                        <a href="download.php?token=<?php echo $download_links[$item['product_id']]; ?>" 
                                           class="download-btn">
                                            <i class="fas fa-download"></i> Download
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <!-- Order Summary -->
                    <div class="order-summary">
                        <h4 style="margin-bottom: 1rem;">Order Summary</h4>
                        <div class="summary-row">
                            <span>Subtotal:</span>
                            <span><?php echo format_price($order['total_amount'] - $order['tax_amount'] + $order['discount_amount'], $settings['currency'] ?? 'USD'); ?></span>
                        </div>
                        
                        <?php if ($order['discount_amount'] > 0): ?>
                        <div class="summary-row" style="color: var(--success-color);">
                            <span>Discount:</span>
                            <span>-<?php echo format_price($order['discount_amount'], $settings['currency'] ?? 'USD'); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($order['tax_amount'] > 0): ?>
                        <div class="summary-row">
                            <span>Tax:</span>
                            <span><?php echo format_price($order['tax_amount'], $settings['currency'] ?? 'USD'); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="summary-row">
                            <span>Total:</span>
                            <span><?php echo format_price($order['total_amount'], $settings['currency'] ?? 'USD'); ?></span>
                        </div>
                        
                        <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #ddd;">
                            <div><strong>Payment Method:</strong> <?php echo ucfirst($order['payment_method']); ?></div>
                            <div><strong>Transaction ID:</strong> <?php echo htmlspecialchars($order['transaction_id']); ?></div>
                        </div>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="products.php" class="btn btn-primary">
                        <i class="fas fa-shopping-bag"></i> Continue Shopping
                    </a>
                    <a href="auth/profile.php#orders" class="btn btn-secondary">
                        <i class="fas fa-list"></i> View My Orders
                    </a>
                    <button onclick="window.print()" class="btn btn-secondary">
                        <i class="fas fa-print"></i> Print Receipt
                    </button>
                </div>
                
                <!-- Next Steps -->
                <div style="background: #f8f9fa; padding: 2rem; border-radius: var(--border-radius); margin-top: 2rem;">
                    <h3 style="margin-bottom: 1rem;">What happens next?</h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                        <div style="text-align: center;">
                            <i class="fas fa-envelope" style="font-size: 2rem; color: var(--accent-color); margin-bottom: 0.5rem;"></i>
                            <h4>Order Confirmation</h4>
                            <p style="font-size: 0.9rem; color: #666;">You'll receive an email confirmation shortly</p>
                        </div>
                        <div style="text-align: center;">
                            <i class="fas fa-cogs" style="font-size: 2rem; color: var(--warning-color); margin-bottom: 0.5rem;"></i>
                            <h4>Processing</h4>
                            <p style="font-size: 0.9rem; color: #666;">We'll process your order within 24 hours</p>
                        </div>
                        <div style="text-align: center;">
                            <i class="fas fa-download" style="font-size: 2rem; color: var(--success-color); margin-bottom: 0.5rem;"></i>
                            <h4>Download Access</h4>
                            <p style="font-size: 0.9rem; color: #666;">Download links will be available once payment is confirmed</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>About Us</h3>
                    <p>Sirajganj Door and Furniture is your trusted partner for premium quality doors and furniture designs.</p>
                </div>
                
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul>
                        <li><a href="products.php">All Products</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Contact Info</h3>
                    <ul>
                        <li><i class="fas fa-map-marker-alt"></i> Sirajganj, Bangladesh</li>
                        <li><i class="fas fa-phone"></i> +880 1234-567890</li>
                        <li><i class="fas fa-envelope"></i> info@sirajganj.com</li>
                    </ul>
                </div>
            </div>
            
            <div style="text-align: center; padding-top: 2rem; border-top: 1px solid rgba(255,255,255,0.1);">
                <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="assets/js/script.js"></script>
</body>
</html>
