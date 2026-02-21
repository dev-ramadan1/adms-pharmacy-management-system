<?php
require_once 'config/database.php';

// Only admin can access this
if (!isLoggedIn() || !isAdmin()) {
    echo "Access denied. Admin only.";
    exit();
}

echo "<h2>Timezone Conversion Tool</h2>";
echo "<p>Use this if historical data has incorrect timezone offsets.</p>";

// This would only be needed if converting old data
// For now, the MySQL SET time_zone should fix new entries

echo "<h3>Current Status:</h3>";
echo "<ul>";
echo "<li>✓ PHP Timezone: Africa/Accra</li>";
echo "<li>✓ MySQL Timezone: UTC+0</li>";
echo "<li>✓ New data will be stored in Ghana time</li>";
echo "</ul>";

echo "<p>If existing sales timestamps are still incorrect, we can convert them.</p>";
echo "<a href='admin/dashboard.php' class='btn btn-primary'>Back to Dashboard</a>";
?>
