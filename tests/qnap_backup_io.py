"""Local rclone I/O sample; run in network-none QNAP worker container with /tmp writable."""
import json
import os
from pathlib import Path
import subprocess
import tempfile
import time

assert Path("/.dockerenv").exists() and os.listdir("/sys/class/net") == ["lo"]
with tempfile.TemporaryDirectory(dir="/tmp") as tmp:
    work = Path(tmp)
    source = work / "source"
    source.mkdir()
    remote = work / "repo"
    password = work / "password"
    password.write_text(os.urandom(32).hex())
    conf = work / "rclone.conf"
    conf.write_text("[sample]\ntype=local\n")
    env = dict(os.environ, RCLONE_CONFIG=str(conf), RESTIC_CACHE_DIR=str(work/"cache"))
    restic = ["restic", "-p", str(password), "-r", "rclone:sample:"+str(remote), "--pack-size", "4"]
    def cmd(*args):
        return subprocess.run(restic+list(args),cwd=source,env=env,capture_output=True,check=True,timeout=120).stdout
    def size():
        return sum(p.stat().st_size for p in (remote/"data").rglob("*") if p.is_file())
    def elapsed(*args):
        start = time.monotonic()
        cmd(*args)
        return round(time.monotonic()-start, 3)
    cmd("init")
    for i in range(32):
        (source/str(i)).write_bytes(os.urandom(2*1024*1024))
    cmd("backup",".")
    first = json.loads(cmd("snapshots","--json"))[0]["id"]
    old = size()
    for i in range(8):
        (source/str(i)).write_bytes(os.urandom(2*1024*1024))
    cmd("backup",".")
    both = size()
    result = dict(first_bytes=old,two_bytes=both,metadata_s=elapsed("check"),
                  quarter_s=elapsed("check","--read-data-subset","1/4"),
                  full_s=elapsed("check","--read-data"))
    cmd("forget",first)
    result["prune_s"] = elapsed("prune","--max-repack-size","512M")
    result["after_prune_bytes"] = size()
    cmd("check","--read-data")
    print(json.dumps(result))

