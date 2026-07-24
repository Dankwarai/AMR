<?php
return [
    'host'    => getenv('DB_HOST') ?: 'localhost',
    'db'      => getenv('DB_DATABASE') ?: 'school_db',
    'user'    => getenv('DB_USERNAME') ?: 'school_user',
    'pass'    => getenv('DB_PASSWORD') ?: '', // Must be set via DB_PASSWORD env var
    'charset' => getenv('DB_CHARSET') ?: 'utf8mb4',
];
