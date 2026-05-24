<div class="install-body">
    <div class="install-card">
        <h1>Bejelentkezés</h1>
        <?php if (!empty($error)): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
        <form method="post">
            <label>Email <input type="email" name="email" required></label>
            <label>Jelszó <input type="password" name="password" required></label>
            <button type="submit" class="btn btn-primary" style="width:100%;margin-top:0.5rem">Belépés</button>
        </form>
        <p style="margin-top:1rem;text-align:center;color:#888"><a href="/register">Regisztráció</a></p>
    </div>
</div>
