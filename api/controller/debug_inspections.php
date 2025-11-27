<?php
/**
 * Debug endpoint for inspections backup issue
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
    
    $result = [
        'source_count' => 0,
        'backup_count' => 0,
        'source_columns' => [],
        'backup_columns' => [],
        'sample_source_record' => null,
        'test_insert' => null,
        'errors' => []
    ];
    
    // Count source records
    try {
        $sourceCount = $sourcePdo->query("SELECT COUNT(*) as count FROM `inspections`")->fetch(PDO::FETCH_ASSOC);
        $result['source_count'] = (int)$sourceCount['count'];
    } catch (Exception $e) {
        $result['errors'][] = "Source count: " . $e->getMessage();
    }
    
    // Count backup records
    try {
        $backupCount = $pdo->query("SELECT COUNT(*) as count FROM `inspections_backup`")->fetch(PDO::FETCH_ASSOC);
        $result['backup_count'] = (int)$backupCount['count'];
    } catch (Exception $e) {
        $result['errors'][] = "Backup count: " . $e->getMessage();
    }
    
    // Get source columns
    try {
        $sourceColumns = $sourcePdo->query("DESCRIBE `inspections`")->fetchAll(PDO::FETCH_COLUMN);
        $result['source_columns'] = $sourceColumns;
    } catch (Exception $e) {
        $result['errors'][] = "Source columns: " . $e->getMessage();
    }
    
    // Get backup columns
    try {
        $backupColumns = $pdo->query("DESCRIBE `inspections_backup`")->fetchAll(PDO::FETCH_COLUMN);
        $result['backup_columns'] = $backupColumns;
    } catch (Exception $e) {
        $result['errors'][] = "Backup columns: " . $e->getMessage();
    }
    
    // Get a sample source record
    try {
        $sample = $sourcePdo->query("SELECT * FROM `inspections` LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if ($sample) {
            $result['sample_source_record'] = $sample;
            
            // Try to manually create a backup record to see what fails
            $backupRecord = [];
            
            // Map columns
            foreach ($sample as $key => $value) {
                if ($key === 'created_at') {
                    $backupRecord['original_created_at'] = $value;
                } elseif ($key === 'updated_at') {
                    $backupRecord['original_updated_at'] = $value;
                } elseif (in_array($key, $backupColumns)) {
                    $backupRecord[$key] = $value;
                }
            }
            
            // Add backup tracking fields
            $backupRecord['backed_up_at'] = date('Y-m-d H:i:s');
            $backupRecord['last_synced_at'] = date('Y-m-d H:i:s');
            
            $result['mapped_record'] = $backupRecord;
            $result['mapped_keys'] = array_keys($backupRecord);
            
            // Check which mapped keys exist in backup table
            $missing = [];
            $extra = [];
            foreach ($backupRecord as $key => $value) {
                if (!in_array($key, $backupColumns)) {
                    $extra[] = $key;
                }
            }
            foreach ($backupColumns as $col) {
                if (!isset($backupRecord[$col]) && $col !== 'backed_up_at' && $col !== 'last_synced_at') {
                    // Check if it's nullable or has default
                    $colInfo = $pdo->query("SHOW COLUMNS FROM `inspections_backup` WHERE Field = '{$col}'")->fetch(PDO::FETCH_ASSOC);
                    if ($colInfo && $colInfo['Null'] === 'NO' && $colInfo['Default'] === null) {
                        $missing[] = $col;
                    }
                }
            }
            
            $result['column_analysis'] = [
                'extra_columns' => $extra,
                'missing_required' => $missing
            ];
            
            // Try a test insert (but don't commit)
            try {
                $pdo->beginTransaction();
                
                // Filter to only columns that exist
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
                $testResult = $stmt->execute($filteredRecord);
                
                $result['test_insert'] = [
                    'success' => $testResult,
                    'sql' => $sql,
                    'columns_used' => $columns,
                    'record_id' => $pdo->lastInsertId()
                ];
                
                $pdo->rollBack();
            } catch (Exception $e) {
                $pdo->rollBack();
                $result['test_insert'] = [
                    'success' => false,
                    'error' => $e->getMessage(),
                    'sql_error' => $e->getCode()
                ];
            }
        }
    } catch (Exception $e) {
        $result['errors'][] = "Sample record: " . $e->getMessage();
    }
    
    echo json_encode($result, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}

