<?php
require_once 'db_config.php';

header('Content-Type: application/json');

$backup = createDatabaseBackup();
if ($backup['success']) {
    echo json_encode([
        'success' => true,
        'message' => 'Backup created successfully',
        'file' => $backup['file'],
        'size' => $backup['size'],
        'timestamp' => $backup['timestamp']
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Backup failed',
        'error' => $backup['error']
    ]);
}
?>