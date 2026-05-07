<?php
// get_passengers.php - Retrieve Passengers Backend with db_config.php
require_once 'db_config.php';

// Set headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Get database connection
$conn = getDatabaseConnection();
if (!$conn) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// Get decryption method from query parameter
$method = isset($_GET['method']) ? $_GET['method'] : 'all';
$method = sanitizeInput($method);

// Validate method
$validMethods = ['all', 'caesar', 'vigenere', 'rail', 'columnar', 'hill'];
if (!in_array($method, $validMethods)) {
    $method = 'all';
}

// Log the data retrieval
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
logActivity('passenger_data_retrieval', null, $ipAddress, $userAgent);

// Build SQL query based on method
if ($method === 'all') {
    // For 'all' method, show all encrypted versions
    $sql = "SELECT 
                id,
                name_caesar, name_vigenere, name_rail, name_columnar, name_hill,
                username_caesar, username_vigenere, username_rail, username_columnar, username_hill,
                gender,
                age_caesar, age_vigenere, age_rail, age_columnar, age_hill,
                email_caesar, email_vigenere, email_rail, email_columnar, email_hill,
                passport_caesar, passport_vigenere, passport_rail, passport_columnar, passport_hill,
                registration_date,
                encryption_key
            FROM passengers 
            ORDER BY registration_date DESC";
} else {
    // For specific method, show only that method's encrypted data
    $columns = [
        'caesar' => ['name_caesar', 'username_caesar', 'age_caesar', 'email_caesar', 'passport_caesar'],
        'vigenere' => ['name_vigenere', 'username_vigenere', 'age_vigenere', 'email_vigenere', 'passport_vigenere'],
        'rail' => ['name_rail', 'username_rail', 'age_rail', 'email_rail', 'passport_rail'],
        'columnar' => ['name_columnar', 'username_columnar', 'age_columnar', 'email_columnar', 'passport_columnar'],
        'hill' => ['name_hill', 'username_hill', 'age_hill', 'email_hill', 'passport_hill']
    ];
    
    $selectedColumns = $columns[$method];
    $sql = "SELECT 
                id,
                {$selectedColumns[0]} as name,
                {$selectedColumns[1]} as username,
                gender,
                {$selectedColumns[2]} as age,
                {$selectedColumns[3]} as email,
                {$selectedColumns[4]} as passport,
                registration_date,
                encryption_key
            FROM passengers 
            ORDER BY registration_date DESC";
}

// Execute query
$result = $conn->query($sql);

$passengers = [];

if ($result && $result->num_rows > 0) {
    if ($method === 'all') {
        // For 'all' method, include all encryption versions
        while ($row = $result->fetch_assoc()) {
            $passenger = [
                'id' => $row['id'],
                'registration_date' => $row['registration_date'],
                'gender' => $row['gender'],
                'encryption_key' => $row['encryption_key'],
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
            $passengers[] = $passenger;
        }
    } else {
        // For specific method
        while ($row = $result->fetch_assoc()) {
            $passenger = [
                'id' => $row['id'],
                'name' => $row['name'],
                'username' => $row['username'],
                'gender' => $row['gender'],
                'age' => $row['age'],
                'email' => $row['email'] ?: 'N/A',
                'passport' => $row['passport'],
                'registration_date' => $row['registration_date'],
                'encryption_key' => $row['encryption_key'],
                'encryption_method' => $method
            ];
            $passengers[] = $passenger;
        }
    }
    
    // Log successful retrieval
    logActivity('passenger_data_retrieved_successfully', null, $ipAddress, $userAgent);
} else {
    // No passengers found
    $passengers = [];
    logActivity('no_passengers_found', null, $ipAddress, $userAgent);
}

// Add metadata to response
$response = [
    'success' => true,
    'count' => count($passengers),
    'method' => $method,
    'timestamp' => date('Y-m-d H:i:s'),
    'passengers' => $passengers
];

echo json_encode($response);

// Clean up
if ($result) {
    $result->free();
}
$conn->close();
?>