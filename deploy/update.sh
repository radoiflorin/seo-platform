#!/usr/bin/env bash
# Actualizează aplicația la ultima versiune din ramura main.
set -euo pipefail
cd "$(dirname "$0")/.."
git pull --ff-only
docker compose build app
docker compose up -d
docker image prune -f
echo "Actualizare terminată."
