<?php
/**
 * API Endpoint: Get backup logs
 * GET /api/controller/get_backup_logs.php?limit=50
 */

header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../../database/db.php';
require_once __DIR__ . '/../../api/auth/auth_helper.php';

// Check if user is authenticated
if (!isAuthenticated()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/backup_controller.php';

$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;

try {
    $controller = new BackupController();
    $logs = $controller->getBackupLogs($limit);
    
    echo json_encode([
        'success' => true,
        'logs' => $logs
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to get backup logs: ' . $e->getMessage()
    ]);
}

