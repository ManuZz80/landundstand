"""Read-only checks used by the QNAP production restore drill."""
from __future__ import annotations

import argparse
import datetime as dt
import hashlib
import json
import os
from pathlib import Path
import pwd
import re
import shutil
import smtplib
import ssl
import subprocess
import sys
import time


REQUIRED_FILES = (
    "website/.env",
    "website/ads.txt",
    "website/bootstrap.php",
    "website/public/index.php",
    "website/public/.htaccess",
    "database.sql",
)
REQUIRED_DIRECTORIES = (
    "website/app",
    "website/bin",
    "website/config",
    "website/public",
    "website/storage/uploads",
    "website/storage/private",
    "website/vendor",
)
IMAGE_SUFFIXES = {".avif", ".gif", ".jpeg", ".jpg", ".png", ".svg", ".webp"}


def require(condition: bool, message: str) -> None:
    if not condition:
        raise ValueError(message)


def repository_read(command: list[str], timeout: int, label: str) -> bytes:
    """Retry bounded, read-only repository operations after transient failures."""
    for attempt in range(3):
        result = subprocess.run(command, stdout=subprocess.PIPE, stderr=subprocess.DEVNULL,
                                timeout=timeout, check=False)
        if result.returncode == 0:
            return result.stdout
        if attempt < 2:
            time.sleep(2 ** attempt)
    raise ValueError(f"repository read: {label}")


def digest(path: Path) -> str:
    with path.open("rb") as stream:
        return hashlib.file_digest(stream, "sha256").hexdigest()


def inventory(root: Path) -> dict[str, list[object]]:
    result: dict[str, list[object]] = {}
    for directory, directories, files in os.walk(root, onerror=lambda error: (_ for _ in ()).throw(error)):
        for name in directories + files:
            path = Path(directory) / name
            require(not path.is_symlink(), "link in restore")
            require(path.is_dir() or path.is_file(), "special file in restore")
        for name in files:
            path = Path(directory) / name
            key = path.relative_to(root).as_posix()
            if key != "manifest.json":
                result[key] = [path.stat().st_size, digest(path)]
    return result


def verify_files(root: Path) -> dict[str, object]:
    root = root.resolve(strict=True)
    manifest_path = root / "manifest.json"
    require(manifest_path.is_file(), "manifest missing")
    manifest = json.loads(manifest_path.read_text(encoding="utf-8"))
    require(manifest.get("version") == 1, "manifest version")
    expected = manifest.get("files")
    require(isinstance(expected, dict) and expected, "manifest inventory")
    for key, value in expected.items():
        require(isinstance(key, str) and key and not key.startswith("/"), "manifest path")
        require(".." not in Path(key).parts, "manifest traversal")
        require(isinstance(value, list) and len(value) == 2, "manifest record")
        require(type(value[0]) is int and value[0] >= 0, "manifest size")
        require(isinstance(value[1], str) and re.fullmatch(r"[a-f0-9]{64}", value[1]) is not None,
                "manifest digest")
    actual = inventory(root)
    require(actual == expected, "manifest mismatch")
    for name in REQUIRED_FILES:
        require((root / name).is_file() and (root / name).stat().st_size > 0, "required file missing")
    for name in REQUIRED_DIRECTORIES:
        require((root / name).is_dir(), "required directory missing")
    uploads = [name for name in actual if name.startswith("website/storage/uploads/")]
    images = [name for name in actual if Path(name).suffix.lower() in IMAGE_SUFFIXES]
    require(uploads, "no restored upload")
    require(images, "no restored image")
    return {
        "status": "OK",
        "manifest_sha256": digest(manifest_path),
        "logical_files": len(actual),
        "logical_bytes": sum(value[0] for value in actual.values()),
        "upload_files": len(uploads),
        "image_files": len(images),
        "protected_configuration": True,
        "database_dump": True,
    }


def verify_state(state_dir: Path, snapshot_date: str, expected_files: int | None,
                 expected_bytes: int | None, manifest_path: Path | None = None) -> dict[str, object]:
    wanted = dt.date.fromisoformat(snapshot_date)
    manifest_sha256 = None
    if manifest_path is not None:
        manifest = json.loads(manifest_path.read_text(encoding="utf-8"))
        records = manifest.get("files")
        require(isinstance(records, dict) and records, "comparison manifest")
        expected_files = len(records)
        expected_bytes = sum(record[0] for record in records.values())
        manifest_sha256 = digest(manifest_path)
    runs = state_dir / "runs.jsonl"
    require(runs.is_file(), "run log missing")
    matches = []
    for line in runs.read_text(encoding="utf-8").splitlines():
        try:
            item = json.loads(line)
            started = dt.datetime.fromisoformat(item["start"])
        except (ValueError, KeyError, TypeError, json.JSONDecodeError):
            continue
        same_run = item.get("sha256") == manifest_sha256 if manifest_sha256 else started.date() == wanted
        if same_run and item.get("status") == "OK" and item.get("cloud_verified") is True:
            if item.get("components") == ["website", "database.sql", "manifest.json"]:
                matches.append((started, item))
    require(matches, "verified backup run missing")
    _, item = max(matches, key=lambda pair: pair[0])
    require(expected_files is None or item.get("files") == expected_files, "run file count")
    require(expected_bytes is None or item.get("bytes") == expected_bytes, "run byte count")
    require(re.fullmatch(r"[a-f0-9]{64}", str(item.get("sha256", ""))) is not None,
            "run manifest digest")
    if manifest_path is not None:
        require(manifest_sha256 == item["sha256"], "run manifest comparison")
    return {
        "status": "OK",
        "start": item["start"],
        "cloud_verified": True,
        "logical_files": item.get("files"),
        "logical_bytes": item.get("bytes"),
        "components": item["components"],
        "manifest_sha256": item["sha256"],
    }


def verify_notification(settings_dir: Path, smtp_login: bool) -> dict[str, object]:
    path = settings_dir / "mail.json"
    require(path.is_file(), "mail configuration missing")
    require(path.stat().st_mode & 0o077 == 0, "mail configuration permissions")
    conf = json.loads(path.read_text(encoding="utf-8"))
    for key in ("host", "from", "to"):
        require(isinstance(conf.get(key), str) and conf[key].strip(), "mail configuration field")
    require(not conf["host"].endswith(".invalid"), "placeholder mail host")
    require("@" in conf["from"] and "@" in conf["to"], "mail address")
    port = conf.get("port", 465)
    require(type(port) is int and 1 <= port <= 65535, "mail port")
    user = conf.get("user")
    if user:
        require(isinstance(conf.get("password"), str) and conf["password"], "mail password")
    authenticated = False
    if smtp_login:
        context = ssl.create_default_context()
        with smtplib.SMTP_SSL(conf["host"], port, timeout=20, context=context) as smtp:
            if user:
                smtp.login(user, conf["password"])
                authenticated = True
            else:
                smtp.noop()
    return {
        "status": "OK",
        "configuration_valid": True,
        "tls_connection_tested": smtp_login,
        "authentication_tested": smtp_login and bool(user),
        "authentication_successful": authenticated if user and smtp_login else None,
        "message_sent": False,
    }


def verify_configuration(settings_dir: Path, drive_dir: Path) -> dict[str, object]:
    config_path = settings_dir / "backup.json"
    require(config_path.is_file(), "backup configuration missing")
    require(config_path.stat().st_mode & 0o077 == 0, "backup configuration permissions")
    cfg = json.loads(config_path.read_text(encoding="utf-8"))
    require(cfg.get("web_root") == "/home/www/landundstand.de", "production web root")
    require(cfg.get("database") == "web45_db13", "production database")
    require(cfg.get("local") == "/repository", "local repository path")
    require(isinstance(cfg.get("cloud"), str) and cfg["cloud"].startswith("rclone:"),
            "cloud repository path")
    for target in ("local", "cloud"):
        require(re.fullmatch(r"[a-f0-9]{64}", str(cfg.get(f"{target}_id", ""))) is not None,
                "repository id")
        secret = settings_dir / f"{target}.password"
        require(secret.is_file() and secret.stat().st_mode & 0o077 == 0, "repository password")
    require(cfg["local_id"] != cfg["cloud_id"], "separate repositories")
    require(os.environ.get("LANDSTAND_DATABASE_EVENTS") == "false", "database event setting")
    ssh_key = settings_dir / "ssh_key"
    require(ssh_key.is_file() and ssh_key.stat().st_mode & 0o077 == 0, "ssh key")
    known_hosts = settings_dir / "known_hosts"
    require(known_hosts.is_file() and known_hosts.stat().st_size > 0, "known hosts")
    rclone = drive_dir / "rclone.conf"
    require(rclone.is_file() and rclone.stat().st_mode & 0o077 == 0, "rclone configuration")
    return {"status": "OK", "production_web_root": True, "production_database": True,
            "separate_repository_ids": True, "credentials_protected": True,
            "database_events_disabled": True}


def verify_preflight(settings_dir: Path, drive_dir: Path, cron_path: Path) -> dict[str, object]:
    """Collect every local prerequisite error before starting an expensive restore."""
    issues: list[str] = []
    runtime_uid = os.getuid()

    try:
        pwd.getpwuid(runtime_uid)
    except KeyError:
        issues.append("runtime_user_missing")

    def private_file(path: Path, label: str) -> bool:
        if not path.is_file():
            issues.append(f"{label}_missing")
            return False
        stat = path.stat()
        if stat.st_mode & 0o077:
            issues.append(f"{label}_permissions")
        if stat.st_uid != runtime_uid:
            issues.append(f"{label}_owner")
        if stat.st_size == 0:
            issues.append(f"{label}_empty")
        return True

    config_path = settings_dir / "backup.json"
    cfg: dict[str, object] = {}
    if private_file(config_path, "backup_configuration"):
        try:
            loaded = json.loads(config_path.read_text(encoding="utf-8"))
            if isinstance(loaded, dict):
                cfg = loaded
            else:
                issues.append("backup_configuration_format")
        except (OSError, ValueError):
            issues.append("backup_configuration_format")
    if cfg:
        if cfg.get("web_root") != "/home/www/landundstand.de":
            issues.append("production_web_root")
        if cfg.get("database") != "web45_db13":
            issues.append("production_database")
        if cfg.get("local") != "/repository":
            issues.append("local_repository_path")
        if not isinstance(cfg.get("cloud"), str) or not str(cfg["cloud"]).startswith("rclone:"):
            issues.append("cloud_repository_path")
        peer = cfg.get("ssh_target")
        if not isinstance(peer, str) or re.fullmatch(r"[a-zA-Z0-9_][\w.-]*@[a-zA-Z0-9][\w.-]*", peer) is None:
            issues.append("ssh_target")
        remote_cnf = cfg.get("remote_cnf")
        if not isinstance(remote_cnf, str) or not remote_cnf.startswith("/") or ".." in Path(remote_cnf).parts:
            issues.append("remote_database_configuration")
        ids: dict[str, str] = {}
        for target in ("local", "cloud"):
            value = str(cfg.get(f"{target}_id", ""))
            if re.fullmatch(r"[a-f0-9]{64}", value) is None:
                issues.append(f"{target}_repository_id")
            else:
                ids[target] = value
        if len(ids) == 2 and ids["local"] == ids["cloud"]:
            issues.append("separate_repositories")
    for target in ("local", "cloud"):
        private_file(settings_dir / f"{target}.password", f"{target}_repository_password")
    private_file(settings_dir / "ssh_key", "ssh_key")
    known_hosts = settings_dir / "known_hosts"
    if not known_hosts.is_file() or known_hosts.stat().st_size == 0:
        issues.append("known_hosts_missing")
    private_file(drive_dir / "rclone.conf", "rclone_configuration")
    if os.environ.get("LANDSTAND_DATABASE_EVENTS") != "false":
        issues.append("database_event_setting")

    mail_path = settings_dir / "mail.json"
    mail: dict[str, object] = {}
    if private_file(mail_path, "mail_configuration"):
        try:
            loaded = json.loads(mail_path.read_text(encoding="utf-8"))
            if isinstance(loaded, dict):
                mail = loaded
            else:
                issues.append("mail_configuration_format")
        except (OSError, ValueError):
            issues.append("mail_configuration_format")
    if mail:
        if any(not isinstance(mail.get(key), str) or not str(mail[key]).strip()
               for key in ("host", "from", "to")):
            issues.append("mail_configuration_fields")
        elif str(mail["host"]).endswith(".invalid"):
            issues.append("mail_configuration_placeholder")
        if "@" not in str(mail.get("from", "")) or "@" not in str(mail.get("to", "")):
            issues.append("mail_addresses")
        port = mail.get("port", 465)
        if type(port) is not int or not 1 <= port <= 65535:
            issues.append("mail_port")
        if mail.get("user") and not mail.get("password"):
            issues.append("mail_password")

    if not cron_path.is_file():
        issues.append("cron_source_missing")
    else:
        try:
            verify_cron(cron_path.read_text(encoding="utf-8", errors="replace"))
        except ValueError:
            issues.append("daily_0300_schedule")

    return {
        "status": "OK" if not issues else "FEHLER",
        "checks": issues,
        "configuration_valid": not issues,
        "runtime_identity": "OK" if "runtime_user_missing" not in issues else "FEHLER",
        "daily_0300_backup": "daily_0300_schedule" not in issues,
        "notification_configuration": not any(issue.startswith("mail_") for issue in issues),
    }


def verify_cron(text: str) -> dict[str, object]:
    found = False
    for raw in text.splitlines():
        line = raw.strip()
        if not line or line.startswith("#"):
            continue
        fields = line.split(None, 5)
        if len(fields) != 6 or fields[:5] != ["0", "3", "*", "*", "*"]:
            continue
        command = fields[5].lower()
        if all(token in command for token in ("docker", "compose", "worker", "backup")):
            found = True
            break
    require(found, "03:00 backup schedule missing")
    return {"status": "OK", "daily_0300_backup": True}


def select_snapshot_pair(local_snapshots: list[dict[str, object]],
                         cloud_snapshots: list[dict[str, object]],
                         successful_runs: list[dict[str, object]], manifest_hash) -> dict[str, object]:
    """Select the newest released local snapshot and its externally stored counterpart."""
    require(local_snapshots, "local snapshot missing")
    local = max(local_snapshots, key=lambda item: str(item.get("time", "")))
    checksum = manifest_hash("local", str(local["id"]))
    require(re.fullmatch(r"[a-f0-9]{64}", checksum) is not None, "local manifest digest")
    runs = [item for item in successful_runs if item.get("sha256") == checksum
            and item.get("status") == "OK" and item.get("cloud_verified") is True
            and item.get("components") == ["website", "database.sql", "manifest.json"]]
    require(len(runs) == 1, "verified backup run")
    matches = [item for item in cloud_snapshots
               if manifest_hash("cloud", str(item["id"])) == checksum]
    require(matches, "matching cloud manifest")
    cloud = max(matches, key=lambda item: str(item.get("time", "")))
    return {"local_id": local["id"], "local_time": local["time"],
            "cloud_id": cloud["id"], "cloud_time": cloud["time"],
            "manifest_sha256": checksum, "run_start": runs[0]["start"]}


def select_repository_pair(settings_dir: Path, state_dir: Path) -> dict[str, object]:
    cfg = json.loads((settings_dir / "backup.json").read_text(encoding="utf-8"))

    def call(target: str, *args: str) -> bytes:
        require(target in ("local", "cloud"), "repository target")
        command = ["restic", "-r", cfg[target], "-p", str(settings_dir / f"{target}.password"), *args]
        return repository_read(command, int(cfg.get("command_seconds", 10800)),
                               f"{target} {args[0]}")

    snapshots = {}
    for target in ("local", "cloud"):
        repository = json.loads(call(target, "cat", "config"))
        require(repository.get("id") == cfg.get(f"{target}_id"), "repository identity")
        snapshots[target] = json.loads(call(target, "snapshots", "--host", "landstand-webgo",
                                             "--tag", "gfs-verified", "--json"))

    runs = []
    for line in (state_dir / "runs.jsonl").read_text(encoding="utf-8").splitlines():
        try:
            item = json.loads(line)
        except json.JSONDecodeError:
            continue
        if isinstance(item, dict):
            runs.append(item)

    def manifest_hash(target: str, ident: str) -> str:
        require(re.fullmatch(r"[a-f0-9]{64}", ident) is not None, "snapshot id")
        data = call(target, "dump", ident, "/manifest.json")
        manifest = json.loads(data)
        require(manifest.get("version") == 1 and isinstance(manifest.get("files"), dict),
                "snapshot manifest")
        return hashlib.sha256(data).hexdigest()

    return select_snapshot_pair(snapshots["local"], snapshots["cloud"], runs, manifest_hash)


def repository_stats(settings_dir: Path, target: str, ident: str) -> dict[str, object]:
    require(target in ("local", "cloud"), "repository target")
    require(re.fullmatch(r"[a-f0-9]{64}", ident) is not None, "snapshot id")
    cfg = json.loads((settings_dir / "backup.json").read_text(encoding="utf-8"))
    password = settings_dir / f"{target}.password"
    base = ["restic", "-r", cfg[target], "-p", str(password)]

    def call(*args: str) -> bytes:
        return repository_read(base + list(args), int(cfg.get("command_seconds", 10800)),
                               f"{target} {args[0]}")

    repository = json.loads(call("cat", "config"))
    require(repository.get("id") == cfg.get(f"{target}_id"), "repository identity")
    snapshots = json.loads(call("snapshots", "--host", "landstand-webgo", "--tag", "gfs-verified", "--json"))
    require(any(item.get("id") == ident for item in snapshots), "released snapshot")
    stats = json.loads(call("stats", "--mode", "restore-size", "--json", ident))
    require(type(stats.get("total_size")) is int and stats["total_size"] > 0, "snapshot size")
    require(type(stats.get("total_file_count")) is int and stats["total_file_count"] > 0,
            "snapshot file count")
    return {"status": "OK", "total_size": stats["total_size"],
            "total_file_count": stats["total_file_count"]}


def verify_space(stats_path: Path, destination: Path, copies: int) -> dict[str, object]:
    require(copies >= 1, "restore copies")
    stats = json.loads(stats_path.read_text(encoding="utf-8"))
    size = stats.get("total_size")
    require(type(size) is int and size > 0, "restore size")
    free = shutil.disk_usage(destination).free
    reserve = max(512 * 1024 * 1024, size // 5)
    required = size * copies + reserve
    require(free >= required, "insufficient restore space")
    return {"status": "OK", "available_bytes": free, "required_bytes": required,
            "snapshot_bytes": size, "restore_copies": copies}


def cleanup_restore(path: Path, parent: Path) -> dict[str, object]:
    parent = parent.resolve(strict=True)
    path = path.resolve(strict=True)
    require(path.parent == parent, "cleanup parent")
    require(re.fullmatch(r"restore-audit-[0-9]{8}-[0-9]{6}", path.name) is not None, "cleanup name")
    require(not path.is_symlink() and path.is_dir(), "cleanup target")
    shutil.rmtree(path)
    return {"status": "OK", "restore_files_removed": True}


def output(value: dict[str, object]) -> None:
    print(json.dumps(value, ensure_ascii=True, sort_keys=True))


def main() -> int:
    parser = argparse.ArgumentParser()
    sub = parser.add_subparsers(dest="command", required=True)
    files = sub.add_parser("files")
    files.add_argument("root", type=Path)
    state = sub.add_parser("state")
    state.add_argument("--state", type=Path, default=Path("/state"))
    state.add_argument("--date", required=True)
    state.add_argument("--expected-files", type=int)
    state.add_argument("--expected-bytes", type=int)
    state.add_argument("--manifest", type=Path)
    notification = sub.add_parser("notification")
    notification.add_argument("--settings", type=Path, default=Path("/settings"))
    notification.add_argument("--smtp-login", action="store_true")
    configuration = sub.add_parser("configuration")
    configuration.add_argument("--settings", type=Path, default=Path("/settings"))
    configuration.add_argument("--drive", type=Path, default=Path("/drive"))
    preflight = sub.add_parser("preflight")
    preflight.add_argument("--settings", type=Path, default=Path("/settings"))
    preflight.add_argument("--drive", type=Path, default=Path("/drive"))
    preflight.add_argument("--cron", type=Path, required=True)
    cron = sub.add_parser("cron")
    cron.add_argument("input", type=Path)
    stats = sub.add_parser("stats")
    stats.add_argument("target", choices=("local", "cloud"))
    stats.add_argument("snapshot")
    stats.add_argument("--settings", type=Path, default=Path("/settings"))
    space = sub.add_parser("space")
    space.add_argument("--stats", type=Path, required=True)
    space.add_argument("--destination", type=Path, required=True)
    space.add_argument("--copies", type=int, default=2)
    cleanup = sub.add_parser("cleanup")
    cleanup.add_argument("--path", type=Path, required=True)
    cleanup.add_argument("--parent", type=Path, required=True)
    select = sub.add_parser("select")
    select.add_argument("--settings", type=Path, default=Path("/settings"))
    select.add_argument("--state", type=Path, default=Path("/state"))
    args = parser.parse_args()
    if args.command == "files":
        output(verify_files(args.root))
    elif args.command == "state":
        output(verify_state(args.state, args.date, args.expected_files, args.expected_bytes, args.manifest))
    elif args.command == "notification":
        output(verify_notification(args.settings, args.smtp_login))
    elif args.command == "configuration":
        output(verify_configuration(args.settings, args.drive))
    elif args.command == "preflight":
        result = verify_preflight(args.settings, args.drive, args.cron)
        output(result)
        return 0 if result["status"] == "OK" else 1
    elif args.command == "cron":
        output(verify_cron(args.input.read_text(encoding="utf-8", errors="replace")))
    elif args.command == "stats":
        output(repository_stats(args.settings, args.target, args.snapshot))
    elif args.command == "space":
        output(verify_space(args.stats, args.destination, args.copies))
    elif args.command == "cleanup":
        output(cleanup_restore(args.path, args.parent))
    elif args.command == "select":
        selected = select_repository_pair(args.settings, args.state)
        print(" ".join(str(selected[key]) for key in
                       ("local_time", "local_id", "cloud_time", "cloud_id",
                        "manifest_sha256", "run_start")))
    return 0


if __name__ == "__main__":
    try:
        raise SystemExit(main())
    except Exception as error:
        print(json.dumps({"status": "FEHLER", "check": str(error)}, ensure_ascii=True), file=sys.stderr)
        raise SystemExit(1)
