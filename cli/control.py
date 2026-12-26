from base.project import BaseProject
from base.laravel import LaravelBase
from base.vue import VueBase
from config import ROOT

from base._base import BaseTyper


class ControlProject(BaseProject):
    def __init__(self, parent: BaseTyper):
        self.vue = VueBase(parent=self, folder=ROOT / "control-site")
        self.laravel = LaravelBase(parent=self, folder=ROOT / "control-plane")
        super().__init__(name="control", parent=parent, sub_components=[self.vue, self.laravel])
