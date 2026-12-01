"""Regression checks for the production restore-drill verifier."""
import json
import os
from pathlib import Path
import tempfile
from unittest.mock import patch

import restore_audit as audit


def write(path: Path, value: bytes = b"fixture") -> None:
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_bytes(value)
    path.chmod(0o600)


def restored_fixture(root: Path) -> None:
    for name in audit.REQUIRED_FILES:
        write(root / name)
    for name in audit.REQUIRED_DIRECTORIES:
        (root / name).mkdir(parents=True, exist_ok=True)
    write(root / "website/storage/uploads/photo.jpg", b"image")
    write(root / "website/storage/private/proof", b"private")
    files = audit.inventory(root)
    (root / "manifest.json").write_text(json.dumps({"version": 1, "files": files}))


def main() -> None:
    failed = type("Result", (), {"returncode": 1, "stdout": b""})()
    succeeded = type("Result", (), {"returncode": 0, "stdout": b"repository"})()
    with patch("restore_audit.subprocess.run", side_effect=[failed, succeeded]) as run, \
            patch("restore_audit.time.sleep") as sleep:
        assert audit.repository_read(["restic", "cat", "config"], 30, "local config") == b"repository"
        assert run.call_count == 2
        sleep.assert_called_once_with(1)

    with tempfile.TemporaryDirectory() as temporary:
        base = Path(temporary)
        restore = base / "restore"
        restored_fixture(restore)
        result = audit.verify_files(restore)
        assert result["status"] == "OK" and result["upload_files"] == 1
        write(restore / "website/bootstrap.php", b"tampered")
        try:
            audit.verify_files(restore)
            raise AssertionError("tampered restore accepted")
        except ValueError as error:
            assert str(error) == "manifest mismatch"

        state = base / "state"
        state.mkdir()
        manifest_path = restore / "manifest.json"
        manifest_records = json.loads(manifest_path.read_text())["files"]
        run = {"start": "2026-11-04T03:00:00+01:00", "status": "OK", "cloud_verified": True,
               "files": len(manifest_records),
               "bytes": sum(record[0] for record in manifest_records.values()),
               "sha256": audit.digest(manifest_path),
               "components": ["website", "database.sql", "manifest.json"]}
        (state / "runs.jsonl").write_text(json.dumps(run) + "\n")
        checked = audit.verify_state(state, "2026-11-04", None, None, manifest_path)
        assert checked["cloud_verified"] is True
        assert audit.verify_cron("0 3 * * * cd /private && docker compose run --rm -T worker backup\n")[
            "daily_0300_backup"] is True
        try:
            audit.verify_cron("0 4 * * * docker compose run --rm -T worker backup\n")
            raise AssertionError("wrong schedule accepted")
        except ValueError:
            pass
        stats = base / "stats.json"
        stats.write_text(json.dumps({"total_size": 1, "total_file_count": 1}))
        assert audit.verify_space(stats, base, 2)["status"] == "OK"
        cleanup = base / "restore-audit-20261104-030000"
        cleanup.mkdir()
        write(cleanup / "proof")
        assert audit.cleanup_restore(cleanup, base)["restore_files_removed"] is True
        assert not cleanup.exists()
        settings = base / "settings"
        drive = base / "drive"
        settings.mkdir()
        drive.mkdir()
        config = {"web_root": "/home/www/landundstand.de", "database": "web45_db13",
                  "local": "/repository", "cloud": "rclone:landstand-drive:landstand-gfs",
                  "local_id": "1" * 64, "cloud_id": "2" * 64,
                  "ssh_target": "backup@example.test", "remote_cnf": "/private/client.cnf"}
        write(settings / "backup.json", json.dumps(config).encode())
        for name in ("local.password", "cloud.password", "ssh_key", "known_hosts"):
            write(settings / name)
        write(drive / "rclone.conf")
        write(settings / "mail.json", json.dumps({"host": "mail.example.com", "port": 465,
              "from": "backup@example.com", "to": "admin@example.com",
              "user": "backup", "password": "fixture"}).encode())
        os.environ["LANDSTAND_DATABASE_EVENTS"] = "false"
        assert audit.verify_configuration(settings, drive)["credentials_protected"] is True
        assert audit.verify_notification(settings, False)["message_sent"] is False
        cron_path = base / "crontab"
        cron_path.write_text("0 3 * * * cd /private && docker compose run --rm -T worker backup\n")
        assert audit.verify_preflight(settings, drive, cron_path)["status"] == "OK"
        (settings / "backup.json").chmod(0o644)
        (settings / "cloud.password").unlink()
        write(settings / "mail.json", json.dumps({"host": "smtp.example.invalid", "port": 465,
              "from": "backup@example.com", "to": "admin@example.com"}).encode())
        preflight = audit.verify_preflight(settings, drive, cron_path)
        assert preflight["status"] == "FEHLER"
        assert {"backup_configuration_permissions", "cloud_repository_password_missing",
                "mail_configuration_placeholder"} <= set(preflight["checks"])
        (settings / "backup.json").chmod(0o600)

        local_id = "a" * 64
        cloud_id = "b" * 64
        manifest_hash = "c" * 64
        runs = [{"start": "2026-11-04T03:00:00+01:00", "status": "OK",
                 "cloud_verified": True, "sha256": manifest_hash,
                 "components": ["website", "database.sql", "manifest.json"]}]
        selected = audit.select_snapshot_pair(
            [{"id": local_id, "time": "2026-11-04T03:00:01+01:00"}],
            [{"id": "d" * 64, "time": "2026-11-04T03:00:03+01:00"},
             {"id": cloud_id, "time": "2026-11-04T03:00:02+01:00"}], runs,
            lambda target, ident: manifest_hash if target == "local" or ident == cloud_id else "f" * 64,
        )
        assert selected["local_id"] == local_id and selected["cloud_id"] == cloud_id
        different_run = "e" * 64
        try:
            audit.select_snapshot_pair(
                [{"id": local_id, "time": "2026-11-04T03:00:01+01:00"}],
                [{"id": cloud_id, "time": "2026-11-04T03:00:02+01:00"}],
                runs + [{"start": "2026-11-05T03:00:00+01:00", "status": "OK",
                         "cloud_verified": True, "sha256": different_run,
                         "components": ["website", "database.sql", "manifest.json"]}],
                lambda target, ident: manifest_hash if target == "local" else different_run,
            )
            raise AssertionError("different backup runs paired")
        except ValueError as error:
            assert str(error) == "matching cloud manifest"
    print("PASS: restore inventory, run log, scheduler, different snapshot IDs and mismatched-run rejection")


if __name__ == "__main__":
    main()
