<?php
require_once 'config/config.php';

echo "<h2>Create Test Order</h2>";

// Get a test user (admin user)
$query = "SELECT id, name, email FROM users WHERE role = 'admin' LIMIT 1";
$stmt = $db->prepare($query);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo "No admin user found. Please create an admin user first.";
    exit;
}

// Get a test product
$query = "SELECT id, title, price FROM products LIMIT 1";
$stmt = $db->prepare($query);
$stmt->execute();
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    echo "No products found. Please create a product first.";
    exit;
}

// Create test order
try {
    $db->beginTransaction();
    
    // Insert order
    $query = "INSERT INTO orders (user_id, total_amount, status, payment_method, transaction_id, payment_status) 
              VALUES (:user_id, :total_amount, :status, :payment_method, :transaction_id, :payment_status)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->bindValue(':total_amount', $product['price']);
    $stmt->bindValue(':status', 'pending');
    $stmt->bindValue(':payment_method', 'cod');
    $stmt->bindValue(':transaction_id', 'TEST_' . uniqid());
    $stmt->bindValue(':payment_status', 'pending');
    $stmt->execute();
    
    $order_id = $db->lastInsertId();
    
    // Insert order item
    $query = "INSERT INTO order_items (order_id, product_id, price, quantity) 
              VALUES (:order_id, :product_id, :price, :quantity)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':order_id', $order_id);
    $stmt->bindParam(':product_id', $product['id']);
    $stmt->bindValue(':price', $product['price']);
    $stmt->bindValue(':quantity', 1);
    $stmt->execute();
    
    $db->commit();
    
    echo "<div style='color: green;'>";
    echo "✅ Test order created successfully!<br>";
    echo "Order ID: " . $order_id . "<br>";
    echo "Customer: " . htmlspecialchars($user['name']) . " (" . htmlspecialchars($user['email']) . ")<br>";
    echo "Product: " . htmlspecialchars($product['title']) . "<br>";
    echo "Total: " . format_price($product['price']) . "<br>";
    echo "</div>";
    
} catch (Exception $e) {
    $db->rollback();
    echo "<div style='color: red;'>";
    echo "❌ Failed to create test order: " . $e->getMessage();
    echo "</div>";
}

echo "<p><a href='debug_orders.php'>Debug Orders</a> | <a href='admin/orders.php'>Orders Management</a></p>";
?>
