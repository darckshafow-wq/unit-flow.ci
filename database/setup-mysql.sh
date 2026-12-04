#!/usr/bin/env bash
set -e

read -r -s -p "Mot de passe pour l'utilisateur MySQL 'transfert_app': " DB_PASSWORD
echo
read -r -s -p "Confirmez le mot de passe: " DB_PASSWORD_CONFIRM
echo

if [ "$DB_PASSWORD" != "$DB_PASSWORD_CONFIRM" ]; then
    echo "Les mots de passe ne correspondent pas." >&2
    exit 1
fi

PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
MYSQL_ESCAPED=$(printf '%s' "$DB_PASSWORD" | sed "s/'/''/g")

sudo mysql <<SQL
CREATE DATABASE IF NOT EXISTS saas_transfert CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'transfert_app'@'localhost' IDENTIFIED BY '$MYSQL_ESCAPED';
CREATE USER IF NOT EXISTS 'transfert_app'@'127.0.0.1' IDENTIFIED BY '$MYSQL_ESCAPED';
ALTER USER 'transfert_app'@'localhost' IDENTIFIED BY '$MYSQL_ESCAPED';
ALTER USER 'transfert_app'@'127.0.0.1' IDENTIFIED BY '$MYSQL_ESCAPED';
GRANT ALL PRIVILEGES ON saas_transfert.* TO 'transfert_app'@'localhost';
GRANT ALL PRIVILEGES ON saas_transfert.* TO 'transfert_app'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL

mysql -u transfert_app -p"$DB_PASSWORD" saas_transfert < "$PROJECT_DIR/database/migrations/schema.sql"
mysql -u transfert_app -p"$DB_PASSWORD" saas_transfert < "$PROJECT_DIR/database/seeds/demo-data.sql"
mysql -u transfert_app -p"$DB_PASSWORD" saas_transfert < "$PROJECT_DIR/database/migrations/006_dynamic_subscription_plans.sql"
mysql -u transfert_app -p"$DB_PASSWORD" saas_transfert < "$PROJECT_DIR/database/migrations/007_client_checkout_safety.sql"

cat > "$PROJECT_DIR/.env" <<ENV
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=saas_transfert
DB_USER=transfert_app
DB_PASS=$DB_PASSWORD
ENV

chmod 600 "$PROJECT_DIR/.env"
echo "Base de données, utilisateur, migrations et données de démo configurés."
