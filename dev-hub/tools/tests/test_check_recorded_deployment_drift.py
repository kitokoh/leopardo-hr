import sys
import unittest
from pathlib import Path
from urllib.parse import urlparse

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import check_recorded_deployment_drift as guard


SHA_OLD = "1" * 40
SHA_MAIN = "2" * 40


class FixtureFetcher:
    def __init__(
        self,
        *,
        kind="api",
        version="4.35.7",
        sha=SHA_OLD,
        attempts=None,
        lag=0,
        health_error=False,
        status_error=False,
    ):
        self.kind = kind
        self.version = version
        self.sha = sha
        self.attempts = attempts or [(10, SHA_OLD, "success", "v4.35.7")]
        self.lag = lag
        self.health_error = health_error
        self.status_error = status_error
        self.calls = []

    def __call__(self, url, token):
        self.calls.append((url, token))
        parsed = urlparse(url)
        if parsed.netloc != "api.github.com":
            if self.health_error:
                raise OSError("offline health endpoint")
            payload = {"status": "ok", "version": self.version}
            if self.kind == "web":
                payload["sha"] = self.sha
            return payload

        if parsed.path.endswith("/deployments"):
            return [
                {"id": deployment_id, "sha": sha, "description": description}
                for deployment_id, sha, state, description in self.attempts
            ]
        if "/statuses" in parsed.path:
            if self.status_error:
                raise OSError("offline deployment status")
            deployment_id = int(parsed.path.split("/")[-2])
            for current_id, _sha, state, _description in self.attempts:
                if current_id == deployment_id:
                    return [{"state": state}]
        if "/compare/" in parsed.path:
            return {"ahead_by": self.lag, "status": "ahead" if self.lag else "identical"}
        raise AssertionError(f"Unexpected offline request: {url}")


class RecordedDeploymentDriftTest(unittest.TestCase):
    def run_guard(self, fetcher, *, kind="api", base_url="https://api.example.test/api/v1"):
        return guard.evaluate(
            kind=kind,
            base_url=base_url,
            environment="Production – api-vps" if kind == "api" else "Production – web-cloudflare",
            repository="kitokoh/leopardo-hr",
            branch="main",
            token="offline-test-token",
            fetch_json=fetcher,
        )

    def test_exact_probe_targets(self):
        self.assertEqual(
            guard.resolve_probe_url("api", "https://api.example.test/api/v1"),
            "https://api.example.test/api/v1/health",
        )
        self.assertEqual(
            guard.resolve_probe_url("web", "https://web.example.test"),
            "https://web.example.test/api/meta/version",
        )

    def test_missing_variable_is_inconclusive_without_network(self):
        fetcher = FixtureFetcher()
        result = guard.evaluate(
            kind="api",
            base_url="",
            environment="Production – api-vps",
            repository="kitokoh/leopardo-hr",
            branch="main",
            token="offline-test-token",
            fetch_json=fetcher,
        )
        self.assertEqual(result.code, 2)
        self.assertIn("NON CONCLUANT", result.message)
        self.assertEqual(fetcher.calls, [])

    def test_unreadable_health_is_inconclusive(self):
        result = self.run_guard(FixtureFetcher(health_error=True))
        self.assertEqual(result.code, 2)
        self.assertIn("santé/version servie illisible", result.message)

    def test_unreadable_deployment_status_is_inconclusive(self):
        result = self.run_guard(FixtureFetcher(status_error=True))
        self.assertEqual(result.code, 2)
        self.assertIn("statut du déploiement 10 illisible", result.message)

    def test_legacy_render_target_is_rejected_without_request(self):
        fetcher = FixtureFetcher()
        result = self.run_guard(fetcher, base_url="https://old-production.onrender.com")
        self.assertEqual(result.code, 2)
        self.assertIn("Render historique", result.message)
        self.assertEqual(fetcher.calls, [])

    def test_failed_attempt_with_previous_success_proves_rollback_baseline(self):
        fetcher = FixtureFetcher(
            version="4.35.7",
            attempts=[
                (11, SHA_MAIN, "failure", "release v4.35.8"),
                (10, SHA_OLD, "success", "release v4.35.7"),
            ],
            lag=4,
        )
        result = self.run_guard(fetcher)
        self.assertEqual(result.code, 0)
        self.assertIn("Dernière tentative 11 en failure", result.message)
        self.assertIn("rollback/ancienne release confirmé", result.message)
        self.assertIn("Retard de release par rapport à main: 4 commit(s)", result.message)

    def test_served_version_mismatch_is_a_drift(self):
        result = self.run_guard(FixtureFetcher(version="4.35.9"))
        self.assertEqual(result.code, 1)
        self.assertIn("version servie 4.35.9 ≠ version déployée 4.35.7", result.message)

    def test_web_worker_must_match_recorded_version_and_sha(self):
        fetcher = FixtureFetcher(kind="web", version="4.35.7", sha=SHA_OLD)
        result = self.run_guard(fetcher, kind="web", base_url="https://web.example.test")
        self.assertEqual(result.code, 0)
        self.assertTrue(fetcher.calls[0][0].endswith("/api/meta/version"))

        mismatched = FixtureFetcher(kind="web", version="4.35.7", sha=SHA_MAIN)
        result = self.run_guard(mismatched, kind="web", base_url="https://web.example.test")
        self.assertEqual(result.code, 1)
        self.assertIn(f"SHA Worker {SHA_MAIN} ≠ SHA GitHub {SHA_OLD}", result.message)


if __name__ == "__main__":
    unittest.main()
