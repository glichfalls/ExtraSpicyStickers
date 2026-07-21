#!/bin/sh
# Production entrypoint for the PHP-FPM container.
#
# Runs pending Doctrine migrations before handing off to php-fpm, retrying while
# the host database is briefly unreachable (e.g. Plesk MySQL still starting after
# a reboot). If migrations keep failing we exit non-zero so the container
# restarts visibly rather than serving against a stale schema.

set -e
cd /app

attempt=1
max_attempts=15
while true; do
    if php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration; then
        break
    fi
    if [ "$attempt" -ge "$max_attempts" ]; then
        echo "[entrypoint] doctrine:migrations:migrate failed after $max_attempts attempts — aborting."
        exit 1
    fi
    echo "[entrypoint] Migration attempt $attempt/$max_attempts failed (DB not ready?), retrying in 2s..."
    attempt=$((attempt + 1))
    sleep 2
done

exec "$@"
