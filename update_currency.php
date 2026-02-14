<?php
require_once 'config/config.php';

// Update currency setting to BDT
$query = "UPDATE settings SET setting_value = 'BDT' WHERE setting_key = 'currency'";
$stmt = $db->prepare($query);
$stmt->execute();

echo "Currency updated to BDT successfully!<br>";

// Display current settings
$query = "SELECT * FROM settings WHERE setting_key IN ('currency', 'site_name')";
$stmt = $db->prepare($query);
$stmt->execute();

echo "<h3>Current Settings:</h3>";
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "<strong>" . $row['setting_key'] . ":</strong> " . $row['setting_value'] . "<br>";
}

// Test price formatting
echo "<h3>Price Format Examples:</h3>";
echo "1000 BDT = " . format_price(1000) . "<br>";
echo "2500.50 BDT = " . format_price(2500.50) . "<br>";
echo "999.99 BDT = " . format_price(999.99) . "<br>";
echo "1500 BDT = " . format_price(1500) . "<br>";
echo "500.00 BDT = " . format_price(500.00) . "<br>";
?>
