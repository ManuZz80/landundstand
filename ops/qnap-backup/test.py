"""Isolated integration suite. Only run via the disposable, network-none QA image."""
import contextlib
import datetime as dt
import io
import json
import os
from pathlib import Path
import secrets
import shutil
import socketserver
import ssl
import subprocess as sp
import sys
import threading
import time
from unittest.mock import patch

import backup as b
import restore_audit as audit

def cmd(*args, data=None, cwd=None):
    return sp.run(args, cwd=cwd, input=data, stdout=sp.PIPE, stderr=sp.PIPE, check=True, timeout=90).stdout


def sql(query):
    return cmd("mariadb", "-NB", "-e", query).decode().strip()


def write(name, value, mode=0o600):
    p = Path(name)
    p.parent.mkdir(parents=True, exist_ok=True)
    p.write_text(value)
    p.chmod(mode)


def runtime_identity_regression():
    def demote():
        os.setgid(42424)
        os.setuid(42424)

    result = sp.run(
        ["/opt/backup/entrypoint.sh", "python3", "/opt/backup/test_runtime_identity.py"],
        stdout=sp.PIPE, stderr=sp.PIPE, timeout=15, check=False, preexec_fn=demote,
    )
    assert result.returncode == 0, result.stderr.decode(errors="replace")
    print(result.stdout.decode().strip(), flush=True)


def mail_sink():
    # Loopback-only TLS SMTP sink. Nothing leaves the disposable container.
    cmd("openssl","req","-new","-x509","-newkey","rsa:2048","-nodes",
        "-keyout","/tmp/mail.key","-out","/tmp/mail.crt","-days","1","-subj","/CN=localhost",
        "-addext","subjectAltName=DNS:localhost")
    tls = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
    tls.load_cert_chain("/tmp/mail.crt","/tmp/mail.key")
    os.environ["SSL_CERT_FILE"] = "/tmp/mail.crt"
    messages = []
    class Sink(socketserver.StreamRequestHandler):
        def handle(self):
            self.wfile.write(b"220 test\r\n")
            while line := self.rfile.readline():
                verb = line.split()[0].upper()
                if verb == b"QUIT":
                    self.wfile.write(b"221 bye\r\n")
                    break
                if verb == b"DATA":
                    self.wfile.write(b"354 data\r\n")
                    body = []
                    while (line := self.rfile.readline()) and line != b".\r\n":
                        body.append(line)
                    messages.append(b"".join(body))
                self.wfile.write(b"250 ok\r\n")
    server = socketserver.TCPServer(("127.0.0.1",0),Sink)
    server.socket = tls.wrap_socket(server.socket,server_side=True)
    threading.Thread(target=server.serve_forever,daemon=True).start()
    write("/settings/mail.json", json.dumps({"host":"localhost","port":server.server_address[1],
          "from":"fixture@example.invalid","to":"admin@example.invalid"}))
    return messages


def prepare():
    for path in ("/settings", "/state", "/restore", "/drive", "/run/sshd", "/run/mysqld"):
        Path(path).mkdir(exist_ok=True)
    shutil.chown("/run/mysqld", user="mysql")
    sp.Popen(["mariadbd", "--user=mysql", "--skip-networking"], stderr=sp.DEVNULL)
    for _ in range(120):
        if sp.run(["mariadb-admin","ping"], capture_output=True).returncode == 0:
            break
        time.sleep(.25)
    sql("CREATE DATABASE source; CREATE TABLE source.files (name varchar(100) PRIMARY KEY) ENGINE=InnoDB; "
        "INSERT INTO source.files VALUES ('synthetic.bin'); CREATE VIEW source.photos AS SELECT name FROM source.files; "
        "CREATE PROCEDURE source.total() SELECT COUNT(*) FROM source.files")
    write("/root/.fixture.cnf", "[client]\nuser=root\n")
    cmd("ssh-keygen", "-q", "-t", "ed25519", "-N", "", "-f", "/settings/ssh_key")
    write("/root/.ssh/authorized_keys", Path("/settings/ssh_key.pub").read_text())
    cmd("ssh-keygen", "-A")
    cmd("/usr/sbin/sshd")
    write("/settings/known_hosts", "localhost " + Path("/etc/ssh/ssh_host_ed25519_key.pub").read_text())
    web = Path("/web")
    if Path("/sample/bootstrap.php").is_file():
        shutil.copytree("/sample", web)
    else:
        for name in ("public/index.php", "public/.htaccess", "bootstrap.php", "app/a.php", "bin/a.php",
                     "config/a.php", "vendor/a.php"):
            write(web / name, "example")
    write(web / ".env", "DB_NAME=source\n")
    write(web / "ads.txt", "fixture")
    write(web / "storage/private/proof", "fixture-private")
    write(web / "storage/imports/input", "fixture-import")
    write(web / "storage/cache/no", "excluded")
    p = web / "storage/uploads/synthetic.bin"
    p.parent.mkdir(exist_ok=True)
    p.write_bytes(secrets.token_bytes(1024*1024))
    cfg = dict(local="/repo", cloud="rclone:qa:/drive/repo", ssh_target="root@localhost",
               web_root="/web", remote_cnf="/root/.fixture.cnf", database="source", command_seconds=180)
    b.cfg = cfg
    write("/drive/rclone.conf", "[qa]\ntype = local\n")
    for t in ("local","cloud"):
        write("/settings/" + t + ".password", secrets.token_hex(32))
        init = ["init"] if t == "local" else ["init", "--from-repo", cfg["local"],
                "--from-password-file", "/settings/local.password", "--copy-chunker-params"]
        b.repo(t,*init)
        cfg[t+"_id"] = json.loads(b.repo(t,"cat","config"))["id"]
    save()


def save():
    write("/settings/backup.json", json.dumps(b.cfg))


def worker(*args, expected=0):
    proc = sp.run(["python3", "/opt/backup/backup.py", *args], capture_output=True, timeout=300)
    record = json.loads(proc.stdout.splitlines()[-1])
    assert proc.returncode == expected, (args[0], record.get("phase"))
    return record


def snaps(t):
    return json.loads(b.repo(t,"snapshots","--host",b.HOST,"--tag",b.READY,"--json")) or []


def drill(t, snap):
    record = worker("restore", t, snap["id"])
    path = Path("/restore") / snap["id"]
    sql("DROP DATABASE IF EXISTS drill; CREATE DATABASE drill")
    with (path / "database.sql").open("rb") as dump:
        sp.run(["mariadb","drill"], stdin=dump, check=True, capture_output=True, timeout=90)
    assert sql("CALL drill.total()") == "1"
    filename = sql("SELECT name FROM drill.photos")
    assert b.digest(path/"website/storage/uploads"/filename) == b.digest(Path("/web/storage/uploads")/filename)
    assert (path/"website/storage/private/proof").read_text() == "fixture-private"
    assert (path/"website/storage/imports/input").read_text() == "fixture-import"
    assert not (path/"website/storage/cache/no").exists()
    assert (path/"website/.env").read_text() == Path("/web/.env").read_text()
    return path


def suite():
    prepare()
    messages = mail_sink()
    assert worker("backup")["cloud_verified"]
    first_local = snaps("local")[0]
    first_cloud = snaps("cloud")[0]
    local_stats = audit.repository_stats(Path("/settings"), "local", first_local["id"])
    cloud_stats = audit.repository_stats(Path("/settings"), "cloud", first_cloud["id"])
    assert local_stats == cloud_stats and local_stats["total_size"] > 0
    origin = drill("local", snaps("local")[0])
    cloud_origin = drill("cloud", snaps("cloud")[0])
    shutil.rmtree(cloud_origin)
    independent_time = (b.now() + dt.timedelta(seconds=30)).strftime("%Y-%m-%d %H:%M:%S")
    independent = json.loads(cmd("restic", "-r", b.cfg["cloud"], "-p", "/settings/cloud.password",
                                 "backup", "--host", b.HOST, "--tag", b.READY,
                                 "--time", independent_time, "--json", ".", cwd=origin))
    paired = audit.select_repository_pair(Path("/settings"), Path("/state"))
    assert paired["local_id"] == first_local["id"]
    assert paired["cloud_id"] == independent["snapshot_id"] != paired["local_id"]
    cmd("restic", "-r", b.cfg["cloud"], "-p", "/settings/cloud.password",
        "forget", independent["snapshot_id"])
    print("PASS: different repository snapshot IDs paired by verified manifest", flush=True)
    today = b.now().date()
    ages = list(range(1,10)) + [15,22,29,36] + list(range(42,452,32))
    days = [today-dt.timedelta(days=i) for i in ages]
    def packed():
        return sum(p.stat().st_size for p in Path("/repo/data").rglob("*") if p.is_file())
    baseline_bytes = packed()
    # Backdate complete, individually identifiable fixtures; use the real GFS implementation below.
    for date in days:
        marker = origin/"website/storage/private/history-marker.txt"
        marker.write_text(date.isoformat())
        manifest = origin/"manifest.json"
        m = json.loads(manifest.read_text())
        m["files"]["website/storage/private/history-marker.txt"] = [marker.stat().st_size,b.digest(marker)]
        manifest.write_text(json.dumps(m))
        cmd("restic", "-r", "/repo", "-p", "/settings/local.password", "backup", "--host",b.HOST,
            "--time", str(date)+" 12:00:00", "--tag", b.READY, ".", cwd=origin)
    history_bytes = packed()
    assert history_bytes < baseline_bytes * 2, "historical snapshots must reuse file content"
    b.repo("cloud","copy","--from-repo","/repo","--from-password-file","/settings/local.password",
           "--tag", b.READY)
    before = {t:{s["id"] for s in snaps(t)} for t in ("local","cloud")}
    def unchanged():
        assert all(before[t] == {s["id"] for s in snaps(t)} for t in before)
        assert not b.DATA.exists()
    # Failed SSH connection, non-zero partial dump and unsupported storage engine.
    b.cfg["ssh_port"] = 2222
    save()
    assert worker("backup",expected=1)["phase"] == "Dateiabruf"
    assert messages and b"admin@example.invalid" in messages[-1] and b"Dateiabruf" in messages[-1]
    del b.cfg["ssh_port"]
    b.cfg["sql_dump"] = "mysqldump"
    write("/usr/local/bin/mysqldump", "#!/bin/sh\nprintf partial\nexit 3\n", 0o755)
    save()
    assert worker("backup",expected=1)["phase"] == "Datenbankexport"
    unchanged()
    # Cut an established SSH stream during the export, not just an initial refusal.
    write("/usr/local/bin/mysqldump", "#!/bin/sh\nprintf partial\nkill -KILL \"$PPID\"\nexit 1\n", 0o755)
    assert worker("backup",expected=1)["phase"] == "Datenbankexport"
    del b.cfg["sql_dump"]
    save()
    unchanged()
    sql("CREATE TABLE source.unsupported (id int) ENGINE=MyISAM")
    assert worker("backup",expected=1)["phase"] == "Datenbankexport"
    sql("DROP TABLE source.unsupported")
    unchanged()
    original = b.repo
    def failcopy(t,*args):
        if args[0] == "copy":
            # Real copy against an unavailable rclone backend.
            with patch.dict(os.environ, RCLONE_CONFIG="/does-not-exist"):
                return original(t,*args)
        return original(t,*args)
    for fault, phase in [(failcopy,"Externe Kopie"),
                         (lambda t,*a: b"wrong" if t == "cloud" and a[0]=="dump" else original(t,*a),
                          "Repository-Prüfung")]:
        with patch.object(b,"repo",fault), patch.object(sys,"argv",["worker","backup"]), patch.object(b,"alert") as alarm:
            b.info.clear()
            with contextlib.redirect_stdout(io.StringIO()):
                assert b.main() == 1
            assert b.info["phase"] == phase
            alarm.assert_called_once()
        unchanged()
    # A lasting file change after the SQL stream invalidates the capture.
    old_run = b.run
    photo = Path("/web/storage/uploads/synthetic.bin")
    content = photo.read_bytes()
    def moving(args, **kwargs):
        result = old_run(args, **kwargs)
        if kwargs.get("out") is not None:
            photo.write_bytes(content + b"x")
        return result
    try:
        with patch.object(b,"run",moving), patch.object(sys,"argv",["worker","backup"]):
            b.info.clear()
            with contextlib.redirect_stdout(io.StringIO()):
                assert b.main() == 1 and b.info["phase"] == "Dateiabgleich"
    finally:
        photo.write_bytes(content)
    unchanged()
    with (Path("/state")/"backup.lock").open("a") as lock:
        b.fcntl.flock(lock,b.fcntl.LOCK_EX)
        assert worker("backup",expected=1)["phase"] == "Laufsperre"
    unchanged()
    Path("/state/maintenance.json").unlink()
    assert worker("backup")["cloud_verified"]
    # Reference calendar independent from restic: latest date in each occupied period.
    ordered = sorted({today,*days},reverse=True)
    def recent(key,n):
        chosen = {}
        for d in ordered:
            chosen.setdefault(key(d),d)
        return set(list(chosen.values())[:n])
    daily = set(ordered[:7])
    weekly = recent(lambda d:d.isocalendar()[:2],4)
    monthly = recent(lambda d:(d.year,d.month),12)
    assert len(monthly)==12 and len(weekly)==4
    for t in ("local","cloud"):
        actual = {dt.datetime.fromisoformat(s["time"]).astimezone().date():s for s in snaps(t)}
        assert set(actual)==daily|weekly|monthly and len(snaps(t))==len(actual)
        for d in (today, min(weekly-daily), min(monthly-weekly-daily)):
            dest = drill(t,actual[d])
            if d != today:
                assert (dest/"website/storage/private/history-marker.txt").read_text()==str(d)
            shutil.rmtree(dest)
    assert not b.DATA.exists()
    print(f"MEASURE: initial_pack_bytes={baseline_bytes} history_pack_bytes={history_bytes} historical_captures={len(days)}")
    print("PASS: SSH, MariaDB, local and rclone repositories, failures, lock, GFS calendar, six restore/import drills", flush=True)


def consecutive_days():
    """Eight complete acquisitions, including changes/deletions and transactional writes."""
    prepare()
    sql("CREATE TABLE source.a (n int) ENGINE=InnoDB; CREATE TABLE source.b LIKE source.a; "
        "INSERT INTO source.a VALUES (0); INSERT INTO source.b VALUES (0)")
    stopped = threading.Event()
    writer_errors = []
    def transactions():
        try:
            while not stopped.wait(.07):
                sql("START TRANSACTION; UPDATE source.a SET n=n+1; UPDATE source.b SET n=n+1; COMMIT")
        except Exception as exc:
            writer_errors.append(type(exc).__name__)
    writer = threading.Thread(target=transactions)
    writer.start()
    real = b.repo
    days = [b.now().date()-dt.timedelta(days=n) for n in reversed(range(8))]
    try:
        for i, day in enumerate(days):
            def dated(t,*args):
                if args[0]=="backup":
                    args = (*args[:-1],"--time",str(day)+" 03:00:00",args[-1])
                return real(t,*args)
            name = f"photo-{i}"
            write("/web/storage/uploads/"+name,str(day))
            if i:
                Path("/web/storage/uploads/photo-"+str(i-1)).unlink()
            sql(f"UPDATE source.files SET name='{name}'")
            with patch.object(b,"repo",dated), patch.object(sys,"argv",["worker","backup"]):
                b.info.clear()
                with contextlib.redirect_stdout(io.StringIO()):
                    assert b.main()==0 and b.info["cloud_verified"], b.info.get("phase")
    finally:
        stopped.set()
        writer.join()
    assert not writer_errors
    for target in ("local","cloud"):
        points = {dt.datetime.fromisoformat(s["time"]).astimezone().date():s["id"] for s in snaps(target)}
        assert set(days[-7:]) <= points.keys()
        for day in (days[-7], days[-1]):
            ident = points[day]
            worker("restore",target,ident)
            root = Path("/restore")/ident
            sql("DROP DATABASE IF EXISTS drill; CREATE DATABASE drill")
            with (root/"database.sql").open("rb") as dump:
                sp.run(["mariadb","drill"],stdin=dump,check=True,capture_output=True,timeout=90)
            assert sql("SELECT a.n=b.n AND a.n>0 FROM drill.a a, drill.b b") == "1"
            photos = list((root/"website/storage/uploads").glob("photo-*"))
            assert len(photos)==1 and photos[0].name==sql("SELECT name FROM drill.photos")
            assert photos[0].read_text()==str(day)
    print("PASS: eight complete incremental daily runs; SQL consistency under writes; changed and removed uploads")


if __name__ == "__main__":
    runtime_identity_regression()
    (consecutive_days if sys.argv[1:]==["--week"] else suite)()

