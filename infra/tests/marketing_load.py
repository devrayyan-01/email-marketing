"""Bounded read-only page mix for the synthetic QA instance. Run from repo root."""
import argparse
import json
import ssl
import time
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
from urllib.request import build_opener, ProxyHandler, Request

from load_balance import authenticate, percentile, LoopbackHTTPSHandler

BASE = "https://localhost:19443"
PATHS = ("/", "/analytics", "/dashboard/records", "/campaigns/sent", "/subscribers",
         "/messages", "/templates", "/replies", "/notifications", "/notifications/1/recent")


def measure(index, cookie, context):
    opener = build_opener(ProxyHandler({}), LoopbackHTTPSHandler(context=context))
    rows = []
    for offset in range(len(PATHS)):
        path = PATHS[(index + offset) % len(PATHS)]
        start = time.perf_counter()
        request = Request(BASE + path, headers={"Cookie": cookie})
        try:
            response = opener.open(request, timeout=15)
        except OSError as exc:
            raise RuntimeError(f"Failed on {path} for client {index + 1}: {type(exc).__name__}") from exc
        with response as result:
            if result.status != 200 or result.geturl().rstrip("/") != request.full_url.rstrip("/"):
                raise RuntimeError(f"Unexpected response for {path}: {result.status} or redirected")
            size = len(result.read())
            if not size:
                raise RuntimeError(f"Empty page at {path}")
        rows.append((path, (time.perf_counter() - start) * 1000, size))
    return rows


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--extended", action="store_true", help="Add one phase with 16 signed-in users")
    args = parser.parse_args()
    context = ssl.create_default_context(cafile=".local/qa-root.crt")
    cookies = []
    for count in ((1, 4, 8, 16) if args.extended else (1, 4, 8)):
        if count == 16:
            # Pace the additional sign-ins within the app's account rate limit.
            time.sleep(65)
        while len(cookies) < count:
            cookies.append(authenticate(BASE, f"qa-user-{5 + len(cookies):02d}@example.test",
                                        Path(".local/qa-password"), context))
        start = time.perf_counter()
        with ThreadPoolExecutor(max_workers=count) as pool:
            jobs = [pool.submit(measure, i, cookie, context) for i, cookie in enumerate(cookies)]
            results = [row for job in jobs for row in job.result()]
        duration = time.perf_counter() - start
        times = [ms for _, ms, _ in results]
        print(json.dumps(dict(users=count, ok=len(times), rps=round(len(times) / duration, 2),
                              p50_ms=percentile(times, 50), p95_ms=percentile(times, 95),
                              max_ms=round(max(times)), max_bytes=max(x[2] for x in results),
                              path_p95={p: percentile([ms for path, ms, _ in results if path == p], 95)
                                        for p in PATHS})), flush=True)


if __name__ == "__main__":
    main()
