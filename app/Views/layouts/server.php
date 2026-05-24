<?php
$server = $server ?? [];
$page = $page ?? 'home';
$base = '/servers/' . (int)$server['id'];
$nav = [
    'home' => ['/', 'Home'],
    'files' => ['/files', 'Files'],
    'databases' => ['/databases', 'Databases'],
    'backups' => ['/backups', 'Backups'],
    'networking' => ['/networking', 'Networking'],
    'users' => ['/users', 'Users'],
    'startup' => ['/startup', 'Startup'],
    'schedules' => ['/schedules', 'Schedules'],
    'settings' => ['/settings', 'Settings'],
    'activity' => ['/activity', 'Activity'],
    'software' => ['/software', 'Software'],
];
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($server['name'] ?? 'Szerver') ?> — FluxPanel</title>
    <link rel="stylesheet" href="/assets/css/flux.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body data-server-id="<?= (int)$server['id'] ?>">
<div class="app-layout">
    <aside class="sidebar">
        <div class="sidebar-logo">
            <span class="logo-icon">⚡</span>
            <span>FluxPanel</span>
        </div>
        <ul class="nav-list">
            <?php foreach ($nav as $key => [$path, $label]): ?>
            <li><a href="<?= $base . ($path === '/' ? '' : $path) ?>" class="<?= $page === $key ? 'active' : '' ?>"><?= $label ?></a></li>
            <?php endforeach; ?>
        </ul>
        <div class="server-widget">
            <small>SERVER</small>
            <strong><?= htmlspecialchars($server['name'] ?? '') ?></strong>
        </div>
    </aside>
    <main class="main-content">
        <?= $content ?>
    </main>
</div>
<script src="/assets/js/panel.js"></script>
</body>
</html>
