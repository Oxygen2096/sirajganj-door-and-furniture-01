<?php
require_once 'config/config.php';

// New settings to add
$new_settings = [
    'about_us' => 'About Sirajganj Door and Furniture',
    'about_description' => 'We are your trusted partner for premium quality doors and furniture designs in Sirajganj.',
    'contact_phone' => '+880 1234-567890',
    'contact_email' => 'info@sirajganj.com',
    'contact_address' => 'Sirajganj, Bangladesh'
];

echo "<h3>Updating Settings Database</h3>";

foreach ($new_settings as $key => $value) {
    // Check if setting already exists
    $query = "SELECT setting_key FROM settings WHERE setting_key = :key";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':key', $key);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        // Insert new setting
        $query = "INSERT INTO settings (setting_key, setting_value, description) 
                  VALUES (:key, :value, :description)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':key', $key);
        $stmt->bindParam(':value', $value);
        
        $description = '';
        switch ($key) {
            case 'about_us':
                $description = 'About Us page title';
                break;
            case 'about_description':
                $description = 'About Us page description';
                break;
            case 'contact_phone':
                $description = 'Business phone number';
                break;
            case 'contact_email':
                $description = 'Public contact email';
                break;
            case 'contact_address':
                $description = 'Business address';
                break;
        }
        
        $stmt->bindParam(':description', $description);
        
        if ($stmt->execute()) {
            echo "<div style='color: green;'>✅ Added setting: $key</div>";
        } else {
            echo "<div style='color: red;'>❌ Failed to add: $key</div>";
        }
    } else {
        echo "<div style='color: blue;'>⚠️ Setting already exists: $key</div>";
    }
}

echo "<h3>Current Settings:</h3>";

// Display all current settings
$query = "SELECT setting_key, setting_value FROM settings ORDER BY setting_key";
$stmt = $db->prepare($query);
$stmt->execute();

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Setting Key</th><th>Value</th></tr>";

while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['setting_key']) . "</td>";
    echo "<td>" . htmlspecialchars($row['setting_value']) . "</td>";
    echo "</tr>";
}

echo "</table>";

echo "<p><a href='admin/settings.php'>Go to Admin Settings</a></p>";
?>
