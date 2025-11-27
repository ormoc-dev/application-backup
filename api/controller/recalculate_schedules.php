<?php
/**
 * Recalculate all schedule next run times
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

try {
    $controller = new BackupScheduleController();
    $count = $controller->recalculateAllSchedules();
    
    echo json_encode([
        'success' => true,
        'message' => "Recalculated {$count} schedule(s)",
        'count' => $count
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to recalculate schedules: ' . $e->getMessage()
    ]);
}

