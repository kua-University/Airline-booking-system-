<?php
// db_test.php - simple diagnostic to verify PHP->MySQL connection
require_once 'db_config.php';
header('Content-Type: application/json');

$resp = ['checked_at' => date('Y-m-d H:i:s')];

// Try direct mysqli connection using the same constants
$conn = @new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
if ($conn->connect_errno) {
    $resp['connected'] = false;
    $resp['error'] = $conn->connect_error;
    // Also return helpful hint about service
    $resp['hint'] = 'Check XAMPP Control Panel -> Start MySQL (or ensure MySQL service is running).';
    echo json_encode($resp, JSON_PRETTY_PRINT);
    exit;
}

$resp['connected'] = true;
$resp['server_info'] = $conn->server_info;
$resp['database'] = DB_NAME;
$conn->close();

echo json_encode($resp, JSON_PRETTY_PRINT);
?>