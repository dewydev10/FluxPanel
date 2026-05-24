#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * FluxPanel CLI telepítő — a quick-install.sh hívja.
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use Flux\Install\PanelInstaller;

$options = getopt('', [
    'app-url:',
    'panel-domain:',
    'admin-username:',
    'admin-email:',
    'admin-password:',
    'db-driver:',
    'db-host:',
    'db-port:',
    'db-name:',
    'db-user:',
    'db-pass:',
    'node-fqdn:',
    'node-ip:',
    'node-port:',
    'port-start:',
    'port-end:',
    'http-host:',
    'force',
]);

if ($options === false) {
    fwrite(STDERR, "Hibás argumentumok.\n");
    exit(1);
}

$required = ['admin-email', 'admin-password'];
foreach ($required as $key) {
    if (empty($options[$key])) {
        fwrite(STDERR, "Hiányzó kötelező paraméter: --$key\n");
        exit(1);
    }
}

$input = [
    'app_url' => $options['app-url'] ?? '',
    'panel_domain' => $options['panel-domain'] ?? '',
    'admin_username' => $options['admin-username'] ?? 'admin',
    'admin_email' => $options['admin-email'] ?? '',
    'admin_password' => $options['admin-password'] ?? '',
    'db_driver' => $options['db-driver'] ?? 'sqlite',
    'db_host' => $options['db-host'] ?? '127.0.0.1',
    'db_port' => (int)($options['db-port'] ?? 3306),
    'db_name' => $options['db-name'] ?? 'fluxpanel',
    'db_user' => $options['db-user'] ?? '',
    'db_pass' => $options['db-pass'] ?? '',
    'node_fqdn' => $options['node-fqdn'] ?? '',
    'node_ip' => $options['node-ip'] ?? '',
    'node_port' => (int)($options['node-port'] ?? 8080),
    'port_range_start' => (int)($options['port-start'] ?? 25565),
    'port_range_end' => (int)($options['port-end'] ?? 25665),
    'http_host' => $options['http-host'] ?? 'localhost',
];

$force = isset($options['force']);

try {
    PanelInstaller::install($input, $force);
    echo "OK\n";
    echo "Panel URL: " . ($input['app_url'] ?: ('http://' . $input['http_host'])) . "\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "HIBA: " . $e->getMessage() . "\n");
    exit(1);
}
