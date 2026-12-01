set -eu
cd /workspace
mkdir -p mobile-app/artifacts/qa/0.4.0
node --check public/assets/js/tour.js
node --check public/assets/js/app.js
node --check public/assets/js/map-presentation.js
node --test tests/tour-costs.cjs tests/tour-free-selection.cjs tests/tour_map_view.cjs tests/tour_address_loading.cjs > mobile-app/artifacts/qa/0.4.0/web-route-tests.log 2>&1
printf 'Web route checks passed.\n'
