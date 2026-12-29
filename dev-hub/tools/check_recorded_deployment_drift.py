#!/usr/bin/env python3
"""Compare the public served release with its recorded GitHub deployment.

This guard deliberately treats missing or unreadable evidence as inconclusive.
It does not turn historical Render/Vercel addresses into production targets.
"""

from __future__ import annotations

import argparse
import json
import os
import re
import sys
from dataclasses import dataclass
from typing import Any, Callable
from urllib.error import HTTPError, URLError
from urllib.parse import urlencode, urlparse
from urllib.request import Request, urlopen


FetchJson = Callable[[str, str | None], Any]
VERSION_RE = re.compile(r"\bv?(\d+\.\d+\.\d+)\b")
SHA_RE = re.compile(r"^[0-9a-f]{40}$", re.IGNORECASE)


@dataclass(frozen=True)
class Result:
    code: int
    message: str


def normalize_version(value: Any) -> str | None:
    if not isinstance(value, str):
        return None
    match = VERSION_RE.search(value.strip())
    return match.group(1) if match else None


def resolve_probe_url(kind: str, base_url: str | None) -> str:
    """Resolve one exact public endpoint or reject it as inconclusive."""
    if not base_url or not base_url.strip():
        raise ValueError("la variable d’URL de production est absente")

    candidate = base_url.strip().rstrip("/")
    parsed = urlparse(candidate)
    if parsed.scheme not in {"http", "https"} or not parsed.hostname or parsed.username or parsed.password:
        raise ValueError("l’URL cible est absente ou illisible")
    if parsed.query or parsed.fragment:
        raise ValueError("l’URL cible ne peut pas porter de query ni de fragment")

    if kind == "api" and parsed.hostname.lower().endswith(".onrender.com"):
        raise ValueError("cible Render historique refusée comme API canonique; aucun ping n’a été envoyé")

    if kind == "api":
        if parsed.path.endswith("/api/v1/health") or parsed.path.endswith("/health"):
            return candidate
        if parsed.path.endswith("/api/v1"):
            return f"{candidate}/health"
        return f"{candidate}/api/v1/health"

    if kind == "web":
        if parsed.path.endswith("/api/meta/version"):
            return candidate
        return f"{candidate}/api/meta/version"

    raise ValueError(f"type inconnu: {kind}")


def request_json(url: str, token: str | None) -> Any:
    headers = {"Accept": "application/vnd.github+json"}
    if token:
        headers["Authorization"] = f"Bearer {token}"
    request = Request(url, headers=headers)
    with urlopen(request, timeout=20) as response:
        return json.loads(response.read().decode("utf-8"))


def _latest_state(statuses: Any) -> str | None:
    if not isinstance(statuses, list) or not statuses or not isinstance(statuses[0], dict):
        return None
    state = statuses[0].get("state")
    return state if isinstance(state, str) and state else None


def evaluate(
    *,
    kind: str,
    base_url: str | None,
    environment: str,
    repository: str,
    branch: str,
    token: str | None,
    fetch_json: FetchJson = request_json,
) -> Result:
    """Return an observable verdict; injected fetcher keeps tests offline."""
    try:
        probe_url = resolve_probe_url(kind, base_url)
    except ValueError as exc:
        return Result(2, f"NON CONCLUANT — {exc}.")

    if not environment or not repository:
        return Result(2, "NON CONCLUANT — environnement GitHub ou dépôt absent.")
    if not token:
        return Result(2, "NON CONCLUANT — jeton de lecture GitHub absent.")

    try:
        served = fetch_json(probe_url, None)
    except (HTTPError, URLError, TimeoutError, OSError, ValueError) as exc:
        return Result(2, f"NON CONCLUANT — santé/version servie illisible ({type(exc).__name__}).")
    if not isinstance(served, dict):
        return Result(2, "NON CONCLUANT — la réponse de santé/version n’est pas un objet JSON.")

    served_status = served.get("status")
    if served_status != "ok":
        if kind == "api" and isinstance(served_status, str) and served_status:
            return Result(1, f"INCIDENT API — l’endpoint canonique répond status={served_status!r}.")
        return Result(2, "NON CONCLUANT — la route de version web ne prouve pas status=ok.")

    served_version = normalize_version(served.get("version"))
    if served_version is None:
        return Result(2, "NON CONCLUANT — version réellement servie absente ou illisible.")

    served_sha: str | None = None
    if kind == "web":
        raw_sha = served.get("sha")
        if not isinstance(raw_sha, str) or not SHA_RE.fullmatch(raw_sha.strip()):
            return Result(2, "NON CONCLUANT — SHA réellement servi par le Worker absent ou invalide.")
        served_sha = raw_sha.strip().lower()

    api = f"https://api.github.com/repos/{repository}"
    deployments_url = f"{api}/deployments?{urlencode({'environment': environment, 'per_page': 20})}"
    try:
        deployments = fetch_json(deployments_url, token)
    except (HTTPError, URLError, TimeoutError, OSError, ValueError) as exc:
        return Result(2, f"NON CONCLUANT — historique GitHub Deployments illisible ({type(exc).__name__}).")
    if not isinstance(deployments, list):
        return Result(2, "NON CONCLUANT — réponse GitHub Deployments invalide.")
    if not deployments:
        return Result(2, f"NON CONCLUANT — aucun déploiement enregistré pour {environment!r}.")

    latest_attempt: dict[str, Any] | None = None
    latest_attempt_state: str | None = None
    last_success: dict[str, Any] | None = None

    for deployment in deployments:
        if not isinstance(deployment, dict) or not isinstance(deployment.get("id"), (int, str)):
            return Result(2, "NON CONCLUANT — un enregistrement de déploiement est invalide.")
        deployment_id = str(deployment["id"])
        statuses_url = f"{api}/deployments/{deployment_id}/statuses?per_page=100"
        try:
            statuses = fetch_json(statuses_url, token)
        except (HTTPError, URLError, TimeoutError, OSError, ValueError) as exc:
            return Result(2, f"NON CONCLUANT — statut du déploiement {deployment_id} illisible ({type(exc).__name__}).")
        if not isinstance(statuses, list) or not statuses:
            return Result(2, f"NON CONCLUANT — aucun statut lisible pour le déploiement {deployment_id}.")

        state = _latest_state(statuses)
        if state is None:
            return Result(2, f"NON CONCLUANT — état du déploiement {deployment_id} absent.")
        if latest_attempt is None:
            latest_attempt = deployment
            latest_attempt_state = state
            if state in {"queued", "pending", "in_progress"}:
                return Result(2, f"NON CONCLUANT — le dernier déploiement {deployment_id} est encore {state}.")

        # The newest record is the current attempt. An older successful record
        # may now be inactive; its success history still identifies the
        # rollback baseline that the public endpoint must serve.
        has_success = any(
            isinstance(status, dict) and status.get("state") == "success"
            for status in statuses
        )
        if has_success and state in {"success", "inactive"}:
            last_success = deployment
            break

    if latest_attempt is None:
        return Result(2, "NON CONCLUANT — aucun déploiement récent exploitable.")
    if last_success is None:
        return Result(2, "NON CONCLUANT — aucun dernier déploiement réussi identifiable.")

    successful_sha = last_success.get("sha")
    successful_id = str(last_success.get("id"))
    description = last_success.get("description")
    deployed_version = normalize_version(description)
    if not isinstance(successful_sha, str) or not SHA_RE.fullmatch(successful_sha):
        return Result(2, f"NON CONCLUANT — SHA du dernier déploiement réussi {successful_id} invalide.")
    if deployed_version is None:
        return Result(2, f"NON CONCLUANT — version du dernier déploiement réussi {successful_id} illisible.")

    differences: list[str] = []
    if served_version != deployed_version:
        differences.append(f"version servie {served_version} ≠ version déployée {deployed_version}")
    if kind == "web" and served_sha != successful_sha.lower():
        differences.append(f"SHA Worker {served_sha} ≠ SHA GitHub {successful_sha.lower()}")
    if differences:
        return Result(1, f"DÉRIVE {kind.upper()} — {environment}: " + "; ".join(differences) + ".")

    compare_url = f"{api}/compare/{successful_sha}...heads/{branch}"
    try:
        comparison = fetch_json(compare_url, token)
    except (HTTPError, URLError, TimeoutError, OSError, ValueError) as exc:
        return Result(2, f"NON CONCLUANT — version vérifiée, retard vers {branch} illisible ({type(exc).__name__}).")
    if not isinstance(comparison, dict) or not isinstance(comparison.get("ahead_by"), int):
        return Result(2, f"NON CONCLUANT — comparaison du déploiement avec {branch} invalide.")

    lag = comparison["ahead_by"]
    latest_id = str(latest_attempt.get("id"))
    attempt_note = ""
    if latest_attempt_state in {"failure", "error"}:
        attempt_note = (
            f" Dernière tentative {latest_id} en {latest_attempt_state}; "
            f"la version servie correspond au dernier succès {successful_id} (rollback/ancienne release confirmé)."
        )
    if lag > 0:
        main_note = f"Retard de release par rapport à {branch}: {lag} commit(s); ce retard est distinct d’une dérive de version."
    else:
        main_note = f"Le SHA du dernier déploiement réussi est aligné avec {branch}."

    return Result(
        0,
        f"OK {kind.upper()} — {environment}: version servie {served_version} correspond au dernier déploiement réussi {successful_id}. "
        + main_note
        + attempt_note,
    )


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--kind", choices=("api", "web"), required=True)
    parser.add_argument("--url", default="")
    parser.add_argument("--environment", required=True)
    parser.add_argument("--repo", default=os.getenv("GITHUB_REPOSITORY", ""))
    parser.add_argument("--branch", default="main")
    args = parser.parse_args(argv)

    token = os.getenv("GH_TOKEN", "")
    result = evaluate(
        kind=args.kind,
        base_url=args.url,
        environment=args.environment,
        repository=args.repo,
        branch=args.branch,
        token=token,
    )
    annotation = "::error::" if result.code == 1 else "::notice::" if result.code == 2 else ""
    print(f"{annotation}{result.message}")
    return result.code


if __name__ == "__main__":
    raise SystemExit(main())
