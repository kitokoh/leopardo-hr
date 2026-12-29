"""Wait for required Actions checks on one release SHA, before the final gate."""
import json
import os
import re
import subprocess
import sys
import time

TIMEOUT = 18 * 60
INTERVAL = 30


def read_checks(sha, remaining):
    endpoint = (
        f"repos/{os.environ['GITHUB_REPOSITORY']}/commits/{sha}/check-runs"
        "?filter=latest&per_page=100"
    )
    # gh follows the Link header. A failed page must never count as a partial success.
    result = subprocess.run(
        ["gh", "api", "--paginate", "--slurp", endpoint],
        capture_output=True, check=True, timeout=min(45, remaining),
    )
    pages = json.loads(result.stdout)
    if not isinstance(pages, list) or not pages:
        raise ValueError("invalid check-runs response")
    checks = []
    for page in pages:
        if not isinstance(page, dict) or not isinstance(page.get("check_runs"), list):
            raise ValueError("invalid check-runs page")
        checks.extend(page["check_runs"])
    return checks


def classify(sha, required, checks):
    seen, pending, failed = set(), set(), set()
    for run in checks:
        if not isinstance(run, dict):
            raise ValueError("invalid check run")
        name = run.get("name")
        if name not in required:
            continue
        if run.get("head_sha") != sha:
            raise ValueError("check SHA mismatch")
        if (run.get("app") or {}).get("slug") != "github-actions":
            raise ValueError("unexpected check provider")
        seen.add(name)
        status = run.get("status")
        conclusion = run.get("conclusion")
        if status == "completed":
            if conclusion != "success":
                failed.add(name)
        elif status in {"queued", "in_progress", "pending", "waiting", "requested"} and conclusion is None:
            pending.add(name)
        else:
            raise ValueError("inconsistent check status")
    return required - seen, pending, failed


def wait_for_checks(sha, names, fetch=read_checks, clock=time.monotonic, sleep=time.sleep):
    if not re.fullmatch("[0-9a-f]{40}", sha) or not names or not all(names):
        raise ValueError("expected one full SHA and nonempty check names")
    deadline = clock() + TIMEOUT
    while True:
        remaining = deadline - clock()
        if remaining <= 0:
            raise TimeoutError("required checks did not finish")
        missing, pending, failed = classify(sha, set(names), fetch(sha, remaining))
        if failed:
            raise ValueError("unsuccessful required checks: " + ", ".join(sorted(failed)))
        remaining = deadline - clock()
        if remaining <= 0:
            raise TimeoutError("required checks did not finish")
        if not missing and not pending:
            print(f"Required checks completed for {sha}. Continuing to final verification.")
            return
        print(f"{sha} missing={sorted(missing)} pending={sorted(pending)}", flush=True)
        sleep(min(INTERVAL, remaining))


if __name__ == "__main__":
    try:
        wait_for_checks(sys.argv[1], sys.argv[2:])
    except (ValueError, TimeoutError) as exc:
        sys.exit(f"::error::{exc}")
    except (KeyError, OSError, subprocess.SubprocessError, AttributeError, TypeError):
        sys.exit("::error::Unable to read or validate the complete list of checks.")
