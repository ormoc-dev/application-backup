<?php
/**
 * Test endpoint to debug inspections backup
 */

header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../../database/db.php';
require_once __DIR__ . '/../../api/auth/auth_helper.php';

if (!isAuthenticated()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    global $sourcePdo, $pdo;
    
    // Get one record from source
    $sourceRecord = $sourcePdo->query("SELECT * FROM `inspections` LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    
    // Get backup table columns
    $backupColumns = $pdo->query("DESCRIBE `inspections_backup`")->fetchAll(PDO::FETCH_COLUMN);
    
    // Get source table columns
    $sourceColumns = $sourcePdo->query("DESCRIBE `inspections`")->fetchAll(PDO::FETCH_COLUMN);
    
    $result = [
        'source_columns' => $sourceColumns,
        'backup_columns' => $backupColumns,
        'source_record_keys' => array_keys($sourceRecord),
        'mapping' => []
    ];
    
    // Check which columns match
    foreach ($sourceColumns as $col) {
        $result['mapping'][$col] = in_array($col, $backupColumns) ? 'exists' : 'missing';
    }
    
    // Check backup-only columns
    foreach ($backupColumns as $col) {
        if (!in_array($col, $sourceColumns)) {
            $result['mapping'][$col] = 'backup_only';
        }
    }
    
    echo json_encode($result, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

