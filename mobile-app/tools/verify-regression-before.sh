#!/usr/bin/env bash
set -uo pipefail
cd /workspace/mobile-app
MAP_BEFORE=1 timeout --kill-after=10s 120 node --test --test-name-pattern 'old three-page cutoff|map mounts markers' tests/client.test.cjs tests/map-lifecycle.test.cjs > artifacts/qa/0.3.0/before-regression.log 2>&1
status=$?
printf '%s' "$status" > artifacts/qa/0.3.0/before-regression.exit
if [ "$status" -ne 1 ]; then exit 1; fi
printf 'Vorherstand: Regressionen erkennen Fehler.\n'
