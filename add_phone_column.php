<?php
require_once 'config/config.php';

echo "<h2>Add Phone Number Column to Users Table</h2>";

// Check if phone column already exists
$query = "SHOW COLUMNS FROM users LIKE 'phone'";
$stmt = $db->prepare($query);
$stmt->execute();
$column_exists = $stmt->rowCount() > 0;

if ($column_exists) {
    echo "<div style='color: blue;'>⚠️ Phone column already exists in users table.</div>";
} else {
    // Add phone column
    try {
        $query = "ALTER TABLE users ADD COLUMN phone VARCHAR(20) AFTER email";
        $stmt = $db->prepare($query);
        $stmt->execute();
        echo "<div style='color: green;'>✅ Phone column added successfully to users table!</div>";
    } catch (Exception $e) {
        echo "<div style='color: red;'>❌ Failed to add phone column: " . $e->getMessage() . "</div>";
    }
}

// Update admin user with a sample phone number
$query = "UPDATE users SET phone = '+880 1234-567890' WHERE role = 'admin' AND (phone IS NULL OR phone = '')";
$stmt = $db->prepare($query);
$stmt->execute();
$updated = $stmt->rowCount();

if ($updated > 0) {
    echo "<div style='color: green;'>✅ Admin user phone number updated!</div>";
}

// Show current users with phone numbers
echo "<h3>Current Users:</h3>";
$query = "SELECT id, name, email, phone, role FROM users ORDER BY role DESC, created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($users) > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th></tr>";
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>" . $user['id'] . "</td>";
        echo "<td>" . htmlspecialchars($user['name']) . "</td>";
        echo "<td>" . htmlspecialchars($user['email']) . "</td>";
        echo "<td>" . htmlspecialchars($user['phone'] ?? 'Not set') . "</td>";
        echo "<td>" . $user['role'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "No users found.";
}

echo "<p><a href='admin/orders.php'>Go to Orders Management</a></p>";
?>
