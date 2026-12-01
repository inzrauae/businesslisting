<?php

/*
| ONLY for "Option B" in DEPLOY.md: when you cannot point your domain to trilink/public.
| Copy everything from trilink/public/ into public_html/, then replace public_html/index.php with this file.
| It expects the Laravel app in /home/USERNAME/trilink (one level above public_html).
*/

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$app_dir = __DIR__ . '/../trilink';

if (file_exists($maintenance = $app_dir . '/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $app_dir . '/vendor/autoload.php';

/** @var Application $app */
$app = require_once $app_dir . '/bootstrap/app.php';

// photos are uploaded into public_html/uploads
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
