<div class="server-header"><div><h1><?= htmlspecialchars($server['name']) ?></h1><div class="uptime">Activity</div></div></div>
<div class="card">
<?php
$stmt = \Flux\Core\Database::pdo()->prepare('SELECT action, details, created_at FROM activity_log WHERE server_id = ? ORDER BY id DESC LIMIT 30');
$stmt->execute([(int)$server['id']]);
$rows = $stmt->fetchAll();
?>
<table><thead><tr><th>Idő</th><th>Művelet</th><th>Részlet</th></tr></thead>
<tbody><?php foreach ($rows as $r): ?><tr><td><?= htmlspecialchars($r['created_at']) ?></td><td><?= htmlspecialchars($r['action']) ?></td><td><?= htmlspecialchars($r['details'] ?? '') ?></td></tr><?php endforeach; ?></tbody>
</table>
</div>
