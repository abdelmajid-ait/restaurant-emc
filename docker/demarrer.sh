#!/bin/sh
set -eu

php bin/console app:demo:installer --env=dev --no-debug --no-interaction
php bin/console cache:warmup --env=prod --no-debug
exec apache2-foreground
