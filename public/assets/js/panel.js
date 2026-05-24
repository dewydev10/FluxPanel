(function () {
  const serverId = document.body.dataset.serverId;
  if (!serverId) return;

  const consoleEl = document.getElementById('console-output');
  const cmdInput = document.getElementById('console-command');
  const cpuEl = document.getElementById('stat-cpu');
  const ramEl = document.getElementById('stat-ram');
  const diskEl = document.getElementById('stat-disk');
  const netIn = document.getElementById('net-in');
  const netOut = document.getElementById('net-out');

  let cpuChart, ramChart;
  const cpuData = [], ramData = [];
  const maxPoints = 40;

  function initCharts() {
    const opts = {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        x: { display: false },
        y: { grid: { color: '#2a2a2a' }, ticks: { color: '#666', font: { size: 10 } } },
      },
      elements: { line: { tension: 0.3, borderWidth: 2 }, point: { radius: 0 } },
    };
    const cpuCtx = document.getElementById('cpu-chart');
    const ramCtx = document.getElementById('ram-chart');
    if (!cpuCtx || typeof Chart === 'undefined') return;
    cpuChart = new Chart(cpuCtx, {
      type: 'line',
      data: { labels: [], datasets: [{ data: [], borderColor: '#e63946', fill: false }] },
      options: opts,
    });
    ramChart = new Chart(ramCtx, {
      type: 'line',
      data: { labels: [], datasets: [{ data: [], borderColor: '#4dabf7', fill: false }] },
      options: opts,
    });
  }

  function appendLine(text) {
    if (!consoleEl) return;
    const div = document.createElement('div');
    div.className = 'line';
    div.textContent = text;
    consoleEl.appendChild(div);
    consoleEl.scrollTop = consoleEl.scrollHeight;
  }

  async function fetchLogs() {
    try {
      const r = await fetch('/api/servers/' + serverId + '/logs');
      const d = await r.json();
      if (d.lines && consoleEl && consoleEl.childElementCount < 5) {
        d.lines.forEach(appendLine);
      }
    } catch (e) {}
  }

  async function fetchStats() {
    try {
      const r = await fetch('/api/servers/' + serverId + '/stats');
      const d = await r.json();
      if (!d.success) return;
      if (cpuEl) cpuEl.textContent = (d.cpu_percent ?? 0).toFixed(2) + '%';
      if (ramEl) ramEl.textContent = formatBytes((d.memory_mb ?? 0) * 1024 * 1024);
      if (diskEl) diskEl.textContent = formatBytes((d.disk_mb ?? 0) * 1024 * 1024);
      if (netIn) netIn.textContent = (d.net_in_kb ?? 0).toFixed(2) + ' KB/s';
      if (netOut) netOut.textContent = (d.net_out_kb ?? 0).toFixed(2) + ' KB/s';
      if (d.log_lines) d.log_lines.forEach(appendLine);
      pushChart(cpuChart, cpuData, d.cpu_percent ?? 0);
      pushChart(ramChart, ramData, d.memory_mb ?? 0);
    } catch (e) {}
  }

  function pushChart(chart, arr, val) {
    if (!chart) return;
    arr.push(val);
    if (arr.length > maxPoints) arr.shift();
    chart.data.labels = arr.map((_, i) => i);
    chart.data.datasets[0].data = [...arr];
    chart.update('none');
  }

  function formatBytes(b) {
    if (b < 1024) return b + ' B';
    if (b < 1048576) return (b / 1024).toFixed(2) + ' KiB';
    if (b < 1073741824) return (b / 1048576).toFixed(2) + ' MiB';
    return (b / 1073741824).toFixed(2) + ' GiB';
  }

  document.querySelectorAll('[data-power]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const action = btn.dataset.power;
      btn.disabled = true;
      const r = await fetch('/api/servers/' + serverId + '/power', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action }),
      });
      const d = await r.json();
      if (!d.success) alert(d.error || 'Hiba');
      else location.reload();
    });
  });

  if (cmdInput) {
    cmdInput.addEventListener('keydown', async (e) => {
      if (e.key !== 'Enter') return;
      const cmd = cmdInput.value.trim();
      if (!cmd) return;
      cmdInput.value = '';
      appendLine('> ' + cmd);
      await fetch('/api/servers/' + serverId + '/command', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ command: cmd }),
      });
    });
  }

  initCharts();
  fetchLogs();
  setInterval(fetchStats, 3000);
  setInterval(fetchLogs, 5000);
})();
