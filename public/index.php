<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Les avertissements de PHP (fonctions dépréciées…) émis avant le démarrage de Laravel s'écriraient
// avant le JSON : l'application mobile ne pourrait plus lire la réponse. Ils restent dans les journaux.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
