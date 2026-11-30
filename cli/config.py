"""Paths and environment shared by every part of the CLI."""

import os
from pathlib import Path
from typing import Literal, get_args


Environment = Literal["DEV", "STAGING", "PROD"]

ROOT = Path(__file__).resolve().parent.parent
DEPLOYMENT_DIR = ROOT / "deployment"


def current_environment() -> Environment:
    value = os.getenv("INBOXPANDA_ENVIRONMENT", "DEV").upper()
    if value not in get_args(Environment):
        raise SystemExit(f"Unknown INBOXPANDA_ENVIRONMENT={value!r}, use one of: {', '.join(get_args(Environment))}.")
    return value  # pyright: ignore[reportReturnType]
