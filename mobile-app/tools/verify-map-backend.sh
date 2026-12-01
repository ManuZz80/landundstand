#!/usr/bin/env sh
set -eu
cd /var/www/app
mkdir -p mobile-app/artifacts/qa/0.4.0
for file in tests/mobile_complete_map.php tests/mobile_map_search.php tests/mobile_public_api.php tests/location_search_origin.php tests/postal_multi_place_search.php tests/stand_name_search.php tests/market_vendor_flow.php tests/mobile_native_screens.php tests/mobile_native_operator.php; do
  name=$(basename "$file" .php)
  timeout --kill-after=10s 120 php "$file" > "mobile-app/artifacts/qa/0.4.0/$name.log" 2>&1
done
printf 'Map and adjacent backend checks passed.\n'
