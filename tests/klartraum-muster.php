<?php
/** Test Schritt 3: Traumfenster, Schwellen-Signatur, Gewissheit. Aufruf: php tests/klartraum-muster.php <Ordner> */
if ( PHP_SAPI !== 'cli' ) { exit; }
$ziel = rtrim( (string) ( $argv[1] ?? sys_get_temp_dir() ), '/' ); $argv = array( 'x', $ziel, 'a' );
class WP_DB { public $prefix = 'wp_'; public $rows = array(); function prepare( $q ) { return $q; } function get_results( $q ) { return $this->rows; } }
$GLOBALS['wpdb'] = new WP_DB();
ob_start(); require __DIR__ . '/klartraum-heute-seite.php'; ob_end_clean();
function check_admin_referer(){return true;}
function mxtr_t( $n ) { return 'seq'; } function mxtr_tag_label( $s ) { $m = array( 'bild:wasser' => 'Wasser', 'bild:fliegen' => 'Fliegen', 'gefuehl:ruhe' => 'Ruhe', 'bild:tiere' => 'Tiere' ); return $m[ $s ] ?? ''; }
$wpdb = $GLOBALS['wpdb']; $tg = function ( $n ) { return gmdate( 'Y-m-d', $GLOBALS['NOW'] - $n * 86400 ); };
$r = array(); $i = 0;
foreach ( array( '05:40', '05:50', '05:35', '06:10', '03:20', '05:45' ) as $u ) { $r[] = (object) array( 'tag' => $tg( ++$i ), 'uhr' => $u, 'wann' => 'nacht', 'art' => 'traum', 'tags' => 'bild:tiere' ); }
foreach ( array( 10, 11, 12, 13 ) as $n ) { $r[] = (object) array( 'tag' => $tg( $n ), 'uhr' => '05:30', 'wann' => 'nacht', 'art' => 'klar', 'tags' => 'bild:wasser,gefuehl:ruhe' ); }
$wpdb->rows = $r;
$l = array(); foreach ( array( 14, 15, 16 ) as $n ) { $l[ $tg( $n ) ] = array( '_gew' => 9 ); } foreach ( array( 20, 21, 22 ) as $n ) { $l[ $tg( $n ) ] = array( '_gew' => 3 ); }
$GLOBALS['M']['mxkl_log'] = $l;
$h = mxkt_muster_html(); file_put_contents( $ziel . '/muster.html', '<!doctype html><meta charset="utf-8"><style>body{background:#eee;font:16px system-ui;padding:20px;max-width:640px}.mxhz-kv{display:flex;align-items:flex-end;gap:6px}.mxhz-kv i{flex:1;background:#d9b95f;max-width:28px}</style>' . $h );
$f = mxkt_traumfenster(); $s = mxkt_schwelle(); $g = mxkt_gewissheit();
echo 'Fenster: ' . mxkt_uhr_text( $f['best'] ) . ' (' . $f['cnt'] . '/' . $f['n'] . ")\nSchwelle: k=" . $s['k'] . ' a=' . $s['a'] . ' ' . json_encode( $s['z'], JSON_UNESCAPED_UNICODE ) . "\nGewissheit: " . json_encode( $g ) . "\n";
$_POST = array( 'gew' => '8' ); try { call_user_func( $GLOBALS['HOOK']['admin_post_mxkt_gew'][0] ); } catch ( Exception $e ) { echo $GLOBALS['REDIR'] . ' gew=' . $GLOBALS['M']['mxkl_log'][ wp_date( 'Y-m-d' ) ]['_gew'] . "\n"; }
