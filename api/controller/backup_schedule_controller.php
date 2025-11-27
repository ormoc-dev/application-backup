<?php
/**
 * Backup Schedule Controller
 * Manages automatic backup schedules
 */

require_once __DIR__ . '/../../database/db.php';

class BackupScheduleController {
    private $pdo;
    
    public function __construct() {
        global $pdo;
        $this->pdo = $pdo;
        
        // Ensure timezone is set to Philippines
        date_default_timezone_set('Asia/Manila');
    }
    
    /**
     * Get all backup schedules
     */
    public function getSchedules() {
        $stmt = $this->pdo->query("SELECT * FROM backup_schedules ORDER BY schedule_type, time_of_day");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get a specific schedule by ID
     */
    public function getSchedule($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM backup_schedules WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Create a new backup schedule
     */
    public function createSchedule($data) {
        $sql = "INSERT INTO backup_schedules 
                (schedule_name, schedule_type, backup_type, max_versions, auto_cleanup, time_of_day, day_of_week, day_of_month, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $data['schedule_name'],
            $data['schedule_type'],
            $data['backup_type'] ?? 'incremental',
            $data['max_versions'] ?? 5,
            $data['auto_cleanup'] ?? 1,
            $data['time_of_day'] ?? '02:00:00',
            $data['day_of_week'] ?? null,
            $data['day_of_month'] ?? null,
            $data['is_active'] ?? 1
        ]);
        
        $id = $this->pdo->lastInsertId();
        $this->calculateNextRun($id);
        
        return $this->getSchedule($id);
    }
    
    /**
     * Update a backup schedule
     */
    public function updateSchedule($id, $data) {
        $sql = "UPDATE backup_schedules SET 
                schedule_name = ?,
                schedule_type = ?,
                backup_type = ?,
                max_versions = ?,
                auto_cleanup = ?,
                time_of_day = ?,
                day_of_week = ?,
                day_of_month = ?,
                is_active = ?
                WHERE id = ?";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $data['schedule_name'],
            $data['schedule_type'],
            $data['backup_type'] ?? 'incremental',
            $data['max_versions'] ?? 5,
            $data['auto_cleanup'] ?? 1,
            $data['time_of_day'] ?? '02:00:00',
            $data['day_of_week'] ?? null,
            $data['day_of_month'] ?? null,
            $data['is_active'] ?? 1,
            $id
        ]);
        
        $this->calculateNextRun($id);
        
        return $this->getSchedule($id);
    }
    
    /**
     * Delete a backup schedule
     */
    public function deleteSchedule($id) {
        $stmt = $this->pdo->prepare("DELETE FROM backup_schedules WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    /**
     * Calculate next run time for a schedule
     */
    public function calculateNextRun($id) {
        $schedule = $this->getSchedule($id);
        if (!$schedule || !$schedule['is_active']) {
            return null;
        }
        
        // Use Philippines timezone
        $timezone = new DateTimeZone('Asia/Manila');
        $now = new DateTime('now', $timezone);
        $timeParts = explode(':', $schedule['time_of_day']);
        $hour = (int)$timeParts[0];
        $minute = (int)$timeParts[1];
        
        $nextRun = new DateTime('now', $timezone);
        $nextRun->setTime($hour, $minute, 0);
        
        switch ($schedule['schedule_type']) {
            case 'daily':
                // If time has passed today, schedule for tomorrow
                if ($nextRun <= $now) {
                    $nextRun->modify('+1 day');
                }
                break;
                
            case 'weekly':
                $dayOfWeek = $schedule['day_of_week'] ?? 1; // Default to Monday
                $currentDayOfWeek = (int)$now->format('w'); // 0=Sunday, 1=Monday, etc.
                
                $daysUntil = $dayOfWeek - $currentDayOfWeek;
                if ($daysUntil < 0) {
                    $daysUntil += 7; // Next week
                } else if ($daysUntil == 0 && $nextRun <= $now) {
                    $daysUntil = 7; // Same day but time passed, so next week
                }
                
                $nextRun->modify("+{$daysUntil} days");
                break;
                
            case 'monthly':
                $dayOfMonth = $schedule['day_of_month'] ?? 1;
                $currentDay = (int)$now->format('d');
                
                if ($currentDay < $dayOfMonth) {
                    // This month
                    $nextRun->setDate((int)$now->format('Y'), (int)$now->format('m'), $dayOfMonth);
                } else if ($currentDay == $dayOfMonth && $nextRun <= $now) {
                    // Same day but time passed, so next month
                    $nextRun->modify('+1 month');
                    $nextRun->setDate((int)$nextRun->format('Y'), (int)$nextRun->format('m'), $dayOfMonth);
                } else {
                    // Next month
                    $nextRun->modify('+1 month');
                    $nextRun->setDate((int)$nextRun->format('Y'), (int)$nextRun->format('m'), $dayOfMonth);
                }
                break;
        }
        
        // Update next_run_at
        $stmt = $this->pdo->prepare("UPDATE backup_schedules SET next_run_at = ? WHERE id = ?");
        $stmt->execute([$nextRun->format('Y-m-d H:i:s'), $id]);
        
        return $nextRun;
    }
    
    /**
     * Get schedules that are due to run
     */
    public function getDueSchedules() {
        // Use Philippines timezone
        date_default_timezone_set('Asia/Manila');
        $now = date('Y-m-d H:i:s');
        
        // Get schedules that are due (next_run_at is in the past or null)
        // Also include schedules that don't have next_run_at set yet
        $stmt = $this->pdo->prepare("
            SELECT * FROM backup_schedules 
            WHERE is_active = 1 
            AND (next_run_at IS NULL OR next_run_at <= ?)
            ORDER BY next_run_at ASC, id ASC
        ");
        $stmt->execute([$now]);
        $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // For schedules without next_run_at, calculate it now
        foreach ($schedules as &$schedule) {
            if (!$schedule['next_run_at']) {
                $this->calculateNextRun($schedule['id']);
                // Reload to get the calculated next_run_at
                $schedule = $this->getSchedule($schedule['id']);
            }
        }
        
        // Filter again to only get those that are actually due
        $dueSchedules = [];
        foreach ($schedules as $schedule) {
            if ($schedule['next_run_at'] && $schedule['next_run_at'] <= $now) {
                $dueSchedules[] = $schedule;
            }
        }
        
        return $dueSchedules;
    }
    
    /**
     * Recalculate next run times for all active schedules
     */
    public function recalculateAllSchedules() {
        $stmt = $this->pdo->query("SELECT id FROM backup_schedules WHERE is_active = 1");
        $schedules = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($schedules as $id) {
            $this->calculateNextRun($id);
        }
        
        return count($schedules);
    }
    
    /**
     * Mark schedule as executed
     */
    public function markExecuted($id) {
        // Use Philippines timezone
        date_default_timezone_set('Asia/Manila');
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare("
            UPDATE backup_schedules 
            SET last_run_at = ?, 
                next_run_at = NULL 
            WHERE id = ?
        ");
        $stmt->execute([$now, $id]);
        
        // Recalculate next run
        $this->calculateNextRun($id);
    }
    
    /**
     * Manually trigger a schedule to run now
     */
    public function runScheduleNow($id) {
        $schedule = $this->getSchedule($id);
        if (!$schedule) {
            throw new Exception("Schedule not found");
        }
        
        if (!$schedule['is_active']) {
            throw new Exception("Schedule is not active");
        }
        
        // Mark as executed (will recalculate next run)
        $this->markExecuted($id);
        
        return $schedule;
    }
}

