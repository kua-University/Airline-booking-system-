<?php
// register.php - Passenger Registration Backend with db_config.php
require_once 'db_config.php';

// Set headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Get database connection
$conn = getDatabaseConnection();
if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed. Please check server configuration.']);
    exit;
}

// Get POST data
$jsonInput = file_get_contents('php://input');
$data = json_decode($jsonInput, true);

// Validate input
if (!$data || json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON data received.']);
    $conn->close();
    exit;
}

// Log the registration attempt
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
logActivity('passenger_registration_attempt', null, $ipAddress, $userAgent);

// Validate required fields
$requiredFields = ['name', 'username', 'gender', 'age', 'passport', 'password'];
foreach ($requiredFields as $field) {
    if (!isset($data[$field]) || empty($data[$field])) {
        echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
        $conn->close();
        exit;
    }
}

// Check if password and confirmPassword match
if (isset($data['confirmPassword']) && $data['password'] !== $data['confirmPassword']) {
    echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
    $conn->close();
    exit;
}

// Generate a unique encryption key for this passenger
$encryption_key = bin2hex(random_bytes(16));

// Hash the password
$password_hash = password_hash($data['password'], PASSWORD_DEFAULT);

// Prepare the SQL query
$sql = "INSERT INTO passengers (
    name_caesar, name_vigenere, name_rail, name_columnar, name_hill,
    username_caesar, username_vigenere, username_rail, username_columnar, username_hill,
    gender,
    age_caesar, age_vigenere, age_rail, age_columnar, age_hill,
    email_caesar, email_vigenere, email_rail, email_columnar, email_hill,
    passport_caesar, passport_vigenere, passport_rail, passport_columnar, passport_hill,
    password_hash, encryption_key
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

// Prepare statement
$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database preparation failed: ' . $conn->error]);
    $conn->close();
    exit;
}

// Bind parameters - assign to local variables so bind_param can take references
$name_caesar = $data['name']['caesar'] ?? '';
$name_vigenere = $data['name']['vigenere'] ?? '';
$name_rail = $data['name']['rail'] ?? '';
$name_columnar = $data['name']['columnar'] ?? '';
$name_hill = $data['name']['hill'] ?? '';

$username_caesar = $data['username']['caesar'] ?? '';
$username_vigenere = $data['username']['vigenere'] ?? '';
$username_rail = $data['username']['rail'] ?? '';
$username_columnar = $data['username']['columnar'] ?? '';
$username_hill = $data['username']['hill'] ?? '';

$gender = $data['gender'];

$age_caesar = $data['age']['caesar'] ?? '';
$age_vigenere = $data['age']['vigenere'] ?? '';
$age_rail = $data['age']['rail'] ?? '';
$age_columnar = $data['age']['columnar'] ?? '';
$age_hill = $data['age']['hill'] ?? '';

$email_caesar = $data['email']['caesar'] ?? '';
$email_vigenere = $data['email']['vigenere'] ?? '';
$email_rail = $data['email']['rail'] ?? '';
$email_columnar = $data['email']['columnar'] ?? '';
$email_hill = $data['email']['hill'] ?? '';

$passport_caesar = $data['passport']['caesar'] ?? '';
$passport_vigenere = $data['passport']['vigenere'] ?? '';
$passport_rail = $data['passport']['rail'] ?? '';
$passport_columnar = $data['passport']['columnar'] ?? '';
$passport_hill = $data['passport']['hill'] ?? '';

$bindSuccess = $stmt->bind_param(
    "ssssssssssssssssssssssssssss",
    $name_caesar,
    $name_vigenere,
    $name_rail,
    $name_columnar,
    $name_hill,
    $username_caesar,
    $username_vigenere,
    $username_rail,
    $username_columnar,
    $username_hill,
    $gender,
    $age_caesar,
    $age_vigenere,
    $age_rail,
    $age_columnar,
    $age_hill,
    $email_caesar,
    $email_vigenere,
    $email_rail,
    $email_columnar,
    $email_hill,
    $passport_caesar,
    $passport_vigenere,
    $passport_rail,
    $passport_columnar,
    $passport_hill,
    $password_hash,
    $encryption_key
);

if (!$bindSuccess) {
    echo json_encode(['success' => false, 'message' => 'Parameter binding failed: ' . $stmt->error]);
    $stmt->close();
    $conn->close();
    exit;
}

// Execute the statement
if ($stmt->execute()) {
    $passengerId = $stmt->insert_id;
    
    // Log successful registration
    logActivity('passenger_registered_successfully', $passengerId, $ipAddress, $userAgent);
    
    // Get encryption keys for response
    $caesarKey = getEncryptionKey('caesar_shift');
    $vigenereKey = getEncryptionKey('vigenere_key');
    $railKey = getEncryptionKey('rail_fence_rails');
    $columnarKey = getEncryptionKey('columnar_key');
    $hillKey = getEncryptionKey('hill_matrix_key');
    
    // Prepare success response with encryption details
    $response = [
        'success' => true,
        'message' => 'Passenger registered successfully with 5-layer encryption!',
        'passenger_id' => $passengerId,
        'encryption_details' => [
            'caesar_shift' => $caesarKey,
            'vigenere_key' => $vigenereKey,
            'rail_fence_rails' => $railKey,
            'columnar_key' => $columnarKey,
            'hill_matrix_key' => $hillKey,
            'unique_key' => $encryption_key
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($response);
    
} else {
    // Check for duplicate username
    if ($conn->errno == 1062) { // MySQL duplicate entry error code
        echo json_encode(['success' => false, 'message' => 'Username already exists. Please choose another.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Registration failed: ' . $stmt->error]);
    }
    
    // Log registration failure
    logActivity('passenger_registration_failed', null, $ipAddress, $userAgent);
}

// Clean up
$stmt->close();
$conn->close();

// Optional: Create backup after successful registration
if (isset($response['success']) && $response['success'] === true) {
    // Run backup in background (non-blocking)
    if (function_exists('shell_exec')) {
        // This runs asynchronously without waiting
        shell_exec('php -f create_backup.php > /dev/null 2>&1 &');
    }
}
?>