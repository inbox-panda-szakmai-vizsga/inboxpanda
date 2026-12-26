"""Just enough .env handling for KEY=VALUE files; keeps comments and line order."""

import os
from pathlib import Path
from datetime import datetime

UPDATED_AT_PREFIX = "# Last updated at:"


def read(path: Path) -> dict[str, str]:
    values: dict[str, str] = {}
    if not path.exists():
        return values
    for line in path.read_text(encoding="utf-8").splitlines():
        line = line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, _, value = line.partition("=")
        value = value.strip()
        if len(value) >= 2 and value[0] == value[-1] and value[0] in "\"'":
            value = value[1:-1]
        values[key.strip()] = value
    return values


def create(path: Path, text: str) -> None:
    """Write a new env file only its owner can read, since it holds secrets. Fails if it already exists."""
    fd = os.open(path, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600)
    with os.fdopen(fd, "w", encoding="utf-8") as file:
        file.write(text)


def update(path: Path, values: dict[str, str]) -> None:
    """Set each key in place, appending the ones the file doesn't have yet."""

    lines = [line for line in path.read_text(encoding="utf-8").splitlines() if not line.startswith(UPDATED_AT_PREFIX)]

    pending = dict(values)
    for i, line in enumerate(lines):
        key = line.split("=", 1)[0].strip()
        if "=" in line and not line.lstrip().startswith("#") and key in pending:
            lines[i] = f"{key}={pending.pop(key)}"
    lines += [f"{key}={value}" for key, value in pending.items()]

    lines.append(f"\n{UPDATED_AT_PREFIX} {datetime.now().strftime('%Y-%m-%d %H:%M:%S')}")
    path.write_text("\n".join(lines) + "\n", encoding="utf-8")
