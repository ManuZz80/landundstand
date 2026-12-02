#!/bin/sh
# Disposable compatibility fixture only: run in mariadb:10.11.4, network none, tmpfs /var/lib/mysql.
set -eu
test -f /.dockerenv
test ! -e /var/lib/mysql/mysql
test "$(ls /sys/class/net)" = lo
export MARIADB_ALLOW_EMPTY_ROOT_PASSWORD=1
docker-entrypoint.sh mariadbd --skip-networking --event-scheduler=OFF >/tmp/server.log 2>&1 &
daemon=$!
trap 'kill "$daemon" 2>/dev/null || :; wait "$daemon" || :' EXIT
for i in $(seq 1 90); do
    if mariadb -NB -e 'SELECT 1' >/dev/null 2>&1 && test "$(cat /proc/$daemon/comm 2>/dev/null)" = mariadbd; then break; fi
    sleep 1
done
mariadb -NB -e 'SELECT VERSION()' | grep -q '^10\.11\.4-'
mariadb <<'SQL'
CREATE DATABASE fixture;
USE fixture;
CREATE TABLE records(id INT PRIMARY KEY) ENGINE=InnoDB;
INSERT INTO records VALUES (1),(7),(10);
CREATE VIEW visible_rows AS SELECT id FROM records;
CREATE PROCEDURE total() SELECT SUM(id) FROM records;
CREATE TRIGGER inc BEFORE INSERT ON records FOR EACH ROW SET NEW.id = NEW.id + 1;
CREATE EVENT unused ON SCHEDULE EVERY 1 DAY DISABLE DO SELECT 1;
CREATE USER 'reader'@'localhost';
GRANT SELECT,SHOW VIEW,TRIGGER,EXECUTE ON fixture.* TO 'reader'@'localhost';
GRANT SELECT ON mysql.proc TO 'reader'@'localhost';
SQL
set -- --single-transaction --quick --skip-lock-tables --skip-force --comments --quote-names --where=1 --routines --triggers --hex-blob --order-by-primary --skip-dump-date
if mariadb-dump --no-defaults -ureader "$@" --events fixture > /tmp/partial.sql 2>/tmp/diagnostic; then exit 1; fi
grep -Eiq 'event|1044' /tmp/diagnostic
mariadb -e 'DROP EVENT fixture.unused; CREATE DATABASE drill'
test "$(mariadb -NB -e "SELECT COUNT(*) FROM information_schema.events WHERE EVENT_SCHEMA='fixture'")" = 0
if mariadb-dump --no-defaults -ureader "$@" --events fixture >/tmp/partial.sql 2>/tmp/diagnostic; then exit 1; fi
grep -Eiq 'event|1044' /tmp/diagnostic
mariadb-dump --no-defaults -ureader "$@" --skip-events fixture > /tmp/fixture.sql
test "$(tail -1 /tmp/fixture.sql)" = '-- Dump completed'
mariadb drill < /tmp/fixture.sql
test "$(mariadb -NB drill -e 'CALL total()')" = 18
test "$(mariadb -NB drill -e 'INSERT INTO records VALUES (20); SELECT GROUP_CONCAT(id ORDER BY id) FROM visible_rows')" = 1,7,10,21
echo 'PASS: MariaDB server and dump client 10.11.4'

