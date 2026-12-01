#!/usr/bin/env bash
set -u
cd /workspace/mobile-app
bridge=artifacts/qa/0.4.1/bridge
mkdir -p "$bridge"
rm -f "$bridge/done" "$bridge/request.json" "$bridge/response.json"
export LANDSTAND_HOST_ADB_BRIDGE=1
timeout --kill-after=10s 600 python3 "$@" > "$bridge/test.log" 2>&1
result=$?
printf '%s' "$result" > "$bridge/done"
exit "$result"
