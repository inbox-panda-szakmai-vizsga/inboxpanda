
from collections.abc import Callable
from pathlib import Path
from typing import NotRequired, TypedDict, Unpack

import typer
from typer import Typer
from typer.models import Default

from config import Environment, current_environment
from services.compose import compose_for

PASSTHROUGH = {"allow_extra_args": True, "ignore_unknown_options": True}


def passthrough[F: Callable[..., object]](fn: F) -> F:
    """Mark a *_command so every extra argument and option lands in `ctx.args` untouched."""
    fn._context_settings = PASSTHROUGH  # pyright: ignore[reportFunctionMemberAccess]
    return fn


def echo(prefix: str, message: str, *, err: bool = False) -> None:
    typer.secho(f"[{prefix}] {message}", err=err, fg=typer.colors.RED if err else None)


class BaseTyper(Typer):
    def __init__(self, **kw):
        super().__init__(**kw, no_args_is_help=True)
        self.env: Environment = current_environment()
        self.compose = compose_for(self.env)

        for name in dir(type(self)):
            if not name.endswith("_command"):
                continue
            method = getattr(self, name)
            self.command(
                name=name.removesuffix("_command").replace("_", "-"),
                context_settings=getattr(method, "_context_settings", None),
            )(method)

    def require_env(self, *allowed: Environment, action: str) -> None:
        """Stop destructive commands outside the environments they are meant for."""
        if self.env not in allowed:
            echo("repo", f"Refusing to {action} with INBOXPANDA_ENVIRONMENT={self.env} (allowed: {', '.join(allowed)}).", err=True)
            raise typer.Exit(1)


class ConsoleKwargs(TypedDict):
    err: NotRequired[bool]


class LogKwargs(TypedDict): ...


class ProjectBase(BaseTyper):
    def __init__(self, *, parent: BaseTyper, name: str | None = Default(None)):
        self.name = name
        self.parent = parent
        super().__init__(name=name)

    def console(self, child: "ComponentBase", message: str, **kwargs: Unpack[ConsoleKwargs]):
        echo(child.folder.name or "N/A", message, **kwargs)

    def log(self, child: "ComponentBase", message: str, **kwargs: Unpack[LogKwargs]):
        ...


class ComponentBase(BaseTyper):
    def __init__(self, *, name: str, parent: ProjectBase, folder: Path):
        self.parent = parent
        self.folder = folder
        super().__init__(name=name)

    @property
    def compose_services(self) -> list[str]:
        """The compose services this component runs as; they are named after its folder."""
        return [self.folder.name]

    def run_tests(self, args: list[str] | None = None) -> int:
        """Run the tests and return the exit code (used by the project-wide `test`)."""
        raise NotImplementedError

    def run_lint(self) -> int:
        """Run the linters and return the exit code (used by the project-wide `lint`)."""
        raise NotImplementedError

    def console(self, message: str, **kwargs: Unpack[ConsoleKwargs]):
        self.parent.console(self, message, **kwargs)

    def log(self, message: str, **kwargs: Unpack[LogKwargs]):
        self.parent.log(self, message, **kwargs)
