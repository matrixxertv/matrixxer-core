<?php
/* Matrixxer Core – Modul: Barrierefreiheits-Fixes */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer Barrierefreiheits-Fixes (für "Agentisches Browsing" / Accessibility-Check)
 * Behebt: Farbkontrast (Bewertungen, Rezensions-Badge + Besucherzähler), fehlende
 * Footer-Widget-Labels, fehlenden Alt-Text und fehlende Bereichs-Kennzeichnung bei
 * Digistore24-Elementen, nicht-beschreibende "hier"-Links im Digistore24-Pflicht-
 * Disclaimer, einen mit dem Logo-Link identisch beschrifteten Rezensions-Link,
 * sowie eine fehlende Untertitel-Spur beim Hero-Video (reine Hintergrundmusik).
 *
 * Angepasst an die neue eigene Rezensions-Anzeige (mx_trust_badge / mx_review_slider) -
 * die alten cusrev-Selektoren (.cr-review-card, .badge__reviews, .cr-badge) wurden
 * ersetzt, da cusrev deaktiviert ist und diese Klassen nicht mehr existieren.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

add_action('wp_footer', function () {
    ?>
    <style>
    .rating-label { color: #5a5f63 !important; }
    .mx-slide-time { color: #5a5f63 !important; }
    .mx-trust-badge-count { color: #5a5f63 !important; }
    .mtx-counter-row { color: #cbd5e1; }
    /* Kontrast: "✓ Verifizierter Käufer" im Bewertungs-Slider (vorher #3cb878 auf Weiß, zu hell) */
    .mx-slide-verified { color: #1f7a4d !important; }
    /* Touch-Ziele: Social-Icons mind. 28x28 px, damit sie auf Mobil sicher antippbar sind */
    @media (max-width: 921px) {
        a.ast-builder-social-element { display: inline-flex; align-items: center; justify-content: center; min-width: 28px; min-height: 28px; }
    }
    .mx-sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }
    </style>
    <script>
    (function () {
        // 1) Footer-Widget-Bereiche 5 & 6: fehlendes aria-label ergänzen (1-4 haben es bereits)
        document.querySelectorAll('.footer-widget-area-inner[role="region"]').forEach(function (el) {
            if (!el.getAttribute('aria-label')) {
                var section = el.getAttribute('data-section') || '';
                var match = section.match(/(\d+)$/);
                el.setAttribute('aria-label', 'Footer Widget' + (match ? ' ' + match[1] : ''));
            }
        });

        // 2) Digistore24-Elemente reparieren (werden per externem Skript nachgeladen,
        //    daher per MutationObserver laufend prüfen statt nur einmal beim Laden)
        function fixDigistore() {
            document.querySelectorAll('.ds24b-lock:not([alt])').forEach(function (img) {
                img.setAttribute('alt', '');
            });

            var dsCounter = document.querySelectorAll('[role="complementary"][aria-label^="Angebotshinweis"]').length;
            document.querySelectorAll('.ds24b-ribbon, [id^="ds24b-"]').forEach(function (el) {
                if (el.getAttribute('role')) return;

                var parent = el.parentElement, hasMatchingAncestor = false;
                while (parent) {
                    if (parent.matches && (parent.matches('.ds24b-ribbon') || (parent.id && parent.id.indexOf('ds24b-') === 0))) {
                        hasMatchingAncestor = true;
                        break;
                    }
                    parent = parent.parentElement;
                }

                if (!hasMatchingAncestor) {
                    dsCounter++;
                    el.setAttribute('role', 'complementary');
                    el.setAttribute('aria-label', 'Angebotshinweis ' + dsCounter);
                }
            });
        }

        // 3) Links, die nur "hier" heißen (Digistore24-Disclaimer + interne Textlinks),
        //    bekommen einen für Screenreader/Crawler sichtbaren Zusatz im Linktext
        //    (visuell versteckt). Ein aria-label reicht dafür nicht: der Lighthouse-
        //    SEO-Check "Links enthalten keinen beschreibenden Text" wertet den Linktext aus.
        function fixDigistoreLinks() {
            var infoMap = { imprint: 'Impressum', terms: 'AGB', privacy: 'Datenschutz', contact: 'Kontakt' };
            var pageMap = {
                'die-simulationstheorie-matrix': 'Die Simulationstheorie der Matrix',
                'reinkarnationszyklus-durchbrechen': 'Den Reinkarnationszyklus durchbrechen',
                'der-astralkoerper-und-elektrozaun-der-erde': 'Der Astralkörper und der Elektrozaun der Erde',
                'was-ist-eine-kryokapsel': 'Was ist eine Kryokapsel?',
                'kundeninformationen': 'Kundeninformationen'
            };
            document.querySelectorAll('a[href]').forEach(function (a) {
                if (a.getAttribute('data-mx-hier')) return;
                if ((a.textContent || '').trim().toLowerCase() !== 'hier') return;

                var label = '';
                var m = a.href.match(/digistore24\.com\/info\/([a-z]+)/);
                if (m && infoMap[m[1]]) {
                    label = infoMap[m[1]] + ' (Digistore24)';
                } else {
                    var path = a.pathname.replace(/^\/|\/$/g, '');
                    label = pageMap[path] || path.replace(/-/g, ' ');
                }
                if (!label) return;

                var span = document.createElement('span');
                span.className = 'mx-sr-only';
                span.textContent = ' – ' + label;
                a.appendChild(span);
                a.setAttribute('data-mx-hier', '1');
            });
        }

        // 4) Rezensions-Badge-Link: eigene Beschriftung statt Dopplung von "Matrixxer Academy"
        //    (jetzt der neue [matrixxer_trust_badge]-Link statt des alten cusrev-Badges)
        function fixReviewBadgeLink() {
            var link = document.querySelector('a.mx-trust-badge');
            if (link && !link.getAttribute('aria-label')) {
                link.setAttribute('aria-label', 'Matrixxer Academy – Rezensionen ansehen');
            }
        }

        // 5) Untertitel-Spur für das Hero-Video ergänzen (Inhalt: reine Hintergrundmusik,
        //    kein gesprochener Text, daher ein einzelner Hinweis-Cue statt Wortlaut)
        function fixVideoCaptions() {
            var video = document.querySelector('.plyr__video-wrapper video') || document.querySelector('video');
            if (!video || video.querySelector('track')) return;

            var vtt = "WEBVTT\n\n00:00:00.000 --> 00:00:06.640\n[Hintergrundmusik]";
            var blob = new Blob([vtt], { type: 'text/vtt' });
            var track = document.createElement('track');
            track.kind = 'captions';
            track.label = 'Deutsch';
            track.srclang = 'de';
            track.src = URL.createObjectURL(blob);
            track.default = true;
            video.appendChild(track);
        }

        // 6) Reine Bild-Links ohne Namen (z. B. das Newsletter-Bild im Header) bekommen
        //    eine Beschriftung. Neue Fälle einfach in nameMap ergänzen (Pfad => Name).
        function fixUnnamedLinks() {
            var nameMap = { '/newsletter': 'Zum Newsletter anmelden' };
            document.querySelectorAll('a[href]').forEach(function (a) {
                if (a.getAttribute('aria-label') || a.getAttribute('aria-labelledby') || a.getAttribute('title')) return;
                if ((a.textContent || '').trim()) return;
                if (a.querySelector('img[alt]:not([alt=""])')) return;
                var path = a.pathname.replace(/\/$/, '');
                if (nameMap[path]) {
                    a.setAttribute('aria-label', nameMap[path]);
                }
            });
        }

        // 7) Bewertungs-Slider: "Mehr anzeigen"-Links bekommen den Namen des Rezensenten
        //    (sonst heißen mehrere Links mit verschiedenen Zielen gleich), und das
        //    Produktbild neben dem Produktnamen bekommt einen leeren Alt-Text (Text steht schon daneben).
        function fixReviewSliderA11y() {
            document.querySelectorAll('.mx-slide-text a').forEach(function (a) {
                if (a.getAttribute('data-mx-more')) return;
                var slide = a.closest('.mx-slide');
                var nameEl = slide ? slide.querySelector('.mx-slide-name') : null;
                var name = nameEl ? nameEl.textContent.trim() : '';
                if (name) {
                    var span = document.createElement('span');
                    span.className = 'mx-sr-only';
                    span.textContent = ' – Rezension von ' + name;
                    a.appendChild(span);
                }
                a.setAttribute('data-mx-more', '1');
            });
            document.querySelectorAll('.mx-slide-product img').forEach(function (img) {
                if (img.getAttribute('alt') !== '') img.setAttribute('alt', '');
            });
        }

        // 8) Footer-Copyright: Textfarbe automatisch passend zum tatsächlichen Hintergrund
        //    wählen (weiß oder fast schwarz, je nachdem was mehr Kontrast ergibt) und
        //    eine eventuelle Transparenz (opacity) der umgebenden Elemente aufheben.
        function mxLum(rgb) {
            var c = rgb.map(function (v) { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); });
            return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
        }
        function mxBgOf(el) {
            while (el && el.nodeType === 1) {
                var m = getComputedStyle(el).backgroundColor.match(/rgba?\(([^)]+)\)/);
                if (m) {
                    var p = m[1].split(',').map(parseFloat);
                    if (p.length < 4 || p[3] > 0.5) return [p[0], p[1], p[2]];
                }
                el = el.parentElement;
            }
            return [255, 255, 255];
        }
        function fixFooterContrast() {
            document.querySelectorAll('.site-primary-footer-wrap span[style*="12pt"]').forEach(function (sp) {
                if (sp.getAttribute('data-mx-contrast')) return;
                var L = mxLum(mxBgOf(sp));
                var color = (1.05 / (L + 0.05)) > ((L + 0.05) / 0.056) ? '#ffffff' : '#111827';
                sp.style.setProperty('color', color, 'important');
                sp.querySelectorAll('*').forEach(function (child) { child.style.setProperty('color', color, 'important'); });
                var p = sp;
                while (p && !(p.classList && p.classList.contains('site-primary-footer-wrap'))) {
                    p.style.setProperty('opacity', '1', 'important');
                    p = p.parentElement;
                }
                sp.setAttribute('data-mx-contrast', '1');
            });
        }

        function runAllFixes() {
            fixFooterContrast();
            fixReviewSliderA11y();
            fixUnnamedLinks();
            fixDigistore();
            fixDigistoreLinks();
            fixReviewBadgeLink();
            fixVideoCaptions();
        }

        runAllFixes();
        // Seit 1.516.1 gebündelt: nicht mehr bei jeder kleinen Änderung der Seite, sondern höchstens alle 400 ms und nie, während jemand tippt
        // (vorher liefen alle Prüfungen bei jeder Änderung sofort, das hat das Schreiben in der App gebremst)
        var mxWarten = 0;
        var mxSpaeter = function () {
            if (mxWarten) return;
            mxWarten = setTimeout(function () {
                mxWarten = 0;
                var a = document.activeElement;
                if (a && (a.tagName === 'TEXTAREA' || a.tagName === 'INPUT' || a.isContentEditable)) { mxSpaeter(); return; }
                runAllFixes();
            }, 400);
        };
        new MutationObserver(mxSpaeter).observe(document.body, { childList: true, subtree: true });
    })();
    </script>
    <?php
}, 30);

/**
 * Kein AI-Resource-Katalog vorhanden (PageSpeed-Kategorie "Agentisches Browsing")
 *
 * Diese Website bietet keine für AI-Agenten aufrufbaren Tools/APIs an, daher
 * wird bewusst kein ai-catalog.json veröffentlicht. Ohne diesen Fix liefert
 * WordPress unter /.well-known/ai-catalog.json (und /ard.json) fälschlich die
 * Startseite mit Status 200 aus - Lighthouse meldet das dann als "ungültiges"
 * Schema statt als "nicht vorhanden". Dieser Code erzwingt für genau diese
 * zwei Pfade einen echten 404. Er läuft bewusst sofort (ohne Hook), damit
 * Weiterleitungs-Plugins (z. B. Rank Math "404 auf Startseite umleiten") nicht
 * vorher zuschlagen können.
 */
$mx_uri = isset( $_SERVER['REQUEST_URI'] ) ? strtok( $_SERVER['REQUEST_URI'], '?' ) : '';
if ( '/.well-known/ai-catalog.json' === $mx_uri || '/.well-known/ard.json' === $mx_uri ) {
    status_header( 404 );
    nocache_headers();
    header( 'Content-Type: text/plain; charset=utf-8' );
    echo 'Not found';
    exit;
}
