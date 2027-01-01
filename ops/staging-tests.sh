#!/usr/bin/env bash
# Run only in a fresh disposable Laravel installation, never production.
set -euo pipefail
cd "$(dirname "$0")/.."
[[ ${SILISDA_DISPOSABLE_TEST:-} == YES ]] || { echo 'Requires disposable installation and explicit SILISDA_DISPOSABLE_TEST=YES'; exit 1; }
[[ -f artisan && -f composer.lock && -f vendor/autoload.php ]] || { echo 'Install dependencies first'; exit 1; }
[[ ! -e bootstrap/cache/config.php ]] || { echo 'Cached config forbidden'; exit 1; }
[[ ! -e .env.testing ]] || { echo 'Unexpected .env.testing; review manually'; exit 1; }
php ops/preflight.php
php ops/check-framework-lock.php
export APP_URL=http://localhost APP_ENV=testing APP_DEBUG=false DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL= DATABASE_URL= CACHE_STORE=array SESSION_DRIVER=array QUEUE_CONNECTION=sync MAIL_MAILER=array LOG_CHANNEL=stderr BROADCAST_CONNECTION=log FILESYSTEM_DISK=local
# Explicit PHPUnit configuration avoids inheriting DB settings from skeleton.
php -r 'require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); if(config("app.env")!=="testing" || config("database.default")!=="sqlite" || config("database.connections.sqlite.database")!==":memory:" || config("database.connections.sqlite.url")) exit(1);'
if [[ ${SILISDA_OFFLINE_TEST:-} != YES ]]; then composer audit --locked --no-interaction; else echo "Audit tidak dijalankan ulang; periksa log build image."; fi
vendor/bin/phpunit --configuration ops/phpunit-staging.xml
