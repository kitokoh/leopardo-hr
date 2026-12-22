#!/usr/bin/env python3
"""Keep web workspace, ownership, CI, deploy and source boundaries in sync."""

from __future__ import annotations

import argparse
import fnmatch
import json
import re
import sys
from pathlib import Path
from typing import Any


IMPORT_FROM_RE = re.compile(
    r"\b(?:import|export)\s+(?:type\s+)?[^'\"]*?\s+from\s*['\"]([^'\"]+)['\"]",
    re.DOTALL,
)
SIDE_EFFECT_RE = re.compile(r"\bimport\s*['\"]([^'\"]+)['\"]")
DYNAMIC_IMPORT_RE = re.compile(r"\bimport\s*\(\s*['\"]([^'\"]+)['\"]\s*\)")
REQUIRE_RE = re.compile(r"\brequire\s*\(\s*['\"]([^'\"]+)['\"]\s*\)")
SOURCE_SUFFIXES = {".ts", ".tsx", ".mts", ".cts", ".js", ".jsx", ".mjs", ".cjs"}


def is_within(path: Path, parent: Path) -> bool:
    try:
        path.relative_to(parent)
        return True
    except ValueError:
        return False


def import_specifiers(text: str) -> set[str]:
    return set(
        IMPORT_FROM_RE.findall(text)
        + SIDE_EFFECT_RE.findall(text)
        + DYNAMIC_IMPORT_RE.findall(text)
        + REQUIRE_RE.findall(text)
    )


def patterns_for(workspace: dict[str, Any], registry: dict[str, Any]) -> list[str]:
    result: list[str] = []
    for group in workspace.get("root_import_groups", []):
        result.extend(registry.get("root_import_allowlist_groups", {}).get(group, []))
    return result


def root_import_is_allowed(specifier: str, patterns: list[str]) -> bool:
    return any(fnmatch.fnmatchcase(specifier, pattern) for pattern in patterns)


def workspace_mismatch(actual: set[str], expected: set[str]) -> tuple[set[str], set[str]]:
    return expected - actual, actual - expected


def boundary_violation(
    source_workspace: Path,
    specifier: str,
    target: Path,
    workspace_srcs: dict[str, Path],
    umbrella_src: Path,
    allowed_root_imports: list[str],
) -> str | None:
    for other_name, other_src in workspace_srcs.items():
        if other_src != source_workspace / "src" and is_within(target, other_src):
            return f"imports private source from sibling workspace {other_name}"
    if is_within(target, umbrella_src) and source_workspace.resolve() != umbrella_src.parent.resolve():
        if not root_import_is_allowed(specifier, allowed_root_imports):
            return "imports the umbrella app outside its registered exceptions"
    return None


def resolve_aliases(tsconfig_path: Path, specifier: str) -> list[Path]:
    try:
        config = json.loads(tsconfig_path.read_text(encoding="utf-8"))
    except (OSError, json.JSONDecodeError):
        return []
    options = config.get("compilerOptions", {})
    base = (tsconfig_path.parent / options.get("baseUrl", ".")).resolve()
    paths = options.get("paths", {})
    targets: list[Path] = []
    for alias, mapped_paths in paths.items():
        if "*" in alias:
            prefix, suffix = alias.split("*", 1)
            if not specifier.startswith(prefix) or (suffix and not specifier.endswith(suffix)):
                continue
            end = len(specifier) - len(suffix) if suffix else len(specifier)
            wildcard = specifier[len(prefix):end]
        elif specifier == alias:
            prefix, suffix, wildcard = alias, "", ""
        else:
            continue
        for mapped in mapped_paths:
            if "*" in mapped:
                mapped_prefix, mapped_suffix = mapped.split("*", 1)
                candidate = mapped_prefix + wildcard + mapped_suffix
            else:
                candidate = mapped
            targets.append((base / candidate).resolve())
    return targets


def resolve_import_targets(source_file: Path, specifier: str) -> list[Path]:
    if specifier.startswith("."):
        return [(source_file.parent / specifier).resolve()]
    for parent in source_file.parents:
        tsconfig_path = parent / "tsconfig.json"
        if tsconfig_path.is_file():
            return resolve_aliases(tsconfig_path, specifier)
    return []


def check_matrix_mapping(root: Path, workspace: dict[str, Any]) -> list[str]:
    errors: list[str] = []
    ci = workspace["ci"]
    workflow_path = root / ci["workflow"]
    if not workflow_path.is_file():
        return [f"{workspace['path']}: missing CI workflow {ci['workflow']}"]
    workflow = workflow_path.read_text(encoding="utf-8")
    app_dir = Path(workspace["path"]).name
    package = workspace["package"]
    key = ci["key"]
    if ci["kind"] == "public-surface":
        match = re.search(
            rf"\{{\s*vertical:\s*{re.escape(key)}\s*,\s*workspace:\s*{re.escape(package)}\s*,\s*app:\s*{re.escape(app_dir)}\b[^}}]*\}}",
            workflow,
        )
        if not match:
            errors.append(f"{workspace['path']}: missing {key}/{package}/{app_dir} public CI matrix entry")
    elif ci["kind"] == "verinox":
        blocks = re.split(r"(?m)^\s*-\s+label:", workflow)
        matched = any(
            re.search(rf"(?m)^\s+workspace:\s*{re.escape(package)}\s*$", block)
            and re.search(rf"(?m)^\s+dir:\s*{re.escape(app_dir)}\s*$", block)
            for block in blocks
        )
        if not matched:
            errors.append(f"{workspace['path']}: missing {package}/{app_dir} Verinox CI matrix entry")
    else:
        errors.append(f"{workspace['path']}: unknown CI mapping kind {ci['kind']!r}")
    return errors


def check_deployment(root: Path, workspace: dict[str, Any]) -> list[str]:
    errors: list[str] = []
    deployment = workspace["deployment"]
    config_path = root / deployment["config"]
    if not config_path.is_file():
        errors.append(f"{workspace['path']}: missing deploy config {deployment['config']}")
    if "workflow" in deployment:
        workflow_path = root / deployment["workflow"]
        if not workflow_path.is_file():
            errors.append(f"{workspace['path']}: missing deployment workflow {deployment['workflow']}")
        elif deployment["key"] not in workflow_path.read_text(encoding="utf-8"):
            errors.append(f"{workspace['path']}: deploy workflow does not reference {deployment['key']}")
    elif deployment.get("automation") != "vercel-project-managed":
        errors.append(f"{workspace['path']}: deployment needs a workflow or vercel-project-managed declaration")
    return errors


def codeowners_for_pattern(codeowners: str, pattern: str) -> set[str]:
    for line in codeowners.splitlines():
        parts = line.split("#", 1)[0].split()
        if parts[:1] == [pattern]:
            return set(parts[1:])
    return set()


def validate(root: Path, registry: dict[str, Any]) -> list[str]:
    errors: list[str] = []
    manifest_path = root / "front/web/package.json"
    try:
        manifest = json.loads(manifest_path.read_text(encoding="utf-8"))
    except (OSError, json.JSONDecodeError) as exc:
        return [f"cannot read {manifest_path}: {exc}"]

    entries = registry.get("workspaces", [])
    expected_paths = {Path(entry["path"]).name for entry in entries}
    actual_paths = set(manifest.get("workspaces", []))
    missing_paths, extra_paths = workspace_mismatch(actual_paths, expected_paths)
    if missing_paths or extra_paths:
        errors.append(
            "registry does not match front/web/package.json workspaces; "
            f"missing={sorted(missing_paths)}, extra={sorted(extra_paths)}"
        )
    if len(entries) != len(expected_paths):
        errors.append("registry workspace paths must be unique")

    codeowners_path = root / "CODEOWNERS"
    codeowners = codeowners_path.read_text(encoding="utf-8") if codeowners_path.is_file() else ""
    default_pattern = registry.get("default_owner_pattern")
    if not codeowners_for_pattern(codeowners, default_pattern):
        errors.append(f"CODEOWNERS lacks default frontend owner pattern {default_pattern}")

    architecture = root / "ARCHITECTURE.md"
    architecture_text = architecture.read_text(encoding="utf-8") if architecture.is_file() else ""
    for entry in entries:
        relative = Path(entry["path"]).as_posix()
        app_dir = Path(entry["path"]).name
        child_manifest_path = root / relative / "package.json"
        try:
            child_manifest = json.loads(child_manifest_path.read_text(encoding="utf-8"))
        except (OSError, json.JSONDecodeError) as exc:
            errors.append(f"{relative}: cannot read package.json: {exc}")
            continue
        if child_manifest.get("name") != entry["package"]:
            errors.append(f"{relative}: package name is {child_manifest.get('name')!r}, expected {entry['package']!r}")
        if app_dir not in actual_paths:
            errors.append(f"{relative}: is not declared as a root npm workspace")
        owner_pattern = entry.get("owner_pattern")
        workspace_owners = codeowners_for_pattern(codeowners, owner_pattern)
        missing_owners = sorted(set(registry.get("owners", [])) - workspace_owners)
        if not workspace_owners or missing_owners:
            errors.append(
                f"{relative}: CODEOWNERS lacks {owner_pattern} owners "
                f"{missing_owners or registry.get('owners', [])}"
            )
        if relative not in architecture_text:
            errors.append(f"{relative}: missing from ARCHITECTURE.md frontend map")
        errors.extend(check_matrix_mapping(root, entry))
        errors.extend(check_deployment(root, entry))

    workspace_srcs = {Path(entry["path"]).name: root / entry["path"] / "src" for entry in entries}
    umbrella_src = root / "front/web/src"
    for entry in entries:
        workspace_path = root / entry["path"]
        allowlist = patterns_for(entry, registry)
        for source_file in workspace_path.rglob("*"):
            if source_file.suffix not in SOURCE_SUFFIXES or {"node_modules", ".next"}.intersection(source_file.parts):
                continue
            try:
                text = source_file.read_text(encoding="utf-8")
            except (OSError, UnicodeDecodeError):
                continue
            for specifier in import_specifiers(text):
                for target in resolve_import_targets(source_file, specifier):
                    violation = boundary_violation(
                        workspace_path, specifier, target, workspace_srcs, umbrella_src, allowlist
                    )
                    if violation:
                        rel_file = source_file.relative_to(root).as_posix()
                        errors.append(f"{rel_file}: {specifier!r} {violation}")
    return errors


def self_test() -> int:
    checks = 0
    root = Path("/repo")
    source = root / "front/web/restaurant-app"
    sibling = root / "front/web/verinox-console-app/src/lib/session.ts"
    umbrella_allowed = root / "front/web/src/lib/csp.ts"
    umbrella_forbidden = root / "front/web/src/app/(dashboard)/page.tsx"
    srcs = {
        "restaurant-app": root / "front/web/restaurant-app/src",
        "verinox-console-app": root / "front/web/verinox-console-app/src",
    }
    allowed = ["@/lib/csp", "@web/app/restaurants/**"]
    assert boundary_violation(source, "@/lib/csp", umbrella_allowed, srcs, root / "front/web/src", allowed) is None
    checks += 1
    assert boundary_violation(source, "@web/app/(dashboard)/page", umbrella_forbidden, srcs, root / "front/web/src", allowed)
    checks += 1
    assert boundary_violation(source, "../../verinox-console-app/src/lib/session", sibling, srcs, root / "front/web/src", allowed)
    checks += 1
    assert not root_import_is_allowed("@/modules/private/session", allowed)
    checks += 1
    assert root_import_is_allowed("@web/app/restaurants/[slug]/page", allowed)
    checks += 1
    assert "../../verinox-console-app/src/lib/session" in import_specifiers(
        "const session = require('../../verinox-console-app/src/lib/session')"
    )
    checks += 1
    missing, extra = workspace_mismatch({"restaurant-app"}, {"restaurant-app", "verinox-app"})
    assert missing == {"verinox-app"} and not extra
    checks += 1
    print(f"Frontend workspace boundary self-test: {checks}/{checks} passed")
    return 0


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--root", type=Path, help="repository root (defaults to this script's repository)")
    parser.add_argument("--self-test", action="store_true", help="run isolated boundary-rule checks")
    args = parser.parse_args()
    if args.self_test:
        return self_test()
    root = (args.root or Path(__file__).resolve().parents[2]).resolve()
    registry_path = root / "dev-hub/governance/frontend-workspace-registry.json"
    try:
        registry = json.loads(registry_path.read_text(encoding="utf-8"))
    except (OSError, json.JSONDecodeError) as exc:
        print(f"ERROR: cannot read {registry_path}: {exc}", file=sys.stderr)
        return 2
    errors = validate(root, registry)
    if errors:
        print("Frontend workspace boundary check failed:")
        for error in errors:
            print(f"- {error}")
        return 1
    exception_count = sum(len(patterns_for(entry, registry)) for entry in registry["workspaces"])
    print(
        f"Frontend workspace boundaries OK: {len(registry['workspaces'])} workspaces, "
        f"{exception_count} registered root-source exception patterns, CI/owners/deployment aligned."
    )
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
