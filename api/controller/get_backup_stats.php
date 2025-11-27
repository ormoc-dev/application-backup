<?php
/**
 * API Endpoint: Get backup statistics
 * GET /api/controller/get_backup_stats.php
 */

header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../../database/db.php';
require_once __DIR__ . '/../../api/auth/auth_helper.php';

// Check if user is authenticated
if (!isAuthenticated()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized', 'stats' => []]);
    exit;
}

try {
    require_once __DIR__ . '/backup_controller.php';
    $controller = new BackupController();
    $stats = $controller->getBackupStats();
    
    // Ensure stats is always an array
    if (!is_array($stats)) {
        $stats = [];
    }
    
    echo json_encode([
        'success' => true,
        'stats' => $stats
    ]);
    
} catch (Exception $e) {
    error_log('Backup stats error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to get backup stats: ' . $e->getMessage(),
        'stats' => []
    ]);
}

