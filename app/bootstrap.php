<?php
declare(strict_types=1);

use App\DB;

require_once __DIR__ . '/../vendor/autoload.php';

$config = require __DIR__ . '/config.php';
date_default_timezone_set($config['app']['timezone'] ?? 'UTC');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$pdo = DB::pdo($config);

// BASE_URL:
// - If configured in app/config.php, use that (e.g. "/Hack1/public")
// - Otherwise auto-detect "/.../public" from SCRIPT_NAME so assets/links work on XAMPP subfolders
$configuredBase = rtrim((string)($config['app']['base_url'] ?? ''), '/');
$autoBase = '';
if ($configuredBase === '') {
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $pos = strpos($script, '/public/');
    if ($pos !== false) {
        $autoBase = substr($script, 0, $pos + strlen('/public'));
    } else {
        $autoBase = rtrim(str_replace('\\', '/', (string)dirname($script)), '/');
    }
}
define('BASE_URL', $configuredBase !== '' ? $configuredBase : $autoBase);

if (!function_exists('base_url')) {
    function base_url(string $path = ''): string
    {
        $path = ltrim($path, '/');
        return BASE_URL . ($path ? '/' . $path : '');
    }
}


