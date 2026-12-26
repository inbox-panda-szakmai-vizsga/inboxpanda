from typing import Annotated, Literal

import typer
from typer.models import Default

from ._base import ComponentBase, ProjectBase, echo, BaseTyper


class BaseProject(ProjectBase):
    def __init__(
        self,
        parent: BaseTyper,
        *,
        name: str | None = Default(None),
        sub_components: list[ComponentBase],
    ):
        super().__init__(name=name, parent=parent)
        self.components = sub_components
        self.parent = parent

        for component in sub_components:
            self.add_typer(component)
        

    @property
    def compose_services(self) -> list[str]:
        return [service for component in self.components for service in component.compose_services]

    def run_all(self, check: Literal["run_tests", "run_lint"]) -> list[str]:
        """Run a check on every component; return the ones that failed, e.g. ["control plane"]."""
        return [
            f"{self.name} {component.info.name}"
            for component in self.components
            if getattr(component, check)() != 0
        ]

    def up_command(
        self, detach: Annotated[bool, typer.Option("--detach", "-d", help="Run in the background.")] = False
    ):
        """Start this project's services (postgres, redis and mailpit start with them)."""
        self.compose("up", *(["--detach"] if detach else []), *self.compose_services)

    def logs_command(
        self,
        follow: Annotated[bool, typer.Option("--follow", "-f", help="Keep streaming new lines.")] = False,
        tail: Annotated[int | None, typer.Option(help="Only the last N lines per service.")] = None,
    ):
        """Show the logs of this project's services."""
        flags = [*(["--follow"] if follow else []), *([f"--tail={tail}"] if tail is not None else [])]
        self.compose("logs", *flags, *self.compose_services)

    def test_command(self):
        """Run the tests of every component in this project."""
        report(self.run_all("run_tests"), "tests")

    def lint_command(self):
        """Run the linters of every component in this project."""
        report(self.run_all("run_lint"), "lint")


def report(failed: list[str], what: str) -> None:
    if failed:
        echo("repo", f"{what} failed in: {', '.join(failed)}", err=True)
        raise typer.Exit(1)
    echo("repo", f"{what} passed")
