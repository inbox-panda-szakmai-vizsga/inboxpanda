import base64
import secrets
import xml.etree.ElementTree as ET
from typing import TYPE_CHECKING

from services.compose import Env
from ._base import BaseService

if TYPE_CHECKING:  # base.laravel imports this module, so a runtime import would be circular
    from base.laravel import LaravelBase


def generate_app_key() -> str:
    """The APP_KEY `artisan key:generate` writes for the default AES-256-CBC cipher, without a container."""
    return "base64:" + base64.b64encode(secrets.token_bytes(32)).decode()


class LaravelService(BaseService):
    def __init__(self, component: "LaravelBase") -> None:
        super().__init__(component)

    def artisan(self, args: list[str], *, deps: bool = True, env: Env = None, check: bool = True) -> int:
        return self.run(["php", "artisan", *args], deps=deps, env=env, check=check)

    def test_env(self) -> dict[str, str]:
        """phpunit.xml's <env> values, to pass to the test container explicitly.

        Compose sets DB_CONNECTION, QUEUE_CONNECTION, … as real environment variables, and
        Laravel reads those before phpunit.xml's <env> entries. Without this the tests would run
        against the dev Postgres database (and RefreshDatabase would wipe it).
        """
        root = ET.parse(self.component.folder / "phpunit.xml").getroot()
        return {env.get("name", ""): env.get("value", "") for env in root.iterfind("./php/env")}

    def composer(self, args: list[str], *, check: bool = True) -> int:
        return self.run(["composer", *args], check=check)

    @property
    def database(self) -> tuple[str, str]:
        """(user, database) this plane connects with, as compose resolves them."""
        env = self.compose.config["services"][self.service]["environment"]
        return env["DB_USERNAME"], env["DB_DATABASE"]

    def psql(self, args: list[str]) -> int:
        user, database = self.database
        self.compose.ensure_running("postgres")
        return self.compose.exec("postgres", ["psql", "-U", user, "-d", database, *args], host_user=False)

    def ensure_database(self) -> None:
        """Create the database if it's missing. The init script only runs when the volume is new."""
        user, database = self.database
        self.compose.ensure_running("postgres")
        query = f"SELECT 1 FROM pg_database WHERE datname = '{database.replace("'", "''")}'"
        found = self.compose.capture("exec", "-T", "postgres", "psql", "-U", user, "-d", "postgres", "-tAc", query)
        if found.strip() != "1":
            self.component.console(f"creating database {database}")
            self.compose("exec", "-T", "postgres", "createdb", "-U", user, database)
