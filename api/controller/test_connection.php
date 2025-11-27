<?php
/**
 * Test connection endpoint - for debugging
 * GET /api/controller/test_connection.php
 */

header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../../database/db.php';
require_once __DIR__ . '/../../api/auth/auth_helper.php';

$result = [
    'backup_db' => false,
    'source_db' => false,
    'backup_tables' => [],
    'source_tables' => [],
    'errors' => []
];

// Test backup database
try {
    global $pdo;
    if ($pdo) {
        $result['backup_db'] = true;
        
        // Check for backup tables
        $tables = ['inspections_backup', 'mechanical_inspections_backup', 'backup_logs'];
        foreach ($tables as $table) {
            try {
                $stmt = $pdo->query("SHOW TABLES LIKE '{$table}'");
                if ($stmt->rowCount() > 0) {
                    $result['backup_tables'][] = $table;
                }
            } catch (Exception $e) {
                $result['errors'][] = "Backup table {$table}: " . $e->getMessage();
            }
        }
    }
} catch (Exception $e) {
    $result['errors'][] = "Backup DB: " . $e->getMessage();
}

// Test source database
try {
    global $sourcePdo;
    if ($sourcePdo) {
        $result['source_db'] = true;
        
        // Check for source tables
        $tables = ['inspections', 'mechanical_inspections'];
        foreach ($tables as $table) {
            try {
                $stmt = $sourcePdo->query("SHOW TABLES LIKE '{$table}'");
                if ($stmt->rowCount() > 0) {
                    $result['source_tables'][] = $table;
                }
            } catch (Exception $e) {
                $result['errors'][] = "Source table {$table}: " . $e->getMessage();
            }
        }
    } else {
        $result['errors'][] = "Source database connection is null. Check config/env.php";
    }
} catch (Exception $e) {
    $result['errors'][] = "Source DB: " . $e->getMessage();
}

echo json_encode($result, JSON_PRETTY_PRINT);

