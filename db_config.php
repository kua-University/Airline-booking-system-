<?php
// db_config.php - Database Configuration File
// Include this file in your PHP scripts to get database connection

// ============ DATABASE CONFIGURATION ============
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');  // Default XAMPP password is empty
define('DB_NAME', 'airline_system');

// ============ ERROR REPORTING ============
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't show errors to users
ini_set('log_errors', 1);
ini_set('error_log', 'php_errors.log');

// Disable mysqli exceptions so we can handle connection errors gracefully
if (function_exists('mysqli_report')) {
    mysqli_report(MYSQLI_REPORT_OFF);
}
// ============ DATABASE CONNECTION FUNCTION ============
function getDatabaseConnection() {
    try {
        $conn = @new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    } catch (Exception $e) {
        error_log("Database Connection Exception: " . $e->getMessage());
        return false;
    }

    // Check connection
    if ($conn->connect_error) {
        error_log("Database Connection Failed: " . $conn->connect_error);
        return false;
    }
    
    // Set charset to utf8mb4 for better character support
    $conn->set_charset("utf8mb4");
    
    return $conn;
}

// ============ ENCRYPTION KEY MANAGEMENT ============
function getEncryptionKey($keyName) {
    $conn = getDatabaseConnection();
    if (!$conn) return getDefaultEncryptionKey($keyName);
    
    $sql = "SELECT key_value FROM encryption_keys WHERE key_name = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $keyName);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $stmt->close();
        $conn->close();
        return $row['key_value'];
    }
    
    $stmt->close();
    $conn->close();
    return getDefaultEncryptionKey($keyName);
}

function getDefaultEncryptionKey($keyName) {
    $defaultKeys = [
        'caesar_shift' => '5',
        'vigenere_key' => 'ETHIOPIANAIRLINES',
        'rail_fence_rails' => '3',
        'columnar_key' => 'PASSPORT',
        'hill_matrix_key' => 'GYBNQKURP'
    ];
    
    return $defaultKeys[$keyName] ?? null;
}

// ============ BACKUP FUNCTIONS ============
function createDatabaseBackup() {
    $backupFile = 'backups/backup_' . date("Y-m-d_H-i-s") . '.sql';
    
    // Create backups directory if it doesn't exist
    if (!file_exists('backups')) {
        mkdir('backups', 0777, true);
    }
    
    // Build the mysqldump command
    $command = "mysqldump --user=" . DB_USERNAME . 
               " --password=" . DB_PASSWORD . 
               " --host=" . DB_SERVER . 
               " " . DB_NAME . 
               " > " . $backupFile . " 2>&1";
    
    // Execute the command
    system($command, $output);
    
    if ($output === 0 && file_exists($backupFile)) {
        return [
            'success' => true,
            'file' => $backupFile,
            'size' => filesize($backupFile),
            'timestamp' => date('Y-m-d H:i:s')
        ];
    } else {
        return [
            'success' => false,
            'error' => 'Backup failed'
        ];
    }
}

// ============ DATABASE HEALTH CHECK ============
function checkDatabaseHealth() {
    $conn = getDatabaseConnection();
    if (!$conn) {
        return ['status' => 'error', 'message' => 'Cannot connect to database'];
    }
    
    $health = [];
    
    // Check if tables exist
    $tables = ['passengers', 'encryption_keys'];
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        $health[$table] = $result->num_rows > 0 ? 'exists' : 'missing';
    }
    
    // Check passenger count
    $result = $conn->query("SELECT COUNT(*) as count FROM passengers");
    $row = $result->fetch_assoc();
    $health['passenger_count'] = $row['count'];
    
    // Check encryption keys
    $result = $conn->query("SELECT COUNT(*) as count FROM encryption_keys");
    $row = $result->fetch_assoc();
    $health['key_count'] = $row['count'];
    
    $conn->close();
    
    $health['status'] = 'healthy';
    $health['database'] = DB_NAME;
    $health['timestamp'] = date('Y-m-d H:i:s');
    
    return $health;
}

// ============ CLEANUP FUNCTIONS ============
function cleanupOldBackups($daysToKeep = 7) {
    $backupDir = 'backups/';
    if (!file_exists($backupDir)) {
        return ['deleted' => 0, 'message' => 'No backup directory'];
    }
    
    $files = glob($backupDir . '*.sql');
    $deleted = 0;
    
    foreach ($files as $file) {
        if (is_file($file)) {
            $fileTime = filemtime($file);
            if ((time() - $fileTime) > ($daysToKeep * 24 * 60 * 60)) {
                unlink($file);
                $deleted++;
            }
        }
    }
    
    return ['deleted' => $deleted, 'message' => "Cleaned up $deleted old backups"];
}

// ============ SECURITY FUNCTIONS ============
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    
    return $data;
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validatePassport($passport) {
    return preg_match('/^\d{13,19}$/', $passport);
}

// ============ DATABASE INITIALIZATION ============
function initializeDatabase() {
    $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD);
    
    if ($conn->connect_error) {
        error_log("Failed to connect to MySQL server");
        return false;
    }
    
    // Create database if it doesn't exist
    $conn->query("CREATE DATABASE IF NOT EXISTS " . DB_NAME);
    $conn->select_db(DB_NAME);
    
    // Create passengers table
    $passengersTable = "CREATE TABLE IF NOT EXISTS passengers (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name_caesar TEXT NOT NULL,
        name_vigenere TEXT NOT NULL,
        name_rail TEXT NOT NULL,
        name_columnar TEXT NOT NULL,
        name_hill TEXT NOT NULL,
        username_caesar TEXT NOT NULL,
        username_vigenere TEXT NOT NULL,
        username_rail TEXT NOT NULL,
        username_columnar TEXT NOT NULL,
        username_hill TEXT NOT NULL,
        gender VARCHAR(20),
        age_caesar TEXT NOT NULL,
        age_vigenere TEXT NOT NULL,
        age_rail TEXT NOT NULL,
        age_columnar TEXT NOT NULL,
        age_hill TEXT NOT NULL,
        email_caesar TEXT,
        email_vigenere TEXT,
        email_rail TEXT,
        email_columnar TEXT,
        email_hill TEXT,
        passport_caesar TEXT NOT NULL,
        passport_vigenere TEXT NOT NULL,
        passport_rail TEXT NOT NULL,
        passport_columnar TEXT NOT NULL,
        passport_hill TEXT NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        encryption_key VARCHAR(255) NOT NULL,
        registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    if (!$conn->query($passengersTable)) {
        error_log("Failed to create passengers table: " . $conn->error);
    }
    
    // Create encryption keys table
    $encryptionKeysTable = "CREATE TABLE IF NOT EXISTS encryption_keys (
        id INT PRIMARY KEY AUTO_INCREMENT,
        key_name VARCHAR(50) NOT NULL,
        key_value VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    if (!$conn->query($encryptionKeysTable)) {
        error_log("Failed to create encryption_keys table: " . $conn->error);
    }
    
    // Insert default encryption keys if they don't exist
    $defaultKeys = [
        ['caesar_shift', '5'],
        ['vigenere_key', 'ETHIOPIANAIRLINES'],
        ['rail_fence_rails', '3'],
        ['columnar_key', 'PASSPORT'],
        ['hill_matrix_key', 'GYBNQKURP']
    ];
    
    foreach ($defaultKeys as $key) {
        $checkSQL = "SELECT id FROM encryption_keys WHERE key_name = ?";
        $stmt = $conn->prepare($checkSQL);
        $stmt->bind_param("s", $key[0]);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows == 0) {
            $insertSQL = "INSERT INTO encryption_keys (key_name, key_value) VALUES (?, ?)";
            $insertStmt = $conn->prepare($insertSQL);
            $insertStmt->bind_param("ss", $key[0], $key[1]);
            $insertStmt->execute();
            $insertStmt->close();
        }
        $stmt->close();
    }
    
    $conn->close();
    return true;
}

// ============ LOGGING FUNCTIONS ============
function logActivity($activity, $userId = null, $ipAddress = null, $userAgent = null) {
    $conn = getDatabaseConnection();
    if (!$conn) return false;
    
    // Create activity_logs table if it doesn't exist
    $conn->query("CREATE TABLE IF NOT EXISTS activity_logs (
        id INT PRIMARY KEY AUTO_INCREMENT,
        activity VARCHAR(255) NOT NULL,
        user_id INT NULL,
        ip_address VARCHAR(45),
        user_agent TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    $ip = $ipAddress ?: ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $agent = $userAgent ?: ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
    
    $sql = "INSERT INTO activity_logs (activity, user_id, ip_address, user_agent) 
            VALUES (?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("siss", $activity, $userId, $ip, $agent);
    $result = $stmt->execute();
    
    $stmt->close();
    $conn->close();
    
    return $result;
}

// ============ STATISTICS FUNCTIONS ============
function getSystemStatistics() {
    $conn = getDatabaseConnection();
    if (!$conn) return null;
    
    $stats = [];
    
    // Get passenger statistics
    $result = $conn->query("
        SELECT 
            COUNT(*) as total_passengers,
            MIN(registration_date) as first_registration,
            MAX(registration_date) as latest_registration,
            COUNT(DISTINCT gender) as gender_count
        FROM passengers
    ");
    
    if ($result) {
        $stats['passengers'] = $result->fetch_assoc();
    }
    
    // Get registration trends
    $result = $conn->query("
        SELECT 
            DATE(registration_date) as date,
            COUNT(*) as registrations
        FROM passengers
        GROUP BY DATE(registration_date)
        ORDER BY date DESC
        LIMIT 7
    ");
    
    $stats['recent_registrations'] = [];
    while ($row = $result->fetch_assoc()) {
        $stats['recent_registrations'][] = $row;
    }
    
    // Get gender distribution
    $result = $conn->query("
        SELECT 
            gender,
            COUNT(*) as count,
            ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM passengers), 2) as percentage
        FROM passengers
        WHERE gender IS NOT NULL
        GROUP BY gender
    ");
    
    $stats['gender_distribution'] = [];
    while ($row = $result->fetch_assoc()) {
        $stats['gender_distribution'][] = $row;
    }
    
    $conn->close();
    return $stats;
}

// ============ MAINTENANCE FUNCTIONS ============
function optimizeDatabaseTables() {
    $conn = getDatabaseConnection();
    if (!$conn) return false;
    
    $tables = ['passengers', 'encryption_keys', 'activity_logs'];
    $results = [];
    
    foreach ($tables as $table) {
        $result = $conn->query("CHECK TABLE $table");
        if ($result) {
            $results[$table]['check'] = $result->fetch_assoc();
        }
        
        $result = $conn->query("OPTIMIZE TABLE $table");
        if ($result) {
            $results[$table]['optimize'] = $result->fetch_assoc();
        }
    }
    
    $conn->close();
    return $results;
}

// ============ EXPORT FUNCTIONS ============
function exportPassengersToCSV($filename = 'passengers_export.csv') {
    $conn = getDatabaseConnection();
    if (!$conn) return false;
    
    $result = $conn->query("
        SELECT 
            id,
            name_caesar as name,
            username_caesar as username,
            gender,
            age_caesar as age,
            email_caesar as email,
            passport_caesar as passport,
            registration_date
        FROM passengers
        ORDER BY registration_date DESC
    ");
    
    if ($result->num_rows === 0) {
        $conn->close();
        return false;
    }
    
    // Create CSV content
    $csv = "ID,Name,Username,Gender,Age,Email,Passport,Registration Date\n";
    
    while ($row = $result->fetch_assoc()) {
        $csv .= implode(',', [
            $row['id'],
            '"' . str_replace('"', '""', $row['name']) . '"',
            '"' . str_replace('"', '""', $row['username']) . '"',
            $row['gender'],
            $row['age'],
            '"' . str_replace('"', '""', $row['email']) . '"',
            $row['passport'],
            $row['registration_date']
        ]) . "\n";
    }
    
    $conn->close();
    
    // Save to file
    file_put_contents($filename, $csv);
    
    return [
        'filename' => $filename,
        'size' => strlen($csv),
        'records' => $result->num_rows
    ];
}

// ============ AUTO-INITIALIZE ON FIRST INCLUDE ============
// Check if database exists and initialize if needed
if (!defined('DB_INITIALIZED')) {
    define('DB_INITIALIZED', true);
    
    // Try to initialize database quietly
    try {
        $conn = getDatabaseConnection();
        if (!$conn) {
            // Database doesn't exist, try to create it
            initializeDatabase();
        } else {
            $conn->close();
        }
    } catch (Exception $e) {
        // Silent fail - will be handled when connection is actually needed
    }
}

// ============ HELPER FUNCTIONS ============
function isDatabaseConnected() {
    $conn = getDatabaseConnection();
    if ($conn) {
        $conn->close();
        return true;
    }
    return false;
}

function getDatabaseInfo() {
    return [
        'server' => DB_SERVER,
        'database' => DB_NAME,
        'username' => DB_USERNAME,
        'connected' => isDatabaseConnected(),
        'timestamp' => date('Y-m-d H:i:s')
    ];
}

// ============ TEST FUNCTION (for development) ============
if (php_sapi_name() === 'cli' && isset($argv[0]) && basename($argv[0]) === 'db_config.php') {
    echo "Database Configuration Test\n";
    echo "===========================\n\n";
    
    echo "1. Database Info:\n";
    print_r(getDatabaseInfo());
    
    echo "\n2. Database Health Check:\n";
    print_r(checkDatabaseHealth());
    
    echo "\n3. Encryption Keys:\n";
    $keys = ['caesar_shift', 'vigenere_key', 'rail_fence_rails', 'columnar_key', 'hill_matrix_key'];
    foreach ($keys as $key) {
        echo "   $key: " . getEncryptionKey($key) . "\n";
    }
    
    echo "\n4. System Statistics:\n";
    $stats = getSystemStatistics();
    if ($stats) {
        echo "   Total Passengers: " . ($stats['passengers']['total_passengers'] ?? 0) . "\n";
        echo "   First Registration: " . ($stats['passengers']['first_registration'] ?? 'N/A') . "\n";
    }
}
?>