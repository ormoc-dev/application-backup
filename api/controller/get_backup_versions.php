<?php
/**
 * API Endpoint: Get backup versions for a table
 * GET /api/controller/get_backup_versions.php?table=inspections_backup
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
    $tableName = $_GET['table'] ?? null;
    
    if (!$tableName) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Table name is required. Use ?table=inspections_backup'
        ]);
        exit;
    }
    
    $controller = new BackupController();
    $versions = $controller->getBackupVersions($tableName);
    
    echo json_encode([
        'success' => true,
        'table' => $tableName,
        'versions' => $versions,
        'count' => count($versions)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to get backup versions: ' . $e->getMessage()
    ]);
}


