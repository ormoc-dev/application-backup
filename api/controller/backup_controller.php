<?php
/**
 * Backup Controller
 * Handles backing up data from OBO-LGU to OBO-SYSTEMAD
 */

require_once __DIR__ . '/../../database/db.php';

class BackupController {
    private $pdo; // Backup database
    private $sourcePdo; // OBO-LGU database
    
    public function __construct() {
        global $pdo, $sourcePdo;
        $this->pdo = $pdo;
        $this->sourcePdo = $sourcePdo;
        
        if (!$this->pdo) {
            throw new Exception("Cannot connect to backup database");
        }
        
        // Source database is optional for stats - we'll handle gracefully
    }
    
    /**
     * Backup a specific table from source to backup database
     * With versioning support - creates new version instead of overwriting
     */
    public function backupTable($tableName, $backupTableName = null, $scheduleId = null) {
        if (!$this->sourcePdo) {
            throw new Exception("Cannot connect to source database (OBO-LGU). Please check your database configuration.");
        }
        
        if ($backupTableName === null) {
            $backupTableName = $tableName . '_backup';
        }
        
        try {
            // Generate unique backup version ID
            $backupVersionId = $this->generateBackupVersionId();
            
            // Get next version number for this table
            $versionNumber = $this->getNextVersionNumber($backupTableName);
            
            // Get version retention settings from schedule if provided
            $maxVersions = 5; // Default
            $autoCleanup = true;
            if ($scheduleId) {
                $schedule = $this->getScheduleSettings($scheduleId);
                if ($schedule) {
                    $maxVersions = (int)($schedule['max_versions'] ?? 5);
                    $autoCleanup = (bool)($schedule['auto_cleanup'] ?? true);
                }
            }
            
            // Start backup log with version info
            $logId = $this->startBackupLog($tableName, $backupTableName, 'full', $backupVersionId, $versionNumber);
            
            // Get all records from source table
            $sourceRecords = $this->sourcePdo->query("SELECT * FROM `{$tableName}`")->fetchAll(PDO::FETCH_ASSOC);
            $recordCount = count($sourceRecords);
            
            if ($recordCount === 0) {
                $this->completeBackupLog($logId, 0, 'No records to backup');
                return [
                    'success' => true, 
                    'message' => 'No records to backup', 
                    'count' => 0,
                    'backup_version_id' => $backupVersionId,
                    'version_number' => $versionNumber
                ];
            }
            
            // Prepare insert statement based on table structure
            $inserted = 0;
            $errors = [];
            
            foreach ($sourceRecords as $record) {
                try {
                    // Map source columns to backup columns
                    $backupRecord = $this->mapSourceToBackupRecord($tableName, $backupTableName, $record);
                    
                    // Add backup tracking fields
                    $backupRecord['original_created_at'] = $record['created_at'] ?? date('Y-m-d H:i:s');
                    $backupRecord['original_updated_at'] = $record['updated_at'] ?? null;
                    $backupRecord['backed_up_at'] = date('Y-m-d H:i:s');
                    $backupRecord['last_synced_at'] = date('Y-m-d H:i:s');
                    
                    // Add versioning fields
                    $backupRecord['backup_version_id'] = $backupVersionId;
                    $backupRecord['version_number'] = $versionNumber;
                    
                    // Always insert as new version (don't overwrite existing records)
                    $this->insertBackupRecord($backupTableName, $backupRecord);
                    $inserted++;
                } catch (Exception $e) {
                    $errors[] = "Record ID {$record['id']}: " . $e->getMessage();
                    error_log("Backup error for record ID {$record['id']} in {$tableName}: " . $e->getMessage());
                }
            }
            
            if (!empty($errors) && $inserted === 0) {
                // If all records failed, throw an error
                throw new Exception("All records failed to backup. First error: " . $errors[0]);
            }
            
            // Register this version in backup_versions table
            $this->registerBackupVersion($backupVersionId, $backupTableName, 'full', $versionNumber, null, $inserted);
            
            // Cleanup old versions if auto_cleanup is enabled
            if ($autoCleanup && $maxVersions > 0) {
                $this->cleanupOldVersions($backupTableName, $maxVersions);
            }
            
            $this->completeBackupLog($logId, $recordCount, null);
            
            return [
                'success' => true,
                'message' => "Backup completed successfully",
                'inserted' => $inserted,
                'total' => $recordCount,
                'backup_version_id' => $backupVersionId,
                'version_number' => $versionNumber
            ];
            
        } catch (Exception $e) {
            if (isset($logId)) {
                $this->failBackupLog($logId, $e->getMessage());
            }
            throw $e;
        }
    }
    
    /**
     * Backup all inspection-related tables
     * @param int|null $scheduleId Optional schedule ID for version retention settings
     */
    public function backupAllInspections($scheduleId = null) {
        if (!$this->sourcePdo) {
            throw new Exception("Cannot connect to source database (OBO-LGU). Please check your database configuration.");
        }
        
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
        
        $results = [];
        
        foreach ($tables as $sourceTable => $backupTable) {
            try {
                $result = $this->backupTable($sourceTable, $backupTable, $scheduleId);
                $results[$sourceTable] = $result;
            } catch (Exception $e) {
                $results[$sourceTable] = [
                    'success' => false,
                    'error' => $e->getMessage()
                ];
            }
        }
        
        return $results;
    }
    
    /**
     * Incremental backup - only backup records that have changed since last backup
     * With versioning support - creates new version linked to parent
     */
    public function incrementalBackup($tableName, $backupTableName = null, $scheduleId = null) {
        if (!$this->sourcePdo) {
            throw new Exception("Cannot connect to source database (OBO-LGU). Please check your database configuration.");
        }
        
        if ($backupTableName === null) {
            $backupTableName = $tableName . '_backup';
        }
        
        try {
            // Generate unique backup version ID
            $backupVersionId = $this->generateBackupVersionId();
            
            // Get next version number for this table
            $versionNumber = $this->getNextVersionNumber($backupTableName);
            
            // Get parent version (latest version)
            $parentVersionId = $this->getLatestVersionId($backupTableName);
            
            // Get version retention settings from schedule if provided
            $maxVersions = 5; // Default
            $autoCleanup = true;
            if ($scheduleId) {
                $schedule = $this->getScheduleSettings($scheduleId);
                if ($schedule) {
                    $maxVersions = (int)($schedule['max_versions'] ?? 5);
                    $autoCleanup = (bool)($schedule['auto_cleanup'] ?? true);
                }
            }
            
            $logId = $this->startBackupLog($tableName, $backupTableName, 'incremental', $backupVersionId, $versionNumber, $parentVersionId);
            
            // Get last backup time for this table (handle case where table doesn't exist)
            $lastSyncTime = null;
            try {
                // Get the latest version's last_synced_at
                $latestVersionId = $this->getLatestVersionId($backupTableName);
                if ($latestVersionId) {
                    $lastBackup = $this->pdo->query(
                        "SELECT MAX(last_synced_at) as last_sync FROM `{$backupTableName}` WHERE backup_version_id = {$latestVersionId}"
                    )->fetch(PDO::FETCH_ASSOC);
                    $lastSyncTime = $lastBackup['last_sync'] ?? null;
                }
            } catch (Exception $e) {
                // Table doesn't exist yet - this is first backup
                $lastSyncTime = null;
            }
            
            // Get records updated since last backup
            $sourceRecords = [];
            try {
                if ($lastSyncTime) {
                    $query = "SELECT * FROM `{$tableName}` 
                             WHERE updated_at > :last_sync OR created_at > :last_sync";
                    $stmt = $this->sourcePdo->prepare($query);
                    $stmt->execute([':last_sync' => $lastSyncTime]);
                    $sourceRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } else {
                    // First time backup - get all records
                    $sourceRecords = $this->sourcePdo->query("SELECT * FROM `{$tableName}`")->fetchAll(PDO::FETCH_ASSOC);
                }
            } catch (Exception $e) {
                $this->failBackupLog($logId, "Source table error: " . $e->getMessage());
                throw new Exception("Cannot read from source table '{$tableName}': " . $e->getMessage());
            }
            
            $recordCount = count($sourceRecords);
            
            if ($recordCount === 0) {
                $this->completeBackupLog($logId, 0, 'No new records to backup');
                return [
                    'success' => true,
                    'message' => "No new records to backup",
                    'inserted' => 0,
                    'total' => 0,
                    'backup_version_id' => $backupVersionId,
                    'version_number' => $versionNumber
                ];
            }
            
            $inserted = 0;
            
            foreach ($sourceRecords as $record) {
                // Map source columns to backup columns
                $backupRecord = $this->mapSourceToBackupRecord($tableName, $backupTableName, $record);
                
                // Add backup tracking fields
                $backupRecord['original_created_at'] = $record['created_at'] ?? date('Y-m-d H:i:s');
                $backupRecord['original_updated_at'] = $record['updated_at'] ?? null;
                $backupRecord['backed_up_at'] = date('Y-m-d H:i:s');
                $backupRecord['last_synced_at'] = date('Y-m-d H:i:s');
                
                // Add versioning fields
                $backupRecord['backup_version_id'] = $backupVersionId;
                $backupRecord['version_number'] = $versionNumber;
                
                try {
                    // Always insert as new version (don't overwrite)
                    $this->insertBackupRecord($backupTableName, $backupRecord);
                    $inserted++;
                } catch (Exception $e) {
                    // If table doesn't exist, we need to create it first
                    error_log("Error backing up record: " . $e->getMessage());
                    throw new Exception("Backup table '{$backupTableName}' may not exist. Please run migrations first.");
                }
            }
            
            // Register this version in backup_versions table
            $this->registerBackupVersion($backupVersionId, $backupTableName, 'incremental', $versionNumber, $parentVersionId, $inserted);
            
            // Cleanup old versions if auto_cleanup is enabled
            if ($autoCleanup && $maxVersions > 0) {
                $this->cleanupOldVersions($backupTableName, $maxVersions);
            }
            
            $this->completeBackupLog($logId, $recordCount, null);
            
            return [
                'success' => true,
                'message' => "Incremental backup completed",
                'inserted' => $inserted,
                'total' => $recordCount,
                'backup_version_id' => $backupVersionId,
                'version_number' => $versionNumber,
                'parent_version_id' => $parentVersionId
            ];
            
        } catch (Exception $e) {
            if (isset($logId)) {
                $this->failBackupLog($logId, $e->getMessage());
            }
            throw $e;
        }
    }
    
    /**
     * Get backup statistics
     */
    public function getBackupStats() {
        $stats = [];
        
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
        
        foreach ($tables as $sourceTable => $backupTable) {
            try {
                $sourceCount = 0;
                $backupCount = 0;
                $lastSynced = null;
                
                // Count source records (if source database is available)
                if ($this->sourcePdo) {
                    try {
                        $sourceResult = $this->sourcePdo->query("SELECT COUNT(*) as count FROM `{$sourceTable}`");
                        if ($sourceResult) {
                            $sourceCount = (int)$sourceResult->fetch(PDO::FETCH_ASSOC)['count'];
                        }
                    } catch (Exception $e) {
                        // Table might not exist in source
                        $sourceCount = 0;
                    }
                }
                
                // Count backup records
                try {
                    $backupResult = $this->pdo->query("SELECT COUNT(*) as count FROM `{$backupTable}`");
                    if ($backupResult) {
                        $backupCount = (int)$backupResult->fetch(PDO::FETCH_ASSOC)['count'];
                    }
                } catch (Exception $e) {
                    // Table might not exist yet - that's okay
                    $backupCount = 0;
                }
                
                // Get last backup time
                try {
                    $lastBackupResult = $this->pdo->query(
                        "SELECT MAX(last_synced_at) as last_sync FROM `{$backupTable}`"
                    );
                    if ($lastBackupResult) {
                        $lastBackup = $lastBackupResult->fetch(PDO::FETCH_ASSOC);
                        $lastSynced = $lastBackup['last_sync'] ?? null;
                    }
                } catch (Exception $e) {
                    // Table might not exist yet
                    $lastSynced = null;
                }
                
                $stats[$sourceTable] = [
                    'source_count' => $sourceCount,
                    'backup_count' => $backupCount,
                    'last_synced' => $lastSynced,
                    'synced' => $sourceCount == $backupCount && $sourceCount > 0
                ];
            } catch (Exception $e) {
                $stats[$sourceTable] = [
                    'source_count' => 0,
                    'backup_count' => 0,
                    'last_synced' => null,
                    'synced' => false,
                    'error' => $e->getMessage()
                ];
            }
        }
        
        return $stats;
    }
    
    /**
     * Get backup logs
     */
    public function getBackupLogs($limit = 50) {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM backup_logs ORDER BY backup_started_at DESC LIMIT :limit"
        );
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Private helper methods
    
    private function startBackupLog($tableName, $backupTableName, $backupType = 'full', $backupVersionId = null, $versionNumber = 1, $parentVersionId = null) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO backup_logs (backup_type, table_name, status, backup_version_id, version_number, parent_version_id) 
             VALUES (:backup_type, :table_name, 'in_progress', :backup_version_id, :version_number, :parent_version_id)"
        );
        $stmt->execute([
            ':backup_type' => $backupType,
            ':table_name' => $backupTableName,
            ':backup_version_id' => $backupVersionId,
            ':version_number' => $versionNumber,
            ':parent_version_id' => $parentVersionId
        ]);
        return $this->pdo->lastInsertId();
    }
    
    private function completeBackupLog($logId, $recordCount, $errorMessage) {
        $stmt = $this->pdo->prepare(
            "UPDATE backup_logs 
             SET status = :status, 
                 records_backed_up = :count,
                 backup_completed_at = NOW(),
                 error_message = :error
             WHERE id = :id"
        );
        $stmt->execute([
            ':status' => $errorMessage ? 'failed' : 'completed',
            ':count' => $recordCount,
            ':error' => $errorMessage,
            ':id' => $logId
        ]);
    }
    
    private function failBackupLog($logId, $errorMessage) {
        $this->completeBackupLog($logId, 0, $errorMessage);
    }
    
    public function insertBackupRecord($tableName, $record) {
        // Get actual columns from the backup table
        $tableColumns = $this->getTableColumns($tableName);
        
        // Filter record to only include columns that exist in backup table
        $filteredRecord = [];
        $values = [];
        foreach ($record as $key => $value) {
            if (in_array($key, $tableColumns)) {
                $filteredRecord[$key] = $value;
                $values[] = $value;
            }
        }
        
        if (empty($filteredRecord)) {
            throw new Exception("No valid columns found for table {$tableName}");
        }
        
        $columns = array_keys($filteredRecord);
        // Use positional parameters (?) instead of named parameters to handle special characters in column names
        $placeholders = array_fill(0, count($columns), '?');
        
        $sql = "INSERT INTO `{$tableName}` (`" . implode('`, `', $columns) . "`) 
                VALUES (" . implode(', ', $placeholders) . ")";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($values);
    }
    
    private function updateBackupRecord($tableName, $record) {
        // Get actual columns from the backup table
        $tableColumns = $this->getTableColumns($tableName);
        
        $id = $record['id'] ?? null;
        if (!$id) {
            throw new Exception("Record ID is required for update");
        }
        
        // Filter record to only include columns that exist in backup table (excluding id)
        $filteredRecord = [];
        $values = [];
        foreach ($record as $key => $value) {
            if ($key !== 'id' && in_array($key, $tableColumns)) {
                $filteredRecord[$key] = $value;
                $values[] = $value;
            }
        }
        
        if (empty($filteredRecord)) {
            throw new Exception("No valid columns found for update in table {$tableName}");
        }
        
        // Use positional parameters (?) to handle special characters in column names
        $setClause = [];
        foreach (array_keys($filteredRecord) as $col) {
            $setClause[] = "`{$col}` = ?";
        }
        
        $sql = "UPDATE `{$tableName}` SET " . implode(', ', $setClause) . " WHERE id = ?";
        $values[] = $id; // Add ID as last parameter
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($values);
    }
    
    /**
     * Map source record columns to backup table columns
     */
    public function mapSourceToBackupRecord($sourceTableName, $backupTableName, $sourceRecord) {
        // Get backup table columns to know what we can insert
        $backupColumns = $this->getTableColumns($backupTableName);
        
        $backupRecord = [];
        
        // Copy all columns from source that exist in backup table
        // Skip created_at and updated_at as they map to original_created_at and original_updated_at
        foreach ($sourceRecord as $key => $value) {
            if ($key === 'created_at' || $key === 'updated_at') {
                // Skip - will be mapped separately
                continue;
            }
            
            if (in_array($key, $backupColumns)) {
                $backupRecord[$key] = $value;
            }
        }
        
        return $backupRecord;
    }
    
    /**
     * Get column names from a table
     */
    private function getTableColumns($tableName) {
        static $columnCache = [];
        
        if (isset($columnCache[$tableName])) {
            return $columnCache[$tableName];
        }
        
        try {
            $stmt = $this->pdo->query("DESCRIBE `{$tableName}`");
            $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $columnCache[$tableName] = $columns;
            return $columns;
        } catch (Exception $e) {
            throw new Exception("Cannot get columns for table {$tableName}: " . $e->getMessage());
        }
    }
    
    /**
     * Versioning helper methods
     */
    
    /**
     * Generate a unique backup version ID (timestamp-based)
     */
    public function generateBackupVersionId() {
        // Use timestamp in microseconds for uniqueness
        return (int)(microtime(true) * 1000000);
    }
    
    /**
     * Get next version number for a backup table
     */
    public function getNextVersionNumber($backupTableName) {
        try {
            // Check if backup_versions table exists and get max version
            $stmt = $this->pdo->prepare(
                "SELECT MAX(version_number) as max_version 
                 FROM backup_versions 
                 WHERE table_name = ? AND is_active = 1"
            );
            $stmt->execute([$backupTableName]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $maxVersion = $result['max_version'] ?? 0;
            return (int)$maxVersion + 1;
        } catch (Exception $e) {
            // If table doesn't exist yet, start at version 1
            return 1;
        }
    }
    
    /**
     * Get latest version ID for a backup table
     */
    private function getLatestVersionId($backupTableName) {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT backup_version_id 
                 FROM backup_versions 
                 WHERE table_name = ? AND is_active = 1 
                 ORDER BY version_number DESC 
                 LIMIT 1"
            );
            $stmt->execute([$backupTableName]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ? (int)$result['backup_version_id'] : null;
        } catch (Exception $e) {
            return null;
        }
    }
    
    /**
     * Register a backup version in backup_versions table
     */
    private function registerBackupVersion($backupVersionId, $tableName, $backupType, $versionNumber, $parentVersionId, $recordsCount) {
        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO backup_versions 
                 (backup_version_id, table_name, backup_type, version_number, parent_version_id, records_count) 
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $backupVersionId,
                $tableName,
                $backupType,
                $versionNumber,
                $parentVersionId,
                $recordsCount
            ]);
        } catch (Exception $e) {
            // Log error but don't fail the backup
            error_log("Failed to register backup version: " . $e->getMessage());
        }
    }
    
    /**
     * Get schedule settings for version retention
     */
    private function getScheduleSettings($scheduleId) {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT max_versions, auto_cleanup FROM backup_schedules WHERE id = ?"
            );
            $stmt->execute([$scheduleId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return null;
        }
    }
    
    /**
     * Cleanup old versions - keep only the most recent N versions
     */
    public function cleanupOldVersions($backupTableName, $maxVersions) {
        try {
            // Get versions to keep (most recent N)
            $stmt = $this->pdo->prepare(
                "SELECT backup_version_id 
                 FROM backup_versions 
                 WHERE table_name = ? AND is_active = 1 
                 ORDER BY version_number DESC 
                 LIMIT ?"
            );
            $stmt->execute([$backupTableName, $maxVersions]);
            $versionsToKeep = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            if (empty($versionsToKeep)) {
                return 0;
            }
            
            // Create placeholders for IN clause
            $placeholders = implode(',', array_fill(0, count($versionsToKeep), '?'));
            
            // Mark old versions as inactive in backup_versions table
            $stmt = $this->pdo->prepare(
                "UPDATE backup_versions 
                 SET is_active = 0 
                 WHERE table_name = ? 
                 AND is_active = 1 
                 AND backup_version_id NOT IN ({$placeholders})"
            );
            $params = array_merge([$backupTableName], $versionsToKeep);
            $stmt->execute($params);
            $versionsDeleted = $stmt->rowCount();
            
            // Delete old version records from backup table
            // Note: We're using a soft delete approach by marking records, but we can also physically delete
            // For now, we'll mark them by setting backup_version_id to NULL or a special value
            // Actually, let's physically delete old version records to save space
            $stmt = $this->pdo->prepare(
                "DELETE FROM `{$backupTableName}` 
                 WHERE backup_version_id IS NOT NULL 
                 AND backup_version_id NOT IN ({$placeholders})"
            );
            $stmt->execute($versionsToKeep);
            $recordsDeleted = $stmt->rowCount();
            
            return [
                'versions_deleted' => $versionsDeleted,
                'records_deleted' => $recordsDeleted
            ];
        } catch (Exception $e) {
            error_log("Failed to cleanup old versions for {$backupTableName}: " . $e->getMessage());
            return ['versions_deleted' => 0, 'records_deleted' => 0];
        }
    }
    
    /**
     * Get all versions for a backup table
     */
    public function getBackupVersions($backupTableName) {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT bv.*, 
                        COUNT(DISTINCT bl.id) as backup_logs_count,
                        MAX(bl.backup_completed_at) as last_backup_time
                 FROM backup_versions bv
                 LEFT JOIN backup_logs bl ON bv.backup_version_id = bl.backup_version_id
                 WHERE bv.table_name = ? AND bv.is_active = 1
                 GROUP BY bv.id
                 ORDER BY bv.version_number DESC"
            );
            $stmt->execute([$backupTableName]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Failed to get backup versions: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get records from a specific backup version
     */
    public function getVersionRecords($backupTableName, $backupVersionId, $limit = null, $offset = 0) {
        try {
            $sql = "SELECT * FROM `{$backupTableName}` 
                    WHERE backup_version_id = ? 
                    ORDER BY id ASC";
            
            if ($limit !== null) {
                $sql .= " LIMIT ? OFFSET ?";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([$backupVersionId, $limit, $offset]);
            } else {
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([$backupVersionId]);
            }
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            throw new Exception("Failed to get version records: " . $e->getMessage());
        }
    }
    
    /**
     * Delete all backups for a specific table
     * @param string $backupTableName The backup table name
     * @return array Statistics about deleted records
     */
    public function deleteAllBackupsForTable($backupTableName) {
        try {
            // Get count before deletion
            $stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM `{$backupTableName}`");
            $stmt->execute();
            $beforeCount = (int)$stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            // Get version count
            $stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM backup_versions WHERE table_name = ?");
            $stmt->execute([$backupTableName]);
            $versionCount = (int)$stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            // Delete all records from backup table
            $stmt = $this->pdo->prepare("DELETE FROM `{$backupTableName}`");
            $stmt->execute();
            $recordsDeleted = $stmt->rowCount();
            
            // Delete all versions from backup_versions table
            $stmt = $this->pdo->prepare("DELETE FROM backup_versions WHERE table_name = ?");
            $stmt->execute([$backupTableName]);
            $versionsDeleted = $stmt->rowCount();
            
            // Delete related backup logs
            $stmt = $this->pdo->prepare(
                "DELETE FROM backup_logs WHERE table_name = ?"
            );
            $stmt->execute([$backupTableName]);
            $logsDeleted = $stmt->rowCount();
            
            return [
                'success' => true,
                'table' => $backupTableName,
                'records_deleted' => $recordsDeleted,
                'versions_deleted' => $versionsDeleted,
                'logs_deleted' => $logsDeleted,
                'total_records_before' => $beforeCount
            ];
        } catch (Exception $e) {
            throw new Exception("Failed to delete all backups for table {$backupTableName}: " . $e->getMessage());
        }
    }
    
    /**
     * Delete all backups across all tables
     * @return array Statistics about deleted records
     */
    public function deleteAllBackups() {
        try {
            $allBackupTables = [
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
            
            $results = [];
            $totalRecordsDeleted = 0;
            $totalVersionsDeleted = 0;
            $totalLogsDeleted = 0;
            
            foreach ($allBackupTables as $table) {
                try {
                    // Check if table exists
                    $stmt = $this->pdo->query("SHOW TABLES LIKE '{$table}'");
                    if ($stmt->rowCount() === 0) {
                        continue; // Table doesn't exist, skip
                    }
                    
                    $result = $this->deleteAllBackupsForTable($table);
                    $results[$table] = $result;
                    $totalRecordsDeleted += $result['records_deleted'];
                    $totalVersionsDeleted += $result['versions_deleted'];
                    $totalLogsDeleted += $result['logs_deleted'];
                } catch (Exception $e) {
                    $results[$table] = [
                        'success' => false,
                        'error' => $e->getMessage()
                    ];
                    error_log("Failed to delete backups for {$table}: " . $e->getMessage());
                }
            }
            
            // Delete all backup versions (in case any were missed)
            $stmt = $this->pdo->query("DELETE FROM backup_versions");
            $remainingVersionsDeleted = $stmt->rowCount();
            
            // Delete all backup logs (in case any were missed)
            $stmt = $this->pdo->query("DELETE FROM backup_logs");
            $remainingLogsDeleted = $stmt->rowCount();
            
            return [
                'success' => true,
                'message' => 'All backups deleted successfully',
                'tables_processed' => count($allBackupTables),
                'total_records_deleted' => $totalRecordsDeleted,
                'total_versions_deleted' => $totalVersionsDeleted + $remainingVersionsDeleted,
                'total_logs_deleted' => $totalLogsDeleted + $remainingLogsDeleted,
                'results' => $results
            ];
        } catch (Exception $e) {
            throw new Exception("Failed to delete all backups: " . $e->getMessage());
        }
    }
}

