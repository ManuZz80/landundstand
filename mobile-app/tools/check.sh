#!/usr/bin/env bash
set -euo pipefail
cd /workspace/mobile-app
timeout --kill-after=10s 120 npm run typecheck
timeout --kill-after=10s 120 npm run lint
timeout --kill-after=10s 120 npm test
