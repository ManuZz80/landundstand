#!/bin/sh
# Productive restore proof for the newest commonly released snapshot. It never starts a backup or retention job.
set -eu
umask 077

if [ "$#" -ne 0 ]; then
    echo "Aufruf: ./backup-restore-test.sh" >&2
    exit 2
fi
mariadb_image="${RESTORE_AUDIT_MARIADB_IMAGE:-mariadb:10.11}"
keep_restore="${RESTORE_AUDIT_KEEP_RESTORE:-0}"
smtp_login="${RESTORE_AUDIT_SMTP_LOGIN:-1}"
phase="Initialisierung"
db_container=""
cron_source=""
report=""
snapshot_date="unbekannt"
case "$keep_restore:$smtp_login" in
    0:0|0:1|1:0|1:1) ;;
    *) echo "RESTORE_AUDIT_KEEP_RESTORE und RESTORE_AUDIT_SMTP_LOGIN muessen 0 oder 1 sein" >&2; exit 2 ;;
esac

env_value() {
    key="$1"
    value=$(awk -F= -v key="$key" '$1 == key {sub(/^[^=]*=/, ""); print; exit}' .env 2>/dev/null || true)
    case "$value" in
        \"*\") value=${value#\"}; value=${value%\"} ;;
        \'*\') value=${value#\'}; value=${value%\'} ;;
    esac
    printf '%s' "$value"
}

backup_base="${BACKUP_BASE:-$(env_value BACKUP_BASE)}"
backup_uid="${BACKUP_UID:-$(env_value BACKUP_UID)}"
backup_gid="${BACKUP_GID:-$(env_value BACKUP_GID)}"
case "$backup_base" in
    /*) ;;
    *) echo "BACKUP_BASE fehlt oder ist nicht absolut" >&2; exit 2 ;;
esac
case "$backup_uid:$backup_gid" in
    *[!0-9:]*|:|*:|:*) echo "BACKUP_UID/BACKUP_GID fehlen" >&2; exit 2 ;;
esac

stamp=$(date '+%Y%m%d-%H%M%S')
audit_root="$backup_base/restore/restore-audit-$stamp"
report_dir="$backup_base/state/restore-audits"
if [ -e "$audit_root" ]; then
    echo "Restore-Pruefverzeichnis existiert bereits" >&2
    exit 2
fi
mkdir -p "$audit_root/local" "$audit_root/cloud" "$audit_root/scratch"
mkdir -p "$report_dir"
chown "$backup_uid:$backup_gid" "$audit_root" "$audit_root/local" "$audit_root/cloud" "$audit_root/scratch"
chmod 700 "$audit_root" "$audit_root/local" "$audit_root/cloud" "$audit_root/scratch" "$report_dir"
report="$report_dir/restore-audit-$stamp.md"

prepare_output() {
    output_path="$1"
    : > "$output_path"
    chown "$backup_uid:$backup_gid" "$output_path"
    chmod 600 "$output_path"
}

for output_name in preflight notification local-stats cloud-stats space \
    cloud-restore-result local-restore-result cloud-files local-files run-log database; do
    prepare_output "$audit_root/$output_name.json"
done

compose() {
    docker compose -f compose.yaml -f compose.restore-audit.yaml "$@"
}

cleanup() {
    status=$?
    if [ -n "$db_container" ]; then
        docker rm -f "$db_container" >/dev/null 2>&1 || true
    fi
    if [ -n "$cron_source" ]; then
        rm -f "$cron_source"
    fi
    if [ ! -f "$report" ]; then
        {
            printf '# Land & Stand - Restore-Pruefung %s\n\n' "$snapshot_date"
            printf -- '- Gesamtergebnis: INCOMPLETE\n'
            printf -- '- Abbruchphase: %s\n' "$phase"
            printf -- '- Exitcode: %s\n' "$status"
            printf -- '- Produktive Quellen veraendert: NEIN\n'
            printf -- '- Repositories, Snapshots und Rotation veraendert: NEIN\n'
            if [ -s "$audit_root/preflight.json" ]; then
                printf -- '- Gesammelte Vorpruefung: `%s`\n' "$(cat "$audit_root/preflight.json")"
            fi
            printf '\nDie bis zum Abbruch erzeugten isolierten Restore-Dateien wurden nicht automatisch entfernt und liegen unter `%s`.\n' "$audit_root"
        } > "$report"
        chmod 600 "$report"
    fi
    exit "$status"
}
trap cleanup EXIT HUP INT TERM

phase="Gesammelte Vorpruefung"
cron_source="$audit_root/.cron-source"
: > "$cron_source"
crontab -l >> "$cron_source" 2>/dev/null || true
if [ -r /etc/config/crontab ]; then
    cat /etc/config/crontab >> "$cron_source"
fi
chown "$backup_uid:$backup_gid" "$cron_source"
chmod 600 "$cron_source"
RESTORE_AUDIT_DIR="$audit_root" compose run --rm -T worker python3 \
    /opt/backup/restore_audit.py preflight --cron /restore/.cron-source \
    > "$audit_root/preflight.json"
rm -f "$cron_source"
cron_source=""

phase="Fehlerbenachrichtigung"
if [ "$smtp_login" = "1" ]; then
    RESTORE_AUDIT_DIR="$audit_root/scratch" compose run --rm -T worker python3 \
        /opt/backup/restore_audit.py notification --smtp-login > "$audit_root/notification.json"
else
    RESTORE_AUDIT_DIR="$audit_root/scratch" compose run --rm -T worker python3 \
        /opt/backup/restore_audit.py notification > "$audit_root/notification.json"
fi

phase="Snapshot-Auswahl"
selection=""
selection_error="$audit_root/selection-error.log"
prepare_output "$selection_error"
selection_attempt=1
while [ "$selection_attempt" -le 3 ]; do
    if selection=$(RESTORE_AUDIT_DIR="$audit_root/scratch" compose run --rm -T worker python3 \
        /opt/backup/restore_audit.py select 2> "$selection_error"); then
        break
    fi
    if [ "$selection_attempt" -eq 3 ]; then
        cat "$selection_error" >&2
        exit 1
    fi
    selection_attempt=$((selection_attempt + 1))
    sleep 2
done
set -- $selection
if [ "$#" -ne 6 ]; then
    echo "Snapshot-Auswahl lieferte kein vollstaendiges Ergebnis" >&2
    exit 1
fi
local_time="$1"
local_id="$2"
cloud_time="$3"
cloud_id="$4"
pairing_manifest_sha256="$5"
run_start="$6"
snapshot_date=${run_start%%T*}

phase="Speicherplatzpruefung"
RESTORE_AUDIT_DIR="$audit_root" compose run --rm -T worker python3 \
    /opt/backup/restore_audit.py stats local "$local_id" > "$audit_root/local-stats.json"
RESTORE_AUDIT_DIR="$audit_root" compose run --rm -T worker python3 \
    /opt/backup/restore_audit.py stats cloud "$cloud_id" > "$audit_root/cloud-stats.json"
cmp "$audit_root/local-stats.json" "$audit_root/cloud-stats.json" >/dev/null
RESTORE_AUDIT_DIR="$audit_root" compose run --rm -T worker python3 \
    /opt/backup/restore_audit.py space --stats /restore/local-stats.json \
    --destination /restore --copies 2 > "$audit_root/space.json"

phase="Cloud-Restore"
RESTORE_AUDIT_DIR="$audit_root/cloud" compose run --rm -T worker restore cloud "$cloud_id" \
    > "$audit_root/cloud-restore-result.json"
phase="Lokaler Restore"
RESTORE_AUDIT_DIR="$audit_root/local" compose run --rm -T worker restore local "$local_id" \
    > "$audit_root/local-restore-result.json"

cloud_restore="$audit_root/cloud/$cloud_id"
local_restore="$audit_root/local/$local_id"
phase="Manifest- und Dateipruefung"
RESTORE_AUDIT_DIR="$audit_root/cloud" compose run --rm -T worker python3 \
    /opt/backup/restore_audit.py files "/restore/$cloud_id" > "$audit_root/cloud-files.json"
RESTORE_AUDIT_DIR="$audit_root/local" compose run --rm -T worker python3 \
    /opt/backup/restore_audit.py files "/restore/$local_id" > "$audit_root/local-files.json"
cmp "$cloud_restore/manifest.json" "$local_restore/manifest.json" >/dev/null
cmp "$cloud_restore/database.sql" "$local_restore/database.sql" >/dev/null

phase="Laufprotokoll"
RESTORE_AUDIT_DIR="$audit_root/cloud" compose run --rm -T worker python3 \
    /opt/backup/restore_audit.py state --date "$snapshot_date" \
    --manifest "/restore/$cloud_id/manifest.json" > "$audit_root/run-log.json"

phase="Isolierter MariaDB-Import"
db_container="landstand-restore-audit-$$"
db_name="landstand_restore_audit"
db_password="LandStand-Restore-Audit-$snapshot_date-$$"
docker run -d --name "$db_container" --network none --memory 1g \
    --cap-drop ALL --cap-add CHOWN --cap-add DAC_OVERRIDE --cap-add SETGID --cap-add SETUID \
    --security-opt no-new-privileges:true \
    --tmpfs /var/lib/mysql:rw,nosuid,nodev,size=768m \
    --tmpfs /run/mysqld:rw,nosuid,nodev,size=32m \
    -e MARIADB_ROOT_PASSWORD="$db_password" -e MARIADB_DATABASE="$db_name" \
    "$mariadb_image" > /dev/null
ready=0
i=0
while [ "$i" -lt 120 ]; do
    if docker exec -e MYSQL_PWD="$db_password" "$db_container" \
        mariadb -uroot -N -B -e "SELECT 1" >/dev/null 2>&1; then
        ready=1
        break
    fi
    i=$((i + 1))
    sleep 1
done
if [ "$ready" != "1" ]; then
    echo "Isolierte MariaDB wurde nicht bereit" >&2
    exit 1
fi
docker exec -i -e MYSQL_PWD="$db_password" "$db_container" \
    mariadb -uroot "$db_name" < "$cloud_restore/database.sql"
db_json=$(docker exec -e MYSQL_PWD="$db_password" "$db_container" \
    mariadb -uroot -N -B "$db_name" -e "SELECT JSON_OBJECT(
      'status','OK',
      'base_tables',(SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE'),
      'views',(SELECT COUNT(*) FROM information_schema.VIEWS WHERE TABLE_SCHEMA=DATABASE()),
      'triggers',(SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE()),
      'routines',(SELECT COUNT(*) FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA=DATABASE()),
      'required_trigger',(SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND TRIGGER_NAME='stand_news_original_digest'),
      'migration_rows',(SELECT COUNT(*) FROM migrations),
      'categories',(SELECT COUNT(*) FROM categories),
      'stands',(SELECT COUNT(*) FROM stands),
      'stand_categories',(SELECT COUNT(*) FROM stand_categories),
      'stand_products',(SELECT COUNT(*) FROM stand_products),
      'stand_photos',(SELECT COUNT(*) FROM stand_photos),
      'stand_news',(SELECT COUNT(*) FROM stand_news)
    );")
printf '%s\n' "$db_json" > "$audit_root/database.json"
trigger_count=$(docker exec -e MYSQL_PWD="$db_password" "$db_container" \
    mariadb -uroot -N -B "$db_name" -e "SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND TRIGGER_NAME='stand_news_original_digest';")
migration_count=$(docker exec -e MYSQL_PWD="$db_password" "$db_container" \
    mariadb -uroot -N -B "$db_name" -e "SELECT COUNT(*) FROM migrations;")
if [ "$trigger_count" -ne 1 ] || [ "$migration_count" -lt 1 ]; then
    echo "Trigger- oder Migrationstabellenpruefung fehlgeschlagen" >&2
    exit 1
fi
docker rm -f "$db_container" >/dev/null
db_container=""

phase="Abschlussbericht"
cloud_files=$(cat "$audit_root/cloud-files.json")
local_files=$(cat "$audit_root/local-files.json")
run_log=$(cat "$audit_root/run-log.json")
notification_result=$(cat "$audit_root/notification.json")
database_result=$(cat "$audit_root/database.json")
space_result=$(cat "$audit_root/space.json")
preflight_result=$(cat "$audit_root/preflight.json")
if [ "$keep_restore" = "1" ]; then
    restore_cleanup="NEIN (bewusst beibehalten)"
    cleanup_risk="Die Restore-Verzeichnisse enthalten produktive Klartextdaten und bleiben mit Modus 0700 unter $audit_root erhalten. Nach Betreiberabnahme kontrolliert entfernen."
else
    phase="Bereinigung der Restore-Dateien"
    RESTORE_AUDIT_DIR="$backup_base/restore" compose run --rm -T worker python3 \
        /opt/backup/restore_audit.py cleanup --parent /restore \
        --path "/restore/$(basename "$audit_root")" >/dev/null
    restore_cleanup="JA"
    cleanup_risk="Die isolierten Restore-Dateien wurden erst nach allen erfolgreichen Prüfungen kontrolliert entfernt. Der Bericht bleibt im geschützten state-Verzeichnis erhalten."
fi
phase="Abschlussbericht"
{
    printf '# Land & Stand - Produktive Restore-Pruefung %s\n\n' "$snapshot_date"
    printf '## Ergebnis\n\n'
    printf -- '- Gesamtergebnis: OK\n'
    printf -- '- Produktiver Snapshot aus Google Drive isoliert wiederhergestellt: JA\n'
    printf -- '- Produktiver Snapshot aus lokalem QNAP-Repository isoliert wiederhergestellt: JA\n'
    printf -- '- Manifest, Dateiliste und SHA-256-Pruefsummen vollstaendig bestaetigt: JA\n'
    printf -- '- Website, Bilder, Uploads und geschuetzte Konfiguration enthalten: JA\n'
    printf -- '- MariaDB-Dump in netzisolierte Wegwerf-Datenbank importiert: JA\n'
    printf -- '- Relevante Tabellen und Trigger stand_news_original_digest geprueft: JA\n'
    printf -- '- Taeglicher 03:00-Uhr-Aufruf gefunden: JA\n'
    printf -- '- Benachrichtigungskonfiguration geprueft: JA\n'
    printf -- '- Testnachricht gesendet: NEIN\n'
    printf -- '- Produktive MariaDB fuer Schreiboperationen kontaktiert: NEIN\n'
    printf -- '- Produktive Quellen, bestehende Container und Repositories veraendert: NEIN\n'
    printf -- '- Snapshots geloescht oder Rotation ausgeloest: NEIN\n\n'
    printf -- '- Temporäre Restore-Dateien nach vollständigem Erfolg entfernt: %s\n\n' "$restore_cleanup"
    printf '## Nachweise\n\n'
    printf -- '- Snapshot-Zeit lokal: %s\n' "$local_time"
    printf -- '- Snapshot-Zeit Cloud: %s\n' "$cloud_time"
    printf -- '- Lokale Snapshot-ID: %.12s...\n' "$local_id"
    printf -- '- Cloud-Snapshot-ID: %.12s...\n' "$cloud_id"
    printf -- '- Gemeinsames Laufmanifest: %.12s...\n' "$pairing_manifest_sha256"
    printf -- '- Speicherplatz: `%s`\n' "$space_result"
    printf -- '- Gesammelte Vorpruefung: `%s`\n' "$preflight_result"
    printf -- '- Cloud-Dateipruefung: `%s`\n' "$cloud_files"
    printf -- '- Lokale Dateipruefung: `%s`\n' "$local_files"
    printf -- '- Sicherungslauf: `%s`\n' "$run_log"
    printf -- '- Benachrichtigung: `%s`\n' "$notification_result"
    printf -- '- Datenbankimport: `%s`\n\n' "$database_result"
    printf '## Verbleibende Risiken\n\n'
    printf -- '- Die SMTP-Pruefung meldet sich ohne Nachrichtenversand an; die tatsaechliche Zustellung einer Alarmmail wurde absichtlich nicht ausgeloest.\n'
    printf -- '- Der vorhandene Scheduler-Eintrag und das erfolgreiche Laufprotokoll sind bestaetigt; ein weiterer Sicherungslauf wurde nicht erzwungen.\n'
    printf -- '- Der Test beweist Datei- und Datenbankwiederherstellung, startet aber keine oeffentlich erreichbare Anwendung.\n'
    printf -- '- Datenbank-Events sind gemaess dauerhafter Betreiberentscheidung nicht Teil des Backups; der produktive Eventbestand wurde nicht unabhaengig geprueft.\n'
    printf -- '- %s\n' "$cleanup_risk"
} > "$report"
chmod 600 "$report"
printf 'Restore-Pruefung erfolgreich. Bericht: %s\n' "$report"
