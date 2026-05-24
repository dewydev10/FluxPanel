<h1>DNS konfiguráció</h1>
<div class="card">
<h2>Gyors DNS beállítás</h2>
<p>A panel és a node-ok eléréséhez állíts be DNS rekordokat:</p>
<pre class="code-block">; Panel (A rekord)
panel    IN  A    YOUR_SERVER_IP

; Node1 (játékszerverek)
node1    IN  A    YOUR_SERVER_IP

; Vagy wildcard
*.node1  IN  A    YOUR_SERVER_IP</pre>
<p>Jelenlegi panel domain beállítás: <strong><?= htmlspecialchars($panel_domain ?: 'nincs beállítva') ?></strong></p>
<p>Apache/Nginx virtual host példa a tutorial.MD-ben.</p>
<form method="post" action="/admin/settings" style="margin-top:1rem">
    <label>panel_domain <input name="setting_panel_domain" value="<?= htmlspecialchars($panel_domain) ?>"></label>
    <label>app_url <input name="setting_app_url" value="<?= htmlspecialchars(\Flux\Services\Settings::get('app_url','')) ?>"></label>
    <button type="submit" class="btn btn-primary">Mentés</button>
</form>
</div>
