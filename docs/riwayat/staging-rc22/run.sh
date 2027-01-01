#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
command -v docker >/dev/null || { echo 'Docker belum tersedia'; exit 1; }
# No host mounts, credentials, ports or production network at runtime.
docker build -f staging/Dockerfile -t silisda-rc22-test .
docker run --rm --network none --cap-drop ALL --security-opt no-new-privileges --pids-limit 256 --memory 2g silisda-rc22-test
