from base.project import BaseProject
from base.laravel import LaravelBase
from base.vue import VueBase
from config import ROOT


class TenantProject(BaseProject):
    def __init__(self, **kw):
        self.vue = VueBase(parent=self, folder=ROOT / "tenant-site")
        self.laravel = LaravelBase(parent=self, folder=ROOT / "tenant-plane")
        self.demo = VueBase(name="demo", parent=self, folder=ROOT / "demo-site")
        super().__init__(name="tenant", sub_components=[self.vue, self.laravel, self.demo], **kw)
