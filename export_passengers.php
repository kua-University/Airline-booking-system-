<?php
require_once 'db_config.php';

$export = exportPassengersToCSV('passengers_export_' . date('Y-m-d') . '.csv');
if ($export) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . basename($export['filename']) . '"');
    readfile($export['filename']);
    unlink($export['filename']); // Delete the file after download
} else {
    echo "No passengers to export.";
}
?>