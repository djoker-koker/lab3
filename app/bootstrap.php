<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}

$config = require __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/DatabaseSessionHandler.php';
require_once __DIR__ . '/helpers.php';

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
ini_set('session.gc_maxlifetime', '2592000');
ini_set('session.gc_probability', '1');
ini_set('session.gc_divisor', '100');
session_name('nexcent_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_save_handler(new DatabaseSessionHandler(2592000), true);
    session_start();
}
