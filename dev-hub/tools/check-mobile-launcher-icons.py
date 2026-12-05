#!/usr/bin/env python3
"""Vérifie que les 8 apps mobiles dédiées ont des icônes de lancement distinctes."""
import hashlib, os, sys

APPS = [
    "leopardo_employee", "leopardo_manager", "leopardo_hr",
    "leopardo_accounting", "leopardo_cameras", "leopardo_platform_admin",
    "leopardo_marketing", "leopardo_pos_restaurant",
]
BASE = "front/mobile_apps"
errors = []

for app in APPS:
    icon_path = os.path.join(BASE, app, "android", "app", "src", "main", "res", "mipmap-xxxhdpi", "ic_launcher.png")
    if not os.path.exists(icon_path):
        errors.append(f"{app}: icône introuvable ({icon_path})")
        continue

hashes = {}
for app in APPS:
    icon_path = os.path.join(BASE, app, "android", "app", "src", "main", "res", "mipmap-xxxhdpi", "ic_launcher.png")
    if not os.path.exists(icon_path):
        continue
    with open(icon_path, "rb") as f:
        h = hashlib.md5(f.read()).hexdigest()
    if h in hashes:
        errors.append(f"{app} partage la même icône que {hashes[h]} (md5 {h})")
    else:
        hashes[h] = app

if errors:
    for e in errors:
        print(f"::error::{e}")
    sys.exit(1)
print(f"OK — {len(hashes)} icônes distinctes vérifiées.")
