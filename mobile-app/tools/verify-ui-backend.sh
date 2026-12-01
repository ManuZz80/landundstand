set -eu
cd /var/www/app
for file in tests/release_build_rules.php tests/unit.php tests/home_search_simplification.php tests/home_section_spacing.php tests/ui_usability_regressions.php tests/platform_news.php; do
 name=$(basename "$file" .php)
 if timeout --kill-after=10s 120 php "$file" > "mobile-app/artifacts/qa/0.4.1/$name.log" 2>&1; then echo "$name: PASS"; else echo "$name: FAIL"; exit 1; fi
done
