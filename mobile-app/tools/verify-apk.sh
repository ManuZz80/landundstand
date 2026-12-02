#!/usr/bin/env bash
set -euo pipefail
cd /workspace/mobile-app
apk=artifacts/land-und-stand-0.4.6.apk
mkdir -p artifacts/qa
build_tools=$(find /opt/android/build-tools -mindepth 1 -maxdepth 1 -type d | sort -V | tail -1)
test -s "$apk"
"$build_tools/apksigner" verify --verbose "$apk" > artifacts/qa/apk-signature.log 2>&1
"$build_tools/aapt2" dump badging "$apk" > artifacts/qa/apk-badging.log
"$build_tools/aapt2" dump permissions "$apk" > artifacts/qa/apk-permissions.log
grep -q "name='de.landundstand.app'" artifacts/qa/apk-badging.log
grep -q "versionName='0.4.6'" artifacts/qa/apk-badging.log
grep -q "versionCode='11'" artifacts/qa/apk-badging.log
grep -q "arm64-v8a" artifacts/qa/apk-badging.log
grep -q "x86_64" artifacts/qa/apk-badging.log
if grep -Eq 'RECORD_AUDIO|ACCESS_BACKGROUND_LOCATION|READ_EXTERNAL_STORAGE|WRITE_EXTERNAL_STORAGE|SYSTEM_ALERT_WINDOW|VIBRATE' artifacts/qa/apk-permissions.log; then
  printf 'APK permission verification failed.\n' >&2
  exit 1
fi
unzip -l "$apk" > artifacts/qa/apk-files.log
grep -q 'assets/index.android.bundle' artifacts/qa/apk-files.log
sha256sum "$apk" > artifacts/land-und-stand-0.4.6.apk.sha256
"$build_tools/apksigner" verify --print-certs "$apk" > artifacts/qa/apk-cert-current.log
"$build_tools/apksigner" verify --print-certs artifacts/land-und-stand-0.2.1-internal.apk > artifacts/qa/apk-cert-previous.log
old_cert=$(sed -n 's/^.*certificate SHA-256 digest: //p' artifacts/qa/apk-cert-previous.log)
new_cert=$(sed -n 's/^.*certificate SHA-256 digest: //p' artifacts/qa/apk-cert-current.log)
test -n "$new_cert"
test "$old_cert" = "$new_cert"
printf 'APK verification passed.\n'
