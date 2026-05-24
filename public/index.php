<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use Flux\Core\Auth;
use Flux\Core\Database;
use Flux\Core\Router;

if (!is_file(FLUX_ROOT . '/config.php')) {
    header('Location: /install.php');
    exit;
}

$config = require FLUX_ROOT . '/config.php';
Database::connect($config);

Auth::startSession();
Auth::maintenanceGate();

$router = new Router();
$register = require FLUX_APP . '/routes.php';
$register($router);

// Dynamic route matching for /servers/{id}
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (preg_match('#^/servers/(\d+)(/.*)?$#', parse_url($uri, PHP_URL_PATH) ?: '', $m)) {
    $_GET['id'] = $m[1];
    $sub = $m[2] ?? '';
    if ($sub === '' || $sub === '/') {
        $router->dispatch($method, '/servers/{id}');
        exit;
    }
    $page = trim($sub, '/');
    if ($method === 'GET' && in_array($page, ['files', 'databases', 'backups', 'networking', 'users', 'startup', 'schedules', 'settings', 'activity', 'software'], true)) {
        $router->dispatch('GET', '/servers/{id}/' . $page);
        exit;
    }
}

if (preg_match('#^/api/servers/(\d+)/(power|command|stats|logs)$#', parse_url($uri, PHP_URL_PATH) ?: '', $m)) {
    $router->dispatch($method, '/api/servers/{id}/' . $m[2]);
    exit;
}

$router->dispatch($method, $uri);
