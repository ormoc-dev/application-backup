<?php

// Database Configuration for OBO-SYSTEMAD
return [
    'host' => $_ENV['DB_HOST'] ?? 'localhost',
    'username' => $_ENV['DB_USERNAME'] ?? 'root',
    'password' => $_ENV['DB_PASSWORD'] ?? '',
    'database' => $_ENV['DB_NAME'] ?? 'obo_systemad_db',
    'charset' => $_ENV['DB_CHARSET'] ?? 'utf8',
    
    // Source database (OBO-LGU) configuration
    'source_host' => $_ENV['SOURCE_DB_HOST'] ?? 'localhost',
    'source_username' => $_ENV['SOURCE_DB_USERNAME'] ?? 'root',
    'source_password' => $_ENV['SOURCE_DB_PASSWORD'] ?? '',
    'source_database' => $_ENV['SOURCE_DB_NAME'] ?? 'obo_db',
    'source_charset' => $_ENV['DB_CHARSET'] ?? 'utf8'
];

