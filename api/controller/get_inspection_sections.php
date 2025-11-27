<?php
/**
 * Get related inspection sections for a specific inspection ID
 * GET /api/controller/get_inspection_sections.php?inspection_id=10&table=mechanical_inspections_backup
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

$inspectionId = isset($_GET['inspection_id']) ? (int)$_GET['inspection_id'] : null;
$tableName = $_GET['table'] ?? null;

if (!$inspectionId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Inspection ID is required']);
    exit;
}

// All specialized inspection tables
$specializedTables = [
    'mechanical_inspections_backup',
    'line_grade_inspections_backup',
    'architectural_inspections_backup',
    'civil_structural_inspections_backup',
    'sanitary_plumbing_inspections_backup',
    'electrical_electronics_inspections_backup'
];

try {
    global $pdo;
    
    // If specific table requested, return only that table's records
    if ($tableName && in_array($tableName, $specializedTables)) {
        $sql = "SELECT * FROM `{$tableName}` WHERE `inspection_id` = :inspection_id ORDER BY id DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':inspection_id', $inspectionId, PDO::PARAM_INT);
        $stmt->execute();
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'inspection_id' => $inspectionId,
            'table' => $tableName,
            'records' => $records,
            'count' => count($records)
        ]);
    } else {
        // Return all related records from all specialized tables
        $allRecords = [];
        
        foreach ($specializedTables as $table) {
            try {
                $sql = "SELECT * FROM `{$table}` WHERE `inspection_id` = :inspection_id ORDER BY id DESC";
                $stmt = $pdo->prepare($sql);
                $stmt->bindValue(':inspection_id', $inspectionId, PDO::PARAM_INT);
                $stmt->execute();
                $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (!empty($records)) {
                    $allRecords[$table] = $records;
                }
            } catch (PDOException $e) {
                error_log("Error fetching from {$table}: " . $e->getMessage());
                continue;
            }
        }
        
        echo json_encode([
            'success' => true,
            'inspection_id' => $inspectionId,
            'records' => $allRecords,
            'total_count' => array_sum(array_map('count', $allRecords))
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}


