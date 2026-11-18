#!/usr/bin/env python3
"""Baut die gesprochenen Ruhepol-Meditationen (kurz und lang) aus den vertonten Zeilen.

texte.json   : je Meditation Zieldauer kurz/lang (Sekunden), Zeilen mit Pausen-Gewicht, optional "wdh" [von, bis, wie oft] für die lange Fassung
quellen.json : je Meditation die Adresse der Aufnahme und Start/Dauer jeder Zeile
Ergebnis     : data/meditation/rp/<id>-k-<kennung>.mp3 und <id>-l-<kennung>.mp3, dazu dauer.json
Aufruf       : python3 tools/audio/bauen.py   (braucht ffmpeg und curl)
"""
import array, hashlib, json, os, subprocess, sys

HIER = os.path.dirname(os.path.abspath(__file__))
ZIEL = os.path.join(HIER, '..', '..', 'data', 'meditation', 'rp')
RATE = 44100
TEMPO = 0.94  # etwas ruhiger als die Aufnahme
VOR, NACH, MINP = 1.0, 2.0, 0.8


def pcm(url, cache={}):
    if url not in cache:
        tmp = '/tmp/mxrp-' + hashlib.sha1(url.encode()).hexdigest() + '.mp3'
        if not os.path.exists(tmp):
            subprocess.run(['curl', '-fsSL', '--retry', '3', '-o', tmp, url], check=True)
        raw = subprocess.run(['ffmpeg', '-v', 'error', '-i', tmp, '-af', 'atempo=%s' % TEMPO, '-ac', '1', '-ar', str(RATE), '-f', 's16le', '-'], check=True, stdout=subprocess.PIPE).stdout
        a = array.array('h')
        a.frombytes(raw[: len(raw) // 2 * 2])
        cache[url] = a
    return cache[url]


def stueck(a, start, dauer):
    s = a[int(start / TEMPO * RATE): int((start + dauer) / TEMPO * RATE)]
    n = min(int(0.012 * RATE), len(s) // 2)
    for i in range(n):  # kurzes Ein- und Ausblenden gegen Knackser
        s[i] = int(s[i] * i / n)
        s[-1 - i] = int(s[-1 - i] * i / n)
    return s


def stille(sek):
    return array.array('h', [0]) * int(max(0, sek) * RATE)


def bauen(mid, m, q, lang):
    a = pcm(q['url'])
    idx = list(range(len(m['z'])))
    if lang and m.get('wdh'):
        v, b, n = m['wdh']
        idx = idx[: b + 1] + list(range(v, b + 1)) * (n - 1) + idx[b + 1:]
    teile = [stueck(a, *q['t'][i]) for i in idx]
    rede = sum(len(t) for t in teile) / RATE
    gew = [m['z'][i][1] for i in idx]
    rest = (m['l'] if lang else m['k']) - rede - VOR - NACH
    out = stille(VOR)
    for t, g in zip(teile, gew):
        out += t + stille(max(MINP, g * rest / sum(gew)))
    out += stille(NACH)
    name = '%s-%s-%s.mp3' % (mid, 'l' if lang else 'k', hashlib.sha1(('mxrp:' + mid).encode()).hexdigest()[:8])
    subprocess.run(['ffmpeg', '-v', 'error', '-y', '-f', 's16le', '-ar', str(RATE), '-ac', '1', '-i', '-', '-af', 'volume=5dB,alimiter=limit=0.95', '-ar', '24000', '-c:a', 'libmp3lame', '-q:a', '6', os.path.join(ZIEL, name)], input=out.tobytes(), check=True)
    return name, round(len(out) / RATE, 1), round(rede, 1)


def main():
    texte = json.load(open(os.path.join(HIER, 'texte.json'), encoding='utf-8'))
    quellen = json.load(open(os.path.join(HIER, 'quellen.json'), encoding='utf-8'))
    os.makedirs(ZIEL, exist_ok=True)
    dauer = {}
    for mid, m in texte.items():
        if mid not in quellen:
            continue
        if len(quellen[mid]['t']) != len(m['z']):
            sys.exit('Zeilenzahl passt nicht: ' + mid)
        dauer[mid] = {}
        for lang in (False, True):
            name, sek, rede = bauen(mid, m, quellen[mid], lang)
            dauer[mid]['l' if lang else 'k'] = {'datei': name, 'sek': sek, 'rede': rede}
            print(mid, name, sek, rede)
    json.dump(dauer, open(os.path.join(ZIEL, 'dauer.json'), 'w'), indent=1)


if __name__ == '__main__':
    main()
