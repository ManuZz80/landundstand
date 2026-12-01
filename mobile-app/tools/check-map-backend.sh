#!/usr/bin/env sh
set -eu
cd /var/www/app
for name in place_fuzzy_search unit release_build_rules platform_news home_search_simplification home_section_spacing ui_usability_regressions stand_name_search; do
 timeout --kill-after=10s 120 php -d display_errors=1 "tests/$name.php" > "mobile-app/artifacts/qa/0.4.2/$name.log" 2>&1
 printf '%s passed\n' "$name"
done
