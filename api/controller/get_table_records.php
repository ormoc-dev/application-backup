<?php
/**
 * Get records from a backup table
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

$tableName = $_GET['table'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;
$offset = ($page - 1) * $limit;

// Allowed tables (security: only allow backup tables)
$allowedTables = [
    'inspections_backup',
    'mechanical_inspections_backup',
    'line_grade_inspections_backup',
    'architectural_inspections_backup',
    'civil_structural_inspections_backup',
    'sanitary_plumbing_inspections_backup',
    'electrical_electronics_inspections_backup',
    'inspection_permits_backup'
];

if (!in_array($tableName, $allowedTables)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid table name']);
    exit;
}

try {
    global $pdo;
    
    // Get total count
    $countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM `{$tableName}`");
    $countStmt->execute();
    $total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Get columns
    $columnsStmt = $pdo->prepare("SHOW COLUMNS FROM `{$tableName}`");
    $columnsStmt->execute();
    $columns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Get records with pagination
    $stmt = $pdo->prepare("SELECT * FROM `{$tableName}` ORDER BY id DESC LIMIT :limit OFFSET :offset");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'table' => $tableName,
        'columns' => $columns,
        'records' => $records,
        'total' => $total,
        'page' => $page,
        'limit' => $limit,
        'total_pages' => ceil($total / $limit)
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}

