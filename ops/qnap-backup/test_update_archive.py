"""Verify that overlaying the QNAP tool ZIP preserves every private installation file."""
import hashlib
from pathlib import Path, PurePosixPath
import sys
import tempfile
import zipfile


def digest(path: Path) -> str:
    return hashlib.sha256(path.read_bytes()).hexdigest()


def main() -> None:
    archive = Path(sys.argv[1])
    forbidden = (".env", "settings", "drive", "state", "repository", "restore", "cronjob.keep")
    with zipfile.ZipFile(archive) as zipped:
        names = [PurePosixPath(name.replace("\\", "/")) for name in zipped.namelist()]
        assert names and all(path.parts[0] == "qnap-backup" for path in names)
        assert not any(len(path.parts) > 1 and path.parts[1] in forbidden for path in names)
        assert PurePosixPath("qnap-backup/backup-restore-test.sh") in names
        assert PurePosixPath("qnap-backup/compose.restore-audit.yaml") in names
        assert PurePosixPath("qnap-backup/entrypoint.sh") in names
        assert PurePosixPath("qnap-backup/test_runtime_identity.py") in names
        restore_script = zipped.read("qnap-backup/backup-restore-test.sh").decode("utf-8")
        assert "mariadb-admin ping" not in restore_script
        assert 'mariadb -uroot -N -B -e "SELECT 1"' in restore_script
        assert 'RESTORE_AUDIT_MARIADB_IMAGE:-mariadb:10.11}' in restore_script
        assert 'mariadb:10.11.4' not in restore_script
        assert "for output_name in preflight notification local-stats" in restore_script
        assert "--entrypoint python3 worker" not in restore_script
        assert 'if [ "$#" -ne 6 ]' in restore_script
        assert "selection_attempt" in restore_script
        assert '[ "$migration_count" -lt 1 ]' in restore_script
        assert '[ "$migration_count" -lt 57 ]' not in restore_script
        assert "--network none" in restore_script
        assert "docker network create" not in restore_script
        with tempfile.TemporaryDirectory() as temporary:
            root = Path(temporary)
            base = root / "qnap-backup"
            private = {
                ".env": b"private-compose\n",
                "settings/backup.json": b"private-settings\n",
                "settings/ssh_key": b"private-key\n",
                "drive/rclone.conf": b"private-oauth\n",
                "state/runs.jsonl": b"private-log\n",
                "repository/proof": b"private-repository\n",
                "restore/proof": b"private-restore\n",
                "cronjob.keep": b"0 3 * * * existing-job\n",
            }
            for relative, content in private.items():
                path = base / relative
                path.parent.mkdir(parents=True, exist_ok=True)
                path.write_bytes(content)
            before = {relative: digest(base / relative) for relative in private}
            zipped.extractall(root)
            after = {relative: digest(base / relative) for relative in private}
            assert after == before
    print("PASS: tool ZIP preserves compose .env, private settings, repositories, restore data and cron sentinel")


if __name__ == "__main__":
    main()
