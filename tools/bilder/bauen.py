#!/usr/bin/env python3
"""Lädt die Kachelbilder aus quellen.json (Ziel im Plugin => Adresse) und schneidet sie auf 800x600 zu (Mitte)."""
import json, os, subprocess
HIER = os.path.dirname(os.path.abspath(__file__)); BASIS = os.path.join(HIER, '..', '..')
for ziel, url in json.load(open(os.path.join(HIER, 'quellen.json'))).items():
    z = os.path.join(BASIS, ziel); os.makedirs(os.path.dirname(z), exist_ok=True)
    subprocess.run(['curl', '-fsSL', '--retry', '3', '-o', '/tmp/bild.jpg', url], check=True)
    subprocess.run(['ffmpeg', '-v', 'error', '-y', '-i', '/tmp/bild.jpg', '-vf', "crop='min(iw,ih*4/3)':'min(ih,iw*3/4)',scale=800:600", '-q:v', '5', z], check=True)
    print(ziel, os.path.getsize(z))
