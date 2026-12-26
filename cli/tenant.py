from base.project import BaseProject
from base.laravel import LaravelBase
from base.vue import VueBase
from config import ROOT

from base._base import BaseTyper


class TenantProject(BaseProject):
    def __init__(self, parent: BaseTyper):
        self.vue = VueBase(parent=self, folder=ROOT / "tenant-site")
        self.laravel = LaravelBase(parent=self, folder=ROOT / "tenant-plane")
        self.demo = VueBase(name="demo", parent=self, folder=ROOT / "demo-site")
        super().__init__(name="tenant", parent=parent, sub_components=[self.vue, self.laravel, self.demo])
