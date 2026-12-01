<?php

use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Env;

define('LARAVEL_START', microtime(true));

$basePath = dirname(__DIR__);

require $basePath.'/vendor/autoload.php';

$runningOnVercel = getenv('VERCEL') !== false
    || getenv('VERCEL_ENV') !== false
    || getenv('NOW_REGION') !== false
    || is_dir('/tmp');

$storagePath = null;
$usingSqliteFallback = false;

if ($runningOnVercel) {
    Env::enablePutenv();

    $storagePath = rtrim((string) (getenv('APP_STORAGE') ?: '/tmp/storage'), '/');

    $directories = [
        '',
        'app/private',
        'app/public',
        'framework/cache/data',
        'framework/sessions',
        'framework/testing',
        'framework/views',
        'logs',
    ];

    foreach ($directories as $directory) {
        $path = $storagePath.($directory !== '' ? '/'.$directory : '');

        if (! is_dir($path)) {
            @mkdir($path, 0775, true);
        }
    }

    $defaults = [
        'LOG_CHANNEL' => 'stderr',
        'LOG_LEVEL' => 'error',
        'VIEW_COMPILED_PATH' => $storagePath.'/framework/views',
        'SESSION_DRIVER' => 'cookie',
        'CACHE_STORE' => 'array',
        'QUEUE_CONNECTION' => 'sync',
    ];

    foreach ($defaults as $key => $value) {
        if (getenv($key) === false || getenv($key) === '') {
            putenv($key.'='.$value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }

    $connection = getenv('DB_CONNECTION') ?: 'sqlite';

    if ($connection === 'sqlite') {
        $usingSqliteFallback = true;

        $configuredDatabase = (string) (getenv('DB_DATABASE') ?: '');
        $databasePath = $configuredDatabase;

        if ($databasePath === '' || ! str_starts_with($databasePath, '/tmp')) {
            $databasePath = $storagePath.'/database.sqlite';
            putenv('DB_DATABASE='.$databasePath);
            $_ENV['DB_DATABASE'] = $databasePath;
            $_SERVER['DB_DATABASE'] = $databasePath;
        }

        if (! is_file($databasePath)) {
            $bundledDatabase = $basePath.'/database/database.sqlite';

            if (is_file($bundledDatabase)) {
                @copy($bundledDatabase, $databasePath);
            } else {
                @touch($databasePath);
            }
        }

        foreach (['SESSION_DRIVER' => 'cookie', 'CACHE_STORE' => 'array', 'QUEUE_CONNECTION' => 'sync'] as $key => $value) {
            putenv($key.'='.$value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }

    error_log('BikinSurat: runtime storage='.$storagePath.' db='.(getenv('DB_CONNECTION') ?: 'sqlite'));
}

$maintenanceFile = ($storagePath ?? $basePath.'/storage').'/framework/maintenance.php';

if (file_exists($maintenanceFile)) {
    require $maintenanceFile;
}

$app = require $basePath.'/bootstrap/app.php';

if ($storagePath !== null) {
    $app->useStoragePath($storagePath);
}

if ($usingSqliteFallback) {
    $databasePath = (string) getenv('DB_DATABASE');

    if (! is_file($databasePath) || filesize($databasePath) < 1024) {
        try {
            @touch($databasePath);

            $console = $app->make(ConsoleKernel::class);
            $console->call('migrate', ['--force' => true]);
            $console->call('db:seed', ['--force' => true]);
        } catch (\Throwable $exception) {
            error_log('BikinSurat: sqlite bootstrap failed: '.$exception->getMessage());
        }
    }
}

$app->handleRequest(Request::capture());
