#!/usr/bin/env python3
"""Create or validate the VDS .env from production API settings.

The payload arrives on stdin from the protected GitHub production workflow.
Secret values are never printed. An existing file remains authoritative when
Render is unavailable, but its APP_KEY and DB_URL must match known production
settings; any conflict with a reachable Render service fails closed.
"""

from __future__ import annotations

import json
import os
import re
import secrets
import sys
import tempfile
from pathlib import Path
from urllib.parse import urlparse


BASE_DIR = Path("/opt/leopardo")
ENV_FILE = BASE_DIR / ".env"
APP_URL = "https://api.semelsavunma.com.tr"
SAFE_VALUE = re.compile(r"^[A-Za-z0-9 .:/@?&=+,_~%\-]*$")

PASSTHROUGH_KEYS = {
    "CORS_EXTRA_ORIGIN",
    "SANCTUM_STATEFUL_DOMAINS",
    "R2_ACCOUNT_ID",
    "R2_ENDPOINT",
    "R2_REGION",
    "R2_BUCKET",
    "R2_LIBRARY_BUCKET",
    "R2_PUBLIC_URL",
    "R2_ACCESS_KEY_ID",
    "R2_SECRET_ACCESS_KEY",
    "AWS_ACCESS_KEY_ID",
    "AWS_SECRET_ACCESS_KEY",
    "AWS_DEFAULT_REGION",
    "AWS_BUCKET",
    "AWS_ENDPOINT",
    "AWS_URL",
    "MAIL_MAILER",
    "RESEND_KEY",
    "MAIL_HOST",
    "MAIL_PORT",
    "MAIL_USERNAME",
    "MAIL_PASSWORD",
    "MAIL_ENCRYPTION",
    "MAIL_FROM_ADDRESS",
    "MAIL_FROM_NAME",
    "STRIPE_SECRET_KEY",
    "STRIPE_WEBHOOK_SECRET",
    "STRIPE_PRICE_STARTER",
    "STRIPE_PRICE_BUSINESS",
    "STRIPE_PRICE_ENTERPRISE",
    "CHARGILY_API_KEY",
    "CHARGILY_WEBHOOK_SECRET",
    "GOOGLE_CLIENT_ID",
    "GOOGLE_CLIENT_SECRET",
    "GOOGLE_REDIRECT_URL",
    "FIREBASE_PROJECT_ID",
    "SENTRY_LARAVEL_DSN",
    "SENTRY_TRACES_SAMPLE_RATE",
    "B2_BUCKET_NAME",
    "B2_KEY_ID",
    "B2_APP_KEY",
    "BACKUP_AGE_RECIPIENT",
}


def require_safe(name: str, value: object) -> str:
    if not isinstance(value, str) or not value or not SAFE_VALUE.fullmatch(value):
        raise ValueError(f"La valeur de configuration {name} est absente ou non compatible avec le format .env sécurisé.")
    return value


def read_existing_env(path: Path) -> dict[str, str]:
    values: dict[str, str] = {}
    for raw_line in path.read_text(encoding="utf-8").splitlines():
        line = raw_line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, value = line.split("=", 1)
        value = value.strip()
        if len(value) >= 2 and value[0] == value[-1] and value[0] in "\"'":
            value = value[1:-1]
        values[key.strip()] = value
    return values


def env_quote(value: str) -> str:
    # Values are constrained above so they can safely be read by both Bash
    # (deploy-release.sh) and Docker Compose's --env-file parser.
    return f'"{value}"'


def update_existing_env(path: Path, updates: dict[str, str]) -> None:
    """Atomically update selected keys while preserving other lines verbatim."""
    lines = path.read_text(encoding="utf-8").splitlines()
    written: set[str] = set()
    output: list[str] = []
    for raw_line in lines:
        stripped = raw_line.strip()
        if not stripped or stripped.startswith("#") or "=" not in raw_line:
            output.append(raw_line)
            continue
        key = raw_line.split("=", 1)[0].strip()
        if key in updates:
            output.append(f"{key}={env_quote(updates[key])}")
            written.add(key)
        else:
            output.append(raw_line)
    for key, value in updates.items():
        if key not in written:
            output.append(f"{key}={env_quote(value)}")

    descriptor, temporary = tempfile.mkstemp(prefix=".env.", dir=path.parent, text=True)
    try:
        os.fchmod(descriptor, 0o600)
        with os.fdopen(descriptor, "w", encoding="utf-8") as env_file:
            env_file.write("\n".join(output) + "\n")
            env_file.flush()
            os.fsync(env_file.fileno())
        os.replace(temporary, path)
    except Exception:
        try:
            os.unlink(temporary)
        except FileNotFoundError:
            pass
        raise


def main() -> int:
    try:
        payload = json.load(sys.stdin)
        render_env = payload.get("render_env", {})
        if not isinstance(render_env, dict):
            raise ValueError("render_env doit être un objet.")

        render_database_url = render_env.get("DB_URL") or render_env.get("DATABASE_URL")
        known_database_urls = {
            value for value in (payload.get("database_url"), payload.get("standby_database_url"))
            if isinstance(value, str) and value
        }

        if ENV_FILE.exists():
            existing = read_existing_env(ENV_FILE)
            app_key = require_safe("APP_KEY", existing.get("APP_KEY"))
            database_url = require_safe("DB_URL", existing.get("DB_URL"))
            if not app_key.startswith("base64:"):
                raise ValueError("La clé APP_KEY existante n’est pas au format Laravel base64.")
            if urlparse(database_url).scheme not in {"postgres", "postgresql"}:
                raise ValueError("L’URL DB_URL existante n’est pas une URL PostgreSQL.")
            if known_database_urls and database_url not in known_database_urls:
                raise ValueError("DB_URL existante ne correspond ni à DATABASE_URL ni à STANDBY_DATABASE_URL; fichier préservé.")
            render_app_key = render_env.get("APP_KEY")
            if render_app_key and render_app_key != app_key:
                raise ValueError("APP_KEY du service Render différente de celle du VDS; fichier préservé.")
            if render_database_url and render_database_url != database_url:
                raise ValueError("DB_URL du service Render différente de celle du VDS; fichier préservé.")
            # The API hostname and backup credentials are updated while every
            # other setting/comment remains byte-for-byte as it was. If Render
            # is unavailable, this existing file remains the trusted source.
            updates = {"APP_URL": APP_URL}
            backup_keys = ("B2_BUCKET_NAME", "B2_KEY_ID", "B2_APP_KEY", "BACKUP_AGE_RECIPIENT")
            for key in backup_keys:
                value = payload.get("backup_env", {}).get(key)
                if isinstance(value, str) and value and SAFE_VALUE.fullmatch(value):
                    updates[key] = value
            update_existing_env(ENV_FILE, updates)
            print("Configuration VDS existante validée et préservée.")
            return 0

        app_key = require_safe("APP_KEY", render_env.get("APP_KEY"))
        if not app_key.startswith("base64:"):
            raise ValueError("La clé APP_KEY de l’API existante n’est pas au format Laravel base64.")

        database_url = render_database_url or payload.get("database_url")
        database_url = require_safe("DATABASE_URL", database_url)
        if urlparse(database_url).scheme not in {"postgres", "postgresql"}:
            raise ValueError("L’URL de base actuelle n’est pas une URL PostgreSQL.")
        if render_database_url and known_database_urls and render_database_url not in known_database_urls:
            raise ValueError("La base déclarée par Render ne correspond ni à DATABASE_URL ni à STANDBY_DATABASE_URL; configuration refusée.")

        frontend_url = render_env.get("FRONTEND_URL") or payload.get("frontend_url")
        frontend_url = require_safe("FRONTEND_URL", frontend_url)
        dashboard_url = render_env.get("ADMIN_DASHBOARD_URL") or payload.get("admin_dashboard_url") or ""
        dashboard_url = dashboard_url if dashboard_url and SAFE_VALUE.fullmatch(dashboard_url) else ""
        business_dashboard_url = payload.get("dashboard_url") or "https://app.leopardo-rh.com"
        business_dashboard_url = require_safe("dashboard_url", business_dashboard_url)

        allowed_origins = render_env.get("CORS_ALLOWED_ORIGINS")
        if not isinstance(allowed_origins, str) or not SAFE_VALUE.fullmatch(allowed_origins):
            allowed_origins = ",".join(dict.fromkeys(filter(None, [frontend_url, business_dashboard_url, dashboard_url])))

        stateful_domains = render_env.get("SANCTUM_STATEFUL_DOMAINS")
        if not isinstance(stateful_domains, str) or not SAFE_VALUE.fullmatch(stateful_domains):
            hosts = [urlparse(origin).netloc for origin in allowed_origins.split(",") if urlparse(origin).netloc]
            stateful_domains = ",".join(dict.fromkeys(hosts))

        values: dict[str, str] = {
            "LEOPARDO_API_IMAGE": "ghcr.io/kitokoh/leopardo-hr:latest",
            "LEOPARDO_API_PORT": "8080",
            "APP_VERSION": "prod",
            "APP_NAME": "Leopardo RH",
            "APP_ENV": "production",
            "APP_DEBUG": "false",
            "APP_KEY": app_key,
            "APP_URL": APP_URL,
            "FRONTEND_URL": frontend_url,
            "ADMIN_DASHBOARD_URL": dashboard_url,
            "CORS_ALLOWED_ORIGINS": allowed_origins,
            "CORS_EXTRA_ORIGIN": "",
            "SANCTUM_STATEFUL_DOMAINS": stateful_domains,
            "POSTGRES_DB": "leopardo_prod",
            "POSTGRES_USER": "leopardo",
            "POSTGRES_PASSWORD": secrets.token_urlsafe(36),
            "DB_HOST": "postgres",
            "DB_PORT": "5432",
            "DB_SSLMODE": "require",
            "DB_SEARCH_PATH": "shared_tenants,public",
            "DB_URL": database_url,
            "REDIS_HOST": "redis",
            "REDIS_PORT": "6379",
            "REDIS_PASSWORD": secrets.token_urlsafe(36),
            "REDIS_MAXMEMORY": "256mb",
            "FILESYSTEM_DISK": "local",
            "LIBRARY_STORAGE_DRIVER": "local",
            "MAIL_MAILER": "log",
            "MAIL_FROM_ADDRESS": "noreply@semelsavunma.com.tr",
            "MAIL_FROM_NAME": "Leopardo RH",
            "SENTRY_TRACES_SAMPLE_RATE": "0.1",
        }

        for key in PASSTHROUGH_KEYS:
            value = render_env.get(key)
            if isinstance(value, str) and SAFE_VALUE.fullmatch(value):
                values[key] = value

        backup_env = payload.get("backup_env", {})
        if not isinstance(backup_env, dict):
            raise ValueError("backup_env doit être un objet.")
        for key in ("B2_BUCKET_NAME", "B2_KEY_ID", "B2_APP_KEY", "BACKUP_AGE_RECIPIENT"):
            value = backup_env.get(key)
            if isinstance(value, str) and value and SAFE_VALUE.fullmatch(value):
                values[key] = value

        # Normalize any existing S3-compatible configuration. Local persistent
        # storage remains the fallback when credentials are incomplete.
        values["R2_ACCESS_KEY_ID"] = values.get("R2_ACCESS_KEY_ID") or values.get("AWS_ACCESS_KEY_ID", "")
        values["R2_SECRET_ACCESS_KEY"] = values.get("R2_SECRET_ACCESS_KEY") or values.get("AWS_SECRET_ACCESS_KEY", "")
        values["R2_BUCKET"] = values.get("R2_BUCKET") or values.get("AWS_BUCKET", "")
        values["R2_ENDPOINT"] = values.get("R2_ENDPOINT") or values.get("AWS_ENDPOINT", "")
        has_object_storage = all(values.get(name) for name in ("R2_ACCESS_KEY_ID", "R2_SECRET_ACCESS_KEY", "R2_BUCKET", "R2_ENDPOINT"))
        if has_object_storage and render_env.get("FILESYSTEM_DISK") == "s3":
            values["FILESYSTEM_DISK"] = "s3"
        if has_object_storage and render_env.get("LIBRARY_STORAGE_DRIVER") == "s3":
            values["LIBRARY_STORAGE_DRIVER"] = "s3"

        # Do not leave mail queued to a provider whose credential was not carried over.
        if values.get("MAIL_MAILER") == "resend" and not values.get("RESEND_KEY"):
            values["MAIL_MAILER"] = "log"
        if values.get("MAIL_MAILER") == "smtp" and not all(values.get(name) for name in ("MAIL_HOST", "MAIL_USERNAME", "MAIL_PASSWORD")):
            values["MAIL_MAILER"] = "log"

        BASE_DIR.mkdir(parents=True, exist_ok=True)
        content = "".join(f"{key}={env_quote(value)}\n" for key, value in sorted(values.items()))
        descriptor = os.open(ENV_FILE, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600)
        with os.fdopen(descriptor, "w", encoding="utf-8") as env_file:
            env_file.write(content)
            env_file.flush()
            os.fsync(env_file.fileno())
        os.chmod(ENV_FILE, 0o600)

        enabled = [key for key in ("RESEND_KEY", "STRIPE_SECRET_KEY", "CHARGILY_API_KEY", "GOOGLE_CLIENT_ID", "SENTRY_LARAVEL_DSN") if values.get(key)]
        print("Configuration initiale créée; APP_KEY et base de production conservées.")
        print(f"Stockage fichiers: {values['FILESYSTEM_DISK']}; mail: {values['MAIL_MAILER']}.")
        print("Sauvegarde chiffrée: " + ("B2 configuré" if all(values.get(k) for k in ("B2_BUCKET_NAME", "B2_KEY_ID", "B2_APP_KEY", "BACKUP_AGE_RECIPIENT")) else "non configurée"))
        print("Intégrations configurées: " + (", ".join(enabled) if enabled else "aucune clé externe transférée"))
        return 0
    except Exception as error:  # fail before deployment; never print payload values
        print(f"::error::Provisionnement .env refusé: {error}", file=sys.stderr)
        return 1


if __name__ == "__main__":
    raise SystemExit(main())
