#!/usr/bin/env sh
set -eu
cd /var/www/app
timeout --kill-after=10s 120 php tests/release_build_rules.php > mobile-app/artifacts/qa/release_build_rules.log 2>&1
timeout --kill-after=10s 120 php tests/unit.php > mobile-app/artifacts/qa/unit.log 2>&1
printf 'Release and unit checks passed.\n'
