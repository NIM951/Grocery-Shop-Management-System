<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
ini_set('session.use_strict_mode', '1');

$scriptDirectory = str_replace('\\', '/', dirname(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/'));
$sessionPath = rtrim($scriptDirectory, '/');
$sessionPath = $sessionPath === '' ? '/' : $sessionPath . '/';
$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';

session_name('FIELDSTOCKSESSID');
session_set_cookie_params(array(
    'lifetime' => 0,
    'path' => $sessionPath,
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax'
));
session_start();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require_once __DIR__ . '/helpers.php';
require_once dirname(__DIR__) . '/config/database.php';