<?php
require_once 'config/database.php';

echo "<h2>Database Connection Test</h2>";

// Check connection
if ($conn->connect_error) {
    echo "❌ Connection failed: " . $conn->connect_error;
} else {
    echo "✓ Connection successful<br>";
}

// Check sales table structure
echo "<h3>Sales Table Structure:</h3>";
$result = $conn->query("DESCRIBE sales");
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
    echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
    echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
    echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
    echo "<td>" . htmlspecialchars($row['Default']) . "</td>";
    echo "<td>" . htmlspecialchars($row['Extra']) . "</td>";
    echo "</tr>";
}
echo "</table>";

// Check medicines table
echo "<h3>Medicines Table - Sample Data:</h3>";
$result = $conn->query("SELECT id, name, quantity, selling_price FROM medicines LIMIT 3");
if ($result->num_rows > 0) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Name</th><th>Quantity</th><th>Price</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "<td>" . $row['quantity'] . "</td>";
        echo "<td>₵" . number_format($row['selling_price'], 2) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "No medicines found in database. Please add medicines first.";
}

// Check for any MySQL errors
echo "<h3>Last MySQL Error (if any):</h3>";
if ($conn->error) {
    echo "Error: " . $conn->error;
} else {
    echo "No errors";
}
?>
