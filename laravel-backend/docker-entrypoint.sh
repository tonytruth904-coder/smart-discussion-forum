#!/bin/sh
set -e

# Railway/Render inject $PORT at runtime; Apache needs to listen on it.
PORT="${PORT:-8080}"
sed "s/\${PORT}/${PORT}/" /etc/apache2/ports.conf.tmpl > /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Generate APP_KEY on first boot if one wasn't supplied via env vars.
if [ -z "$APP_KEY" ]; then
    echo "WARNING: APP_KEY is not set. Set it in your platform's environment variables (see README)."
fi

php artisan config:clear
php artisan migrate --force || echo "Migration failed or DB not ready yet — check DB_* env vars."
php artisan storage:link || true

exec "$@"
