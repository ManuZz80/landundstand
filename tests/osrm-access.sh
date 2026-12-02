#!/bin/sh
# Run inside the local PHP Docker image, with network none and a read-only project mount.
set -eu
umask 077
d=$(mktemp -d)
http_pid='' tls_pid=''
cleanup() {
    for pid in "$http_pid" "$tls_pid"; do
        if [ -n "$pid" ]; then kill "$pid" 2>/dev/null || :; wait "$pid" 2>/dev/null || :; fi
    done
    rm -rf "$d"
}
trap cleanup EXIT
trap 'exit 1' INT TERM
openssl req -x509 -newkey rsa:2048 -nodes -days 1 -subj /CN=localhost -addext subjectAltName=DNS:localhost -keyout "$d/key" -out "$d/cert" > /dev/null 2>&1
php tests/osrm-access.php serve http "$d" & http_pid=$!
php tests/osrm-access.php serve tls "$d" & tls_pid=$!
for i in $(seq 1 50); do
    if [ -s "$d/http.port" ] && [ -s "$d/tls.port" ]; then break; fi
    sleep 0.1
done
php -d curl.cainfo="$d/cert" tests/osrm-access.php "http://localhost:$(cat "$d/http.port")" "https://localhost:$(cat "$d/tls.port")" "$d" > "$d/result" 2>&1
if grep -F -e fixture-id -e fixture-value "$d/result" > /dev/null; then exit 1; fi
grep -qx "PASS OSRM access" "$d/result"
