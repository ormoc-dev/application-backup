<?php
/**
 * Global Search - Search across all backup tables
 * GET /api/controller/global_search.php?q=search_term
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

$searchTerm = $_GET['q'] ?? '';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50; // Max results per table

if (empty($searchTerm)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Search term is required']);
    exit;
}

// All backup tables to search
$tables = [
    'inspections_backup' => 'Inspections',
    'mechanical_inspections_backup' => 'Mechanical Inspections',
    'line_grade_inspections_backup' => 'Line Grade Inspections',
    'architectural_inspections_backup' => 'Architectural Inspections',
    'civil_structural_inspections_backup' => 'Civil Structural Inspections',
    'sanitary_plumbing_inspections_backup' => 'Sanitary Plumbing Inspections',
    'electrical_electronics_inspections_backup' => 'Electrical Inspections',
    'inspection_permits_backup' => 'Inspection Permits'
];

try {
    global $pdo;
    $results = [];
    $totalMatches = 0;
    
    // Specialized inspection tables that link to inspections_backup via inspection_id
    $specializedTables = [
        'mechanical_inspections_backup',
        'line_grade_inspections_backup',
        'architectural_inspections_backup',
        'civil_structural_inspections_backup',
        'sanitary_plumbing_inspections_backup',
        'electrical_electronics_inspections_backup'
    ];
    
    // Track found inspection IDs to fetch related records
    $foundInspectionIds = [];
    
    foreach ($tables as $tableName => $displayName) {
        try {
            // Get table columns
            $columnsStmt = $pdo->prepare("SHOW COLUMNS FROM `{$tableName}`");
            $columnsStmt->execute();
            $columns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN);
            
            if (empty($columns)) {
                continue;
            }
            
            // Build WHERE clause to search across all columns
            $searchPattern = '%' . $searchTerm . '%';
            
            // Build search condition using CONCAT of all columns (more efficient than multiple ORs)
            $concatColumns = [];
            foreach ($columns as $col) {
                $concatColumns[] = "COALESCE(CAST(`{$col}` AS CHAR), '')";
            }
            $concatExpression = "CONCAT(" . implode(", ' ', ", $concatColumns) . ")";
            
            // Use CONCAT approach with single parameter
            $whereClause = "{$concatExpression} LIKE :search";
            
            // Get matching records
            $sql = "SELECT * FROM `{$tableName}` WHERE {$whereClause} ORDER BY id DESC LIMIT :limit";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':search', $searchPattern, PDO::PARAM_STR);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get total count
            $countSql = "SELECT COUNT(*) as total FROM `{$tableName}` WHERE {$whereClause}";
            $countStmt = $pdo->prepare($countSql);
            $countStmt->bindValue(':search', $searchPattern, PDO::PARAM_STR);
            $countStmt->execute();
            $totalCount = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            if ($totalCount > 0) {
                // If this is inspections_backup, collect IDs for related searches
                if ($tableName === 'inspections_backup') {
                    foreach ($records as $record) {
                        if (isset($record['id'])) {
                            $foundInspectionIds[] = $record['id'];
                        }
                    }
                }
                
                // If this is a specialized table, collect inspection_ids for related searches
                if (in_array($tableName, $specializedTables)) {
                    foreach ($records as $record) {
                        if (isset($record['inspection_id'])) {
                            $foundInspectionIds[] = $record['inspection_id'];
                        }
                    }
                }
                
                $results[] = [
                    'table' => $tableName,
                    'table_display' => $displayName,
                    'columns' => $columns,
                    'records' => $records,
                    'total_matches' => $totalCount,
                    'showing' => count($records)
                ];
                $totalMatches += $totalCount;
            }
        } catch (PDOException $e) {
            // Table might not exist, skip it
            error_log("Error searching table {$tableName}: " . $e->getMessage());
            continue;
        }
    }
    
    // Now fetch related records based on found inspection IDs
    if (!empty($foundInspectionIds)) {
        $foundInspectionIds = array_unique($foundInspectionIds);
        $inspectionIdsPlaceholder = implode(',', array_fill(0, count($foundInspectionIds), '?'));
        
        // For each specialized table, find records linked to found inspections
        foreach ($specializedTables as $specTable) {
            // Skip if we already have results from this table
            $alreadyInResults = false;
            foreach ($results as $result) {
                if ($result['table'] === $specTable) {
                    $alreadyInResults = true;
                    break;
                }
            }
            
            if (!$alreadyInResults) {
                try {
                    // Get columns
                    $columnsStmt = $pdo->prepare("SHOW COLUMNS FROM `{$specTable}`");
                    $columnsStmt->execute();
                    $columns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    if (empty($columns)) {
                        continue;
                    }
                    
                    // Find related records
                    $sql = "SELECT * FROM `{$specTable}` WHERE `inspection_id` IN ({$inspectionIdsPlaceholder}) ORDER BY id DESC LIMIT :limit";
                    $stmt = $pdo->prepare($sql);
                    foreach ($foundInspectionIds as $idx => $id) {
                        $stmt->bindValue($idx + 1, $id, PDO::PARAM_INT);
                    }
                    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
                    $stmt->execute();
                    $relatedRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (!empty($relatedRecords)) {
                        $tableDisplayNames = [
                            'mechanical_inspections_backup' => 'Mechanical Inspections',
                            'line_grade_inspections_backup' => 'Line Grade Inspections',
                            'architectural_inspections_backup' => 'Architectural Inspections',
                            'civil_structural_inspections_backup' => 'Civil Structural Inspections',
                            'sanitary_plumbing_inspections_backup' => 'Sanitary Plumbing Inspections',
                            'electrical_electronics_inspections_backup' => 'Electrical Inspections'
                        ];
                        
                        $results[] = [
                            'table' => $specTable,
                            'table_display' => $tableDisplayNames[$specTable] ?? $specTable,
                            'columns' => $columns,
                            'records' => $relatedRecords,
                            'total_matches' => count($relatedRecords),
                            'showing' => count($relatedRecords),
                            'is_related' => true // Flag to indicate these are related results
                        ];
                        $totalMatches += count($relatedRecords);
                    }
                } catch (PDOException $e) {
                    error_log("Error fetching related records from {$specTable}: " . $e->getMessage());
                    continue;
                }
            }
        }
        
        // Also find parent inspection records for specialized table results
        // Check if we found specialized records but not their parent inspections
        $foundSpecializedInspectionIds = [];
        foreach ($results as $result) {
            if (in_array($result['table'], $specializedTables)) {
                foreach ($result['records'] as $record) {
                    if (isset($record['inspection_id'])) {
                        $foundSpecializedInspectionIds[] = $record['inspection_id'];
                    }
                }
            }
        }
        
        if (!empty($foundSpecializedInspectionIds)) {
            $foundSpecializedInspectionIds = array_unique($foundSpecializedInspectionIds);
            // Check if we already have these inspections in results
            $existingInspectionIds = [];
            foreach ($results as $result) {
                if ($result['table'] === 'inspections_backup') {
                    foreach ($result['records'] as $record) {
                        if (isset($record['id'])) {
                            $existingInspectionIds[] = $record['id'];
                        }
                    }
                }
            }
            
            $missingInspectionIds = array_diff($foundSpecializedInspectionIds, $existingInspectionIds);
            
            if (!empty($missingInspectionIds)) {
                try {
                    $missingIdsPlaceholder = implode(',', array_fill(0, count($missingInspectionIds), '?'));
                    $columnsStmt = $pdo->prepare("SHOW COLUMNS FROM `inspections_backup`");
                    $columnsStmt->execute();
                    $columns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    $sql = "SELECT * FROM `inspections_backup` WHERE `id` IN ({$missingIdsPlaceholder}) ORDER BY id DESC";
                    $stmt = $pdo->prepare($sql);
                    foreach ($missingInspectionIds as $idx => $id) {
                        $stmt->bindValue($idx + 1, $id, PDO::PARAM_INT);
                    }
                    $stmt->execute();
                    $parentRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (!empty($parentRecords)) {
                        // Add to existing inspections_backup result or create new
                        $inspectionsIndex = -1;
                        foreach ($results as $idx => $result) {
                            if ($result['table'] === 'inspections_backup') {
                                $inspectionsIndex = $idx;
                                break;
                            }
                        }
                        
                        if ($inspectionsIndex >= 0) {
                            // Merge with existing
                            $results[$inspectionsIndex]['records'] = array_merge($results[$inspectionsIndex]['records'], $parentRecords);
                            $results[$inspectionsIndex]['total_matches'] += count($parentRecords);
                            $results[$inspectionsIndex]['showing'] = count($results[$inspectionsIndex]['records']);
                        } else {
                            // Create new
                            $results[] = [
                                'table' => 'inspections_backup',
                                'table_display' => 'Inspections',
                                'columns' => $columns,
                                'records' => $parentRecords,
                                'total_matches' => count($parentRecords),
                                'showing' => count($parentRecords),
                                'is_related' => true
                            ];
                        }
                        $totalMatches += count($parentRecords);
                    }
                } catch (PDOException $e) {
                    error_log("Error fetching parent inspection records: " . $e->getMessage());
                }
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'search_term' => $searchTerm,
        'total_matches' => $totalMatches,
        'tables_found' => count($results),
        'results' => $results
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Search error: ' . $e->getMessage()
    ]);
}

