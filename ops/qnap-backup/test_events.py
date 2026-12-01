"""Permission and complete SQL restore regression. Disposable QA container only."""
import datetime as dt
import json
import os
import shutil
import subprocess as sp
import sys
from contextlib import redirect_stdout
from io import StringIO
from pathlib import Path
from unittest.mock import patch

from test import b, cmd, prepare, save, snaps, sql, worker, write


def permissions():
    prepare()
    sql("CREATE TABLE source.payload (id INT PRIMARY KEY, val VARBINARY(64)) ENGINE=InnoDB; "
        "INSERT INTO source.payload VALUES (2,0x00FF),(7,NULL),(11,0x0A27); "
        "CREATE TABLE source.empty_data (id INT PRIMARY KEY) ENGINE=InnoDB; "
        "USE source; CREATE TRIGGER bump BEFORE INSERT ON empty_data FOR EACH ROW SET NEW.id=NEW.id+10; "
        "CREATE EVENT fixture_event ON SCHEDULE EVERY 1 DAY DISABLE DO SELECT 1; "
        "CREATE USER 'reader'@'localhost'; GRANT SELECT, SHOW VIEW, TRIGGER, EXECUTE ON source.* TO 'reader'@'localhost'; "
        "GRANT SELECT ON mysql.proc TO 'reader'@'localhost'")
    auth = Path("/root/.fixture.cnf")
    write(auth, "[client]\nuser=reader\n[mysqldump]\nevents\n")
    assert worker("backup", expected=1)["phase"] == "Datenbankexport"
    assert not snaps("local") and not snaps("cloud")
    sql("DROP EVENT source.fixture_event")
    b.cfg["database_events"] = False
    save()
    report = worker("backup")
    assert report["database_events"] == "nicht gesichert"
    path = Path("/restore") / snaps("cloud")[0]["id"]
    worker("restore","cloud",path.name)
    manifest = json.loads((path/"manifest.json").read_text())
    assert manifest["database_events"] == report["database_events"]
    assert not (path/"event-review.json").exists()
    restore_sql(path)
    assert sql("SELECT COUNT(*) FROM information_schema.events WHERE EVENT_SCHEMA='drill'") == "0"
    ids = {t:[s["id"] for s in snaps(t)] for t in ("local","cloud")}
    b.cfg["database_events"] = "false"
    save()
    worker("backup",expected=1)
    b.cfg["database_events"] = False
    save()
    # A successful process alone does not establish a complete logical export.
    b.cfg["sql_dump"]="mysqldump"
    save()
    for body in ("printf partial", "exec /usr/bin/mariadb-dump \"$@\" --no-data",
                 "exec /usr/bin/mariadb-dump \"$@\" --ignore-table=source.payload",
                 "exec /usr/bin/mariadb-dump \"$@\" --no-create-info"):
        write("/usr/local/bin/mysqldump","#!/bin/sh\n"+body+"\n",0o755)
        assert worker("backup",expected=1)["phase"]=="Datenbankexport"
    assert all(ids[t]==[s["id"] for s in snaps(t)] for t in ids)
    assert not b.DATA.exists()
    del b.cfg["sql_dump"]
    write(auth,"[client]\nuser=root\n")
    sql("USE source; CREATE EVENT fixture_event ON SCHEDULE EVERY 1 DAY DISABLE DO SELECT 1")
    b.cfg["database_events"] = True
    save()
    included=worker("backup")
    assert included["database_events"]=="gesichert"
    snap, = [s for s in snaps("cloud") if s["id"] not in ids["cloud"]]
    worker("restore","cloud",snap["id"])
    dest=Path("/restore")/snap["id"]
    restore_sql(dest)
    assert sql("SELECT EVENT_NAME FROM information_schema.events WHERE EVENT_SCHEMA='drill'")=="fixture_event"
    print("PASS: permissions, review, reports, complete table/schema/object restores, rejected partial exports")


def restore_sql(root):
    sql("DROP DATABASE IF EXISTS drill; CREATE DATABASE drill")
    with (root/"database.sql").open("rb") as inp:
        result=sp.run(["mariadb","drill"],stdin=inp,capture_output=True,timeout=60)
        assert result.returncode == 0, result.stderr.decode().splitlines()[-1:]
    assert sql("SELECT id,HEX(val) FROM drill.payload ORDER BY id")=="2\t00FF\n7\tNULL\n11\t0A27"
    assert sql("SELECT COUNT(*) FROM drill.empty_data")=="0"
    assert sql("CALL drill.total()")=="1" and sql("SELECT name FROM drill.photos")=="synthetic.bin"
    assert sql("INSERT INTO drill.empty_data VALUES (3); SELECT id FROM drill.empty_data")=="13"


def owner():
    """Use the permanent site configuration and synthetic records only."""
    assert os.environ.get("LANDSTAND_DATABASE_EVENTS") == "false"
    prepare()
    assert not Path("/recovery").exists()
    db = "web45_db13"
    sql(f"CREATE DATABASE {db}; USE {db}; "
        "CREATE TABLE payload(id INT PRIMARY KEY,val VARBINARY(64)) ENGINE=InnoDB; "
        "INSERT INTO payload VALUES(2,0x00FF),(7,NULL),(11,0x0A27); "
        "CREATE TABLE empty_data(id INT PRIMARY KEY) ENGINE=InnoDB; "
        "CREATE VIEW photos AS SELECT 'synthetic.bin' AS name; "
        "CREATE PROCEDURE total() SELECT COUNT(*) FROM payload WHERE id=7; "
        "CREATE TRIGGER bump BEFORE INSERT ON empty_data FOR EACH ROW SET NEW.id=NEW.id+10; "
        "CREATE EVENT unmanaged ON SCHEDULE EVERY 1 DAY DISABLE DO SELECT 1; "
        "CREATE USER 'reader'@'localhost'; "
        f"GRANT SELECT, SHOW VIEW, TRIGGER, EXECUTE ON {db}.* TO 'reader'@'localhost'; "
        "GRANT SELECT ON mysql.proc TO 'reader'@'localhost'")
    write("/web/.env", "DB_NAME="+db+"\n")
    write("/root/.fixture.cnf","[client]\nuser=reader\n[mysqldump]\nevents\n")
    # An inaccessible inventory must not be required for an unverified owner decision.
    write("/usr/local/bin/mysql", '#!/bin/sh\ncase "$*" in *information_schema.events*) exit 1;; esac\nexec /usr/bin/mariadb "$@"\n',0o755)
    b.cfg.update(database=db, database_events=True, sql_client="mysql")
    save()
    originals = {p:p.read_bytes() for p in Path("/settings").iterdir() if p.is_file()}
    report = worker("backup")
    assert report["cloud_verified"] and report["database_events"]=="nicht gesichert"
    assert "Datenbank-Events nicht gesichert" in report["event_scope_note"]
    assert "nicht unabhängig geprüft" in report["event_scope_note"]
    assert report["decision_by"]=="database_owner"
    for target in ("local","cloud"):
        ident, = [s["id"] for s in snaps(target)]
        worker("restore",target,ident)
        dest=Path("/restore")/ident
        manifest=json.loads((dest/"manifest.json").read_text())
        assert all(manifest[k]==report[k] for k in ("database_events","event_scope_note","decision_by"))
        assert not (dest/"event-decision.json").exists()
        assert (dest/"website/.env").read_text()==f"DB_NAME={db}\n"
        assert b.digest(dest/"website/storage/uploads/synthetic.bin")==b.digest(Path("/web/storage/uploads/synthetic.bin"))
        assert (dest/"website/storage/private/proof").read_text()=="fixture-private"
        assert not (dest/"betrieb").exists()
        restore_sql(dest)
        assert sql("SELECT COUNT(*) FROM information_schema.events WHERE EVENT_SCHEMA='drill'")=="0"
        shutil.rmtree(dest)
    assert sql(f"SELECT EVENT_NAME FROM information_schema.events WHERE EVENT_SCHEMA='{db}'")=="unmanaged"
    if "--gfs" in sys.argv:
        owner_generations(report)
    assert all(p.read_bytes()==v for p,v in originals.items())
    b.cfg.update(database="source")
    save()
    wrong_source = worker("backup",expected=1)
    assert wrong_source["phase"] == "Event-Konfiguration" and wrong_source["event_scope_note"] == report["event_scope_note"]
    print("PASS: permanent event exclusion; both full restores; no auxiliary files; unchanged settings")


def owner_generations(first_report):
    # Production capture, check, tagging, forget and prune; move only the clock/snapshot timestamp.
    first = b.now().date()
    end = first + dt.timedelta(days=100)
    month_end = (end.replace(day=28)+dt.timedelta(days=4)).replace(day=1)-dt.timedelta(days=1)
    end = month_end-dt.timedelta(days=(month_end.weekday()+1)%7)  # last Sunday
    weekly = end-dt.timedelta(days=14)
    dates = [end-dt.timedelta(days=21), weekly] + [end-dt.timedelta(days=offset) for offset in range(7,-1,-1)]
    original_repo = b.repo
    fields = ("database_events","event_scope_note","decision_by")
    for day in dates:
        instant = dt.datetime.combine(day, dt.time(3)).astimezone()
        def dated_repo(target,*args):
            if args[0]=="backup":
                args=(*args[:-1],"--time",str(day)+" 03:00:00",args[-1])
            return original_repo(target,*args)
        with patch.object(b,"repo",dated_repo), patch.object(b,"now",return_value=instant), \
             patch.object(sys,"argv",["worker","backup"]), redirect_stdout(StringIO()):
            b.info.clear()
            assert b.main()==0, b.info.get("phase")
        last=json.loads(Path("/state/runs.jsonl").read_text().splitlines()[-1])
        assert last["status"]=="OK" and all(last[k]==first_report[k] for k in fields)
    for target in ("local","cloud"):
        by_day={dt.datetime.fromisoformat(s["time"]).astimezone().date():s["id"] for s in snaps(target)}
        # First is months older than all weekly points; weekly is outside the last seven days.
        for day in (first, weekly, end):
            ident=by_day[day]
            worker("restore",target,ident)
            dest=Path("/restore")/ident
            manifest=json.loads((dest/"manifest.json").read_text())
            assert all(manifest[k]==first_report[k] for k in fields)
            assert not (dest/"event-decision.json").exists()
            restore_sql(dest)
            assert sql("SELECT COUNT(*) FROM information_schema.events WHERE EVENT_SCHEMA='drill'")=="0"
            shutil.rmtree(dest)
    print("PASS: unchanged decision across eleven runs; daily, weekly and monthly restores from both targets")


if __name__=="__main__":
    (owner if "--owner" in sys.argv[1:] else permissions)()

