<?php
/**
 * Auto-check and run schedules - Simple version that runs when called
 * This can be set to run every minute via a simple scheduler
 */

// Set timezone
date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../../database/db.php';
require_once __DIR__ . '/backup_schedule_controller.php';
require_once __DIR__ . '/backup_controller.php';

try {
    $scheduleController = new BackupScheduleController();
    $backupController = new BackupController();
    
    // Get all active schedules
    $schedules = $scheduleController->getSchedules();
    $activeSchedules = array_filter($schedules, function($s) {
        return $s['is_active'] == 1;
    });
    
    $now = new DateTime('now', new DateTimeZone('Asia/Manila'));
    $currentTime = $now->format('H:i');
    $currentDate = $now->format('Y-m-d');
    
    $executed = 0;
    $results = [];
    
    foreach ($activeSchedules as $schedule) {
        // Parse schedule time (HH:MM format)
        $scheduleTime = substr($schedule['time_of_day'], 0, 5); // Get HH:MM from "HH:MM:SS"
        
        // Simple comparison: Does current time match schedule time?
        // Allow 1 minute window (current time can be schedule time or 1 minute after)
        $currentHour = (int)$now->format('H');
        $currentMinute = (int)$now->format('i');
        $scheduleParts = explode(':', $scheduleTime);
        $scheduleHour = (int)$scheduleParts[0];
        $scheduleMinute = (int)$scheduleParts[1];
        
        // Check if time matches (current time = schedule time, or 1 minute after)
        $timeMatches = false;
        if ($currentHour == $scheduleHour) {
            // Same hour - check minutes
            if ($currentMinute == $scheduleMinute || $currentMinute == $scheduleMinute + 1) {
                $timeMatches = true;
            }
        }
        
        if ($timeMatches) {
            // Check if it already ran today
            $lastRun = $schedule['last_run_at'] ? new DateTime($schedule['last_run_at'], new DateTimeZone('Asia/Manila')) : null;
            $ranToday = false;
            
            if ($lastRun) {
                $ranToday = $lastRun->format('Y-m-d') === $currentDate;
            }
            
            // Only run if it hasn't run today
            if (!$ranToday) {
                try {
                    // Check schedule type matches today
                    $shouldRun = false;
                    
                    if ($schedule['schedule_type'] === 'daily') {
                        $shouldRun = true; // Daily always runs
                    } elseif ($schedule['schedule_type'] === 'weekly') {
                        // Check if today is the scheduled day of week
                        $currentDayOfWeek = (int)$now->format('w'); // 0=Sunday, 1=Monday, etc.
                        $shouldRun = ($currentDayOfWeek == $schedule['day_of_week']);
                    } elseif ($schedule['schedule_type'] === 'monthly') {
                        // Check if today is the scheduled day of month
                        $currentDay = (int)$now->format('d');
                        $shouldRun = ($currentDay == $schedule['day_of_month']);
                    }
                    
                    if ($shouldRun) {
                        $scheduleId = $schedule['id'];
                        
                        // Run the backup with versioning support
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
                                    error_log("Full backup error for {$sourceTable}: " . $e->getMessage());
                                }
                            }
                            $result = ['success' => true, 'results' => $fullResults];
                        } else {
                            // Incremental backup with versioning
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
                                    error_log("Incremental backup error for {$sourceTable}: " . $e->getMessage());
                                }
                            }
                            $result = ['success' => true, 'results' => $incrementalResults];
                        }
                        
                        // Mark as executed
                        $scheduleController->markExecuted($schedule['id']);
                        $executed++;
                        
                        $results[] = [
                            'schedule' => $schedule['schedule_name'],
                            'schedule_id' => $scheduleId,
                            'type' => $schedule['backup_type'],
                            'success' => true,
                            'time' => $currentTime,
                            'result' => $result
                        ];
                    }
                } catch (Exception $e) {
                    $results[] = [
                        'schedule' => $schedule['schedule_name'],
                        'success' => false,
                        'error' => $e->getMessage()
                    ];
                    error_log("Auto-backup error: " . $e->getMessage());
                }
            }
        }
    }
    
    // Return JSON if called via web, or output if CLI
    if (php_sapi_name() === 'cli') {
        if ($executed > 0) {
            echo "Executed {$executed} schedule(s) at {$currentTime}\n";
        }
    } else {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'executed' => $executed,
            'current_time' => $currentTime,
            'results' => $results
        ]);
    }
    
} catch (Exception $e) {
    if (php_sapi_name() === 'cli') {
        echo "Error: " . $e->getMessage() . "\n";
    } else {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
}

