<?php

// Front controller for cPanel: public_html is the web root, the app lives in ~/bakery-app.

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$app = dirname(__DIR__).'/bakery-app';

if (file_exists($maintenance = $app.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $app.'/vendor/autoload.php';

/** @var Application $application */
$application = require_once $app.'/bootstrap/app.php';
$application->usePublicPath(__DIR__);

$application->handleRequest(Request::capture());
