<?php
require_once 'config/database.php';

echo "<h2>Timezone & Date/Time Test</h2>";
echo "<p>This page helps verify that Ghana time is set correctly.</p>";

echo "<h3>System Information:</h3>";
echo "<ul>";
echo "<li><strong>PHP Timezone:</strong> " . date_default_timezone_get() . "</li>";
echo "<li><strong>PHP Current Time:</strong> " . date('Y-m-d H:i:s A') . "</li>";
echo "<li><strong>PHP Formatted (12-hr):</strong> " . date('M d, Y g:i A') . "</li>";
echo "</ul>";

echo "<h3>Database Connection Test:</h3>";
$result = $conn->query("SELECT NOW() as db_time");
if ($result) {
    $row = $result->fetch_assoc();
    echo "<ul>";
    echo "<li><strong>MySQL Server Time:</strong> " . $row['db_time'] . "</li>";
    echo "</ul>";
    $result->free();
} else {
    echo "<p style='color: red;'><strong>Error:</strong> Could not query database</p>";
}

echo "<h3>Test Formatting Functions:</h3>";
$test_date = date('Y-m-d H:i:s'); // Current time
echo "<ul>";
echo "<li><strong>formatDateGH():</strong> " . formatDateGH($test_date) . "</li>";
echo "<li><strong>formatTimeGH():</strong> " . formatTimeGH($test_date) . "</li>";
echo "<li><strong>formatDateTimeGH():</strong> " . formatDateTimeGH($test_date) . "</li>";
echo "</ul>";

echo "<h3>Sample Data from Database:</h3>";
$result = $conn->query("SELECT sale_date, receipt_no FROM sales LIMIT 1");
if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo "<ul>";
    echo "<li><strong>Receipt:</strong> " . htmlspecialchars($row['receipt_no']) . "</li>";
    echo "<li><strong>Raw DB Time:</strong> " . $row['sale_date'] . "</li>";
    echo "<li><strong>Formatted Time:</strong> " . formatTimeGH($row['sale_date']) . "</li>";
    echo "<li><strong>Formatted DateTime:</strong> " . formatDateTimeGH($row['sale_date']) . "</li>";
    echo "</ul>";
    $result->free();
} else {
    echo "<p><em>No sales data yet in database.</em></p>";
}

echo "<h3>✅ Verification:</h3>";
echo "<p>If the times above match your current Ghana time (1:22 AM), the timezone is configured correctly.</p>";
echo "<p><a href='javascript:location.reload()'>Refresh Page</a> | <a href='admin/dashboard.php'>Go to Dashboard</a></p>";
?>
