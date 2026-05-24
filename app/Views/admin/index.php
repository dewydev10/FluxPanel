<h1>Admin áttekintés</h1>
<?php if (!empty($_GET['saved'])): ?><p style="color:var(--success)">Mentve.</p><?php endif; ?>

<div class="stats-row" style="margin:1.5rem 0">
    <div class="stat-card"><label>Szerverek</label><div class="value"><?= (int)$serverCount ?></div></div>
    <div class="stat-card"><label>Node-ok</label><div class="value"><?= count($nodes) ?></div></div>
</div>

<div class="card">
    <h2>Karbantartás mód</h2>
    <form method="post" action="/admin/maintenance">
        <label><input type="checkbox" name="enabled" <?= (int)($maintenance['enabled'] ?? 0) ? 'checked' : '' ?>> Karbantartás bekapcsolva (mindenki csak ezt az oldalt látja)</label>
        <label>Üzenet <textarea name="message" rows="3"><?= htmlspecialchars($maintenance['message'] ?? '') ?></textarea></label>
        <label>Engedélyezett IP-k (vesszővel) <input name="allowed_ips" value="<?= htmlspecialchars($maintenance['allowed_ips'] ?? '') ?>"></label>
        <button type="submit" class="btn btn-primary">Mentés</button>
    </form>
</div>

<div class="card">
    <h2>Felhasználók</h2>
    <table>
        <thead><tr><th>ID</th><th>Név</th><th>Email</th><th>Szerep</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
            <td><?= (int)$u['id'] ?></td>
            <td><?= htmlspecialchars($u['username']) ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><?= htmlspecialchars($u['role']) ?></td>
            <td>
                <form method="post" action="/admin/users/suspend" style="display:inline">
                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                    <input type="hidden" name="suspend" value="<?= (int)$u['suspended'] ? 0 : 1 ?>">
                    <button class="btn btn-ghost"><?= (int)$u['suspended'] ? 'Feloldás' : 'Felfüggesztés' ?></button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
