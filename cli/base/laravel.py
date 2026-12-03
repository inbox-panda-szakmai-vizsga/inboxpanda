import shutil
from pathlib import Path
from string import Template
from typing import Annotated

import typer

from config import DEPLOYMENT_DIR
from services import envfile
from services.laravel import LaravelService, generate_app_key
from ._base import ComponentBase, ProjectBase, passthrough


class LaravelBase(ComponentBase):
    def __init__(self, parent: ProjectBase, folder: Path, name: str = "plane") -> None:
        super().__init__(name=name, parent=parent, folder=folder)
        self.service = LaravelService(self)

    @property
    def queue(self) -> str:
        return self.folder.name.replace("-plane", "-queue")

    @property
    def compose_services(self) -> list[str]:
        return [self.folder.name, self.queue]

    def setup(self) -> None:
        """First-run steps for `repo setup` that don't need the database."""
        env_path = self.folder / ".env"
        if not env_path.exists():
            shutil.copy(self.folder / ".env.example", env_path)
            self.console("created .env from .env.example")
        self.service.composer(["install"])
        if not envfile.read(env_path).get("APP_KEY"):
            self.service.artisan(["key:generate"], deps=False)

    def setup_prod_env(self, domain: str) -> None:
        """Create deployment/<plane>.prod.env, the env_file compose.prod.yml gives this plane, for `repo prod-env`."""
        path = DEPLOYMENT_DIR / f"{self.folder.name}.prod.env"
        if path.exists():
            self.console(f"deployment/{path.name} already there, leaving it as it is")
        else:
            template = Template((DEPLOYMENT_DIR / f"{path.name}.example").read_text(encoding="utf-8"))
            envfile.create(path, template.safe_substitute(DOMAIN=domain))
            self.console(f"created deployment/{path.name}")
        if not envfile.read(path).get("APP_KEY"):
            envfile.update(path, {"APP_KEY": generate_app_key()})
            self.console(f"generated APP_KEY in deployment/{path.name}")

    def run_tests(self, args: list[str] | None = None) -> int:
        return self.service.artisan(["test", *(args or [])], deps=False, env=self.service.test_env(), check=False)

    def run_lint(self) -> int:
        return self.service.run(["vendor/bin/pint", "--test"], check=False)

    @passthrough
    def artisan_command(self, ctx: typer.Context):
        """php artisan in the container, e.g. `artisan make:model Ticket -m`."""
        self.service.artisan(ctx.args)

    @passthrough
    def composer_command(self, ctx: typer.Context):
        """composer in the container, e.g. `composer require laravel/sanctum`."""
        self.service.composer(ctx.args)

    def migrate_command(
        self,
        fresh: Annotated[bool, typer.Option(help="Drop every table first (not in PROD).")] = False,
        seed: Annotated[bool, typer.Option(help="Run the seeders afterwards.")] = False,
        cli: Annotated[bool, typer.Option(help="Bypass any prompts and run anyways.")] = False,
        force: Annotated[bool, typer.Option(help="Allow running --fresh in PROD")] = False
    ):
        """Run the database migrations."""
        if fresh and not force:
            self.require_env("DEV", "STAGING", action="drop every table")

        args = ["migrate:fresh" if fresh else "migrate"]

        if seed:
            args.append("--seed")
        if cli:
            args.extend(("--force", "--no-interaction"))

        self.service.artisan(args)

    def seed_command(self):
        """Run the database seeders."""
        self.service.artisan(["db:seed"])

    @passthrough
    def test_command(self, ctx: typer.Context):
        """php artisan test (Pest); extra arguments go to Pest, e.g. `test --filter=Ticket`."""
        if code := self.run_tests(ctx.args):
            raise typer.Exit(code)

    def tinker_command(self):
        """Open a Laravel REPL."""
        self.service.artisan(["tinker"])

    def shell_command(self):
        """Open bash in the container."""
        self.service.run(["bash"], deps=True)

    @passthrough
    def psql_command(self, ctx: typer.Context):
        """psql into this plane's database; extra arguments go to psql, e.g. `psql -c '\\dt'`."""
        if code := self.service.psql(ctx.args):
            raise typer.Exit(code)

    def format_command(self):
        """Fix the code style with Pint."""
        self.service.run(["vendor/bin/pint"])

    def lint_command(self):
        """Check the code style with Pint, without changing files."""
        if code := self.run_lint():
            raise typer.Exit(code)

    @passthrough
    def routes_command(self, ctx: typer.Context):
        """List the app's routes; extra arguments go to route:list, e.g. `routes --path=api`."""
        self.service.artisan(["route:list", "--except-vendor", *ctx.args], deps=False)
