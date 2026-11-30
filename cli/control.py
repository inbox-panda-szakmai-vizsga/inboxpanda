from base.project import BaseProject
from base.laravel import LaravelBase
from base.vue import VueBase
from config import ROOT


class ControlProject(BaseProject):
    def __init__(self, **kw):
        self.vue = VueBase(parent=self, folder=ROOT / "control-site")
        self.laravel = LaravelBase(parent=self, folder=ROOT / "control-plane")
        super().__init__(name="control", sub_components=[self.vue, self.laravel], **kw)
