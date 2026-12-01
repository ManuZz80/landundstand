#!/bin/sh
set -eu

runtime_uid=$(id -u)
runtime_gid=$(id -g)

if ! getent passwd "$runtime_uid" >/dev/null 2>&1 || ! getent group "$runtime_gid" >/dev/null 2>&1; then
    runtime_passwd="/tmp/passwd-$runtime_uid"
    runtime_group="/tmp/group-$runtime_gid"
    cp /etc/passwd "$runtime_passwd"
    cp /etc/group "$runtime_group"
    if ! getent passwd "$runtime_uid" >/dev/null 2>&1; then
        printf 'backup-runtime:x:%s:%s:Backup Runtime:/tmp:/usr/sbin/nologin\n' \
            "$runtime_uid" "$runtime_gid" >> "$runtime_passwd"
    fi
    if ! getent group "$runtime_gid" >/dev/null 2>&1; then
        printf 'backup-runtime:x:%s:\n' "$runtime_gid" >> "$runtime_group"
    fi
    export NSS_WRAPPER_PASSWD="$runtime_passwd"
    export NSS_WRAPPER_GROUP="$runtime_group"
    export LD_PRELOAD=/usr/lib/libnss_wrapper.so
fi

case "${1:-}" in
    backup|restore|list)
        exec python3 /opt/backup/backup.py "$@"
        ;;
    "")
        exec python3 /opt/backup/backup.py backup
        ;;
    *)
        exec "$@"
        ;;
esac
