<?php
/**
 * API Endpoint: Incremental backup (only changed records)
 * POST /api/controller/incremental_backup.php
 * Body: { "table_name": "inspections" }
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

$input = json_decode(file_get_contents('php://input'), true);
$tableName = $input['table_name'] ?? null;
$backupTableName = $input['backup_table_name'] ?? null;

if (!$tableName) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Table name is required']);
    exit;
}

try {
    $controller = new BackupController();
    $result = $controller->incrementalBackup($tableName, $backupTableName);
    
    echo json_encode($result);
    
} catch (Exception $e) {
    http_response_code(500);
    error_log('Incremental backup error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Incremental backup failed: ' . $e->getMessage()
    ]);
}

