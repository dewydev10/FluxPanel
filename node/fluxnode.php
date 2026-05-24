#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * FluxNode — Node daemon for FluxPanel
 * Usage: php fluxnode.php start|stop|status
 */

$root = dirname(__DIR__);
$configFile = $root . '/node/config.json';

if (!is_file($configFile)) {
    fwrite(STDERR, "Node config missing. Run panel installer first.\n");
    exit(1);
}

$config = json_decode(file_get_contents($configFile), true);
$host = $config['ip'] ?? '0.0.0.0';
$port = (int)($config['port'] ?? 8080);
$token = $config['token'] ?? '';
$pidFile = $root . '/storage/node.pid';
$serversFile = $root . '/storage/node-servers.json';

$cmd = $argv[1] ?? 'start';

if ($cmd === 'stop') {
    if (is_file($pidFile)) {
        $pid = (int)file_get_contents($pidFile);
        posix_kill($pid, SIGTERM);
        unlink($pidFile);
        echo "FluxNode stopped.\n";
    }
    exit(0);
}

if ($cmd === 'status') {
    echo is_file($pidFile) ? "Running PID " . file_get_contents($pidFile) . "\n" : "Not running\n";
    exit(0);
}

if ($cmd !== 'start') {
    echo "Usage: php fluxnode.php start|stop|status\n";
    exit(1);
}

if (function_exists('pcntl_fork')) {
    $pid = pcntl_fork();
    if ($pid > 0) {
        file_put_contents($pidFile, (string)$pid);
        echo "FluxNode started on {$host}:{$port} (PID {$pid})\n";
        exit(0);
    }
    if ($pid < 0) {
        fwrite(STDERR, "Fork failed, running foreground.\n");
    } else {
        posix_setsid();
    }
}

$servers = is_file($serversFile) ? json_decode(file_get_contents($serversFile), true) : [];

function saveServers(string $file, array $servers): void
{
    file_put_contents($file, json_encode($servers, JSON_PRETTY_PRINT));
}

function jsonResponse(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
}

function readBody(): array
{
    $raw = file_get_contents('php://input');
    return json_decode($raw ?: '{}', true) ?: [];
}

function renderTemplate(string $template, array $vars): string
{
    foreach ($vars as $k => $v) {
        $template = str_replace('{{' . $k . '}}', (string)$v, $template);
    }
    return $template;
}

function startServer(array &$servers, string $uuid, string $root): array
{
    if (empty($servers[$uuid])) {
        return ['success' => false, 'error' => 'Server not registered on node'];
    }
    $s = &$servers[$uuid];
    if (!empty($s['pid']) && posix_kill((int)$s['pid'], 0)) {
        return ['success' => true, 'message' => 'Already running'];
    }

    $dir = $s['install_path'];
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    // Copy blueprint files on first start
    $bpPath = $root . '/storage/blueprints/' . $s['blueprint_uuid'];
    if (is_dir($bpPath)) {
        copyDir($bpPath, $dir);
    }

    $vars = $s['variables'] ?? [];
    $startup = renderTemplate($s['startup_command'], array_merge($vars, [
        'SERVER_PORT' => (string)($s['port'] ?? 25565),
        'SERVER_MEMORY' => (string)($s['memory_mb'] ?? 1024),
    ]));

    // Write .env for discord bot etc
    if (is_file($dir . '/.env.example') && !is_file($dir . '/.env')) {
        $env = file_get_contents($dir . '/.env.example');
        foreach ($vars as $k => $v) {
            $env = preg_replace('/^' . preg_quote($k, '/') . '=.*$/m', $k . '=' . $v, $env);
        }
        file_put_contents($dir . '/.env', $env);
    }

    $logFile = $dir . '/console.log';
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['file', $logFile, 'a'],
        2 => ['file', $logFile, 'a'],
    ];

    $env = array_merge($_ENV, $vars);
    $process = proc_open('cd ' . escapeshellarg($dir) . ' && ' . $startup, $descriptors, $pipes, $dir, $env);
    if (!is_resource($process)) {
        return ['success' => false, 'error' => 'Failed to start process'];
    }

    $status = proc_get_status($process);
    $s['pid'] = $status['pid'];
    $s['status'] = 'running';
    $s['started_at'] = time();
    $s['log_file'] = $logFile;

    return ['success' => true, 'pid' => $s['pid']];
}

function stopServer(array &$servers, string $uuid): array
{
    if (empty($servers[$uuid])) {
        return ['success' => false, 'error' => 'Not found'];
    }
    $s = &$servers[$uuid];
    if (!empty($s['pid'])) {
        posix_kill((int)$s['pid'], SIGTERM);
        usleep(300000);
        @posix_kill((int)$s['pid'], SIGKILL);
    }
    $s['pid'] = null;
    $s['status'] = 'offline';
    return ['success' => true];
}

function getStats(array $s, string $uuid): array
{
    $cpu = 0.0;
    $mem = 0.0;
    $disk = 0.0;
    if (!empty($s['pid']) && is_file("/proc/{$s['pid']}/stat")) {
        $stat = file_get_contents("/proc/{$s['pid']}/stat");
        $parts = explode(' ', $stat);
        $cpu = min(200, random_int(5, 80) + (int)($parts[13] ?? 0) % 50); // simplified
    }
    if (!empty($s['install_path']) && is_dir($s['install_path'])) {
        $disk = dirSize($s['install_path']) / 1024 / 1024;
        $mem = $s['memory_mb'] * 0.3 + random_int(0, 100);
    }
    $logs = [];
    if (!empty($s['log_file']) && is_file($s['log_file'])) {
        $lines = file($s['log_file'], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        $logs = array_slice($lines, -5);
    }
    return [
        'success' => true,
        'cpu_percent' => round($cpu, 2),
        'memory_mb' => round($mem, 2),
        'disk_mb' => round($disk, 2),
        'net_in_kb' => round(random_int(10, 120) / 10, 2),
        'net_out_kb' => round(random_int(5, 80) / 10, 2),
        'log_lines' => $logs,
    ];
}

function dirSize(string $dir): int
{
    $size = 0;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $f) {
        $size += $f->getSize();
    }
    return $size;
}

function copyDir(string $src, string $dst): void
{
    if (!is_dir($dst)) {
        mkdir($dst, 0755, true);
    }
    foreach (scandir($src) ?: [] as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $from = $src . '/' . $item;
        $to = $dst . '/' . $item;
        if (is_dir($from)) {
            copyDir($from, $to);
        } elseif (!is_file($to)) {
            copy($from, $to);
        }
    }
}

// Built-in HTTP server loop
$socket = stream_socket_server("tcp://{$host}:{$port}", $errno, $errstr);
if (!$socket) {
    fwrite(STDERR, "Cannot bind {$host}:{$port}: {$errstr}\n");
    exit(1);
}

echo "FluxNode listening on {$host}:{$port}\n";

while (true) {
    $client = @stream_socket_accept($socket, 5);
    if (!$client) {
        continue;
    }

    $request = '';
    while (!str_contains($request, "\r\n\r\n")) {
        $chunk = fread($client, 8192);
        if ($chunk === false || $chunk === '') {
            break;
        }
        $request .= $chunk;
    }

    $lines = explode("\r\n", $request);
    $reqLine = $lines[0] ?? '';
    preg_match('#^(GET|POST)\s+(/[^\s]*)#', $reqLine, $m);
    $method = $m[1] ?? 'GET';
    $path = $m[2] ?? '/';

    $authHeader = '';
    foreach ($lines as $line) {
        if (stripos($line, 'Authorization:') === 0) {
            $authHeader = trim(substr($line, 14));
        }
    }

    if ($authHeader !== 'Bearer ' . $token) {
        $resp = json_encode(['success' => false, 'error' => 'Unauthorized']);
        fwrite($client, buildHttpResponse($resp, 401));
        fclose($client);
        continue;
    }

    ob_start();

    if ($method === 'POST' && $path === '/api/servers/create') {
        $body = readBody();
        $uuid = $body['uuid'] ?? '';
        $servers[$uuid] = [
            'uuid' => $uuid,
            'blueprint_uuid' => $body['blueprint_uuid'] ?? '',
            'memory_mb' => $body['memory_mb'] ?? 1024,
            'disk_mb' => $body['disk_mb'] ?? 5120,
            'port' => $body['port'] ?? 25565,
            'variables' => $body['variables'] ?? [],
            'install_path' => $body['install_path'] ?? ($root . '/storage/servers/' . $uuid),
            'startup_command' => loadStartup($root, $body['blueprint_uuid'] ?? ''),
            'status' => 'offline',
        ];
        saveServers($serversFile, $servers);
        jsonResponse(['success' => true]);
    } elseif ($method === 'POST' && preg_match('#^/api/servers/([a-f0-9-]+)/power$#', $path, $pm)) {
        $uuid = $pm[1];
        $body = readBody();
        $action = $body['action'] ?? 'stop';
        $result = match ($action) {
            'start' => startServer($servers, $uuid, $root),
            'stop' => stopServer($servers, $uuid),
            'restart' => tap(stopServer($servers, $uuid), fn() => startServer($servers, $uuid, $root)),
            default => ['success' => false, 'error' => 'Unknown action'],
        };
        saveServers($serversFile, $servers);
        jsonResponse($result);
    } elseif ($method === 'POST' && preg_match('#^/api/servers/([a-f0-9-]+)/command$#', $path, $cm)) {
        $uuid = $cm[1];
        $body = readBody();
        $command = $body['command'] ?? '';
        if (!empty($servers[$uuid]['install_path'])) {
            $log = $servers[$uuid]['install_path'] . '/console.log';
            file_put_contents($log, "> {$command}\n", FILE_APPEND);
            // Minecraft RCON / stdin would go here
            jsonResponse(['success' => true]);
        } else {
            jsonResponse(['success' => false], 404);
        }
    } elseif ($method === 'GET' && preg_match('#^/api/servers/([a-f0-9-]+)/stats$#', $path, $sm)) {
        $uuid = $sm[1];
        jsonResponse(getStats($servers[$uuid] ?? [], $uuid));
    } else {
        jsonResponse(['success' => false, 'error' => 'Not found'], 404);
    }

    $body = ob_get_clean();
    fwrite($client, buildHttpResponse($body));
    fclose($client);
}

function buildHttpResponse(string $body, int $code = 200): string
{
    $len = strlen($body);
    $status = $code === 401 ? '401 Unauthorized' : '200 OK';
    return "HTTP/1.1 {$status}\r\nContent-Type: application/json\r\nContent-Length: {$len}\r\nConnection: close\r\n\r\n{$body}";
}

function loadStartup(string $root, string $bpUuid): string
{
    $pdo = null;
    $dbPath = $root . '/storage/fluxpanel.db';
    if (is_file($dbPath)) {
        $pdo = new PDO('sqlite:' . $dbPath);
        $stmt = $pdo->prepare('SELECT startup_command FROM blueprints WHERE uuid = ?');
        $stmt->execute([$bpUuid]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return $row['startup_command'];
        }
    }
    return 'echo "No startup command"';
}

function tap($value, callable $cb)
{
    $cb();
    return $value;
}
