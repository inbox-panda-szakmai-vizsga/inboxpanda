
import os
import re
import secrets
import shutil
import socket
import sys
from pathlib import Path
from typing import Annotated

import typer

from base._base import BaseTyper, echo
from base.laravel import LaravelBase
from base.project import BaseProject, report
from base.vue import VueBase
from base.ci import CICommands
from config import DEPLOYMENT_DIR
from control import ControlProject
from services import envfile, process
from tenant import TenantProject
from dotenv import load_dotenv


load_dotenv()

if not os.environ.get("FROM_CLI"):
    print("You need to run this script using the dedicated entrypoint!")
    exit(0)

cwd = Path(os.getcwd()).parts[-1]
executor = Path(sys.argv.pop(1))
Targets = Annotated[
    list[str] | None,
    typer.Argument(help="Projects (control, tenant) or compose services. All of them when omitted.", show_default=False),
]


class CLI(BaseTyper):
    def __init__(self):
        super().__init__(name=executor.name)
        self.control = ControlProject(self)
        self.tenant = TenantProject(self)

        self.ci = CICommands(parent=self, control=self.control, tenant=self.tenant)
        self.add_typer(self.ci)
    
        self.projects: list[BaseProject] = [self.control, self.tenant]
        for project in self.projects:
            self.add_typer(project)

    @property
    def planes(self) -> list[LaravelBase]:
        return [c for p in self.projects for c in p.components if isinstance(c, LaravelBase)]

    @property
    def sites(self) -> list[VueBase]:
        return [c for p in self.projects for c in p.components if isinstance(c, VueBase)]

    def services(self, targets: list[str] | None) -> list[str]:
        """Expand project names to their compose services; anything else is taken as a service name."""
        by_project = {project.name: project.compose_services for project in self.projects}
        return [service for target in targets or [] for service in by_project.get(target, [target])]

    def setup_command(
        self,
        force: Annotated[bool, typer.Option("--force-recreate", help="Re-generate all .env files, containers and volumes.")] = False,
        skip_deps: Annotated[bool, typer.Option("--skip-deps", help="Skip creating vendor/ and node_modules/")] = False,
    ):
        """First-time setup: env files, dependencies, app keys, databases, migrations. Safe to re-run."""
        self.require_env("DEV", action="run the dev setup")
        if force:
            self.compose("kill")
            self.compose("down", "-v")

        env_path = DEPLOYMENT_DIR / ".env"
        if env_path.exists() and not force:
            echo("deployment", ".env already there, leaving it as it is")
        else:
            shutil.copy(DEPLOYMENT_DIR / ".env.example", env_path)
            values = {"DB_PASSWORD": secrets.token_urlsafe(24)}
            if hasattr(os, "getuid"):
                values |= {"HOST_UID": str(os.getuid()), "HOST_GID": str(os.getgid())}
            envfile.update(env_path, values)
            echo("deployment", "created .env with a random DB_PASSWORD")
        if not envfile.read(env_path).get("INTERNAL_AUTH_KEY"):
            envfile.update(env_path, {"INTERNAL_AUTH_KEY": secrets.token_urlsafe(32)})
            echo("deployment", "generated INTERNAL_AUTH_KEY in .env")


        for plane in self.planes:
            plane.setup(force, skip_deps)

        self._doctor_internal(setup=True)

        for site in self.sites:
            site.setup(skip_deps)
        for plane in self.planes:
            plane.service.ensure_database()
            plane.service.artisan(["migrate"])
            plane.refresh_model_helpers()

        self.compose("up", "-d", *self.services(None))
        echo("repo", f"Setup done.")

    def prod_env_command(self):
        """Create deployment/.env and the planes' *.prod.env files, generating the secrets. Keeps values already set."""
        self.require_env("STAGING", "PROD", action="write the prod env files")

        env_path = DEPLOYMENT_DIR / ".env"
        example_path = DEPLOYMENT_DIR / ".env.example"
        created = not env_path.exists()
        current = envfile.read(example_path if created else env_path)

        # Ask everything before writing, so an aborted prompt leaves no half-filled file behind.
        values: dict[str, str] = {}
        if created:
            values["DB_PASSWORD"] = secrets.token_urlsafe(24)
        if not current.get("INTERNAL_AUTH_KEY"):
            values["INTERNAL_AUTH_KEY"] = secrets.token_urlsafe(32)
        if created or not current.get("DOMAIN"):
            values["DOMAIN"] = typer.prompt(
                "Domain (tenants get its subdomains)", default=current.get("DOMAIN") or None, value_proc=_domain
            )
        if not current.get("CLOUDFLARE_TUNNEL_TOKEN"):
            values["CLOUDFLARE_TUNNEL_TOKEN"] = typer.prompt("Cloudflare tunnel token", hide_input=True).strip()

        if created:
            envfile.create(env_path, example_path.read_text(encoding="utf-8"))
        if values:
            envfile.update(env_path, values)
            echo("deployment", f"{'created' if created else 'filled in'} .env: {', '.join(values)}")
        else:
            echo("deployment", ".env already there, leaving it as it is")

        domain = values.get("DOMAIN") or current["DOMAIN"]
        for plane in self.planes:
            plane.setup_prod_env(domain)

        echo("repo", f"Prod env files ready. Start the stack with `{executor.name} up`.")

    def up_command(
        self,
        targets: Targets = None,
        detach: Annotated[bool, typer.Option("--detach", "-d", help="Run in the background.")] = True,
    ):
        """Start the stack, or only the given projects/services."""
        self.compose("up", *(["-d"] if detach else []), *self.services(targets))

    def down_command(
        self,
        volumes: Annotated[bool, typer.Option("--volumes", "-v", help="Also delete the database, redis and mailpit volumes.")] = False,
    ):
        """Stop and remove the stack's containers."""
        if volumes:
            self.require_env("DEV", "STAGING", action="delete the volumes")
            typer.confirm("Delete the postgres, redis and mailpit volumes with all their data?", default=True, abort=True)
        self.compose("down", *(["--volumes"] if volumes else []))

    def ps_command(self):
        """List the stack's containers."""
        self.compose("ps")

    def logs_command(
        self,
        targets: Targets = None,
        follow: Annotated[bool, typer.Option("--follow", "-f", help="Keep streaming new lines.")] = False,
        tail: Annotated[int | None, typer.Option(help="Only the last N lines per service.")] = None,
    ):
        """Show logs of the stack, or of the given projects/services."""
        flags = [*(["--follow"] if follow else []), *([f"--tail={tail}"] if tail is not None else [])]
        self.compose("logs", *flags, *self.services(targets))

    def test_command(self):
        """Run every component's tests; exits non-zero if any of them fails."""
        report([failed for project in self.projects for failed in project.run_all("run_tests")], "tests")

    def lint_command(self):
        """Run every component's linters; exits non-zero if any of them fails."""
        report([failed for project in self.projects for failed in project.run_all("run_lint")], "lint")

    def db_reset_command(
        self,
        yes: Annotated[bool, typer.Option("--yes", "-y", help="Don't ask for confirmation.")] = False,
        migrate: Annotated[bool, typer.Option(help="Run both planes' migrations afterwards.")] = True,
    ):
        """Delete the postgres volume and start over: init scripts and migrations run again."""
        self.require_env("DEV", "STAGING", action="delete the database volume")
        if not yes:
            typer.confirm("Delete every database in the postgres volume?", default=True, abort=True)

        volume = self.compose.config["volumes"]["postgres_data"]["name"]
        self.compose("rm", "--stop", "--force", "postgres")
        self.compose.docker("volume", "rm", "--force", volume)
        self.compose("up", "--detach", "--wait", "postgres")
        if migrate:
            for plane in self.planes:
                plane.service.ensure_database()
                plane.service.artisan(["migrate"])
                plane.refresh_model_helpers()

    def doctor_command(self):
        """Check the tools, env files and ports the dev stack needs."""
        self._doctor_internal()

    def _doctor_internal(self, setup: bool = False):
        problems = 0

        def check(ok: object, label: str, hint: str = "") -> bool:
            nonlocal problems
            problems += not ok
            line = f"{'✓' if ok else '✗'} {label}" + (f"  → {hint}" if hint and not ok else "")
            typer.secho(line, fg=typer.colors.GREEN if ok else typer.colors.RED)
            return bool(ok)

        def succeeds(*command: str) -> bool:
            return process.capture(list(command), DEPLOYMENT_DIR).returncode == 0

        docker = check(shutil.which("docker"), "docker on PATH", "install Docker")
        docker = docker and check(succeeds("docker", "compose", "version"), "docker compose v2", "install the compose plugin")
        docker = docker and check(succeeds("docker", "info"), "docker daemon reachable", "start Docker")
        env = check((DEPLOYMENT_DIR / ".env").exists(), "deployment/.env", f"run `{executor.name} setup`")

        if not setup:
            for plane in self.planes:
                name = plane.folder.name
                check((plane.folder / "vendor").exists(), f"{name}/vendor", f"run `{executor.name} setup`")
                check(envfile.read(plane.folder / ".env").get("APP_KEY"), f"{name}/.env with APP_KEY", f"run `{executor.name} setup`")
            for site in self.sites:
                name = site.folder.name
                check((site.folder / "node_modules").exists(), f"{name}/node_modules", f"run `{executor.name} setup`")

        if docker and env:
            # The config is resolved with deployment/.env, so ports set there (HTTP_PORT) are the ones checked.
            own_ports = self.compose.published_ports()
            for service, definition in self.compose.config["services"].items():
                for port in definition.get("ports", []):
                    published = int(port["published"])
                    free = published in own_ports or _port_free(port.get("host_ip") or "0.0.0.0", published)
                    check(free, f"port {published} free for {service}", "stop whatever is listening on it, or change the port if deployment/.env sets it")
        
        if problems:
            raise typer.Exit(1)


    def debug_command(self):
        self.require_env("STAGING", action="debug")
        typer.echo("ok")


def _domain(value: str) -> str:
    domain = value.strip().lower()
    if not re.fullmatch(r"[a-z0-9-]+(\.[a-z0-9-]+)+", domain):
        raise typer.BadParameter(f"{value!r} isn't a bare domain like inboxpanda.site")
    return domain


def _port_free(host: str, port: int) -> bool:
    with socket.socket(socket.AF_INET, socket.SOCK_STREAM) as sock:
        try:
            sock.bind((host, port))
        except PermissionError:
            # Ports below 1024 need root to bind, but the Docker daemon can: see if anything answers instead.
            return sock.connect_ex(("127.0.0.1" if host == "0.0.0.0" else host, port)) != 0
        except OSError:
            return False
    return True


if __name__ == "__main__":
    cli = CLI()
    if "--root" not in sys.argv:
        if len(sys.argv) > 1 and sys.argv[1] == "root":
            sys.argv.pop(1)
        else:
            if "-" in cwd:
                project = cwd.split("-")[0]
                if project in [p.name for p in cli.projects] and project not in sys.argv:
                    sys.argv.insert(1, project)
    else:
        sys.argv.remove("--root")
        
    cli(prog_name=executor.name)

