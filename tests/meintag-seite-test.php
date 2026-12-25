<?php
/**
 * Mein Tag als feste Seite (seit 1.1023.0), ohne WordPress:  php tests/meintag-seite-test.php
 * Prüft, dass Links auf Mein Tag nicht mehr als Karte aufgehen, aus kleinen Fenstern die ganze Seite öffnen,
 * die Seite die Gestaltung des bisherigen Fensters bekommt und der offene Bereich in der Adresse steht.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
$r = dirname( __DIR__ ); $f = 0; $n = 0;
$ok = function ( $name, $v ) use ( &$f, &$n ) { $n++; if ( ! $v ) { $f++; echo "FEHLER: $name\n"; } };
$ci = file_get_contents( "$r/modules/111-checkin.php" ); $dl = file_get_contents( "$r/modules/99-durchlauf.php" );
$um = file_get_contents( "$r/modules/124-menue-einheitlich.php" ); $dd = file_get_contents( "$r/modules/99-dein-tag.php" );
$ok( 'Mein-Tag-Link wird nicht mehr als Karte geöffnet', false !== strpos( $ci, 'if(C.s&&nm(h)===nm(C.s))return false;' ) && false === strpos( $ci, 'nm(C.s)&&!document.querySelector(".mxdd"))return true' ) );
$ok( 'aus kleinen Fenstern öffnet Mein Tag im ganzen Fenster', false !== strpos( $dl, 'u.searchParams.get("ansicht")==="durchlauf"&&window.top!==window' ) && false !== strpos( $dl, 'window.top.location.href=u.toString()' ) );
$ok( 'feste Seite bekommt die Gestaltung des Fensters', false !== strpos( $um, "if ( mxum_mt_schlank() || mxum_mt_seite() ) { \$k[] = 'mxum-w'; \$k[] = 'mxum-s'; }" ) );
$ok( 'feste Seite: volle Breite und Aufteilung am Desktop', false !== strpos( $dd, 'body.mxdd-seite .mxdd .mxsn{grid-template-columns:minmax(300px,1fr) minmax(0,2fr)' ) );
$ok( 'offener Bereich steht in der Adresse', false !== strpos( $dd, 'cur=(/^#b-(an|na|ko|sc|ue|be)$/.exec(location.hash)||[])[1]||"";' ) && false !== strpos( $dd, 'cur=s;zeig();merk();' ) );
$jz = file_get_contents( "$r/modules/109-jetzt-abend.php" );
$ok( 'Was ist gerade? steht als eigener Streifen unter den sechs Bereichen', false !== strpos( $dd, 'if(r.k==="jetzt"){jz(r.w);return}' ) && false !== strpos( $dd, 'JZ.className="mxsn-jz";G.appendChild(JZ)' ) && false !== strpos( $dd, '.mxsn .mxsn-jz{grid-column:1/-1' ) );
$ok( 'Was ist gerade? zählt nicht bei x von y (Seite, Startseite, Meine Liste)', false !== strpos( $jz, 'k:"jetzt",ic:"＋",t:"Was ist gerade?",fertig:false,zaehlt:false' ) && false !== strpos( $ci, "if ( false && \$z['jetzt'] )" ) && false !== strpos( $ci, "if ( 'ci_jetzt' === \$sid ) { continue; }" ) );
foreach ( array( '47-app.php', '124-menue-einheitlich.php', '78-portal.php', '123-finden.php' ) as $m ) { $ok( "Einstieg in $m führt auf die Mein-Tag-Adresse", false !== strpos( file_get_contents( "$r/modules/$m" ), 'mxdl_url()' ) ); }
echo $f ? "$f von $n Prüfungen FEHLGESCHLAGEN\n" : "ALLES OK (Mein Tag als feste Seite, $n Prüfungen)\n"; exit( $f ? 1 : 0 );
