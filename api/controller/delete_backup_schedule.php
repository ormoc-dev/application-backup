<?php
/**
 * Delete backup schedule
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

require_once __DIR__ . '/backup_schedule_controller.php';

$input = json_decode(file_get_contents('php://input'), true);
$id = $input['id'] ?? null;

if (!$id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Schedule ID is required']);
    exit;
}

try {
    $controller = new BackupScheduleController();
    $controller->deleteSchedule($id);
    
    echo json_encode([
        'success' => true,
        'message' => 'Schedule deleted successfully'
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete schedule: ' . $e->getMessage()
    ]);
}

