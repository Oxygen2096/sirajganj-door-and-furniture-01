<?php
require_once 'config/config.php';

// Get filter parameters
$category_id = $_GET['category'] ?? '';
$price_range = $_GET['price'] ?? '';
$sort_by = $_GET['sort'] ?? 'created_at';
$search = $_GET['search'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Build query
$where_conditions = ["p.status = 'active'"];
$params = [];

if (!empty($category_id)) {
    $where_conditions[] = "p.category_id = :category_id";
    $params[':category_id'] = $category_id;
}

if (!empty($search)) {
    $where_conditions[] = "(p.title LIKE :search OR p.description LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

if (!empty($price_range)) {
    list($min, $max) = explode('-', $price_range);
    $where_conditions[] = "p.price BETWEEN :min_price AND :max_price";
    $params[':min_price'] = $min;
    $params[':max_price'] = $max;
}

$where_clause = 'WHERE ' . implode(' AND ', $where_conditions);

// Sorting
$sort_options = [
    'created_at' => 'p.created_at DESC',
    'price_low' => 'p.price ASC',
    'price_high' => 'p.price DESC',
    'name_asc' => 'p.title ASC',
    'name_desc' => 'p.title DESC',
    'popular' => 'p.download_count DESC'
];

$order_by = $sort_options[$sort_by] ?? 'p.created_at DESC';

// Get total products count
$count_query = "SELECT COUNT(*) FROM products p $where_clause";
$stmt = $db->prepare($count_query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$total_products = $stmt->fetchColumn();
$total_pages = ceil($total_products / $limit);

// Get products
$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          $where_clause 
          ORDER BY $order_by 
          LIMIT :limit OFFSET :offset";
$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories for filter
$query = "SELECT * FROM categories WHERE status = 'active' ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - <?php echo SITE_NAME; ?></title>
    <meta name="description" content="Browse our collection of premium doors and furniture designs">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
                    <li><a href="products.php" class="active">Products</a></li>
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

    <!-- Page Header -->
    <section class="page-header" style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); color: white; padding: 3rem 0;">
        <div class="container">
            <h1 style="font-size: 2.5rem; margin-bottom: 0.5rem;">Our Products</h1>
            <p style="font-size: 1.2rem; opacity: 0.9;">Discover our premium collection of doors and furniture</p>
        </div>
    </section>

    <!-- Products Section -->
    <section class="products-section" style="padding: 3rem 0;">
        <div class="container">
            <div style="display: grid; grid-template-columns: 250px 1fr; gap: 2rem;">
                
                <!-- Filters Sidebar -->
                <aside class="filters-sidebar" style="background: var(--card-bg, white); padding: 2rem; border-radius: var(--border-radius); box-shadow: 0 5px 15px rgba(0,0,0,0.1); height: fit-content; position: sticky; top: 100px;">
                    <h3 style="margin-bottom: 1.5rem;">Filters</h3>
                    
                    <form method="GET" id="filterForm">
                        <!-- Search -->
                        <div class="form-group">
                            <label class="form-label">Search</label>
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                                   class="form-control" placeholder="Search products...">
                        </div>
                        
                        <!-- Category Filter -->
                        <div class="form-group">
                            <label class="form-label">Category</label>
                            <select name="category" class="form-control">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>" <?php echo $category_id == $category['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Price Range Filter -->
                        <div class="form-group">
                            <label class="form-label">Price Range</label>
                            <select name="price" class="form-control">
                                <option value="">All Prices</option>
                                <option value="0-50" <?php echo $price_range === '0-50' ? 'selected' : ''; ?>>$0 - $50</option>
                                <option value="50-100" <?php echo $price_range === '50-100' ? 'selected' : ''; ?>>$50 - $100</option>
                                <option value="100-200" <?php echo $price_range === '100-200' ? 'selected' : ''; ?>>$100 - $200</option>
                                <option value="200-500" <?php echo $price_range === '200-500' ? 'selected' : ''; ?>>$200 - $500</option>
                                <option value="500-1000" <?php echo $price_range === '500-1000' ? 'selected' : ''; ?>>$500 - $1000</option>
                                <option value="1000-9999" <?php echo $price_range === '1000-9999' ? 'selected' : ''; ?>>$1000+</option>
                            </select>
                        </div>
                        
                        <!-- Sort By -->
                        <div class="form-group">
                            <label class="form-label">Sort By</label>
                            <select name="sort" class="form-control">
                                <option value="created_at" <?php echo $sort_by === 'created_at' ? 'selected' : ''; ?>>Newest First</option>
                                <option value="price_low" <?php echo $sort_by === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                                <option value="price_high" <?php echo $sort_by === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                                <option value="name_asc" <?php echo $sort_by === 'name_asc' ? 'selected' : ''; ?>>Name: A-Z</option>
                                <option value="name_desc" <?php echo $sort_by === 'name_desc' ? 'selected' : ''; ?>>Name: Z-A</option>
                                <option value="popular" <?php echo $sort_by === 'popular' ? 'selected' : ''; ?>>Most Popular</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="width: 100%;">Apply Filters</button>
                        <a href="products.php" class="btn btn-secondary" style="width: 100%; margin-top: 0.5rem; text-align: center;">Clear Filters</a>
                    </form>
                </aside>
                
                <!-- Products Grid -->
                <main class="products-main">
                    <!-- Results Header -->
                    <div style="display: flex; justify-content: between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
                        <div>
                            <h2 style="margin: 0;">Products</h2>
                            <p style="margin: 0.5rem 0 0; color: var(--text-color);">
                                Showing <?php echo count($products); ?> of <?php echo $total_products; ?> products
                            </p>
                        </div>
                        
                        <!-- Mobile Filter Toggle -->
                        <button class="btn btn-primary" onclick="toggleMobileFilters()" style="display: none;">
                            <i class="fas fa-filter"></i> Filters
                        </button>
                    </div>
                    
                    <?php if (count($products) > 0): ?>
                    <div class="products-grid">
                        <?php foreach ($products as $product): ?>
                        <div class="product-card">
                            <?php 
                            $screenshots = json_decode($product['screenshots'] ?? '[]', true);
                            $image = !empty($screenshots) ? $screenshots[0] : 'default-product.jpg';
                            ?>
                            <img src="uploads/products/<?php echo htmlspecialchars($image); ?>" 
                                 alt="<?php echo htmlspecialchars($product['title']); ?>" 
                                 class="product-image">
                            
                            <div class="product-content">
                                <div style="margin-bottom: 0.5rem;">
                                    <span style="background: var(--secondary-color); color: white; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.8rem;">
                                        <?php echo htmlspecialchars($product['category_name'] ?? 'General'); ?>
                                    </span>
                                </div>
                                
                                <h3 class="product-title"><?php echo htmlspecialchars($product['title']); ?></h3>
                                <p class="product-description"><?php echo substr(htmlspecialchars($product['description']), 0, 100) . '...'; ?></p>
                                
                                <div class="product-price">
                                    <?php echo format_price($product['price'], $settings['currency'] ?? 'USD'); ?>
                                </div>
                                
                                <div class="product-actions" style="display: flex; gap: 0.5rem;">
                                    <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-primary" style="flex: 1;">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <button onclick="addToCart(<?php echo $product['id']; ?>)" class="btn btn-secondary" style="flex: 1;">
                                        <i class="fas fa-cart-plus"></i> Add to Cart
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <div class="pagination" style="display: flex; justify-content: center; gap: 0.5rem; margin-top: 3rem;">
                        <?php if ($page > 1): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" 
                           class="btn btn-secondary">
                            <i class="fas fa-chevron-left"></i> Previous
                        </a>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                           class="btn <?php echo $i === $page ? 'btn-primary' : 'btn-secondary'; ?>">
                            <?php echo $i; ?>
                        </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" 
                           class="btn btn-secondary">
                            Next <i class="fas fa-chevron-right"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php else: ?>
                    <div style="text-align: center; padding: 3rem; background: var(--card-bg, white); border-radius: var(--border-radius);">
                        <i class="fas fa-search" style="font-size: 3rem; color: var(--text-color); opacity: 0.5; margin-bottom: 1rem;"></i>
                        <h3 style="margin-bottom: 0.5rem;">No products found</h3>
                        <p style="color: var(--text-color);">Try adjusting your filters or search terms</p>
                        <a href="products.php" class="btn btn-primary" style="margin-top: 1rem;">Clear All Filters</a>
                    </div>
                    <?php endif; ?>
                </main>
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
                <a href="products.php" class="active">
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
        // Mobile filter toggle
        function toggleMobileFilters() {
            const sidebar = document.querySelector('.filters-sidebar');
            if (sidebar.style.display === 'none') {
                sidebar.style.display = 'block';
            } else {
                sidebar.style.display = 'none';
            }
        }
        
        // Auto-submit filter form on change (optional)
        document.querySelectorAll('#filterForm select, #filterForm input').forEach(element => {
            element.addEventListener('change', function() {
                // Uncomment the next line if you want auto-submission
                // document.getElementById('filterForm').submit();
            });
        });
    </script>
    
    <style>
        @media (max-width: 768px) {
            .products-section .container > div {
                grid-template-columns: 1fr;
            }
            
            .filters-sidebar {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                z-index: 1000;
                overflow-y: auto;
                border-radius: 0;
            }
            
            .filters-sidebar.active {
                display: block;
            }
        }
    </style>
</body>
</html>
