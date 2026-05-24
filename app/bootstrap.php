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
    if (php_sapi_name() !== 'cli') {
        http_response_code(503);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="hu"><head><meta charset="utf-8"><title>FluxPanel</title></head><body style="font-family:sans-serif;background:#0b0b0b;color:#f5f5f5;padding:2rem">';
        echo '<h1>FluxPanel nincs telepítve</h1>';
        echo '<p>Futtasd a szerveren: <code style="background:#1a1a1a;padding:0.2rem 0.5rem">bash quick-install.sh</code></p>';
        echo '</body></html>';
        exit;
    }
} else {
    $GLOBALS['flux_config'] = require $configFile;
}
