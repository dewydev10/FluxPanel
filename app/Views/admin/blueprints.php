<h1>Blueprintek</h1>
<form method="post" action="/admin/blueprints/import" style="margin:1rem 0">
    <button class="btn btn-primary">Blueprintek importálása /blueprints mappából</button>
</form>
<?php if (!empty($_GET['imported'])): ?><p style="color:var(--success)"><?= (int)$_GET['imported'] ?> blueprint importálva.</p><?php endif; ?>
<div class="card">
<table>
<thead><tr><th>Név</th><th>UUID</th><th>Beépített</th></tr></thead>
<tbody>
<?php foreach ($blueprints as $bp): ?>
<tr><td><?= htmlspecialchars($bp['name']) ?></td><td><code><?= htmlspecialchars($bp['uuid']) ?></code></td><td><?= (int)$bp['is_builtin'] ? 'Igen' : 'Nem' ?></td></tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
