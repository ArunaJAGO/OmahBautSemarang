<?php

/*
 * Vercel serverless entrypoint.
 *
 * Vercel's filesystem is read-only except /tmp, so every path Laravel writes
 * to (compiled Blade views, cache, logs, package manifest) is moved there.
 */

$tmp = '/tmp';

foreach ([
    $tmp.'/storage/framework/views',
    $tmp.'/storage/framework/cache/data',
    $tmp.'/storage/framework/sessions',
    $tmp.'/storage/logs',
    $tmp.'/bootstrap/cache',
] as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

foreach ([
    'LARAVEL_STORAGE_PATH' => $tmp.'/storage',
    'APP_SERVICES_CACHE' => $tmp.'/bootstrap/cache/services.php',
    'APP_PACKAGES_CACHE' => $tmp.'/bootstrap/cache/packages.php',
    'APP_CONFIG_CACHE' => $tmp.'/bootstrap/cache/config.php',
    'APP_ROUTES_CACHE' => $tmp.'/bootstrap/cache/routes.php',
    'APP_EVENTS_CACHE' => $tmp.'/bootstrap/cache/events.php',
] as $key => $value) {
    putenv("{$key}={$value}");
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('expose_php', '0');
if (function_exists('header_remove')) {
    @header_remove('X-Powered-By');
}

require __DIR__.'/../public/index.php';
