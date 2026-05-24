#!/bin/bash
# FluxPanel Gyors Telepítő
# Használat: curl -sSL https://raw.githubusercontent.com/dewydev10/fluxpanel/main/quick-install.sh | bash
# Vagy: bash quick-install.sh

set -e

REPO="${FLUX_REPO:-https://github.com/dewydev10/fluxpanel.git}"
INSTALL_DIR="${FLUX_INSTALL_DIR:-/var/www/fluxpanel}"
BRANCH="${FLUX_BRANCH:-main}"

echo "⚡ FluxPanel Gyors Telepítő"
echo "=============================="

# Dependencies
if command -v apt-get &>/dev/null; then
    echo "[*] Csomagok telepítése (Debian/Ubuntu)..."
    sudo apt-get update -qq
    sudo apt-get install -y php php-cli php-curl php-sqlite3 php-mbstring php-xml git curl unzip 2>/dev/null || true
elif command -v dnf &>/dev/null; then
    sudo dnf install -y php php-cli php-curl php-mbstring git curl 2>/dev/null || true
fi

# Clone or update
if [ -d "$INSTALL_DIR/.git" ]; then
    echo "[*] Frissítés: $INSTALL_DIR"
    cd "$INSTALL_DIR"
    git pull origin "$BRANCH"
else
    echo "[*] Klónozás: $REPO -> $INSTALL_DIR"
    sudo mkdir -p "$(dirname "$INSTALL_DIR")"
    sudo git clone -b "$BRANCH" "$REPO" "$INSTALL_DIR"
    cd "$INSTALL_DIR"
fi

# Permissions
sudo chown -R www-data:www-data "$INSTALL_DIR" 2>/dev/null || sudo chown -R "$USER:$USER" "$INSTALL_DIR"
sudo chmod -R 775 "$INSTALL_DIR/storage" 2>/dev/null || chmod -R 775 storage
sudo chmod +x node/fluxnode.php 2>/dev/null || chmod +x node/fluxnode.php

# Web server hint
echo ""
echo "✅ FluxPanel letöltve: $INSTALL_DIR"
echo ""
echo "Következő lépések:"
echo "  1. Állítsd a webroot-ot: $INSTALL_DIR/public"
echo "  2. Nyisd meg: http://YOUR_IP/install.php"
echo "  3. Indítsd a node-ot: php $INSTALL_DIR/node/fluxnode.php start"
echo ""
echo "Docker (opcionális, egy parancs):"
echo "  cd $INSTALL_DIR && docker compose up -d"
echo "  Telepítő: http://localhost:8080/install.php"
echo "  MySQL host a telepítőben: mysql / user: fluxpanel / pass: fluxpanel"
echo ""
echo "Nginx példa:"
echo "  root $INSTALL_DIR/public;"
echo ""
echo "Részletes útmutató: tutorial.MD"
