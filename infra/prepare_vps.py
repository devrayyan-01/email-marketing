"""Check the external deployment, or bootstrap only the private services on a fresh Linux VPS."""
import argparse
import json
import os
from pathlib import Path
import re
import subprocess
import sys
import tempfile

ROOT = Path(__file__).resolve().parents[1]
PRIVATE = Path("/srv/marketing-private")
PROJECT = "email-marketing-external"


def run(*args, capture=False):
    return subprocess.run(args, cwd=ROOT, check=True, text=True,
                          stdout=subprocess.PIPE if capture else None).stdout


def public_host(value):
    host = value.lower()
    if (len(host) > 253 or not re.fullmatch(r"(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}", host)
            or ("." + host).endswith((".test", ".local", ".example", ".invalid", ".localhost",
                                      ".internal", ".example.com", ".example.net", ".example.org"))):
        raise argparse.ArgumentTypeError("Use your public DNS name, without a protocol, IP or example domain.")
    return host


def owner_email(value):
    if not re.fullmatch(r"[A-Za-z0-9_.+-]+@[^@]+", value):
        raise argparse.ArgumentTypeError("Provide the owner email address.")
    public_host(value.split("@")[1])
    return value


def prepare(folder, host, owner):
    if any(key in os.environ for key in ("DELIVERY_DIRECTORY", "APP_KEY", "PUBLIC_HOST",
            "INITIAL_OWNER_EMAIL", "DB_PASSWORD", "DB_ADMIN_PASSWORD", "REVERB_APP_KEY",
            "REVERB_APP_SECRET", "OUTREACH_WEBHOOK_SECRET", "MAIL_HOST", "MAIL_USERNAME",
            "MAIL_PASSWORD", "MAIL_PORT", "MAIL_FROM_ADDRESS")):
        raise SystemExit("Use a clean shell without existing app, database or mail variables.")
    run(sys.executable, "infra/prepare_external.py", folder, host, owner)
    compose = ["docker", "compose", "--env-file", folder / "deployment.env",
               "-p", PROJECT, "-f", "compose.external.yaml"]
    # Expanded Compose output contains credentials. Never print it.
    config = json.loads(run(*compose, "config", "--format", "json", capture=True))
    services = config["services"]
    env = services["backend"]["environment"]
    policy = json.loads((folder / "delivery/policy.json").read_text())
    if (config["name"] != PROJECT or set(services) != {"db", "backend", "frontend"}
            or any(services[key].get("ports") for key in ("db", "backend"))
            or set(services["db"]["networks"]) != {"private"}
            or not config["networks"]["private"].get("internal")
            or env["APP_URL"] != "https://" + host or env["INITIAL_OWNER_EMAIL"] != owner
            or env["EXTERNAL_DEPLOYMENT"] != "true" or env["APP_DEBUG"] != "false"
            or env.get("MAIL_PASSWORD") or env.get("MAIL_USERNAME")
            or policy["mode"] != "disabled"):
        raise SystemExit("Unexpected deployment configuration. No containers started.")
    return compose


def install(host, owner):
    if sys.platform != "linux" or os.geteuid() != 0:
        raise SystemExit("Install from a root shell on the dedicated Linux VPS.")
    if PRIVATE.exists() or PRIVATE.is_symlink():
        raise SystemExit("Private configuration already exists. Preserve it and follow the recovery steps.")
    if os.environ.get("DOCKER_HOST") or run("docker", "context", "show", capture=True).strip() != "default":
        raise SystemExit("Use the VPS local Docker engine.")
    label = "label=com.docker.compose.project=" + PROJECT
    for command in (["ps", "-aq"], ["volume", "ls", "-q"]):
        if run("docker", *command, "--filter", label, capture=True).strip():
            raise SystemExit("Existing deployment found. Refusing to reuse containers or volumes.")
    compose = prepare(PRIVATE, host, owner)
    run(*compose, "up", "-d", "--build", "--wait", "backend")
    run(*compose, "exec", "-T", "backend", "php", "infra/preflight.php", "--bootstrap")
    print("Private services ready. Frontend remains unpublished. Delivery remains disabled.")


def main():
    parser = argparse.ArgumentParser(description=__doc__, allow_abbrev=False)
    parser.add_argument("host", type=public_host)
    parser.add_argument("owner", type=owner_email)
    parser.add_argument("--install", action="store_true", help="Create fresh private services on the VPS")
    args = parser.parse_args()
    if args.install:
        install(args.host, args.owner)
    else:
        with tempfile.TemporaryDirectory() as work:
            prepare(Path(work) / "check", args.host, args.owner)
        print("Configuration check passed. Temporary settings discarded. No services started.")


if __name__ == "__main__":
    main()
