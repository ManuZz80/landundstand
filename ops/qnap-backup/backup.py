"""QNAP worker. No provider-specific application endpoint or remote archive."""
import datetime as dt
import fcntl
import hashlib
import json
import os
from pathlib import Path
import re
import shlex
import shutil
import signal
import smtplib
import ssl
import subprocess
import sys
import uuid
from email.message import EmailMessage

BASE = Path(__file__).parent
STATE = Path("/state")
DATA = STATE / "capture"
CONFIG = Path("/settings")
HOST = "landstand-webgo"
READY = "gfs-verified"
OWNER_NOTE = "Datenbank-Events nicht gesichert. Der produktive Eventbestand wurde nicht unabhängig geprüft."
SSH = ["ssh", "-F", "/dev/null", "-i", "/settings/ssh_key", "-o", "IdentitiesOnly=yes",
       "-o", "BatchMode=yes", "-o", "StrictHostKeyChecking=yes", "-o",
       "UserKnownHostsFile=/settings/known_hosts", "-o", "ConnectTimeout=20",
       "-o", "ServerAliveInterval=15", "-o", "ServerAliveCountMax=3"]
stage = "Konfiguration"
info = {}
cfg = {}


def now():
    return dt.datetime.now().astimezone()


def require(condition):
    if not condition:
        raise ValueError("precondition")


def run(args, *, cwd=None, out=None):
    # Kill descendants (ssh/rclone included) on deadline or orderly termination.
    p = subprocess.Popen(args, cwd=cwd, stdout=out if out else subprocess.PIPE,
                         stderr=subprocess.DEVNULL, start_new_session=True)
    try:
        data, _ = p.communicate(timeout=int(cfg.get("command_seconds", 10800)))
        if p.returncode != 0:
            raise RuntimeError("command failed")
        return data
    finally:
        if p.poll() is None:
            os.killpg(p.pid, signal.SIGKILL)
            p.wait()


def repo(target, *args):
    return run(["restic", "-r", cfg[target], "-p", str(CONFIG / (target + ".password")),
                *args], cwd=DATA if DATA.is_dir() else None)


def identify(target):
    ident = cfg[target + "_id"]
    require(re.fullmatch("[a-f0-9]{64}", ident) and json.loads(repo(target, "cat", "config"))["id"] == ident)


def digest(path):
    with path.open("rb") as stream:
        return hashlib.file_digest(stream, "sha256").hexdigest()


def inventory(root):
    result = {}
    for dirpath, dirs, files in os.walk(root, onerror=lambda e: (_ for _ in ()).throw(e)):
        for name in dirs + files:
            p = Path(dirpath) / name
            require(not p.is_symlink() and (p.is_dir() or p.is_file()))
        for name in files:
            p = Path(dirpath) / name
            key = p.relative_to(root).as_posix()
            if key != "manifest.json":
                result[key] = [p.stat().st_size, digest(p)]
    return result


def event_policy():
    override = os.environ.get("LANDSTAND_DATABASE_EVENTS")
    require(override in (None, "true", "false"))
    enabled = cfg.get("database_events", True) if override is None else override == "true"
    require(type(enabled) is bool)
    if enabled:
        info["database_events"] = "angefordert"
    else:
        if override == "false":
            require(cfg["database"] == "web45_db13")
        info.update(database_events="nicht gesichert", decision_by="database_owner",
                    event_scope_note=OWNER_NOTE)
    return enabled


def validate_dump(path, tables, views):
    """Check the native dump's table coverage and final completion record without loading rows."""
    ddl, data, final_views, inserts = set(), set(), set(), set()
    last = b""
    with path.open("rb") as stream:
        while prefix := stream.readline(4096):
            part = prefix
            while part and not part.endswith(b"\n"):
                part = stream.readline(65536)
            line = prefix.rstrip(b"\r\n")
            if line:
                last = line
            for marker, found in ((b"CREATE TABLE ", ddl), (b"-- Dumping data for table ", data),
                                  (b"-- Final view structure for view ", final_views),
                                  (b"INSERT INTO ", inserts)):
                if line.startswith(marker):
                    match = re.match(rb"`((?:[^`]|\x60\x60)+)`", line[len(marker):])
                    if match:
                        found.add(match[1].replace(b"``", b"`"))
                    break
    require(last == b"-- Dump completed" and tables <= ddl and tables == data and views <= final_views)
    return tables - inserts


def capture(events):
    global stage
    stage = "Dateiabruf"
    DATA.mkdir(mode=0o700)
    site = DATA / "website"
    # Seed only website files, so rsync can transmit differences across SSH.
    previous = json.loads(repo("local", "snapshots", "--host", HOST, "--tag", READY, "--json")) or []
    if previous:
        latest = max(previous, key=lambda s: dt.datetime.fromisoformat(s["time"]))
        repo("local", "restore", latest["id"], "--include", "/website", "--target", str(DATA))
    site.mkdir(exist_ok=True)
    peer, root, cnf, db = (cfg[k] for k in ("ssh_target", "web_root", "remote_cnf", "database"))
    require(re.fullmatch(r"[a-zA-Z0-9_][\w.-]*@[a-zA-Z0-9][\w.-]*", peer))
    require(all(re.fullmatch(r"/[\w./-]+", x) and ".." not in Path(x).parts and x != "/"
                for x in (root, cnf)))
    require(re.fullmatch(r"[A-Za-z0-9_]+", db))
    ssh = SSH + ["-p", str(int(cfg.get("ssh_port", 22)))]
    sync = ["rsync", "-rltpD", "--checksum", "--delete", "--exclude-from", str(BASE / "excludes.txt"),
            "-e", shlex.join(ssh)]
    paths = [peer + ":" + root.rstrip("/") + "/", str(site) + "/"]
    run(sync + paths)
    for name in (".env", "ads.txt", "bootstrap.php", "public/index.php", "public/.htaccess"):
        require((site / name).is_file() and (site / name).stat().st_size)
    for name in ("app", "config", "public", "bin", "vendor", "storage/uploads", "storage/private"):
        require((site / name).is_dir())
    stage = "Datenbankexport"
    env_file = site / ".env"
    require(not env_file.is_symlink())
    names = [v.strip().removeprefix('"').removesuffix('"') for line in env_file.read_text().splitlines()
             for k, sep, v in [line.partition("=")] if sep and k.strip() == "DB_NAME"]
    require(names and names[-1] == db)
    client = cfg.get("sql_client", "mariadb")
    dump = cfg.get("sql_dump", "mariadb-dump")
    require(client in ("mysql", "mariadb") and dump in ("mysqldump", "mariadb-dump"))
    def remote(argv, **kwargs):
        return run(ssh + [peer, shlex.join(argv)], **kwargs)
    auth = "--defaults-file=" + cnf
    def query(statement):
        return remote([client, auth, "-NB", "-e", statement, db]).decode().splitlines()
    tables, views = set(), set()
    for row in query("SELECT HEX(TABLE_NAME),TABLE_TYPE,COALESCE(ENGINE,'') "
                     "FROM information_schema.tables WHERE TABLE_SCHEMA=DATABASE()"):
        name, kind, engine = row.split("\t")
        require(kind == "VIEW" or (kind == "BASE TABLE" and engine == "InnoDB"))
        (views if kind == "VIEW" else tables).add(bytes.fromhex(name))
    require(tables)
    with (DATA / "database.sql").open("xb") as sql:
        remote([dump, auth, "--single-transaction", "--quick", "--skip-lock-tables", "--skip-force",
                "--comments", "--quote-names", "--where=1", "--routines", "--triggers",
                "--events" if events else "--skip-events", "--hex-blob", "--order-by-primary",
                "--skip-dump-date", db], out=sql)
    empty = validate_dump(DATA / "database.sql", tables, views)
    # Check only apparent empty tables, without counting busy tables outside the dump transaction.
    # If a formerly empty table just received its first row, reject conservatively and retry later.
    if empty:
        checks = ["SELECT EXISTS(SELECT 1 FROM `" + name.decode().replace("`", "``") + "`)"
                  for name in sorted(empty)]
        require(query(" UNION ALL ".join(checks)) == ["0"] * len(checks))
    if events:
        info["database_events"] = "gesichert"
    stage = "Dateiabgleich"
    require(not run(sync + ["--dry-run", "--itemize-changes"] + paths).strip())
    files = inventory(DATA)
    manifest = DATA / "manifest.json"
    manifest.write_text(json.dumps({"version": 1, "captured": now().isoformat(), "files": files,
                                    **{k: info[k] for k in ("database_events", "decision_by",
                                                            "event_scope_note") if k in info}},
                                   ensure_ascii=True, sort_keys=True))
    info.update(bytes=sum(v[0] for v in files.values()), files=len(files), sha256=digest(manifest),
                components=["website", "database.sql", "manifest.json"])


def candidate(target, tag):
    snaps = json.loads(repo(target, "snapshots", "--host", HOST, "--tag", tag, "--json"))
    require(len(snaps) == 1)
    return snaps[0]["id"]


def backup():
    global stage
    stage = "Event-Konfiguration"
    events = event_policy()
    stage = "Repository-Zuordnung"
    for target in ("local", "cloud"):
        identify(target)
    require(cfg["local_id"] != cfg["cloud_id"])
    if DATA.exists():  # Dedicated private staging, e.g. after power loss
        shutil.rmtree(DATA)
    try:
        capture(events)
        tag = "pending-" + uuid.uuid4().hex
        stage = "Lokaler Snapshot"
        repo("local", "backup", "--host", HOST, "--tag", tag, ".")
        local = candidate("local", tag)
        stage = "Externe Kopie"
        repo("cloud", "copy", "--from-repo", cfg["local"], "--from-password-file",
             str(CONFIG / "local.password"), local)
        cloud = candidate("cloud", tag)
        stage = "Repository-Prüfung"
        maintenance = STATE / "maintenance.json"
        history = json.loads(maintenance.read_text()) if maintenance.exists() else {}
        due = now().timestamp() - history.get("time", 0) >= 7 * 86400
        subset = history.get("next", 1)
        for target, snap in (("local", local), ("cloud", cloud)):
            opts = ["--read-data"] if target == "local" else ["--read-data-subset", f"{subset}/4"]
            repo(target, "check", *(opts if due else []))
            require(hashlib.sha256(repo(target, "dump", snap, "/manifest.json")).hexdigest() == info["sha256"])
        info["cloud_verified"] = True
        stage = "Freigabe"
        for target, snap in (("local", local), ("cloud", cloud)):
            repo(target, "tag", "--set", READY, snap)
        stage = "GFS-Aufbewahrung"
        for target in ("local", "cloud"):
            repo(target, "forget", "--host", HOST, "--tag", READY, "--group-by", "host",
                 "--keep-daily", "7", "--keep-weekly", "4", "--keep-monthly", "12")
        if due:
            stage = "Repository-Bereinigung"
            for target in ("local", "cloud"):
                repo(target, "prune", "--max-repack-size", "512M")
            temp = maintenance.with_suffix(".new")
            temp.write_text(json.dumps({"time": now().timestamp(), "next": subset % 4 + 1}))
            temp.replace(maintenance)
    finally:
        if DATA.exists():
            shutil.rmtree(DATA)


def restore(target, ident):
    global stage
    stage = "Wiederherstellung"
    require(target in ("local", "cloud") and re.fullmatch("[a-f0-9]{64}", ident))
    identify(target)
    snaps = json.loads(repo(target, "snapshots", "--host", HOST, "--tag", READY, "--json"))
    require(any(s["id"] == ident for s in snaps))
    dest = Path("/restore") / ident
    dest.mkdir(mode=0o700)  # never merge with old or partially restored files
    repo(target, "restore", ident, "--target", str(dest))
    require(inventory(dest) == json.loads((dest / "manifest.json").read_text())["files"])


def alert():
    conf = json.loads((CONFIG / "mail.json").read_text())
    msg = EmailMessage()
    msg["From"], msg["To"] = conf["from"], conf["to"]
    msg["Subject"] = "Land & Stand: Sicherung kontrollieren"
    msg.set_content("Vorgang fehlgeschlagen: " + stage + ". Bitte QNAP-Laufstatus prüfen.")
    with smtplib.SMTP_SSL(conf["host"], conf.get("port", 465), timeout=20,
                          context=ssl.create_default_context()) as smtp:
        if conf.get("user"):
            smtp.login(conf["user"], conf["password"])
        smtp.send_message(msg)


def main():
    global cfg, stage
    os.umask(0o077)
    info.update(start=now().isoformat(), status="Fehler", cloud_verified=False)
    if sys.argv[1:] == ["backup"] and os.environ.get("LANDSTAND_DATABASE_EVENTS") == "false":
        # Also disclose configured scope on errors before acquisition (e.g. an occupied lock).
        info.update(database_events="nicht gesichert", event_scope_note=OWNER_NOTE)
    try:
        cfg = json.loads((CONFIG / "backup.json").read_text())
        stage = "Laufsperre"
        with (STATE / "backup.lock").open("a") as lock:
            fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
            if sys.argv[1:] == ["backup"]:
                backup()
            elif len(sys.argv) == 4 and sys.argv[1] == "restore":
                restore(*sys.argv[2:])
            elif len(sys.argv) == 3 and sys.argv[1] == "list" and sys.argv[2] in ("local","cloud"):
                identify(sys.argv[2])
                for s in json.loads(repo(sys.argv[2], "snapshots", "--host", HOST, "--tag", READY, "--json")):
                    print(s["time"], s["id"])
            else:
                raise ValueError("usage")
        info["status"] = "OK"
        return 0
    except Exception:
        info["phase"] = stage
        try:
            alert()
            info["alarm"] = "gesendet"
        except Exception:
            info["alarm"] = "fehlgeschlagen"
        return 1
    finally:
        info["end"] = now().isoformat()
        record = json.dumps(info)
        print(record, flush=True)
        with (STATE / "runs.jsonl").open("a") as log:
            log.write(record + "\n")


if __name__ == "__main__":
    def stop(*_):
        raise RuntimeError("terminated")
    signal.signal(signal.SIGTERM, stop)
    sys.exit(main())

