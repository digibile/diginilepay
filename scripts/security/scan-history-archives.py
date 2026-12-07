#!/usr/bin/env python3
"""Safely expand historical Git archives for embedded-secret scanning.

No archive contents are printed. Path traversal, links, duplicate paths,
unsupported formats, excessive nesting, and expansion limits fail closed.
"""
from __future__ import annotations

import argparse
import gzip
import pathlib
import re
import subprocess
import tarfile
import tempfile
import zipfile

ARCHIVE_SUFFIXES = (".zip", ".tar", ".tar.gz", ".tgz", ".gz")
UNSUPPORTED_SUFFIXES = (".7z", ".rar")
MAX_DEPTH = 5
MAX_ENTRIES = 50_000
MAX_FILE_BYTES = 100 * 1024 * 1024
MAX_TOTAL_BYTES = 500 * 1024 * 1024


class ScanError(RuntimeError):
    pass


class Budget:
    def __init__(self) -> None:
        self.entries = 0
        self.bytes = 0
        self.archives = 0
        self.files = 0
        self.skipped_links = 0

    def add_entry(self) -> None:
        self.entries += 1
        if self.entries > MAX_ENTRIES:
            raise ScanError("Archive entry limit exceeded")

    def add_bytes(self, n: int) -> None:
        if n < 0 or n > MAX_FILE_BYTES:
            raise ScanError("Archive member exceeds per-file size limit")
        self.bytes += n
        if self.bytes > MAX_TOTAL_BYTES:
            raise ScanError("Total archive expansion limit exceeded")


def safe_relative(name: str) -> pathlib.PurePosixPath:
    p = pathlib.PurePosixPath(name.replace("\\", "/"))
    if "\x00" in name or p.is_absolute() or not p.parts or any(x in ("", ".", "..") for x in p.parts):
        raise ScanError("Unsafe archive path rejected")
    if p.parts[0].endswith(":"):
        raise ScanError("Drive-qualified archive path rejected")
    return p


def scan_relative(name: str) -> pathlib.PurePosixPath:
    rel = safe_relative(name)
    parts = []
    for part in rel.parts:
        if part.startswith("."):
            part = "dotfile_" + part[1:]
            if "." not in part:
                part += ".txt"
        parts.append(part)
    return pathlib.PurePosixPath(*parts)


def inside(base: pathlib.Path, target: pathlib.Path) -> pathlib.Path:
    base_real = base.resolve()
    target_real = target.resolve()
    if target_real != base_real and base_real not in target_real.parents:
        raise ScanError("Archive path escaped extraction root")
    return target_real


def write_limited(src, target: pathlib.Path, budget: Budget, declared_size: int | None = None) -> None:
    target.parent.mkdir(parents=True, exist_ok=True)
    if declared_size is not None and (declared_size < 0 or declared_size > MAX_FILE_BYTES):
        raise ScanError("Archive member exceeds per-file size limit")
    total = 0
    with target.open("wb") as out:
        while True:
            chunk = src.read(1024 * 1024)
            if not chunk:
                break
            total += len(chunk)
            if total > MAX_FILE_BYTES:
                raise ScanError("Archive member exceeds per-file size limit")
            out.write(chunk)
    if declared_size is not None and total != declared_size:
        raise ScanError("Archive member size mismatch")
    budget.add_bytes(total)
    budget.files += 1


def is_archive(path: pathlib.Path) -> bool:
    try:
        if zipfile.is_zipfile(path) or tarfile.is_tarfile(path):
            return True
        with path.open("rb") as stream:
            return stream.read(2) == b"\x1f\x8b"
    except (OSError, tarfile.TarError):
        return False


def expand_file(src: pathlib.Path, dest: pathlib.Path, budget: Budget, depth: int = 0) -> None:
    if depth > MAX_DEPTH:
        raise ScanError("Archive nesting limit exceeded")
    dest.mkdir(parents=True, exist_ok=True)

    if zipfile.is_zipfile(src):
        budget.archives += 1
        with zipfile.ZipFile(src) as zf:
            seen = set()
            for info in zf.infolist():
                budget.add_entry()
                if info.is_dir():
                    continue
                mode = (info.external_attr >> 16) & 0o170000
                if mode == 0o120000:
                    budget.skipped_links += 1
                    continue
                rel = scan_relative(info.filename)
                if rel in seen:
                    raise ScanError("Duplicate archive path rejected")
                seen.add(rel)
                target = inside(dest, dest.joinpath(*rel.parts))
                with zf.open(info, "r") as stream:
                    write_limited(stream, target, budget, info.file_size)
                if is_archive(target):
                    expand_file(target, target.parent / (target.name + ".expanded"), budget, depth + 1)
        return

    if tarfile.is_tarfile(src):
        budget.archives += 1
        with tarfile.open(src, "r:*") as tf:
            seen = set()
            for member in tf.getmembers():
                budget.add_entry()
                if member.isdir():
                    continue
                if not member.isfile():
                    budget.skipped_links += 1
                    continue
                rel = scan_relative(member.name)
                if rel in seen:
                    raise ScanError("Duplicate archive path rejected")
                seen.add(rel)
                target = inside(dest, dest.joinpath(*rel.parts))
                stream = tf.extractfile(member)
                if stream is None:
                    raise ScanError("Unable to read tar member")
                with stream:
                    write_limited(stream, target, budget, member.size)
                if is_archive(target):
                    expand_file(target, target.parent / (target.name + ".expanded"), budget, depth + 1)
        return

    with src.open("rb") as probe:
        magic = probe.read(2)
    if magic == b"\x1f\x8b":
        budget.archives += 1
        name = src.name[:-3] if src.name.lower().endswith(".gz") else src.name + ".decompressed"
        target = inside(dest, dest / name)
        with gzip.open(src, "rb") as stream:
            write_limited(stream, target, budget)
        if is_archive(target):
            expand_file(target, target.parent / (target.name + ".expanded"), budget, depth + 1)
        return

    raise ScanError("File extension indicates archive but content is not a supported archive")


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--output-dir", required=True)
    args = parser.parse_args()

    repo = pathlib.Path.cwd()
    output = pathlib.Path(args.output_dir).resolve()
    output.mkdir(parents=True, exist_ok=True)
    budget = Budget()

    raw = subprocess.check_output(["git", "rev-list", "--objects", "--all"], cwd=repo)
    archive_blobs: dict[str, str] = {}
    unsupported = []
    for line in raw.decode("utf-8", "replace").splitlines():
        parts = line.split(" ", 1)
        if len(parts) != 2:
            continue
        oid, name = parts
        lower = name.lower()
        if lower.endswith(UNSUPPORTED_SUFFIXES):
            unsupported.append(name)
        elif lower.endswith(ARCHIVE_SUFFIXES):
            archive_blobs.setdefault(oid, name)
    if unsupported:
        raise ScanError(f"Unsupported archive formats present: {len(unsupported)}")

    with tempfile.TemporaryDirectory(prefix="git-archive-blobs-") as temp:
        temp_root = pathlib.Path(temp)
        for oid, name in archive_blobs.items():
            blob_size = int(subprocess.check_output(["git", "cat-file", "-s", oid], cwd=repo, text=True).strip())
            if blob_size > MAX_FILE_BYTES:
                raise ScanError("Historical archive blob exceeds per-file size limit")
            raw_path = temp_root / (oid + pathlib.Path(name).suffix.lower())
            raw_path.write_bytes(subprocess.check_output(["git", "cat-file", "blob", oid], cwd=repo))
            dest = output / (oid + "-" + pathlib.Path(name).name.replace("/", "_"))
            expand_file(raw_path, dest, budget)

    env_findings = []
    sensitive_key = re.compile(r"(?:^APP_KEY$|PASS(?:WORD)?|TOKEN|SECRET|API_KEY|PRIVATE_KEY|SIGNING_KEY|MERCHANT_ID|AUTH)", re.I)
    for env_file in output.rglob("dotfile_env.txt"):
        try:
            env_text = env_file.read_text(encoding="utf-8", errors="replace")
        except OSError:
            raise ScanError("Unable to read extracted environment file")
        for line in env_text.splitlines():
            value = line.strip()
            if not value or value.startswith(("#", ";")) or "=" not in value:
                continue
            key, secret_value = value.split("=", 1)
            key = key.strip()
            secret_value = secret_value.strip().strip(chr(34) + chr(39))
            if key and secret_value and sensitive_key.search(key):
                env_findings.append((str(env_file.relative_to(output)), key))
    if env_findings:
        report = output / "embedded-env-findings.txt"
        report.write_text("\\n".join(f"archive_file={p} key={k}" for p, k in env_findings) + "\\n", encoding="utf-8")

    print(f"Historical archives discovered: {len(archive_blobs)}")
    print(f"Nested archives expanded: {budget.archives}")
    print(f"Files made available for secret scanning: {budget.files}")
    print(f"Total expanded bytes: {budget.bytes}")
    print(f"Links/special entries safely skipped: {budget.skipped_links}")
    print(f"Non-empty sensitive environment assignments found: {len(env_findings)} (values withheld)")
    return 0


if __name__ == "__main__":
    try:
        raise SystemExit(main())
    except ScanError as exc:
        print(f"Archive scan preparation failed: {exc}")
        raise SystemExit(2)
