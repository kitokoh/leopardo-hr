"""Offline regression cases for the two release gates (issue #10784)."""
import subprocess
import unittest
from unittest.mock import patch

import wait_release_checks as gate

SHA = "a" * 40
REQUIRED = ["lint", "structure"]


def check(name, status="completed", conclusion="success"):
    return dict(name=name, head_sha=SHA, status=status, conclusion=conclusion,
                app={"slug": "github-actions"})


class ReleaseChecksTest(unittest.TestCase):
    def test_absent_then_running_then_green_on_same_commit(self):
        snapshots = iter([[], [check("lint"), check("structure", "in_progress", None)],
                          [check("lint"), check("structure"), check("optional", conclusion="failure")]])
        calls, sleeps = [], []

        def fetch(sha, remaining):
            calls.append(sha)
            return next(snapshots)

        gate.wait_for_checks(SHA, REQUIRED, fetch, sleep=sleeps.append)
        self.assertEqual(calls, [SHA] * 3)
        self.assertEqual(sleeps, [gate.INTERVAL] * 2)

    def test_one_green_result_does_not_mask_another_running_check(self):
        runs = [check("lint"), check("lint", "queued", None), check("structure")]
        self.assertEqual(gate.classify(SHA, set(REQUIRED), runs), (set(), {"lint"}, set()))

    def test_terminal_non_success_always_stops_without_retry(self):
        for result in ["failure", "cancelled", "timed_out", "skipped", "neutral",
                       "stale", "action_required", "startup_failure", None]:
            with self.subTest(result=result), self.assertRaisesRegex(ValueError, "lint"):
                gate.wait_for_checks(SHA, REQUIRED,
                                     lambda *_: [check("lint"), check("lint", conclusion=result)],
                                     sleep=lambda _: self.fail("unexpected retry"))

    def test_missing_or_queued_expires(self):
        for runs in ([], [check("lint"), check("structure", "queued", None)]):
            now = [0]

            def advance(seconds):
                now[0] += seconds

            with self.subTest(runs=runs), patch.object(gate, "TIMEOUT", 31):
                with self.assertRaises(TimeoutError):
                    gate.wait_for_checks(SHA, REQUIRED, lambda *_: runs, lambda: now[0], advance)
                self.assertEqual(now[0], 31)

    def test_wrong_commit_or_provider_or_inconsistent_result_fails(self):
        for changes in ({"head_sha": "b" * 40}, {"app": {"slug": "other"}},
                        {"status": "in_progress"}, {"status": "unknown"}):
            with self.subTest(changes=changes), self.assertRaises(ValueError):
                gate.classify(SHA, set(REQUIRED), [dict(check("lint"), **changes)])

    def test_refuses_invalid_inputs(self):
        for sha, names in (("main", REQUIRED), (SHA, []), (SHA, [""])):
            with self.assertRaises(ValueError):
                gate.wait_for_checks(sha, names, fetch=lambda *_: self.fail("unexpected request"))

    @patch.dict("os.environ", GITHUB_REPOSITORY="example/project")
    @patch("wait_release_checks.subprocess.run")
    def test_reads_every_page_and_rejects_incomplete_responses(self, run):
        run.return_value.stdout = b'[{"check_runs":[]},{"check_runs":[{"name":"second"}]}]'
        self.assertEqual(gate.read_checks(SHA, 100), [{"name": "second"}])
        command = run.call_args.args[0]
        self.assertIn("--paginate", command)
        self.assertIn("--slurp", command)
        self.assertIn(f"/commits/{SHA}/check-runs?filter=latest", command[-1])
        self.assertTrue(run.call_args.kwargs["check"])
        for invalid in (b"[]", b"{}", b'[{"check_runs":[]},{}]', b"broken"):
            run.return_value.stdout = invalid
            with self.assertRaises(ValueError):
                gate.read_checks(SHA, 20)
        run.side_effect = subprocess.CalledProcessError(1, "gh")
        with self.assertRaises(subprocess.CalledProcessError):
            gate.read_checks(SHA, 30)


if __name__ == "__main__":
    unittest.main()
