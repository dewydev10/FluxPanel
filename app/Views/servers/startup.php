<?php $vars = $server['variables'] ?? []; ?>
<div class="server-header"><div><h1><?= htmlspecialchars($server['name']) ?></h1><div class="uptime">Startup változók</div></div></div>
<div class="card">
    <form method="post" action="/servers/<?= (int)$server['id'] ?>/startup">
        <?php foreach ($vars as $key => $val): ?>
        <label><?= htmlspecialchars($key) ?> <input name="var_<?= htmlspecialchars($key) ?>" value="<?= htmlspecialchars((string)$val) ?>"></label>
        <?php endforeach; ?>
        <?php if (empty($vars)): ?><p>Nincs blueprint változó. Válaszd a Software fület a blueprint szerkesztéséhez.</p><?php endif; ?>
        <p style="color:#888;font-size:0.85rem;margin-top:1rem">A változók mentése után indítsd újra a szervert.</p>
    </form>
</div>
