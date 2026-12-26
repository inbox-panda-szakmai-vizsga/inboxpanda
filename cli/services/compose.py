"""docker compose for the stack in deployment/, using the compose files of the current INBOXPANDA_ENVIRONMENT."""

import json
import os
import sys
from functools import cache, cached_property
from typing import Any

import typer

from config import DEPLOYMENT_DIR, Environment
from services import envfile, process

Env = dict[str, str] | None
"""Extra environment variables for a command run inside a container."""

COMPOSE_FILES: dict[Environment, list[str]] = {
    "DEV": [
        "compose.yml",
        "dev/compose.traefik.yml",
        "dev/compose.control.yml",
        "dev/compose.tenant.yml",
        "dev/compose.demo.yml",
    ],
    "STAGING": ["compose.yml", "compose.prod.yml", "compose.staging.yml"],
    "PROD": ["compose.yml", "compose.prod.yml"],
}


@cache
def compose_for(env: Environment) -> "ComposeService":
    """One shared instance per environment, so the resolved config is only read once."""
    return ComposeService(env)


class ComposeService:
    def __init__(self, env: Environment) -> None:
        self.env: Environment = env

    @property
    def command(self) -> list[str]:
        # Explicit -f flags instead of COMPOSE_FILE from .env, whose ":" separator breaks on Windows.
        files = [arg for file in COMPOSE_FILES[self.env] for arg in ("-f", str(DEPLOYMENT_DIR / file))]
        return ["docker", "compose", "--project-directory", str(DEPLOYMENT_DIR), *files]

    @property
    def variables(self) -> dict[str, str]:
        """DOMAIN and APP_URL for the compose files' ${…}; these win over deployment/.env.

        DEV is always on localhost. STAGING and PROD take DOMAIN from deployment/.env; when it's missing
        there, nothing is set and compose reports it.
        """
        env = envfile.read(DEPLOYMENT_DIR / ".env") | os.environ
        if self.env == "DEV":
            return {"DOMAIN": "localhost", "APP_URL": f"http://localhost:{env.get('HTTP_PORT') or 8000}"}
        if domain := env.get("DOMAIN"):
            return {"DOMAIN": domain, "APP_URL": f"https://{domain}"}
        return {}

    def __call__(self, *args: str, check: bool = True) -> int:
        """`docker compose <args>` in the foreground. Exits the CLI on failure when `check` is set."""
        return _checked(process.run([*self.command, *args], DEPLOYMENT_DIR, self.variables), check)

    def capture(self, *args: str) -> str:
        result = process.capture([*self.command, *args], DEPLOYMENT_DIR, self.variables)
        if result.returncode:
            typer.secho(result.stderr.strip(), fg=typer.colors.RED, err=True)
            raise typer.Exit(result.returncode)
        return result.stdout

    def docker(self, *args: str, check: bool = True) -> int:
        return _checked(process.run(["docker", *args], DEPLOYMENT_DIR), check)

    @cached_property
    def config(self) -> dict[str, Any]:
        """The resolved compose config: overrides merged, ${…} from deployment/.env filled in."""
        return json.loads(self.capture("config", "--format", "json"))

    def running_services(self) -> set[str]:
        return set(self.capture("ps", "--services", "--status", "running").split())

    def published_ports(self) -> set[int]:
        """Host ports the running containers hold right now, which may differ from the config until the next `up`."""
        containers = [json.loads(line) for line in self.capture("ps", "--format", "json").splitlines() if line]
        return {port["PublishedPort"] for c in containers for port in c.get("Publishers") or [] if port["PublishedPort"]}

    def ensure_running(self, service: str) -> None:
        if service not in self.running_services():
            self("up", "--detach", "--wait", service)

    def exec(
        self, service: str, command: list[str], *, host_user: bool = True, env: Env = None, check: bool = True
    ) -> int:
        return self("exec", *self._flags(host_user, env), service, *command, check=check)

    def run_once(
        self,
        service: str,
        command: list[str],
        *,
        deps: bool = False,
        host_user: bool = True,
        env: Env = None,
        check: bool = True,
    ) -> int:
        """Run `command` in a throwaway container of `service`; works while the stack is down."""
        flags = ["--rm", *([] if deps else ["--no-deps"]), *self._flags(host_user, env)]
        return self("run", *flags, service, *command, check=check)

    def in_service(
        self,
        service: str,
        command: list[str],
        *,
        deps: bool = False,
        host_user: bool = True,
        env: Env = None,
        check: bool = True,
    ) -> int:
        """exec into `service` when it is up, otherwise run a one-off container of it."""
        if service in self.running_services():
            return self.exec(service, command, host_user=host_user, env=env, check=check)
        return self.run_once(service, command, deps=deps, host_user=host_user, env=env, check=check)

    @cached_property
    def host_user(self) -> str:
        """uid:gid the dev containers run as (deployment/.env), so bind-mounted files stay yours."""
        env = envfile.read(DEPLOYMENT_DIR / ".env")
        uid = env.get("HOST_UID") or str(os.getuid() if hasattr(os, "getuid") else 1000)
        gid = env.get("HOST_GID") or str(os.getgid() if hasattr(os, "getgid") else 1000)
        return f"{uid}:{gid}"

    def _flags(self, host_user: bool, env: Env) -> list[str]:
        flags = [] if sys.stdin.isatty() else ["-T"]
        # Only dev bind-mounts the source; prod containers keep their own users.
        if host_user and self.env == "DEV":
            flags += ["--user", self.host_user, "-e", "HOME=/tmp", "-e", "COMPOSER_HOME=/tmp/composer"]
        for name, value in (env or {}).items():
            flags += ["-e", f"{name}={value}"]
        return flags


def _checked(code: int, check: bool) -> int:
    if check and code:
        raise typer.Exit(code)
    return code
