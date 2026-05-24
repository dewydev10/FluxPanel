# ⚡ FluxPanel

PHP-alapú játékszerver és Discord bot hosting panel — blueprint rendszer, node architektúra, sötét UI.

## Telepítés

```bash
curl -sSL https://raw.githubusercontent.com/dewydev10/fluxpanel/main/quick-install.sh | bash
```

Vagy helyi klónozás után:

```bash
git clone https://github.com/dewydev10/fluxpanel.git
cd fluxpanel
bash quick-install.sh
```

A telepítő **magyar nyelven** végigvezet: panel URL, admin fiók, adatbázis (SQLite/MySQL), node beállítások. Utána automatikusan elindul a FluxNode daemon.

**Web szerver:** állítsd a document root-ot a `public/` mappára (lásd `tutorial.MD`).

## Funkciók

- Minecraft és Discord bot hosting (blueprint alapú)
- Node kezelés, port kiosztás
- Admin panel, karbantartás mód
- Email regisztráció (SMTP)

## Követelmények

PHP 8.1+, PDO, cURL, Linux, Nginx vagy Apache

## Dokumentáció

- **[tutorial.MD](tutorial.MD)** — használat telepítés után (blueprint, DNS, SMTP)

## Licenc

MIT
