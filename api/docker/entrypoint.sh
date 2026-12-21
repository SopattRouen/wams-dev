#!/bin/bash
set -e

cd /var/www

# APP_KEY must stay the same across restarts, otherwise every user is
# logged out and encrypted data can no longer be read. Pass it in as an
# environment variable instead of generating a new one on every start.
if [ -z "$APP_KEY" ] && ! grep -qE '^APP_KEY=.+' .env 2>/dev/null; then
    echo "ERROR: APP_KEY is not set." >&2
    echo "Generate one once with:  docker run --rm --entrypoint php <image> artisan key:generate --show" >&2
    echo "then pass it with:       -e APP_KEY=base64:..." >&2
    exit 1
fi

if [ -z "$JWT_SECRET" ] && ! grep -qE '^JWT_SECRET=.+' .env 2>/dev/null; then
    echo "WARNING: JWT_SECRET is not set; JWT login will fail." >&2
    echo "Generate one with: openssl rand -base64 48" >&2
fi

# Run artisan as www-data so cache/log files are not owned by root.
artisan() { su -s /bin/sh www-data -c "php artisan $*"; }

[ -L public/storage ] || artisan storage:link --force
artisan optimize:clear
artisan optimize

# With a command (e.g. `php artisan schedule:work`), run just that as www-data.
if [ "$#" -gt 0 ]; then
    exec su -s /bin/sh www-data -c "$*"
fi

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    artisan migrate --force
fi

php-fpm -D
exec nginx -g "daemon off;"
