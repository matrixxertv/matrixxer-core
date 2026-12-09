<?php
// Test für die zentrale Gerätezeit (seit 1.526.0): In den Bereichen des Plugins rechnet WordPress in der Zeitzone des Geräts.
//   php tests/geraetezeit-test.php
error_reporting( E_ALL ); date_default_timezone_set( 'UTC' ); define( 'ABSPATH', '/t/' ); define( 'HOUR_IN_SECONDS', 3600 );
$f = array(); $z = 0; function p( $ok, $t ) { global $f, $z; $z++; if ( ! $ok ) { $f[] = $t; } }
$GLOBALS['FI'] = array(); $GLOBALS['AK'] = array(); $GLOBALS['M'] = array(); $GLOBALS['UID'] = 1; $GLOBALS['CRON'] = false; $GLOBALS['OPT'] = array( 'timezone_string' => 'Europe/Berlin', 'gmt_offset' => 1 );
function add_filter( $h, $cb, $pr = 10, $n = 1 ) { $GLOBALS['FI'][ $h ][] = $cb; } function add_action( $h, $cb, $pr = 10, $n = 1 ) { $GLOBALS['AK'][ $h ][] = $cb; }
function get_option( $k, $d = false ) { foreach ( $GLOBALS['FI'][ 'pre_option_' . $k ] ?? array() as $cb ) { $v = $cb( false ); if ( false !== $v ) { return $v; } } return $GLOBALS['OPT'][ $k ] ?? $d; }
function wp_timezone_string() { return (string) get_option( 'timezone_string' ); } function wp_timezone() { return new DateTimeZone( wp_timezone_string() ); }
function wp_date( $fm, $t = null ) { return ( new DateTime( '@' . ( null === $t ? time() : (int) $t ) ) )->setTimezone( wp_timezone() )->format( $fm ); }
function current_time( $fm ) { return 'timestamp' === $fm ? time() + (int) round( (float) get_option( 'gmt_offset' ) * 3600 ) : wp_date( $fm ); }
function get_current_user_id() { return $GLOBALS['UID']; } function get_user_meta( $u, $k, $s = false ) { return $GLOBALS['M'][ $u ][ $k ] ?? ''; } function update_user_meta( $u, $k, $v ) { $GLOBALS['M'][ $u ][ $k ] = $v; return true; }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); } function wp_unslash( $s ) { return $s; } function wp_doing_cron() { return $GLOBALS['CRON']; } function wp_doing_ajax() { return ! empty( $GLOBALS['AJAX'] ); }
function is_admin() { return ! empty( $GLOBALS['ADMIN'] ); } function is_singular() { return true; } function get_post() { return (object) array( 'post_content' => $GLOBALS['INHALT'] ?? '' ); }
$src = (string) file_get_contents( dirname( __DIR__ ) . '/modules/39-community.php' );
foreach ( array( 'mxzt_ok', 'mxzt_alias' ) as $fn ) { preg_match( '/^function ' . $fn . '\(.*?^}|^function ' . $fn . '\([^\n]*\}$/ms', $src, $m ); p( ! empty( $m[0] ), $fn . ' nicht gefunden' ); eval( $m[0] ?? '' ); }
$a = strpos( $src, '// Gerätezeit zentral (seit 1.526.0)' ); $b = strpos( $src, 'function mxzt_tag(' ); p( false !== $a && $b > $a, 'Abschnitt Gerätezeit nicht gefunden' ); eval( substr( $src, $a, $b - $a ) );
$ts = gmmktime( 20, 30, 0, 11, 21, 2026 ); // 21.11. 20:30 UTC = 21:30 Berlin = 22.11. 03:30 Asien (UTC+7)
if ( isset( $argv[1] ) && 'kind' === $argv[1] ) { $f = array(); require $argv[2]; exit; }
// ohne Gerätezeit: Website-Zeit
p( '2026-11-21 21:30' === wp_date( 'Y-m-d H:i', $ts ), 'Ausgang: Website-Zeit Berlin' );
// unbekannte Zeitzone: nichts ändert sich
p( false === mxzt_geraet_an() && empty( $GLOBALS['mxzt_geraet'] ) && '2026-11-21 21:30' === wp_date( 'Y-m-d H:i', $ts ), 'ohne bekannte Zeitzone bleibt die Website-Zeit' );
// Aufbau der Auslöser
p( 1 === count( $GLOBALS['AK']['init'] ?? array() ) && 1 === count( $GLOBALS['AK']['wp'] ?? array() ) && 1 === count( $GLOBALS['FI']['pre_do_shortcode_tag'] ?? array() ), 'drei Auslöser: Aufrufe des Plugins, Seiten des Plugins, Bereich im Baukasten' );
p( in_array( 'mx_community', mxzt_geraet_codes(), true ) && in_array( 'mx_app', mxzt_geraet_codes(), true ), 'BaseCamp und App gehören dazu' );
echo ''; // ab hier je Fall ein frischer PHP-Lauf (die Zeitzone wird je Aufruf einmal bestimmt)
$fall = function ( $code ) use ( $src ) { $t = tempnam( sys_get_temp_dir(), 'gz' ); file_put_contents( $t, '<?php $GLOBALS["KIND"]=1; $argv=array(); ' . "\n" . $code ); $o = shell_exec( 'php ' . escapeshellarg( __FILE__ ) . ' kind ' . escapeshellarg( $t ) . ' 2>&1' ); unlink( $t ); return trim( (string) $o ); };
$kopf = '$ts = ' . $ts . ';';
p( in_array( $fall( $kopf . '$_COOKIE["mx_tz"]="Asia/Saigon"; $GLOBALS["ADMIN"]=1; $GLOBALS["AJAX"]=1; $_REQUEST["action"]="mxbn"; $GLOBALS["AK"]["init"][0](); echo wp_date("Y-m-d H:i",$ts)."|".get_option("gmt_offset")."|".$GLOBALS["M"][1]["mx_tz"]."|".wp_date("Y-m-d",$ts);' ), array( '2026-11-22 03:30|7|Asia/Ho_Chi_Minh|2026-11-22', '2026-11-22 03:30|7|Asia/Saigon|2026-11-22' ), true ), 'Aufruf des Plugins (admin-ajax mxbn): Zeit in Asien (UTC+7), auch die Tagesgrenze; alter Name Asia/Saigon wird verstanden und gemerkt: ' . $fall( $kopf . '$_COOKIE["mx_tz"]="Asia/Saigon"; $GLOBALS["ADMIN"]=1; $GLOBALS["AJAX"]=1; $_REQUEST["action"]="mxbn"; $GLOBALS["AK"]["init"][0](); echo wp_date("Y-m-d H:i",$ts)."|".get_option("gmt_offset")."|".$GLOBALS["M"][1]["mx_tz"]."|".wp_date("Y-m-d",$ts);' ) );
p( '2026-11-21 21:30' === $fall( $kopf . '$_COOKIE["mx_tz"]="Asia/Ho_Chi_Minh"; $GLOBALS["ADMIN"]=1; $GLOBALS["AJAX"]=1; $_REQUEST["action"]="heartbeat"; $GLOBALS["AK"]["init"][0](); echo wp_date("Y-m-d H:i",$ts);' ), 'fremder Aufruf (nicht mx…): Website-Zeit' );
p( '2026-11-21 21:30' === $fall( $kopf . '$_COOKIE["mx_tz"]="Asia/Ho_Chi_Minh"; $GLOBALS["ADMIN"]=1; $_REQUEST["action"]="mxbn"; $GLOBALS["AK"]["init"][0](); $GLOBALS["AK"]["wp"][0](); echo wp_date("Y-m-d H:i",$ts);' ), 'WordPress-Admin (kein Ajax, kein admin-post): Website-Zeit' );
p( '2026-11-22 03:30' === $fall( $kopf . '$_COOKIE["mx_tz"]="Asia/Ho_Chi_Minh"; $GLOBALS["ADMIN"]=1; $GLOBALS["pagenow"]="admin-post.php"; $_REQUEST["action"]="mxse_satz"; $GLOBALS["AK"]["init"][0](); echo wp_date("Y-m-d H:i",$ts);' ), 'Formular des Plugins (admin-post mxse_satz): Gerätezeit' );
p( '2026-11-22 03:30' === $fall( $kopf . '$GLOBALS["M"][1]["mx_tz"]="Asia/Ho_Chi_Minh"; $GLOBALS["INHALT"]="<p>[mx_community]</p>"; $GLOBALS["AK"]["wp"][0](); echo wp_date("Y-m-d H:i",$ts);' ), 'Seite mit BaseCamp, ohne Cookie: die gemerkte Zeitzone gilt' );
p( '2026-11-21 21:30' === $fall( $kopf . '$_COOKIE["mx_tz"]="Asia/Ho_Chi_Minh"; $GLOBALS["INHALT"]="<p>Blog [matrixxer_video]</p>"; $GLOBALS["AK"]["wp"][0](); echo wp_date("Y-m-d H:i",$ts);' ), 'andere Seite (Blog, Shop): Website-Zeit' );
p( '2026-11-22 03:30|x' === $fall( $kopf . '$_COOKIE["mx_tz"]="Asia/Ho_Chi_Minh"; $r=$GLOBALS["FI"]["pre_do_shortcode_tag"][0]("x","mx_app"); echo wp_date("Y-m-d H:i",$ts)."|".$r;' ), 'Bereich über Baukasten eingebunden: Gerätezeit, der Shortcode läuft normal weiter' );
p( '2026-11-21 21:30' === $fall( $kopf . '$_COOKIE["mx_tz"]="Asia/Ho_Chi_Minh"; $GLOBALS["CRON"]=true; mxzt_geraet_an(); echo wp_date("Y-m-d H:i",$ts);' ), 'Automatik (Cron): Website-Zeit' );
p( '2026-11-21 21:30' === $fall( $kopf . '$_COOKIE["mx_tz"]="Asia/Ho_Chi_Minh"; $GLOBALS["UID"]=0; mxzt_geraet_an(); echo wp_date("Y-m-d H:i",$ts);' ), 'nicht angemeldet: Website-Zeit' );
p( '2026-11-21 21:30' === $fall( $kopf . '$_COOKIE["mx_tz"]="Quatsch/<b>"; mxzt_geraet_an(); echo wp_date("Y-m-d H:i",$ts);' ), 'ungültige Zeitzone: Website-Zeit' );
p( '0|15:30' === $fall( $kopf . '$_COOKIE["mx_tz"]="America/New_York"; mxzt_geraet_an(); $a=new DateTime("@".$ts); $a->setTimezone(new DateTimeZone("America/New_York")); $b=new DateTime("@".$ts); $b->setTimezone(wp_timezone()); echo (($a->getOffset()-$b->getOffset())/60)."|".wp_date("H:i",$ts);' ), 'der alte Versatz (Gerät minus Website) ist dann 0, nichts wird doppelt umgerechnet (New York 15:30)' );
echo $f ? 'FEHLER (' . count( $f ) . " von $z):\n - " . implode( "\n - ", $f ) . "\n" : "ALLES OK (Gerätezeit, $z Prüfungen)\n";
