<div class="server-header"><div><h1><?= htmlspecialchars($server['name']) ?></h1><div class="uptime">Beállítások</div></div></div>
<div class="card">
    <p><strong>UUID:</strong> <?= htmlspecialchars($server['uuid'] ?? '') ?></p>
    <p><strong>Memória:</strong> <?= (int)($server['memory_mb'] ?? 0) ?> MB</p>
    <p><strong>Lemez:</strong> <?= (int)($server['disk_mb'] ?? 0) ?> MB</p>
    <p><strong>Port:</strong> <?= (int)($server['port'] ?? 0) ?></p>
</div>
