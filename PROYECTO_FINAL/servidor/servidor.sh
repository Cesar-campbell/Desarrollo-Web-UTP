#!/usr/bin/env bash
# Publica NEXUM en internet con Tailscale Funnel.
# Uso:  ./servidor.sh arriba | abajo | estado | claves
set -euo pipefail

DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
RAIZ="$(dirname "$DIR")"
PUERTO=8095            # servidor local, solo visible en este equipo
PUERTO_PUBLICO=8443    # puerto del enlace público (el 443 queda libre para otros proyectos)
TSC="${TSC:-$HOME/.local/bin/tailscale}"
SOCK="${TS_SOCKET:-$HOME/.local/share/tailscale/ts.sock}"
UNIDAD="$HOME/.config/systemd/user/balanza-web.service"

ts() { "$TSC" --socket="$SOCK" "$@"; }
enlace() { ts status --json | php -r '$j = json_decode(stream_get_contents(STDIN), true); echo "https://" . rtrim($j["Self"]["DNSName"], ".");'; echo ":$PUERTO_PUBLICO/"; }

case "${1:-}" in
  arriba)
    ts status >/dev/null 2>&1 || { echo "Tailscale no está encendido en este equipo."; exit 1; }
    php "$DIR/claves.php" --solo-publicadas
    mkdir -p "$(dirname "$UNIDAD")"
    cat > "$UNIDAD" <<UNIT
[Unit]
Description=NEXUM publicado (servidor web local)
After=network-online.target

[Service]
Environment=PHP_CLI_SERVER_WORKERS=6
ExecStart=$(command -v php) -d display_errors=0 -d expose_php=0 -S 127.0.0.1:$PUERTO -t "$RAIZ" "$DIR/router.php"
Restart=always
RestartSec=10

[Install]
WantedBy=default.target
UNIT
    systemctl --user daemon-reload
    systemctl --user enable --quiet balanza-web.service
    systemctl --user restart balanza-web.service
    ts funnel --bg --https="$PUERTO_PUBLICO" "http://127.0.0.1:$PUERTO" >/dev/null
    echo "Enlace: $(enlace)"
    ;;
  abajo)
    ts funnel --https="$PUERTO_PUBLICO" off >/dev/null 2>&1 || true
    systemctl --user disable --now --quiet balanza-web.service 2>/dev/null || true
    echo "NEXUM ya no está publicado."
    ;;
  estado)
    echo "Servidor local: $(systemctl --user is-active balanza-web.service || true)"
    ts funnel status || true
    ;;
  claves)
    php "$DIR/claves.php"
    ;;
  *)
    sed -n '2,3p' "${BASH_SOURCE[0]}"
    ;;
esac
