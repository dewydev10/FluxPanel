<h1>Node-ok</h1>
<div class="card">
<table>
<thead><tr><th>Név</th><th>FQDN</th><th>IP</th><th>Port</th><th>Státusz</th></tr></thead>
<tbody>
<?php foreach ($nodes as $n): ?>
<tr>
<td><?= htmlspecialchars($n['name']) ?><?= (int)$n['is_default'] ? ' ★' : '' ?></td>
<td><?= htmlspecialchars($n['fqdn']) ?></td>
<td><?= htmlspecialchars($n['ip_address']) ?></td>
<td><?= (int)$n['daemon_port'] ?></td>
<td><?= htmlspecialchars($n['status']) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<div class="card">
<h2>Új node</h2>
<form method="post">
<label>Név <input name="name" value="node2"></label>
<label>FQDN <input name="fqdn" placeholder="node2.example.com"></label>
<label>IP <input name="ip_address" value="127.0.0.1"></label>
<label>Daemon port <input name="daemon_port" value="8081"></label>
<label>Token <input name="daemon_token" placeholder="Auto generálás ha üres"></label>
<button type="submit" class="btn btn-primary">Hozzáadás</button>
</form>
</div>
