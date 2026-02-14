<?php
require_once '../config/config.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    redirect('auth/login.php');
}

// Handle order actions
$action = $_GET['action'] ?? '';
$message = '';
$error = '';

if ($action === 'update_status' && isset($_GET['id']) && isset($_GET['status'])) {
    $order_id = (int)$_GET['id'];
    $new_status = $_GET['status'];
    
    // Validate status
    $valid_statuses = ['pending', 'processing', 'completed', 'failed', 'cancelled'];
    if (in_array($new_status, $valid_statuses)) {
        $query = "UPDATE orders SET status = :status WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':status', $new_status);
        $stmt->bindParam(':id', $order_id);
        
        if ($stmt->execute()) {
            // If order is completed, generate download links
            if ($new_status === 'completed') {
                $query = "SELECT oi.product_id, oi.quantity FROM order_items oi WHERE oi.order_id = :order_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':order_id', $order_id);
                $stmt->execute();
                $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                foreach ($items as $item) {
                    for ($i = 0; $i < $item['quantity']; $i++) {
                        $token = bin2hex(random_bytes(16));
                        $expires = date('Y-m-d H:i:s', strtotime('+7 days'));
                        
                        $query = "INSERT INTO downloads (user_id, product_id, order_id, download_token, expires_at) 
                                  VALUES ((SELECT user_id FROM orders WHERE id = :order_id), :product_id, :order_id, :token, :expires_at)";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':order_id', $order_id);
                        $stmt->bindParam(':product_id', $item['product_id']);
                        $stmt->bindParam(':token', $token);
                        $stmt->bindParam(':expires_at', $expires);
                        $stmt->execute();
                    }
                }
            }
            
            $message = 'Order status updated successfully!';
        } else {
            $error = 'Failed to update order status';
        }
    }
}

if ($action === 'delete' && isset($_GET['id'])) {
    $order_id = (int)$_GET['id'];
    
    // Delete order items first
    $query = "DELETE FROM order_items WHERE order_id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $order_id);
    $stmt->execute();
    
    // Delete downloads
    $query = "DELETE FROM downloads WHERE order_id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $order_id);
    $stmt->execute();
    
    // Delete order
    $query = "DELETE FROM orders WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $order_id);
    
    if ($stmt->execute()) {
        $message = 'Order deleted successfully!';
    } else {
        $error = 'Failed to delete order';
    }
}

// Get orders with pagination and search
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Build query
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(o.transaction_id LIKE :search OR u.name LIKE :search OR u.email LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

if (!empty($status_filter)) {
    $where_conditions[] = "o.status = :status";
    $params[':status'] = $status_filter;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total orders count
$count_query = "SELECT COUNT(DISTINCT o.id) FROM orders o LEFT JOIN users u ON o.user_id = u.id $where_clause";
$stmt = $db->prepare($count_query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$total_orders = $stmt->fetchColumn();
$total_pages = ceil($total_orders / $limit);

// Get orders
$query = "SELECT o.*, 
          COALESCE(o.customer_name, u.name) as display_name, 
          COALESCE(o.customer_email, u.email) as display_email, 
          COALESCE(o.customer_phone, u.phone) as display_phone,
          COUNT(oi.id) as item_count
          FROM orders o 
          LEFT JOIN users u ON o.user_id = u.id 
          LEFT JOIN order_items oi ON o.id = oi.order_id 
          $where_clause 
          GROUP BY o.id 
          ORDER BY o.created_at DESC 
          LIMIT :limit OFFSET :offset";
$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders Management - Admin - <?php echo SITE_NAME; ?></title>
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
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .filters {
            background: white;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: end;
        }
        
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        
        .orders-table {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th,
        .table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        .table th {
            background: #f8f9fa;
            font-weight: 500;
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-processing { background: #cce5ff; color: #004085; }
        .status-completed { background: #d4edda; color: #155724; }
        .status-failed { background: #f8d7da; color: #721c24; }
        .status-cancelled { background: #e2e3e5; color: #383d41; }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        
        .order-details {
            font-size: 0.875rem;
        }
        
        .customer-info {
            font-size: 0.875rem;
        }
        
        @media (max-width: 768px) {
            .admin-layout {
                grid-template-columns: 1fr;
            }
            
            .admin-sidebar {
                display: none;
            }
            
            .filters {
                flex-direction: column;
            }
            
            .filter-group {
                width: 100%;
            }
            
            .table {
                font-size: 0.875rem;
            }
            
            .table th,
            .table td {
                padding: 0.5rem;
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
                    <a href="orders.php" class="active">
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
                <div>
                    <h1 style="margin: 0; font-size: 2rem;">Orders Management</h1>
                    <p style="margin: 0.5rem 0 0; color: #666;">Total: <?php echo $total_orders; ?> orders</p>
                </div>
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
            
            <!-- Filters -->
            <div class="filters">
                <form method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap; width: 100%;">
                    <div class="filter-group">
                        <label for="search">Search Orders</label>
                        <input type="text" id="search" name="search" class="form-control" 
                               placeholder="Order ID, customer name or email" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" class="form-control">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="processing" <?php echo $status_filter === 'processing' ? 'selected' : ''; ?>>Processing</option>
                            <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="failed" <?php echo $status_filter === 'failed' ? 'selected' : ''; ?>>Failed</option>
                            <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Search
                        </button>
                        <a href="orders.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Orders Table -->
            <div class="orders-table">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($orders) > 0): ?>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td>
                                        <div>
                                            <strong>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></strong>
                                            <div class="order-details" style="color: #666;">
                                                <?php echo htmlspecialchars($order['transaction_id']); ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="customer-info">
                                            <strong><?php echo htmlspecialchars($order['display_name'] ?? 'Guest'); ?></strong>
                                            <div style="color: #666;"><?php echo htmlspecialchars($order['display_email'] ?? 'N/A'); ?></div>
                                            <?php if (!empty($order['display_phone'])): ?>
                                                <div style="color: #666; font-size: 0.8rem;">
                                                    <i class="fas fa-phone"></i> <?php echo htmlspecialchars($order['display_phone']); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                    <td><?php echo $order['item_count']; ?></td>
                                    <td><strong><?php echo format_price($order['total_amount']); ?></strong></td>
                                    <td>
                                        <div>
                                            <?php echo ucfirst($order['payment_method']); ?>
                                            <div style="font-size: 0.75rem; color: #666;">
                                                <?php echo ucfirst($order['payment_status']); ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $order['status']; ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($order['status'] === 'pending'): ?>
                                                <a href="?action=update_status&id=<?php echo $order['id']; ?>&status=processing" 
                                                   class="btn btn-warning btn-sm" title="Mark as Processing">
                                                    <i class="fas fa-cog"></i>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <?php if ($order['status'] === 'processing'): ?>
                                                <a href="?action=update_status&id=<?php echo $order['id']; ?>&status=completed" 
                                                   class="btn btn-success btn-sm" title="Mark as Completed">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                                <a href="?action=update_status&id=<?php echo $order['id']; ?>&status=failed" 
                                                   class="btn btn-danger btn-sm" title="Mark as Failed">
                                                    <i class="fas fa-times"></i>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <?php if ($order['status'] === 'completed'): ?>
                                                <a href="#" onclick="viewOrderDetails(<?php echo $order['id']; ?>)" 
                                                   class="btn btn-primary btn-sm" title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <a href="?action=delete&id=<?php echo $order['id']; ?>" 
                                               class="btn btn-danger btn-sm"
                                               onclick="return confirm('Are you sure you want to delete this order?')"
                                               title="Delete Order">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 2rem;">
                                    <i class="fas fa-shopping-cart" style="font-size: 2rem; color: #ccc; margin-bottom: 1rem; display: block;"></i>
                                    <p style="color: #666;">No orders found</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination" style="display: flex; justify-content: center; gap: 0.5rem; margin-top: 2rem;">
                <?php if ($page > 1): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" class="btn btn-secondary">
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
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" class="btn btn-secondary">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>
    
    <script src="../assets/js/script.js"></script>
    <script>
        function viewOrderDetails(orderId) {
            // Show loading state
            const modal = document.createElement('div');
            modal.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.5);
                display: flex;
                justify-content: center;
                align-items: center;
                z-index: 10000;
            `;
            modal.innerHTML = `
                <div style="background: white; padding: 2rem; border-radius: 10px; max-width: 600px; width: 90%; max-height: 80vh; overflow-y: auto;">
                    <h3 style="margin-top: 0;">Loading order details...</h3>
                </div>
            `;
            document.body.appendChild(modal);
            
            // Fetch order details
            fetch('order_details.php?id=' + orderId)
                .then(response => response.text())
                .then(html => {
                    modal.innerHTML = html;
                    
                    // Add close button functionality
                    const closeBtn = modal.querySelector('.close-modal');
                    if (closeBtn) {
                        closeBtn.onclick = () => document.body.removeChild(modal);
                    }
                    
                    // Close on background click
                    modal.onclick = (e) => {
                        if (e.target === modal) {
                            document.body.removeChild(modal);
                        }
                    };
                })
                .catch(error => {
                    modal.innerHTML = `
                        <div style="background: white; padding: 2rem; border-radius: 10px; max-width: 400px; text-align: center;">
                            <h3 style="color: #e74c3c;">Error</h3>
                            <p>Failed to load order details</p>
                            <button onclick="this.parentElement.parentElement.parentElement.remove()" class="btn btn-secondary">Close</button>
                        </div>
                    `;
                });
        }
    </script>
</body>
</html>
