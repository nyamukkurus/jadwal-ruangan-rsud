<?php

if (getenv('VERCEL') !== false) {
    $_ENV['LARAVEL_STORAGE_PATH'] = '/tmp/storage';
    $_SERVER['LARAVEL_STORAGE_PATH'] = '/tmp/storage';

    $cachePath = '/tmp/bootstrap/cache';
    $cacheEnvironment = [
        'APP_CONFIG_CACHE' => $cachePath.'/config.php',
        'APP_ROUTES_CACHE' => $cachePath.'/routes-v7.php',
        'APP_SERVICES_CACHE' => $cachePath.'/services.php',
        'APP_PACKAGES_CACHE' => $cachePath.'/packages.php',
        'APP_EVENTS_CACHE' => $cachePath.'/events.php',
    ];

    foreach ($cacheEnvironment as $key => $value) {
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }

    $directories = [
        '/tmp/storage/framework/cache/data',
        '/tmp/storage/framework/sessions',
        '/tmp/storage/framework/views',
        '/tmp/storage/logs',
        $cachePath,
    ];

    foreach ($directories as $directory) {
        if (! is_dir($directory) && ! mkdir($directory, 0777, true) && ! is_dir($directory)) {
            throw new RuntimeException("Unable to create directory: {$directory}");
        }
    }
}

require __DIR__.'/../public/index.php';
