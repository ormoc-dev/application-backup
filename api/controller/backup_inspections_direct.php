<?php
/**
 * Direct backup of inspections table - for testing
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

try {
    global $sourcePdo, $pdo;
    
    if (!$sourcePdo) {
        throw new Exception("Source database not connected");
    }
    
    // Get all inspections from source
    $sourceRecords = $sourcePdo->query("SELECT * FROM `inspections`")->fetchAll(PDO::FETCH_ASSOC);
    $recordCount = count($sourceRecords);
    
    if ($recordCount === 0) {
        echo json_encode([
            'success' => true,
            'message' => 'No records to backup',
            'count' => 0
        ]);
        exit;
    }
    
    // Get backup table columns
    $backupColumns = $pdo->query("DESCRIBE `inspections_backup`")->fetchAll(PDO::FETCH_COLUMN);
    
    $inserted = 0;
    $updated = 0;
    $errors = [];
    
    foreach ($sourceRecords as $record) {
        try {
            // Build backup record
            $backupRecord = [];
            
            // Copy all columns that exist in backup table
            foreach ($record as $key => $value) {
                if ($key === 'created_at') {
                    $backupRecord['original_created_at'] = $value;
                } elseif ($key === 'updated_at') {
                    $backupRecord['original_updated_at'] = $value;
                } elseif (in_array($key, $backupColumns)) {
                    $backupRecord[$key] = $value;
                }
            }
            
            // Add backup tracking
            $backupRecord['backed_up_at'] = date('Y-m-d H:i:s');
            $backupRecord['last_synced_at'] = date('Y-m-d H:i:s');
            
            // Check if exists
            $exists = $pdo->prepare("SELECT id FROM `inspections_backup` WHERE id = :id");
            $exists->execute([':id' => $backupRecord['id']]);
            
            if ($exists->fetch()) {
                // Update
                $id = $backupRecord['id'];
                unset($backupRecord['id']);
                
                $setClause = [];
                foreach ($backupRecord as $key => $value) {
                    if (in_array($key, $backupColumns)) {
                        $setClause[] = "`{$key}` = :{$key}";
                    }
                }
                
                $sql = "UPDATE `inspections_backup` SET " . implode(', ', $setClause) . " WHERE id = :id";
                $backupRecord['id'] = $id;
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($backupRecord);
                $updated++;
            } else {
                // Insert
                $filteredRecord = [];
                foreach ($backupRecord as $key => $value) {
                    if (in_array($key, $backupColumns)) {
                        $filteredRecord[$key] = $value;
                    }
                }
                
                $columns = array_keys($filteredRecord);
                $placeholders = array_map(function($col) { return ":{$col}"; }, $columns);
                
                $sql = "INSERT INTO `inspections_backup` (`" . implode('`, `', $columns) . "`) 
                        VALUES (" . implode(', ', $placeholders) . ")";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($filteredRecord);
                $inserted++;
            }
        } catch (Exception $e) {
            $errors[] = "Record ID {$record['id']}: " . $e->getMessage();
            error_log("Backup error for inspections ID {$record['id']}: " . $e->getMessage());
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Backup completed',
        'inserted' => $inserted,
        'updated' => $updated,
        'total' => $recordCount,
        'errors' => $errors,
        'error_count' => count($errors)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Backup failed: ' . $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}

