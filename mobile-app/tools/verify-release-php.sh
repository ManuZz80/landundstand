#!/usr/bin/env sh
set -eu
cd /var/www/app
find releases/1.2.106/full -type f -name '*.php' -print0 | xargs -0 -n 1 php -l > mobile-app/artifacts/qa/release-php-syntax.log 2>&1
printf 'Release PHP syntax passed.\n'
