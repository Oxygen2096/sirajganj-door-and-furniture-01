<?php
require_once '../config/config.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    echo '<div style="text-align: center; padding: 2rem;">
            <h3>Access Denied</h3>
            <p>You must be logged in as admin to view order details.</p>
          </div>';
    exit;
}

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($order_id === 0) {
    echo '<div style="text-align: center; padding: 2rem;">
            <h3>Invalid Order</h3>
            <p>Order ID not provided.</p>
          </div>';
    exit;
}

// Get order details
$query = "SELECT o.*, 
          COALESCE(o.customer_name, u.name) as display_name, 
          COALESCE(o.customer_email, u.email) as display_email, 
          COALESCE(o.customer_phone, u.phone) as display_phone
          FROM orders o 
          LEFT JOIN users u ON o.user_id = u.id 
          WHERE o.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $order_id);
$stmt->execute();
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    echo '<div style="text-align: center; padding: 2rem;">
            <h3>Order Not Found</h3>
            <p>The requested order does not exist.</p>
          </div>';
    exit;
}

// Get order items
$query = "SELECT oi.*, p.title, p.screenshots 
          FROM order_items oi 
          JOIN products p ON oi.product_id = p.id 
          WHERE oi.order_id = :order_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':order_id', $order_id);
$stmt->execute();
$order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div style="background: white; padding: 2rem; border-radius: 10px; position: relative;">
    <button class="close-modal" style="position: absolute; top: 1rem; right: 1rem; background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #666;">&times;</button>
    
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 2px solid #eee;">
        <h3 style="margin: 0; color: var(--primary-color);">Order Details</h3>
        <span class="status-badge status-<?php echo $order['status']; ?>" style="font-size: 0.9rem;">
            <?php echo ucfirst($order['status']); ?>
        </span>
    </div>
    
    <!-- Order Information -->
    <div style="margin-bottom: 2rem;">
        <h4 style="margin-bottom: 1rem; color: #333;">Order Information</h4>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; font-size: 0.9rem;">
            <div><strong>Order ID:</strong> #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></div>
            <div><strong>Date:</strong> <?php echo date('M j, Y H:i', strtotime($order['created_at'])); ?></div>
            <div><strong>Transaction ID:</strong> <?php echo htmlspecialchars($order['transaction_id']); ?></div>
            <div><strong>Payment Method:</strong> <?php echo ucfirst($order['payment_method']); ?></div>
            <div><strong>Payment Status:</strong> <?php echo ucfirst($order['payment_status']); ?></div>
            <div><strong>Total Amount:</strong> <strong style="color: var(--primary-color);"><?php echo format_price($order['total_amount']); ?></strong></div>
        </div>
    </div>
    
    <!-- Customer Information -->
    <div style="margin-bottom: 2rem;">
        <h4 style="margin-bottom: 1rem; color: #333;">Customer Information</h4>
        <div style="background: #f8f9fa; padding: 1rem; border-radius: 5px; font-size: 0.9rem;">
            <div><strong>Name:</strong> <?php echo htmlspecialchars($order['display_name']); ?></div>
            <div><strong>Email:</strong> <?php echo htmlspecialchars($order['display_email']); ?></div>
            <?php if (!empty($order['display_phone'])): ?>
                <div><strong>Phone:</strong> <?php echo htmlspecialchars($order['display_phone']); ?></div>
            <?php endif; ?>
            <?php if (!empty($order['delivery_address'])): ?>
                <div><strong>Delivery Address:</strong><br><?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?></div>
            <?php endif; ?>
            <?php if (!empty($order['order_notes'])): ?>
                <div><strong>Order Notes:</strong><br><?php echo nl2br(htmlspecialchars($order['order_notes'])); ?></div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Order Items -->
    <div style="margin-bottom: 2rem;">
        <h4 style="margin-bottom: 1rem; color: #333;">Order Items (<?php echo count($order_items); ?>)</h4>
        <div style="border: 1px solid #ddd; border-radius: 5px; overflow: hidden;">
            <?php foreach ($order_items as $index => $item): ?>
                <?php 
                $screenshots = json_decode($item['screenshots'] ?? '[]', true);
                $image = !empty($screenshots) ? $screenshots[0] : 'default-product.jpg';
                ?>
                <div style="display: flex; gap: 1rem; padding: 1rem; <?php echo $index > 0 ? 'border-top: 1px solid #ddd;' : ''; ?>">
                    <img src="../uploads/products/<?php echo htmlspecialchars($image); ?>" 
                         alt="<?php echo htmlspecialchars($item['title']); ?>" 
                         style="width: 60px; height: 60px; object-fit: cover; border-radius: 5px;">
                    
                    <div style="flex: 1;">
                        <div style="font-weight: 500;"><?php echo htmlspecialchars($item['title']); ?></div>
                        <div style="color: #666; font-size: 0.875rem;">
                            Quantity: <?php echo $item['quantity']; ?> × 
                            <?php echo format_price($item['price']); ?>
                        </div>
                    </div>
                    
                    <div style="text-align: right;">
                        <div style="font-weight: bold;">
                            <?php echo format_price($item['price'] * $item['quantity']); ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Price Breakdown -->
    <div style="background: #f8f9fa; padding: 1rem; border-radius: 5px;">
        <h4 style="margin-bottom: 1rem; color: #333;">Price Breakdown</h4>
        <div style="display: flex; flex-direction: column; gap: 0.5rem; font-size: 0.9rem;">
            <div style="display: flex; justify-content: space-between;">
                <span>Subtotal:</span>
                <span><?php echo format_price($order['total_amount'] - $order['tax_amount'] + $order['discount_amount']); ?></span>
            </div>
            
            <?php if ($order['discount_amount'] > 0): ?>
            <div style="display: flex; justify-content: space-between; color: var(--success-color);">
                <span>Discount (<?php echo htmlspecialchars($order['coupon_code']); ?>):</span>
                <span>-<?php echo format_price($order['discount_amount']); ?></span>
            </div>
            <?php endif; ?>
            
            <?php if ($order['tax_amount'] > 0): ?>
            <div style="display: flex; justify-content: space-between;">
                <span>Tax:</span>
                <span><?php echo format_price($order['tax_amount']); ?></span>
            </div>
            <?php endif; ?>
            
            <div style="display: flex; justify-content: space-between; font-weight: bold; font-size: 1.1rem; padding-top: 0.5rem; border-top: 2px solid #ddd;">
                <span>Total:</span>
                <span style="color: var(--primary-color);"><?php echo format_price($order['total_amount']); ?></span>
            </div>
        </div>
    </div>
    
    <!-- Action Buttons -->
    <div style="display: flex; gap: 1rem; margin-top: 2rem; justify-content: flex-end;">
        <?php if ($order['status'] === 'pending'): ?>
            <a href="orders.php?action=update_status&id=<?php echo $order['id']; ?>&status=processing" 
               class="btn btn-warning btn-sm">
                <i class="fas fa-cog"></i> Mark Processing
            </a>
        <?php endif; ?>
        
        <?php if ($order['status'] === 'processing'): ?>
            <a href="orders.php?action=update_status&id=<?php echo $order['id']; ?>&status=completed" 
               class="btn btn-success btn-sm">
                <i class="fas fa-check"></i> Mark Completed
            </a>
            <a href="orders.php?action=update_status&id=<?php echo $order['id']; ?>&status=failed" 
               class="btn btn-danger btn-sm">
                <i class="fas fa-times"></i> Mark Failed
            </a>
        <?php endif; ?>
        
        <button onclick="this.parentElement.parentElement.parentElement.remove()" class="btn btn-secondary btn-sm">
            <i class="fas fa-times"></i> Close
        </button>
    </div>
</div>

<style>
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
</style>
