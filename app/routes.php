<?php

declare(strict_types=1);

use Flux\Core\Auth;
use Flux\Core\Database;
use Flux\Core\Router;
use Flux\Core\View;
use Flux\Services\BlueprintLoader;
use Flux\Services\Mail;
use Flux\Services\NodeClient;
use Flux\Services\ServerManager;
use Flux\Services\Settings;

return function (Router $router): void {
    $router->get('/', function () {
        if (Auth::check()) {
            header('Location: /dashboard');
            exit;
        }
        View::render('home', ['title' => 'FluxPanel']);
    });

    $router->get('/login', function () {
        View::render('auth/login', ['title' => 'Bejelentkezés']);
    });

    $router->post('/login', function () {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            View::render('auth/login', ['title' => 'Bejelentkezés', 'error' => 'Hibás email vagy jelszó']);
            return;
        }
        if ((int)$user['suspended']) {
            View::render('auth/login', ['title' => 'Bejelentkezés', 'error' => 'A fiókod fel van függesztve.']);
            return;
        }
        if (!(int)$user['email_verified'] && Settings::get('require_email_verify', '1') === '1') {
            View::render('auth/login', ['title' => 'Bejelentkezés', 'error' => 'Erősítsd meg az email címedet.']);
            return;
        }
        Auth::login($user);
        header('Location: /dashboard');
    });

    $router->get('/register', function () {
        if (Settings::get('allow_registration', '1') !== '1') {
            View::render('errors/403', ['title' => 'Regisztráció lezárva']);
            return;
        }
        View::render('auth/register', ['title' => 'Regisztráció']);
    });

    $router->post('/register', function () {
        if (Settings::get('allow_registration', '1') !== '1') {
            View::render('errors/403', ['title' => 'Regisztráció lezárva']);
            return;
        }
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        if (strlen($username) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            View::render('auth/register', ['title' => 'Regisztráció', 'error' => 'Érvénytelen adatok (min. 8 karakter jelszó).']);
            return;
        }
        $token = bin2hex(random_bytes(16));
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            Database::pdo()->prepare('INSERT INTO users (username, email, password_hash, verify_token, email_verified) VALUES (?, ?, ?, ?, ?)')
                ->execute([$username, $email, $hash, $token, Settings::get('require_email_verify', '1') === '1' ? 0 : 1]);
        } catch (\PDOException $e) {
            View::render('auth/register', ['title' => 'Regisztráció', 'error' => 'Email vagy felhasználónév már foglalt.']);
            return;
        }
        $verifyUrl = (Settings::get('app_url') ?: '') . '/verify?token=' . $token;
        Mail::send($email, 'Email megerősítés', Mail::template('Üdv a FluxPanelben!', "<p>Kattints a linkre: <a href=\"{$verifyUrl}\">Email megerősítése</a></p>"));
        View::render('auth/register_success', ['title' => 'Regisztráció sikeres']);
    });

    $router->get('/verify', function () {
        $token = $_GET['token'] ?? '';
        $stmt = Database::pdo()->prepare('UPDATE users SET email_verified = 1, verify_token = NULL WHERE verify_token = ?');
        $stmt->execute([$token]);
        View::render('auth/verify_done', ['title' => 'Email megerősítve']);
    });

    $router->get('/logout', function () {
        Auth::logout();
        header('Location: /');
    });

    $router->get('/dashboard', function () {
        Auth::requireLogin();
        $uid = Auth::user()['id'];
        $stmt = Database::pdo()->prepare('SELECT s.*, n.fqdn, b.name AS blueprint_name FROM servers s JOIN nodes n ON n.id = s.node_id JOIN blueprints b ON b.id = s.blueprint_id WHERE s.user_id = ? ORDER BY s.name');
        $stmt->execute([$uid]);
        View::render('dashboard', ['title' => 'Szervereim', 'servers' => $stmt->fetchAll()]);
    });

    $router->get('/servers/create', function () {
        Auth::requireLogin();
        $blueprints = Database::pdo()->query('SELECT * FROM blueprints ORDER BY name')->fetchAll();
        $nodes = Database::pdo()->query('SELECT * FROM nodes ORDER BY name')->fetchAll();
        View::render('servers/create', ['title' => 'Új szerver', 'blueprints' => $blueprints, 'nodes' => $nodes]);
    });

    $router->post('/servers/create', function () {
        Auth::requireLogin();
        $user = Auth::user();
        $name = trim($_POST['name'] ?? '');
        $blueprintId = (int)($_POST['blueprint_id'] ?? 0);
        $nodeId = (int)($_POST['node_id'] ?? 0);
        $memory = (int)($_POST['memory_mb'] ?? 1024);
        $disk = (int)($_POST['disk_mb'] ?? 5120);

        $bp = Database::pdo()->prepare('SELECT * FROM blueprints WHERE id = ?');
        $bp->execute([$blueprintId]);
        $blueprint = $bp->fetch();
        if (!$blueprint || !$name) {
            header('Location: /servers/create?error=1');
            exit;
        }

        $uuid = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x', random_int(0, 0xffff), random_int(0, 0xffff), random_int(0, 0xffff), random_int(0, 0x0fff) | 0x4000, random_int(0, 0x3fff) | 0x8000, random_int(0, 0xffff), random_int(0, 0xffff), random_int(0, 0xffff));
        $vars = json_decode($blueprint['variables'] ?? '[]', true) ?: [];
        $varValues = [];
        foreach ($vars as $v) {
            $key = $v['env'] ?? $v['name'] ?? '';
            if ($key) {
                $varValues[$key] = $_POST['var_' . $key] ?? ($v['default'] ?? '');
            }
        }

        // Allocate port
        $portStmt = Database::pdo()->prepare('SELECT port FROM allocations WHERE node_id = ? AND server_id IS NULL ORDER BY port LIMIT 1');
        $portStmt->execute([$nodeId]);
        $alloc = $portStmt->fetch();
        $port = $alloc ? (int)$alloc['port'] : (25565 + random_int(100, 9999));

        $installPath = FLUX_STORAGE . '/servers/' . $uuid;
        mkdir($installPath, 0755, true);

        Database::pdo()->prepare('INSERT INTO servers (uuid, user_id, node_id, blueprint_id, name, memory_mb, disk_mb, port, variables, install_path) VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute([$uuid, $user['id'], $nodeId, $blueprintId, $name, $memory, $disk, $port, json_encode($varValues), $installPath]);

        $serverId = (int)Database::pdo()->lastInsertId();
        Database::pdo()->prepare('UPDATE allocations SET server_id = ? WHERE node_id = ? AND port = ? AND server_id IS NULL')
            ->execute([$serverId, $nodeId, $port]);

        NodeClient::request($nodeId, 'servers/create', 'POST', [
            'uuid' => $uuid,
            'blueprint_uuid' => $blueprint['uuid'],
            'memory_mb' => $memory,
            'disk_mb' => $disk,
            'port' => $port,
            'variables' => $varValues,
            'install_path' => $installPath,
        ]);

        ServerManager::logActivity((int)$user['id'], $serverId, 'server_created', $name);
        header('Location: /servers/' . $serverId);
    });

    $router->get('/servers/{id}', function () {
        Auth::requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        if (preg_match('#/servers/(\d+)#', $_SERVER['REQUEST_URI'] ?? '', $m)) {
            $id = (int)$m[1];
        }
        $server = ServerManager::find($id, Auth::user()['id']);
        if (!$server) {
            View::render('errors/404', ['title' => 'Szerver nem található']);
            return;
        }
        $logs = Database::pdo()->prepare('SELECT line, created_at FROM server_logs WHERE server_id = ? ORDER BY id DESC LIMIT 100');
        $logs->execute([$id]);
        $logLines = array_reverse($logs->fetchAll());
        View::render('servers/console', [
            'title' => $server['name'],
            'server' => $server,
            'uptime' => ServerManager::uptime($server),
            'logs' => $logLines,
            'page' => 'home',
        ], 'server');
    });

    // Server sub-pages with same layout
    foreach (['files', 'databases', 'backups', 'networking', 'users', 'startup', 'schedules', 'settings', 'activity', 'software'] as $page) {
        $router->get('/servers/{id}/' . $page, function () use ($page) {
            Auth::requireLogin();
            preg_match('#/servers/(\d+)#', $_SERVER['REQUEST_URI'] ?? '', $m);
            $id = (int)($m[1] ?? 0);
            $server = ServerManager::find($id, Auth::user()['id']);
            if (!$server) {
                View::render('errors/404', ['title' => 'Nem található']);
                return;
            }
            View::render('servers/' . $page, [
                'title' => $server['name'],
                'server' => $server,
                'uptime' => ServerManager::uptime($server),
                'page' => $page,
            ], 'server');
        });
    }

    $router->post('/api/servers/{id}/power', function () {
        Auth::requireLogin();
        preg_match('#/api/servers/(\d+)/power#', $_SERVER['REQUEST_URI'] ?? '', $m);
        $id = (int)($m[1] ?? 0);
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $action = $input['action'] ?? 'stop';
        View::json(ServerManager::power($id, $action, Auth::user()['id']));
    });

    $router->post('/api/servers/{id}/command', function () {
        Auth::requireLogin();
        preg_match('#/api/servers/(\d+)/command#', $_SERVER['REQUEST_URI'] ?? '', $m);
        $id = (int)($m[1] ?? 0);
        $server = ServerManager::find($id, Auth::user()['id']);
        if (!$server) {
            View::json(['success' => false], 404);
            return;
        }
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $cmd = trim($input['command'] ?? '');
        if ($cmd === '') {
            View::json(['success' => false]);
            return;
        }
        $result = NodeClient::request((int)$server['node_id'], 'servers/' . $server['uuid'] . '/command', 'POST', ['command' => $cmd]);
        ServerManager::appendLog($id, '> ' . $cmd);
        View::json($result);
    });

    $router->get('/api/servers/{id}/stats', function () {
        Auth::requireLogin();
        preg_match('#/api/servers/(\d+)/stats#', $_SERVER['REQUEST_URI'] ?? '', $m);
        $id = (int)($m[1] ?? 0);
        $server = ServerManager::find($id, Auth::user()['id']);
        if (!$server) {
            View::json(['success' => false], 404);
            return;
        }
        $stats = NodeClient::request((int)$server['node_id'], 'servers/' . $server['uuid'] . '/stats');
        View::json($stats);
    });

    $router->get('/api/servers/{id}/logs', function () {
        Auth::requireLogin();
        preg_match('#/api/servers/(\d+)/logs#', $_SERVER['REQUEST_URI'] ?? '', $m);
        $id = (int)($m[1] ?? 0);
        $stmt = Database::pdo()->prepare('SELECT line FROM server_logs WHERE server_id = ? ORDER BY id DESC LIMIT 50');
        $stmt->execute([$id]);
        View::json(['lines' => array_reverse(array_column($stmt->fetchAll(), 'line'))]);
    });

    // Admin routes
    $router->get('/admin', function () {
        Auth::requireAdmin();
        $users = Database::pdo()->query('SELECT id, username, email, role, suspended, created_at FROM users ORDER BY id DESC LIMIT 50')->fetchAll();
        $nodes = Database::pdo()->query('SELECT * FROM nodes')->fetchAll();
        $stmt = Database::pdo()->query('SELECT COUNT(*) AS c FROM servers');
        $serverCount = $stmt->fetch()['c'];
        $maint = Database::pdo()->query('SELECT * FROM maintenance WHERE id = 1')->fetch();
        View::render('admin/index', ['title' => 'Admin', 'users' => $users, 'nodes' => $nodes, 'serverCount' => $serverCount, 'maintenance' => $maint], 'admin');
    });

    $router->post('/admin/maintenance', function () {
        Auth::requireAdmin();
        $enabled = isset($_POST['enabled']) ? 1 : 0;
        $message = trim($_POST['message'] ?? '');
        $ips = trim($_POST['allowed_ips'] ?? '');
        Database::pdo()->prepare('UPDATE maintenance SET enabled = ?, message = ?, allowed_ips = ?, updated_at = datetime("now") WHERE id = 1')
            ->execute([$enabled, $message, $ips]);
        header('Location: /admin?saved=1');
    });

    $router->post('/admin/users/suspend', function () {
        Auth::requireAdmin();
        $uid = (int)($_POST['user_id'] ?? 0);
        $suspend = (int)($_POST['suspend'] ?? 1);
        Database::pdo()->prepare('UPDATE users SET suspended = ? WHERE id = ?')->execute([$suspend, $uid]);
        header('Location: /admin');
    });

    $router->post('/admin/servers/suspend', function () {
        Auth::requireAdmin();
        $sid = (int)($_POST['server_id'] ?? 0);
        $suspend = (int)($_POST['suspend'] ?? 1);
        $reason = trim($_POST['reason'] ?? 'Admin felfüggesztés');
        Database::pdo()->prepare('UPDATE servers SET suspended = ?, suspend_reason = ? WHERE id = ?')->execute([$suspend, $reason, $sid]);
        if ($suspend) {
            $s = ServerManager::find($sid);
            if ($s) {
                NodeClient::request((int)$s['node_id'], 'servers/' . $s['uuid'] . '/power', 'POST', ['action' => 'stop']);
            }
        }
        header('Location: /admin');
    });

    $router->get('/admin/settings', function () {
        Auth::requireAdmin();
        View::render('admin/settings', [
            'title' => 'Beállítások',
            'settings' => [
                'app_name' => Settings::get('app_name', 'FluxPanel'),
                'app_url' => Settings::get('app_url', ''),
                'panel_domain' => Settings::get('panel_domain', ''),
                'mail_from' => Settings::get('mail_from', ''),
                'smtp_host' => Settings::get('smtp_host', ''),
                'smtp_port' => Settings::get('smtp_port', '587'),
                'smtp_user' => Settings::get('smtp_user', ''),
                'allow_registration' => Settings::get('allow_registration', '1'),
            ],
        ], 'admin');
    });

    $router->post('/admin/settings', function () {
        Auth::requireAdmin();
        foreach ($_POST as $key => $value) {
            if (str_starts_with($key, 'setting_')) {
                Settings::set(substr($key, 8), trim((string)$value));
            }
        }
        header('Location: /admin/settings?saved=1');
    });

    $router->get('/admin/blueprints', function () {
        Auth::requireAdmin();
        $blueprints = Database::pdo()->query('SELECT * FROM blueprints ORDER BY name')->fetchAll();
        View::render('admin/blueprints', ['title' => 'Blueprintek', 'blueprints' => $blueprints], 'admin');
    });

    $router->post('/admin/blueprints/import', function () {
        Auth::requireAdmin();
        $count = BlueprintLoader::importDirectory(FLUX_BLUEPRINTS);
        header('Location: /admin/blueprints?imported=' . $count);
    });

    $router->get('/admin/nodes', function () {
        Auth::requireAdmin();
        $nodes = Database::pdo()->query('SELECT * FROM nodes')->fetchAll();
        View::render('admin/nodes', ['title' => 'Node-ok', 'nodes' => $nodes], 'admin');
    });

    $router->post('/admin/nodes', function () {
        Auth::requireAdmin();
        Database::pdo()->prepare('INSERT INTO nodes (name, fqdn, ip_address, daemon_port, daemon_token, memory_mb, disk_mb, is_default) VALUES (?,?,?,?,?,?,?,?)')
            ->execute([
                $_POST['name'] ?? 'node2',
                $_POST['fqdn'] ?? 'localhost',
                $_POST['ip_address'] ?? '127.0.0.1',
                (int)($_POST['daemon_port'] ?? 8080),
                $_POST['daemon_token'] ?? bin2hex(random_bytes(32)),
                (int)($_POST['memory_mb'] ?? 8192),
                (int)($_POST['disk_mb'] ?? 102400),
                0,
            ]);
        header('Location: /admin/nodes');
    });

    $router->get('/admin/dns', function () {
        Auth::requireAdmin();
        View::render('admin/dns', ['title' => 'DNS konfiguráció', 'panel_domain' => Settings::get('panel_domain', '')], 'admin');
    });
};
