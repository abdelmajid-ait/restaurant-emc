#!/bin/sh
set -eu
umask 077

# Les volumes sont propres au projet Compose. Une relance conserve les mêmes accès.
exec 9>/run/restaurant/initialisation.lock
flock 9
creer_secret() {
    if [ ! -s "$1" ]; then
        php -r 'echo bin2hex(random_bytes(24)), PHP_EOL;' > "$1.tmp"
        mv "$1.tmp" "$1"
    fi
}

creer_secret /run/mysql-admin/password
creer_secret /run/restaurant/mysql-password
creer_secret /run/restaurant/demo-password
creer_secret /run/restaurant/app-secret

{
    printf 'APP_SECRET=%s\n' "$(cat /run/restaurant/app-secret)"
    printf 'DATABASE_URL="mysql://restaurant:%s@db:3306/restaurant_emc?charset=utf8mb4"\n' "$(cat /run/restaurant/mysql-password)"
    printf 'DEMO_PASSWORD=%s\n' "$(cat /run/restaurant/demo-password)"
} > /run/restaurant/symfony.env.tmp
chgrp www-data /run/restaurant/symfony.env.tmp /run/restaurant/demo-password
chmod 640 /run/restaurant/symfony.env.tmp /run/restaurant/demo-password
mv /run/restaurant/symfony.env.tmp /run/restaurant/symfony.env
