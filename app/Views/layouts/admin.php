<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title ?? 'Admin') ?> — FluxPanel</title>
    <link rel="stylesheet" href="/assets/css/flux.css">
</head>
<body>
<nav class="admin-topbar">
    <a href="/admin" class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/admin') && !str_contains($_SERVER['REQUEST_URI'], '/admin/') ? 'active' : '' ?>">Áttekintés</a>
    <a href="/admin/settings">Beállítások</a>
    <a href="/admin/blueprints">Blueprintek</a>
    <a href="/admin/nodes">Node-ok</a>
    <a href="/admin/dns">DNS</a>
    <a href="/dashboard">← Panel</a>
</nav>
<div class="admin-body">
    <?= $content ?>
</div>
</body>
</html>
