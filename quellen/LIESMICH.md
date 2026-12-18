# Quellen für Kurs-Erweiterung

Öffentliche Texte von Nicki & Jonathan, nur zum Lesen und Abgleichen mit den Kursen.

- `quellen/blog-artikel.json.gz`: alle deutschen Artikel von matrixblogger.de (Felder: id, datum, titel, text), neueste zuerst.
- `data/videotexte.json.gz`: Texte der YouTube-Videos des Kanals Matrixxer (Felder: id, titel, datum, text). Link zum Video: https://www.youtube.com/watch?v=<id>

Lesen z. B. mit: `python3 -c "import gzip,json;a=json.load(gzip.open('quellen/blog-artikel.json.gz','rt',encoding='utf-8'))"`
