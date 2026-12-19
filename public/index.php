<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$baseDir = dirname(__DIR__);

// Ensure required writable directories & SQLite file exist on fresh hosting deploys
$requiredDirs = [
    $baseDir.'/storage/framework/sessions',
    $baseDir.'/storage/framework/views',
    $baseDir.'/storage/framework/cache/data',
    $baseDir.'/storage/logs',
    $baseDir.'/bootstrap/cache',
    $baseDir.'/database',
    __DIR__.'/uploads/banners',
    __DIR__.'/uploads/categories',
    __DIR__.'/uploads/brands',
    __DIR__.'/uploads/products',
    __DIR__.'/uploads/site',
];

foreach ($requiredDirs as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

$envFile = $baseDir.'/.env';
$envExample = $baseDir.'/.env.example';
if (! file_exists($envFile) && file_exists($envExample)) {
    @copy($envExample, $envFile);
}

if (file_exists($envFile) && is_writable($envFile)) {
    $envContents = (string) @file_get_contents($envFile);
    if (preg_match('/^APP_KEY=\s*$/m', $envContents)) {
        $generatedKey = 'base64:'.base64_encode(random_bytes(32));
        $updatedEnv = preg_replace('/^APP_KEY=\s*$/m', 'APP_KEY='.$generatedKey, $envContents, 1);
        if ($updatedEnv !== null) {
            @file_put_contents($envFile, $updatedEnv);
        }
    }
}

$sqliteFile = $baseDir.'/database/database.sqlite';
if (! file_exists($sqliteFile)) {
    @touch($sqliteFile);
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = $baseDir.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

if (! file_exists($baseDir.'/vendor/autoload.php')) {
    http_response_code(503);
    echo '<h2>Dependencies not installed yet</h2><p>Please run <code>composer install --no-dev --optimize-autoloader</code> in your hosting terminal.</p>';
    exit(1);
}

// Register the Composer autoloader...
require $baseDir.'/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once $baseDir.'/bootstrap/app.php';

$app->handleRequest(Request::capture());
