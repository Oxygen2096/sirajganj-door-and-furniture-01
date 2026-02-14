<?php
require_once 'config/config.php';

echo "<h2>Debug Orders Information</h2>";

// Check if orders table exists and has data
echo "<h3>Orders Table:</h3>";
$query = "SELECT COUNT(*) as count FROM orders";
$stmt = $db->prepare($query);
$stmt->execute();
$order_count = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Total orders: " . $order_count['count'] . "<br>";

// Check if users table exists and has data
echo "<h3>Users Table:</h3>";
$query = "SELECT COUNT(*) as count FROM users";
$stmt = $db->prepare($query);
$stmt->execute();
$user_count = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Total users: " . $user_count['count'] . "<br>";

// Check if order_items table exists and has data
echo "<h3>Order Items Table:</h3>";
$query = "SELECT COUNT(*) as count FROM order_items";
$stmt = $db->prepare($query);
$stmt->execute();
$item_count = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Total order items: " . $item_count['count'] . "<br>";

// Show sample orders with user info
echo "<h3>Sample Orders with User Info:</h3>";
$query = "SELECT o.id, o.total_amount, o.status, u.name, u.email 
          FROM orders o 
          LEFT JOIN users u ON o.user_id = u.id 
          ORDER BY o.created_at DESC 
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($orders) > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Order ID</th><th>Customer Name</th><th>Email</th><th>Total</th><th>Status</th></tr>";
    foreach ($orders as $order) {
        echo "<tr>";
        echo "<td>" . $order['id'] . "</td>";
        echo "<td>" . htmlspecialchars($order['name'] ?? 'NULL') . "</td>";
        echo "<td>" . htmlspecialchars($order['email'] ?? 'NULL') . "</td>";
        echo "<td>" . $order['total_amount'] . "</td>";
        echo "<td>" . $order['status'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "No orders found in database.";
}

// Show sample users
echo "<h3>Sample Users:</h3>";
$query = "SELECT id, name, email, role FROM users LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($users) > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>User ID</th><th>Name</th><th>Email</th><th>Role</th></tr>";
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>" . $user['id'] . "</td>";
        echo "<td>" . htmlspecialchars($user['name']) . "</td>";
        echo "<td>" . htmlspecialchars($user['email']) . "</td>";
        echo "<td>" . $user['role'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "No users found in database.";
}

echo "<p><a href='admin/orders.php'>Go to Orders Management</a></p>";
?>
