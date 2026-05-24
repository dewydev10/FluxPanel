<?php
$address = ($server['fqdn'] ?? $server['node_ip']) . ':' . (int)$server['port'];
$isRunning = ($server['status'] ?? '') === 'running';
?>
<div class="server-header">
    <div>
        <h1><?= htmlspecialchars($server['name']) ?></h1>
        <div class="uptime">Uptime: <?= htmlspecialchars($uptime ?? '0h 0m 0s') ?></div>
    </div>
    <div class="power-buttons">
        <button class="btn" data-power="start" <?= $isRunning ? 'disabled' : '' ?>>Start</button>
        <button class="btn" data-power="restart">Restart</button>
        <button class="btn btn-danger" data-power="stop" <?= !$isRunning ? 'disabled' : '' ?>>Stop</button>
    </div>
</div>

<?php if ((int)($server['suspended'] ?? 0)): ?>
<div class="card" style="border-color:var(--accent)"><p>⚠ Szerver felfüggesztve: <?= htmlspecialchars($server['suspend_reason'] ?? '') ?></p></div>
<?php endif; ?>

<div class="stats-row">
    <div class="stat-card"><label>IP Address</label><div class="value"><?= htmlspecialchars($address) ?></div></div>
    <div class="stat-card"><label>CPU</label><div class="value" id="stat-cpu">0%</div></div>
    <div class="stat-card"><label>RAM</label><div class="value" id="stat-ram">0 MiB</div></div>
    <div class="stat-card"><label>Storage</label><div class="value" id="stat-disk">0 MiB</div></div>
</div>

<div class="console-wrap">
    <div class="console-output" id="console-output">
        <?php foreach ($logs ?? [] as $log): ?>
        <div class="line"><?= htmlspecialchars($log['line']) ?></div>
        <?php endforeach; ?>
    </div>
    <div class="console-input">
        <input type="text" id="console-command" placeholder="Enter a command..." autocomplete="off">
    </div>
</div>

<div class="charts-row">
    <div class="chart-card">
        <h3>CPU Usage</h3>
        <canvas id="cpu-chart" class="chart-canvas"></canvas>
    </div>
    <div class="chart-card">
        <h3>RAM Usage</h3>
        <canvas id="ram-chart" class="chart-canvas"></canvas>
    </div>
    <div class="chart-card net-stats">
        <h3>Network Activity</h3>
        <div class="net-item"><span class="icon">↓</span><span class="val" id="net-in">0 KB/s</span></div>
        <div class="net-item"><span class="icon">↑</span><span class="val" id="net-out">0 KB/s</span></div>
    </div>
</div>
