"""Verify the installed HTTPS login and a Laravel-to-browser WebSocket event."""
import argparse
import http.cookiejar
import json
import re
import ssl
import subprocess
import uuid
from pathlib import Path
from urllib import parse, request

import websocket  # pip install websocket-client


def verify_containers(project, port):
    compose = ["docker", "compose", "-p", project]
    services = subprocess.check_output(compose + ["ps", "--all", "--services"], text=True).split()
    if sorted(services) != ["backend", "db", "frontend"]:
        raise RuntimeError(f"Unexpected container layout: {services}")
    for service in services:
        container = subprocess.check_output(compose + ["ps", "-q", service], text=True).strip()
        bindings = subprocess.check_output(
            ["docker", "inspect", "--format", "{{json .NetworkSettings.Ports}}", container], text=True
        )
        published = {p: hosts for p, hosts in json.loads(bindings).items() if hosts}
        expected = {"443/tcp": [{"HostIp": "127.0.0.1", "HostPort": str(port)}]} if service == "frontend" else {}
        if published != expected:
            raise RuntimeError(f"Unexpected published ports for {service}: {published}")
    print("Verified three containers and the frontend-only HTTPS host port", flush=True)


def verify(project, port, cert):
    verify_containers(project, port)
    base = f"https://localhost:{port}"
    context = ssl.create_default_context(cafile=str(cert))

    class LocalRedirect(request.HTTPRedirectHandler):
        def redirect_request(self, req, fp, code, msg, headers, newurl):
            if not newurl.startswith(base + "/"):
                raise RuntimeError(f"Unexpected redirect from local app to {newurl}")
            return super().redirect_request(req, fp, code, msg, headers, newurl)

    client = request.build_opener(
        request.ProxyHandler({}), LocalRedirect(),
        request.HTTPSHandler(context=context),
        request.HTTPCookieProcessor(http.cookiejar.CookieJar()),
    )
    login = client.open(base + "/login", timeout=10).read().decode()
    token = re.search(r'name="_token" value="([^"]+)"', login).group(1)
    form = parse.urlencode({
        "_token": token, "email": "owner@example.test",
        "password": Path(".local/owner-password").read_text().strip(),
    }).encode()
    with client.open(base + "/login", form, timeout=15) as result:
        body = result.read().decode()
        if result.url != base + "/" or 'data-dashboard' not in body:
            raise RuntimeError("Login did not open the dashboard")
    print("Verified HTTPS login and authenticated workspace", flush=True)

    for path, marker in [
        ("/", 'data-dashboard'), ("/analytics", 'id="workspace-activity"'),
        ("/campaign-reports", 'class="workbench-overview"'),
        ("/campaigns", 'class="campaign-workbench"'),
        ("/campaigns/sent", 'class="campaign-workbench"'), ("/editor", "draft"),
        ("/outreach", "Follow-up sequences"), ("/audience", "segment"),
    ]:
        with client.open(base + path, timeout=15) as result:
            if marker.lower() not in result.read().decode().lower():
                raise RuntimeError(f"Unexpected authenticated page at {path}")
    with client.open(base + "/live-activity?days=90", timeout=15) as result:
        if result.url != base + "/analytics?days=90":
            raise RuntimeError(f"Legacy activity link did not preserve the period: {result.url}")
    print("Verified dashboard, Analytics and its legacy redirect, historical reports, Campaigns, editor, outreach and audience pages", flush=True)

    key = next(line.split("=", 1)[1] for line in Path(".env").read_text().splitlines()
               if line.startswith("REVERB_APP_KEY="))
    token = uuid.uuid4().hex
    channel = "installation-" + token
    ws = websocket.create_connection(
        f"wss://localhost:{port}/app/{key}?protocol=7&client=installation-test&version=1.0",
        sslopt={"context": context}, timeout=15, http_no_proxy=["localhost"],
    )
    try:
        if json.loads(ws.recv())["event"] != "pusher:connection_established":
            raise RuntimeError("WebSocket handshake failed")
        ws.send(json.dumps({"event": "pusher:subscribe", "data": {"channel": channel}}))
        if json.loads(ws.recv())["event"] != "pusher_internal:subscription_succeeded":
            raise RuntimeError("WebSocket subscription failed")
        subprocess.run(["docker", "compose", "-p", project, "exec", "-T", "backend",
                        "php", "infra/probe.php", "broadcast", token], check=True)
        event = json.loads(ws.recv())
        if (event["channel"], event["event"], json.loads(event["data"])["id"]) != (
            channel, "installation.test", token
        ):
            raise RuntimeError("WebSocket event mismatch")
    finally:
        ws.close()
    print("Verified server push through Reverb over WSS", flush=True)


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--project", default="email-marketing")
    parser.add_argument("--port", type=int, default=8443)
    parser.add_argument("--ca", type=Path, default=Path(".local/root.crt"))
    args = parser.parse_args()
    verify(args.project, args.port, args.ca)
