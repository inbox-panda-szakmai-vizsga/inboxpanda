"""Child processes that behave the same on Linux, macOS and Windows."""

import os
import subprocess
from pathlib import Path


def run(command: list[str], cwd: Path, env: dict[str, str] | None = None) -> int:
    """Run in the foreground with inherited stdio and return the exit code.

    `env` is added to the inherited environment.

    Ctrl+C reaches the child directly (same console and process group), so keep
    waiting while it shuts down on its own instead of killing it mid-cleanup.
    """
    try:
        process = subprocess.Popen(command, cwd=cwd, env=os.environ | (env or {}))
    except FileNotFoundError:
        print(f"{command[0]} not found on PATH.")
        return 127
    while True:
        try:
            return process.wait()
        except KeyboardInterrupt:
            continue


def capture(command: list[str], cwd: Path, env: dict[str, str] | None = None) -> subprocess.CompletedProcess[str]:
    try:
        return subprocess.run(command, cwd=cwd, env=os.environ | (env or {}), capture_output=True, text=True)
    except FileNotFoundError:
        return subprocess.CompletedProcess(command, 127, "", f"{command[0]} not found on PATH.")
