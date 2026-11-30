from control import ControlProject
from tenant import TenantProject
from ._base import ProjectBase


class CICommands(ProjectBase):
    def __init__(self, *, tenant: TenantProject, control: ControlProject, **kw):
        super().__init__(name="ci", **kw)
        self.tenant = tenant
        self.control = control

        self.vue = [self.tenant.vue, self.control.vue]
        self.laravel = [self.control.laravel, self.tenant.laravel]

    def full_deploy_command(self):
        self.compose("pull")
        self.recreate_containers_command()
        self.migrate_command()

    def recreate_containers_command(self):
        self.compose("up", "-d", "--remove-orphans")

    def migrate_command(self):
        for backend in self.laravel:
            backend.migrate_command(cli=True)
