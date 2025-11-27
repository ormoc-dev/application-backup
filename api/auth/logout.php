<?php
/**
 * Logout API for OBO-SYSTEMAD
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

require_once __DIR__ . '/auth_helper.php';

// Logout user
logout();

echo json_encode([
    'success' => true,
    'message' => 'Logged out successfully'
]);

