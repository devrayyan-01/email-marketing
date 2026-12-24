"""Exercise the installer command sequence without creating a server or exposing ports."""
from pathlib import Path
import sys
import unittest
from unittest.mock import MagicMock, patch

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import prepare_vps as vps


class PrivateInstall(unittest.TestCase):
    def setUp(self):
        self.folder = MagicMock(spec=Path)
        self.folder.exists.return_value = False
        self.folder.is_symlink.return_value = False
        for fixture in [patch.object(vps, "PRIVATE", self.folder),
                        patch.object(vps.sys, "platform", "linux"),
                        patch.object(vps.os, "geteuid", return_value=0, create=True),
                        patch.dict(vps.os.environ, {"DOCKER_HOST": ""})]:
            fixture.start()
            self.addCleanup(fixture.stop)

    def install(self):
        vps.install("campaigns.sender.org", "owner@sender.org")

    def test_private_start(self):
        with patch("builtins.print"), patch.object(vps, "run", side_effect=["default", "", "", "", ""]) as run, \
                patch.object(vps, "prepare", return_value=["docker", "compose"]) as prepare:
            self.install()
            prepare.assert_called_once_with(self.folder, "campaigns.sender.org", "owner@sender.org")
            self.assertEqual(run.call_args_list[-2].args, ("docker", "compose", "up", "-d",
                                                           "--build", "--wait", "backend"))
            self.assertEqual(run.call_args_list[-1].args[-3:], ("php", "infra/preflight.php", "--bootstrap"))
            self.assertFalse(any("frontend" in call.args for call in run.call_args_list))

    def test_existing_private_files(self):
        self.folder.exists.return_value = True
        with patch.object(vps, "run") as run, self.assertRaises(SystemExit):
            self.install()
        run.assert_not_called()

    def test_remote_context_or_existing_stack(self):
        for results in (["remote"], ["default", "container"], ["default", "", "volume"]):
            with patch.object(vps, "run", side_effect=results), patch.object(vps, "prepare") as prepare:
                with self.assertRaises(SystemExit):
                    self.install()
                prepare.assert_not_called()

    def test_environment_overrides_rejected_before_writing(self):
        with patch.dict(vps.os.environ, {"PUBLIC_HOST": "wrong.sender.org"}), patch.object(vps, "run") as run:
            with self.assertRaises(SystemExit):
                vps.prepare(self.folder, "campaigns.sender.org", "owner@sender.org")
            run.assert_not_called()


if __name__ == "__main__":
    unittest.main()
