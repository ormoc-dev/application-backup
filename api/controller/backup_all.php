<?php
/**
 * API Endpoint: Backup all inspection data from OBO-LGU
 * POST /api/controller/backup_all.php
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

try {
    $controller = new BackupController();
    $results = $controller->backupAllInspections();
    
    echo json_encode([
        'success' => true,
        'message' => 'Backup process completed',
        'results' => $results
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Backup failed: ' . $e->getMessage()
    ]);
}

