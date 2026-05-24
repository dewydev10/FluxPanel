<div style="max-width:1100px;margin:0 auto;padding:2rem">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem">
        <h1>Szervereim</h1>
        <div style="display:flex;gap:0.5rem">
            <?php if (\Flux\Core\Auth::isAdmin()): ?><a href="/admin" class="btn btn-ghost">Admin</a><?php endif; ?>
            <a href="/servers/create" class="btn btn-primary">+ Új szerver</a>
            <a href="/logout" class="btn btn-ghost">Kilépés</a>
        </div>
    </div>
    <?php if (empty($servers)): ?>
    <div class="card"><p>Még nincs szervered. Hozz létre egyet blueprint alapján!</p></div>
    <?php else: ?>
    <div class="card">
        <table>
            <thead><tr><th>Név</th><th>Blueprint</th><th>Node</th><th>Státusz</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($servers as $s): ?>
            <tr>
                <td><?= htmlspecialchars($s['name']) ?></td>
                <td><?= htmlspecialchars($s['blueprint_name']) ?></td>
                <td><?= htmlspecialchars($s['fqdn']) ?>:<?= (int)$s['port'] ?></td>
                <td><span class="badge <?= (int)$s['suspended'] ? 'suspended' : $s['status'] ?>"><?= (int)$s['suspended'] ? 'Felfüggesztve' : $s['status'] ?></span></td>
                <td><a href="/servers/<?= (int)$s['id'] ?>">Kezelés →</a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
