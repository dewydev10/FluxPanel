<h1>Panel beállítások</h1>
<form method="post" class="card" style="margin-top:1rem">
    <?php foreach ($settings as $k => $v): ?>
    <label><?= htmlspecialchars($k) ?> <input name="setting_<?= htmlspecialchars($k) ?>" value="<?= htmlspecialchars($v) ?>"></label>
    <?php endforeach; ?>
    <h3 style="margin:1rem 0 0.5rem">SMTP (email)</h3>
    <label>smtp_host <input name="setting_smtp_host" value="<?= htmlspecialchars(\Flux\Services\Settings::get('smtp_host','')) ?>"></label>
    <label>smtp_port <input name="setting_smtp_port" value="<?= htmlspecialchars(\Flux\Services\Settings::get('smtp_port','587')) ?>"></label>
    <label>smtp_user <input name="setting_smtp_user" value="<?= htmlspecialchars(\Flux\Services\Settings::get('smtp_user','')) ?>"></label>
    <label>smtp_pass <input type="password" name="setting_smtp_pass" value="<?= htmlspecialchars(\Flux\Services\Settings::get('smtp_pass','')) ?>"></label>
    <button type="submit" class="btn btn-primary">Mentés</button>
</form>
