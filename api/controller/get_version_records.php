<?php
/**
 * API Endpoint: Get records from a specific backup version
 * GET /api/controller/get_version_records.php?table=inspections_backup&version_id=1234567890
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
    $versionId = $_GET['version_id'] ?? null;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : null;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    
    if (!$tableName || !$versionId) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Table name and version_id are required. Use ?table=inspections_backup&version_id=1234567890'
        ]);
        exit;
    }
    
    $controller = new BackupController();
    $records = $controller->getVersionRecords($tableName, $versionId, $limit, $offset);
    
    echo json_encode([
        'success' => true,
        'table' => $tableName,
        'version_id' => $versionId,
        'records' => $records,
        'count' => count($records),
        'limit' => $limit,
        'offset' => $offset
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to get version records: ' . $e->getMessage()
    ]);
}


