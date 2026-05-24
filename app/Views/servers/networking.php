<div class="server-header"><div><h1><?= htmlspecialchars($server['name']) ?></h1><div class="uptime">Networking</div></div></div>
<div class="card">
    <p><strong>Kiosztott cím:</strong> <?= htmlspecialchars(($server['fqdn'] ?? '') . ':' . (int)($server['port'] ?? 0)) ?></p>
    <p style="color:#888;margin-top:0.5rem">DNS: állíts be A rekordot a node FQDN-re. Admin → DNS konfiguráció.</p>
</div>
