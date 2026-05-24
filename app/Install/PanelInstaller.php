<?php

declare(strict_types=1);

namespace Flux\Install;

use Flux\Core\Database;
use Flux\Services\BlueprintLoader;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

final class PanelInstaller
{
    /** @param array<string, mixed> $input */
    public static function install(array $input, bool $force = false): void
    {
        $configFile = FLUX_ROOT . '/config.php';
        if (is_file($configFile) && !$force) {
            throw new RuntimeException('A panel már telepítve van. Használd a --force kapcsolót az újratelepítéshez.');
        }

        $dbDriver = $input['db_driver'] ?? 'sqlite';
        $adminEmail = trim((string)($input['admin_email'] ?? ''));
        $adminUser = trim((string)($input['admin_username'] ?? 'admin'));
        $adminPass = (string)($input['admin_password'] ?? '');
        $appUrl = rtrim(trim((string)($input['app_url'] ?? '')), '/');
        $panelDomain = trim((string)($input['panel_domain'] ?? ''));
        $nodeFqdn = trim((string)($input['node_fqdn'] ?? ''));
        $nodeIp = trim((string)($input['node_ip'] ?? '')) ?: self::detectServerIp();
        $nodePort = max(1, min(65535, (int)($input['node_port'] ?? 8080)));
        $portStart = max(1024, min(65535, (int)($input['port_range_start'] ?? 25565)));
        $portEnd = max($portStart, min(65535, (int)($input['port_range_end'] ?? 25665)));

        if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || strlen($adminPass) < 8) {
            throw new RuntimeException('Érvényes admin email és min. 8 karakteres jelszó szükséges.');
        }

        if ($dbDriver === 'mysql' && (trim((string)($input['db_name'] ?? '')) === '' || trim((string)($input['db_user'] ?? '')) === '')) {
            throw new RuntimeException('MySQL esetén a DB név és felhasználó kötelező.');
        }

        self::fixStoragePermissions();
        if (!is_writable(FLUX_STORAGE)) {
            throw new RuntimeException(
                'A storage/ mappa nem írható. Futtasd: sudo chown -R www-data:www-data storage node && sudo chmod -R 775 storage'
            );
        }

        $host = trim((string)($input['http_host'] ?? 'localhost'));
        $defaultAppUrl = 'http://' . $host;
        $defaultNodeFqdn = 'node1.' . (preg_match('/^([^.]+\.)?[^.]+\.[^.]+$/', $host) ? $host : 'localhost');
        $nodeFqdn = $nodeFqdn ?: $defaultNodeFqdn;
        $daemonToken = bin2hex(random_bytes(32));

        $config = [
            'app_name' => 'FluxPanel',
            'app_url' => $appUrl ?: $defaultAppUrl,
            'app_key' => bin2hex(random_bytes(32)),
            'db_driver' => $dbDriver,
            'db_path' => FLUX_ROOT . '/storage/fluxpanel.db',
            'db_host' => $input['db_host'] ?? '127.0.0.1',
            'db_port' => (int)($input['db_port'] ?? 3306),
            'db_name' => $input['db_name'] ?? 'fluxpanel',
            'db_user' => $input['db_user'] ?? '',
            'db_pass' => $input['db_pass'] ?? '',
        ];

        $nodeConfig = [
            'name' => 'node1',
            'fqdn' => $nodeFqdn,
            'ip' => $nodeIp,
            'port' => $nodePort,
            'token' => $daemonToken,
            'panel_url' => $config['app_url'],
            'auto_start' => true,
        ];

        $envFile = FLUX_ROOT . '/.env';
        $nodeConfigFile = FLUX_ROOT . '/node/config.json';
        $writtenFiles = [];

        try {
            self::writeEnvFile($envFile, $config, $nodeConfig);
            $writtenFiles[] = $envFile;

            $configContent = "<?php\nreturn " . var_export($config, true) . ";\n";
            if (file_put_contents($configFile, $configContent) === false) {
                throw new RuntimeException('Nem sikerült létrehozni a config.php fájlt.');
            }
            $writtenFiles[] = $configFile;
            $GLOBALS['flux_config'] = $config;

            if ($dbDriver === 'mysql') {
                $testDsn = sprintf(
                    'mysql:host=%s;port=%d;charset=utf8mb4',
                    $config['db_host'],
                    $config['db_port']
                );
                $testPdo = new PDO($testDsn, $config['db_user'], $config['db_pass'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);
                $testPdo->exec(
                    'CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '``', $config['db_name']) . '` '
                    . 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
                );
            }

            Database::connect($config);
            $pdo = Database::pdo();

            $schemaFile = $dbDriver === 'mysql'
                ? FLUX_ROOT . '/database/schema-mysql.sql'
                : FLUX_ROOT . '/database/schema.sql';
            self::importSqlFile($pdo, $schemaFile);

            $hash = password_hash($adminPass, PASSWORD_DEFAULT);
            $pdo->prepare('INSERT INTO users (username, email, password_hash, role, email_verified) VALUES (?, ?, ?, ?, 1)')
                ->execute([$adminUser, $adminEmail, $hash, 'owner']);

            $settings = [
                'app_name' => 'FluxPanel',
                'app_url' => $config['app_url'],
                'panel_domain' => $panelDomain,
                'mail_from' => 'noreply@' . ($panelDomain ?: 'localhost'),
                'allow_registration' => '1',
                'require_email_verify' => '1',
            ];
            foreach ($settings as $k => $v) {
                $pdo->prepare('INSERT INTO settings (key_name, value) VALUES (?, ?)')->execute([$k, $v]);
            }

            $pdo->prepare(
                'INSERT INTO nodes (name, fqdn, ip_address, daemon_port, daemon_token, is_default, memory_mb, disk_mb) VALUES (?,?,?,?,?,1,8192,102400)'
            )->execute(['node1', $nodeFqdn, $nodeIp, $nodePort, $daemonToken]);

            $nodeId = (int)$pdo->lastInsertId();
            for ($p = $portStart; $p <= $portEnd; $p++) {
                $pdo->prepare('INSERT INTO allocations (node_id, ip, port) VALUES (?, ?, ?)')
                    ->execute([$nodeId, $nodeIp, $p]);
            }

            BlueprintLoader::importDirectory(FLUX_ROOT . '/blueprints');

            if (!is_dir(FLUX_ROOT . '/node')) {
                mkdir(FLUX_ROOT . '/node', 0775, true);
            }
            if (file_put_contents($nodeConfigFile, json_encode($nodeConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) === false) {
                throw new RuntimeException('Nem sikerült létrehozni a node/config.json fájlt.');
            }
        } catch (Throwable $e) {
            self::rollbackInstall($writtenFiles);
            if ($e instanceof PDOException) {
                $info = $e->errorInfo ?? null;
                if ($info) {
                    throw new RuntimeException(
                        $e->getMessage() . ' | SQLSTATE ' . ($info[0] ?? '') . ' — ' . ($info[2] ?? ''),
                        0,
                        $e
                    );
                }
            }
            throw $e;
        }
    }

    public static function detectServerIp(): string
    {
        $ip = trim((string)shell_exec("ip -4 route get 8.8.8.8 2>/dev/null | awk '{print $7; exit}'") ?? '');
        if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
        $hostname = gethostname() ?: 'localhost';
        $resolved = gethostbyname($hostname);
        return $resolved !== $hostname ? $resolved : '127.0.0.1';
    }

    /** @return list<string> */
    public static function fixStoragePermissions(): array
    {
        $messages = [];
        $storage = FLUX_STORAGE;
        $nodeDir = FLUX_ROOT . '/node';

        foreach ([$storage, $nodeDir] as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
        }

        $disabled = array_map('trim', explode(',', (string)ini_get('disable_functions')));
        if (function_exists('exec') && !in_array('exec', $disabled, true)) {
            foreach ([
                'chown -R www-data:www-data ' . escapeshellarg($storage),
                'chmod -R 775 ' . escapeshellarg($storage),
                'chown -R www-data:www-data ' . escapeshellarg($nodeDir),
                'chmod -R 775 ' . escapeshellarg($nodeDir),
            ] as $cmd) {
                $out = [];
                $code = 0;
                @exec($cmd . ' 2>&1', $out, $code);
                $messages[] = ($code === 0 ? 'OK' : 'Figyelmeztetés') . ': ' . $cmd;
            }
        }

        self::chmodRecursive($storage, 0775);
        self::chmodRecursive($nodeDir, 0775);

        return $messages;
    }

    private static function chmodRecursive(string $dir, int $mode): void
    {
        if (!is_dir($dir)) {
            return;
        }
        @chmod($dir, $mode);
        foreach (scandir($dir) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            is_dir($path) ? self::chmodRecursive($path, $mode) : @chmod($path, $mode);
        }
    }

    /** @return list<string> */
    private static function splitSqlStatements(string $sql): array
    {
        $sql = preg_replace('/--.*$/m', '', $sql) ?? $sql;
        $parts = preg_split('/;\s*\n/', $sql) ?: [];
        $statements = [];
        foreach ($parts as $part) {
            $stmt = trim($part);
            if ($stmt !== '') {
                $statements[] = $stmt;
            }
        }
        return $statements;
    }

    private static function importSqlFile(PDO $pdo, string $path): void
    {
        if (!is_readable($path)) {
            throw new RuntimeException('SQL fájl nem olvasható: ' . $path);
        }
        $sql = file_get_contents($path);
        if ($sql === false) {
            throw new RuntimeException('SQL fájl beolvasása sikertelen: ' . $path);
        }
        foreach (self::splitSqlStatements($sql) as $statement) {
            $pdo->exec($statement);
        }
    }

    /** @param array<string, mixed> $config */
    /** @param array<string, mixed> $node */
    private static function writeEnvFile(string $path, array $config, array $node): void
    {
        $lines = [
            'APP_NAME=' . ($config['app_name'] ?? 'FluxPanel'),
            'APP_URL=' . ($config['app_url'] ?? ''),
            'APP_KEY=' . ($config['app_key'] ?? ''),
            '',
            'DB_DRIVER=' . ($config['db_driver'] ?? 'sqlite'),
            'DB_PATH=' . ($config['db_path'] ?? ''),
            'DB_HOST=' . ($config['db_host'] ?? '127.0.0.1'),
            'DB_PORT=' . (string)($config['db_port'] ?? 3306),
            'DB_NAME=' . ($config['db_name'] ?? 'fluxpanel'),
            'DB_USER=' . ($config['db_user'] ?? ''),
            'DB_PASS=' . ($config['db_pass'] ?? ''),
            '',
            'NODE_NAME=' . ($node['name'] ?? 'node1'),
            'NODE_FQDN=' . ($node['fqdn'] ?? ''),
            'NODE_IP=' . ($node['ip'] ?? ''),
            'NODE_PORT=' . (string)($node['port'] ?? 8080),
            'NODE_TOKEN=' . ($node['token'] ?? ''),
            'PANEL_URL=' . ($node['panel_url'] ?? ''),
        ];
        if (file_put_contents($path, implode("\n", $lines) . "\n") === false) {
            throw new RuntimeException('Nem sikerült létrehozni a .env fájlt: ' . $path);
        }
    }

    /** @param list<string> $paths */
    private static function rollbackInstall(array $paths): void
    {
        foreach ($paths as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }
}
