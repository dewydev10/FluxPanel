<?php

declare(strict_types=1);

/**
 * FluxPanel Auto Installer
 */
require dirname(__DIR__) . '/app/bootstrap.php';

$configFile = FLUX_ROOT . '/config.php';
$envFile = FLUX_ROOT . '/.env';
$nodeConfigFile = FLUX_ROOT . '/node/config.json';
$step = (int)($_GET['step'] ?? ($_POST['step'] ?? 1));
$errors = [];
$warnings = [];
$success = false;
$form = $_POST;

function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function detectServerIp(): string
{
    $localIp = $_SERVER['SERVER_ADDR'] ?? gethostbyname(gethostname() ?: 'localhost');
    if ($localIp === '::1') {
        $localIp = '127.0.0.1';
    }
    $detectedIp = $localIp;
    if (function_exists('socket_create')) {
        $sock = @socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
        if ($sock && @socket_connect($sock, '8.8.8.8', 80)) {
            socket_getsockname($sock, $detectedIp);
            socket_close($sock);
        }
    }
    return $detectedIp;
}

function chmodRecursive(string $dir, int $mode): void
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
        if (is_dir($path)) {
            chmodRecursive($path, $mode);
        } else {
            @chmod($path, $mode);
        }
    }
}

/** @return list<string> */
function fixStoragePermissions(): array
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
            $messages[] = ($code === 0 ? 'OK' : 'Figyelmeztetés') . ': ' . $cmd
                . ($out ? ' — ' . implode(' ', $out) : '');
        }
    } else {
        $messages[] = 'exec() nem elérhető — csak PHP chmod használata.';
    }

    chmodRecursive($storage, 0775);
    chmodRecursive($nodeDir, 0775);

    if (!is_writable($storage)) {
        $messages[] = 'A storage/ mappa továbbra sem írható. Futtasd root-ként: chown -R www-data:www-data storage && chmod -R 775 storage';
    }

    return $messages;
}

/** @return list<string> */
function splitSqlStatements(string $sql): array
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

function importSqlFile(PDO $pdo, string $path): void
{
    if (!is_readable($path)) {
        throw new RuntimeException('SQL fájl nem olvasható: ' . $path);
    }
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException('SQL fájl beolvasása sikertelen: ' . $path);
    }
    foreach (splitSqlStatements($sql) as $statement) {
        $pdo->exec($statement);
    }
}

function writeEnvFile(string $path, array $config, array $node): void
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
function rollbackInstall(array $paths): void
{
    foreach ($paths as $path) {
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

if (isset($_GET['fix_perms'])) {
    $warnings = fixStoragePermissions();
    $step = 1;
}

if (is_file($configFile) && $step === 1 && !isset($_GET['force'])) {
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>FluxPanel telepítve</title>
    <link rel="stylesheet" href="/assets/css/flux.css"></head><body class="install-body">
    <div class="install-card"><h1>Már telepítve</h1><p>A FluxPanel már konfigurálva van.</p>
    <a href="/" class="btn btn-primary">Panel megnyitása</a>
    <a href="?force=1" class="btn btn-ghost">Újratelepítés</a></div></body></html>';
    exit;
}

$detectedIp = detectServerIp();
$defaultHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$defaultAppUrl = 'http://' . $defaultHost;
$defaultNodeFqdn = 'node1.' . (preg_match('/^([^.]+\.)?[^.]+\.[^.]+$/', $defaultHost) ? $defaultHost : 'localhost');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 3) {
    $dbDriver = $_POST['db_driver'] ?? 'sqlite';
    $adminEmail = trim($_POST['admin_email'] ?? '');
    $adminUser = trim($_POST['admin_username'] ?? 'admin');
    $adminPass = $_POST['admin_password'] ?? '';
    $appUrl = rtrim(trim($_POST['app_url'] ?? ''), '/');
    $panelDomain = trim($_POST['panel_domain'] ?? '');
    $nodeFqdn = trim($_POST['node_fqdn'] ?? '');
    $nodeDomain = trim($_POST['node_domain'] ?? '');
    $nodePort = max(1, min(65535, (int)($_POST['node_port'] ?? 8080)));
    $portStart = max(1024, min(65535, (int)($_POST['port_range_start'] ?? 25565)));
    $portEnd = max($portStart, min(65535, (int)($_POST['port_range_end'] ?? 25665)));

    $writtenFiles = [];

    try {
        if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || strlen($adminPass) < 8) {
            throw new InvalidArgumentException('Érvényes admin email és min. 8 karakteres jelszó szükséges.');
        }

        if ($dbDriver === 'mysql') {
            $dbHost = trim($_POST['db_host'] ?? '127.0.0.1');
            $dbName = trim($_POST['db_name'] ?? 'fluxpanel');
            $dbUser = trim($_POST['db_user'] ?? '');
            if ($dbName === '' || $dbUser === '') {
                throw new InvalidArgumentException('MySQL esetén a DB név és felhasználó kötelező.');
            }
        }

        $permMessages = fixStoragePermissions();
        foreach ($permMessages as $msg) {
            if (str_starts_with($msg, 'Figyelmeztetés') || str_contains($msg, 'továbbra sem írható')) {
                $warnings[] = $msg;
            }
        }
        if (!is_writable(FLUX_STORAGE)) {
            throw new RuntimeException(
                'A storage/ mappa nem írható. A telepítő megpróbálta a chown/chmod parancsokat; '
                . 'futtasd manuálisan: sudo chown -R www-data:www-data storage node && sudo chmod -R 775 storage'
            );
        }

        $nodeFqdn = $nodeFqdn ?: ($nodeDomain ?: $defaultNodeFqdn);
        $nodeIp = trim($_POST['node_ip'] ?? '') ?: $detectedIp;
        $daemonToken = bin2hex(random_bytes(32));

        $config = [
            'app_name' => 'FluxPanel',
            'app_url' => $appUrl ?: $defaultAppUrl,
            'app_key' => bin2hex(random_bytes(32)),
            'db_driver' => $dbDriver,
            'db_path' => FLUX_ROOT . '/storage/fluxpanel.db',
            'db_host' => $_POST['db_host'] ?? '127.0.0.1',
            'db_port' => (int)($_POST['db_port'] ?? 3306),
            'db_name' => $_POST['db_name'] ?? 'fluxpanel',
            'db_user' => $_POST['db_user'] ?? '',
            'db_pass' => $_POST['db_pass'] ?? '',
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

        writeEnvFile($envFile, $config, $nodeConfig);
        $writtenFiles[] = $envFile;

        $configContent = "<?php\nreturn " . var_export($config, true) . ";\n";
        if (file_put_contents($configFile, $configContent) === false) {
            throw new RuntimeException('Nem sikerült létrehozni a config.php fájlt.');
        }
        $writtenFiles[] = $configFile;
        $GLOBALS['flux_config'] = $config;

        require_once FLUX_APP . '/Core/Database.php';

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

        \Flux\Core\Database::connect($config);
        $pdo = \Flux\Core\Database::pdo();

        $schemaFile = $dbDriver === 'mysql'
            ? FLUX_ROOT . '/database/schema-mysql.sql'
            : FLUX_ROOT . '/database/schema.sql';
        importSqlFile($pdo, $schemaFile);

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

        require_once FLUX_APP . '/Services/BlueprintLoader.php';
        \Flux\Services\BlueprintLoader::importDirectory(FLUX_ROOT . '/blueprints');

        if (!is_dir(FLUX_ROOT . '/node')) {
            mkdir(FLUX_ROOT . '/node', 0775, true);
        }
        if (file_put_contents($nodeConfigFile, json_encode($nodeConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) === false) {
            throw new RuntimeException('Nem sikerült létrehozni a node/config.json fájlt.');
        }
        $writtenFiles[] = $nodeConfigFile;

        $success = true;
        $step = 4;
    } catch (Throwable $e) {
        rollbackInstall($writtenFiles);
        $errors[] = $e->getMessage();
        if ($e instanceof PDOException) {
            $info = $e->errorInfo ?? null;
            if ($info) {
                $errors[] = 'SQLSTATE ' . ($info[0] ?? '') . ' — ' . ($info[2] ?? $e->getMessage());
            }
        }
        if (ini_get('display_errors') || ($_POST['debug'] ?? '') === '1') {
            $errors[] = $e->getFile() . ':' . $e->getLine();
        }
        $step = 2;
    }
}

$v = static function (string $key, string $default = '') use ($form): string {
    return h(trim((string)($form[$key] ?? $default)));
};
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FluxPanel Telepítő</title>
    <link rel="stylesheet" href="/assets/css/flux.css">
</head>
<body class="install-body">
<div class="install-card">
    <div class="logo-row">
        <span class="logo-icon">⚡</span>
        <h1>FluxPanel Telepítő</h1>
    </div>

    <?php if ($step === 1): ?>
    <p>Üdvözöl a FluxPanel gyors telepítője. A node és portok alapból beállításra kerülnek — csak a panel URL-t és admin fiókot kell megadnod.</p>
    <ul class="req-list">
        <li class="<?= version_compare(PHP_VERSION, '8.1.0', '>=') ? 'ok' : 'fail' ?>">PHP 8.1+ (<?= h(PHP_VERSION) ?>)</li>
        <li class="<?= extension_loaded('pdo') ? 'ok' : 'fail' ?>">PDO</li>
        <li class="<?= extension_loaded('curl') ? 'ok' : 'fail' ?>">cURL</li>
        <li class="<?= is_writable(FLUX_STORAGE) ? 'ok' : 'fail' ?>">storage/ írható</li>
        <li class="<?= function_exists('exec') ? 'ok' : 'warn' ?>">exec() — jogosultság-javításhoz ajánlott</li>
    </ul>
    <?php foreach ($warnings as $w): ?><p class="warn"><?= h($w) ?></p><?php endforeach; ?>
    <?php if (!is_writable(FLUX_STORAGE)): ?>
    <a href="?fix_perms=1" class="btn btn-ghost">Jogosultságok javítása (chown/chmod)</a>
    <?php endif; ?>
    <a href="?step=2" class="btn btn-primary">Tovább →</a>
    <p style="margin-top:1.5rem;color:var(--text-muted);font-size:0.85rem">
        Dockerrel: <code>docker compose up -d</code> majd <code>http://localhost:8080/install.php</code>
    </p>

    <?php elseif ($step === 2 || ($step === 3 && !empty($errors))): ?>
    <?php foreach ($errors as $e): ?>
    <div class="error-box"><strong>Hiba:</strong> <?= h($e) ?></div>
    <?php endforeach; ?>
    <?php foreach ($warnings as $w): ?><p class="warn"><?= h($w) ?></p><?php endforeach; ?>

    <form method="post">
        <input type="hidden" name="step" value="3">
        <h2>Panel &amp; Admin</h2>
        <label>Panel URL <input name="app_url" placeholder="https://panel.example.com" value="<?= $v('app_url', $defaultAppUrl) ?>" required></label>
        <label>Egyedi domain (DNS, opcionális) <input name="panel_domain" placeholder="panel.example.com" value="<?= $v('panel_domain') ?>"></label>
        <label>Admin felhasználónév <input name="admin_username" value="<?= $v('admin_username', 'admin') ?>" required></label>
        <label>Admin email <input type="email" name="admin_email" value="<?= $v('admin_email') ?>" required></label>
        <label>Admin jelszó <input type="password" name="admin_password" required minlength="8"></label>

        <details style="margin:1rem 0">
            <summary style="cursor:pointer;color:var(--accent)">Node beállítások (alapértelmezett: ez a gép)</summary>
            <div style="margin-top:0.75rem">
                <label>Node FQDN <input name="node_fqdn" placeholder="<?= h($defaultNodeFqdn) ?>" value="<?= $v('node_fqdn', $defaultNodeFqdn) ?>"></label>
                <label>Node domain (opcionális) <input name="node_domain" value="<?= $v('node_domain') ?>"></label>
                <label>Node IP <input name="node_ip" placeholder="<?= h($detectedIp) ?>" value="<?= $v('node_ip', $detectedIp) ?>"></label>
                <label>Daemon port <input type="number" name="node_port" value="<?= $v('node_port', '8080') ?>" min="1" max="65535"></label>
                <label>Port tartomány (játékok) — kezdet <input type="number" name="port_range_start" value="<?= $v('port_range_start', '25565') ?>"></label>
                <label>Port tartomány — vég <input type="number" name="port_range_end" value="<?= $v('port_range_end', '25665') ?>"></label>
            </div>
        </details>

        <h2>Adatbázis</h2>
        <label>Driver
            <select name="db_driver" id="db_driver">
                <option value="sqlite" <?= ($form['db_driver'] ?? 'sqlite') === 'sqlite' ? 'selected' : '' ?>>SQLite (ajánlott — nincs külön DB szerver)</option>
                <option value="mysql" <?= ($form['db_driver'] ?? '') === 'mysql' ? 'selected' : '' ?>>MySQL / MariaDB</option>
            </select>
        </label>
        <div id="mysql-fields" style="display:none">
            <p class="warn" style="font-size:0.85rem">Docker Compose: host <code>mysql</code>, user/db/pass: <code>fluxpanel</code></p>
            <label>Host <input name="db_host" value="<?= $v('db_host', '127.0.0.1') ?>"></label>
            <label>Port <input name="db_port" value="<?= $v('db_port', '3306') ?>"></label>
            <label>DB név <input name="db_name" value="<?= $v('db_name', 'fluxpanel') ?>"></label>
            <label>Felhasználó <input name="db_user" value="<?= $v('db_user', 'fluxpanel') ?>"></label>
            <label>Jelszó <input type="password" name="db_pass" value="<?= $v('db_pass') ?>"></label>
        </div>
        <button type="submit" class="btn btn-primary">Telepítés indítása</button>
    </form>

    <?php elseif ($step === 4 && $success): ?>
    <h2>✅ Telepítés kész!</h2>
    <p>A következő fájlok létrejöttek:</p>
    <ul class="req-list">
        <li class="ok">config.php</li>
        <li class="ok">.env</li>
        <li class="ok">node/config.json</li>
    </ul>
    <p>Indítsd el a node daemont:</p>
    <pre class="code-block">php <?= h(FLUX_ROOT) ?>/node/fluxnode.php start</pre>
    <p>Vagy systemd szolgáltatásként (lásd tutorial.MD).</p>
    <a href="/" class="btn btn-primary">Panel megnyitása</a>
    <a href="/admin" class="btn btn-ghost">Admin felület</a>

    <?php else: ?>
    <div class="error-box">
        <strong>Ismeretlen állapot.</strong> Kérlek, <a href="?step=1">kezdd újra</a>.
        <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $e): ?><p><?= h($e) ?></p><?php endforeach; ?>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
<script>
const driver = document.getElementById('db_driver');
const mysqlFields = document.getElementById('mysql-fields');
function toggleMysql() {
    if (mysqlFields && driver) {
        mysqlFields.style.display = driver.value === 'mysql' ? 'block' : 'none';
    }
}
driver?.addEventListener('change', toggleMysql);
toggleMysql();
</script>
</body>
</html>
