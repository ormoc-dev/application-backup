<?php
/**
 * Manually run a specific schedule now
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
require_once __DIR__ . '/backup_controller.php';

$input = json_decode(file_get_contents('php://input'), true);
$scheduleId = $input['schedule_id'] ?? null;

if (!$scheduleId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Schedule ID is required']);
    exit;
}

try {
    $scheduleController = new BackupScheduleController();
    $backupController = new BackupController();
    
    // Get the schedule
    $schedule = $scheduleController->getSchedule($scheduleId);
    if (!$schedule) {
        throw new Exception("Schedule not found");
    }
    
    if (!$schedule['is_active']) {
        throw new Exception("Schedule is not active");
    }
    
    // Run the backup based on schedule type
    if ($schedule['backup_type'] === 'full') {
        // Full backup
        $result = $backupController->backupAllInspections();
        $backupResult = [
            'type' => 'full',
            'result' => $result
        ];
    } else {
        // Incremental backup
        $tables = [
            'inspections' => 'inspections_backup',
            'mechanical_inspections' => 'mechanical_inspections_backup',
            'line_grade_inspections' => 'line_grade_inspections_backup',
            'architectural_inspections' => 'architectural_inspections_backup',
            'civil_structural_inspections' => 'civil_structural_inspections_backup',
            'sanitary_plumbing_inspections' => 'sanitary_plumbing_inspections_backup',
            'electrical_electronics_inspections' => 'electrical_electronics_inspections_backup',
            'inspection_permits' => 'inspection_permits_backup'
        ];
        
        $incrementalResults = [];
        foreach ($tables as $sourceTable => $backupTable) {
            try {
                $result = $backupController->incrementalBackup($sourceTable, $backupTable);
                $incrementalResults[$sourceTable] = $result;
            } catch (Exception $e) {
                $incrementalResults[$sourceTable] = [
                    'success' => false,
                    'error' => $e->getMessage()
                ];
            }
        }
        
        $backupResult = [
            'type' => 'incremental',
            'result' => $incrementalResults
        ];
    }
    
    // Mark schedule as executed
    $scheduleController->markExecuted($scheduleId);
    
    echo json_encode([
        'success' => true,
        'message' => 'Schedule executed successfully',
        'schedule_name' => $schedule['schedule_name'],
        'backup_result' => $backupResult
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to run schedule: ' . $e->getMessage()
    ]);
}

