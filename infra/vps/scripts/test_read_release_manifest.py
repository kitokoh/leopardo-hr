"""Offline fixture tests for the production manifest parser."""

import subprocess
import sys
import tempfile
import unittest
from pathlib import Path

from read_release_manifest import MAX_BYTES, parse_manifest


REPO = "ghcr.io/example/leopardo"
TAG = "v4.35.7"
SHA = "a" * 40
DIGEST = "sha256:" + "b" * 64
MANIFEST = (
    f"image: {REPO}:{TAG}\n"
    f"digest: {DIGEST}\n"
    f"built: 2026-12-21T06:00:30Z\n"
    f"revision: {SHA}\n"
).encode("ascii")


class ReleaseManifestTest(unittest.TestCase):
    def test_returns_only_immutable_reference(self):
        self.assertEqual(parse_manifest(MANIFEST, REPO, TAG, SHA), f"{REPO}@{DIGEST}")
        self.assertEqual(parse_manifest(MANIFEST[:-1], REPO, TAG, SHA), f"{REPO}@{DIGEST}")

    def test_rejects_malformed_or_wrong_identity(self):
        for expected in (
            ("ghcr.io/example/other", TAG, SHA),
            (REPO, "v4.35.8", SHA),
            (REPO, TAG, "c" * 40),
            ("https://ghcr.io/example/leopardo", TAG, SHA),
            (REPO, "latest", SHA),
            (REPO, TAG, SHA.upper()),
        ):
            with self.subTest(expected=expected), self.assertRaises(ValueError):
                parse_manifest(MANIFEST, *expected)

    def test_rejects_untrusted_fields(self):
        cases = {
            "empty": b"",
            "oversized": b"x" * (MAX_BYTES + 1),
            "duplicate": MANIFEST + b"digest: repeated\n",
            "unknown": MANIFEST + b"extra: value\n",
            "blank": MANIFEST + b"\n",
            "missing": MANIFEST.split(b"\n", 1)[1],
            "bad-separator": MANIFEST.replace(b"image: ", b"image:", 1),
            "blank-field": MANIFEST.replace(DIGEST.encode(), b""),
            "wrong-digest-length": MANIFEST.replace(DIGEST.encode(), b"sha256:bbbb"),
            "noncanonical-digest": MANIFEST.replace(DIGEST.encode(), DIGEST.upper().encode()),
            "nonascii": MANIFEST.replace(b"image:", b"im\xffge:"),
            "wrong-timestamp": MANIFEST.replace(b"2026-12-21", b"2026-02-31"),
            "carriage-return": MANIFEST.replace(b"\n", b"\r\n"),
            "space-in-value": MANIFEST.replace(b"image: ", b"image:  ", 1),
        }
        for name, data in cases.items():
            with self.subTest(name=name), self.assertRaises(ValueError):
                parse_manifest(data, REPO, TAG, SHA)

    def test_cli_outputs_nothing_on_rejection_and_one_line_on_success(self):
        helper = Path(__file__).with_name("read_release_manifest.py")
        with tempfile.TemporaryDirectory() as folder:
            path = Path(folder) / "deploy-manifest.txt"
            args = [
                sys.executable, str(helper), "--manifest", str(path),
                "--repository", REPO, "--tag", TAG, "--revision", SHA,
            ]
            path.write_bytes(MANIFEST)
            result = subprocess.run(args, text=True, capture_output=True, check=True)
            self.assertEqual(result.stdout, f"{REPO}@{DIGEST}\n")
            self.assertEqual(result.stderr, "")
            path.write_bytes(MANIFEST + b"unknown: DO-NOT-LOG\n")
            result = subprocess.run(args, text=True, capture_output=True, check=False)
            self.assertNotEqual(result.returncode, 0)
            self.assertEqual(result.stdout, "")
            self.assertNotIn("DO-NOT-LOG", result.stderr)


if __name__ == "__main__":
    unittest.main()
