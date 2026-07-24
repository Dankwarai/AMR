<?php
return [
    'host'    => getenv('DB_HOST') ?: 'localhost',
    'db'      => getenv('DB_DATABASE') ?: 'school_db',
    'user'    => getenv('DB_USERNAME') ?: 'school_user',
    'pass'    => getenv('DB_PASSWORD') ?: '',
    'charset' => getenv('DB_CHARSET') ?: 'utf8mb4',
];
