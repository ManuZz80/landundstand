#!/usr/bin/env sh
set -eu
cd /var/www/app
for name in mobile_native_screens mobile_native_operator; do
  timeout --kill-after=10s 180 php "tests/$name.php" > "mobile-app/artifacts/qa/0.4.1/$name.log" 2>&1
  printf '%s: PASS\n' "$name"
done
