#!/usr/bin/env bash
set -euo pipefail
cd /workspace/mobile-app
export EXPO_PUBLIC_API_URL=https://www.landundstand.de
export EXPO_NO_TELEMETRY=1
export NODE_ENV=production
mkdir -p artifacts/qa
timeout --kill-after=20s 1800 bash android/gradlew -p android assembleRelease --no-daemon --max-workers=2 -PreactNativeArchitectures=arm64-v8a,x86_64 > artifacts/qa/android-final-build.log 2>&1
cp android/app/build/outputs/apk/release/app-release.apk artifacts/land-und-stand-0.4.4.apk
bash tools/verify-apk.sh
printf 'Final Android build passed.\n'
