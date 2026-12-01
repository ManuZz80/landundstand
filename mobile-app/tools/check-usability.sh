#!/usr/bin/env bash
set -euo pipefail
cd /workspace/mobile-app
mkdir -p artifacts/qa/0.4.1
for check in typecheck lint test; do
  timeout --kill-after=10s 180 npm run "$check" > "artifacts/qa/0.4.1/$check.log" 2>&1
  printf '%s passed\n' "$check"
done
