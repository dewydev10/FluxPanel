# ⚡ FluxPanel

PHP-alapú játékszerver és Discord bot hosting panel — modern sötét UI, blueprint rendszer, node architektúra.

![FluxPanel](https://img.shields.io/badge/PHP-8.1+-777BB4?style=flat-square)
![License](https://img.shields.io/badge/license-MIT-green?style=flat-square)

## Funkciók

- 🎮 **Minecraft** és egyéb játék hosting (blueprint alapú)
- 🤖 **Discord Python bot** — beépített, teljesen szerkeszthető
- 📦 **Blueprint rendszer** — saját szoftver sablonok
- 🖥️ **Node kezelés** — node1 automatikus felismerés, egyedi domain/IP
- 📧 **Email** — regisztráció, SMTP támogatás
- ⏱️ **Uptime** és erőforrás grafikonok
- 🔧 **Admin** — karbantartás mód, felfüggesztés, DNS konfig
- 🚀 **Gyors telepítő** — `quick-install.sh` + `install.php`

## Gyors start

```bash
git clone https://github.com/dewydev10/fluxpanel.git
cd fluxpanel
bash quick-install.sh
# Böngésző: http://localhost/install.php
php node/fluxnode.php start
```

Részletes útmutató: **[tutorial.MD](tutorial.MD)**

## Struktúra

```
fluxpanel/
├── public/          # Web root
├── app/             # PHP alkalmazás
├── node/            # FluxNode daemon
├── blueprints/      # Szoftver sablonok
├── database/        # SQL séma
├── storage/         # Adatok, szerverek
├── install.php      # Web telepítő (public/)
└── quick-install.sh
```

## Követelmények

PHP 8.1+, PDO, cURL, Nginx/Apache, Linux node (Java/Python opcionális)

## Licenc

MIT — szabad felhasználás és módosítás.
