#!/bin/sh
set -e

PORT="${PORT:-10000}"

# Configure Apache to listen on Render's dynamic $PORT
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Auto-create tables and demo seed data on first boot (safe & idempotent)
php /var/www/html/scripts/init_db.php || true

exec apache2-foreground
