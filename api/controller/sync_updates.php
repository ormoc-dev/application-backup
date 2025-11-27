<?php
/**
 * Sync Updates - Update existing backup records with changes from OBO-LGU
 * POST /api/controller/sync_updates.php
 * Body: { "table_name": "inspections", "update_existing": true }
 * 
 * This endpoint:
 * 1. Compares records between OBO-LGU and backup
 * 2. Updates existing backup records when source data changes
 * 3. Creates new records for records that don't exist in backup
 * 4. Keeps track of what was updated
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

require_once __DIR__ . '/backup_controller.php';

$input = json_decode(file_get_contents('php://input'), true);
$tableName = $input['table_name'] ?? null;
$backupTableName = $input['backup_table_name'] ?? null;
$updateExisting = $input['update_existing'] ?? true; // Whether to update existing records

if (!$tableName) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Table name is required']);
    exit;
}

if ($backupTableName === null) {
    $backupTableName = $tableName . '_backup';
}

try {
    // Clear any output that might have been generated
    ob_clean();
    
    global $pdo, $sourcePdo;
    
    if (!$sourcePdo) {
        throw new Exception("Cannot connect to source database (OBO-LGU). Please check your database configuration.");
    }
    
    // Get all records from source
    $sourceRecords = $sourcePdo->query("SELECT * FROM `{$tableName}`")->fetchAll(PDO::FETCH_ASSOC);
    $sourceCount = count($sourceRecords);
    
    if ($sourceCount === 0) {
        echo json_encode([
            'success' => true,
            'message' => 'No records in source table',
            'updated' => 0,
            'inserted' => 0,
            'total' => 0
        ]);
        exit;
    }
    
    // Get existing backup records (get latest version of each record)
    $existingRecordsById = [];
    $existingRecordsByTransactionNo = [];
    try {
        // Get the latest version for each record ID
        $sql = "SELECT b1.* FROM `{$backupTableName}` b1
                INNER JOIN (
                    SELECT id, MAX(version_number) as max_version 
                    FROM `{$backupTableName}` 
                    GROUP BY id
                ) b2 ON b1.id = b2.id AND b1.version_number = b2.max_version";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $backupRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Index by ID and transaction_no for quick lookup
        foreach ($backupRecords as $record) {
            $existingRecordsById[$record['id']] = $record;
            // Also index by transaction_no if it exists (for inspections table)
            if (isset($record['transaction_no']) && $record['transaction_no']) {
                $existingRecordsByTransactionNo[$record['transaction_no']] = $record;
            }
        }
    } catch (Exception $e) {
        // Table might not exist yet - that's okay, we'll create all records
        $existingRecordsById = [];
        $existingRecordsByTransactionNo = [];
    }
    
    $updated = 0;
    $inserted = 0;
    $unchanged = 0;
    $errors = [];
    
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
            // Record exists in backup - check if it needs updating
            $backupUpdatedAt = $backupRecord['original_updated_at'] ?? null;
            
            // Check if source record was updated after backup
            $needsUpdate = false;
            if ($updateExisting) {
                if ($sourceUpdatedAt && $backupUpdatedAt) {
                    // Compare timestamps
                    $needsUpdate = strtotime($sourceUpdatedAt) > strtotime($backupUpdatedAt);
                } else if ($sourceUpdatedAt && !$backupUpdatedAt) {
                    // Source has update time but backup doesn't
                    $needsUpdate = true;
                } else {
                    // Always update if we can't compare (to be safe)
                    $needsUpdate = true;
                }
            }
            
            if ($needsUpdate) {
                try {
                    // Map source to backup format
                    $backupData = $controller->mapSourceToBackupRecord($tableName, $backupTableName, $sourceRecord);
                    
                    // Preserve backup-only fields that don't exist in source (like transaction_no, inspection_status, recommendations)
                    $backupOnlyFields = ['transaction_no', 'inspection_status', 'recommendations'];
                    foreach ($backupOnlyFields as $field) {
                        if (isset($backupRecord[$field]) && !isset($backupData[$field])) {
                            $backupData[$field] = $backupRecord[$field];
                        }
                    }
                    
                    // Update tracking fields
                    $backupData['original_created_at'] = $sourceCreatedAt ?? $backupRecord['original_created_at'];
                    $backupData['original_updated_at'] = $sourceUpdatedAt;
                    $backupData['backed_up_at'] = $backupRecord['backed_up_at']; // Keep original backup time
                    $backupData['last_synced_at'] = date('Y-m-d H:i:s'); // Update sync time
                    
                    // Keep the same version info (update in place)
                    $backupData['backup_version_id'] = $backupRecord['backup_version_id'];
                    $backupData['version_number'] = $backupRecord['version_number'];
                    
                    // Update the existing record
                    $updateFields = [];
                    $updateValues = [];
                    
                    foreach ($backupData as $key => $value) {
                        if ($key !== 'id') { // Don't update the ID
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
                    $errors[] = "Record ID {$recordId}: " . $e->getMessage();
                    error_log("Update error for record ID {$recordId}: " . $e->getMessage());
                }
            } else {
                $unchanged++;
            }
        } else {
            // Check if this is a duplicate by transaction_no (if applicable)
            // For inspections table, transaction_no might be generated from scanned_data or other fields
            // We'll insert new records - transaction_no will be preserved if it exists in backup
            // New record - insert it
            try {
                // Get next version number for this table
                $versionNumber = $controller->getNextVersionNumber($backupTableName);
                $backupVersionId = $controller->generateBackupVersionId();
                
                // Map source to backup format
                $backupData = $controller->mapSourceToBackupRecord($tableName, $backupTableName, $sourceRecord);
                
                // Add tracking fields
                $backupData['original_created_at'] = $sourceCreatedAt ?? date('Y-m-d H:i:s');
                $backupData['original_updated_at'] = $sourceUpdatedAt;
                $backupData['backed_up_at'] = date('Y-m-d H:i:s');
                $backupData['last_synced_at'] = date('Y-m-d H:i:s');
                
                // Add versioning fields
                $backupData['backup_version_id'] = $backupVersionId;
                $backupData['version_number'] = $versionNumber;
                
                // Insert new record
                $controller->insertBackupRecord($backupTableName, $backupData);
                $inserted++;
            } catch (Exception $e) {
                $errors[] = "Record ID {$recordId}: " . $e->getMessage();
                error_log("Insert error for record ID {$recordId}: " . $e->getMessage());
            }
        }
    }
    
    // Clear any output before sending JSON
    ob_clean();
    
    echo json_encode([
        'success' => true,
        'message' => "Sync completed",
        'updated' => $updated,
        'inserted' => $inserted,
        'unchanged' => $unchanged,
        'total_source' => $sourceCount,
        'total_processed' => $updated + $inserted + $unchanged,
        'errors' => $errors,
        'error_count' => count($errors)
    ]);
    
} catch (Exception $e) {
    // Clear any output before sending error JSON
    ob_clean();
    
    http_response_code(500);
    error_log('Sync updates error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Sync failed: ' . $e->getMessage()
    ]);
} finally {
    // End output buffering
    ob_end_flush();
}

