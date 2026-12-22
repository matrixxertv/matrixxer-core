#!/usr/bin/env python3
"""Baut die Aufnahmen für das FLUX Infinity Portal: 3 Meditationen und 12 Unity Pulse (Stimme Lea) mit Pausen.
Jede Liste: (Zeile der Aufnahme, Pause danach in Sekunden). Ergebnis: data/infinity/<id>-<kennung>.mp3 und dauer.json."""
import array, hashlib, json, os, subprocess
HIER = os.path.dirname(os.path.abspath(__file__)); ZIEL = os.path.join(HIER, '..', '..', 'data', 'infinity')
RATE = 44100; TEMPO = 0.92
BASIS = 'https://assets.vidiq.com/voiceovers/66533ac9-01f8-4846-a89b-b9f43b50eaa7/'
A = BASIS + '2b20822b-5539-4ab2-a4d4-5c6b823175d0.mp3'
B = BASIS + 'ad636da3-b538-494f-bba2-7a1ee7032229.mp3'
START = {
 A: [0,2.690612,5.537959,14.706939,20.662857,25.652245,34.324898,41.325714,46.576327,52.532245,57.364898,65.410612,67.683265,75.154286,80.222041,85.289796,94.61551,98.899592,104.463673,108.59102,114.311837,119.379592,124.212245,132.101224,137.665306,142.576327,145.266939,152.502857,161.018776,164.649796,169.090612,174.889796,178.520816,183.928163,187.977143,192.731429,198.922449,205.688163,211.173878,213.524898,215.875918,217.991837,221.23102,225.828571],
 B: [0,5.250612,10.736327,15.412245,22.256327,28.865306,34.011429,38.530612,42.396735,48.039184,52.636735,56.11102,61.910204,66.272653,69.590204,76.016327,81.162449,86.961633,94.51102,101.198367,105.482449,108.878367,112.587755,116.062041,121.626122,142.785306,161.38449,178.938776,198.269388,213.65551,231.053061,247.327347,266.161633,283.637551,300.225306,318.902857,337.580408,344.502857,356.388571],
}
STUECKE = {
 'ursprungsfeld': (A, [(0,8),(1,14),(2,26),(3,14),(4,20),(5,28),(6,22),(7,14),(8,18),(9,34),(10,24),(11,24),(12,38),(13,14),(14,26),(15,34),(16,22),(17,34),(18,30),(19,14),(20,24),(21,34),(22,34),(23,14),(24,28),(25,36),(26,18),(27,16),(28,6),(29,4)]),
 'herzbefreiung': (A, [(30,8),(31,22),(32,10),(33,24),(34,30),(35,40),(36,10),(37,8)] + [(i,p) for i in (38,39,40) for p in (9,9,24)] + [(41,24),(42,5)]),
 'herzheilungsreise': (B, [(0,8),(1,24),(2,28),(3,22),(4,30),(5,24),(6,26),(7,24),(8,24),(9,26),(10,24),(11,24),(12,26),(13,24),(14,24),(15,32),(16,24),(17,34),(18,26),(19,12),(20,20),(21,120),(22,6),(23,4)]),
}
for m in range(12):
    STUECKE['puls-%02d' % (m + 1)] = (B, [(24 + m, 5), (36, 14), (37, 3)])
cache = {}
def pcm(url):
    if url not in cache:
        tmp = '/tmp/' + hashlib.sha1(url.encode()).hexdigest() + '.mp3'
        subprocess.run(['curl', '-fsSL', '--retry', '3', '-o', tmp, url], check=True)
        raw = subprocess.run(['ffmpeg', '-v', 'error', '-i', tmp, '-af', 'atempo=%s' % TEMPO, '-ac', '1', '-ar', str(RATE), '-f', 's16le', '-'], check=True, stdout=subprocess.PIPE).stdout
        a = array.array('h'); a.frombytes(raw[: len(raw) // 2 * 2]); cache[url] = a
    return cache[url]
def stueck(url, i):
    s = pcm(url)[int(START[url][i] / TEMPO * RATE): int(START[url][i + 1] / TEMPO * RATE)]; n = min(int(0.012 * RATE), len(s) // 2)
    for k in range(n): s[k] = int(s[k] * k / n); s[-1 - k] = int(s[-1 - k] * k / n)
    return s
def stille(sek): return array.array('h', [0]) * int(sek * RATE)
os.makedirs(ZIEL, exist_ok=True); dauer = {}
for mid, (url, plan) in STUECKE.items():
    out = stille(1)
    for i, p in plan: out += stueck(url, i) + stille(p)
    name = '%s-%s.mp3' % (mid, hashlib.sha1(('mxip:' + mid).encode()).hexdigest()[:10])
    subprocess.run(['ffmpeg', '-v', 'error', '-y', '-f', 's16le', '-ar', str(RATE), '-ac', '1', '-i', '-', '-af', 'volume=5dB,alimiter=limit=0.95', '-ar', '24000', '-c:a', 'libmp3lame', '-q:a', '6', os.path.join(ZIEL, name)], input=out.tobytes(), check=True)
    dauer[mid] = {'datei': name, 'sek': round(len(out) / RATE)}; print(mid, dauer[mid])
json.dump(dauer, open(os.path.join(ZIEL, 'dauer.json'), 'w'), indent=1)
