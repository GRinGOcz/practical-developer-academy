#!/bin/sh
set -eu
php /app/bin/migrate
# A broken manifest must not take the application down: the last valid catalog stays.
php /app/bin/catalog sync || echo "Katalog nebyl aktualizován, používá se poslední platný." >&2
exec "$@"
