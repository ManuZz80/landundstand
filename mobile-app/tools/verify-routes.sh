set -eu
cd /var/www/app
for file in tests/route_locations.php tests/operator_global_login_flow.php tests/platform_news.php; do
 name=$(basename "$file" .php)
 if timeout --kill-after=10s 120 php "$file" > "mobile-app/artifacts/qa/0.4.0/$name.log" 2>&1; then echo "$name: PASS"; else echo "$name: FAIL"; exit 1; fi
done
