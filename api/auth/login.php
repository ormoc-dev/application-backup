<?php
/**
 * Login API for OBO-SYSTEMAD
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Start session
session_start();

// Load database connection
require_once __DIR__ . '/../../database/db.php';

// Function to send JSON response
function sendResponse($success, $message, $data = null, $statusCode = 200)
{
    http_response_code($statusCode);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Method not allowed', null, 405);
}

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);

    // Validate input
    if (!$input) {
        sendResponse(false, 'Invalid JSON input');
    }

    $username = trim($input['username'] ?? '');
    $password = $input['password'] ?? '';

    // Validate required fields
    if (empty($username) || empty($password)) {
        sendResponse(false, 'Username and password are required');
    }

    // Sanitize username
    $username = filter_var($username, FILTER_SANITIZE_STRING);

    // Find user in database with role information
    $stmt = $pdo->prepare("
        SELECT u.id, u.name, u.password, u.status, 
               r.name as role_name
        FROM users u 
        LEFT JOIN roles r ON u.role_id = r.id 
        WHERE u.name = ? AND u.status = 'active'
    ");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user) {
        sendResponse(false, 'Invalid username or password');
    }

    // Verify password (plain text comparison - same as OBO-LGU)
    if ($password !== $user['password']) {
        sendResponse(false, 'Invalid username or password');
    }

    // Set session variables
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['name'];
    $_SESSION['role'] = $user['role_name'];
    $_SESSION['logged_in'] = true;

    // Prepare user data (without sensitive information)
    $userData = [
        'id' => $user['id'],
        'name' => $user['name'],
        'role' => $user['role_name'],
        'status' => $user['status']
    ];

    sendResponse(true, 'Login successful', [
        'user' => $userData
    ]);
    
} catch (PDOException $e) {
    error_log('Database error in login: ' . $e->getMessage());
    sendResponse(false, 'Database error occurred');
} catch (Exception $e) {
    error_log('General error in login: ' . $e->getMessage());
    sendResponse(false, 'An error occurred during login');
}

