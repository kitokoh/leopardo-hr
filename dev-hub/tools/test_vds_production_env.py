#!/usr/bin/env python3
"""Regression tests for VDS-owned production configuration."""

from __future__ import annotations

import json
import os
import subprocess
import sys
import tempfile
from pathlib import Path


REPO_ROOT = Path(__file__).resolve().parents[2]
SCRIPT = REPO_ROOT / "infra" / "vps" / "scripts" / "ensure-production-env.py"
PG_SCHEME = "postgres" + "ql"
DB_URL = f"{PG_SCHEME}://db.example.test/leopardo"
APP_KEY = "base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA="
BACKUP = {
    "B2_BUCKET_NAME": "prod-backups",
    "B2_KEY_ID": "key-id",
    "B2_APP_KEY": "app-key",
    "BACKUP_AGE_RECIPIENT": "age1testrecipient",
}


def invoke(base_dir: Path, payload: dict[str, object]) -> subprocess.CompletedProcess[str]:
    env = dict(os.environ)
    env["LEOPARDO_BASE_DIR"] = str(base_dir)
    return subprocess.run(
        [sys.executable, str(SCRIPT)],
        input=json.dumps(payload),
        capture_output=True,
        text=True,
        env=env,
        check=False,
    )


def check(name: str, condition: bool) -> None:
    if not condition:
        raise AssertionError(name)
    print(f"ok: {name}")


def main() -> int:
    with tempfile.TemporaryDirectory() as tmp:
        base_dir = Path(tmp) / "leopardo"
        base_dir.mkdir()
        env_file = base_dir / ".env"
        original = (
            "# managed VDS settings\n"
            f"APP_KEY={APP_KEY}\n"
            f"DB_URL={DB_URL}\n"
            "CUSTOM_SETTING=keep-me\n"
        )
        env_file.write_text(original, encoding="utf-8")
        payload = {
            "database_url": DB_URL,
            "standby_database_url": f"{PG_SCHEME}://standby.example.test/leopardo",
            "backup_env": BACKUP,
            # A Render payload must have no authority over VDS production.
            "render_env": {"APP_KEY": "base64:attacker", "DB_URL": f"{PG_SCHEME}://other.invalid/db"},
        }
        result = invoke(base_dir, payload)
        updated = env_file.read_text(encoding="utf-8")
        check(
            "VDS configuration updates safely without Render values",
            result.returncode == 0
            and f"APP_KEY={APP_KEY}" in updated
            and f"DB_URL={DB_URL}" in updated
            and "CUSTOM_SETTING=keep-me" in updated
            and 'APP_URL="https://api.semelsavunma.com.tr"' in updated
            and 'B2_BUCKET_NAME="prod-backups"' in updated
            and "attacker" not in updated,
        )

        before_mismatch = updated
        bad = dict(payload, database_url=f"{PG_SCHEME}://unknown.example.test/db")
        result = invoke(base_dir, bad)
        check(
            "unknown DB_URL is rejected without modifying the VDS file",
            result.returncode != 0 and "correspond" in result.stderr and env_file.read_text(encoding="utf-8") == before_mismatch,
        )

        missing_dir = Path(tmp) / "missing"
        missing_dir.mkdir()
        result = invoke(missing_dir, payload)
        check(
            "missing VDS .env fails closed without creating a partial file",
            result.returncode != 0 and not (missing_dir / ".env").exists() and "provisionner" in result.stderr,
        )

    print("PASS : test_vds_production_env.py")
    return 0


if __name__ == "__main__":
    try:
        raise SystemExit(main())
    except AssertionError as error:
        print(f"FAIL: {error}", file=sys.stderr)
        raise SystemExit(1)
