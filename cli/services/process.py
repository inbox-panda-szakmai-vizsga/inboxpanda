"""Child processes that behave the same on Linux, macOS and Windows."""

import subprocess
from pathlib import Path


def run(command: list[str], cwd: Path) -> int:
    """Run in the foreground with inherited stdio and return the exit code.

    Ctrl+C reaches the child directly (same console and process group), so keep
    waiting while it shuts down on its own instead of killing it mid-cleanup.
    """
    try:
        process = subprocess.Popen(command, cwd=cwd)
    except FileNotFoundError:
        print(f"{command[0]} not found on PATH.")
        return 127
    while True:
        try:
            return process.wait()
        except KeyboardInterrupt:
            continue


def capture(command: list[str], cwd: Path) -> subprocess.CompletedProcess[str]:
    try:
        return subprocess.run(command, cwd=cwd, capture_output=True, text=True)
    except FileNotFoundError:
        return subprocess.CompletedProcess(command, 127, "", f"{command[0]} not found on PATH.")
