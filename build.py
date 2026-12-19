#!/usr/bin/env python3
"""
Validate and package the Astra Elementor Header & Footer WordPress plugin
into a clean, WordPress-importable ZIP archive (astra-elementor-hf.zip).
"""

from __future__ import annotations

import re
import shutil
import subprocess
import sys
import zipfile
from pathlib import Path

PLUGIN_SLUG = "astra-elementor-hf"
MAIN_FILE = "astra-elementor-hf.php"
OUTPUT_ZIP = f"{PLUGIN_SLUG}.zip"

# Directories and files excluded from the packaged WordPress plugin ZIP.
EXCLUDE_DIRS = {
    ".git",
    ".github",
    ".vscode",
    ".idea",
    "__pycache__",
    "dist",
    "node_modules",
    "tests",
}

EXCLUDE_FILES = {
    "build.py",
    "build_plugin.py",
    ".gitignore",
    ".DS_Store",
    "Thumbs.db",
    "README.md",
    OUTPUT_ZIP,
}

EXCLUDE_SUFFIXES = (".zip", ".pyc", ".log")


def get_version(root: Path | None = None) -> str:
    """Extract the plugin version from the WordPress header in the main PHP file."""
    base = root if root is not None else Path(__file__).resolve().parent
    main_path = base / MAIN_FILE
    content = main_path.read_text(encoding="utf-8")
    match = re.search(r"^\s*\*\s*Version:\s*([0-9]+\.[0-9]+(?:\.[0-9]+)?)", content, re.MULTILINE)
    if not match:
        raise ValueError(f"Could not find 'Version:' header in {MAIN_FILE}.")
    return match.group(1)


def validate_plugin(root: Path) -> str:
    """Validate plugin headers, ABSPATH/uninstall guards, and PHP syntax (if php CLI is available)."""
    main_path = root / MAIN_FILE
    if not main_path.is_file():
        raise FileNotFoundError(f"Missing main plugin file: {main_path}")

    readme_path = root / "readme.txt"
    if not readme_path.is_file():
        raise FileNotFoundError(f"Missing WordPress readme.txt: {readme_path}")

    main_content = main_path.read_text(encoding="utf-8")
    if "Plugin Name:" not in main_content:
        raise ValueError(f"{MAIN_FILE} is missing the 'Plugin Name:' WordPress header.")

    version = get_version(root)
    php_bin = shutil.which("php")

    for php_file in sorted(root.rglob("*.php")):
        rel = php_file.relative_to(root)
        if any(part in EXCLUDE_DIRS for part in rel.parts):
            continue

        content = php_file.read_text(encoding="utf-8")
        if php_file.name == "uninstall.php":
            if "WP_UNINSTALL_PLUGIN" not in content:
                raise ValueError(f"{rel.as_posix()} must check for WP_UNINSTALL_PLUGIN.")
        elif "ABSPATH" not in content:
            raise ValueError(f"{rel.as_posix()} is missing an ABSPATH direct-access guard.")

        if php_bin:
            result = subprocess.run(
                [php_bin, "-l", str(php_file)],
                capture_output=True,
                text=True,
                check=False,
            )
            if result.returncode != 0:
                raise RuntimeError(
                    f"PHP syntax error in {rel.as_posix()}:\n{result.stderr or result.stdout}"
                )

    if not php_bin:
        print("Note: 'php' CLI not found on PATH; skipped php -l syntax check.")

    return version


def build_zip(root: Path | None = None) -> Path:
    """Build astra-elementor-hf.zip with POSIX paths and a top-level plugin directory."""
    base = root if root is not None else Path(__file__).resolve().parent
    version = validate_plugin(base)
    output_path = base / OUTPUT_ZIP

    files: list[Path] = []
    for path in sorted(base.rglob("*")):
        if not path.is_file():
            continue
        rel = path.relative_to(base)
        if any(part in EXCLUDE_DIRS for part in rel.parts):
            continue
        if path.name in EXCLUDE_FILES or path.suffix.lower() in EXCLUDE_SUFFIXES:
            continue
        files.append(path)

    with zipfile.ZipFile(output_path, "w", compression=zipfile.ZIP_DEFLATED, compresslevel=9) as zf:
        for file_path in files:
            # Always use forward slashes so Linux WordPress servers extract cleanly.
            arcname = f"{PLUGIN_SLUG}/{file_path.relative_to(base).as_posix()}"
            zf.write(file_path, arcname=arcname)

    print(f"Built {OUTPUT_ZIP} (v{version}, {len(files)} files) successfully.")
    return output_path


def main() -> int:
    try:
        build_zip()
    except Exception as exc:  # noqa: BLE001
        print(f"Build failed: {exc}", file=sys.stderr)
        return 1
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
