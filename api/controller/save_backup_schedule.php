<?php
/**
 * Save backup schedule (create or update)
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

try {
    $controller = new BackupScheduleController();
    
    if ($id) {
        // Update existing
        $schedule = $controller->updateSchedule($id, $input);
        $message = 'Schedule updated successfully';
    } else {
        // Create new
        $schedule = $controller->createSchedule($input);
        $message = 'Schedule created successfully';
    }
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'schedule' => $schedule
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to save schedule: ' . $e->getMessage()
    ]);
}

