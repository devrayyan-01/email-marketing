"""Bounded, local-only authenticated GET regression for the optional web replicas.

No campaigns are sent and no contact data is changed. The password and session
cookie remain in memory. An optional failover phase stops only web_a in an
explicitly named isolated Compose project and restarts it in a finally block.
"""

from __future__ import annotations

import argparse
import concurrent.futures
import http.client
import http.cookiejar
import json
import os
import re
import socket
import ssl
import subprocess
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
from collections import Counter
from pathlib import Path


class LoopbackHTTPSConnection(http.client.HTTPSConnection):
    """Dial IPv4 directly while retaining localhost SNI and certificate checks."""

    def connect(self) -> None:
        if self._tunnel_host:
            raise RuntimeError("Proxy tunnels are not supported by this local-only regression")
        raw = socket.create_connection(("127.0.0.1", self.port), self.timeout, self.source_address)
        try:
            self.sock = self._context.wrap_socket(raw, server_hostname=self.host)
        except BaseException:
            raw.close()
            raise


class LoopbackHTTPSHandler(urllib.request.HTTPSHandler):
    def https_open(self, request: urllib.request.Request):
        return self.do_open(LoopbackHTTPSConnection, request, context=self._context)


def arguments() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--base-url", required=True, help="Loopback HTTPS URL of an isolated LB stack")
    parser.add_argument("--password-file", type=Path, required=True)
    parser.add_argument("--ca", type=Path, required=True, help="Public Caddy local CA certificate for this isolated stack")
    parser.add_argument("--email", default="owner@example.test")
    parser.add_argument("--duration", type=int, default=10, help="Seconds per phase, 1..30")
    parser.add_argument("--concurrency", type=int, default=4, help="1..8")
    parser.add_argument("--max-requests", type=int, default=300, help="1..500 per phase")
    parser.add_argument("--failover-project", help="Isolated Compose project name; adds same-session failover phase")
    args = parser.parse_args()
    url = urllib.parse.urlparse(args.base_url)
    if url.scheme != "https" or url.hostname not in {"localhost", "127.0.0.1", "::1"} or not url.port:
        parser.error("--base-url must be a loopback HTTPS URL with an explicit port")
    if not 1 <= args.duration <= 30 or not 1 <= args.concurrency <= 8 or not 1 <= args.max_requests <= 500:
        parser.error("duration, concurrency, or request count exceeds the local safety bound")
    if args.failover_project and not args.failover_project.startswith("email-marketing-recovery-"):
        parser.error("failover may only control a named isolated recovery project")
    if not args.ca.is_file():
        parser.error("--ca must point to the isolated stack's exported public CA certificate")
    return args


def authenticate(base_url: str, email: str, password_file: Path, context: ssl.SSLContext) -> str:
    jar = http.cookiejar.CookieJar()
    opener = urllib.request.build_opener(
        LoopbackHTTPSHandler(context=context),
        urllib.request.HTTPCookieProcessor(jar),
    )
    login_url = base_url.rstrip("/") + "/login"
    with opener.open(login_url, timeout=10) as response:
        html = response.read(500_000).decode("utf-8", errors="replace")
    token = re.search(r'name="_token"\s+value="([^"]+)"', html)
    if not token:
        raise RuntimeError("Login CSRF token not found")
    password = password_file.read_text(encoding="utf-8").strip()
    body = urllib.parse.urlencode({"_token": token.group(1), "email": email, "password": password}).encode()
    request = urllib.request.Request(login_url, data=body, method="POST")
    with opener.open(request, timeout=10) as response:
        landing = response.geturl()
        response.read(500_000)
    if urllib.parse.urlparse(landing).path in {"/login", "/email/verify"}:
        raise RuntimeError("Login did not establish an authenticated session")
    cookie_header = "; ".join(f"{cookie.name}={cookie.value}" for cookie in jar)
    if not cookie_header:
        raise RuntimeError("Login did not issue a session cookie")
    return cookie_header


def percentile(values: list[float], percentage: int) -> float | None:
    if not values:
        return None
    ordered = sorted(values)
    rank = max(0, (len(ordered) * percentage + 99) // 100 - 1)
    return round(ordered[rank], 2)


def phase(base_url: str, path: str, cookie: str, context: ssl.SSLContext,
          duration: int, concurrency: int, maximum: int) -> dict:
    url = base_url.rstrip("/") + path
    opener = urllib.request.build_opener(LoopbackHTTPSHandler(context=context))

    def request_once() -> tuple[bool, float, str | None, str]:
        started = time.perf_counter()
        request = urllib.request.Request(url, headers={"Cookie": cookie, "User-Agent": "LocalLBRegression/1"})
        try:
            with opener.open(request, timeout=10) as response:
                response.read(1_000_000)
                code = response.status
                replica = response.headers.get("X-Web-Replica")
                landed = urllib.parse.urlparse(response.geturl()).path
                okay = code == 200 and landed == path and replica in {"web-a", "web-b"}
                return okay, (time.perf_counter() - started) * 1000, replica, str(code)
        except urllib.error.HTTPError as error:
            return False, (time.perf_counter() - started) * 1000, error.headers.get("X-Web-Replica"), str(error.code)
        except Exception as error:  # Network errors count; no credentials printed.
            return False, (time.perf_counter() - started) * 1000, None, type(error).__name__

    started = time.perf_counter()
    deadline = started + duration
    samples: list[tuple[bool, float, str | None, str]] = []
    submitted = 0
    with concurrent.futures.ThreadPoolExecutor(max_workers=concurrency) as executor:
        pending: set[concurrent.futures.Future] = set()
        while (time.perf_counter() < deadline or pending) and len(samples) < maximum:
            while time.perf_counter() < deadline and len(pending) < concurrency and submitted < maximum:
                pending.add(executor.submit(request_once))
                submitted += 1
            if not pending:
                break
            done, pending = concurrent.futures.wait(
                pending, timeout=1, return_when=concurrent.futures.FIRST_COMPLETED
            )
            samples.extend(future.result() for future in done)
    elapsed = time.perf_counter() - started
    successful = [item[1] for item in samples if item[0]]
    failures = Counter(item[3] for item in samples if not item[0])
    replicas = Counter(item[2] for item in samples if item[0])
    return {
        "duration_seconds": round(elapsed, 2),
        "concurrency": concurrency,
        "requests": len(samples),
        "throughput_requests_per_second": round(len(samples) / elapsed, 2) if elapsed else 0,
        "error_rate_percent": round(100 * (len(samples) - len(successful)) / len(samples), 2) if samples else 100,
        "latency_ms": {"p50": percentile(successful, 50), "p95": percentile(successful, 95), "p99": percentile(successful, 99)},
        "replicas": dict(replicas),
        "failures": dict(failures),
    }


def compose(project: str, action: str, port: int) -> None:
    subprocess.run(
        ["docker", "compose", "-p", project, "-f", "compose.yaml", "-f", "compose.lb.yaml", action, "web_a"],
        check=True, stdout=subprocess.DEVNULL, env={**os.environ, "HTTPS_PORT": str(port)},
    )


def main() -> int:
    args = arguments()
    context = ssl.create_default_context(cafile=str(args.ca))
    cookie = authenticate(args.base_url, args.email, args.password_file, context)
    path = "/outreach"
    baseline = phase(args.base_url, path, cookie, context, args.duration, args.concurrency, args.max_requests)
    result = {"target": args.base_url, "path": path, "baseline": baseline}
    if args.failover_project:
        port = urllib.parse.urlparse(args.base_url).port
        try:
            compose(args.failover_project, "stop", port)
            time.sleep(2)
            result["web_a_stopped"] = phase(args.base_url, path, cookie, context, args.duration,
                                            args.concurrency, args.max_requests)
        finally:
            compose(args.failover_project, "start", port)
    print(json.dumps(result, indent=2, sort_keys=True))
    phases = [baseline] + ([result["web_a_stopped"]] if "web_a_stopped" in result else [])
    if any(item["error_rate_percent"] > 0 for item in phases):
        return 1
    if args.failover_project and (not {"web-a", "web-b"}.issubset(baseline["replicas"])
                                  or set(result["web_a_stopped"]["replicas"]) != {"web-b"}):
        return 1
    return 0


if __name__ == "__main__":
    sys.exit(main())
