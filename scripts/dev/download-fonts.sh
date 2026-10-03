#!/bin/sh
set -e

ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
TARGET_DIR="$ROOT_DIR/public/assets/fonts"

mkdir -p "$TARGET_DIR"
exit 0
