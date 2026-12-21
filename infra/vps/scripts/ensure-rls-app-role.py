#!/usr/bin/env python3
"""Reconcile the VDS runtime PostgreSQL role without printing credentials.

`DB_URL` remains the production owner URL used for migrations and encrypted
backups. `DB_APP_URL` is the restricted `leopardo_app` URL supplied to the
long-running API, queue worker, and scheduler containers.
"""

from __future__ import annotations

import os
import re
import secrets
import shlex
import subprocess
import sys
import tempfile
from pathlib import Path
from urllib.parse import parse_qsl, quote, unquote, urlsplit, urlunsplit


BASE_DIR = Path(os.environ.get("LEOPARDO_BASE_DIR", "/opt/leopardo"))
ENV_FILE = BASE_DIR / ".env"
ROLE_SQL = Path(__file__).resolve().parents[3] / "api" / "database" / "scripts" / "rls" / "create-app-role.sql"
APP_ROLE = "leopardo_app"
SAFE_ENV_VALUE = re.compile(r"^[A-Za-z0-9 .:/@?&=+,_~%\-]*$")


def read_env(path: Path) -> dict[str, str]:
    values: dict[str, str] = {}
    for raw in path.read_text(encoding="utf-8").splitlines():
        line = raw.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, value = line.split("=", 1)
        value = value.strip()
        if len(value) >= 2 and value[0] == value[-1] and value[0] in "\"'":
            value = value[1:-1]
        values[key.strip()] = value
    return values


def require_database_url(name: str, value: str | None) -> str:
    if not isinstance(value, str) or not value:
        raise ValueError(f"{name} is absent from {ENV_FILE}.")
    parts = urlsplit(value)
    if parts.scheme not in {"postgres", "postgresql"} or not parts.hostname or not parts.path:
        raise ValueError(f"{name} is not a complete PostgreSQL URL.")
    if not SAFE_ENV_VALUE.fullmatch(value):
        raise ValueError(f"{name} cannot be represented safely in the VDS .env file.")
    return value


def require_app_password(value: str) -> str:
    # The role SQL receives this value through psql's stdin meta-command. Keep
    # it to the format generated below so encoded newlines or psql metacharacters
    # cannot turn a credential into additional SQL input.
    if not re.fullmatch(r"[0-9a-f]{64}", value):
        raise ValueError("DB_APP_URL password must be a 64-character generated hex secret.")
    return value


def database_identity(url: str) -> tuple[object, ...]:
    parts = urlsplit(url)
    return (
        parts.scheme.lower(),
        (parts.hostname or "").lower(),
        parts.port or 5432,
        unquote(parts.path),
        tuple(sorted(parse_qsl(parts.query, keep_blank_values=True))),
    )


def application_url(admin_url: str, password: str) -> str:
    parts = urlsplit(admin_url)
    host = parts.hostname or ""
    if ":" in host and not host.startswith("["):
        host = f"[{host}]"
    port = f":{parts.port}" if parts.port else ""
    netloc = f"{APP_ROLE}:{quote(password, safe='')}@{host}{port}"
    return urlunsplit((parts.scheme, netloc, parts.path, parts.query, parts.fragment))


def direct_database_url(database_url: str) -> str:
    """Use Neon’s direct endpoint for role DDL, never its transaction pooler."""
    parts = urlsplit(database_url)
    userinfo, separator, hostport = parts.netloc.rpartition("@")
    if not separator:
        hostport = parts.netloc
    hostport = hostport.replace("-pooler.", ".", 1)
    netloc = f"{userinfo}@{hostport}" if separator else hostport
    return urlunsplit((parts.scheme, netloc, parts.path, parts.query, parts.fragment))


def psql_failure_signature(stderr: str) -> str:
    """Return a safe SQLSTATE and category, never query text or credentials."""
    state_match = re.search(r"\b(?:SQLSTATE\s+|ERROR:\s+)([0-9A-Z]{5})\b", stderr, re.IGNORECASE)
    state = state_match.group(1) if state_match else "unavailable"
    folded = stderr.casefold()
    if "create-app-role.sql" in folded or "permission denied to create role" in folded:
        category = "role-administration"
    elif "permission denied" in folded or "must be able to set role" in folded:
        category = "database-permission"
    elif "must be owner" in folded or "not owner of" in folded:
        category = "object-ownership"
    elif "does not exist" in folded:
        category = "missing-database-object"
    elif "syntax error" in folded:
        category = "sql-syntax"
    elif "password authentication failed" in folded or "authentication failed" in folded:
        category = "authentication"
    else:
        category = "postgres-error"
    return f"SQLSTATE {state}; category={category}"


def run_psql_admin(password: str) -> None:
    if not ROLE_SQL.is_file():
        raise ValueError(f"SQL du rôle applicatif absent du bundle: {ROLE_SQL.name}.")

    values = read_env(ENV_FILE)
    admin_direct_url = direct_database_url(require_database_url("DB_URL", values.get("DB_URL")))
    ssl_mode = values.get("DB_SSLMODE", "require") or "require"
    if ssl_mode not in {"disable", "allow", "prefer", "require", "verify-ca", "verify-full"}:
        raise ValueError("DB_SSLMODE is not a supported PostgreSQL SSL mode.")
    descriptor, temporary = tempfile.mkstemp(prefix=".leopardo-db-admin-", dir=BASE_DIR, text=True)
    temp_path = Path(temporary)
    try:
        os.fchmod(descriptor, 0o600)
        with os.fdopen(descriptor, "w", encoding="utf-8") as env_file:
            env_file.write(f'DB_URL="{admin_direct_url}"\nDB_SSLMODE="{ssl_mode}"\n')
            env_file.flush()
            os.fsync(env_file.fileno())

        sql = ROLE_SQL.read_text(encoding="utf-8")
        psql_input = f"\\set app_role {APP_ROLE}\n\\set app_password {password}\n{sql}"
        shell = (
            "set -a; . /run/leopardo-db-admin.env; set +a; "
            'export PGSSLMODE="${DB_SSLMODE:-require}"; '
            'exec psql "$DB_URL" -X -v ON_ERROR_STOP=1 -v VERBOSITY=verbose -f /dev/stdin'
        )
        command = [
            "docker",
            "run",
            "--rm",
            "-i",
            "--entrypoint",
            "sh",
            "--mount",
            f"type=bind,src={temp_path},dst=/run/leopardo-db-admin.env,readonly",
            "postgres:18-alpine",
            "-ceu",
            shell,
        ]
        result = subprocess.run(command, input=psql_input, text=True, capture_output=True, check=False)
        if result.returncode != 0:
            signature = psql_failure_signature(result.stderr)
            raise RuntimeError(f"PostgreSQL role bootstrap failed (psql exit {result.returncode}; {signature}).")
    finally:
        try:
            temp_path.unlink()
        except FileNotFoundError:
            pass


def verify_app_connection(app_url: str) -> None:
    descriptor, temporary = tempfile.mkstemp(prefix=".leopardo-db-app-", dir=BASE_DIR, text=True)
    temp_path = Path(temporary)
    try:
        os.fchmod(descriptor, 0o600)
        with os.fdopen(descriptor, "w", encoding="utf-8") as env_file:
            env_file.write(f'DB_URL="{app_url}"\nDB_SSLMODE="require"\n')
            env_file.flush()
            os.fsync(env_file.fileno())

        query = (
            "SELECT concat(current_user, ':', rolsuper::text, ':', rolbypassrls::text) "
            "FROM pg_roles WHERE rolname = current_user"
        )
        shell = (
            "set -a; . /run/leopardo-db-app.env; set +a; "
            'export PGSSLMODE="${DB_SSLMODE:-require}"; '
            f'psql "$DB_URL" -XqAt -v ON_ERROR_STOP=1 -c {shlex.quote(query)}'
        )
        command = [
            "docker",
            "run",
            "--rm",
            "--entrypoint",
            "sh",
            "--mount",
            f"type=bind,src={temp_path},dst=/run/leopardo-db-app.env,readonly",
            "postgres:18-alpine",
            "-ceu",
            shell,
        ]
        result = subprocess.run(command, text=True, capture_output=True, check=False)
        expected = f"{APP_ROLE}:false:false"
        if result.returncode != 0 or result.stdout.strip() != expected:
            raise RuntimeError("The restricted database connection did not verify as leopardo_app NOSUPERUSER NOBYPASSRLS.")
    finally:
        try:
            temp_path.unlink()
        except FileNotFoundError:
            pass


def save_app_url(path: Path, app_url: str) -> None:
    lines = path.read_text(encoding="utf-8").splitlines()
    output: list[str] = []
    written = False
    for raw in lines:
        if raw.strip() and not raw.lstrip().startswith("#") and "=" in raw:
            key = raw.split("=", 1)[0].strip()
            if key == "DB_APP_URL":
                if not written:
                    output.append(f'DB_APP_URL="{app_url}"')
                    written = True
                continue
        output.append(raw)
    if not written:
        output.append(f'DB_APP_URL="{app_url}"')

    descriptor, temporary = tempfile.mkstemp(prefix=".env.rls-", dir=path.parent, text=True)
    try:
        os.fchmod(descriptor, 0o600)
        with os.fdopen(descriptor, "w", encoding="utf-8") as env_file:
            env_file.write("\n".join(output) + "\n")
            env_file.flush()
            os.fsync(env_file.fileno())
        os.replace(temporary, path)
        os.chmod(path, 0o600)
    except Exception:
        try:
            os.unlink(temporary)
        except FileNotFoundError:
            pass
        raise


def main() -> int:
    try:
        if not ENV_FILE.is_file():
            raise ValueError(f"{ENV_FILE} is missing.")
        values = read_env(ENV_FILE)
        admin_url = require_database_url("DB_URL", values.get("DB_URL"))
        existing_app_url = values.get("DB_APP_URL", "")

        if existing_app_url:
            existing_app_url = require_database_url("DB_APP_URL", existing_app_url)
            if database_identity(existing_app_url) != database_identity(admin_url):
                raise ValueError("DB_APP_URL and DB_URL do not identify the same database.")
            app_parts = urlsplit(existing_app_url)
            if unquote(app_parts.username or "") != APP_ROLE or not app_parts.password:
                raise ValueError("DB_APP_URL must contain the leopardo_app login and its password.")
            password = require_app_password(unquote(app_parts.password))
            app_url = existing_app_url
        else:
            password = require_app_password(secrets.token_hex(32))
            app_url = application_url(admin_url, password)

        run_psql_admin(password)
        verify_app_connection(app_url)
        save_app_url(ENV_FILE, app_url)
        print("Rôle PostgreSQL leopardo_app vérifié (NOSUPERUSER, NOBYPASSRLS); DB_APP_URL enregistré sans afficher le secret.")
        return 0
    except Exception as error:
        print(f"::error::RLS application role setup failed: {error}", file=sys.stderr)
        return 1


if __name__ == "__main__":
    raise SystemExit(main())
