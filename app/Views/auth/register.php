<div class="install-body">
    <div class="install-card">
        <h1>Regisztráció</h1>
        <?php if (!empty($error)): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
        <form method="post">
            <label>Felhasználónév <input name="username" required minlength="3"></label>
            <label>Email <input type="email" name="email" required></label>
            <label>Jelszó <input type="password" name="password" required minlength="8"></label>
            <button type="submit" class="btn btn-primary" style="width:100%">Fiók létrehozása</button>
        </form>
    </div>
</div>
