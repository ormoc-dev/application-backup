<?php

// Environment Configuration for OBO-SYSTEMAD (Backup System)
// Update these values according to your environment

return [
    // Database Configuration for OBO-SYSTEMAD (Backup Database)
    'DB_HOST' => 'localhost',
    'DB_USERNAME' => 'root',
    'DB_PASSWORD' => '',
    'DB_NAME' => 'obo_systemad_db', // Separate database for backup
    'DB_CHARSET' => 'utf8',
    
    // OBO-LGU Source Database Configuration (to backup from)
    'SOURCE_DB_HOST' => 'localhost',
    'SOURCE_DB_USERNAME' => 'root',
    'SOURCE_DB_PASSWORD' => '',
    'SOURCE_DB_NAME' => 'obo_db', // OBO-LGU database
    
    // Application Configuration
    'APP_ENV' => 'development',
    'APP_DEBUG' => true,
    
    // Timezone Configuration (Philippines)
    'TIMEZONE' => 'Asia/Manila',
];

