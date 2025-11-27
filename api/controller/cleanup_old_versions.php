<?php
/**
 * API Endpoint: Manually cleanup old backup versions
 * POST /api/controller/cleanup_old_versions.php
 * Body: {"table": "inspections_backup", "max_versions": 5}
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
    $input = json_decode(file_get_contents('php://input'), true);
    $tableName = $input['table'] ?? $_POST['table'] ?? null;
    $maxVersions = isset($input['max_versions']) ? (int)$input['max_versions'] : (isset($_POST['max_versions']) ? (int)$_POST['max_versions'] : 5);
    
    if (!$tableName) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Table name is required'
        ]);
        exit;
    }
    
    if ($maxVersions < 1) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'max_versions must be at least 1'
        ]);
        exit;
    }
    
    $controller = new BackupController();
    $result = $controller->cleanupOldVersions($tableName, $maxVersions);
    
    echo json_encode([
        'success' => true,
        'message' => 'Cleanup completed',
        'table' => $tableName,
        'max_versions' => $maxVersions,
        'result' => $result
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to cleanup old versions: ' . $e->getMessage()
    ]);
}


