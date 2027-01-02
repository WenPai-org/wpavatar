#!/usr/bin/env python3
"""Build or check a deterministic wpavatar candidate ZIP from the committed Git tree."""

from __future__ import annotations

import argparse
import hashlib
import io
import os
import re
import subprocess
import time
import zipfile
from pathlib import Path

PLUGIN_SLUG = "wpavatar"
MAIN_FILE = "wpavatar.php"
RUNTIME_ROOTS = ('assets/', 'includes/', 'languages/', 'lib/wenpai-admin-ui/')
RUNTIME_FILES = {'wpavatar.php', 'bisheng.json', 'readme.txt', 'uninstall.php', 'license.txt'}
SKIP_FILES = {
    "lib/wenpai-admin-ui/phpcs.xml.dist",
    "lib/wenpai-admin-ui/VENDOR_MANIFEST.sha256",
    "lib/wenpai-admin-ui/scripts/wenpai-admin-lint.py",
}
KIT_SKIP_PREFIXES = (
    "lib/wenpai-admin-ui/scripts/",
    "lib/wenpai-admin-ui/prototypes/",
    "lib/wenpai-admin-ui/docs/",
    "lib/wenpai-admin-ui/tokens/",
    "lib/wenpai-admin-ui/tools/",
)
FORBIDDEN_PREFIXES = (
    "lib/plugin-update-checker/",
    "lib/updatepulse-updater/",
    "tests/",
    "docs/",
    "scripts/",
    "prototypes/",
    "dist/",
    ".forgejo/",
    ".github/",
    ".tushuo/",
    ".wordpress-org/",
    ".git/",
    "node_modules/",
    "vendor/",
)
REQUIRED_RUNTIME_PATHS = (
    'wpavatar.php',
    'bisheng.json',
    'assets/icons/cravatar-rounded.svg',
    'includes/class-wpavatar-updater.php',
    'readme.txt',
    'uninstall.php',
    'license.txt',
    'lib/wenpai-admin-ui/VERSION',
    'lib/wenpai-admin-ui/php/load.php',
    'lib/wenpai-admin-ui/core/load.php',
)


def git(repo: Path, *args: str) -> bytes:
    return subprocess.check_output(("git", "-C", str(repo), *args))


def is_runtime_path(name: str) -> bool:
    if name in SKIP_FILES or name.startswith(KIT_SKIP_PREFIXES) or name.startswith(FORBIDDEN_PREFIXES):
        return False
    parts = name.split("/")
    if any(part.startswith(".") for part in parts) or "__pycache__" in parts:
        return False
    if parts[-1].endswith((".pyc", ".bak", ".map")):
        return False
    return name in RUNTIME_FILES or name.startswith(RUNTIME_ROOTS)


def tracked_runtime_files(repo: Path) -> list[tuple[str, str]]:
    entries: list[tuple[str, str]] = []
    for raw in git(repo, "ls-tree", "-rz", "--full-tree", "HEAD").split(b"\0"):
        if not raw:
            continue
        metadata, raw_name = raw.split(b"\t", 1)
        mode, object_type, _oid = metadata.decode("ascii").split()
        name = raw_name.decode("utf-8")
        if object_type != "blob":
            continue
        if is_runtime_path(name):
            entries.append((name, mode))
    names = {name for name, _mode in entries}
    for req in REQUIRED_RUNTIME_PATHS:
        if req not in names:
            raise SystemExit(f"candidate zip missing required path: {req}")
    for name, _mode in entries:
        if name in SKIP_FILES or name.startswith(KIT_SKIP_PREFIXES) or name.startswith(FORBIDDEN_PREFIXES):
            raise SystemExit(f"refusing forbidden path in zip: {name}")
    return sorted(entries, key=lambda item: item[0].encode("utf-8"))


def header_version(repo: Path, expected_version: str | None = None) -> str:
    text = git(repo, "show", f"HEAD:{MAIN_FILE}").decode("utf-8")
    m = re.search(r"^[ \t]*\*?[ \t]*Version:[ \t]*(\S+)", text, re.M)
    if not m:
        raise SystemExit(f"no Version header in {MAIN_FILE}")
    version = m.group(1).strip()
    if expected_version and version != expected_version:
        raise SystemExit(f"version mismatch: expected {expected_version}, got {version}")
    return version


def zip_datetime(epoch: int) -> tuple[int, int, int, int, int, int]:
    epoch = max(epoch, 315532800)
    utc = time.gmtime(epoch)
    return (utc.tm_year, utc.tm_mon, utc.tm_mday, utc.tm_hour, utc.tm_min, utc.tm_sec - utc.tm_sec % 2)


def write_archive(
    target: Path | io.BytesIO,
    repo: Path,
    entries: list[tuple[str, str]],
    timestamp: tuple[int, int, int, int, int, int],
) -> None:
    with zipfile.ZipFile(target, "w", compression=zipfile.ZIP_DEFLATED, compresslevel=9) as zf:
        for name, git_mode in entries:
            data = git(repo, "show", f"HEAD:{name}")
            arc = f"{PLUGIN_SLUG}/{name}"
            info = zipfile.ZipInfo(arc, timestamp)
            info.create_system = 3
            mode = 0o755 if git_mode == "100755" else 0o644
            info.external_attr = (mode & 0xFFFF) << 16
            info.compress_type = zipfile.ZIP_DEFLATED
            zf.writestr(info, data, compress_type=zipfile.ZIP_DEFLATED, compresslevel=9)


def verify_archive(source: Path | io.BytesIO) -> None:
    with zipfile.ZipFile(source, "r") as zf:
        bad = zf.testzip()
        if bad is not None:
            raise SystemExit(f"corrupt zip member: {bad}")
        names = set(zf.namelist())
    prefix = f"{PLUGIN_SLUG}/"
    for entry in names:
        if not entry.startswith(prefix):
            raise SystemExit(f"unexpected zip entry outside {prefix}: {entry}")
        rel = entry[len(prefix):]
        if rel and not is_runtime_path(rel):
            raise SystemExit(f"forbidden path leaked into zip: {entry}")
    for req in REQUIRED_RUNTIME_PATHS:
        if f"{PLUGIN_SLUG}/{req}" not in names:
            raise SystemExit(f"verified zip missing {PLUGIN_SLUG}/{req}")


def main() -> int:
    ap = argparse.ArgumentParser(description=__doc__)
    ap.add_argument("--version", help="Expected plugin version (defaults to main plugin header).")
    ap.add_argument("-o", "--output", type=Path, help="Explicit output ZIP path.")
    ap.add_argument("--output-dir", type=Path, default=Path("dist"))
    ap.add_argument("--archive-name", help="Archive filename inside --output-dir.")
    ap.add_argument("--check", action="store_true", help="Validate in-memory ZIP without writing files.")
    args = ap.parse_args()

    repo = Path(__file__).resolve().parents[1]
    version = header_version(repo, args.version)
    entries = tracked_runtime_files(repo)
    head_epoch = int(git(repo, "show", "-s", "--format=%ct", "HEAD").decode("ascii").strip())
    source_date_epoch = int(os.environ.get("SOURCE_DATE_EPOCH", str(head_epoch)))
    timestamp = zip_datetime(source_date_epoch)

    if args.check:
        buf = io.BytesIO()
        write_archive(buf, repo, entries, timestamp)
        raw = buf.getvalue()
        buf.seek(0)
        verify_archive(buf)
        digest = hashlib.sha256(raw).hexdigest()
        print(f"check=OK plugin={PLUGIN_SLUG} version={version} files={len(entries)} sha256={digest}")
        return 0

    if args.output:
        out = args.output
    else:
        archive_name = args.archive_name or f"{PLUGIN_SLUG}-candidate.zip"
        out = args.output_dir / archive_name

    out.parent.mkdir(parents=True, exist_ok=True)
    if out.exists():
        out.unlink()
    write_archive(out, repo, entries, timestamp)
    verify_archive(out)
    digest = hashlib.sha256(out.read_bytes()).hexdigest()
    sha_path = Path(f"{out}.sha256")
    sha_path.write_text(f"{digest}  {out.name}\n", encoding="ascii")
    print(out)
    print(sha_path)
    print(f"version={version} files={len(entries)} sha256={digest}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
