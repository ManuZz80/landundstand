#!/usr/bin/env bash
set -euo pipefail
cd /workspace/mobile-app
mkdir -p artifacts/qa
timeout --kill-after=10s 120 npm run typecheck > artifacts/qa/typecheck.log 2>&1
timeout --kill-after=10s 120 npm run lint > artifacts/qa/lint.log 2>&1
timeout --kill-after=10s 120 npm test > artifacts/qa/tests.log 2>&1
printf 'App checks passed.\n'
