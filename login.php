<?php
// login.php - Passenger login endpoint using encrypted username variants
require_once 'db_config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$conn = getDatabaseConnection();
if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON input']);
    $conn->close();
    exit;
}

if (!isset($input['username']) || !isset($input['password'])) {
    echo json_encode(['success' => false, 'message' => 'Missing credentials']);
    $conn->close();
    exit;
}

// Expecting encrypted username object with keys: caesar, vigenere, rail, columnar, hill
$u = $input['username'];
$u_caesar = $u['caesar'] ?? '';
$u_vigenere = $u['vigenere'] ?? '';
$u_rail = $u['rail'] ?? '';
$u_columnar = $u['columnar'] ?? '';
$u_hill = $u['hill'] ?? '';

// Prepare query to find passenger by any encrypted username column
$sql = "SELECT * FROM passengers WHERE username_caesar = ? OR username_vigenere = ? OR username_rail = ? OR username_columnar = ? OR username_hill = ? LIMIT 1";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    $conn->close();
    exit;
}

$stmt->bind_param("sssss", $u_caesar, $u_vigenere, $u_rail, $u_columnar, $u_hill);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid username or password']);
    $stmt->close();
    $conn->close();
    exit;
}

$row = $result->fetch_assoc();

// Verify password
if (!password_verify($input['password'], $row['password_hash'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid username or password']);
    $stmt->close();
    $conn->close();
    exit;
}

// Build passenger data response with encrypted fields grouped
$passenger = [
    'id' => $row['id'],
    'registration_date' => $row['registration_date'],
    'gender' => $row['gender'],
    'encryptions' => [
        'caesar' => [
            'name' => $row['name_caesar'],
            'username' => $row['username_caesar'],
            'age' => $row['age_caesar'],
            'email' => $row['email_caesar'],
            'passport' => $row['passport_caesar']
        ],
        'vigenere' => [
            'name' => $row['name_vigenere'],
            'username' => $row['username_vigenere'],
            'age' => $row['age_vigenere'],
            'email' => $row['email_vigenere'],
            'passport' => $row['passport_vigenere']
        ],
        'rail' => [
            'name' => $row['name_rail'],
            'username' => $row['username_rail'],
            'age' => $row['age_rail'],
            'email' => $row['email_rail'],
            'passport' => $row['passport_rail']
        ],
        'columnar' => [
            'name' => $row['name_columnar'],
            'username' => $row['username_columnar'],
            'age' => $row['age_columnar'],
            'email' => $row['email_columnar'],
            'passport' => $row['passport_columnar']
        ],
        'hill' => [
            'name' => $row['name_hill'],
            'username' => $row['username_hill'],
            'age' => $row['age_hill'],
            'email' => $row['email_hill'],
            'passport' => $row['passport_hill']
        ]
    ]
];

// Log login
logActivity('passenger_login_success', $row['id'], $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');

echo json_encode(['success' => true, 'passenger' => $passenger]);

$stmt->close();
$conn->close();

?>