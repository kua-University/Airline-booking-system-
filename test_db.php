<?php
require_once 'db_config.php';

echo "<h1>Database Configuration Test</h1>";

echo "<h2>1. Database Connection Test</h2>";
$conn = getDatabaseConnection();
if ($conn) {
    echo "<p style='color:green;'>✓ Database connection successful!</p>";
    $conn->close();
} else {
    echo "<p style='color:red;'>✗ Database connection failed!</p>";
}

echo "<h2>2. Database Health Check</h2>";
$health = checkDatabaseHealth();
echo "<pre>";
print_r($health);
echo "</pre>";

echo "<h2>3. Encryption Keys</h2>";
$keys = ['caesar_shift', 'vigenere_key', 'rail_fence_rails', 'columnar_key', 'hill_matrix_key'];
foreach ($keys as $key) {
    $value = getEncryptionKey($key);
    echo "<p><strong>$key:</strong> $value</p>";
}

echo "<h2>4. System Statistics</h2>";
$stats = getSystemStatistics();
if ($stats) {
    echo "<p>Total Passengers: " . ($stats['passengers']['total_passengers'] ?? 0) . "</p>";
    echo "<p>First Registration: " . ($stats['passengers']['first_registration'] ?? 'N/A') . "</p>";
    
    if (!empty($stats['recent_registrations'])) {
        echo "<h3>Recent Registrations:</h3>";
        foreach ($stats['recent_registrations'] as $reg) {
            echo "<p>{$reg['date']}: {$reg['registrations']} registration(s)</p>";
        }
    }
}

echo "<h2>5. Create Test Backup</h2>";
echo "<p><a href='create_backup.php' target='_blank'>Click here to create a backup</a></p>";

echo "<h2>6. Export Passengers to CSV</h2>";
echo "<p><a href='export_passengers.php' target='_blank'>Click here to export passengers</a></p>";
?>