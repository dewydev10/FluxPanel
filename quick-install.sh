#!/bin/bash
# FluxPanel — interaktív telepítő (magyar)
# Használat:
#   curl -sSL https://raw.githubusercontent.com/TE_FELHASZNALOD/fluxpanel/main/quick-install.sh | bash
#   bash quick-install.sh

set -euo pipefail

REPO="${FLUX_REPO:-https://github.com/dewydev10/fluxpanel.git}"
INSTALL_DIR="${FLUX_INSTALL_DIR:-/var/www/fluxpanel}"
BRANCH="${FLUX_BRANCH:-main}"

RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
CYAN='\033[0;36m'
NC='\033[0m'

info()  { echo -e "${CYAN}[*]${NC} $*"; }
ok()    { echo -e "${GREEN}[✓]${NC} $*"; }
warn()  { echo -e "${YELLOW}[!]${NC} $*"; }
fail()  { echo -e "${RED}[✗]${NC} $*"; exit 1; }

prompt() {
    local msg="$1" default="$2" val=""
    if [[ -n "$default" ]]; then
        read -r -p "$msg [$default]: " val
        echo "${val:-$default}"
    else
        read -r -p "$msg: " val
        echo "$val"
    fi
}

prompt_secret() {
    local msg="$1" val=""
    read -r -s -p "$msg: " val
    echo ""
    echo "$val"
}

prompt_yn() {
    local msg="$1" default="${2:-igen}" val=""
    read -r -p "$msg (igen/nem) [$default]: " val
    val="${val:-$default}"
    [[ "$val" == "igen" || "$val" == "i" || "$val" == "y" || "$val" == "yes" ]]
}

detect_ip() {
    local ip
    ip=$(ip -4 route get 8.8.8.8 2>/dev/null | awk '{print $7; exit}' || true)
    if [[ -z "$ip" ]]; then
        ip=$(hostname -I 2>/dev/null | awk '{print $1}' || echo "127.0.0.1")
    fi
    echo "$ip"
}

echo ""
echo -e "${CYAN}⚡ FluxPanel — Gyors telepítő${NC}"
echo "=================================="
echo ""

# --- 1. Csomagok ---
info "Rendszerkövetelmények ellenőrzése..."
if command -v apt-get &>/dev/null; then
    info "Csomagok telepítése (Debian/Ubuntu)..."
    sudo apt-get update -qq
    sudo apt-get install -y php php-cli php-curl php-sqlite3 php-mysql php-mbstring php-xml git curl iproute2 2>/dev/null || true
elif command -v dnf &>/dev/null; then
    sudo dnf install -y php php-cli php-curl php-mbstring php-mysqlnd git curl iproute 2>/dev/null || true
fi

command -v php &>/dev/null || fail "PHP nincs telepítve."
php -r 'exit(version_compare(PHP_VERSION,"8.1.0",">=")?0:1);' || fail "PHP 8.1+ szükséges."

# --- 2. Letöltés ---
if [[ -d "$INSTALL_DIR/.git" ]]; then
    info "Meglévő telepítés frissítése: $INSTALL_DIR"
    cd "$INSTALL_DIR"
    git pull origin "$BRANCH" || warn "Git pull sikertelen — folytatás a helyi fájlokkal."
else
    info "FluxPanel letöltése: $REPO"
    sudo mkdir -p "$(dirname "$INSTALL_DIR")"
    if [[ -d "$INSTALL_DIR" ]]; then
        warn "A mappa létezik, de nem git repo: $INSTALL_DIR"
    else
        sudo git clone -b "$BRANCH" "$REPO" "$INSTALL_DIR"
    fi
    cd "$INSTALL_DIR"
fi

chmod +x quick-install.sh bin/flux-install.php node/fluxnode.php 2>/dev/null || true

# --- 3. Jogosultságok ---
info "Jogosultságok beállítása (storage/, node/)..."
sudo chown -R www-data:www-data "$INSTALL_DIR/storage" "$INSTALL_DIR/node" 2>/dev/null \
    || sudo chown -R "$USER:$USER" "$INSTALL_DIR/storage" "$INSTALL_DIR/node" 2>/dev/null \
    || true
sudo chmod -R 775 "$INSTALL_DIR/storage" "$INSTALL_DIR/node" 2>/dev/null || chmod -R 775 storage node

FORCE=""
if [[ -f "$INSTALL_DIR/config.php" ]]; then
    echo ""
    warn "A FluxPanel már telepítve van ezen a gépen."
    if prompt_yn "Újratelepíted? (a régi config törlődik)" "nem"; then
        FORCE="--force"
        sudo rm -f "$INSTALL_DIR/config.php" "$INSTALL_DIR/.env" "$INSTALL_DIR/node/config.json" 2>/dev/null || true
    else
        info "Meglévő konfiguráció megtartva — csak szolgáltatások indítása."
        SKIP_INSTALL=1
    fi
fi

DETECTED_IP=$(detect_ip)
HOSTNAME_FQDN=$(hostname -f 2>/dev/null || hostname)
DEFAULT_APP_URL="http://${DETECTED_IP}"

if [[ "${SKIP_INSTALL:-0}" != "1" ]]; then
    echo ""
    echo -e "${CYAN}── Panel beállítások ──${NC}"
    APP_URL=$(prompt "Panel URL (böngészőben megnyitott cím)" "$DEFAULT_APP_URL")
    PANEL_DOMAIN=$(prompt "Panel domain (DNS, opcionális — Enter = kihagyás)" "")

    echo ""
    echo -e "${CYAN}── Admin fiók ──${NC}"
    ADMIN_USER=$(prompt "Admin felhasználónév" "admin")
    ADMIN_EMAIL=$(prompt "Admin email" "")
    while [[ -z "$ADMIN_EMAIL" ]]; do
        warn "Az email kötelező."
        ADMIN_EMAIL=$(prompt "Admin email" "")
    done
    while true; do
        ADMIN_PASS=$(prompt_secret "Admin jelszó (min. 8 karakter)")
        if [[ ${#ADMIN_PASS} -ge 8 ]]; then break; fi
        warn "A jelszónak legalább 8 karakteresnek kell lennie."
    done

    echo ""
    echo -e "${CYAN}── Adatbázis ──${NC}"
    echo "  1) SQLite — ajánlott, nincs külön MySQL szerver"
    echo "  2) MySQL / MariaDB"
    DB_CHOICE=$(prompt "Válassz (1 vagy 2)" "1")
    DB_DRIVER="sqlite"
    DB_HOST="127.0.0.1"
    DB_PORT="3306"
    DB_NAME="fluxpanel"
    DB_USER=""
    DB_PASS=""
    if [[ "$DB_CHOICE" == "2" ]]; then
        DB_DRIVER="mysql"
        DB_HOST=$(prompt "MySQL host" "127.0.0.1")
        DB_PORT=$(prompt "MySQL port" "3306")
        DB_NAME=$(prompt "Adatbázis neve" "fluxpanel")
        DB_USER=$(prompt "MySQL felhasználó" "fluxpanel")
        DB_PASS=$(prompt_secret "MySQL jelszó")
    fi

    echo ""
    echo -e "${CYAN}── Node (játék/bot futtató) ──${NC}"
    info "Alapértelmezés: ez a gép ($DETECTED_IP). Enter = elfogadás."
    DEFAULT_NODE_FQDN="node1.${HOSTNAME_FQDN:-localhost}"
    if prompt_yn "Egyedi node beállítások megadása?" "nem"; then
        NODE_FQDN=$(prompt "Node FQDN" "$DEFAULT_NODE_FQDN")
        NODE_IP=$(prompt "Node IP" "$DETECTED_IP")
        NODE_PORT=$(prompt "Daemon port" "8080")
        PORT_START=$(prompt "Játék port tartomány — kezdet" "25565")
        PORT_END=$(prompt "Játék port tartomány — vég" "25665")
    else
        NODE_FQDN="$DEFAULT_NODE_FQDN"
        NODE_IP="$DETECTED_IP"
        NODE_PORT="8080"
        PORT_START="25565"
        PORT_END="25665"
    fi

    echo ""
    info "Panel telepítése..."
    INSTALL_ARGS=(
        --app-url="$APP_URL"
        --panel-domain="$PANEL_DOMAIN"
        --admin-username="$ADMIN_USER"
        --admin-email="$ADMIN_EMAIL"
        --admin-password="$ADMIN_PASS"
        --db-driver="$DB_DRIVER"
        --db-host="$DB_HOST"
        --db-port="$DB_PORT"
        --db-name="$DB_NAME"
        --db-user="$DB_USER"
        --db-pass="$DB_PASS"
        --node-fqdn="$NODE_FQDN"
        --node-ip="$NODE_IP"
        --node-port="$NODE_PORT"
        --port-start="$PORT_START"
        --port-end="$PORT_END"
        --http-host="${HOSTNAME_FQDN:-localhost}"
    )
    [[ -n "$FORCE" ]] && INSTALL_ARGS+=("$FORCE")

    if ! php "$INSTALL_DIR/bin/flux-install.php" "${INSTALL_ARGS[@]}"; then
        fail "A telepítés sikertelen. Nézd a hibaüzenetet fent."
    fi
    ok "Panel telepítve."
fi

# --- 4. Node daemon indítása ---
echo ""
info "FluxNode daemon indítása..."
php "$INSTALL_DIR/node/fluxnode.php" stop 2>/dev/null || true
if php "$INSTALL_DIR/node/fluxnode.php" start; then
    ok "FluxNode fut."
else
    warn "FluxNode indítás részben sikertelen — próbáld: php $INSTALL_DIR/node/fluxnode.php start"
fi

# --- 5. Systemd (opcionális) ---
if [[ "${SKIP_INSTALL:-0}" != "1" ]] && prompt_yn "Systemd szolgáltatás létrehozása (automatikus indulás újraindítás után)?" "igen"; then
    UNIT="/etc/systemd/system/fluxnode.service"
    sudo tee "$UNIT" > /dev/null <<EOF
[Unit]
Description=FluxNode Daemon
After=network.target

[Service]
Type=forking
User=www-data
WorkingDirectory=$INSTALL_DIR
ExecStart=/usr/bin/php $INSTALL_DIR/node/fluxnode.php start
ExecStop=/usr/bin/php $INSTALL_DIR/node/fluxnode.php stop
Restart=on-failure

[Install]
WantedBy=multi-user.target
EOF
    sudo systemctl daemon-reload
    sudo systemctl enable --now fluxnode 2>/dev/null && ok "Systemd: fluxnode.service engedélyezve." \
        || warn "Systemd nem sikerült — futtasd kézzel a node-ot."
fi

# --- Kész ---
FINAL_URL="${APP_URL:-$(grep -oP "app_url.*?'\K[^']+" "$INSTALL_DIR/config.php" 2>/dev/null || echo "$DEFAULT_APP_URL")}"
echo ""
echo -e "${GREEN}══════════════════════════════════════${NC}"
echo -e "${GREEN}  ✅ FluxPanel telepítés kész!${NC}"
echo -e "${GREEN}══════════════════════════════════════${NC}"
echo ""
echo "  Panel:     $FINAL_URL"
echo "  Admin:     $FINAL_URL/admin"
echo "  Mappa:     $INSTALL_DIR"
echo "  Web root:  $INSTALL_DIR/public"
echo ""
echo "  Node állapot: php $INSTALL_DIR/node/fluxnode.php status"
echo ""
echo "  Web szerver (Nginx) példa:"
echo "    root $INSTALL_DIR/public;"
echo ""
echo "  Használat a telepítés után: tutorial.MD"
echo ""
