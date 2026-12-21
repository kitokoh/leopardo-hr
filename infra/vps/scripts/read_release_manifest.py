#!/usr/bin/env python3
"""Validate a published deploy-manifest.txt against a verified release identity."""

import argparse
import datetime
import re
import sys
from pathlib import Path

MAX_BYTES = 1024
FIELDS = {"image", "digest", "built", "revision"}
REPOSITORY = re.compile(r"ghcr\.io/[a-z0-9][a-z0-9-]*/[a-z0-9_.-]+")
TAG = re.compile(r"v[0-9]+\.[0-9]+\.[0-9]+")
REVISION = re.compile(r"[0-9a-f]{40}")
DIGEST = re.compile(r"sha256:[0-9a-f]{64}")
BUILT = re.compile(r"[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z")


def parse_manifest(data: bytes, repository: str, tag: str, revision: str) -> str:
    """Return only the pinned image reference; never interpret fields as shell."""
    if not (
        REPOSITORY.fullmatch(repository)
        and TAG.fullmatch(tag)
        and REVISION.fullmatch(revision)
    ):
        raise ValueError("invalid expected repository, tag or revision")
    if not data or len(data) > MAX_BYTES:
        raise ValueError("manifest size invalid")
    try:
        raw = data.decode("ascii").removesuffix("\n")
    except UnicodeDecodeError as error:
        raise ValueError("manifest must be ASCII") from error
    fields: dict[str, str] = {}
    for line in raw.split("\n"):
        key, separator, value = line.partition(": ")
        if (
            separator != ": "
            or key not in FIELDS
            or key in fields
            or not value
            or any(not 33 <= ord(char) <= 126 for char in value)
        ):
            raise ValueError("unknown, duplicate or malformed manifest field")
        fields[key] = value
    if set(fields) != FIELDS:
        raise ValueError("manifest is missing required fields")
    if fields["image"] != f"{repository}:{tag}" or fields["revision"] != revision:
        raise ValueError("manifest identity does not match the verified release")
    if not DIGEST.fullmatch(fields["digest"]):
        raise ValueError("manifest digest is not a canonical sha256 reference")
    built = fields["built"]
    if not BUILT.fullmatch(built):
        raise ValueError("manifest timestamp must use UTC seconds")
    try:
        datetime.datetime.strptime(built, "%Y-%m-%dT%H:%M:%SZ")
    except ValueError:
        raise ValueError("manifest timestamp is not a valid date and time") from None
    return f"{repository}@{fields['digest']}"


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--manifest", required=True, type=Path)
    parser.add_argument("--repository", required=True, help="Canonical ghcr.io/owner/repo")
    parser.add_argument("--tag", required=True, help="Verified vX.Y.Z release tag")
    parser.add_argument("--revision", required=True, help="Verified lowercase Git SHA")
    args = parser.parse_args()
    try:
        with args.manifest.open("rb") as stream:
            data = stream.read(MAX_BYTES + 1)
        pinned = parse_manifest(data, args.repository, args.tag, args.revision)
    except OSError:
        print("Deployment manifest rejected: could not read input.", file=sys.stderr)
        return 1
    except ValueError as error:
        print(f"Deployment manifest rejected: {error}.", file=sys.stderr)
        return 1
    print(pinned)
    return 0


if __name__ == "__main__":
    sys.exit(main())
