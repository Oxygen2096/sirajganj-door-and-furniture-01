<?php
require_once 'config/config.php';

// Check if user is logged in
if (!is_logged_in()) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    redirect('auth/login.php');
}

// Get cart items
$query = "SELECT c.*, p.title, p.price, p.screenshots 
          FROM cart c 
          JOIN products p ON c.product_id = p.id 
          WHERE c.user_id = :user_id AND p.status = 'active'";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Redirect to cart if empty
if (empty($cart_items)) {
    redirect('cart.php');
}

// Calculate totals
$subtotal = 0;
$tax_rate = floatval($settings['tax_rate'] ?? 0);
$tax_amount = 0;
$discount_amount = 0;
$total = 0;

foreach ($cart_items as $item) {
    $item_total = $item['price'] * $item['quantity'];
    $subtotal += $item_total;
}

$tax_amount = $subtotal * ($tax_rate / 100);

// Handle coupon
$coupon_code = '';
$coupon_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_coupon'])) {
    $coupon_code = strtoupper(trim($_POST['coupon_code']));
    
    if (!empty($coupon_code)) {
        // Check coupon validity
        $query = "SELECT * FROM coupons 
                  WHERE code = :code AND status = 'active' 
                  AND (expires_at IS NULL OR expires_at > NOW())";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':code', $coupon_code);
        $stmt->execute();
        $coupon = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($coupon) {
            if ($subtotal >= $coupon['min_amount']) {
                if ($coupon['max_uses'] === null || $coupon['used_count'] < $coupon['max_uses']) {
                    if ($coupon['discount_type'] === 'percentage') {
                        $discount_amount = $subtotal * ($coupon['discount_value'] / 100);
                    } else {
                        $discount_amount = $coupon['discount_value'];
                    }
                    
                    // Don't allow discount to exceed subtotal
                    $discount_amount = min($discount_amount, $subtotal);
                } else {
                    $coupon_error = 'Coupon has reached maximum uses';
                }
            } else {
                $coupon_error = 'Minimum order amount is ' . format_price($coupon['min_amount']);
            }
        } else {
            $coupon_error = 'Invalid coupon code';
        }
    }
}

$total = $subtotal + $tax_amount - $discount_amount;

// Get user information
$query = "SELECT * FROM users WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Process order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    // Validate required fields
    $required_fields = ['full_name', 'email', 'phone', 'address'];
    $missing_fields = [];
    
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            $missing_fields[] = $field;
        }
    }
    
    if (empty($missing_fields)) {
        try {
            // Start transaction
            $db->beginTransaction();
            
            // Create order
            $order_status = 'pending';
            $payment_method = $_POST['payment_method'];
            $transaction_id = uniqid('TXN_');
            $customer_name = sanitize_input($_POST['full_name']);
            $customer_email = sanitize_input($_POST['email']);
            $customer_phone = sanitize_input($_POST['phone']);
            $delivery_address = sanitize_input($_POST['address']);
            $order_notes = sanitize_input($_POST['notes'] ?? '');
            
            $query = "INSERT INTO orders (user_id, customer_name, customer_email, customer_phone, delivery_address, order_notes, 
                      total_amount, status, payment_method, transaction_id, payment_status, coupon_code, discount_amount, tax_amount) 
                      VALUES (:user_id, :customer_name, :customer_email, :customer_phone, :delivery_address, :order_notes,
                      :total_amount, :status, :payment_method, :transaction_id, :payment_status, :coupon_code, :discount_amount, :tax_amount)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->bindParam(':customer_name', $customer_name);
            $stmt->bindParam(':customer_email', $customer_email);
            $stmt->bindParam(':customer_phone', $customer_phone);
            $stmt->bindParam(':delivery_address', $delivery_address);
            $stmt->bindParam(':order_notes', $order_notes);
            $stmt->bindParam(':total_amount', $total);
            $stmt->bindParam(':status', $order_status);
            $stmt->bindParam(':payment_method', $payment_method);
            $stmt->bindParam(':transaction_id', $transaction_id);
            $stmt->bindParam(':payment_status', $order_status);
            $stmt->bindParam(':coupon_code', $coupon_code);
            $stmt->bindParam(':discount_amount', $discount_amount);
            $stmt->bindParam(':tax_amount', $tax_amount);
            $stmt->execute();
            
            $order_id = $db->lastInsertId();
            
            // Add order items
            foreach ($cart_items as $item) {
                $query = "INSERT INTO order_items (order_id, product_id, price, quantity) 
                          VALUES (:order_id, :product_id, :price, :quantity)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':order_id', $order_id);
                $stmt->bindParam(':product_id', $item['product_id']);
                $stmt->bindParam(':price', $item['price']);
                $stmt->bindParam(':quantity', $item['quantity']);
                $stmt->execute();
            }
            
            // Update coupon usage if used
            if (!empty($coupon_code) && $discount_amount > 0) {
                $query = "UPDATE coupons SET used_count = used_count + 1 WHERE code = :code";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':code', $coupon_code);
                $stmt->execute();
            }
            
            // Clear cart
            $query = "DELETE FROM cart WHERE user_id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->execute();
            
            // Commit transaction
            $db->commit();
            
            // Redirect to order confirmation
            redirect('order_confirmation.php?order_id=' . $order_id);
            
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Failed to place order. Please try again.';
        }
    } else {
        $error = 'Please fill in all required fields';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .checkout-page {
            padding: 2rem 0;
            min-height: calc(100vh - 200px);
        }
        
        .checkout-container {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 2rem;
        }
        
        .checkout-form {
            background: var(--card-bg, white);
            border-radius: var(--border-radius);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            padding: 2rem;
        }
        
        .order-summary {
            background: var(--card-bg, white);
            border-radius: var(--border-radius);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            padding: 2rem;
            height: fit-content;
            position: sticky;
            top: 100px;
        }
        
        .section-title {
            font-size: 1.3rem;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--primary-color);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .coupon-section {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            margin-bottom: 2rem;
        }
        
        .coupon-input-group {
            display: flex;
            gap: 0.5rem;
        }
        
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
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: var(--border-radius);
        }
        
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .payment-method {
            border: 2px solid #ddd;
            border-radius: var(--border-radius);
            padding: 1rem;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .payment-method:hover {
            border-color: var(--accent-color);
        }
        
        .payment-method input {
            margin-bottom: 0.5rem;
        }
        
        .payment-method.selected {
            border-color: var(--accent-color);
            background: #f0f8ff;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }
        
        .summary-row:last-child {
            border-bottom: none;
            margin-bottom: 1.5rem;
            font-size: 1.2rem;
            font-weight: bold;
        }
        
        .discount-row {
            color: var(--success-color);
        }
        
        @media (max-width: 768px) {
            .checkout-container {
                grid-template-columns: 1fr;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .order-summary {
                position: static;
            }
            
            .payment-methods {
                grid-template-columns: 1fr;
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

    <!-- Checkout Page -->
    <section class="checkout-page">
        <div class="container">
            <h1 style="margin-bottom: 2rem;">Checkout</h1>
            
            <div class="checkout-container">
                <!-- Checkout Form -->
                <div class="checkout-form">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" id="checkoutForm">
                        <!-- Billing Information -->
                        <h2 class="section-title">Billing Information</h2>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="full_name" class="form-label">Full Name *</label>
                                <input type="text" id="full_name" name="full_name" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email" id="email" name="email" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="phone" class="form-label">Phone Number *</label>
                                <input type="tel" id="phone" name="phone" class="form-control" 
                                       placeholder="+880 1234-567890" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="city" class="form-label">City</label>
                                <input type="text" id="city" name="city" class="form-control" placeholder="Sirajganj">
                            </div>
                            
                            <div class="form-group full-width">
                                <label for="address" class="form-label">Delivery Address *</label>
                                <textarea id="address" name="address" class="form-control" rows="3" 
                                          placeholder="Enter your full delivery address" required></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="postal_code" class="form-label">Postal Code</label>
                                <input type="text" id="postal_code" name="postal_code" class="form-control" placeholder="6000">
                            </div>
                            
                            <div class="form-group">
                                <label for="notes" class="form-label">Order Notes (Optional)</label>
                                <textarea id="notes" name="notes" class="form-control" rows="2" 
                                          placeholder="Special instructions for delivery"></textarea>
                            </div>
                        </div>
                        
                        <!-- Payment Method -->
                        <h2 class="section-title" style="margin-top: 2rem;">Payment Method</h2>
                        
                        <div class="payment-methods">
                            <div class="payment-method" onclick="selectPayment(this, 'cod')">
                                <input type="radio" name="payment_method" value="cod" id="payment_cod" checked>
                                <label for="payment_cod">
                                    <i class="fas fa-money-bill-wave" style="font-size: 2rem; color: var(--success-color);"></i>
                                    <div>Cash on Delivery</div>
                                </label>
                            </div>
                            
                            <div class="payment-method" onclick="selectPayment(this, 'bkash')">
                                <input type="radio" name="payment_method" value="bkash" id="payment_bkash">
                                <label for="payment_bkash">
                                    <i class="fas fa-mobile-alt" style="font-size: 2rem; color: #e2136e;"></i>
                                    <div>bKash</div>
                                </label>
                            </div>
                            
                            <div class="payment-method" onclick="selectPayment(this, 'nagad')">
                                <input type="radio" name="payment_method" value="nagad" id="payment_nagad">
                                <label for="payment_nagad">
                                    <i class="fas fa-mobile-alt" style="font-size: 2rem; color: #ff6b35;"></i>
                                    <div>Nagad</div>
                                </label>
                            </div>
                        </div>
                        
                        <button type="submit" name="place_order" class="btn btn-primary" style="width: 100%; padding: 1rem; font-size: 1.1rem; margin-top: 2rem;">
                            <i class="fas fa-check"></i> Place Order
                        </button>
                    </form>
                </div>
                
                <!-- Order Summary -->
                <div class="order-summary">
                    <h3 style="margin-bottom: 1.5rem;">Order Summary</h3>
                    
                    <!-- Order Items -->
                    <?php foreach ($cart_items as $item): ?>
                        <?php 
                        $screenshots = json_decode($item['screenshots'] ?? '[]', true);
                        $image = !empty($screenshots) ? $screenshots[0] : 'default-product.jpg';
                        ?>
                        <div class="order-item">
                            <img src="uploads/products/<?php echo htmlspecialchars($image); ?>" 
                                 alt="<?php echo htmlspecialchars($item['title']); ?>" 
                                 class="order-item-image">
                            
                            <div style="flex: 1;">
                                <h4 style="margin: 0 0 0.5rem 0; font-size: 0.9rem;"><?php echo htmlspecialchars($item['title']); ?></h4>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span style="color: #666;">Qty: <?php echo $item['quantity']; ?></span>
                                    <strong><?php echo format_price($item['price'] * $item['quantity'], $settings['currency'] ?? 'USD'); ?></strong>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <!-- Coupon Section -->
                    <div class="coupon-section">
                        <h4 style="margin-bottom: 1rem;">Coupon Code</h4>
                        <form method="POST" style="display: flex; gap: 0.5rem;">
                            <input type="text" name="coupon_code" class="form-control" 
                                   placeholder="Enter coupon code" value="<?php echo htmlspecialchars($coupon_code); ?>">
                            <button type="submit" name="apply_coupon" class="btn btn-secondary">Apply</button>
                        </form>
                        <?php if ($coupon_error): ?>
                            <div style="color: var(--danger-color); font-size: 0.875rem; margin-top: 0.5rem;">
                                <?php echo htmlspecialchars($coupon_error); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Totals -->
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span><?php echo format_price($subtotal, $settings['currency'] ?? 'USD'); ?></span>
                    </div>
                    
                    <?php if ($discount_amount > 0): ?>
                    <div class="summary-row discount-row">
                        <span>Discount:</span>
                        <span>-<?php echo format_price($discount_amount, $settings['currency'] ?? 'USD'); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($tax_rate > 0): ?>
                    <div class="summary-row">
                        <span>Tax (<?php echo $tax_rate; ?>%):</span>
                        <span><?php echo format_price($tax_amount, $settings['currency'] ?? 'USD'); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="summary-row">
                        <span>Total:</span>
                        <span><?php echo format_price($total, $settings['currency'] ?? 'USD'); ?></span>
                    </div>
                    
                    <div style="text-align: center; margin-top: 1.5rem;">
                        <a href="cart.php" style="color: var(--accent-color); text-decoration: none;">
                            <i class="fas fa-arrow-left"></i> Back to Cart
                        </a>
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
    <script>
        // Payment method selection
        function selectPayment(element, method) {
            document.querySelectorAll('.payment-method').forEach(el => {
                el.classList.remove('selected');
            });
            element.classList.add('selected');
            document.getElementById('payment_' + method).checked = true;
        }
        
        // Set initial selected payment method
        document.querySelector('.payment-method').classList.add('selected');
        
        // Form validation
        document.getElementById('checkoutForm').addEventListener('submit', function(e) {
            const requiredFields = ['full_name', 'email', 'phone', 'address'];
            let isValid = true;
            
            requiredFields.forEach(fieldId => {
                const field = document.getElementById(fieldId);
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = '#e74c3c';
                } else {
                    field.style.borderColor = '';
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields');
            }
        });
    </script>
</body>
</html>
