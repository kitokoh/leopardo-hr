#!/usr/bin/env python3
"""Validate and safely refresh the existing VDS production environment.

The VDS owns its production configuration. This command never reads settings
from Render and never creates a partial replacement for a missing `.env`.
Secret values arrive on stdin from the protected GitHub production workflow;
they are never printed. Only the API hostname and backup credentials change.
"""

from __future__ import annotations

import json
import os
import re
import sys
import tempfile
from pathlib import Path
from urllib.parse import parse_qsl, unquote, urlparse


BASE_DIR = Path(os.environ.get("LEOPARDO_BASE_DIR", "/opt/leopardo"))
ENV_FILE = BASE_DIR / ".env"
APP_URL = "https://api.semelsavunma.com.tr"
SAFE_VALUE = re.compile(r"^[A-Za-z0-9 .:/@?&=+,_~%\-]*$")
BACKUP_KEYS = ("B2_BUCKET_NAME", "B2_KEY_ID", "B2_APP_KEY", "BACKUP_AGE_RECIPIENT")


def require_safe(name: str, value: object) -> str:
    if not isinstance(value, str) or not value or not SAFE_VALUE.fullmatch(value):
        raise ValueError(f"La valeur de configuration {name} est absente ou incompatible avec le format .env sécurisé.")
    return value


def database_identity(value: str) -> tuple[object, ...]:
    parsed = urlparse(value)
    return (
        parsed.scheme.lower(),
        (parsed.hostname or "").lower(),
        parsed.port or 5432,
        unquote(parsed.path),
        tuple(sorted(parse_qsl(parsed.query, keep_blank_values=True))),
    )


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
    return f'"{value}"'


def update_existing_env(path: Path, updates: dict[str, str]) -> None:
    """Atomically update selected keys while preserving all other lines."""
    output: list[str] = []
    written: set[str] = set()
    for raw_line in path.read_text(encoding="utf-8").splitlines():
        if not raw_line.strip() or raw_line.lstrip().startswith("#") or "=" not in raw_line:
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
        if not isinstance(payload, dict):
            raise ValueError("Le payload doit être un objet JSON.")
        if not ENV_FILE.is_file():
            raise ValueError("/opt/leopardo/.env absent; provisionner la configuration VDS depuis le gestionnaire de secrets avant le déploiement.")

        existing = read_existing_env(ENV_FILE)
        app_key = require_safe("APP_KEY", existing.get("APP_KEY"))
        database_url = require_safe("DB_URL", existing.get("DB_URL"))
        if not app_key.startswith("base64:"):
            raise ValueError("APP_KEY du VDS n’est pas au format Laravel base64.")
        if urlparse(database_url).scheme not in {"postgres", "postgresql"}:
            raise ValueError("DB_URL du VDS n’est pas une URL PostgreSQL.")

        known_database_urls = {
            value for value in (payload.get("database_url"), payload.get("standby_database_url"))
            if isinstance(value, str) and value
        }
        if not known_database_urls or database_url not in known_database_urls:
            raise ValueError("DB_URL du VDS ne correspond à aucune base primaire/secours autorisée; fichier préservé.")

        app_database_url = existing.get("DB_APP_URL", "")
        if app_database_url:
            app_database_url = require_safe("DB_APP_URL", app_database_url)
            app_parts = urlparse(app_database_url)
            if app_parts.scheme not in {"postgres", "postgresql"}:
                raise ValueError("DB_APP_URL du VDS n’est pas une URL PostgreSQL.")
            if unquote(app_parts.username or "") != "leopardo_app" or not app_parts.password:
                raise ValueError("DB_APP_URL doit utiliser le rôle leopardo_app avec son mot de passe.")
            if database_identity(app_database_url) != database_identity(database_url):
                raise ValueError("DB_APP_URL et DB_URL ne désignent pas la même base; fichier préservé.")

        backup_env = payload.get("backup_env", {})
        if not isinstance(backup_env, dict):
            raise ValueError("backup_env doit être un objet.")
        updates = {"APP_URL": APP_URL}
        for key in BACKUP_KEYS:
            updates[key] = require_safe(key, backup_env.get(key))

        update_existing_env(ENV_FILE, updates)
        print("Configuration VDS existante validée et préservée; aucun secret Render consulté.")
        print("APP_KEY et DB_URL d’administration validés; DB_APP_URL runtime contrôlée si présente.")
        print("Seuls APP_URL et les identifiants de sauvegarde ont été actualisés.")
        return 0
    except Exception as error:  # fail before deployment; never print payload values
        print(f"::error::Validation de l’environnement VDS refusée: {error}", file=sys.stderr)
        return 1


if __name__ == "__main__":
    raise SystemExit(main())
