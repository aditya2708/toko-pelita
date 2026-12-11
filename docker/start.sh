#!/bin/sh
set -eu

key_file=storage/app/.docker-env
if [ ! -s "$key_file" ]; then
    temporary_key=$(mktemp "$key_file.XXXXXX")
    php -r 'echo "APP_KEY=base64:" . base64_encode(random_bytes(32)) . PHP_EOL;' > "$temporary_key"
    chown www-data:www-data "$temporary_key"
    mv "$temporary_key" "$key_file"
fi

runuser -u www-data -- php artisan migrate --force --no-interaction
exec apache2-foreground
