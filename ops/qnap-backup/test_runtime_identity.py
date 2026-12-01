"""Regression test for OpenSSH under an arbitrary numeric NAS UID/GID."""
import os
import pwd
import subprocess


entry = pwd.getpwuid(os.getuid())
assert entry.pw_uid == os.getuid()
probe = subprocess.run(
    ["ssh", "-F", "/dev/null", "-o", "BatchMode=yes", "-o", "ConnectTimeout=1",
     "-p", "9", "127.0.0.1", "true"],
    stdout=subprocess.DEVNULL,
    stderr=subprocess.PIPE,
    timeout=5,
    check=False,
)
error = probe.stderr.decode(errors="replace").lower()
assert probe.returncode != 0
assert "no user exists for uid" not in error
print("PASS: arbitrary numeric runtime UID resolves for OpenSSH")
