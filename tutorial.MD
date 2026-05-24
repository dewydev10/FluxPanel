# FluxPanel — Használati útmutató

A telepítéshez futtasd: `bash quick-install.sh` (interaktív, magyar).

---

## Web szerver

### Nginx

```nginx
server {
    listen 80;
    server_name panel.example.com;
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

Engedélyezd: `a2enmod rewrite`. Document root: `public/`

---

## Node daemon

```bash
php /var/www/fluxpanel/node/fluxnode.php start   # indítás
php /var/www/fluxpanel/node/fluxnode.php status  # állapot
php /var/www/fluxpanel/node/fluxnode.php stop    # leállítás
```

A `quick-install.sh` alapból elindítja és opcionálisan systemd szolgáltatást hoz létre.

---

## DNS

| Rekord | Típus | Cél |
|--------|-------|-----|
| `panel` | A | Szerver IP |
| `node1` | A | Node IP |

Admin → **DNS** menüben sablon.

---

## Email (SMTP)

Admin → Beállítások: `smtp_host`, `smtp_port`, `smtp_user`, `smtp_pass`

---

## Blueprintek

```
blueprints/
  my-app/
    blueprint.json
```

Admin → Blueprintek → Importálás

Beépített: Discord Python Bot, Minecraft Paper

---

## Minecraft

Node-on: `sudo apt install openjdk-17-jre`

Hozz létre **Minecraft Paper** szervert; portok 25565+ automatikusan.

---

## Több node

Admin → Node-ok → Új node. A másik gépen futtasd a `fluxnode.php`-t a saját `node/config.json`-nel.

---

## Hibaelhárítás

| Probléma | Megoldás |
|----------|----------|
| Panel nem tölt | `config.php` létezik? Web root = `public/` |
| Node unreachable | `php node/fluxnode.php status` |
| 500 hiba | `chmod -R 775 storage` |
| Email nem megy | SMTP beállítások |

---

**FluxPanel** — ⚡ Gyors. Sötét. Erőteljes.
