#!/usr/bin/env python3
"""Validate that the tracked OCMOD archive is safe and matches src exactly."""

from __future__ import annotations

import json
import re
import stat
import sys
import zipfile
from pathlib import Path, PurePosixPath


ROOT = Path(__file__).resolve().parents[2]
SOURCE = ROOT / "src"
ARCHIVE = ROOT / "dist" / "store_pickup.ocmod.zip"
MAX_UNCOMPRESSED_SIZE = 10 * 1024 * 1024
ALLOWED_TOP_LEVEL = {"admin", "catalog", "install.json"}
IGNORED_SOURCE_NAMES = {".DS_Store", ".gitkeep"}
TEXT_SUFFIXES = {".json", ".php", ".twig"}


def fail(message: str) -> None:
    print(f"Package validation failed: {message}", file=sys.stderr)
    raise SystemExit(1)


def source_files() -> dict[str, Path]:
    files: dict[str, Path] = {}

    for path in SOURCE.rglob("*"):
        if path.is_symlink():
            fail(f"source contains a symbolic link: {path.relative_to(SOURCE)}")
        if path.is_file() and path.name not in IGNORED_SOURCE_NAMES:
            relative = path.relative_to(SOURCE).as_posix()
            files[relative] = path

    return files


def validate_metadata() -> None:
    metadata_path = SOURCE / "install.json"

    try:
        metadata = json.loads(metadata_path.read_text(encoding="utf-8"))
    except (OSError, UnicodeDecodeError, json.JSONDecodeError) as error:
        fail(f"src/install.json is not valid UTF-8 JSON: {error}")

    for key in ("name", "description", "version", "author", "link"):
        if not isinstance(metadata.get(key), str) or not metadata[key].strip():
            fail(f"src/install.json field '{key}' must be a non-empty string")

    if not re.fullmatch(r"\d+\.\d+\.\d+(?:[-+][0-9A-Za-z.-]+)?", metadata["version"]):
        fail("src/install.json version must use semantic versioning")

    if not re.fullmatch(r"https://[^\s]+", metadata["link"]):
        fail("src/install.json link must be an HTTPS URL")


def comparable_content(name: str, content: bytes) -> bytes:
    """Ignore checkout-specific line endings for known text formats."""
    if PurePosixPath(name).suffix in TEXT_SUFFIXES:
        return content.replace(b"\r\n", b"\n")
    return content


def validate_archive(expected: dict[str, Path]) -> None:
    if not ARCHIVE.is_file():
        fail("dist/store_pickup.ocmod.zip is missing")

    try:
        archive = zipfile.ZipFile(ARCHIVE)
    except (OSError, zipfile.BadZipFile) as error:
        fail(f"archive cannot be opened: {error}")

    with archive:
        entries: dict[str, zipfile.ZipInfo] = {}
        total_size = 0

        for info in archive.infolist():
            name = info.filename
            path = PurePosixPath(name)

            if (
                not name
                or "\\" in name
                or path.is_absolute()
                or ".." in path.parts
                or not path.parts
            ):
                fail(f"unsafe archive path: {name!r}")

            if path.parts[0] not in ALLOWED_TOP_LEVEL:
                fail(f"unexpected top-level archive entry: {name}")

            file_type = (info.external_attr >> 16) & 0o170000
            if file_type == stat.S_IFLNK:
                fail(f"archive contains a symbolic link: {name}")
            if info.flag_bits & 0x1:
                fail(f"archive contains an encrypted entry: {name}")
            if info.compress_type not in {zipfile.ZIP_STORED, zipfile.ZIP_DEFLATED}:
                fail(f"unsupported compression method for: {name}")

            total_size += info.file_size
            if total_size > MAX_UNCOMPRESSED_SIZE:
                fail("archive exceeds the 10 MiB uncompressed size limit")

            if info.is_dir():
                continue
            if name in entries:
                fail(f"archive contains a duplicate entry: {name}")
            entries[name] = info

        if set(entries) != set(expected):
            missing = sorted(set(expected) - set(entries))
            extra = sorted(set(entries) - set(expected))
            fail(f"archive/source file list mismatch; missing={missing}, extra={extra}")

        for name, source_path in expected.items():
            archived_content = comparable_content(name, archive.read(entries[name]))
            source_content = comparable_content(name, source_path.read_bytes())
            if archived_content != source_content:
                fail(f"archive content differs from source: {name}")


def main() -> None:
    if not SOURCE.is_dir():
        fail("src directory is missing")

    validate_metadata()
    expected = source_files()
    validate_archive(expected)
    print(f"Validated {ARCHIVE.relative_to(ROOT)} against {len(expected)} source files.")


if __name__ == "__main__":
    main()
