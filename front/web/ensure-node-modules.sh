#!/bin/sh
set -e
if [ ! -s /app/node_modules/typescript/package.json ]; then
  echo "node_modules missing or broken; running npm install..."
  find /app/node_modules -mindepth 1 -maxdepth 1 -exec rm -rf {} + 2>/dev/null || true
  npm install --prefix /app --no-audit --no-fund
fi
