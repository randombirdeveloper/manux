#!/bin/sh
set -e

ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
grep -rhoE "fa[srbld]? fa-[a-z0-9-]+" "$ROOT_DIR/themes" "$ROOT_DIR/app" 2>/dev/null | sort -u
