#!/usr/bin/env sh
set -eu
cd /var/www/app
mkdir -p mobile-app/artifacts/qa
for file in tests/mobile_public_api.php tests/mobile_native_screens.php tests/mobile_native_operator.php tests/operator_dashboard_completeness.php tests/operator_dashboard_information_architecture.php tests/operator_dashboard_layout.php tests/operator_dashboard_unified_save.php tests/bike-share.php mobile-app/tools/check-api-contract.php tests/stand_name_search.php tests/platform_news.php tests/release_build_rules.php tests/unit.php; do
  name=$(basename "$file" .php)
  timeout --kill-after=10s 120 php "$file" > "mobile-app/artifacts/qa/$name.log" 2>&1
done
printf 'Backend checks passed.\n'
