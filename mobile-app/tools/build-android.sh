#!/usr/bin/env bash
set -euo pipefail
cd /workspace/mobile-app
variant="${1:-apk}"
mkdir -p artifacts/qa
exec > >(tee artifacts/qa/android-build.log) 2>&1
export EXPO_NO_TELEMETRY=1
export EXPO_PUBLIC_API_URL=https://www.landundstand.de
timeout --kill-after=10s 180 npx expo prebuild --platform android --no-install
cd android
if [ "$variant" = "development" ]; then
  timeout --kill-after=20s 1200 bash ./gradlew assembleDebug --no-daemon --max-workers=2
  cp app/build/outputs/apk/debug/app-debug.apk ../artifacts/land-und-stand-development.apk
elif [ "$variant" = "apk" ]; then
  timeout --kill-after=20s 1800 bash ./gradlew assembleRelease --no-daemon --max-workers=2 -PreactNativeArchitectures=arm64-v8a,x86_64
  cp app/build/outputs/apk/release/app-release.apk ../artifacts/land-und-stand-0.4.4.apk
else
  echo "Unbekannte Variante. Verwende apk oder development." >&2
  exit 2
fi
