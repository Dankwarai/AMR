<?php
declare(strict_types=1);

define('ROOT', __DIR__);
define('APP',  ROOT . '/app');

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Session security: HttpOnly, SameSite, and Secure (if HTTPS)
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'domain'   => '',
    'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// Soft HTTPS hint (server should enforce redirect, not PHP)
// Schools often run on LAN IPs without SSL during initial setup.

// Load .env file (keeps DB credentials out of version control)
$envFile = ROOT . '/.env';
if (!file_exists($envFile)) {
    http_response_code(500);
    die('Missing .env file. Copy .env.example to .env and configure your database credentials.');
}

$lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
if ($lines === false) {
    $lines = [];
}
foreach ($lines as $line) {
    if (str_starts_with(trim($line), '#')) continue;
    [$key, $val] = explode('=', $line, 2) + [null, ''];
    $key = trim($key);
    $val = trim($val);
    if ($key && !getenv($key)) {
        putenv("$key=$val");
        $_ENV[$key] = $val;
    }
}

// Validate required env vars
$required = ['DB_HOST', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'];
$missing = [];
foreach ($required as $key) {
    if (empty(getenv($key))) {
        $missing[] = $key;
    }
}
if (!empty($missing)) {
    http_response_code(500);
    die('Missing required environment variables: ' . implode(', ', $missing)
        . '. Check your .env file.');
}

// Load Composer autoloader (for packages and PSR-4 App\ namespace)
$composerAutoload = ROOT . '/vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require $composerAutoload;
}

require ROOT . '/autoload.php';
require ROOT . '/config/app.php';
require ROOT . '/app/Database.php';
require ROOT . '/app/Model.php';
require ROOT . '/app/Controller.php';
require ROOT . '/app/Router.php';
require ROOT . '/app/middleware/Auth.php';

// Restore a session from the "remember me" cookie, if present and no session is active.
if (!\middleware\Auth::check()) {
    (new \controllers\AuthController)->attemptRememberLogin();
}

$router = new Router();
require ROOT . '/routes/web.php';
