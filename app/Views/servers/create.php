<div style="max-width:640px;margin:2rem auto">
    <h1>Új szerver</h1>
    <form method="post" class="card" style="margin-top:1rem">
        <label>Szerver neve <input name="name" required></label>
        <label>Blueprint
            <select name="blueprint_id" id="blueprint_select" required>
                <?php foreach ($blueprints as $bp): ?>
                <option value="<?= (int)$bp['id'] ?>" data-vars='<?= htmlspecialchars($bp['variables'] ?? '[]') ?>'><?= htmlspecialchars($bp['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Node
            <select name="node_id" required>
                <?php foreach ($nodes as $n): ?>
                <option value="<?= (int)$n['id'] ?>"><?= htmlspecialchars($n['name']) ?> (<?= htmlspecialchars($n['fqdn']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>RAM (MB) <input type="number" name="memory_mb" value="1024" min="256"></label>
        <label>Tárhely (MB) <input type="number" name="disk_mb" value="5120" min="512"></label>
        <div id="var-fields"></div>
        <button type="submit" class="btn btn-primary">Szerver létrehozása</button>
    </form>
</div>
<script>
(function(){
    const sel = document.getElementById('blueprint_select');
    const container = document.getElementById('var-fields');
    function render(){
        const opt = sel.options[sel.selectedIndex];
        let vars = [];
        try { vars = JSON.parse(opt.dataset.vars || '[]'); } catch(e){}
        container.innerHTML = '';
        vars.forEach(v => {
            const key = v.env || v.name;
            if (!key) return;
            const label = document.createElement('label');
            label.innerHTML = (v.label || key) + ' <input name="var_' + key + '" value="' + (v.default||'') + '">';
            container.appendChild(label);
        });
    }
    sel.addEventListener('change', render);
    render();
})();
</script>
