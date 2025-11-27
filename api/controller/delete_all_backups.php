<?php
/**
 * API Endpoint: Delete ALL backups across ALL tables
 * POST /api/controller/delete_all_backups.php
 * Body: {"confirm": "DELETE_ALL_BACKUPS", "confirm_again": true}
 * 
 * WARNING: This will permanently delete ALL backup versions for ALL tables!
 * This action CANNOT be undone!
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
    $confirm = $input['confirm'] ?? $_POST['confirm'] ?? null;
    $confirmAgain = isset($input['confirm_again']) ? (bool)$input['confirm_again'] : (isset($_POST['confirm_again']) ? (bool)$_POST['confirm_again'] : false);
    
    // Double confirmation required for safety
    if ($confirm !== 'DELETE_ALL_BACKUPS' || $confirmAgain !== true) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Double confirmation required to delete all backups.',
            'required' => [
                'confirm' => 'DELETE_ALL_BACKUPS',
                'confirm_again' => true
            ],
            'warning' => 'This action will permanently delete ALL backup versions for ALL tables and CANNOT be undone!',
            'example' => [
                'confirm' => 'DELETE_ALL_BACKUPS',
                'confirm_again' => true
            ]
        ]);
        exit;
    }
    
    $controller = new BackupController();
    $result = $controller->deleteAllBackups();
    
    echo json_encode([
        'success' => true,
        'message' => 'All backups deleted successfully across all tables',
        'result' => $result,
        'warning' => 'All backup data has been permanently deleted and cannot be recovered.'
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete all backups: ' . $e->getMessage()
    ]);
}


