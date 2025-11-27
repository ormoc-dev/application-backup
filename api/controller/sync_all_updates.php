<?php
/**
 * Sync All Updates - Update all backup tables with changes from OBO-LGU
 * POST /api/controller/sync_all_updates.php
 * 
 * This endpoint syncs all tables, updating existing records and inserting new ones
 */

// Suppress any output before JSON
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');
session_start();

// Start output buffering to catch any unexpected output
ob_start();

require_once __DIR__ . '/../../database/db.php';
require_once __DIR__ . '/../../api/auth/auth_helper.php';

if (!isAuthenticated()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$updateExisting = $input['update_existing'] ?? true;

// All tables to sync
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
$totalUpdated = 0;
$totalInserted = 0;
$totalUnchanged = 0;
$successCount = 0;
$errorCount = 0;

// Include the sync_updates logic directly
require_once __DIR__ . '/backup_controller.php';

try {
    // Clear any output that might have been generated
    ob_clean();
    
    global $pdo, $sourcePdo;
    
    if (!$sourcePdo) {
        throw new Exception("Cannot connect to source database (OBO-LGU).");
    }
    
    foreach ($tables as $tableName => $backupTableName) {
        try {
        
        // Get all records from source
        $sourceRecords = $sourcePdo->query("SELECT * FROM `{$tableName}`")->fetchAll(PDO::FETCH_ASSOC);
        $sourceCount = count($sourceRecords);
        
        if ($sourceCount === 0) {
            $results[$tableName] = [
                'success' => true,
                'updated' => 0,
                'inserted' => 0,
                'unchanged' => 0,
                'total_source' => 0
            ];
            continue;
        }
        
        // Get existing backup records (get latest version of each record)
        $existingRecordsById = [];
        $existingRecordsByTransactionNo = [];
        try {
            $sql = "SELECT b1.* FROM `{$backupTableName}` b1
                    INNER JOIN (
                        SELECT id, MAX(version_number) as max_version 
                        FROM `{$backupTableName}` 
                        GROUP BY id
                    ) b2 ON b1.id = b2.id AND b1.version_number = b2.max_version";
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $backupRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($backupRecords as $record) {
                $existingRecordsById[$record['id']] = $record;
                // Also index by transaction_no if it exists
                if (isset($record['transaction_no']) && $record['transaction_no']) {
                    $existingRecordsByTransactionNo[$record['transaction_no']] = $record;
                }
            }
        } catch (Exception $e) {
            $existingRecordsById = [];
            $existingRecordsByTransactionNo = [];
        }
        
        $updated = 0;
        $inserted = 0;
        $unchanged = 0;
        
        $controller = new BackupController();
        
        foreach ($sourceRecords as $sourceRecord) {
            $recordId = $sourceRecord['id'];
            $sourceUpdatedAt = $sourceRecord['updated_at'] ?? null;
            $sourceCreatedAt = $sourceRecord['created_at'] ?? null;
            
            // Check if record exists by ID (primary match)
            $backupRecord = null;
            if (isset($existingRecordsById[$recordId])) {
                $backupRecord = $existingRecordsById[$recordId];
            }
            
            if ($backupRecord) {
                // Record exists - check if it needs updating
                $backupUpdatedAt = $backupRecord['original_updated_at'] ?? null;
                
                $needsUpdate = false;
                if ($updateExisting) {
                    if ($sourceUpdatedAt && $backupUpdatedAt) {
                        $needsUpdate = strtotime($sourceUpdatedAt) > strtotime($backupUpdatedAt);
                    } else if ($sourceUpdatedAt && !$backupUpdatedAt) {
                        $needsUpdate = true;
                    } else {
                        $needsUpdate = true;
                    }
                }
                
                if ($needsUpdate) {
                    try {
                        $backupData = $controller->mapSourceToBackupRecord($tableName, $backupTableName, $sourceRecord);
                        
                        // Preserve backup-only fields that don't exist in source (like transaction_no, inspection_status, recommendations)
                        $backupOnlyFields = ['transaction_no', 'inspection_status', 'recommendations'];
                        foreach ($backupOnlyFields as $field) {
                            if (isset($backupRecord[$field]) && !isset($backupData[$field])) {
                                $backupData[$field] = $backupRecord[$field];
                            }
                        }
                        
                        $backupData['original_created_at'] = $sourceCreatedAt ?? $backupRecord['original_created_at'];
                        $backupData['original_updated_at'] = $sourceUpdatedAt;
                        $backupData['backed_up_at'] = $backupRecord['backed_up_at'];
                        $backupData['last_synced_at'] = date('Y-m-d H:i:s');
                        $backupData['backup_version_id'] = $backupRecord['backup_version_id'];
                        $backupData['version_number'] = $backupRecord['version_number'];
                        
                        $updateFields = [];
                        $updateValues = [];
                        
                        foreach ($backupData as $key => $value) {
                            if ($key !== 'id') {
                                $updateFields[] = "`{$key}` = :{$key}";
                                $updateValues[":{$key}"] = $value;
                            }
                        }
                        
                        $updateSql = "UPDATE `{$backupTableName}` 
                                     SET " . implode(', ', $updateFields) . "
                                     WHERE `id` = :id AND `version_number` = :version_number";
                        $updateValues[':id'] = $recordId;
                        $updateValues[':version_number'] = $backupRecord['version_number'];
                        
                        $updateStmt = $pdo->prepare($updateSql);
                        $updateStmt->execute($updateValues);
                        $updated++;
                    } catch (Exception $e) {
                        error_log("Update error for {$tableName} record ID {$recordId}: " . $e->getMessage());
                    }
                } else {
                    $unchanged++;
                }
            } else {
                // New record - insert it
                try {
                    $versionNumber = $controller->getNextVersionNumber($backupTableName);
                    $backupVersionId = $controller->generateBackupVersionId();
                    
                    $backupData = $controller->mapSourceToBackupRecord($tableName, $backupTableName, $sourceRecord);
                    $backupData['original_created_at'] = $sourceCreatedAt ?? date('Y-m-d H:i:s');
                    $backupData['original_updated_at'] = $sourceUpdatedAt;
                    $backupData['backed_up_at'] = date('Y-m-d H:i:s');
                    $backupData['last_synced_at'] = date('Y-m-d H:i:s');
                    $backupData['backup_version_id'] = $backupVersionId;
                    $backupData['version_number'] = $versionNumber;
                    
                    $controller->insertBackupRecord($backupTableName, $backupData);
                    $inserted++;
                } catch (Exception $e) {
                    error_log("Insert error for {$tableName} record ID {$recordId}: " . $e->getMessage());
                }
            }
        }
        
        $results[$tableName] = [
            'success' => true,
            'updated' => $updated,
            'inserted' => $inserted,
            'unchanged' => $unchanged,
            'total_source' => $sourceCount
        ];
        
        $totalUpdated += $updated;
        $totalInserted += $inserted;
        $totalUnchanged += $unchanged;
        $successCount++;
        
        } catch (Exception $e) {
            $results[$tableName] = ['success' => false, 'message' => $e->getMessage()];
            $errorCount++;
        }
    }
    
} catch (Exception $e) {
    // Clear any output before sending error JSON
    ob_clean();
    
    http_response_code(500);
    error_log('Sync all updates error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Sync failed: ' . $e->getMessage(),
        'tables_processed' => 0,
        'tables_successful' => 0,
        'tables_failed' => count($tables),
        'total_updated' => 0,
        'total_inserted' => 0,
        'total_unchanged' => 0,
        'results' => []
    ]);
    ob_end_flush();
    exit;
}

// Clear any output before sending JSON
ob_clean();

echo json_encode([
    'success' => $errorCount === 0,
    'message' => "Sync completed for all tables",
    'tables_processed' => count($tables),
    'tables_successful' => $successCount,
    'tables_failed' => $errorCount,
    'total_updated' => $totalUpdated,
    'total_inserted' => $totalInserted,
    'total_unchanged' => $totalUnchanged,
    'results' => $results
]);

// End output buffering
ob_end_flush();

