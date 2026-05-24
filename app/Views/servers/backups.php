<div class="server-header"><div><h1><?= htmlspecialchars($server['name']) ?></h1><div class="uptime">Backups</div></div></div>
<div class="card"><p>Biztonsági mentések: <code>storage/servers/<?= htmlspecialchars($server['uuid'] ?? '') ?>/backups/</code></p></div>
