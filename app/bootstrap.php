<?php

declare(strict_types=1);

define('FLUX_ROOT', dirname(__DIR__));
define('FLUX_APP', FLUX_ROOT . '/app');
define('FLUX_STORAGE', FLUX_ROOT . '/storage');
define('FLUX_BLUEPRINTS', FLUX_ROOT . '/blueprints');

spl_autoload_register(function (string $class): void {
    $prefix = 'Flux\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = FLUX_APP . '/' . $relative . '.php';
    if (is_file($file)) {
        require $file;
    }
});

if (!is_dir(FLUX_STORAGE)) {
    mkdir(FLUX_STORAGE, 0755, true);
}
foreach (['servers', 'logs', 'cache', 'sessions'] as $dir) {
    $path = FLUX_STORAGE . '/' . $dir;
    if (!is_dir($path)) {
        mkdir($path, 0755, true);
    }
}

$configFile = FLUX_ROOT . '/config.php';
if (!is_file($configFile)) {
    if (php_sapi_name() !== 'cli' && !str_contains($_SERVER['REQUEST_URI'] ?? '', 'install.php')) {
        header('Location: /install.php');
        exit;
    }
} else {
    $GLOBALS['flux_config'] = require $configFile;
}
