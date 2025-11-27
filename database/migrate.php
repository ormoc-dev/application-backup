<?php
// Simple PHP migration runner for MySQL (PDO)

// Or CLI: php database/migrate.php

declare(strict_types=1);

// Ensure errors are visible during migration
ini_set('display_errors', '1');
error_reporting(E_ALL);

// Load config first to get database name
$envPath = __DIR__ . '/../config/env.php';
$dbConfigPath = __DIR__ . '/../config/database.php';

$env = require $envPath;
if (!is_array($env) && $env === 1) {
    $env = require $envPath;
}

$dbConfig = require $dbConfigPath;
if (!is_array($dbConfig) && $dbConfig === 1) {
    $dbConfig = require $dbConfigPath;
}

if (is_array($env)) {
    foreach ($env as $key => $value) {
        $_ENV[$key] = $value;
    }
}

function respond(string $message): void
{
    $isCli = php_sapi_name() === 'cli';
    if ($isCli) {
        echo $message . PHP_EOL;
    } else {
        echo nl2br(htmlspecialchars($message)) . "<br>";
    }
}

try {
    // Connect without database first to create it if needed
    $host = $dbConfig['host'];
    $username = $dbConfig['username'];
    $password = $dbConfig['password'];
    $database = $dbConfig['database'];
    $charset = $dbConfig['charset'];
    
    // Connect to MySQL server (without selecting database)
    $tempPdo = new PDO("mysql:host=$host;charset=$charset", $username, $password);
    $tempPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database if it doesn't exist
    $tempPdo->exec("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    respond("Database '{$database}' ensured.");
    
    // Now connect to the specific database
    require_once __DIR__ . '/db.php'; // provides $pdo
    
    // Ensure migrations table exists
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS migrations (
			id INT UNSIGNED NOT NULL AUTO_INCREMENT,
			filename VARCHAR(255) NOT NULL UNIQUE,
			applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    // Collect existing migrations
    $appliedStmt = $pdo->query('SELECT filename FROM migrations');
    $applied = $appliedStmt ? $appliedStmt->fetchAll(PDO::FETCH_COLUMN) : [];
    $appliedSet = array_flip($applied);

    $migrationsDir = __DIR__ . '/migrations';
    if (!is_dir($migrationsDir)) {
        mkdir($migrationsDir, 0777, true);
    }

    $files = glob($migrationsDir . '/*.sql');
    sort($files, SORT_NATURAL | SORT_FLAG_CASE);

    if (!$files) {
        respond('No migration files found in database/migrations.');
        exit(0);
    }

    $ran = 0;
    foreach ($files as $file) {
        $base = basename($file);
        if (isset($appliedSet[$base])) {
            continue;
        }

        $sql = file_get_contents($file);
        if ($sql === false) {
            throw new RuntimeException('Unable to read migration: ' . $base);
        }

        // Remove USE statements from SQL (database is already selected via PDO connection)
        $sql = preg_replace('/^USE\s+[^;]+;\s*/mi', '', $sql);
        $sql = trim($sql);

        respond("Applying: {$base}");
        try {
            // Some DDL causes implicit commits in MySQL; wrap safely
            $pdo->beginTransaction();
            $pdo->exec($sql);
            $ins = $pdo->prepare('INSERT INTO migrations (filename) VALUES (:f)');
            $ins->execute([':f' => $base]);
            if ($pdo->inTransaction()) {
                $pdo->commit();
            }
            $ran++;
            respond("Applied: {$base}");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            respond('Error applying ' . $base . ': ' . $e->getMessage());
            throw $e;
        }
    }

    if ($ran === 0) {
        respond('No new migrations to run.');
    } else {
        respond("Migrations completed. Ran {$ran} migration(s).");
    }
} catch (Throwable $e) {
    respond('Migration failed: ' . $e->getMessage());
    exit(1);
}