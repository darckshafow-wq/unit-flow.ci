#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PUBLIC_DIR="$ROOT_DIR/public"
PORT="${1:-${PORT:-8888}}"
PROVIDER="${TUNNEL_PROVIDER:-auto}"
PHP_PID=""

cleanup() {
    if [[ -n "$PHP_PID" ]] && kill -0 "$PHP_PID" 2>/dev/null; then
        echo ""
        echo "[UnitFlow CI] Arrêt du serveur PHP (PID $PHP_PID)..."
        kill "$PHP_PID" 2>/dev/null || true
        wait "$PHP_PID" 2>/dev/null || true
    fi
}
trap cleanup EXIT INT TERM

if ! command -v php >/dev/null 2>&1; then
    echo "Erreur : PHP est introuvable dans le PATH." >&2
    exit 1
fi

if [[ ! -d "$PUBLIC_DIR" ]]; then
    echo "Erreur : dossier public introuvable ($PUBLIC_DIR)." >&2
    exit 1
fi

is_port_listening() {
    if command -v ss >/dev/null 2>&1; then
        ss -ltn | awk '{print $4}' | grep -qE "[:.]${PORT}$"
    else
        (echo >"/dev/tcp/127.0.0.1/$PORT") >/dev/null 2>&1
    fi
}

echo "=================================================="
echo "  UnitFlow CI — Lancement Serveur + Tunnel HTTPS"
echo "=================================================="

if is_port_listening; then
    echo "[OK] Un serveur écoute déjà sur le port $PORT."
else
    echo "[1/2] Démarrage du serveur PHP sur http://127.0.0.1:$PORT ..."
    mkdir -p "$ROOT_DIR/storage/logs"
    php -S "127.0.0.1:$PORT" -t "$PUBLIC_DIR" >"$ROOT_DIR/storage/logs/php-server.log" 2>&1 &
    PHP_PID=$!
    sleep 1
    if ! kill -0 "$PHP_PID" 2>/dev/null; then
        echo "Erreur : le serveur PHP n'a pas démarré. Consultez storage/logs/php-server.log" >&2
        exit 1
    fi
    echo "[OK] Serveur PHP démarré (PID $PHP_PID)."
fi

run_provider() {
    local p="$1"
    echo "[2/2] Ouverture du tunnel ($p) vers http://127.0.0.1:$PORT ..."
    echo "Appuyez sur Ctrl+C pour arrêter le tunnel et le serveur."
    echo ""
    case "$p" in
        cloudflared)
            cloudflared tunnel --edge-ip-version 4 --protocol http2 --url "http://127.0.0.1:$PORT"
            ;;
        ngrok)
            ngrok http "$PORT"
            ;;
        localhost.run)
            ssh -o ConnectTimeout=10 -o ServerAliveInterval=30 -o StrictHostKeyChecking=accept-new -R "80:127.0.0.1:$PORT" nokey@localhost.run
            ;;
        serveo)
            ssh -o ConnectTimeout=10 -o ServerAliveInterval=30 -o StrictHostKeyChecking=accept-new -R "80:127.0.0.1:$PORT" serveo.net
            ;;
        localtunnel)
            if command -v lt >/dev/null 2>&1; then
                lt --port "$PORT"
            else
                npx --yes localtunnel --port "$PORT"
            fi
            ;;
        *)
            echo "Fournisseur inconnu : $p" >&2
            return 1
            ;;
    esac
}

if [[ "$PROVIDER" != "auto" ]]; then
    run_provider "$PROVIDER"
    exit $?
fi

candidates=()
command -v cloudflared >/dev/null 2>&1 && candidates+=("cloudflared")
command -v ssh >/dev/null 2>&1 && candidates+=("localhost.run" "serveo")
(command -v lt >/dev/null 2>&1 || command -v npx >/dev/null 2>&1) && candidates+=("localtunnel")
command -v ngrok >/dev/null 2>&1 && candidates+=("ngrok")

if [[ ${#candidates[@]} -eq 0 ]]; then
    echo "Aucun outil de tunnel trouvé (cloudflared, ssh, lt, npx, ngrok)." >&2
    exit 1
fi

for candidate in "${candidates[@]}"; do
    set +e
    run_provider "$candidate"
    status=$?
    set -e
    if [[ $status -eq 0 || $status -eq 130 ]]; then
        exit 0
    fi
    echo ""
    echo "[!] Le tunnel '$candidate' a échoué (code $status). Tentative avec le prochain fournisseur..."
done

echo "Erreur : aucun fournisseur de tunnel n'a pu établir la connexion. Vérifiez votre accès Internet." >&2
exit 1

if [[ ${#candidates[@]} -eq 0 ]]; then
    echo "Aucun outil de tunnel trouvé (cloudflared, ssh, lt, npx, ngrok)." >&2
    exit 1
fi

for candidate in "${candidates[@]}"; do
    set +e
    run_provider "$candidate"
    status=$?
    set -e
    if [[ $status -eq 0 || $status -eq 130 ]]; then
        exit 0
    fi
    echo ""
    echo "[!] Le tunnel '$candidate' a échoué (code $status). Tentative avec le prochain fournisseur..."
done

echo "Erreur : aucun fournisseur de tunnel n'a pu établir la connexion. Vérifiez votre accès Internet." >&2
exit 1

