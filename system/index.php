<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Served through the main-folder .htaccess WITHOUT "/system" in the URL?
// Then make Laravel treat the main folder as the site's base, so routes, links
// and asset URLs come out as /new_system/... instead of /new_system/system/...
// Direct /system/... URLs are left exactly as they were.
if (isset($_SERVER['SCRIPT_NAME'], $_SERVER['REQUEST_URI'])) {
    $publicUrlDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');   // e.g. /new_system/system
    $requestPath = rawurldecode(strtok($_SERVER['REQUEST_URI'], '?'));
    if ($publicUrlDir !== '' && $requestPath !== $publicUrlDir && ! str_starts_with($requestPath, $publicUrlDir.'/')) {
        $baseUrlDir = rtrim(dirname($publicUrlDir), '/');                                  // e.g. /new_system
        $_SERVER['SCRIPT_NAME'] = $baseUrlDir.'/'.basename($_SERVER['SCRIPT_NAME']);
        $_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];
    }
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

// The folder this file is in is the web root (e.g. "system"), wherever it is placed.
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
