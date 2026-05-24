# FluxPanel — Telepítési útmutató

Modern, PHP-alapú játékszerver és Discord bot hosting panel (Pterodactyl / Pyrodactyl stílusban).

## Követelmények

| Komponens | Minimum |
|-----------|---------|
| PHP | 8.1+ (pdo, curl, mbstring, json) |
| Web szerver | Nginx vagy Apache |
| Node gépen | Java 17+ (Minecraft), Python 3.10+ (Discord bot) |
| OS | Linux (ajánlott Ubuntu 22.04+) |

---

## 1. Gyors telepítés (GitHub)

```bash
curl -sSL https://raw.githubusercontent.com/dewydev10/fluxpanel/main/quick-install.sh | bash
```

Vagy helyi klónozás:

```bash
git clone https://github.com/dewydev10/fluxpanel.git /var/www/fluxpanel
cd /var/www/fluxpanel
chmod +x quick-install.sh node/fluxnode.php
bash quick-install.sh
```

---

## 2. Web szerver beállítás

### Nginx

```nginx
server {
    listen 80;
    server_name panel.dewyofficial.hu;   # Egyedi domain
    root /var/www/fluxpanel/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }
}
```

### Apache

A `public/.htaccess` már tartalmazza a rewrite szabályokat. Engedélyezd: `a2enmod rewrite`

```apache
<VirtualHost *:80>
    ServerName panel.dewyofficial.hu
    DocumentRoot /var/www/fluxpanel/public
    <Directory /var/www/fluxpanel/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

---

## 3. Auto Installer (böngésző)

1. Nyisd meg: `http://SZERVER_IP/install.php`
2. Kövesd a lépéseket:
   - **Panel URL** — pl. `https://panel.dewyofficial.hu`
   - **Panel domain** — DNS A rekord
   - **Admin fiók** — email + jelszó
   - **Node1** — automatikusan felismeri a gép IP-jét; opcionálisan `node1.dewyofficial.hu`
3. Telepítés után indítsd a node daemont:

```bash
php /var/www/fluxpanel/node/fluxnode.php start
```

### Node systemd szolgáltatás

```ini
# /etc/systemd/system/fluxnode.service
[Unit]
Description=FluxNode Daemon
After=network.target

[Service]
Type=forking
User=www-data
WorkingDirectory=/var/www/fluxpanel
ExecStart=/usr/bin/php /var/www/fluxpanel/node/fluxnode.php start
ExecStop=/usr/bin/php /var/www/fluxpanel/node/fluxnode.php stop
Restart=on-failure

[Install]
WantedBy=multi-user.target
```

```bash
sudo systemctl enable --now fluxnode
```

---

## 4. DNS konfiguráció (nem csak localhost)

| Rekord | Típus | Cél |
|--------|-------|-----|
| `panel` | A | Szerver IP |
| `node1` | A | Ugyanaz vagy külön node IP |

Admin → **DNS** menüpontban látható a gyors sablon.

Ha panel és node **ugyanazon a gépen** van, a telepítő alapból a detektált IP-t használja, de megadhatsz egyedi FQDN-t is (pl. `node1.dewyofficial.hu:25565`).

---

## 5. Email rendszer

Admin → Beállítások → SMTP:

| Mező | Példa |
|------|-------|
| smtp_host | smtp.gmail.com |
| smtp_port | 587 |
| smtp_user | email@cimed.hu |
| smtp_pass | app jelszó |

Email küldés: regisztráció megerősítés, jelszó visszaállítás (bővíthető).

---

## 6. Karbantartás mód

Admin → Áttekintés → **Karbantartás bekapcsolva**

- Minden felhasználó csak a karbantartási oldalt látja
- Adminok továbbra is elérik a panelt
- Engedélyezett IP-k kivétellel

---

## 7. Szerver felfüggesztés

- **Felhasználó:** Admin → Felhasználók → Felfüggesztés
- **Szerver:** Admin → (szerver felfüggesztés API) — a szerver leáll, indítás tiltva

---

## 8. Blueprint rendszer

Blueprint = „Egg” (Pterodactyl). Minden szoftvertípus egy mappa:

```
blueprints/
  my-game/
    blueprint.json
    fájlok...
```

### Saját blueprint létrehozása

`blueprints/my-bot/blueprint.json`:

```json
{
  "name": "My Custom Bot",
  "startup": "node index.js",
  "variables": [
    {"name": "API_KEY", "env": "API_KEY", "label": "API Kulcs", "default": ""}
  ]
}
```

Admin → Blueprintek → **Importálás**

### Beépített blueprintek

| Blueprint | Leírás |
|-----------|--------|
| Discord Python Bot | Teljesen szerkeszthető `bot.py`, `.env`, requirements |
| Minecraft Paper | Java Paper szerver |

---

## 9. Discord Python bot szerkesztése

1. Hozz létre szervert a **Discord Python Bot** blueprinttel
2. Állítsd be a `DISCORD_TOKEN` változót (Startup fül)
3. Fájlok: node-on `storage/servers/{uuid}/` — szerkeszd a `bot.py`-t
4. Restart a szerveren

Minden parancs, esemény és függőség módosítható.

---

## 10. Minecraft hosting

1. Node-on telepítsd a Java 17-et: `sudo apt install openjdk-17-jre`
2. Hozz létre **Minecraft Paper** szervert
3. Első indítás előtt a `paper.jar` letöltése (install_script vagy manuálisan)
4. Port: automatikus kiosztás 25565+

---

## 11. Több node hozzáadása

Admin → Node-ok → Új node

Másik gépen futtasd a `fluxnode.php`-t a saját `node/config.json`-nel, és add meg a panelben a tokent.

---

## 12. Biztonság

- Telepítés után töröld vagy védd az `install.php`-t
- `storage/` ne legyen weben elérhető
- Erős admin jelszó
- Firewall: csak szükséges portok (80, 443, játék portok)

---

## Hibaelhárítás

| Probléma | Megoldás |
|----------|----------|
| Node unreachable | `php node/fluxnode.php status` — fusson-e? |
| 500 hiba | `storage/` írható? PHP error log |
| Email nem megy | SMTP beállítások, port 587 |
| Minecraft nem indul | Java telepítve? paper.jar létezik? |

---

## GitHub feltöltés

```bash
cd /var/www/fluxpanel
git init
git remote add origin https://github.com/dewydev10/fluxpanel.git
git add .
git commit -m "FluxPanel initial release"
git push -u origin main
```

---

**FluxPanel** — ⚡ Gyors. Sötét. Erőteljes.
