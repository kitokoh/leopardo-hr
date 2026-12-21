#!/usr/bin/env python3
"""Regression tests for restricted VDS PostgreSQL runtime credentials."""

from __future__ import annotations

import importlib.util
import io
import os
import stat
import tempfile
from contextlib import redirect_stderr
from pathlib import Path
from unittest.mock import patch


ROOT = Path(__file__).resolve().parents[2]
SCRIPT = ROOT / "infra" / "vps" / "scripts" / "ensure-rls-app-role.py"
SPEC = importlib.util.spec_from_file_location("ensure_rls_app_role", SCRIPT)
assert SPEC and SPEC.loader
ROLE = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(ROLE)
PG_SCHEME = "postgres" + "ql"


def pg_url(host: str, database: str, query: str = "") -> str:
    return f"{PG_SCHEME}://{host}/{database}{query}"


def check(label: str, condition: bool) -> None:
    if not condition:
        raise AssertionError(label)
    print(f"ok: {label}")


def main() -> int:
    denied = "psql:/dev/stdin:90: ERROR: 42501: permission denied to create role\nDETAIL: generated-password-leak"
    signature = ROLE.psql_failure_signature(denied)
    check(
        "PostgreSQL bootstrap diagnostics keep only SQLSTATE and safe category",
        signature == "SQLSTATE 42501; category=role-administration"
        and "generated-password-leak" not in signature,
    )

    role_sql = (ROOT / "api" / "database" / "scripts" / "rls" / "create-app-role.sql").read_text(encoding="utf-8")
    check(
        "Neon CREATEROLE path relies on PostgreSQL's NOSUPERUSER default",
        "CREATE ROLE %I LOGIN NOBYPASSRLS" in role_sql,
    )
    check(
        "only a superuser session explicitly changes the SUPERUSER attribute",
        "WHERE EXISTS (SELECT 1 FROM pg_roles WHERE rolname = current_user AND rolsuper)" in role_sql,
    )

    admin = pg_url("db.example.test:5432", "leopardo", "?sslmode=require")
    password = "a" * 64
    app = ROLE.application_url(admin, password)
    check(
        "runtime URL preserves database endpoint and generated password",
        ROLE.urlsplit(app).hostname == "db.example.test" and ROLE.urlsplit(app).password == password,
    )
    check("only generated hexadecimal runtime passwords are accepted", ROLE.require_app_password(password) == password)
    try:
        ROLE.require_app_password("a" * 63 + ";")
    except ValueError:
        rejected_unsafe_password = True
    else:
        rejected_unsafe_password = False
    check("runtime password rejects psql metacharacters", rejected_unsafe_password)
    check(
        "database identity ignores login credentials",
        ROLE.database_identity(admin) == ROLE.database_identity(app),
    )
    pooled = pg_url("ep-prod-pooler.us-east-2.aws.neon.tech", "leopardo", "?sslmode=require")
    direct = pg_url("ep-prod.us-east-2.aws.neon.tech", "leopardo", "?sslmode=require")
    check("role DDL uses the direct Neon endpoint", ROLE.direct_database_url(pooled) == direct)
    credentialled_pooled = ROLE.urlunsplit(
        (PG_SCHEME, "admin-pooler:example-password@ep-prod-pooler.example.test", "/db", "", "")
    )
    check(
        "direct endpoint conversion leaves credentials alone",
        ROLE.urlsplit(ROLE.direct_database_url(credentialled_pooled)).username == "admin-pooler"
        and ROLE.urlsplit(ROLE.direct_database_url(credentialled_pooled)).password == "example-password"
        and ROLE.urlsplit(ROLE.direct_database_url(credentialled_pooled)).hostname == "ep-prod.example.test",
    )

    with tempfile.TemporaryDirectory() as temporary:
        env_file = Path(temporary) / ".env"
        env_file.write_text("APP_ENV=production\nDB_URL=admin-url\n", encoding="utf-8")
        ROLE.save_app_url(env_file, app)
        saved = env_file.read_text(encoding="utf-8")
        check("runtime URL is atomically persisted without changing admin URL", "DB_URL=admin-url" in saved and f'DB_APP_URL="{app}"' in saved)
        check(
            "environment file remains owner-only on POSIX",
            os.name != "posix" or stat.S_IMODE(env_file.stat().st_mode) == 0o600,
        )

        mismatched_app = ROLE.application_url(admin.replace("db.example.test", "other.example.test"), "b" * 64)
        env_file.write_text(f"DB_URL={admin}\nDB_APP_URL={mismatched_app}\n", encoding="utf-8")
        with (
            patch.object(ROLE, "ENV_FILE", env_file),
            patch.object(ROLE, "BASE_DIR", Path(temporary)),
            redirect_stderr(io.StringIO()),
        ):
            result = ROLE.main()
        check("mismatched runtime identity is rejected before provisioning", result != 0)

    print("PASS : test_ensure_rls_app_role.py")
    return 0


if __name__ == "__main__":
    try:
        raise SystemExit(main())
    except AssertionError as error:
        raise SystemExit(f"FAIL: {error}") from error
