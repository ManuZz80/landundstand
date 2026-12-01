#!/usr/bin/env sh
set -eu
cd /var/www/app
for name in mobile_stand_badges mobile_public_api mobile_native_screens mobile_native_operator platform_news release_build_rules unit; do
 timeout --kill-after=10s 180 php "tests/$name.php" > "mobile-app/artifacts/qa/0.4.3/$name.log" 2>&1
 printf '%s: PASS\n' "$name"
done
