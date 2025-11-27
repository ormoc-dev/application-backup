<?php

// Set timezone to Philippines (Asia/Manila)
// Load env to get timezone config
$envPath = __DIR__ . '/../config/env.php';
if (file_exists($envPath)) {
    $env = require $envPath;
    $timezone = $env['TIMEZONE'] ?? 'Asia/Manila';
} else {
    $timezone = 'Asia/Manila';
}
date_default_timezone_set($timezone);

// Load environment configuration
$envPath = __DIR__ . '/../config/env.php';
$dbConfigPath = __DIR__ . '/../config/database.php';

// Load config - handle case where it might have been loaded already
$env = require $envPath;
if (!is_array($env) && $env === 1) {
    // Config was already loaded, reload it
    $env = require $envPath;
}

$dbConfig = require $dbConfigPath;
if (!is_array($dbConfig) && $dbConfig === 1) {
    // Config was already loaded, reload it
    $dbConfig = require $dbConfigPath;
}

// Set environment variables for database config
if (is_array($env)) {
    foreach ($env as $key => $value) {
        $_ENV[$key] = $value;
    }
}

// Backup database connection (OBO-SYSTEMAD)
$host = $dbConfig['host'];
$username = $dbConfig['username'];
$password = $dbConfig['password'];
$database = $dbConfig['database'];
$charset = $dbConfig['charset'];

$pdo = new PDO("mysql:host=$host;dbname=$database;charset=$charset", $username, $password);

if ($pdo) {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
    $pdo->setAttribute(PDO::ATTR_AUTOCOMMIT, true);
    try {
        $pdo->exec("SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED");
    } catch (PDOException $e) {
        error_log('Could not set transaction isolation level: ' . $e->getMessage());
    }
} else {
    die("Connection failed: Unable to connect to backup database");
}

// Source database connection (OBO-LGU) - for reading data to backup
$sourceHost = $dbConfig['source_host'];
$sourceUsername = $dbConfig['source_username'];
$sourcePassword = $dbConfig['source_password'];
$sourceDatabase = $dbConfig['source_database'];
$sourceCharset = $dbConfig['source_charset'];

$sourcePdo = new PDO("mysql:host=$sourceHost;dbname=$sourceDatabase;charset=$sourceCharset", $sourceUsername, $sourcePassword);

if ($sourcePdo) {
    $sourcePdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $sourcePdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $sourcePdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
    $sourcePdo->setAttribute(PDO::ATTR_AUTOCOMMIT, true);
} else {
    // Don't die, just log - backup system should work even if source is unavailable
    error_log("Warning: Unable to connect to source database (OBO-LGU)");
}

