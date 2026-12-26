from pathlib import Path

import typer

from services.vue import VueService
from ._base import ComponentBase, ProjectBase, passthrough


class VueBase(ComponentBase):
    def __init__(self, parent: ProjectBase, folder: Path, name: str = "site") -> None:
        super().__init__(name=name, parent=parent, folder=folder)
        self.service = VueService(self)

    def setup(self, skip_dependencies: bool = False) -> None:
        """First-run step for `repo setup`."""
        if skip_dependencies:
            return

        if (self.folder / "node_modules").exists():
            self.console("node_modules already there, skipping npm ci")
        else:
            self.service.install()


    def run_tests(self, args: list[str] | None = None) -> int:
        return self.service.script("test")

    def run_lint(self) -> int:
        return self.service.script("lint")

    def install_command(self):
        """npm ci in a node container, so native binaries match the one the dev server runs in."""
        self.service.install()

    @passthrough
    def npm_command(self, ctx: typer.Context):
        """npm in the container, e.g. `npm install @vueuse/core`."""
        self.service.npm(ctx.args)

    def build_command(self):
        """Production build (npm run build)."""
        self.service.npm(["run", "build"])

    def preview_command(self):
        """Serve the last build on the host (npm run preview)."""
        self.service.cmd(["npm", "run", "preview"])

    def typecheck_command(self):
        """Type-check the app (nuxt typecheck / vue-tsc)."""
        if code := self.service.typecheck():
            raise typer.Exit(code)

    def test_command(self):
        """npm run test, if the package defines it."""
        if code := self.run_tests():
            raise typer.Exit(code)

    def lint_command(self):
        """npm run lint, if the package defines it."""
        if code := self.run_lint():
            raise typer.Exit(code)
