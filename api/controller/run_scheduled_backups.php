<?php
/**
 * Run scheduled backups - This should be called by cron/scheduler
 * Usage: php api/controller/run_scheduled_backups.php
 * Or via web: /api/controller/run_scheduled_backups.php
 */

// Allow both CLI and web access
// For CLI (cron), no authentication needed
// For web access, require authentication
if (php_sapi_name() !== 'cli') {
    header('Content-Type: application/json');
    session_start();
    require_once __DIR__ . '/../../api/auth/auth_helper.php';
    if (!isAuthenticated()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
} else {
    // For CLI, set timezone explicitly
    date_default_timezone_set('Asia/Manila');
}

require_once __DIR__ . '/../../database/db.php';
require_once __DIR__ . '/backup_schedule_controller.php';
require_once __DIR__ . '/backup_controller.php';

// Set timezone to Philippines
date_default_timezone_set('Asia/Manila');

try {
    $scheduleController = new BackupScheduleController();
    $backupController = new BackupController();
    
    // Get schedules that are due
    $dueSchedules = $scheduleController->getDueSchedules();
    
    if (empty($dueSchedules)) {
        $response = [
            'success' => true,
            'message' => 'No scheduled backups due',
            'executed' => 0
        ];
        
        if (php_sapi_name() === 'cli') {
            echo "No scheduled backups due.\n";
        } else {
            echo json_encode($response);
        }
        exit(0);
    }
    
    $executed = 0;
    $results = [];
    
    foreach ($dueSchedules as $schedule) {
        try {
            $scheduleId = $schedule['id'];
            
            if ($schedule['backup_type'] === 'full') {
                // Full backup - backup all tables with versioning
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
                
                $fullResults = [];
                foreach ($tables as $sourceTable => $backupTable) {
                    try {
                        $result = $backupController->backupTable($sourceTable, $backupTable, $scheduleId);
                        $fullResults[$sourceTable] = $result;
                    } catch (Exception $e) {
                        $fullResults[$sourceTable] = [
                            'success' => false,
                            'error' => $e->getMessage()
                        ];
                    }
                }
                
                $results[$schedule['id']] = [
                    'schedule_name' => $schedule['schedule_name'],
                    'type' => 'full',
                    'success' => true,
                    'result' => $fullResults
                ];
            } else {
                // Incremental backup - backup all tables incrementally with versioning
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
                        $result = $backupController->incrementalBackup($sourceTable, $backupTable, $scheduleId);
                        $incrementalResults[$sourceTable] = $result;
                    } catch (Exception $e) {
                        $incrementalResults[$sourceTable] = [
                            'success' => false,
                            'error' => $e->getMessage()
                        ];
                    }
                }
                
                $results[$schedule['id']] = [
                    'schedule_name' => $schedule['schedule_name'],
                    'type' => 'incremental',
                    'success' => true,
                    'result' => $incrementalResults
                ];
            }
            
            // Mark as executed
            $scheduleController->markExecuted($schedule['id']);
            $executed++;
            
        } catch (Exception $e) {
            $results[$schedule['id']] = [
                'schedule_name' => $schedule['schedule_name'],
                'success' => false,
                'error' => $e->getMessage()
            ];
            error_log("Scheduled backup failed for schedule {$schedule['id']}: " . $e->getMessage());
        }
    }
    
    $response = [
        'success' => true,
        'message' => "Executed {$executed} scheduled backup(s)",
        'executed' => $executed,
        'results' => $results
    ];
    
    if (php_sapi_name() === 'cli') {
        echo "Executed {$executed} scheduled backup(s).\n";
        foreach ($results as $result) {
            echo "- {$result['schedule_name']}: " . ($result['success'] ? 'Success' : 'Failed') . "\n";
        }
    } else {
        echo json_encode($response);
    }
    
} catch (Exception $e) {
    $error = [
        'success' => false,
        'message' => 'Failed to run scheduled backups: ' . $e->getMessage()
    ];
    
    if (php_sapi_name() === 'cli') {
        echo "Error: " . $e->getMessage() . "\n";
        exit(1);
    } else {
        http_response_code(500);
        echo json_encode($error);
    }
}

