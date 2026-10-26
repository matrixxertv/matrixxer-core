<?php
/**
 * Matrixxer Core: Community-Statistik (nur Admin, nur Zahlen, keine Inhalte). Funktionen: mxcs_*
 * Community → Statistik
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', function () {
	if ( post_type_exists( 'mx_woche' ) ) { add_submenu_page( 'edit.php?post_type=mx_woche', 'Community-Statistik', 'Statistik', 'manage_options', 'mxcs', 'mxcs_seite' ); }
	else { add_management_page( 'Community-Statistik', 'Community-Statistik', 'manage_options', 'mxcs', 'mxcs_seite' ); }
}, 30 );

function mxcs_ids( $sql ) { global $wpdb; $wpdb->suppress_errors( true ); $r = $wpdb->get_col( $sql ); $wpdb->suppress_errors( false ); return array_map( 'intval', (array) $r ); }
function mxcs_rows( $sql ) { global $wpdb; $wpdb->suppress_errors( true ); $r = $wpdb->get_results( $sql ); $wpdb->suppress_errors( false ); return (array) $r; }

function mxcs_daten() {
	global $wpdb;
	$d = array();
	$u = count_users(); $d['konten'] = (int) $u['total_users'];
	// Wer hat die Community gestartet, wann, wie weit
	$start = array(); $wochen = array();
	foreach ( mxcs_rows( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key='mxco_stand'" ) as $r ) {
		$s = maybe_unserialize( $r->meta_value ); if ( ! is_array( $s ) || ! $s ) { continue; }
		$start[ (int) $r->user_id ] = (int) $s[0]; $wochen[ (int) $r->user_id ] = count( $s );
	}
	$d['gestartet'] = count( $start ); $d['start'] = $start; $d['wochen'] = $wochen;
	$t7 = gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS ); $t30 = gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS );
	$q = array(); // Bereich => Tabelle, Spalte, Zusatz
	if ( function_exists( 'mxco_t' ) ) {
		$q['Tagebuch und Beiträge'] = array( mxco_t( 'eintrag' ), 'datum', '' );
		$q['Antworten auf Beiträge'] = array( mxco_t( 'antwort' ), 'datum', '' );
	}
	if ( function_exists( 'mxtr_t' ) ) { $q['Traumprotokoll'] = array( mxtr_t( 'eintrag' ), 'datum', '' ); }
	if ( function_exists( 'mxtr_t' ) ) { $q['Traumjournal: Intentionen für die Nacht'] = array( mxtr_t( 'vorsatz' ), 'datum', '' ); }
	if ( function_exists( 'mxax_t' ) ) {
		$q['Austausch: Beiträge'] = array( mxax_t( 'post' ), 'datum', ' AND geloescht IS NULL' );
		$q['Austausch: Antworten'] = array( mxax_t( 'antw' ), 'datum', ' AND geloescht IS NULL' );
	}
	if ( function_exists( 'mxbd_t' ) ) { $q['Buddy-Nachrichten'] = array( mxbd_t(), 'erstellt', '' ); }
	if ( function_exists( 'mxz_t' ) ) {
		$q['Zähler (alle zusammen)'] = array( mxz_t(), 'zeit', '' );
		if ( function_exists( 'mxz_liste' ) ) { foreach ( mxz_liste() as $c ) { $q['Zähler: ' . $c['titel']] = array( mxz_t(), 'zeit', $wpdb->prepare( ' AND zaehler=%s', $c['slug'] ) ); } }
	}
	if ( function_exists( 'mxk_t' ) ) { $q['Kurse und Mediathek (Lektionen erledigt)'] = array( mxk_t( 'fortschritt' ), 'datum', '' ); }
	$aktiv7 = array(); $aktiv30 = array(); $bereiche = array();
	foreach ( $q as $name => $x ) {
		$a7 = mxcs_ids( "SELECT DISTINCT user_id FROM {$x[0]} WHERE {$x[1]} >= '$t7'{$x[2]}" );
		$a30 = mxcs_ids( "SELECT DISTINCT user_id FROM {$x[0]} WHERE {$x[1]} >= '$t30'{$x[2]}" );
		$n30 = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$x[0]} WHERE {$x[1]} >= '$t30'{$x[2]}" );
		$bereiche[ $name ] = array( count( $a7 ), count( $a30 ), $n30 );
		if ( 0 !== strpos( $name, 'Zähler: ' ) && 'Kurse und Mediathek (Lektionen erledigt)' !== $name ) { $aktiv7 = array_merge( $aktiv7, $a7 ); $aktiv30 = array_merge( $aktiv30, $a30 ); }
	}
	// Bereiche, die in den Benutzerdaten liegen: nach Datum (Logbuch, Nachtlabor, Heute für dich) oder mit Zeitstempel (Beobachter)
	$s7 = gmdate( 'Y-m-d', time() - 7 * DAY_IN_SECONDS ); $s30 = gmdate( 'Y-m-d', time() - 30 * DAY_IN_SECONDS ); $ts7 = time() - 7 * DAY_IN_SECONDS; $ts30 = time() - 30 * DAY_IN_SECONDS;
	$um = array( 'mxtb_e' => array( 'Logbuch (Tage mit Einträgen)', 'tag' ), 'mxnl_tag' => array( 'Nachtlabor (Tage mit Häkchen)', 'tag' ), 'mxtg_d' => array( 'Heute für dich (Tage)', 'tag' ),
		'mxbo_e' => array( 'Beobachter: Zähler und Einträge', 'ts' ), 'mxbo_gs' => array( 'Beobachter: Glaubenssätze', 'ts' ), 'mxbo_n' => array( 'Beobachter: eigene Beobachtungen', 'ts' ), 'mxbo_v' => array( 'Beobachter: Versöhnung und Führung', 'ts' ) );
	foreach ( $um as $key => $info ) {
		$u7 = array(); $u30 = array(); $n30 = 0; $alle = 0;
		foreach ( mxcs_rows( $wpdb->prepare( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key=%s", $key ) ) as $r ) {
			$v = maybe_unserialize( $r->meta_value ); if ( ! is_array( $v ) || ! $v ) { continue; } $alle++; $uid = (int) $r->user_id;
			foreach ( $v as $k => $x ) {
				$ok7 = false; $ok30 = false;
				if ( 'tag' === $info[1] ) { $dk = (string) $k; $ok7 = $dk >= $s7; $ok30 = $dk >= $s30; }
				else { $t = (int) ( is_array( $x ) ? ( $x['ts'] ?? 0 ) : 0 ); $ok7 = $t >= $ts7; $ok30 = $t >= $ts30; }
				if ( $ok7 ) { $u7[ $uid ] = 1; } if ( $ok30 ) { $u30[ $uid ] = 1; $n30++; }
			}
		}
		if ( $alle ) { $bereiche[ $info[0] ] = array( count( $u7 ), count( $u30 ), $n30 ); $aktiv7 = array_merge( $aktiv7, array_keys( $u7 ) ); $aktiv30 = array_merge( $aktiv30, array_keys( $u30 ) ); }
		else { $bereiche[ $info[0] ] = array( 0, 0, 0 ); }
	}
	// KI-Analyse: wer sie erstellt hat und wer welche Datenquelle freigegeben hat (nur Zahlen, nicht in "aktiv" eingerechnet)
	$ka = array( 'erst' => array( 'KI-Analyse: erstellt', array(), array(), 0 ) );
	$reg = function ( $k, $uid, $t ) use ( &$ka, $ts7, $ts30 ) { if ( ! isset( $ka[ $k ] ) ) { return; } if ( $t >= $ts30 ) { $ka[ $k ][2][ $uid ] = 1; } if ( $t >= $ts7 ) { $ka[ $k ][1][ $uid ] = 1; } };
	foreach ( mxcs_rows( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key='mxan_t'" ) as $r ) { $v = maybe_unserialize( $r->meta_value ); if ( is_array( $v ) && ! empty( $v['text'] ) ) { $ka['erst'][3]++; $reg( 'erst', (int) $r->user_id, (int) ( $v['ts'] ?? 0 ) ); } }
	// Geführte Meditationen: wer welche mindestens eine Minute gehört hat
	if ( function_exists( 'mxz_gefuehrt_liste' ) ) {
		foreach ( mxz_gefuehrt_liste() as $gk => $gx ) { $ka[ 'g_' . $gk ] = array( 'Geführte Meditation: ' . $gx['titel'], array(), array(), 0 ); }
		foreach ( mxcs_rows( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key='mxg_nutz'" ) as $r ) {
			$v = maybe_unserialize( $r->meta_value ); if ( ! is_array( $v ) ) { continue; }
			foreach ( $v as $gk => $zs ) { foreach ( (array) $zs as $t ) { $reg( 'g_' . $gk, (int) $r->user_id, (int) $t ); if ( isset( $ka[ 'g_' . $gk ] ) && (int) $t >= $ts30 ) { $ka[ 'g_' . $gk ][3]++; } } }
		}
	}
	// Heute für dich: wer hat Bereiche abgewählt, wer hat zusätzliche (Aspekte, Realität) angehakt
	foreach ( mxcs_rows( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key='mxht_sel'" ) as $r ) {
		$v = maybe_unserialize( $r->meta_value ); if ( ! is_array( $v ) || empty( $v['s'] ) ) { continue; } $t = (int) ( $v['ts'] ?? 0 ); $uid = (int) $r->user_id;
		foreach ( (array) $v['s'] as $sid => $an ) {
			$gp = (string) ( $v['g'][ $sid ] ?? '' ); $std = ! empty( $v['d'][ $sid ] ); if ( '' === $gp || (int) $an === (int) $std ) { continue; }
			$k = 'h_' . ( $std ? 'aus_' : 'an_' ) . $gp; if ( ! isset( $ka[ $k ] ) ) { $ka[ $k ] = array( 'Heute für dich: ' . $gp . ( $std ? ' abgewählt' : ' zusätzlich angehakt' ), array(), array(), 0 ); }
			$ka[ $k ][3]++; $reg( $k, $uid, $t );
		}
	}
	foreach ( $ka as $x ) { $bereiche[ $x[0] ] = array( count( $x[1] ), count( $x[2] ), $x[3] ); }
	// Nur wer in der Community aktiv war (nicht nur Kurs-Fortschritt)
	$d['aktiv7'] = count( array_unique( $aktiv7 ) ); $d['aktiv30'] = count( array_unique( $aktiv30 ) ); $d['bereiche'] = $bereiche;
	$d['buddy'] = (int) floor( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key='mxbd_partner' AND meta_value<>'' AND meta_value<>'0'" ) / 2 );
	return $d;
}

function mxcs_seite() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$d = get_transient( 'mxcs_cache2' );
	if ( ! empty( $_GET['neu'] ) || ! is_array( $d ) ) { $d = mxcs_daten(); set_transient( 'mxcs_cache2', $d, 10 * MINUTE_IN_SECONDS ); }
	$p = function ( $a, $b ) { return $b ? round( 100 * $a / $b ) . ' %' : '–'; };
	echo '<div class="wrap"><h1>Community-Statistik</h1><p>Nur Zahlen. Inhalte von Tagebuch und Traumprotokoll werden hier nie angezeigt. Die Werte werden 10 Minuten zwischengespeichert. <a href="' . esc_url( add_query_arg( 'neu', 1 ) ) . '">Jetzt neu berechnen</a></p>';
	echo '<style>.mxcs-k{display:flex;flex-wrap:wrap;gap:12px;margin:14px 0}.mxcs-k div{background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:14px 18px;min-width:170px}.mxcs-k b{display:block;font-size:28px;color:#2a1f5c}.mxcs-k span{color:#50575e;font-size:13px}.mxcs-bar{background:#ece8fa;border-radius:6px;height:10px;width:220px;display:inline-block;vertical-align:middle}.mxcs-bar i{display:block;height:100%;background:#7c4dff;border-radius:6px}</style>';
	echo '<div class="mxcs-k">';
	$kart = array( array( $d['konten'], 'Konten insgesamt' ), array( $d['gestartet'], 'haben die Community gestartet (' . $p( $d['gestartet'], $d['konten'] ) . ' aller Konten)' ), array( $d['aktiv30'], 'waren in den letzten 30 Tagen aktiv (' . $p( $d['aktiv30'], $d['gestartet'] ) . ' der Gestarteten)' ), array( $d['aktiv7'], 'waren in den letzten 7 Tagen aktiv (' . $p( $d['aktiv7'], $d['gestartet'] ) . ' der Gestarteten)' ), array( $d['buddy'], 'Buddy-Paare' ) );
	foreach ( $kart as $k ) { echo '<div><b>' . number_format_i18n( $k[0] ) . '</b><span>' . esc_html( $k[1] ) . '</span></div>'; }
	echo '</div><p class="description">Aktiv heißt: irgendein Bereich der Community genutzt (Tagebuch, Beitrag, Austausch, Traumjournal, Logbuch, Nachtlabor, Beobachter, Buddy, Zähler und mehr). Kurs-Fortschritt zählt nicht dazu.</p>';

	$nb = count( $d['bereiche'] ); $nk = 0; foreach ( $d['bereiche'] as $n => $x ) { if ( 0 === strpos( $n, 'KI-Analyse' ) || 0 === strpos( $n, 'Geführte Meditation' ) || 0 === strpos( $n, 'Heute für dich' ) ) { $nk++; } }
	echo '<h2>Was wird genutzt (letzte 30 Tage)</h2><p><b>' . (int) $nb . ' Bereiche in der Liste</b> (davon ' . (int) ( $nb - $nk ) . ' Community-Bereiche und ' . (int) $nk . ' Zeilen zu KI-Analyse, geführten Meditationen und Heute für dich). Zähle unten nach: Die letzte Zeile muss die Nummer ' . (int) $nb . ' haben.</p><table class="widefat striped" style="max-width:820px"><thead><tr><th>Nr.</th><th>Bereich</th><th>Personen letzte 7 Tage</th><th>Personen letzte 30 Tage</th><th>Einträge letzte 30 Tage</th></tr></thead><tbody>';
	$i = 0; foreach ( $d['bereiche'] as $n => $x ) { $i++; echo '<tr><td>' . $i . '.</td><td>' . esc_html( $n ) . '</td><td>' . (int) $x[0] . '</td><td>' . (int) $x[1] . '</td><td>' . (int) $x[2] . '</td></tr>'; }
	echo '</tbody></table>';

	// Neue Starter pro Woche (letzte 8 Wochen)
	$wk = array(); for ( $i = 7; $i >= 0; $i-- ) { $von = strtotime( 'monday this week', time() - $i * WEEK_IN_SECONDS ); $wk[ $von ] = 0; }
	$keys = array_keys( $wk );
	foreach ( $d['start'] as $ts ) { foreach ( array_reverse( $keys ) as $kv ) { if ( $ts >= $kv ) { $wk[ $kv ]++; break; } } }
	echo '<h2 style="margin-top:26px">Neue Teilnehmer pro Woche</h2><table class="widefat striped" style="max-width:420px"><thead><tr><th>Woche ab</th><th>Neu gestartet</th></tr></thead><tbody>';
	foreach ( $wk as $ts => $n ) { echo '<tr><td>' . esc_html( date_i18n( 'j.n.Y', $ts ) ) . '</td><td>' . (int) $n . '</td></tr>'; }
	echo '</tbody></table>';

	// Wie weit sind die Teilnehmer
	$v = array(); foreach ( $d['wochen'] as $n ) { $v[ $n ] = ( $v[ $n ] ?? 0 ) + 1; } ksort( $v ); $max = $v ? max( $v ) : 1;
	echo '<h2 style="margin-top:26px">Bei welcher Woche stehen die Teilnehmer gerade?</h2><table class="widefat striped" style="max-width:520px"><thead><tr><th>Woche</th><th>Personen</th><th></th></tr></thead><tbody>';
	foreach ( $v as $w => $n ) { echo '<tr><td>Woche ' . (int) $w . '</td><td>' . (int) $n . '</td><td><span class="mxcs-bar"><i style="width:' . round( 100 * $n / $max ) . '%"></i></span></td></tr>'; }
	echo '</tbody></table><p class="description">Die Woche schaltet sich auch ohne Aktivität weiter. Sie zeigt also, wie lange jemand dabei ist, nicht wie fleißig.</p></div>';
}
