#!/usr/bin/env python3
"""Agen deploy berbasis pull untuk Jepret di anaverse-1 (dijalankan jepret-cd.timer tiap menit).

GitHub Actions menerbitkan ghcr.io/muhammadgufindo/pencatatan-barang-cengkareng:<sha> setelah test lulus.
Agen ini:
  1. membaca HEAD branch main dari GitHub API,
  2. menunggu image untuk commit itu ada di GHCR,
  3. checkout commit (untuk deploy/compose.production.yaml), pull image, cek label revisi & platform,
     lalu `docker compose up --wait`,
  4. kembali ke image sebelumnya bila health check gagal, dan tidak mengulang commit yang gagal
     sampai ada commit baru.

Dipasang di luar checkout sebagai /opt/jepret/cd-agent.py. Kredensial (baca GHCR + GitHub API) ada di
/opt/jepret/registry.json: {"username": ..., "token": ...}.
"""
import base64
import fcntl
import json
import os
import re
import subprocess
import sys
import tempfile
import time
import urllib.error
import urllib.request
from pathlib import Path

ROOT = Path("/opt/jepret")
REPO = ROOT / "repo"
STATE = ROOT / "state"
REPOSITORY = "muhammadgufindo/pencatatan-barang-cengkareng"
IMAGE = "ghcr.io/" + REPOSITORY


def log(message):
    print(message, flush=True)


def run(command, timeout=120, env=None):
    result = subprocess.run(command, capture_output=True, timeout=timeout, env=env)
    if result.returncode:
        sys.stderr.write(result.stderr.decode(errors="replace")[-2000:])
        raise RuntimeError("command failed: " + " ".join(command[:4]))
    return result.stdout.decode().strip()


def github_head(token):
    request = urllib.request.Request(
        "https://api.github.com/repos/" + REPOSITORY + "/commits/main",
        headers={"Authorization": "Bearer " + token, "User-Agent": "jepret-cd", "Accept": "application/vnd.github+json"},
    )
    with urllib.request.urlopen(request, timeout=30) as response:
        sha = json.load(response)["sha"]
    if not re.fullmatch(r"[0-9a-f]{40}", sha):
        raise ValueError("unexpected commit SHA")
    return sha


def image_published(revision, credentials):
    basic = base64.b64encode((credentials["username"] + ":" + credentials["token"]).encode()).decode()
    token_request = urllib.request.Request(
        "https://ghcr.io/token?service=ghcr.io&scope=repository:" + REPOSITORY + ":pull",
        headers={"Authorization": "Basic " + basic},
    )
    with urllib.request.urlopen(token_request, timeout=30) as response:
        bearer = json.load(response)["token"]
    manifest = urllib.request.Request(
        "https://ghcr.io/v2/" + REPOSITORY + "/manifests/" + revision,
        method="HEAD",
        headers={"Authorization": "Bearer " + bearer,
                 "Accept": "application/vnd.oci.image.index.v1+json, application/vnd.oci.image.manifest.v1+json, application/vnd.docker.distribution.manifest.v2+json"},
    )
    try:
        with urllib.request.urlopen(manifest, timeout=30):
            return True
    except urllib.error.HTTPError as error:
        if error.code in (401, 403, 404):
            return False
        raise


def compose(image):
    command = ["docker", "compose", "-p", "jepret", "--project-directory", str(ROOT),
               "-f", str(REPO / "deploy" / "compose.production.yaml"), "--env-file", str(ROOT / ".env")]
    return command, dict(os.environ, APP_IMAGE=image)


def running_image():
    command, env = compose("x")
    container = run(command + ["ps", "-q", "app"], env=env)
    return run(["docker", "inspect", "--format", "{{.Config.Image}}", container]) if container else None


def pull(revision, environment):
    reference = IMAGE + ":" + revision
    run(["docker", "pull", reference], timeout=900, env=environment)
    labels = json.loads(run(["docker", "image", "inspect", "--format", "{{json .Config.Labels}}", reference])) or {}
    if labels.get("org.opencontainers.image.revision") != revision:
        raise RuntimeError("image revision mismatch")
    if run(["docker", "image", "inspect", "--format", "{{.Os}}/{{.Architecture}}", reference]) != "linux/amd64":
        raise RuntimeError("image platform mismatch")
    digests = json.loads(run(["docker", "image", "inspect", "--format", "{{json .RepoDigests}}", reference]))
    digest = next((d for d in digests if re.fullmatch(re.escape(IMAGE) + r"@sha256:[0-9a-f]{64}", d)), None)
    if not digest:
        raise RuntimeError("immutable image reference required")
    return digest


def roll_out(image):
    command, env = compose(image)
    run(command + ["config", "--quiet"], env=env)
    run(command + ["up", "-d", "--no-build", "--wait", "--wait-timeout", "240"], timeout=300, env=env)


def deploy(revision, credentials):
    run(["git", "-C", str(REPO), "fetch", "--quiet", "origin", "main"], timeout=120)
    run(["git", "-C", str(REPO), "checkout", "--quiet", "--force", "--detach", revision])

    with tempfile.TemporaryDirectory(prefix="registry-", dir=STATE) as directory:
        auth = base64.b64encode((credentials["username"] + ":" + credentials["token"]).encode()).decode()
        config = Path(directory) / "config.json"
        config.write_text(json.dumps({"auths": {"ghcr.io": {"auth": auth}}}))
        config.chmod(0o600)
        requested = pull(revision, dict(os.environ, DOCKER_CONFIG=directory))

    previous = running_image()
    try:
        roll_out(requested)
    except Exception:
        if previous:
            roll_out(previous)
            log("Deploy gagal; image sebelumnya dipulihkan.")
        raise

    run(["docker", "image", "prune", "-f"], timeout=120)
    return requested, previous


def main():
    STATE.mkdir(parents=True, exist_ok=True, mode=0o700)
    with (STATE / "deploy.lock").open("a") as lock:
        try:
            fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        except BlockingIOError:
            return

        credentials = json.loads((ROOT / "registry.json").read_text())
        revision = github_head(credentials["token"])
        state_file = STATE / "deployed.json"
        state = json.loads(state_file.read_text()) if state_file.exists() else {}
        if revision in (state.get("revision"), state.get("failed_revision")):
            return
        if not image_published(revision, credentials):
            log("Menunggu GitHub Actions menerbitkan image untuk " + revision[:12])
            return

        log("Deploy " + revision)
        try:
            image, previous = deploy(revision, credentials)
        except Exception:
            state["failed_revision"] = revision
            state_file.write_text(json.dumps(state) + "\n")
            raise
        state = {"revision": revision, "image": image, "previous_image": previous, "deployed_at": int(time.time())}
        state_file.write_text(json.dumps(state) + "\n")
        state_file.chmod(0o600)
        log("DEPLOYED Jepret " + revision + " (healthy)")


if __name__ == "__main__":
    try:
        main()
    except Exception as error:
        print("Deploy ditolak: " + type(error).__name__ + ": " + str(error)[:200], flush=True)
        raise SystemExit(1)
