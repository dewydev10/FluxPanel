<div class="server-header"><div><h1><?= htmlspecialchars($server['name']) ?></h1><div class="uptime">Software / Blueprint</div></div></div>
<div class="card">
    <p>Jelenlegi blueprint: <strong><?= htmlspecialchars($server['blueprint_name'] ?? '') ?></strong></p>
    <p style="color:#888;margin-top:0.5rem">A blueprint fájlok a node-on: <code>storage/blueprints/<?= htmlspecialchars($server['blueprint_uuid'] ?? '') ?></code></p>
    <p style="margin-top:1rem">A Discord Python bot minden fájlja szerkeszthető: <code>bot.py</code>, <code>requirements.txt</code>, <code>.env</code></p>
</div>
