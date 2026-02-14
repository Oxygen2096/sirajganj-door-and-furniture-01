<?php
require_once 'config/config.php';

// Check if user is logged in
if (!is_logged_in()) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    redirect('auth/login.php');
}

// Get cart items
$query = "SELECT c.*, p.title, p.price, p.screenshots, p.status 
          FROM cart c 
          JOIN products p ON c.product_id = p.id 
          WHERE c.user_id = :user_id AND p.status = 'active'";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$subtotal = 0;
$tax_rate = floatval($settings['tax_rate'] ?? 0);
$tax_amount = 0;
$total = 0;

foreach ($cart_items as $item) {
    $item_total = $item['price'] * $item['quantity'];
    $subtotal += $item_total;
}

$tax_amount = $subtotal * ($tax_rate / 100);
$total = $subtotal + $tax_amount;

// Handle cart updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_cart'])) {
        foreach ($_POST['quantities'] as $cart_id => $quantity) {
            $quantity = (int)$quantity;
            if ($quantity > 0) {
                $query = "UPDATE cart SET quantity = :quantity WHERE id = :cart_id AND user_id = :user_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':quantity', $quantity);
                $stmt->bindParam(':cart_id', $cart_id);
                $stmt->bindParam(':user_id', $_SESSION['user_id']);
                $stmt->execute();
            }
        }
        redirect('cart.php');
    } elseif (isset($_POST['remove_item'])) {
        $cart_id = (int)$_POST['cart_id'];
        $query = "DELETE FROM cart WHERE id = :cart_id AND user_id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':cart_id', $cart_id);
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->execute();
        redirect('cart.php');
    } elseif (isset($_POST['clear_cart'])) {
        $query = "DELETE FROM cart WHERE user_id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->execute();
        redirect('cart.php');
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .cart-page {
            padding: 2rem 0;
            min-height: calc(100vh - 200px);
        }
        
        .cart-container {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 2rem;
        }
        
        .cart-items {
            background: var(--card-bg, white);
            border-radius: var(--border-radius);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .cart-header {
            background: var(--primary-color);
            color: white;
            padding: 1.5rem;
            font-size: 1.2rem;
            font-weight: 500;
        }
        
        .cart-item {
            display: grid;
            grid-template-columns: 100px 1fr auto;
            gap: 1.5rem;
            padding: 1.5rem;
            border-bottom: 1px solid #eee;
            align-items: center;
        }
        
        .cart-item:last-child {
            border-bottom: none;
        }
        
        .cart-item-image {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: var(--border-radius);
        }
        
        .cart-item-details h3 {
            margin: 0 0 0.5rem 0;
            font-size: 1.1rem;
            color: var(--text-color);
        }
        
        .cart-item-price {
            font-size: 1.2rem;
            color: var(--secondary-color);
            font-weight: bold;
            margin: 0.5rem 0;
        }
        
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .quantity-input {
            width: 60px;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            text-align: center;
        }
        
        .cart-summary {
            background: var(--card-bg, white);
            border-radius: var(--border-radius);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            padding: 2rem;
            height: fit-content;
            position: sticky;
            top: 100px;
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
        
        .empty-cart {
            text-align: center;
            padding: 3rem;
            color: #666;
        }
        
        .empty-cart i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 1rem;
        }
        
        .cart-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        @media (max-width: 768px) {
            .cart-container {
                grid-template-columns: 1fr;
            }
            
            .cart-item {
                grid-template-columns: 80px 1fr;
                gap: 1rem;
            }
            
            .cart-item-image {
                width: 80px;
                height: 80px;
            }
            
            .cart-item-actions {
                grid-column: 1 / -1;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            
            .cart-summary {
                position: static;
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

    <!-- Cart Page -->
    <section class="cart-page">
        <div class="container">
            <h1 style="margin-bottom: 2rem;">Shopping Cart</h1>
            
            <?php if (count($cart_items) > 0): ?>
            <div class="cart-container">
                <!-- Cart Items -->
                <div>
                    <div class="cart-items">
                        <div class="cart-header">
                            <i class="fas fa-shopping-cart"></i> Your Items
                        </div>
                        
                        <form method="POST">
                            <?php foreach ($cart_items as $item): ?>
                                <?php 
                                $screenshots = json_decode($item['screenshots'] ?? '[]', true);
                                $image = !empty($screenshots) ? $screenshots[0] : 'default-product.jpg';
                                $item_total = $item['price'] * $item['quantity'];
                                ?>
                                <div class="cart-item">
                                    <img src="uploads/products/<?php echo htmlspecialchars($image); ?>" 
                                         alt="<?php echo htmlspecialchars($item['title']); ?>" 
                                         class="cart-item-image">
                                    
                                    <div class="cart-item-details">
                                        <h3><?php echo htmlspecialchars($item['title']); ?></h3>
                                        <div class="cart-item-price">
                                            <?php echo format_price($item['price'], $settings['currency'] ?? 'USD'); ?>
                                        </div>
                                        <div class="quantity-controls">
                                            <label style="margin-right: 0.5rem;">Quantity:</label>
                                            <input type="number" name="quantities[<?php echo $item['id']; ?>]" 
                                                   class="quantity-input" value="<?php echo $item['quantity']; ?>" 
                                                   min="1" max="10">
                                        </div>
                                    </div>
                                    
                                    <div class="cart-item-actions">
                                        <div style="text-align: right;">
                                            <div style="font-weight: bold; font-size: 1.1rem;">
                                                <?php echo format_price($item_total, $settings['currency'] ?? 'USD'); ?>
                                            </div>
                                        </div>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="cart_id" value="<?php echo $item['id']; ?>">
                                            <button type="submit" name="remove_item" class="btn btn-danger btn-sm">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                            <div style="padding: 1.5rem; border-top: 1px solid #eee;">
                                <div class="cart-actions">
                                    <button type="submit" name="update_cart" class="btn btn-secondary">
                                        <i class="fas fa-sync"></i> Update Cart
                                    </button>
                                    <button type="submit" name="clear_cart" class="btn btn-danger" 
                                            onclick="return confirm('Are you sure you want to clear your cart?')">
                                        <i class="fas fa-trash"></i> Clear Cart
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Cart Summary -->
                <div class="cart-summary">
                    <h3 style="margin-bottom: 1.5rem;">Order Summary</h3>
                    
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span><?php echo format_price($subtotal, $settings['currency'] ?? 'USD'); ?></span>
                    </div>
                    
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
                    
                    <a href="checkout.php" class="btn btn-primary" style="width: 100%; padding: 1rem; font-size: 1.1rem;">
                        <i class="fas fa-credit-card"></i> Proceed to Checkout
                    </a>
                    
                    <div style="margin-top: 1.5rem; text-align: center;">
                        <a href="products.php" style="color: var(--accent-color); text-decoration: none;">
                            <i class="fas fa-arrow-left"></i> Continue Shopping
                        </a>
                    </div>
                    
                    <div style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid #eee;">
                        <div style="display: flex; align-items: center; gap: 0.5rem; color: #666; font-size: 0.9rem; margin-bottom: 0.5rem;">
                            <i class="fas fa-shield-alt" style="color: var(--success-color);"></i>
                            <span>Secure Checkout</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.5rem; color: #666; font-size: 0.9rem;">
                            <i class="fas fa-lock" style="color: var(--accent-color);"></i>
                            <span>SSL Encrypted</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php else: ?>
            <!-- Empty Cart -->
            <div class="empty-cart">
                <i class="fas fa-shopping-cart"></i>
                <h2>Your cart is empty</h2>
                <p>Looks like you haven't added any products to your cart yet.</p>
                <div style="margin-top: 2rem;">
                    <a href="products.php" class="btn btn-primary">
                        <i class="fas fa-shopping-bag"></i> Start Shopping
                    </a>
                </div>
            </div>
            <?php endif; ?>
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

    <!-- Mobile Bottom Navigation -->
    <nav class="bottom-nav">
        <ul class="bottom-nav-items">
            <li class="bottom-nav-item">
                <a href="products.php">
                    <i class="fas fa-box"></i>
                    <span>Products</span>
                </a>
            </li>
            <li class="bottom-nav-item">
                <a href="cart.php" class="active">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Cart</span>
                </a>
            </li>
            <li class="bottom-nav-item">
                <a href="auth/profile.php">
                    <i class="fas fa-user"></i>
                    <span>Profile</span>
                </a>
            </li>
        </ul>
    </nav>

    <script src="assets/js/script.js"></script>
    <script>
        // Quantity validation
        document.querySelectorAll('.quantity-input').forEach(input => {
            input.addEventListener('change', function() {
                if (this.value < 1) this.value = 1;
                if (this.value > 10) this.value = 10;
            });
        });
    </script>
</body>
</html>
