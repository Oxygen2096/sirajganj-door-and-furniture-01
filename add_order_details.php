<?php
require_once 'config/config.php';

echo "<h2>Add Order Details Columns</h2>";

// Check if columns already exist
$columns_to_add = [
    'customer_name' => 'VARCHAR(255) AFTER user_id',
    'customer_email' => 'VARCHAR(255) AFTER customer_name',
    'customer_phone' => 'VARCHAR(20) AFTER customer_email',
    'delivery_address' => 'TEXT AFTER customer_phone',
    'order_notes' => 'TEXT AFTER delivery_address'
];

foreach ($columns_to_add as $column => $definition) {
    // Check if column already exists
    $query = "SHOW COLUMNS FROM orders LIKE '$column'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $column_exists = $stmt->rowCount() > 0;
    
    if ($column_exists) {
        echo "<div style='color: blue;'>⚠️ Column '$column' already exists in orders table.</div>";
    } else {
        // Add column
        try {
            $query = "ALTER TABLE orders ADD COLUMN $column $definition";
            $stmt = $db->prepare($query);
            $stmt->execute();
            echo "<div style='color: green;'>✅ Column '$column' added successfully to orders table!</div>";
        } catch (Exception $e) {
            echo "<div style='color: red;'>❌ Failed to add column '$column': " . $e->getMessage() . "</div>";
        }
    }
}

// Show current orders table structure
echo "<h3>Current Orders Table Structure:</h3>";
$query = "DESCRIBE orders";
$stmt = $db->prepare($query);
$stmt->execute();
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($columns) > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "No columns found in orders table.";
}

echo "<p><a href='checkout.php'>Go to Checkout</a> | <a href='admin/orders.php'>View Orders</a></p>";
?>
