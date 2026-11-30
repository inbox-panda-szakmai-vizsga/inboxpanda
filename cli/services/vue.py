import json

from ._base import BaseService


class VueService(BaseService):
    @property
    def scripts(self) -> dict[str, str]:
        package = json.loads((self.component.folder / "package.json").read_text(encoding="utf-8"))
        return package.get("scripts", {})

    @property
    def is_nuxt(self) -> bool:
        return (self.component.folder / "nuxt.config.ts").exists()

    def npm(self, args: list[str], *, check: bool = True) -> int:
        return self.run(["npm", *args], check=check)

    def install(self) -> int:
        # A throwaway container, so a running dev server isn't left without node_modules mid-install.
        return self.compose.run_once(self.service, ["npm", "ci"])

    def script(self, name: str) -> int:
        """`npm run <name>` if package.json defines it; 0 (with a note) if it doesn't."""
        if name not in self.scripts:
            self.component.console(f"no `{name}` script in package.json, skipping")
            return 0
        return self.npm(["run", name], check=False)

    def typecheck(self) -> int:
        command = ["npx", "nuxt", "typecheck"] if self.is_nuxt else ["npx", "vue-tsc", "-b"]
        return self.run(command, check=False)
