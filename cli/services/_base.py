from pathlib import Path
from typing import TYPE_CHECKING

import typer

from services import process
from services.compose import Env

if TYPE_CHECKING:
    from base._base import ComponentBase


class BaseService:
    def __init__(self, component: "ComponentBase") -> None:
        self.component = component
        self.compose = component.compose
        self.service = component.folder.name  # compose services are named after their folder

    def run(self, command: list[str], *, deps: bool = False, env: Env = None, check: bool = True) -> int:
        """Run in this component's container: exec when it is up, a one-off container otherwise."""
        return self.compose.in_service(self.service, command, deps=deps, env=env, check=check)

    def cmd(self, command: list[str], cwd: Path | None = None, check: bool = True) -> int:
        """Run on the host, in the component's folder."""
        code = process.run(command, cwd or self.component.folder)
        if check and code:
            self.component.console(f"`{' '.join(command)}` exited with {code}", err=True)
            raise typer.Exit(code)
        return code
