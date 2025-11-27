<?php
/**
 * API Endpoint: Delete all backups for a specific table
 * POST /api/controller/delete_all_backups_table.php
 * Body: {"table": "inspections_backup", "confirm": true}
 * 
 * WARNING: This will permanently delete ALL backup versions for the specified table!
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
    $confirm = isset($input['confirm']) ? (bool)$input['confirm'] : (isset($_POST['confirm']) ? (bool)$_POST['confirm'] : false);
    
    if (!$tableName) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Table name is required. Use {"table": "inspections_backup", "confirm": true}'
        ]);
        exit;
    }
    
    // Safety check: require explicit confirmation
    if ($confirm !== true) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Confirmation required. Set "confirm": true to proceed with deletion.',
            'warning' => 'This action will permanently delete ALL backup versions for this table and cannot be undone!'
        ]);
        exit;
    }
    
    // Validate table name to prevent SQL injection
    $allowedTables = [
        'inspections_backup',
        'mechanical_inspections_backup',
        'line_grade_inspections_backup',
        'architectural_inspections_backup',
        'civil_structural_inspections_backup',
        'sanitary_plumbing_inspections_backup',
        'electrical_electronics_inspections_backup',
        'inspection_permits_backup',
        'inspection_media_backup',
        'excel_imports_backup',
        'excel_import_data_backup',
        'transaction_sequences_backup'
    ];
    
    if (!in_array($tableName, $allowedTables)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid table name. Allowed tables: ' . implode(', ', $allowedTables)
        ]);
        exit;
    }
    
    $controller = new BackupController();
    $result = $controller->deleteAllBackupsForTable($tableName);
    
    echo json_encode([
        'success' => true,
        'message' => "All backups deleted for table: {$tableName}",
        'result' => $result
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete backups: ' . $e->getMessage()
    ]);
}


