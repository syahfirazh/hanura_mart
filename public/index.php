<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define("LARAVEL_START", microtime(true));

// Mode maintenance (jika diaktifkan lewat php artisan down)
if (file_exists($maintenance = __DIR__."/../storage/framework/maintenance.php")) {
    require $maintenance;
}

// Composer autoloader
require __DIR__."/../vendor/autoload.php";

/** @var Application $app */
$app = require_once __DIR__."/../bootstrap/app.php";

$app->handleRequest(Request::capture());
