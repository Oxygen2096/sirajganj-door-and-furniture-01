<?php
require_once 'config/config.php';

// Get product ID
$product_id = $_GET['id'] ?? '';
if (empty($product_id) || !is_numeric($product_id)) {
    redirect('products.php');
}

// Get product details
$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          WHERE p.id = :id AND p.status = 'active'";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $product_id);
$stmt->execute();
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    redirect('products.php');
}

// Get related products
$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          WHERE p.id != :product_id AND p.status = 'active' 
          AND (p.category_id = :category_id OR p.featured = 1)
          ORDER BY p.featured DESC, RAND() 
          LIMIT 6";
$stmt = $db->prepare($query);
$stmt->bindParam(':product_id', $product_id);
$stmt->bindParam(':category_id', $product['category_id']);
$stmt->execute();
$related_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle add to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if (!is_logged_in()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        redirect('auth/login.php');
    }
    
    $quantity = (int)$_POST['quantity'];
    if ($quantity < 1) $quantity = 1;
    
    // Add to cart database
    $query = "INSERT INTO cart (user_id, product_id, quantity) 
              VALUES (:user_id, :product_id, :quantity)
              ON DUPLICATE KEY UPDATE quantity = quantity + :quantity";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->bindParam(':product_id', $product_id);
    $stmt->bindParam(':quantity', $quantity);
    
    if ($stmt->execute()) {
        $message = 'Product added to cart successfully!';
    } else {
        $error = 'Failed to add product to cart';
    }
}

// Parse screenshots
$screenshots = json_decode($product['screenshots'] ?? '[]', true);
if (empty($screenshots)) {
    $screenshots = ['default-product.jpg'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['title']); ?> - <?php echo SITE_NAME; ?></title>
    <meta name="description" content="<?php echo htmlspecialchars(substr($product['description'], 0, 160)); ?>">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .product-detail {
            padding: 2rem 0;
        }
        
        .product-gallery {
            display: grid;
            grid-template-columns: 1fr 100px;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .main-image {
            border-radius: var(--border-radius);
            overflow: hidden;
            background: #f8f9fa;
        }
        
        .main-image img {
            width: 100%;
            height: 400px;
            object-fit: contain;
        }
        
        .thumbnail-list {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .thumbnail {
            border-radius: var(--border-radius);
            overflow: hidden;
            cursor: pointer;
            border: 2px solid transparent;
            transition: var(--transition);
        }
        
        .thumbnail.active,
        .thumbnail:hover {
            border-color: var(--accent-color);
        }
        
        .thumbnail img {
            width: 100%;
            height: 80px;
            object-fit: cover;
        }
        
        .product-info {
            margin-bottom: 2rem;
        }
        
        .product-title {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: var(--text-color);
        }
        
        .product-meta {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        
        .category-badge {
            background: var(--secondary-color);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
        }
        
        .product-price {
            font-size: 2.5rem;
            color: var(--secondary-color);
            font-weight: bold;
            margin-bottom: 1.5rem;
        }
        
        .product-description {
            line-height: 1.8;
            color: var(--text-color);
            margin-bottom: 2rem;
        }
        
        .purchase-section {
            background: var(--card-bg, white);
            padding: 2rem;
            border-radius: var(--border-radius);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .quantity-input {
            width: 80px;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            text-align: center;
        }
        
        .action-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .related-products {
            margin-top: 4rem;
        }
        
        .section-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .section-header h2 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        @media (max-width: 768px) {
            .product-gallery {
                grid-template-columns: 1fr;
            }
            
            .thumbnail-list {
                flex-direction: row;
                overflow-x: auto;
                padding-bottom: 0.5rem;
            }
            
            .thumbnail {
                min-width: 80px;
            }
            
            .product-title {
                font-size: 1.5rem;
            }
            
            .product-price {
                font-size: 2rem;
            }
            
            .action-buttons {
                grid-template-columns: 1fr;
            }
            
            .main-image img {
                height: 300px;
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

    <!-- Product Detail -->
    <section class="product-detail">
        <div class="container">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 3rem; margin-bottom: 3rem;">
                <!-- Product Gallery -->
                <div>
                    <div class="product-gallery">
                        <div class="main-image">
                            <img id="mainImage" src="uploads/products/<?php echo htmlspecialchars($screenshots[0]); ?>" 
                                 alt="<?php echo htmlspecialchars($product['title']); ?>">
                        </div>
                        <div class="thumbnail-list">
                            <?php foreach ($screenshots as $index => $screenshot): ?>
                                <div class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>" 
                                     onclick="changeImage('<?php echo htmlspecialchars($screenshot); ?>', this)">
                                    <img src="uploads/products/<?php echo htmlspecialchars($screenshot); ?>" 
                                         alt="Screenshot <?php echo $index + 1; ?>">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Product Info -->
                <div class="product-info">
                    <?php if ($product['featured']): ?>
                        <div style="margin-bottom: 1rem;">
                            <span style="background: var(--warning-color); color: white; padding: 0.5rem 1rem; border-radius: 20px;">
                                <i class="fas fa-star"></i> Featured Product
                            </span>
                        </div>
                    <?php endif; ?>
                    
                    <h1 class="product-title"><?php echo htmlspecialchars($product['title']); ?></h1>
                    
                    <div class="product-meta">
                        <span class="category-badge">
                            <i class="fas fa-tag"></i> <?php echo htmlspecialchars($product['category_name'] ?? 'General'); ?>
                        </span>
                        <span style="color: #666;">
                            <i class="fas fa-download"></i> <?php echo $product['download_count']; ?> downloads
                        </span>
                    </div>
                    
                    <div class="product-price">
                        <?php echo format_price($product['price'], $settings['currency'] ?? 'USD'); ?>
                    </div>
                    
                    <div class="product-description">
                        <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                    </div>
                    
                    <!-- Purchase Section -->
                    <div class="purchase-section">
                        <?php if (isset($message)): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="quantity-selector">
                                <label style="font-weight: 500;">Quantity:</label>
                                <input type="number" name="quantity" class="quantity-input" value="1" min="1" max="10">
                            </div>
                            
                            <div class="action-buttons">
                                <button type="submit" name="add_to_cart" class="btn btn-secondary">
                                    <i class="fas fa-cart-plus"></i> Add to Cart
                                </button>
                                <button type="button" onclick="buyNow()" class="btn btn-primary">
                                    <i class="fas fa-bolt"></i> Buy Now
                                </button>
                            </div>
                        </form>
                        
                        <div style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #eee;">
                            <div style="display: flex; align-items: center; gap: 1rem; color: #666;">
                                <i class="fas fa-shield-alt" style="color: var(--success-color);"></i>
                                <span>Secure Payment</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 1rem; color: #666; margin-top: 0.5rem;">
                                <i class="fas fa-download" style="color: var(--accent-color);"></i>
                                <span>Instant Download</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 1rem; color: #666; margin-top: 0.5rem;">
                                <i class="fas fa-headset" style="color: var(--warning-color);"></i>
                                <span>24/7 Support</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Related Products -->
            <?php if (count($related_products) > 0): ?>
            <section class="related-products">
                <div class="section-header">
                    <h2>Related Products</h2>
                    <p>You might also like these products</p>
                </div>
                
                <div class="products-grid">
                    <?php foreach ($related_products as $related): ?>
                        <?php 
                        $related_screenshots = json_decode($related['screenshots'] ?? '[]', true);
                        $related_image = !empty($related_screenshots) ? $related_screenshots[0] : 'default-product.jpg';
                        ?>
                        <div class="product-card">
                            <img src="uploads/products/<?php echo htmlspecialchars($related_image); ?>" 
                                 alt="<?php echo htmlspecialchars($related['title']); ?>" 
                                 class="product-image">
                            
                            <div class="product-content">
                                <div style="margin-bottom: 0.5rem;">
                                    <span style="background: var(--secondary-color); color: white; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.8rem;">
                                        <?php echo htmlspecialchars($related['category_name'] ?? 'General'); ?>
                                    </span>
                                </div>
                                
                                <h3 class="product-title"><?php echo htmlspecialchars($related['title']); ?></h3>
                                <p class="product-description"><?php echo substr(htmlspecialchars($related['description']), 0, 80) . '...'; ?></p>
                                
                                <div class="product-price">
                                    <?php echo format_price($related['price'], $settings['currency'] ?? 'USD'); ?>
                                </div>
                                
                                <div class="product-actions" style="display: flex; gap: 0.5rem;">
                                    <a href="product.php?id=<?php echo $related['id']; ?>" class="btn btn-primary" style="flex: 1;">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <button onclick="addToCart(<?php echo $related['id']; ?>)" class="btn btn-secondary" style="flex: 1;">
                                        <i class="fas fa-cart-plus"></i> Add
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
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

    <!-- Cart Sidebar -->
    <div class="cart-sidebar" id="cartSidebar">
        <div class="cart-header">
            <h3>Shopping Cart</h3>
            <button onclick="toggleCart()" style="background: none; border: none; color: white; font-size: 1.5rem; cursor: pointer;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="cart-items" id="cartItems">
            <p class="text-center">Your cart is empty</p>
        </div>
        <div class="cart-footer">
            <div style="display: flex; justify-content: space-between; margin-bottom: 1rem;">
                <strong>Total:</strong>
                <strong id="cartTotal">$0.00</strong>
            </div>
            <a href="cart.php" class="btn btn-primary" style="width: 100%;">Checkout</a>
        </div>
    </div>

    <!-- Theme Toggle Button -->
    <button class="theme-toggle" id="themeToggle" onclick="toggleTheme()" title="Toggle theme">
        🌙
    </button>

    <!-- Mobile Bottom Navigation -->
    <nav class="bottom-nav">
        <ul class="bottom-nav-items">
            <li class="bottom-nav-item">
                <a href="index.php">
                    <i class="fas fa-home"></i>
                    <span>Home</span>
                </a>
            </li>
            <li class="bottom-nav-item">
                <a href="products.php">
                    <i class="fas fa-box"></i>
                    <span>Products</span>
                </a>
            </li>
            <li class="bottom-nav-item">
                <a href="#" onclick="toggleCart(); return false;">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Cart</span>
                </a>
            </li>
            <li class="bottom-nav-item">
                <a href="<?php echo is_logged_in() ? 'auth/profile.php' : 'auth/login.php'; ?>">
                    <i class="fas fa-user"></i>
                    <span>Profile</span>
                </a>
            </li>
        </ul>
    </nav>

    <script src="assets/js/script.js"></script>
    <script>
        // Image gallery functionality
        function changeImage(imageSrc, thumbnail) {
            document.getElementById('mainImage').src = 'uploads/products/' + imageSrc;
            
            // Update active thumbnail
            document.querySelectorAll('.thumbnail').forEach(thumb => {
                thumb.classList.remove('active');
            });
            thumbnail.classList.add('active');
        }
        
        // Buy now functionality
        function buyNow() {
            <?php if (!is_logged_in()): ?>
                // Redirect to login if not logged in
                window.location.href = 'auth/login.php';
            <?php else: ?>
                // Add to cart and redirect to checkout
                const form = document.querySelector('form');
                const formData = new FormData(form);
                formData.append('add_to_cart', '1');
                
                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                }).then(() => {
                    window.location.href = 'cart.php';
                });
            <?php endif; ?>
        }
        
        // Quantity validation
        document.querySelector('.quantity-input').addEventListener('change', function() {
            if (this.value < 1) this.value = 1;
            if (this.value > 10) this.value = 10;
        });
    </script>
</body>
</html>
