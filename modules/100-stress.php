<?php
/**
 * Ruhepol (frueher Stress-Training; Reiter "Ruhepol" in Relax). Prefix mxst_
 * Ablauf: Start mit Ziel, Check Frage für Frage, persönlicher 4-Wochen-Plan aus einer Übungs-Bibliothek (data/stress-bibliothek.php),
 * Tagesansicht mit drei Blöcken (Morgens, Tagsüber, Abends), Stress-Notbremse, Anbindung an den Atem-Wochenplan (mxat_plan) und "Heute für dich".
 * Der Plan wird von einer festen Regel aus der Bibliothek gewählt. Die KI schreibt nur das persönliche Ziel (mit festem Ersatztext).
 * Zuerst nur für die Administratorin sichtbar.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once dirname( __DIR__ ) . '/data/stress-bibliothek.php';
require_once dirname( __DIR__ ) . '/data/stress-bereiche.php';
require_once dirname( __DIR__ ) . '/data/stress-nerven.php';
require_once dirname( __DIR__ ) . '/data/stress-koerper.php';
require_once dirname( __DIR__ ) . '/data/stress-mini.php';
require_once dirname( __DIR__ ) . '/data/stress-lebensmini.php';
require_once dirname( __DIR__ ) . '/data/stress-meditation.php';

// Ruhepol: Vorschau (Check, Ergebnis, Woche 1, Notbremse) sieht jedes angemeldete Mitglied
function mxst_sichtbar() {
	return is_user_logged_in();
}
// Voller Zugang (Plan, Tagesansicht, Werkzeugkasten, Verlauf): Admin-Person und alle mit Mentor-Portal-Zugang (Kauf)
function mxst_voll() {
	return is_user_logged_in() && ( function_exists( 'mxp_hat_zugang' ) ? mxp_hat_zugang( 'stress' ) : current_user_can( 'manage_options' ) );
}
// Wohin der Kaufen-Button führt (später anpassbar: Option mxst_kauf_url oder Filter)
function mxst_kauf_url() {
	$u = (string) get_option( 'mxst_kauf_url', '' );
	if ( '' === $u ) {
		$u = 'https://www.digistore24.com/product/575545';
	}
	if ( '' === $u && function_exists( 'mxp_produkt_woo' ) && 'publish' === get_post_status( mxp_produkt_woo() ) ) {
		$u = (string) get_permalink( mxp_produkt_woo() );
	}
	if ( '' === $u ) {
		$u = home_url( '/produkt/matrixxer-portal-spirituelle-entwicklung/' );
	}

	return (string) apply_filters( 'mxst_kauf_url', $u );
}
// Entfernte Powermoves (nicht fordernd genug) werden in bestehenden Plänen durch passende neue ersetzt
function mxst_pm_ersatz() {
	return array( 'pm_sitz_schulter' => 'pm_sitz_knie', 'pm_sitz_dreh' => 'pm_sitz_pump', 'pm_sitz_arme' => 'pm_sitz_kreuz', 'pm_oeffnen' => 'pm_klatsch', 'pm_ruecken' => 'pm_stepjack', 'pm_zehen' => 'pm_stepjack', 'pm_armkreis' => 'pm_kreuz_jack', 'pm_schuetteln' => 'pm_marsch', 'pm_planke' => 'pm_tempohocke' );
}

// Entfernte normale Übungen: alte Kennung => neue Kennung (bestehende Pläne bleiben heil)
function mxst_id_ersatz() {
	return array( 'arzt_liste' => 'koerper_check' );
}

function mxst_pm_tausch( $v ) {
	if ( is_array( $v ) ) {
		foreach ( $v as $k => $x ) {
			$v[ $k ] = mxst_pm_tausch( $x );
		}

		return $v;
	}
	if ( is_string( $v ) && 0 === strpos( $v, 'pm:' ) ) {
		$e = mxst_pm_ersatz();
		$m = substr( $v, 3 );
		if ( isset( $e[ $m ] ) ) {
			return 'pm:' . $e[ $m ];
		}
	} elseif ( is_string( $v ) ) {
		$e = mxst_id_ersatz();
		if ( isset( $e[ $v ] ) ) {
			return $e[ $v ];
		}
	}

	return $v;
}

// Datenstand: sv 3 = bis Version 1.254, sv 4 = mit Plan-Anpassung und Nein-Liste. Neue Stände werden hier ergänzt, ohne dass jemand von vorn beginnen muss.
define( 'MXST_SV', 4 );
function mxst_migrieren( $d ) {
	if ( ! $d ) {
		return $d;
	}
	$sv = (int) ( $d['sv'] ?? 3 );
	if ( $sv < 4 ) {
		$d['nein'] = (array) ( $d['nein'] ?? array() );
		$d['ad'] = (array) ( $d['ad'] ?? array() );
		$d['adapt_w'] = (int) ( $d['adapt_w'] ?? max( 1, mxst_woche_nr( $d ) ) );
		$d['sv'] = 4;
	}

	return $d;
}

function mxst_daten( $uid ) {
	$d = get_user_meta( $uid, 'mxst', true );
	if ( ! is_array( $d ) ) {
		return array();
	}
	if ( ! empty( $d['plan']['t'] ) ) {
		$d['plan']['t'] = mxst_pm_tausch( $d['plan']['t'] );
	}

	return mxst_migrieren( $d );
}

// Ein neuer Check darf nichts löschen: Der bisherige Durchgang wird abgelegt (Start, Ende, Ziel, Ruhepol-Wert, Wochen-Checks) …
function mxst_frueher_mit( $alt ) {
	$fr = array_values( (array) ( $alt['frueher'] ?? array() ) );
	if ( ! empty( $alt['plan'] ) ) {
		$fr[] = array( 'start' => (int) ( $alt['start'] ?? 0 ), 'start_d' => (string) ( $alt['start_d'] ?? '' ), 'bis' => mxst_heute(), 'ziel' => (string) ( $alt['plan']['ziel'] ?? '' ), 'wert' => isset( $alt['wert'] ) ? (int) $alt['wert'] : null, 'wk' => (array) ( $alt['wk'] ?? array() ) );
	}

	return array_slice( $fr, -36 );
}

// … und alles, was du gemacht hast, bleibt stehen: erledigte Übungen, Powermoves, freie Übungen und Stress-Momente (für Serien und „Übungen gemacht“)
function mxst_behalten( $d, $alt ) {
	foreach ( array( 'done', 'pm', 'frei', 'mom' ) as $k ) {
		if ( ! empty( $alt[ $k ] ) && is_array( $alt[ $k ] ) ) {
			$d[ $k ] = $alt[ $k ];
		}
	}

	return $d;
}

// Frühere Durchgänge für den Reiter Fortschritt: Zeitraum, Ruhepol-Wert und Gesamt-Stress vom Start bis zum letzten Wochen-Check
function mxst_frueher_html( $d ) {
	$fr = array_reverse( (array) ( $d['frueher'] ?? array() ) );
	$z = '';
	foreach ( $fr as $x ) {
		if ( ! is_array( $x ) ) {
			continue;
		}
		$von = ! empty( $x['start_d'] ) ? strtotime( $x['start_d'] . ' 12:00:00' ) : (int) ( $x['start'] ?? 0 );
		if ( ! $von ) {
			continue;
		}
		$zeit = wp_date( 'j.n.Y', $von ) . ( ! empty( $x['bis'] ) ? ' bis ' . wp_date( 'j.n.Y', strtotime( $x['bis'] . ' 12:00:00' ) ) : '' );
		$wk = (array) ( $x['wk'] ?? array() );
		ksort( $wk );
		$t = array();
		if ( isset( $x['wert'] ) && null !== $x['wert'] ) {
			$t[] = 'Ruhepol-Wert ' . (int) $x['wert'];
		}
		if ( $wk ) {
			$a = mxst_pss_wert( reset( $wk )['p'] ?? array() );
			$e = mxst_pss_wert( end( $wk )['p'] ?? array() );
			$t[] = 'Gesamt-Stress ' . (int) $a . ( count( $wk ) > 1 ? ' → ' . (int) $e : '' ) . ' (von 20)';
		}
		$z .= '<li style="margin:0;padding:8px 0;border-top:1px solid rgba(20,17,43,.1)"><b>' . esc_html( $zeit ) . '</b><br><span class="mxst-m2">' . esc_html( implode( ' · ', $t ) ) . '</span></li>';
	}

	return '' === $z ? '' : '<div class="mxst-card mxst-fo"><h3>Frühere Durchgänge</h3><ul style="list-style:none;margin:0;padding:0">' . $z . '</ul></div>';
}

function mxst_speichern( $uid, $d ) {
	$d['sv'] = MXST_SV;
	update_user_meta( $uid, 'mxst', $d );
}

// Sperre: verhindert, dass zwei gleichzeitige Antipp-Anfragen sich gegenseitig Einträge überschreiben
function mxst_sperre( $uid ) {
	$k = 'mxst_lock_' . (int) $uid;
	for ( $i = 0; $i < 40; $i++ ) {
		if ( add_option( $k, time(), '', 'no' ) ) {
			return $k;
		}
		$t = (int) get_option( $k );
		if ( $t && time() - $t > 10 ) {
			delete_option( $k );
			continue;
		}
		usleep( 100000 );
	}

	return '';
}

function mxst_entsperren( $k ) {
	if ( $k ) {
		delete_option( $k );
	}
}

function mxst_kurz( $t, $n ) {
	$t = trim( wp_strip_all_tags( (string) $t ) );

	return function_exists( 'mb_substr' ) ? mb_substr( $t, 0, $n ) : substr( $t, 0, $n );
}

function mxst_heute() {
	return wp_date( 'Y-m-d' );
}

function mxst_plan_ok( $d ) {
	return ! empty( $d['plan']['t'] ) && (int) ( $d['plan']['v'] ?? 0 ) >= 3 && ! empty( $d['start_d'] );
}

function mxst_atem_url( $ue = '' ) {
	return mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'atem' ) + ( '' !== $ue ? array( 'ue' => $ue ) : array() ) );
}

function mxst_url() {
	return mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'stress' ) );
}

// Plan-Woche (1 = erste Woche) und Wochentag (1 = Montag) für ein Datum (Y-m-d), unabhängig von der Zeitzone
function mxst_woche_nr( $d, $datum = null ) {
	if ( empty( $d['start_d'] ) ) {
		return 0;
	}
	$datum = $datum ?: mxst_heute();

	return 1 + (int) floor( ( strtotime( $datum . ' 12:00:00 UTC' ) - strtotime( $d['start_d'] . ' 12:00:00 UTC' ) ) / WEEK_IN_SECONDS );
}

function mxst_dow( $datum ) {
	return (int) gmdate( 'N', strtotime( $datum . ' 12:00:00 UTC' ) );
}

// ---------------------------------------------------------------------------
// Profil und Planregel
// ---------------------------------------------------------------------------
function mxst_tags( $f ) {
	$t = array();
	$B = mxsb_bereiche();
	foreach ( (array) ( $f['bereiche'] ?? array() ) as $b ) {
		foreach ( (array) ( $f[ 'fo_' . $b ] ?? array() ) as $k ) {
			foreach ( (array) ( $B[ $b ][4][ $k ][1] ?? array() ) as $x ) {
				$t[ $x ] = 1;
			}
		}
	}
	foreach ( array( 'q1', 'q3', 'q4', 'gedanken' ) as $k ) {
		foreach ( (array) ( $f[ $k ] ?? array() ) as $v ) {
			$t[ $v ] = 1;
		}
	}
	foreach ( mxsb_koerper_fragen() as $k => $q ) {
		foreach ( (array) ( $f[ $k ] ?? array() ) as $v ) {
			foreach ( (array) ( $q[5][ $v ] ?? array() ) as $x ) {
				$t[ $x ] = 1;
			}
		}
	}
	$z = ( (array) ( $f['ziel'] ?? array() ) )[0] ?? '';
	$zm = array( 'schlaf' => 'schlaf', 'gruebeln' => 'gruebeln', 'energie' => 'erschoepft', 'konflikt' => 'konflikt', 'selbst' => 'anspruch', 'nerven' => 'alarm' );
	if ( isset( $zm[ $z ] ) ) {
		$t[ $zm[ $z ] ] = 1;
	}

	return $t;
}

// Alle Fragen des Checks in ihrer Reihenfolge: die Körper-Fragen stehen nach den Gedanken. Index 3 = Hinweiszeile.
function mxst_fragen_alle() {
	$o = array();
	$hw = mxsb_hinweise();
	foreach ( mxsb_fragen() as $k => $q ) {
		$q[3] = $hw[ $k ] ?? '';
		$o[ $k ] = $q;
		if ( 'gedanken' === $k ) {
			foreach ( mxsb_koerper_fragen() as $kk => $kq ) {
				$o[ $kk ] = $kq;
			}
		}
	}

	return $o;
}

// Ruhepol-Wert (0 bis 100, hoch = ruhig) aus den Körper-Fragen und den 5 Fragen zur letzten Woche. Ohne Körper-Antworten: kein Wert.
function mxst_wert( $f, $pp ) {
	$mx = mxsb_koerper_max();
	$ist = 0;
	$soll = 0;
	foreach ( mxsb_koerper_fragen() as $k => $q ) {
		$a = (array) ( $f[ $k ] ?? array() );
		if ( ! $a ) {
			continue;
		}
		$pk = 0;
		foreach ( $a as $v ) {
			$pk += (int) ( $q[4][ $v ] ?? 0 );
		}
		$ist += min( $mx[ $k ] ?? 3, $pk );
		$soll += $mx[ $k ] ?? 3;
	}
	if ( ! $soll ) {
		return null;
	}
	$stress = 0.5 * $ist / $soll + 0.5 * mxst_pss_wert( $pp ) / 20;

	return (int) max( 5, min( 98, round( 100 * ( 1 - $stress ) ) ) );
}

// Tage in Folge mit mindestens einer Übung (Plan, Powermove oder Werkzeugkasten). Ein noch leerer heutiger Tag bricht die Serie nicht.
function mxst_streak( $d ) {
	$hat = function ( $t ) use ( $d ) {
		return ! empty( $d['done'][ $t ] ) || (int) ( $d['pm'][ $t ] ?? 0 ) > 0 || ! empty( $d['frei'][ $t ] );
	};
	$ts = strtotime( mxst_heute() . ' 12:00:00 UTC' );
	if ( ! $hat( gmdate( 'Y-m-d', $ts ) ) ) {
		$ts -= DAY_IN_SECONDS;
	}
	$n = 0;
	while ( $n < 400 && $hat( gmdate( 'Y-m-d', $ts ) ) ) {
		$n++;
		$ts -= DAY_IN_SECONDS;
	}

	return $n;
}

// Längste Serie und gemachte Übungen nach Art (für den Reiter Fortschritt)
function mxst_statistik( $d ) {
	$tage = array();
	$n = array( 'm' => 0, 'a' => 0, 'b' => 0 );
	$bib = mxsb_bib();
	foreach ( (array) ( $d['done'] ?? array() ) as $t => $l ) {
		foreach ( array_keys( (array) $l ) as $k ) {
			$tage[ $t ] = 1;
			$id = (string) substr( (string) $k, 2 );
			if ( 0 === strpos( $id, 'atem:' ) ) {
				$n['a']++;
			} elseif ( isset( $bib[ $id ] ) ) {
				$n[ mxst_art( $bib[ $id ] ) ]++;
			} else {
				$n['m']++;
			}
		}
	}
	foreach ( (array) ( $d['pm'] ?? array() ) as $t => $c ) {
		if ( (int) $c > 0 ) {
			$tage[ $t ] = 1;
			$n['b'] += (int) $c;
		}
	}
	foreach ( (array) ( $d['frei'] ?? array() ) as $t => $l ) {
		foreach ( (array) $l as $id ) {
			$tage[ $t ] = 1;
			$n[ isset( $bib[ $id ] ) ? mxst_art( $bib[ $id ] ) : 'm' ]++;
		}
	}
	ksort( $tage );
	$best = 0;
	$lauf = 0;
	$vor = 0;
	foreach ( array_keys( $tage ) as $t ) {
		$ts = strtotime( $t . ' 12:00:00 UTC' );
		$lauf = ( $vor && $ts - $vor === DAY_IN_SECONDS ) ? $lauf + 1 : 1;
		$best = max( $best, $lauf );
		$vor = $ts;
	}

	return array( 'best' => max( $best, mxst_streak( $d ) ), 'n' => $n );
}

function mxst_fort_html( $d ) {
	$st = mxst_statistik( $d );
	$sk = mxst_streak( $d );
	$tg = function ( $n ) { return (int) $n . ( 1 === (int) $n ? ' Tag' : ' Tage' ); };
	$h = '<div class="mxst-card mxst-fo"><h3>Ruhepol-Wert</h3>';
	if ( isset( $d['wert'] ) ) {
		$w = (int) $d['wert'];
		$t = $w >= 70 ? array( 'In der Ruhe', '#1a7a3d' ) : ( $w >= 40 ? array( 'Öfter unter Strom', '#b8891c' ) : array( 'Im Daueralarm', '#c2255c' ) );
		$h .= '<div class="mxst-wr gr" style="--p:' . $w . ';--c:' . $t[1] . '"><b>' . $w . '</b><small>von 100</small></div><p class="mxst-fs"><b>' . esc_html( $t[0] ) . '</b></p><p class="mxst-m2" style="text-align:center;margin:2px 0 12px">Ermittelt am ' . esc_html( wp_date( 'j.n.Y', strtotime( ( $d['start_d'] ?? mxst_heute() ) . ' 12:00:00' ) ) ) . '. Mit regelmäßigem Üben steigt dein Wert.</p>';
	} else {
		$h .= '<p class="mxst-m2" style="margin:0 0 12px">Dein Plan stammt aus dem alten Check. Mach den Check neu, dann siehst du hier deinen Wert.</p>';
	}
	$h .= '<button type="button" class="mxst-btn zw" data-a="neu">Check wiederholen</button></div>';
	$h .= '<div class="mxst-card mxst-fo"><h3>Serien</h3><div class="mxst-f2"><div><b>' . $tg( $sk ) . '</b><small>Aktuelle Serie 🔥</small></div><div><b>' . $tg( $st['best'] ) . '</b><small>Längste Serie 📅</small></div></div></div>';
	$h .= '<div class="mxst-card mxst-fo"><h3>Übungen gemacht (' . array_sum( $st['n'] ) . ')</h3><div class="mxst-f3"><div><b>🧘 ' . (int) $st['n']['m'] . '</b><small>Meditation</small></div><div><b>🌬 ' . (int) $st['n']['a'] . '</b><small>Atmen</small></div><div><b>🤸 ' . (int) $st['n']['b'] . '</b><small>Bewegen</small></div></div></div>';
	$h .= mxst_frueher_html( $d );

	return $h;
}

function mxst_reset_html() {
	$x = mxsb_bib()['n_ausatmen'] ?? null;
	if ( ! $x ) {
		return '';
	}
	$h = '<div class="mxst-card mxst-fr"><h3>🌀 Lust auf deinen ersten Reset?</h3><p>Spür in unter 2 Minuten, wie dein Nervensystem herunterfährt. Gähnen, Seufzen oder feuchte Augen zeigen, dass es wirkt.</p><button type="button" class="mxst-btn" data-a="fr">Jetzt ausprobieren</button><div hidden><b>' . esc_html( $x[1] . ' · ' . $x[2] ) . '</b><ol>';
	foreach ( (array) $x[7] as $st ) {
		$h .= '<li>' . esc_html( $st ) . '</li>';
	}

	return $h . '</ol></div></div>';
}

function mxst_wert_html( $d ) {
	if ( ! isset( $d['wert'] ) ) {
		return '';
	}
	$w = (int) $d['wert'];
	$t = $w >= 70 ? array( 'Dein System findet gut in die Ruhe.', '#1a7a3d' ) : ( $w >= 40 ? array( 'Dein System steht öfter unter Strom.', '#b8891c' ) : array( 'Dein System läuft gerade im Daueralarm.', '#c2255c' ) );

	return '<div class="mxst-card mxst-wert"><div class="mxst-wr" style="--p:' . $w . ';--c:' . $t[1] . '"><b>' . $w . '</b><small>von 100</small></div><div><h3>Dein Ruhepol-Wert</h3><p style="margin:0"><b>' . esc_html( $t[0] ) . '</b></p><p class="mxst-m2" style="margin:4px 0 0">Je höher, desto ruhiger. Dein Plan setzt genau hier an.</p></div></div>' . mxst_reset_html();
}

function mxst_profil( $f, $ad = array() ) {
	$tags = mxst_tags( $f );
	$pref = array_flip( (array) ( $f['q7'] ?? array() ) );
	$minuten = (int) ( ( (array) ( $f['q6'] ?? array() ) )[0] ?? 10 );
	$tier = 10 >= $minuten ? 1 : ( 20 >= $minuten ? 2 : 3 ); // 5 Minuten gibt es nicht mehr: wie 10
	$w = array( 'k' => 1.0, 'm' => 1.0, 'e' => 1.0, 's' => 1.0, 'r' => 1.0, 'n' => 1.4, 'h' => 0.4 );
	$map = array( 'herz' => 'k', 'atem' => 'k', 'verspannt' => 'k', 'magen' => 'k', 'kopf' => 'k', 'erschoepft' => 'r', 'schlaf' => 'r', 'reiz' => 'r', 'reizbar' => 'e', 'wut' => 'e', 'traurig' => 'e', 'rueckzug' => 'e', 'funktion' => 'e', 'unruhe' => 'm', 'blockiert' => 'm', 'gruebeln' => 'm', 'sorgen' => 'm', 'anspruch' => 's', 'zeitdruck' => 'm', 'viel' => 'm', 'konflikt' => 'e', 'erwartung' => 's', 's_kritik' => 's', 's_vergleich' => 's', 'ablenkung' => 'r', 'antreiben' => 'r' );
	foreach ( $tags as $t => $_ ) {
		if ( isset( $map[ $t ] ) ) {
			$w[ $map[ $t ] ] += 0.7;
		}
	}
	foreach ( array( 'alarm', 'unruhe', 'herz', 'atem', 'schlaf', 'reiz', 'blockiert', 'rueckzug', 'funktion' ) as $t ) {
		if ( isset( $tags[ $t ] ) ) {
			$w['n'] += 0.6;
		}
	}
	if ( isset( $pref['bewegung'] ) || isset( $pref['powermoves'] ) ) {
		$w['k'] += 0.5;
	}
	if ( isset( $pref['alltag'] ) ) {
		$w['m'] += 0.4;
		$w['s'] += 0.3;
	}
	$z = ( (array) ( $f['ziel'] ?? array() ) )[0] ?? '';
	$zs = array( 'schlaf' => 'r', 'gruebeln' => 'm', 'energie' => 'k', 'konflikt' => 'e', 'selbst' => 's', 'nerven' => 'n' );
	if ( isset( $zs[ $z ] ) ) {
		$w[ $zs[ $z ] ] += 1.0;
	}
	$w['n'] += (float) ( $ad['n'] ?? 0 );
	$w['r'] += (float) ( $ad['r'] ?? 0 ); // Anpassung aus den letzten Wochen
	$B = mxsb_bereiche();
	$areas = array();
	foreach ( (array) ( $f['bereiche'] ?? array() ) as $b ) {
		if ( isset( $B[ $b ] ) && ! in_array( $b, $areas, true ) ) {
			$areas[] = $b;
		}
	}
	if ( ! empty( $ad['areas'] ) ) {
		$o = array();
		foreach ( (array) $ad['areas'] as $b ) {
			if ( in_array( $b, $areas, true ) && ! in_array( $b, $o, true ) ) {
				$o[] = $b;
			}
		}
		foreach ( $areas as $b ) {
			if ( ! in_array( $b, $o, true ) ) {
				$o[] = $b;
			}
		}
		$areas = $o;
	}
	$bwm = array( 'keine' => 0, 'sanft' => 1, 'normal' => 2, 'sportlich' => 3 );
	$bw = $bwm[ ( (array) ( $f['bew'] ?? array() ) )[0] ?? 'normal' ] ?? 2;
	$lim = array_values( array_diff( (array) ( $f['lim'] ?? array() ), array( 'keine' ) ) );
	if ( in_array( 'kreislauf', $lim, true ) ) {
		$bw = min( $bw, 2 );
	}
	$un = (array) ( $f['unt'] ?? array() );
	$unt = array_values( array_diff( $un, array( 'niemand' ) ) );
	$q2 = ( (array) ( $f['q2'] ?? array() ) )[0] ?? '';
	$pk = array( 'morgens' => 'm', 'tags' => 't', 'abends' => 'a', 'nachts' => 'a' );

	return array( 'tags' => $tags, 'pref' => $pref, 'tier' => $tier, 'w' => $w, 'areas' => array_slice( $areas, 0, 5 ), 'bw' => $bw, 'lim' => $lim, 'umfeld' => (string) ( ( (array) ( $f['q5'] ?? array() ) )[0] ?? 'gemischt' ), 'nachts' => in_array( 'nachts', (array) ( $f['q2'] ?? array() ), true ),
		'unt' => $unt, 'unt_frage' => ! empty( $un ), 'peak' => (string) ( $ad['peak'] ?? ( $pk[ $q2 ] ?? '' ) ), 'budget' => (float) max( 10, $minuten ), 'faktor' => max( 0.5, (float) ( $ad['faktor'] ?? 1.0 ) ), 'nein' => array_values( (array) ( $ad['nein'] ?? array() ) ), 'co2' => isset( $pref['co2'] ) );
}

// Profil mit dem gespeicherten Anpassungsstand einer Person (Faktor, Gewichte, Reihenfolge der Bereiche, abgelehnte Übungen)
function mxst_profil_d( $d ) {
	$ad = (array) ( $d['ad'] ?? array() );
	$ad['nein'] = array_keys( (array) ( $d['nein'] ?? array() ) );

	return mxst_profil( (array) ( $d['f'] ?? array() ), $ad );
}

function mxst_erlaubt( $id, $x, $p ) {
	$art = $x[8];
	$pf = $p['pref'];
	$zu = $x[10] ?? array();
	if ( in_array( $id, (array) ( $p['nein'] ?? array() ), true ) ) {
		return false;
	} // von der Person abgelehnt ("Andere")
	if ( (int) ( $zu['bw'] ?? 0 ) > $p['bw'] ) {
		return false;
	}
	foreach ( (array) ( $zu['ex'] ?? array() ) as $l ) {
		if ( in_array( $l, $p['lim'], true ) ) {
			return false;
		}
	}
	if ( in_array( 'kreislauf', $p['lim'], true ) && ( (int) ( $zu['bw'] ?? 0 ) >= 3 || in_array( $id, array( 'kalt', 'wasser', 'hiit', 'n_tauch', 'n_nackentuch' ), true ) ) ) {
		return false;
	}
	$mit = (string) ( $zu['mit'] ?? '' ); // Übungen, die einen zweiten Menschen brauchen, nur wenn jemand unterstützen kann
	if ( '' !== $mit && ! empty( $p['unt_frage'] ) ) {
		if ( 'partner' === $mit && ! in_array( 'partner', (array) $p['unt'], true ) ) {
			return false;
		}
		if ( 'jemand' === $mit && ! $p['unt'] ) {
			return false;
		}
	}
	if ( 'pm' === $art ) {
		return isset( $pf['powermoves'] ) || isset( $pf['bewegung'] );
	}
	if ( 'med' === $art ) {
		return isset( $pf['meditation'] );
	}
	if ( 'log' === $art ) {
		return isset( $pf['schreiben'] );
	}
	if ( 'satz' === $art || 'gm' === $art ) {
		return false;
	}
	if ( in_array( $id, array( 'gehen', 'muskeln', 'kalt', 'dehnen', 'yoga', 'hiit', 'kraft', 'koerper_bewegung', 'k_treppe' ), true ) && ! isset( $pf['bewegung'] ) && ! isset( $pf['alltag'] ) ) {
		return false;
	}

	return true;
}

function mxst_punkte( $id, $x, $p, $w, $blk, $benutzt ) {
	$s = $p['w'][ $x[0] ] ?? 1;
	foreach ( $x[5] as $t ) {
		if ( isset( $p['tags'][ $t ] ) ) {
			$s += 2;
		}
	}
	if ( $x[6] === $w ) {
		$s += 0.5;
	}
	if ( ( $x[10]['bw'] ?? -1 ) === $p['bw'] && 3 === $p['bw'] ) {
		$s += 0.8;
	}
	if ( 't' === $blk && 'buero' === $p['umfeld'] ) {
		$s += $x[9] ? 1.5 : -2;
	}
	if ( isset( $p['pref']['schreiben'] ) && in_array( $id, array( 'dump', 'dank', 'grueb', 'sorgen_sort' ), true ) ) {
		$s += 0.6;
	}
	$s -= 2.5 * (int) ( $benutzt[ $id ] ?? 0 );

	return $s;
}

// Wählt eine Übung: passend zu Tageszeit und Woche, höchstens $max Minuten, mit leichter Abwechslung pro Tag
function mxst_waehle( $p, $w, $d, $blk, $max, &$benutzt, $nicht = array(), $art = null ) {
	$best = '';
	$bs = -999;
	foreach ( mxsb_bib() as $id => $x ) {
		if ( in_array( $id, $nicht, true ) || ! empty( $x[10]['b'] ) || ! in_array( $blk, $x[4], true ) || $x[6] > $w || $x[3] > $max || ! mxst_erlaubt( $id, $x, $p ) ) {
			continue;
		}
		if ( null !== $art ? $x[8] !== $art : ( 'pm' === $x[8] || 'med' === $x[8] || 'log' === $x[8] ) ) {
			continue;
		}
		if ( null === $art && 'h' === $x[0] ) {
			continue;
		}
		$s = mxst_punkte( $id, $x, $p, $w, $blk, $benutzt ) + ( crc32( $id . '|' . $w . '|' . $d ) % 90 ) / 100;
		if ( $s > $bs ) {
			$bs = $s;
			$best = $id;
		}
	}
	if ( '' !== $best ) {
		$benutzt[ $best ] = (int) ( $benutzt[ $best ] ?? 0 ) + 1;
	}

	return $best;
}

function mxst_waehle_bereich( $p, $w, $d, $area, $max, &$benutzt, $nicht, &$alle ) {
	$best = '';
	$bs = -999;
	foreach ( mxsb_bib() as $id => $x ) {
		if ( ( $x[10]['b'] ?? '' ) !== $area || in_array( $id, $nicht, true ) || $x[6] > $w || $x[3] > $max || ! mxst_erlaubt( $id, $x, $p ) ) {
			continue;
		}
		$s = 1;
		foreach ( $x[5] as $t ) {
			if ( isset( $p['tags'][ $t ] ) ) {
				$s += 2;
			}
		}
		if ( $x[6] === $w ) {
			$s += 0.5;
		}
		$s -= 2.5 * (int) ( $benutzt[ $id ] ?? 0 ) + 0.6 * (int) ( $alle[ $id ] ?? 0 );
		$s += ( crc32( $id . '|' . $w . '|' . $d ) % 90 ) / 100;
		if ( $s > $bs ) {
			$bs = $s;
			$best = $id;
		}
	}
	if ( '' !== $best ) {
		$benutzt[ $best ] = (int) ( $benutzt[ $best ] ?? 0 ) + 1;
		$alle[ $best ] = (int) ( $alle[ $best ] ?? 0 ) + 1;
	}

	return $best;
}

function mxst_waehle_n( $p, $w, $d, $max, &$benutzt, $nicht, &$alle ) {
	$best = '';
	$bs = -999;
	foreach ( mxsb_bib() as $id => $x ) {
		if ( 'n' !== $x[0] || in_array( $id, $nicht, true ) || $x[6] > $w || $x[3] > $max || ! mxst_erlaubt( $id, $x, $p ) ) {
			continue;
		}
		$s = 1;
		foreach ( $x[5] as $t ) {
			if ( isset( $p['tags'][ $t ] ) ) {
				$s += 1.6;
			}
		}
		if ( 't' === $p['umfeld'] ) {
			$s += 0;
		}
		if ( 'buero' === $p['umfeld'] ) {
			$s += $x[9] ? 1.2 : -1.5;
		}
		$s -= 2.2 * (int) ( $benutzt[ $id ] ?? 0 ) + 0.5 * (int) ( $alle[ $id ] ?? 0 );
		$s += ( crc32( 'n' . $id . '|' . $w . '|' . $d ) % 90 ) / 100;
		if ( $s > $bs ) {
			$bs = $s;
			$best = $id;
		}
	}
	if ( '' !== $best ) {
		$benutzt[ $best ] = (int) ( $benutzt[ $best ] ?? 0 ) + 1;
		$alle[ $best ] = (int) ( $alle[ $best ] ?? 0 ) + 1;
	}

	return $best;
}

// Eine Übung aus einem Lebensbereich (Partnerschaft, Beruf, Geld …): kurz, passend zu den Antworten, lange nicht dran
function mxst_waehle_lebensbereich( $p, $w, $d, $ar, &$benutzt, $letzt, $nicht ) {
	$idx = ( $w - 1 ) * 7 + $d;
	$best = '';
	$bs = -1e9;
	foreach ( mxsb_bib() as $id => $x ) {
		if ( 'u' !== $x[8] || ( $x[10]['b'] ?? '' ) !== $ar || in_array( $id, $nicht, true ) || $x[6] > $w || (float) $x[3] > 3.0 || ! mxst_erlaubt( $id, $x, $p ) ) {
			continue;
		}
		$sc = mxst_punkte( $id, $x, $p, $w, 'm', $benutzt ) - (float) $x[3] * 0.4 + ( crc32( $id . '|' . $w . '|' . $d ) % 90 ) / 100;
		$sc += isset( $letzt[ $id ] ) ? -max( 0, 28 - ( $idx - $letzt[ $id ] ) ) * 0.5 : 3.0;
		if ( $sc > $bs ) {
			$bs = $sc;
			$best = $id;
		}
	}
	if ( '' !== $best ) {
		$benutzt[ $best ] = (int) ( $benutzt[ $best ] ?? 0 ) + 1;
	}

	return $best;
}

// Eine Übung für einen Bereich (Säule) und einen Tag: passt zur Zeit, zu den Antworten im Check und zu den Einschränkungen,
// und war möglichst noch nie oder lange nicht dran (so bleibt der Plan über 4 Wochen abwechslungsreich)
function mxst_waehle_saeule( $p, $w, $d, $s, $ziel, &$benutzt, $letzt, $nicht ) {
	$idx = ( $w - 1 ) * 7 + $d;
	$best = '';
	$bs = -1e9;
	foreach ( mxsb_bib() as $id => $x ) {
		if ( $x[0] !== $s || 'u' !== $x[8] || in_array( $id, $nicht, true ) || $x[6] > $w || (float) $x[3] > $ziel + 0.5 || ! mxst_erlaubt( $id, $x, $p ) ) {
			continue;
		}
		$ar = (string) ( $x[10]['b'] ?? '' );
		if ( '' !== $ar && ! in_array( $ar, $p['areas'], true ) ) {
			continue;
		}
		$sc = mxst_punkte( $id, $x, $p, $w, 'm', $benutzt ) - abs( (float) $x[3] - $ziel ) * 0.6 + ( '' !== $ar ? 1.5 : 0 ) + ( crc32( $id . '|' . $w . '|' . $d ) % 90 ) / 100;
		if ( isset( $letzt[ $id ] ) ) {
			$sc -= max( 0, 14 - ( $idx - $letzt[ $id ] ) ) * 0.7;
		} else {
			$sc += 1.5;
		}
		if ( $sc > $bs ) {
			$bs = $sc;
			$best = $id;
		}
	}
	if ( '' !== $best ) {
		$benutzt[ $best ] = (int) ( $benutzt[ $best ] ?? 0 ) + 1;
	}

	return $best;
}

function mxst_waehle_h( $p, $w, $d, $blk, &$benutzt ) {
	$best = '';
	$bs = -999;
	foreach ( mxsb_bib() as $id => $x ) {
		if ( 'h' !== $x[0] || $x[6] > $w || ! in_array( $blk, $x[4], true ) ) {
			continue;
		}
		$s = mxst_punkte( $id, $x, $p, $w, $blk, $benutzt ) + ( crc32( $id . '|' . $w . '|' . $d ) % 90 ) / 100;
		if ( $s > $bs ) {
			$bs = $s;
			$best = $id;
		}
	}
	if ( '' !== $best ) {
		$benutzt[ $best ] = (int) ( $benutzt[ $best ] ?? 0 ) + 1;
	}

	return $best;
}

// ---------------------------------------------------------------------------
// Zeitbudget: Wunschzeit der Person, mit Toleranz (Ziel = 15 % mehr, Obergrenze = 10 Minuten mehr, bei kleinen Zeiten höchstens doppelt). Atemübungen zählen mit,
// aber mindestens 40 % des Ziels bleiben für die übrigen Bereiche.
// ---------------------------------------------------------------------------
function mxst_min( $id, $bib ) {
	$m = 0 === strpos( $id, 'pm:' ) ? substr( $id, 3 ) : $id;

	return isset( $bib[ $m ] ) ? (float) $bib[ $m ][3] : 0.0;
}

function mxst_summe( $tag, $bib ) {
	$s = 0.0;
	foreach ( $tag as $l ) {
		foreach ( (array) $l as $id ) {
			$s += mxst_min( $id, $bib );
		}
	}

	return $s;
}

function mxst_tagesgrenzen( $p, $w, $atem ) {
	$b = (float) $p['budget'] * (float) $p['faktor'];
	$ziel = $b * ( 1 === $w ? 1.1 : 1.25 );
	$max = $b * 1.6;

	// Atmen zählt zur Zeit, aber die sieben Bereiche behalten immer ihren Platz
	return array( max( $ziel - $atem, 0.8 * $ziel ), max( $max - $atem, 0.9 * $max ) );
}

// Kürzt einen Tag auf die Grenzen: erst Nebensächliches (größte zuerst), Sätze, Powermoves, Bereichs- und Nervensystem-Übung bleiben
function mxst_kuerzen( $tag, $soft, $hard, $bib, $kern, $w ) {
	foreach ( $tag as $b => $l ) {
		foreach ( $l as $i => $id ) {
			if ( 'med10' === $id && mxst_summe( $tag, $bib ) > $soft + 0.01 ) {
				$tag[ $b ][ $i ] = 'med5';
			}
		}
	}
	// Geschützt (wird nie gestrichen): Powermoves, Sätze, die Kern-Übungen und die selbst gewählten Vorlieben Meditation und Logbuch
	$schutz = function ( $id ) use ( $kern, $bib ) {
		return 0 === strpos( $id, 'pm:' )
			|| 0 === strpos( $id, 'satz_' )
			|| in_array( $id, $kern, true )
			|| ( isset( $bib[ $id ] ) && in_array( $bib[ $id ][8], array( 'med', 'log', 'gm' ), true ) );
	};
	while ( mxst_summe( $tag, $bib ) > $soft + 0.01 ) {
		$cand = null;
		$ck = -1e9;
		foreach ( $tag as $b => $l ) {
			foreach ( $l as $i => $id ) {
				if ( $schutz( $id ) || ! isset( $bib[ $id ] ) ) {
					continue;
				}
				$x = $bib[ $id ];
				$k = (float) $x[3] + ( 'h' === $x[0] ? ( $w >= 3 ? -3 : 5 ) : 0 );
				if ( $k > $ck ) {
					$ck = $k;
					$cand = array( $b, $i );
				}
			}
		}
		if ( null === $cand ) {
			break;
		}
		unset( $tag[ $cand[0] ][ $cand[1] ] );
		$tag[ $cand[0] ] = array_values( $tag[ $cand[0] ] );
	}
	while ( mxst_summe( $tag, $bib ) > $hard + 0.01 ) {
		$cand = null;
		$ck = 0.0;
		foreach ( $tag as $b => $l ) {
			foreach ( $l as $i => $id ) {
				if ( in_array( $id, $kern, true ) && mxst_min( $id, $bib ) > $ck ) {
					$ck = mxst_min( $id, $bib );
					$cand = array( $b, $i );
				}
			}
		}
		if ( null === $cand ) {
			break;
		}
		unset( $tag[ $cand[0] ][ $cand[1] ] );
		$tag[ $cand[0] ] = array_values( $tag[ $cand[0] ] );
	}

	return $tag;
}

// Plan bauen. $opt: ab = ab welcher Woche neu gebaut wird (Standard 1), alt = bisheriger Plan (frühere Wochen bleiben), ad = Anpassungsstand
function mxst_plan_bauen( $f, $ziel_ki = '', $opt = array() ) {
	$ad = (array) ( $opt['ad'] ?? array() );
	$p = mxst_profil( $f, $ad );
	$t0 = $p['tier'];
	$bib = mxsb_bib();
	$n = count( $p['areas'] );
	$alle = array();
	$ab = max( 1, min( 4, (int) ( $opt['ab'] ?? 1 ) ) );
	$alt = (array) ( $opt['alt'] ?? array() );
	$plan = array( 'v' => 3, 'gm' => 1, 't' => $ab > 1 ? (array) ( $alt['t'] ?? array() ) : array(), 'areas' => $p['areas'] );
	foreach ( $plan['t'] as $wk => $tage ) {
		if ( $wk >= $ab ) {
			unset( $plan['t'][ $wk ] );
			continue;
		}
		foreach ( $tage as $bl ) {
			foreach ( $bl as $l ) {
				foreach ( (array) $l as $id ) {
					$mm = 0 === strpos( $id, 'pm:' ) ? substr( $id, 3 ) : $id;
					$alle[ $mm ] = (int) ( $alle[ $mm ] ?? 0 ) + 1;
				}
			}
		}
	}
	// Wie lange und wie oft jede Übung schon dran war (aus früheren Wochen eines angepassten Plans)
	$letzt = array();
	foreach ( $plan['t'] as $wk => $tage ) {
		foreach ( $tage as $dk => $bl ) {
			foreach ( $bl as $l ) {
				foreach ( (array) $l as $id ) {
					$mm = 0 === strpos( $id, 'pm:' ) ? substr( $id, 3 ) : $id;
					$letzt[ $mm ] = ( (int) $wk - 1 ) * 7 + (int) $dk;
				}
			}
		}
	}
	$benutzt = $alle;
	$zielmin = array( 1 => 1.2, 2 => 2.0, 3 => 3.5 ); // Minuten je Bereich und Tag
	$saeulen = array( 'n', 'k', 'e', 'm', 's', 'r', 'h' );
	$vorl = array( 'n' => array( 'm', 'a', 't' ), 'k' => array( 't', 'm', 'a' ), 'e' => array( 'a', 't', 'm' ), 'm' => array( 't', 'm', 'a' ), 's' => array( 'm', 'a', 't' ), 'r' => array( 'a', 't', 'm' ), 'h' => array( 't', 'm', 'a' ) );
	for ( $w = $ab; $w <= 4; $w++ ) {
		$tier = max( 1, min( 3, ( 1 === $w && $t0 >= 3 ) ? 2 : $t0 ) );
		$av = mxst_atem_vorschlag( $f, $w, 0, $p );
		for ( $d = 1; $d <= 7; $d++ ) {
			$tag = array( 'm' => array( 'satz_m' ), 't' => array(), 'a' => array() );
			$heute = array();
			$kern = array();
			$atem = mxst_atem_tag_min( $av[ $d ] ?? array() );
			list( $soft, $hard ) = mxst_tagesgrenzen( $p, $w, $atem );
			$bm = array( 'm' => 1.0, 't' => 0.0, 'a' => 0.0 );
			if ( isset( $p['pref']['powermoves'] ) || isset( $p['pref']['bewegung'] ) ) {
				$x = mxst_waehle( $p, $w, $d, 't', 1, $benutzt, array(), 'pm' );
				if ( $x ) {
					$tag['t'][] = 'pm:' . $x;
					$bm['t'] += 0.5;
				}
			}
			// jeder Bereich jeden Tag: eine kurze Übung, die zur Zeit passt und möglichst lange nicht dran war
			$idx = ( $w - 1 ) * 7 + $d;
			$rf = $saeulen;
			$gesamt = 1.0 + $bm['t'] + $atem;
			$extra = 0;
			$gr = $p['w'];
			arsort( $gr );
			$reihe = array_merge( $rf, array_keys( $gr ), array_keys( $gr ) );
			$geschafft = 0;
			foreach ( $reihe as $r => $sx ) {
				if ( $r >= count( $rf ) ) { // Auffüllen bis zur gewünschten Zeit: Bereiche mit der größten Belastung zuerst
					if ( 'h' === $sx || $gesamt >= (float) $p['budget'] * (float) $p['faktor'] * 0.92 ) {
						continue;
					}
				}
				$id = mxst_waehle_saeule( $p, $w, $d, $sx, $r >= count( $rf ) ? 2.5 : $zielmin[ $tier ], $benutzt, $letzt, $heute );
				if ( '' === $id ) {
					continue;
				}
				$heute[] = $id;
				$kern[] = $id;
				$min = mxst_min( $id, $bib );
				$gesamt += $min;
				$ok = (array) $bib[ $id ][4];
				$best = '';
				$bs = 1e9;
				foreach ( (array) $vorl[ $sx ] as $pos => $bk ) {
					if ( ! in_array( $bk, $ok, true ) ) {
						continue;
					}
					$sc = $bm[ $bk ] + $pos * 0.3 - ( $p['peak'] === $bk ? 1.0 : 0.0 );
					if ( $sc < $bs ) {
						$bs = $sc;
						$best = $bk;
					}
				}
				$best = '' === $best ? $ok[0] : $best;
				$tag[ $best ][] = $id;
				$bm[ $best ] += $min;
				$letzt[ $id ] = $idx;
			}
			// jeden Tag eine Übung aus einem der gewählten Lebensbereiche (im Wechsel), so wird der Plan persönlich
			$lb = array_values( (array) $p['areas'] );
			if ( $lb ) {
				for ( $v = 0; $v < count( $lb ); $v++ ) {
					$ar = $lb[ ( $idx + $v ) % count( $lb ) ];
					$id = mxst_waehle_lebensbereich( $p, $w, $d, $ar, $benutzt, $letzt, $heute );
					if ( '' !== $id ) {
						$heute[] = $id;
						$kern[] = $id;
						$ok = (array) $bib[ $id ][4];
						$best = in_array( 't', $ok, true ) ? 't' : $ok[0];
						$tag[ $best ][] = $id;
						$letzt[ $id ] = $idx;
						break;
					}
				}
			}
			if ( $tier >= 2 || 'a' === $p['peak'] ) {
				$tag['a'][] = 'satz_a';
			}
			$med = 0.0;
			if ( isset( $p['pref']['meditation'] ) && in_array( $d, $w >= 2 && $tier >= 2 ? array( 1, 3, 5, 7 ) : array( 1, 4 ), true ) ) {
				$tag['a'][] = ( $w >= 2 && $tier >= 3 ) ? 'med10' : 'med5';
				$med = $w >= 2 && $tier >= 3 ? 10.0 : 5.0;
			}
			if ( isset( $p['pref']['meditation'] ) ) { // jeden Tag eine kurze gesprochene Meditation, im Wechsel
				list( $gm, $gb ) = mxsb_gm_tag( $idx );
				$tag[ $gb ][] = $gm;
				$med += mxst_min( $gm, $bib );
			}
			if ( isset( $p['pref']['schreiben'] ) && in_array( $d, array( 2, 5, 7 ), true ) ) {
				$tag['a'][] = 'log';
			}
			$plan['t'][ $w ][ $d ] = mxst_kuerzen( $tag, $soft + $med, $hard + $med, $bib, $kern, $w );
		}
	}
	$s = mxsb_saeulen();
	$rang = $p['w'];
	arsort( $rang );
	$sw = array();
	foreach ( array_slice( array_keys( $rang ), 0, 3 ) as $k ) {
		$sw[] = $s[ $k ][1] . ' ' . $s[ $k ][0];
	}
	$plan['ziel'] = '' !== $ziel_ki ? $ziel_ki : mxst_ziel_text( $f, $p );
	$plan['sw'] = $sw;

	return $plan;
}

function mxst_liste_text( $l ) {
	$l = array_values( $l );
	$n = count( $l );

	return 0 === $n ? '' : ( 1 === $n ? $l[0] : implode( ', ', array_slice( $l, 0, $n - 1 ) ) . ' und ' . $l[ $n - 1 ] );
}

function mxst_ziel_text( $f, $p ) {
	$B = mxsb_bereiche();
	$nm = array();
	foreach ( array_slice( $p['areas'], 0, 3 ) as $b ) {
		$nm[] = $B[ $b ][0];
	}
	$z = ( (array) ( $f['ziel'] ?? array() ) )[0] ?? '';
	$zt = array( 'ruhiger' => 'Du wirst insgesamt ruhiger und gelassener.', 'schlaf' => 'Du kommst abends besser zur Ruhe und schläfst besser.', 'gruebeln' => 'Du grübelst weniger und kommst schneller aus Gedankenkreisen heraus.', 'energie' => 'Du hast mehr Energie durch kleine Pausen und Bewegung.', 'konflikt' => 'Du bleibst bei Streit und Kritik ruhiger.', 'selbst' => 'Du gehst freundlicher und selbstsicherer mit dir um.', 'nerven' => 'Dein Nervensystem kommt schneller aus dem Alarm zurück in die Ruhe.' );

	return 'In 4 Wochen fühlst du dich in ' . mxst_liste_text( $nm ) . ' gelassener und erkennst Stress früher. ' . ( $zt[ $z ] ?? 'Du findest schneller zurück zur Ruhe.' );
}

function mxst_ziel_ki( $f ) {
	if ( ! function_exists( 'mxw_claude' ) ) {
		return '';
	}
	$B = mxsb_bereiche();
	$tx = array();
	foreach ( (array) ( $f['bereiche'] ?? array() ) as $i => $b ) {
		if ( ! isset( $B[ $b ] ) ) {
			continue;
		}
		$o = array();
		foreach ( (array) ( $f[ 'fo_' . $b ] ?? array() ) as $k ) {
			if ( isset( $B[ $b ][4][ $k ] ) ) {
				$o[] = $B[ $b ][4][ $k ][0];
			}
		}
		$tx[] = 'Belastung Rang ' . ( $i + 1 ) . ': ' . $B[ $b ][0] . ( $o ? ' (' . implode( ', ', $o ) . ')' : '' ) . ', Stärke ' . (int) ( $f[ 'r_' . $b ] ?? 5 ) . ' von 10';
	}
	foreach ( mxsb_fragen() as $k => $q ) {
		$l = array();
		foreach ( (array) ( $f[ $k ] ?? array() ) as $v ) {
			if ( isset( $q[2][ $v ] ) ) {
				$l[] = trim( preg_replace( '/^[^\p{L}\d]+/u', '', $q[2][ $v ] ) );
			}
		}
		$tx[] = $q[0] . ' ' . ( $l ? implode( ' | ', $l ) : '-' );
	}
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 90 );
	}
	list( $ok, $t ) = mxw_claude( 'Du schreibst für eine Person ein persönliches Ziel für ihr 4-Wochen-Programm „Ruhepol“ (vom Überlebensmodus zurück in Ruhe und Gelassenheit), in genau 2 kurzen Sätzen, auf Deutsch, per Du, warm und klar, im Ton von Nicki & Jonathan (Matrixxer: Bewusstsein, Beobachter-Haltung, Atmen). Nenne ihre wichtigsten Lebensbereiche beim Namen. Keine Diagnosen, keine Heilversprechen, keine Warnhinweise, keine Aufzählung. Antworte NUR mit den 2 Sätzen.', array( array( 'role' => 'user', 'content' => implode( "\n", $tx ) ) ), 300, 'stress' );
	if ( ! $ok ) {
		return '';
	}
	$t = mxst_kurz( $t, 400 );

	return strlen( $t ) > 40 ? $t : '';
}

// ---------------------------------------------------------------------------
// Atem-Wochenplan: eine Quelle (mxat_plan). Vorschlag aus dem Profil, nie ungefragt überschreiben.
// ---------------------------------------------------------------------------
// Dauer der Atemübungen in Minuten (Schätzung) für das Zeitbudget
function mxst_atem_min() {
	return array( 's46' => 4, 's483' => 5, 'box' => 5, 'herz' => 5, 'summen' => 2, 'e478' => 3, 'wechsel' => 3, 'zwerch' => 3, 'aktiv' => 3, 'bolt' => 2, 's48' => 6, 'stufen' => 9, 'stufen2' => 12, 'stufen3' => 20, 'co2' => 15, 'resi' => 11, 'sofort' => 1 );
}

function mxst_atem_tag_min( $slots ) {
	$m = mxst_atem_min();
	$s = 0.0;
	foreach ( (array) $slots as $k ) {
		$s += (float) ( $m[ $k ] ?? 4 );
	}

	return $s;
}

// Vorschlag: mit Wunsch "Atmen" oder "CO2-Toleranz & Stressresistenz". Kern: Stufen-Training (CO2-Toleranz), Atempause, CO2-Treppe und Impuls & Erholung (Stressresistenz) – nie täglich intensiv.
function mxst_atem_vorschlag( $f, $w, $uid = 0, $p = null ) {
	$q7 = (array) ( $f['q7'] ?? array() );
	if ( ! function_exists( 'mxat_prog' ) || ! ( in_array( 'atmen', $q7, true ) || in_array( 'co2', $q7, true ) ) ) {
		return array();
	}
	$pr = mxat_prog();
	$p = $p ?: mxst_profil( $f );
	$tags = $p['tags'];
	$co2 = in_array( 'co2', $q7, true );
	$plan = array();
	$set = function ( $sl, $k, $tage ) use ( &$plan, $pr ) {
		if ( ! isset( $pr[ $k ] ) ) {
			return;
		}
		foreach ( $tage as $dd ) {
			if ( ! isset( $plan[ $dd ][ $sl ] ) ) {
				$plan[ $dd ][ $sl ] = $k;
			}
		}
	};
	$stufe = 'stufen';
	if ( $uid && function_exists( 'mxat_stufen_empf' ) ) {
		$e = mxat_stufen_empf( $uid );
		if ( is_string( $e ) && isset( $pr[ $e ] ) ) {
			$stufe = $e;
		}
	}
	$ruhig = ( ! empty( $tags['schlaf'] ) || $p['nachts'] || ! empty( $tags['unruhe'] ) ) && $w >= 2 ? 's483' : ( $w >= 3 ? 'herz' : 's46' );
	if ( $co2 ) {
		if ( 1 === $w ) {
			$set( 'a', $stufe, array( 1, 3, 5 ) );
		} elseif ( 2 === $w ) {
			$set( 'a', 'stufen2' === $stufe || 'stufen3' === $stufe ? $stufe : 'stufen2', array( 1, 3, 5 ) );
			$set( 'mi', 'resi', array( 2, 4, 6 ) );
			$set( 'm', 'bolt', array( 1, 4 ) );
		} elseif ( 3 === $w ) {
			$set( 'a', 'stufen2', array( 1, 3 ) );
			$set( 'a', 's48', array( 2 ) );
			$set( 'a', 'co2', array( 5 ) );
			$set( 'mi', 'resi', array( 1, 3, 5 ) );
			$set( 'm', 'bolt', array( 1, 4 ) );
		} else {
			$set( 'a', 'co2', array( 1, 5 ) );
			$set( 'a', 's48', array( 2 ) );
			$set( 'a', 'stufen2', array( 3 ) );
			$set( 'mi', 'resi', array( 1, 3, 5 ) );
			$set( 'm', 'bolt', array( 1, 4 ) );
		}
		$set( 'a', $ruhig, range( 1, 7 ) ); // an den übrigen Abenden eine ruhige Übung
	} else {
		$n = max( 1, min( 3, $p['tier'] ) );
		$mittag = $w >= 3 ? 'resi' : 's483';
		$morgen = ! empty( $tags['erschoepft'] ) ? 'aktiv' : ( $w >= 2 ? 'herz' : 's46' );
		$slots = array( 'a' => array( $ruhig, range( 1, 7 ) ), 'mi' => array( $mittag, 1 === $w ? array( 1, 3, 5 ) : range( 1, 7 ) ), 'm' => array( $morgen, 2 === $w ? range( 1, 5 ) : range( 1, 7 ) ) );
		foreach ( array_slice( array_keys( $slots ), 0, $n ) as $sl ) {
			list( $k, $tage ) = $slots[ $sl ];
			$set( $sl, $k, $tage );
		}
	}

	return $plan;
}

function mxst_atem_text( $plan ) {
	if ( ! $plan ) {
		return '';
	}
	$pr = function_exists( 'mxat_prog' ) ? mxat_prog() : array();
	$o = array();
	$sl = function_exists( 'mxat_slots' ) ? mxat_slots() : array( 'm' => 'Morgens', 'mi' => 'Mittags', 'a' => 'Abends' );
	$z = array();
	foreach ( $plan as $dd => $s ) {
		foreach ( $s as $k => $v ) {
			$z[ $k ][ $v ] = ( $z[ $k ][ $v ] ?? 0 ) + 1;
		}
	}
	foreach ( $sl as $k => $nm ) {
		foreach ( (array) ( $z[ $k ] ?? array() ) as $v => $c ) {
			$o[] = $nm . ': ' . ( $pr[ $v ][0] ?? $v ) . ( 7 === $c ? ', täglich' : ', ' . $c . ( 1 === $c ? ' Tag' : ' Tage' ) );
		}
	}

	return implode( ' · ', $o );
}

function mxst_atem_slots( $uid, $dow ) {
	if ( ! function_exists( 'mxat_plan' ) || ! function_exists( 'mxat_prog' ) ) {
		return array();
	}
	$pl = mxat_plan( $uid );
	$pr = mxat_prog();
	$o = array();
	foreach ( (array) ( $pl[ $dow ] ?? array() ) as $sl => $k ) {
		if ( isset( $pr[ $k ] ) ) {
			$o[ $sl ] = $k;
		}
	}

	return $o;
}

// ---------------------------------------------------------------------------
// Messung: Moment-Check, Wochen-Check, Muster
// ---------------------------------------------------------------------------
function mxst_pss_lesen() {
	$o = array();
	foreach ( (array) ( $_POST['p'] ?? array() ) as $i => $v ) {
		if ( (int) $i >= 0 && (int) $i < 5 && '' !== (string) $v ) {
			$o[ (int) $i ] = max( 0, min( 4, (int) $v ) );
		}
	} ksort( $o );

	return 5 === count( $o ) ? array_values( $o ) : array();
}

function mxst_r_lesen( $areas, $f ) {
	$r = array();
	foreach ( $areas as $b ) {
		$r[ $b ] = max( 1, min( 10, (int) ( $f[ 'r_' . $b ] ?? 5 ) ) );
	}

	return $r;
}

function mxst_band( $ts ) {
	$h = (int) wp_date( 'G', (int) $ts );

	return $h < 11 ? 'm' : ( $h < 17 ? 't' : 'a' );
}

function mxst_muster( $d ) {
	$seit = time() - 21 * DAY_IN_SECONDS;
	$band = array( 'm' => array(), 't' => array(), 'a' => array() );
	$ber = array();
	$n = 0;
	foreach ( (array) ( $d['mom'] ?? array() ) as $e ) {
		if ( (int) $e[0] < $seit ) {
			continue;
		}
		$band[ mxst_band( $e[0] ) ][] = (int) $e[1];
		$n++;
		if ( ! empty( $e[2] ) ) {
			$ber[ $e[2] ][] = (int) $e[1];
		}
	}
	$r = array( 'n' => $n, 'spitze' => '', 'avg' => array(), 'bereich' => '', 'bavg' => 0 );
	foreach ( $band as $k => $l ) {
		if ( count( $l ) >= 2 ) {
			$r['avg'][ $k ] = round( array_sum( $l ) / count( $l ), 1 );
		}
	}
	if ( $n >= 6 && $r['avg'] ) {
		arsort( $r['avg'] );
		$r['spitze'] = (string) key( $r['avg'] );
	}
	$best = 0;
	foreach ( $ber as $k => $l ) {
		if ( count( $l ) >= 2 ) {
			$a = array_sum( $l ) / count( $l );
			if ( $a > $best ) {
				$best = $a;
				$r['bereich'] = $k;
				$r['bavg'] = round( $a, 1 );
			}
		}
	}

	return $r;
}

function mxst_spitze( $d ) {
	$m = mxst_muster( $d );
	if ( $m['spitze'] ) {
		return $m['spitze'];
	}
	$q = ( (array) ( $d['f']['q2'] ?? array() ) )[0] ?? '';
	$z = array( 'morgens' => 'm', 'tags' => 't', 'abends' => 'a', 'nachts' => 'a' );

	return $z[ $q ] ?? '';
}

function mxst_pss_wert( $l ) {
	return array_sum( array_map( 'intval', (array) $l ) );
}

function mxst_pss_stufe( $w ) {
	return $w <= 6 ? 'niedrig' : ( $w <= 12 ? 'mittel' : 'hoch' );
}

function mxst_bereich_name( $b ) {
	$B = mxsb_bereiche();

	return 'sonst' === $b ? 'Sonstiges' : ( isset( $B[ $b ] ) ? $B[ $b ][1] . ' ' . $B[ $b ][0] : '' );
}

function mxst_mom_html( $d ) {
	$heute = mxst_heute();
	$liste = array();
	foreach ( (array) ( $d['mom'] ?? array() ) as $e ) {
		if ( wp_date( 'Y-m-d', (int) $e[0] ) === $heute ) {
			$liste[] = $e;
		}
	}
	$h = '<div class="mxst-card mxst-mk"><b>⏱ Wie ist dein Stress gerade?</b><div class="mxst-msel-w"><select class="mxst-msel mxst-mstress" aria-label="Dein Stress gerade"><option value="">Stress: bitte wählen …</option>';
	$st = array( 1 => '🟢 1 · Tiefe Ruhe', 2 => '🟢 2 · Ruhig', 3 => '🟢 3 · Entspannt', 4 => '🟡 4 · Leicht angespannt', 5 => '🟡 5 · Angespannt', 6 => '🟡 6 · Spürbar gestresst', 7 => '🔴 7 · Gestresst', 8 => '🔴 8 · Sehr gestresst', 9 => '🔴 9 · Kurz vor dem Überlaufen', 10 => '🔴 10 · Am Limit' );
	foreach ( $st as $v => $t ) {
		$h .= '<option value="' . (int) $v . '">' . esc_html( $t ) . '</option>';
	}
	$h .= ' </select><select class="mxst-msel mxst-mthema" aria-label="Thema"><option value="">Thema: keins</option>';
	foreach ( (array) ( $d['plan']['areas'] ?? array() ) as $b ) {
		$h .= '<option value="' . esc_attr( $b ) . '">' . esc_html( wp_strip_all_tags( mxst_bereich_name( $b ) ) ) . '</option>';
	}
	$h .= '<option value="sonst">Sonstiges</option></select><button type="button" class="mxst-btn" data-a="mom_s">Eintragen</button></div>';
	$l = $liste ? end( $liste ) : null;
	if ( $l && time() - (int) $l[0] < 20 * MINUTE_IN_SECONDS ) {
		$h .= '<p class="mxst-m2" style="margin:6px 0 0;color:#17692f"><b>✓ Eingetragen: ' . (int) $l[1] . ( ! empty( $l[2] ) ? ' · ' . esc_html( wp_strip_all_tags( mxst_bereich_name( $l[2] ) ) ) : '' ) . '</b></p>';
	}
	if ( $liste ) {
		$t = array();
		foreach ( $liste as $e ) {
			$t[] = wp_date( 'H:i', (int) $e[0] ) . ' · ' . (int) $e[1] . ( ! empty( $e[2] ) ? ' (' . wp_strip_all_tags( mxst_bereich_name( $e[2] ) ) . ')' : '' );
		}
		$h .= '<p class="mxst-m2" style="margin:4px 0 0;font-size:12.5px">Heute: ' . esc_html( implode( '   ', array_slice( $t, -6 ) ) ) . '</p>';
	}

	return $h . '</div>';
}

function mxst_wk_html( $d, $ak ) {
	$B = mxsb_bereiche();
	$wk = (array) ( $d['wk'] ?? array() );
	$cur = (array) ( $wk[ $ak ] ?? array() );
	$vor = $wk ? (array) end( $wk ) : array();
	$areas = (array) ( $d['plan']['areas'] ?? array() );
	$h = '<div class="mxst-card mxst-wc"><details><summary><span>📊</span><span class="t"><b>Wochen-Check Woche ' . (int) $ak . '</b><small>' . ( $cur ? 'Schon ausgefüllt, du kannst ihn ändern' : 'Zwei Minuten: Wie war die Woche?' ) . '</small></span><em>' . ( $cur ? '✓ Erledigt' : 'Ausfüllen ›' ) . '</em></summary><div class="mxst-wc-in"><p class="mxst-m2" style="margin:6px 0 10px">Wie die letzte Woche war und wie sehr dich jeder deiner Bereiche belastet.</p>';
	foreach ( mxsb_pss() as $i => $q ) {
		$h .= '<p style="margin:12px 0 6px"><b>' . esc_html( $q ) . '</b></p><div class="mxst-lik">';
		foreach ( mxsb_pss_stufen() as $v => $t ) {
			$h .= '<label><input type="radio" name="mxst-wp-' . $i . '" class="mxst-wp" data-i="' . $i . '" value="' . $v . '"' . ( isset( $cur['p'][ $i ] ) && (int) $cur['p'][ $i ] === $v ? ' checked' : '' ) . '><span>' . esc_html( $t ) . '</span></label>';
		}
		$h .= '</div>';
	}
	foreach ( $areas as $b ) {
		$v = (int) ( $cur['r'][ $b ] ?? ( $vor['r'][ $b ] ?? 5 ) );
		$h .= '<p style="margin:16px 0 0"><b>' . esc_html( mxst_bereich_name( $b ) ) . ': wie sehr belastet dich das im Moment?</b></p><div class="mxst-grosz" style="font-size:30px" id="mxst-wr-' . esc_attr( $b ) . '-v">' . $v . '</div><input type="range" class="mxst-sl mxst-wr" min="1" max="10" step="1" value="' . $v . '" data-b="' . esc_attr( $b ) . '" data-o="mxst-wr-' . esc_attr( $b ) . '-v"><p class="mxst-m2" style="display:flex;justify-content:space-between;margin:0"><span>1 = gar nicht</span><span>10 = sehr stark</span></p>';
	}

	return $h . '<p class="mxst-m2" id="mxst-m"></p><button type="button" class="mxst-btn" style="margin-top:12px" data-a="wk">Wochen-Check speichern</button></div></details></div>';
}

function mxst_verlauf_html( $d ) {
	$wk = (array) ( $d['wk'] ?? array() );
	if ( count( $wk ) < 1 ) {
		return '';
	} ksort( $wk );
	$B = mxsb_bereiche();
	$h = '<div class="mxst-card"><h3>📈 Dein Verlauf</h3>';
	$h .= '<p class="mxst-m2" style="margin:0 0 6px"><b>Gesamt-Stress</b> (0 = ganz ruhig, 20 = sehr hoch)</p><div class="mxst-bars">';
	foreach ( $wk as $k => $x ) {
		$v = mxst_pss_wert( $x['p'] ?? array() );
		$h .= '<div><i style="height:' . max( 6, (int) ( $v * 3 ) ) . 'px"></i>' . (int) $v . '<br>' . ( 0 === (int) $k ? 'Start' : 'W' . (int) $k ) . '</div>';
	}
	$h .= '</div>';
	$f = reset( $wk );
	$l = end( $wk );
	if ( count( $wk ) > 1 ) {
		$df = mxst_pss_wert( $l['p'] ?? array() ) - mxst_pss_wert( $f['p'] ?? array() );
		$h .= '<p class="mxst-m2">Seit dem Start: <span class="' . ( $df < 0 ? 'mxst-gut' : ( $df > 0 ? 'mxst-schl' : '' ) ) . '">' . ( $df > 0 ? '+' : '' ) . (int) $df . '</span> · Stufe jetzt: ' . esc_html( mxst_pss_stufe( mxst_pss_wert( $l['p'] ?? array() ) ) ) . '</p>';
	}
	$h .= '<p class="mxst-m2" style="margin:12px 0 4px"><b>Deine Bereiche</b> (Belastung 1 bis 10, weniger ist besser)</p>';
	foreach ( (array) ( $d['plan']['areas'] ?? array() ) as $b ) {
		$a0 = (int) ( $f['r'][ $b ] ?? 0 );
		$a1 = (int) ( $l['r'][ $b ] ?? 0 );
		if ( ! $a0 ) {
			continue;
		}
		$df = $a1 - $a0;
		$c = $B[ $b ][2] ?? '#7c4dff';
		$h .= '<div class="mxst-br"><span>' . esc_html( mxst_bereich_name( $b ) ) . '</span><div class="mxst-bt"><i style="width:' . ( $a1 * 10 ) . '%;background:' . esc_attr( $c ) . '"></i></div><b>' . $a0 . ' → ' . $a1 . '</b>' . ( count( $wk ) > 1 ? ' <span class="' . ( $df < 0 ? 'mxst-gut' : ( $df > 0 ? 'mxst-schl' : '' ) ) . '">' . ( $df > 0 ? '+' : '' ) . $df . '</span>' : '' ) . '</div>';
	}
	$m = mxst_muster( $d );
	if ( $m['n'] >= 6 ) {
		$bn = array( 'm' => 'morgens', 't' => 'am Nachmittag', 'a' => 'abends' );
		$s = array();
		if ( $m['spitze'] ) {
			$s[] = 'Dein Stress ist meist ' . $bn[ $m['spitze'] ] . ' am höchsten (Ø ' . $m['avg'][ $m['spitze'] ] . ').';
		}
		if ( $m['bereich'] ) {
			$s[] = 'Am stärksten erlebst du ihn bei „' . wp_strip_all_tags( mxst_bereich_name( $m['bereich'] ) ) . '“ (Ø ' . $m['bavg'] . ').';
		}
		if ( $s ) {
			$h .= '<p class="mxst-q2" style="margin:12px 0 0"><b>Dein Muster:</b> ' . esc_html( implode( ' ', $s ) ) . '</p>';
		}
	}

	return $h . '</div>';
}

// ---------------------------------------------------------------------------
// Tag: Zeilen, Erledigt-Stand
// ---------------------------------------------------------------------------
function mxst_auto( $uid, $datum ) {
	global $wpdb;
	$r = array( 'med' => false, 'log' => false, 'atem' => array() );
	if ( function_exists( 'mxz_t' ) ) {
		$t = mxz_t();
		$r['med'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE user_id=%d AND zaehler='meditation' AND tag=%s AND ( notiz IS NULL OR notiz NOT LIKE 'rp:%%' )", $uid, $datum ) ) > 0;
		foreach ( (array) $wpdb->get_col( $wpdb->prepare( "SELECT notiz FROM $t WHERE user_id=%d AND zaehler='atem' AND tag=%s", $uid, $datum ) ) as $n ) {
			$r['atem'][ $n ] = ( $r['atem'][ $n ] ?? 0 ) + 1;
		}
	}
	if ( function_exists( 'mxtb_eintraege' ) && get_current_user_id() === (int) $uid ) {
		$e = mxtb_eintraege();
		$x = $e[ $datum ] ?? null;
		$r['log'] = is_array( $x ) && '' !== trim( (string) ( $x['tx'] ?? '' ) );
	}

	return $r;
}

function mxst_satz( $d, $art, $datum ) {
	$tags = mxst_tags( (array) ( $d['f'] ?? array() ) );
	$max = -1;
	$c = array();
	if ( 'n' === $art ) { // Notfall-Satz: nur ein ganz bestimmter Satz, wenn mindestens zwei Angaben passen. Sonst ein allgemeiner, der in jeder Situation stimmt. Mit "Anderer Satz" wechselbar.
		$pool = array();
		$gen = array();
		foreach ( mxsb_saetze() as $s ) {
			if ( 'n' !== $s[2] ) {
				continue;
			}
			$n = 0;
			foreach ( $s[1] as $t ) {
				if ( isset( $tags[ $t ] ) ) {
					$n++;
				}
			}
			if ( ! $s[1] ) {
				$gen[] = $s[0];
			} elseif ( $n >= 2 ) {
				$pool[ $s[0] ] = $n;
			}
		}
		arsort( $pool );
		$l = array_merge( $gen, array_keys( $pool ) );
		if ( ! $l ) {
			return '';
		} // zuerst die allgemeinen, passende besondere kommen beim Wechseln dazu

		return $l[ ( ( $gen ? crc32( $datum . $art ) % count( $gen ) : 0 ) + (int) ( $d['satz_n'] ?? 0 ) ) % count( $l ) ];
	}
	foreach ( mxsb_saetze() as $s ) {
		if ( $s[2] !== $art ) {
			continue;
		}
		$n = 0;
		foreach ( $s[1] as $t ) {
			if ( isset( $tags[ $t ] ) ) {
				$n++;
			}
		}
		if ( $n > $max ) {
			$max = $n;
			$c = array();
		}
		if ( $n === $max ) {
			$c[] = $s[0];
		}
	}

	return $c ? $c[ crc32( $datum . $art ) % count( $c ) ] : '';
}

// Kachel für die Übersicht: 'strip' = in der Zählerreihe (zwei Plätze breit), 'spalte' = unter der Wochenchallenge
function mxst_kachel( $uid, $form = 'strip' ) {
	if ( ! $uid || ! mxst_voll() ) {
		return '';
	}
	static $css = false;
	$d = mxst_daten( $uid );
	$txt = 'Raus aus dem Überlebensmodus, rein in die Ruhe';
	$fertig = '';
	if ( mxst_plan_ok( $d ) ) {
		$z = mxst_zeilen( $uid, $d );
		if ( $z['soll'] && $z['ist'] >= $z['soll'] ) {
			$fertig = ' <em>✓ Erledigt</em>';
		}
	}
	$h = '';
	if ( ! $css ) {
		$css = true;
		$h .= '<style>.mxst-hk{box-sizing:border-box;display:flex;align-items:center;gap:8px;grid-column:span 2;min-height:58px;padding:8px 12px;border-radius:18px;background:linear-gradient(135deg,#2a1670,#5b34d1);border:1px solid rgba(255,255,255,.14);color:#fff!important;text-decoration:none!important;min-width:0}.mxst-hk span{font-size:22px;line-height:1;flex:0 0 auto}.mxst-hk div{min-width:0;line-height:1.2}.mxst-hk b{display:block;font-size:15px;color:#fff}.mxst-hk b em{font-style:normal;font-size:11px;font-weight:700;margin-left:6px;padding:1px 7px;border-radius:99px;background:#2fbf71;color:#fff;white-space:nowrap}.mxst-hk small{display:block;font-size:12px;color:#e6e1ff}.mxst-hk.sp{width:100%;margin:0}.mxz-all .mxst-hk{min-height:0;height:100%;padding:6px 8px;border-radius:12px}.mxz-all .mxst-hk b{font-size:13px}.mxz-all .mxst-hk small{font-size:10.5px}</style>';
	}

	return $h . '<a class="mxst-hk' . ( 'spalte' === $form ? ' sp' : '' ) . '" href="' . esc_url( mxst_url() ) . '"><span>🧘</span><div><b>Ruhepol' . $fertig . '</b><small>' . esc_html( $txt ) . '</small></div></a>';
}

// Morgensatz: am ersten Tag jeder Woche der feste Wochensatz, an den anderen Tagen ein persönlicher Satz passend zu den Angaben
function mxst_morgensatz( $d, $ak, $datum ) {
	$wochensatz = (string) ( mxsb_wochen()[ $ak - 1 ][3] ?? '' );
	$tag_in_woche = ! empty( $d['start_d'] ) ? ( mxst_woche_tag( $d, $datum ) ) : 0;
	if ( 0 === $tag_in_woche && '' !== $wochensatz ) {
		return $wochensatz;
	}
	$persoenlich = mxst_satz( $d, 'm', $datum );

	return '' !== $persoenlich ? $persoenlich : $wochensatz;
}

// Wievielter Tag der Programmwoche (0 = erster Tag)
function mxst_woche_tag( $d, $datum ) {
	$tage = (int) floor( ( strtotime( $datum . ' 12:00:00 UTC' ) - strtotime( $d['start_d'] . ' 12:00:00 UTC' ) ) / DAY_IN_SECONDS );

	return max( 0, $tage ) % 7;
}

function mxst_zeilen( $uid, $d, $datum = null ) {
	$datum = $datum ?: mxst_heute();
	$ak = max( 1, min( 4, mxst_woche_nr( $d, $datum ) ) );
	$dow = mxst_dow( $datum );
	$ids = $d['plan']['t'][ $ak ][ $dow ] ?? array( 'm' => array(), 't' => array(), 'a' => array() );
	$bib = mxsb_bib();
	$ers = (array) ( $d['ers'][ $datum ] ?? array() );
	$erl = (array) ( $d['done'][ $datum ] ?? array() );
	$au = mxst_auto( $uid, $datum );
	$bl = array( 'm' => array(), 't' => array(), 'a' => array() );
	$sb = array( 'm' => 'm', 'mi' => 't', 'a' => 'a' );
	$pr = function_exists( 'mxat_prog' ) ? mxat_prog() : array();
	$pmz = array( 1 => 2, 2 => 3, 3 => 4, 4 => 4 );
	foreach ( mxst_atem_slots( $uid, $dow ) as $sl => $k ) {
		$tt = $pr[ $k ][0];
		$c = (int) ( $au['atem'][ $tt ] ?? 0 );
		$bl[ $sb[ $sl ] ][] = array( 'key' => $sb[ $sl ] . ':atem:' . $sl, 'typ' => 'atem', 'ex' => array( 'k', 'Atemübung: ' . $tt, '', 0, array(), array(), 1, array(), 'atem', false ), 'ok' => $c > 0, 'link' => mxst_atem_url( (string) $k ) );
	}
	foreach ( array( 'm', 't', 'a' ) as $b ) {
		foreach ( (array) $ids[ $b ] as $id0 ) {
			$key = $b . ':' . $id0;
			if ( 0 === strpos( $id0, 'pm:' ) ) {
				$mv = $ers[ $key ] ?? substr( $id0, 3 );
				if ( ! isset( $bib[ $mv ] ) ) {
					continue;
				}
				$n = (int) ( $d['pm'][ $datum ] ?? 0 );
				$z = $pmz[ $ak ];
				$bl[ $b ][] = array( 'key' => $key, 'typ' => 'pm', 'id' => $mv, 'ex' => $bib[ $mv ], 'ok' => $n >= $z, 'n' => $n, 'ziel' => $z );
				continue;
			}
			$id = $ers[ $key ] ?? $id0;
			if ( ! isset( $bib[ $id ] ) ) {
				continue;
			}
			$x = $bib[ $id ];
			$ok = ! empty( $erl[ $key ] ) || ( 'med' === $x[8] && $au['med'] ) || ( 'log' === $x[8] && $au['log'] );
			$link = 'med' === $x[8] ? mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'meditation' ) ) : ( 'log' === $x[8] && function_exists( 'mxtb_url' ) ? mxtb_url() : '' );
			$bl[ $b ][] = array( 'key' => $key, 'typ' => $x[8], 'id' => $id, 'ex' => $x, 'ok' => $ok, 'link' => $link, 'satz' => 'satz' === $x[8] ? ( 'satz_a' === $id ? mxst_satz( $d, 'a', $datum ) : mxst_morgensatz( $d, $ak, $datum ) ) : '' );
		}
	}
	$soll = 0;
	$ist = 0;
	foreach ( $bl as $z ) {
		foreach ( $z as $r ) {
			$soll++;
			if ( $r['ok'] ) {
				$ist++;
			}
		}
	}

	return array( 'ak' => $ak, 'dow' => $dow, 'bl' => $bl, 'soll' => $soll, 'ist' => $ist );
}

// "Heute für dich": Stand des Tages
add_filter( 'mxht_items', function ( $o, $uid ) {
	if ( ! mxst_voll() || get_current_user_id() !== (int) $uid ) {
		return $o;
	}
	$d = mxst_daten( $uid );
	if ( ! mxst_plan_ok( $d ) || ! empty( $d['heute_aus'] ) ) {
		return $o;
	}
	$z = mxst_zeilen( $uid, $d );
	if ( ! $z['soll'] ) {
		return $o;
	}
	$g = 'Ruhepol';
	$tt = 'Ruhepol: heutige Übungen';
	$o[] = array( 'g' => $g, 't' => $tt, 'ok' => $z['ist'] >= $z['soll'], 'u' => mxst_url(), 'k' => '', 'sid' => 'st_heute', 'key' => substr( md5( $g . '|' . $tt ), 0, 10 ), 'man' => false );

	return $o;
}, 25, 2 );

// ---------------------------------------------------------------------------
// Darstellung
// ---------------------------------------------------------------------------
function mxst_css() {
	return <<<'HTML'
<style>
#mxst [hidden]{display:none!important}
#mxst .mxst-card{background:#fff;border:1px solid #e3ddf7;border-radius:18px;padding:16px;margin:0 0 14px}
#mxst h3{margin:0 0 8px}
#mxst .mxst-hero{background:linear-gradient(135deg,#2a1670,#5b34d1);color:#fff;border:0}
#mxst .mxst-hero *{color:#fff!important}
#mxst .mxst-hero h3{font-size:20px}
#mxst .mxst-vorteile{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
#mxst .mxst-vorteile div{display:flex;align-items:center;gap:10px;background:rgba(255,255,255,.14);border-radius:14px;padding:8px 10px;font-size:14px;line-height:1.25;min-height:58px;box-sizing:border-box;min-width:0;overflow-wrap:anywhere}
#mxst .mxst-vorteile span{font-size:22px;flex:0 0 auto}
#mxst .mxst-schritte{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:14px 0}
#mxst .mxst-schritte div{background:rgba(255,255,255,.14);border-radius:14px;padding:12px 6px;text-align:center;font-size:13px;line-height:1.3}
#mxst .mxst-schritte b{display:block;font-size:26px;margin-bottom:4px}
#mxst .mxst-btn{display:flex;align-items:center;justify-content:center;width:100%;min-height:54px;padding:10px 16px;border-radius:999px;border:0;background:linear-gradient(135deg,#7c4dff,#4b2fd0);color:#fff!important;font-weight:800;font-size:17px;cursor:pointer;text-decoration:none!important;box-sizing:border-box}
#mxst .mxst-hero .mxst-btn{background:#fff;color:#2a1670!important}
#mxst .mxst-btn.zw{background:#f1ecff;color:#4b2fd0!important}
#mxst .mxst-btn[disabled]{opacity:.55}
#mxst .mxst-rk{display:grid;grid-template-columns:1fr 1fr;gap:8px}
#mxst .mxst-rk button{position:relative;display:flex;align-items:center;gap:8px;min-height:54px;padding:8px 10px;border-radius:14px;border:2px solid #d9cffb;background:#fff;font-size:15px;font-weight:600;cursor:pointer;text-align:left;color:#2a1670}
#mxst .mxst-rk button.on{border-color:#7c4dff;background:#f1ecff}
#mxst .mxst-rk button em{position:absolute;top:-8px;right:-4px;min-width:24px;height:24px;border-radius:99px;background:#7c4dff;color:#fff;font-style:normal;font-size:13px;line-height:24px;text-align:center}
#mxst .mxst-mk{background:linear-gradient(135deg,#2a1670,#5b34d1 60%,#8b6cf0);border:0;color:#fff;box-shadow:0 4px 14px rgba(91,52,209,.28)}#mxst .mxst-mk>b{color:#fff;font-size:17px}#mxst .mxst-mk .mxst-m2{color:#e6e1ff}#mxst .mxst-mk .mxst-msel{border-color:#fff;background:#fff;color:#2a1670}#mxst .mxst-mk .mxst-btn{background:linear-gradient(135deg,#f6c445,#e69b00)!important;color:#2a1670!important;box-shadow:none}#mxst .mxst-mk .mxst-btn:hover,#mxst .mxst-mk .mxst-btn:focus{color:#2a1670!important}#mxst .mxst-mk p[style*="#17692f"]{color:#b9f3cd!important}#mxst .mxst-mk>p:last-child{color:#e6e1ff}#mxst .mxst-wc{background:linear-gradient(135deg,#0e8a8a,#14b8a6);border:0;padding:10px;box-shadow:0 4px 14px rgba(14,138,138,.28)}#mxst .mxst-wc summary{list-style:none;cursor:pointer;display:flex;align-items:center;gap:10px;min-height:52px;color:#fff;padding:2px 4px}#mxst .mxst-wc summary::-webkit-details-marker{display:none}#mxst .mxst-wc summary>span:first-child{font-size:28px;line-height:1}#mxst .mxst-wc .t{flex:1 1 auto;min-width:0}#mxst .mxst-wc .t b{display:block;font-size:17px;color:#fff}#mxst .mxst-wc .t small{display:block;font-size:12.5px;color:#dffaf5}#mxst .mxst-wc summary em{flex:0 0 auto;font-style:normal;font-weight:800;font-size:14px;padding:9px 14px;border-radius:999px;background:#fff;color:#0b6b6b}#mxst .mxst-wc[open] summary,#mxst .mxst-wc details[open]>summary{margin-bottom:10px}#mxst .mxst-wc-in{background:#fff;border-radius:14px;padding:12px 14px 16px;color:#14112b}#mxst .mxst-msel-w{display:flex;gap:8px;align-items:stretch}#mxst .mxst-msel{flex:1 1 0;width:auto;min-width:0;min-height:50px;padding:8px 12px;border-radius:12px;border:2px solid #7c4dff;background:#fff;color:#2a1670;font-size:16px;font-weight:700;font-family:inherit}#mxst .mxst-msel-w .mxst-btn{flex:0 0 auto;width:auto!important;margin:0;min-height:50px;padding:0 18px;border-radius:12px;white-space:nowrap}#mxst .mxst-tipp{display:inline-block;margin:0 6px 2px 0;padding:3px 10px;border-radius:999px;background:#2a1670;color:#fff;font-weight:700;font-size:13px}#mxst .mxst-skala{display:flex;justify-content:space-between;margin:6px 2px 0;font-size:12px;font-weight:700;color:#5a567a}#mxst .mxst-num{display:grid;grid-template-columns:repeat(5,1fr);gap:8px}
#mxst .mxst-num button{min-height:50px;border-radius:12px;border:2px solid #d9cffb;background:#fff;font-size:18px;font-weight:800;cursor:pointer;color:#2a1670}
#mxst .mxst-num button.l{background:#e8f7ec}#mxst .mxst-num button.m{background:#fff6dc}#mxst .mxst-num button.h{background:#fde6e6}
#mxst .mxst-chips{display:flex;flex-wrap:wrap;gap:8px}
#mxst .mxst-lik{display:grid;grid-template-columns:repeat(5,1fr);gap:4px}
#mxst .mxst-lik label{display:flex;align-items:center;justify-content:center;text-align:center;min-height:46px;padding:2px;border-radius:10px;border:2px solid #d9cffb;font-size:12px;line-height:1.15;cursor:pointer;box-sizing:border-box}
#mxst .mxst-lik label:has(input:checked){border-color:#7c4dff;background:#f1ecff;font-weight:800}
#mxst .mxst-lik input{position:absolute;opacity:0;pointer-events:none}
#mxst .mxst-br{display:grid;grid-template-columns:1fr;gap:3px;margin:8px 0;font-size:14px}
#mxst .mxst-bt{height:8px;border-radius:99px;background:#eee9fb;overflow:hidden}
#mxst .mxst-bt i{display:block;height:100%;border-radius:99px}
#mxst .mxst-kach{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:0 0 14px}
#mxst .mxst-kach button{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;min-height:96px;padding:10px 6px;border-radius:18px;border:3px solid transparent;color:#fff;cursor:pointer;font-family:inherit;text-align:center;box-sizing:border-box}
#mxst .mxst-kach button span{font-size:28px;line-height:1.1}
#mxst .mxst-kach button b{font-size:16px;line-height:1.2;color:#fff}
#mxst .mxst-kach button small{font-size:12px;line-height:1.2;color:#fff;opacity:.92}
#mxst .mxst-kach button.sp{background:linear-gradient(135deg,#0e8a8a,#14b8a6)}
#mxst .mxst-kach button.ue{background:linear-gradient(135deg,#d6336c,#f0646f)}
#mxst{max-width:760px;margin:0 auto}#mxst.fokus .mxst-rest{display:none}#mxst  .mxst-kopf{background:linear-gradient(135deg,#f0eaff,#e2d8fb)!important;border:1px solid #d6c9f7!important;padding:12px 14px!important}#mxst .mxst-kopf,#mxst .mxst-kopf *{color:#2a1670}#mxst .mxst-kk{display:flex;justify-content:space-between;align-items:baseline;gap:8px}#mxst .mxst-kk h3{font-size:17px;margin:0}#mxst .mxst-kk b{font-size:13px;white-space:nowrap;color:#5b34d1}#mxst .mxst-kopf .mxst-pb{height:6px;margin:6px 0 8px;background:rgba(91,52,209,.15)}#mxst .mxst-kopf .mxst-woche{margin:0 0 6px}#mxst .mxst-kopf .mxst-woche i{width:18px;height:18px;margin:0 auto 2px;border:2px solid rgba(91,52,209,.4)}#mxst .mxst-kopf .mxst-woche span{font-size:11px}#mxst .mxst-kopf .mxst-woche .v i{background:#5b34d1;border-color:#5b34d1}#mxst .mxst-kopf .mxst-woche .t i{background:rgba(91,52,209,.35)}#mxst .mxst-kopf .mxst-woche .h i{border-color:#c9a13a;border-width:3px}#mxst .mxst-ka{margin:0 0 2px;font-size:13.5px;line-height:1.35}#mxst .mxst-ks{margin:0;font-size:13px;font-style:italic;line-height:1.35;opacity:.85}#mxst .mxst-ks span{font-style:normal;font-size:12px;margin-left:6px;white-space:nowrap}#mxst .mxst-menu .mxst-kach button.nv,#mxst .mxst-menu .mxst-kach button.ue,#mxst .mxst-menu .mxst-kach button.wc{background:linear-gradient(135deg,#2a1670,#5b34d1)}#mxst .mxst-menu{margin:0}#mxst .mxst-kopf .mxst-woche{display:flex;gap:4px;margin:0 0 8px}#mxst .mxst-kopf .mxst-woche span{display:flex;align-items:center;justify-content:center;gap:4px;flex:1;font-size:11px;padding:3px 0;border-radius:99px;background:rgba(91,52,209,.08)}#mxst .mxst-kopf .mxst-woche i{width:10px;height:10px;margin:0;border-width:2px}#mxst .mxst-kopf .mxst-woche .h{background:rgba(201,161,58,.25);font-weight:700}#mxst .mxst-wo{padding:12px 14px}#mxst .mxst-ka{font-size:13.5px}#mxst .mxst-ks{font-size:12.5px;margin-top:2px}#mxst .mxst-menu .mxst-nbbtn{min-height:38px;font-size:14px;margin:10px 0 6px;border-radius:12px;background:linear-gradient(135deg,#d0585a,#e88a8f)}#mxst .mxst-menu .mxst-kach button{min-height:62px;gap:1px;border-radius:12px}#mxst .mxst-menu .mxst-kach button span{font-size:18px}#mxst .mxst-menu .mxst-kach button b{font-size:13.5px}#mxst .mxst-menu .mxst-kach button small{font-size:10.5px}#mxst .mxst-menu .mxst-nbbtn{min-height:44px;margin:0 0 8px;border-radius:14px;font-size:15px}#mxst .mxst-menu .mxst-kach.k3{margin:0;gap:8px}#mxst .mxst-menu .mxst-kach button{min-height:78px;border-radius:14px;padding:8px 4px}#mxst .mxst-menu .mxst-kach button span{font-size:22px}#mxst .mxst-menu .mxst-kach button b{font-size:14px}#mxst .mxst-menu .mxst-kach button small{font-size:11px}#mxst .mxst-nbbtn{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;min-height:48px;margin:0 0 12px;border:0;border-radius:16px;background:linear-gradient(135deg,#c92a2a,#f0646f);color:#fff;font:700 16px inherit;font-family:inherit;cursor:pointer}#mxst .mxst-kach.k3{margin:0 0 14px}#mxst .mxst-kach.k3{grid-template-columns:repeat(3,minmax(0,1fr))}#mxst .mxst-wzg{border:1px solid #e3dcf7;border-radius:14px;margin:8px 0;padding:0 12px}#mxst .mxst-wzg .mxst-wzg{background:#faf8ff;margin:6px 0}#mxst .mxst-wzg .mxst-wzg>summary{min-height:44px;font-size:15px}#mxst .mxst-wzg>summary{display:flex;align-items:center;justify-content:space-between;min-height:48px;cursor:pointer;font-size:16px}#mxst .mxst-wzg>summary em{font-style:normal;font-size:12px;background:#efe9fd;color:#5b34d1;border-radius:10px;padding:2px 8px}#mxst .mxst-kach button.wc{background:linear-gradient(135deg,#7c3aed,#a78bfa)}#mxst .mxst-hilfe{border-left:5px solid #f0646f}#mxst .mxst-kach.k4{grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-top:0}#mxst .mxst-kach.k4 button{min-height:74px;padding:8px 2px}#mxst .mxst-kach.k4 button span{font-size:22px}#mxst .mxst-kach.k4 button b{font-size:12.5px;max-width:100%;overflow-wrap:normal}#mxst .mxst-dw{margin:0;border-top:1px solid #e3ddf7;padding:2px 14px}#mxst .mxst-dw>summary{cursor:pointer;font-weight:800;font-size:15px;color:#14112b;padding:10px 0;list-style:none}#mxst .mxst-dw>summary::-webkit-details-marker{display:none}#mxst .mxst-dw>summary:after{content:"▾";float:right;color:#6b6786}#mxst .mxst-dw[open]>summary:after{content:"▴"}#mxst .mxst-dw.jetzt>summary{color:#5b34d1}
#mxst .mxst-dt{display:grid;grid-template-columns:28px repeat(3,minmax(0,1fr));gap:4px;margin:0 0 10px;align-items:stretch}#mxst .mxst-dt em{font-style:normal;font-size:11.5px;font-weight:800;text-align:center;color:#6b6786}#mxst .mxst-dt b{font-size:13px;align-self:center;color:#14112b}#mxst .mxst-dt span{font-size:12px;line-height:1.2;text-align:center;padding:6px 3px;border-radius:9px;display:flex;align-items:center;justify-content:center;overflow-wrap:anywhere}#mxst .mxst-dt span.m{background:#fff4dc;color:#8a5a00}#mxst .mxst-dt span.mi{background:#e3f0ff;color:#1c4f9c}#mxst .mxst-dt span.a{background:#efe9ff;color:#3d23a8}#mxst .mxst-dt span.x{background:#f6f4fb;color:#b3aecb}
#mxst .mxst-kach.k3{grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-top:-4px}#mxst .mxst-kach.k3 button{min-height:84px;padding:8px 2px}#mxst .mxst-kach.k3 button span{font-size:24px}#mxst .mxst-kach.k3 button b{font-size:13.5px;max-width:100%;overflow-wrap:normal}#mxst .mxst-kach.k3 button small{font-size:11px}#mxst .mxst-kach button.nb{background:linear-gradient(135deg,#c92a2a,#f0646f)}#mxst .mxst-kach button.nv{background:linear-gradient(135deg,#5b34d1,#8b6cf0)}#mxst .mxst-kach button.pm{background:linear-gradient(135deg,#e67700,#f59f00)}#mxst .mxst-kach button.on{border-color:#2a1670;box-shadow:0 0 0 2px #fff inset}
#mxst .mxst-kp{padding:0;overflow:hidden}
#mxst .mxst-kh{padding:14px 16px;font-weight:800;font-size:17px;color:#fff}
#mxst .mxst-kp>div:not(.mxst-kh),#mxst .mxst-kp>p{margin-left:16px;margin-right:16px}
#mxst .mxst-kp>div:last-of-type{margin-bottom:14px}
#mxst .mxst-wt{display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin:0 0 10px}
#mxst .mxst-wt button{min-height:52px;border-radius:12px;border:2px solid transparent;color:#fff;font-size:11px;line-height:1.2;font-weight:600;cursor:pointer;padding:4px 2px;opacity:.55}
#mxst .mxst-wt button b{display:block;font-size:14px}
#mxst .mxst-wt button.on{opacity:1;border-color:#2a1670;box-shadow:0 0 0 2px #fff inset}
#mxst table.mxst-sp{width:100%;border-collapse:separate;border-spacing:3px;table-layout:fixed;font-size:11px;line-height:1.25}
#mxst table.mxst-sp th{font-size:11px;color:#5b34d1;padding:2px;text-align:center}
#mxst table.mxst-sp td{background:#f6f3ff;border-radius:8px;padding:4px;vertical-align:top;height:44px}
#mxst table.mxst-sp td.d{background:#fff;font-weight:800;text-align:center;font-size:12px;padding:4px 0}
#mxst table.mxst-sp td.d small{display:block;font-weight:400;font-size:10px;color:#6b6490}
#mxst table.mxst-sp tr.h td{background:#ece6ff}#mxst table.mxst-sp tr.h td.d{background:#7c4dff;color:#fff}#mxst table.mxst-sp tr.h td.d small{color:#e8e0ff}
#mxst table.mxst-sp tr.v td.d{background:#d9f2e0}
#mxst .mxst-sc{display:block;width:100%;text-align:left;background:none;border:0;padding:2px 0;font-size:11px;line-height:1.25;color:#2a1670;cursor:pointer;font-family:inherit}
#mxst .mxst-sd{background:#f1ecff;border-radius:12px;padding:10px 12px;margin:8px 0 0;font-size:14px;line-height:1.45}
#mxst .mxst-sd ol{margin:4px 0 0 18px;padding:0}
#mxst .mxst-sc[hidden]{display:none}
#mxst .mxst-mk{padding:10px 12px!important}#mxst .mxst-mk>b{font-size:15px;display:block;margin:0 0 6px}
#mxst .mxst-mk .mxst-msel-w{flex-wrap:wrap;gap:6px}#mxst .mxst-mk .mxst-msel{min-height:42px;padding:4px 10px;font-size:15px;flex:1 1 130px}#mxst .mxst-mk .mxst-mstress{flex:2 1 220px}#mxst .mxst-mk .mxst-msel-w .mxst-btn{min-height:42px;padding:0 16px;font-size:15px}
@media (min-width:900px){#mxst{max-width:none}#mxst table.mxst-sp{font-size:13px}#mxst table.mxst-sp th{font-size:13px}#mxst .mxst-sc{font-size:13px}#mxst table.mxst-sp td{height:52px;padding:6px 8px}}
#mxst .mxst-fl{display:flex;flex-wrap:wrap;gap:6px;margin:0 16px 4px}
#mxst .mxst-fl button{min-height:36px;border-radius:18px;border:2px solid #d9cffb;background:#fff;color:#2a1670;font-size:12.5px;font-weight:700;padding:2px 12px;cursor:pointer}
#mxst .mxst-fl button.on{background:#7c4dff;border-color:#7c4dff;color:#fff}
#mxst .mxst-atw{display:none;margin-top:6px}#mxst .mxst-kp[data-f="atem"] .mxst-atw{display:block}#mxst .mxst-kp[data-f="atem"] table.mxst-sp{display:none}
#mxst .mxst-spitze{display:inline-block;margin:0 0 8px;padding:4px 10px;border-radius:99px;background:rgba(255,255,255,.2);font-size:13px}
#mxst .mxst-nav{display:grid;grid-template-columns:1fr 2fr;gap:10px;margin-top:14px}
#mxst .mxst-pb{height:8px;border-radius:99px;background:#e8e2fb;overflow:hidden;margin:6px 0 10px}
#mxst .mxst-pb i{display:block;height:100%;background:linear-gradient(90deg,#7c4dff,#c9a13a);border-radius:99px}
#mxst .mxst-pl{font-size:13px;font-weight:700;color:#5b34d1;margin:0}
#mxst .mxst-q h3{font-size:19px;margin:6px 0 12px}
#mxst label.mxst-o{display:flex;align-items:center;gap:12px;width:100%;min-height:54px;box-sizing:border-box;margin:0 0 8px;padding:10px 14px;border-radius:14px;border:2px solid #d9cffb;background:#fff;font-size:16px;line-height:1.3;cursor:pointer}
#mxst label.mxst-o:has(input:checked){border-color:#7c4dff;background:#f1ecff;font-weight:700}
#mxst label.mxst-o input{flex:0 0 22px;width:22px;height:22px;margin:0}
#mxst .mxst-sl{width:100%;margin:10px 0}
#mxst .mxst-grosz{font-size:42px;font-weight:800;color:#5b34d1;text-align:center;margin:6px 0}
#mxst .mxst-kopf small{display:block;opacity:.9}
#mxst .mxst-satz{display:block;margin:10px 0;padding:10px 14px;border-radius:14px;background:rgba(255,255,255,.16);font-style:italic;font-size:16px}
#mxst .mxst-woche{display:flex;justify-content:space-between;gap:4px;margin:12px 0 0}
#mxst .mxst-woche span{flex:1;text-align:center;font-size:12px}
#mxst .mxst-woche i{display:block;width:26px;height:26px;margin:0 auto 3px;border-radius:50%;border:2px solid rgba(255,255,255,.5);box-sizing:border-box}
#mxst .mxst-woche .v i{background:#fff}
#mxst .mxst-woche .t i{background:rgba(255,255,255,.45)}
#mxst .mxst-woche .h i{border-color:#ffd97a;border-width:3px}
#mxst .mxst-blk{padding:0;overflow:hidden}
#mxst .mxst-bk{display:flex;justify-content:space-between;align-items:center;padding:11px 16px;color:#fff;font-weight:800;font-size:16px}
#mxst .mxst-bk em{font-style:normal;font-size:12px;background:rgba(255,255,255,.28);padding:3px 10px;border-radius:99px}
#mxst .mxst-bk.m{background:linear-gradient(135deg,#e8a33a,#d9710f)}
#mxst .mxst-bk.t{background:linear-gradient(135deg,#3f8ee8,#2f6fd1)}
#mxst .mxst-bk.a{background:linear-gradient(135deg,#4b2fd0,#26307a)}
#mxst .mxst-z{display:flex;gap:12px;align-items:flex-start;padding:12px 14px;border-top:1px solid #efeaff}
#mxst .mxst-z.ok{background:#f1f1f4}#mxst .mxst-z.ok .mxst-ic,#mxst .mxst-z.ok .mxst-zb{opacity:.5;filter:grayscale(1)}
#mxst .mxst-ic{flex:0 0 44px;height:44px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:22px}
#mxst .mxst-zb{flex:1;min-width:0}
#mxst .mxst-zb b{display:block;font-size:16px;line-height:1.25}
#mxst .mxst-zb small{display:block;color:#6b6b80;margin:2px 0 4px}
#mxst .mxst-zb details{margin:4px 0}
#mxst .mxst-zb summary{cursor:pointer;color:#5b34d1;font-weight:700;font-size:14px}
#mxst .mxst-zb ol{margin:6px 0 4px 20px;padding:0;font-size:14px;line-height:1.45}
#mxst .mxst-q2{display:block;margin:6px 0;padding:8px 12px;border-radius:12px;background:#f6f2ff;font-style:italic}
#mxst .mxst-za{display:flex;flex-wrap:wrap;gap:8px;margin-top:6px}
#mxst .mxst-sb{display:inline-flex;align-items:center;min-height:40px;padding:6px 14px;border-radius:99px;border:2px solid #d9cffb;background:#fff;color:#4b2fd0!important;font-weight:700;font-size:14px;cursor:pointer;text-decoration:none!important}
#mxst .mxst-ck{flex:0 0 48px;width:48px;height:48px;border-radius:50%;border:2px solid #b9aaf0;background:#fff;color:#b9aaf0;font-size:22px;font-weight:800;cursor:pointer;padding:0}
#mxst .mxst-z.ok .mxst-ck{background:#1a7a3d;border-color:#1a7a3d;color:#fff}
#mxst .mxst-pl2{flex:0 0 auto;display:flex;flex-direction:column;align-items:center;gap:6px}
#mxst .mxst-pl2 b{font-size:14px}
#mxst .mxst-nb summary{list-style:none;cursor:pointer;font-weight:800;font-size:17px;color:#a02020;display:flex;align-items:center;gap:8px;min-height:44px}
#mxst .mxst-nbk{margin:10px 0;padding:12px 14px;border-radius:14px;background:#fff4f4;border:1px solid #f3caca}
#mxst .mxst-nbk b{display:block;margin-bottom:2px}
#mxst .mxst-bars{display:flex;gap:10px;align-items:flex-end;margin:10px 0;min-height:100px}
#mxst .mxst-bars div{flex:0 0 56px;text-align:center;font-size:12px;line-height:1.25}
#mxst .mxst-bars i{display:block;margin:0 auto 4px;width:34px;background:linear-gradient(180deg,#9b7bff,#7c4dff);border-radius:6px 6px 0 0}
#mxst .mxst-gut{color:#1a7a3d;font-weight:800}
#mxst .mxst-schl{color:#a02020;font-weight:800}
#mxst .mxst-m2{font-size:13px;color:#6b6b80;margin:6px 0 0}
#mxst .mxst-kach.k4{grid-template-columns:repeat(4,minmax(0,1fr));gap:6px}#mxst .mxst-kach.k4 button{min-height:78px;padding:6px 1px}#mxst .mxst-kach.k4 button b{font-size:13px}#mxst .mxst-kach.k4 button small{font-size:10.5px}#mxst .mxst-kach button.hm{background:linear-gradient(135deg,#b8891c,#e0b040)}#mxst .mxst-kach.k4 button{opacity:.82}#mxst .mxst-kach.k4 button.on{opacity:1;border-color:#2a1670}#mxst .mxst-kach.k4 button{min-width:0;overflow:hidden;padding-left:0;padding-right:0}#mxst .mxst-kach.k4 button b{font-size:clamp(9px,2.5vw,12px);letter-spacing:-.3px;white-space:nowrap}#mxst .mxst-kach.k4 button small{font-size:clamp(9.5px,2.6vw,10.5px)}
#mxst .mxst-sk{display:inline-block;margin-right:6px;padding:2px 9px;border-radius:99px;background:#fff3d6;color:#8a5a00!important;font-size:13px}
#mxst .mxst-gs{display:block;width:100%;box-sizing:border-box;min-height:48px;margin:0 0 12px;padding:6px 12px;border-radius:14px;border:2px solid #d9cffb;background:#fff;color:#2a1670;font-size:16px;font-weight:700}#mxst .mxst-bib .mxst-ch{display:none}
#mxst .mxst-tg h3{margin:0 0 2px}#mxst .mxst-tg h5{font-size:17px;font-weight:800;margin:0;padding:13px 16px;background:var(--mxc,#7c4dff);color:#fff}#mxst .mxst-bg{margin:14px 0 0;border-radius:20px;overflow:hidden;border:2px solid var(--mxc,#7c4dff);background:#f6f4fd}#mxst .mxst-bg .mxst-ug{padding:12px}#mxst .mxst-uk.ok{background:#8b88a0;box-shadow:none}#mxst .mxst-uk.ok b,#mxst .mxst-uk.ok small{background:#8b88a0;color:#f1f0f6}#mxst .mxst-uk.ok span{filter:grayscale(1);opacity:.45}#mxst .mxst-uk.ok em{background:rgba(60,56,90,.45)}#mxst .mxst-uk.ok::after{content:"✓";background:#1a7a3d;color:#fff;font-size:15px;font-weight:800}#mxst .mxst-uk.jz{box-shadow:0 0 0 3px #e0b040}
#mxst .mxst-td .mxst-ub{padding:6px 4px 0}#mxst .mxst-td .mxst-z{border-top:0}#mxst .mxst-us .mxst-btn.zw{margin-top:8px}
@media (min-width:700px){#mxst .mxst-gs{display:none}#mxst .mxst-bib .mxst-ch{display:flex;flex-wrap:wrap;overflow:visible}}
#mxst .mxst-wr.gr{width:150px;height:150px;flex:none;margin:6px auto 8px}#mxst .mxst-wr.gr b{font-size:46px}#mxst .mxst-wr.gr small{font-size:13px}#mxst .mxst-fs{text-align:center;font-size:19px;margin:0}
#mxst .mxst-f2,#mxst .mxst-f3{display:grid;grid-template-columns:1fr 1fr;gap:10px}#mxst .mxst-f3{grid-template-columns:repeat(3,minmax(0,1fr))}#mxst .mxst-f2 div,#mxst .mxst-f3 div{background:#f6f2ff;border:1px solid #e3ddf7;border-radius:16px;padding:14px 6px;text-align:center}#mxst .mxst-f2 b,#mxst .mxst-f3 b{display:block;font-size:22px;color:#2a1670}#mxst .mxst-f2 small,#mxst .mxst-f3 small{display:block;font-size:13px;color:#6b6786;margin-top:2px}
#mxst .mxst-fr ol{margin:8px 0 0 20px;padding:0;font-size:16px;line-height:1.5}#mxst .mxst-fr p{margin:0 0 12px}
#mxst .mxst-fh{display:flex;align-items:center;gap:10px;margin:0 0 10px}
#mxst .mxst-fh .mxst-pb{flex:1;height:6px;margin:0}
#mxst .mxst-zu{flex:0 0 44px;width:44px;height:44px;border-radius:50%;border:0;background:#f1ecff;color:#4b2fd0;font-size:26px;font-weight:800;line-height:1;cursor:pointer;padding:0 0 4px}
#mxst .mxst-fh .mxst-pl{flex:0 0 auto;min-width:40px;text-align:right;font-size:12px}
#mxst .mxst-q h3{font-size:21px;line-height:1.25}
#mxst .mxst-qh{font-size:14.5px;line-height:1.4;color:#6b6786;margin:-6px 0 14px}
#mxst-form label.mxst-o{position:relative;min-height:58px;border-radius:16px;background:#faf8ff;font-weight:600;padding-right:46px}
#mxst-form label.mxst-o input{position:absolute;opacity:0;pointer-events:none;width:1px;height:1px}
#mxst-form label.mxst-o:has(input:checked)::after{content:"✓";position:absolute;right:14px;top:50%;margin-top:-12px;width:24px;height:24px;border-radius:50%;background:#7c4dff;color:#fff;font-size:14px;line-height:24px;text-align:center}
#mxst-form .mxst-nav{grid-template-columns:1fr}
#mxst .mxst-calc{text-align:center;padding:34px 18px;background:linear-gradient(135deg,#2a1670,#5b34d1);border:0}
#mxst .mxst-calc,#mxst .mxst-calc *{color:#fff}
#mxst .mxst-cs{font-size:54px;line-height:1;animation:mxst-pu 1.6s ease-in-out infinite}
@keyframes mxst-pu{0%,100%{transform:scale(1)}50%{transform:scale(1.14)}}
#mxst .mxst-calc h3{font-size:21px;margin:14px 0 16px}
#mxst .mxst-calc ul{list-style:none;margin:0 auto;padding:0;max-width:320px;text-align:left}
#mxst .mxst-calc li{margin:0 0 10px;padding-left:32px;position:relative;opacity:.55;font-size:15.5px;transition:opacity .3s}
#mxst .mxst-calc li::before{content:"⏳";position:absolute;left:0}
#mxst .mxst-calc li.ok{opacity:1;font-weight:700}
#mxst .mxst-calc li.ok::before{content:"✅"}
#mxst .mxst-wert{display:flex;align-items:center;gap:14px}
#mxst .mxst-wert h3{font-size:16px;margin:0 0 2px;color:#5b34d1}
#mxst .mxst-wr{flex:0 0 92px;width:92px;height:92px;border-radius:50%;display:flex;flex-direction:column;align-items:center;justify-content:center;background:radial-gradient(closest-side,#fff 78%,transparent 79%),conic-gradient(var(--c) calc(var(--p)*1%),#ece6ff 0)}
#mxst .mxst-wr b{font-size:30px;line-height:1;color:#2a1670}
#mxst .mxst-wr small{font-size:11px;color:#6b6786}
#mxst .mxst-su{width:100%;box-sizing:border-box;min-height:48px;border-radius:14px;border:2px solid #d9cffb;background:#faf8ff;padding:6px 14px;font-size:16px;margin:0 0 10px}
#mxst .mxst-ch{display:flex;gap:8px;overflow-x:auto;padding:0 0 10px;-webkit-overflow-scrolling:touch;scrollbar-width:none}
#mxst .mxst-ch::-webkit-scrollbar,#mxst .mxst-rs::-webkit-scrollbar{display:none}
#mxst .mxst-ch button{flex:0 0 auto;min-height:42px;padding:4px 16px;border-radius:99px;border:2px solid #d9cffb;background:#fff;color:#2a1670;font-size:14px;font-weight:700;cursor:pointer;white-space:nowrap;font-family:inherit}
#mxst .mxst-ch button.on{background:#5b34d1;border-color:#5b34d1;color:#fff}
#mxst .mxst-row{margin:0 0 16px}
#mxst .mxst-rh{display:flex;justify-content:space-between;align-items:center;gap:8px;margin:0 0 8px}
#mxst .mxst-rh b{font-size:17px;line-height:1.2;color:#2a1670}
#mxst .mxst-rh button{flex:0 0 auto;min-height:40px;border:0;background:none;color:#5b34d1;font-weight:700;font-size:13.5px;cursor:pointer;padding:0 2px;font-family:inherit}
#mxst .mxst-rs{display:flex;gap:10px;overflow-x:auto;scroll-snap-type:x proximity;-webkit-overflow-scrolling:touch;scrollbar-width:none}
#mxst .mxst-rs .mxst-uk{flex:0 0 46%;scroll-snap-align:start}
#mxst .mxst-row.auf .mxst-rs,#mxst .mxst-ug{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;overflow:visible}
#mxst .mxst-grp h5{font-size:16px;margin:14px 0 6px;color:#2a1670}
#mxst .mxst-uk,#mxst .mxst-uh{position:relative;display:flex;flex-direction:column;align-items:stretch;box-sizing:border-box;min-width:0;padding:0;border:0;overflow:hidden;text-align:left;font-family:inherit;color:#fff;background:#241457}
#mxst .mxst-uk{aspect-ratio:1/1.18;border-radius:18px;cursor:pointer;box-shadow:0 2px 8px rgba(36,20,87,.18)}
.mxst-ao{position:fixed;left:0;top:0;right:0;bottom:0;z-index:999999;background:#0b0720;overflow-y:auto;-webkit-overflow-scrolling:touch}.mxst-ai{max-width:560px;margin:0 auto;padding:12px 12px 28px}.mxst-ao .mxst-ax{display:block;margin:0 0 10px auto;min-height:44px;padding:0 18px;border-radius:99px;border:1px solid rgba(255,255,255,.4)!important;background:rgba(255,255,255,.1)!important;color:#fff!important;font-size:15px;font-weight:700;cursor:pointer;box-shadow:none!important}.mxst-ao .mxst-al{color:#fff;text-align:center;padding:60px 0;font-size:16px}.mxst-ao #mxat-start{display:none!important}.mxst-ao .mxat-buehne{border:0;padding-top:8px}
#mxst a.mxst-uk{text-decoration:none!important}
#mxst .mxst-uk b,#mxst .mxst-uh b{order:1;display:flex;align-items:center;box-sizing:border-box;height:54px;padding:6px 10px;background:#241457;color:#fff;font-size:14px;font-weight:800;line-height:1.2;overflow:hidden}
#mxst .mxst-uk span,#mxst .mxst-uh span{order:2;flex:1 1 auto;min-height:0;display:block;font-size:0;line-height:0;background-color:var(--c);background-size:cover;background-position:center}
#mxst .mxst-uk small,#mxst .mxst-uh small{order:3;display:block;box-sizing:border-box;padding:8px 40px 8px 10px;background:#241457;color:#fff;font-size:12.5px;font-weight:600;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
#mxst .mxst-uk em,#mxst .mxst-uh em{position:absolute;top:61px;left:7px;z-index:1;font-style:normal;font-size:10.5px;font-weight:700;line-height:1;padding:4px 8px;border-radius:99px;background:rgba(20,12,60,.6);color:#fff}
#mxst .mxst-uk::after{content:"▶";position:absolute;right:7px;bottom:4px;width:26px;height:26px;border-radius:50%;background:#e0b040;color:#241457;font-size:10px;line-height:26px;text-align:center}
#mxst .mxst-ud{position:fixed;top:0;left:0;right:0;bottom:0;z-index:999999;display:flex;align-items:flex-end;justify-content:center;background:rgba(20,12,60,.6)}
#mxst .mxst-us{box-sizing:border-box;width:100%;max-width:560px;max-height:88vh;overflow:auto;background:#fff;border-radius:22px 22px 0 0;padding:0 0 calc(84px + env(safe-area-inset-bottom))}
#mxst .mxst-uh b{height:auto;min-height:54px;padding:12px 16px;font-size:19px}
#mxst .mxst-uh span{flex:0 0 170px;height:170px}
#mxst .mxst-uh small{font-size:14px;padding:10px 16px}
#mxst .mxst-uh em{display:none}
#mxst .mxst-ub{padding:14px 18px 4px}
#mxst .mxst-ub ol{margin:0 0 0 20px;padding:0;font-size:16px;line-height:1.5}
#mxst .mxst-ub li{margin:0 0 8px}
#mxst .mxst-uw{margin:0 0 10px;color:#c2255c;font-weight:700;font-size:14px}
#mxst .mxst-gt{margin:0 0 12px;font-size:16px;line-height:1.5}#mxst .mxst-gp{margin:0 0 6px}#mxst .mxst-gv{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:0 0 10px}#mxst .mxst-gv button{min-height:46px;border-radius:12px;border:2px solid #4b2fd0;background:#fff;color:#4b2fd0;font-weight:700;font-size:15px;cursor:pointer}#mxst .mxst-gv button.on{background:#4b2fd0;color:#fff}#mxst .mxst-au{display:block;width:100%;height:48px;margin:0 0 8px}#mxst .mxst-z.gm{flex-wrap:wrap}#mxst .mxst-z.gm .mxst-gz{flex:0 0 100%;margin-top:12px}
#mxst .mxst-us .mxst-btn{width:calc(100% - 36px);margin:6px 18px 0}
@media (min-width:700px){#mxst .mxst-ud{align-items:center}#mxst .mxst-us{border-radius:22px;padding-bottom:18px}#mxst .mxst-row.auf .mxst-rs,#mxst .mxst-ug{grid-template-columns:repeat(4,minmax(0,1fr))}#mxst .mxst-rs .mxst-uk{flex-basis:190px}#mxst .mxst-chk{max-width:640px;margin-left:auto;margin-right:auto}}
</style>
HTML;
}

function mxst_intro_html() {
	$h = '<div class="mxst-card mxst-hero"><h3>🧘 Ruhepol</h3><p style="margin:0 0 10px;font-size:17px"><b>In 4 Wochen vom Überlebensmodus zurück in Ruhe und Gelassenheit.</b></p>'
		. '<div class="mxst-vorteile"><div><span>🫀</span>Nervensystem beruhigen</div><div><span>🧠</span>Daueralarm und Gedanken lösen</div><div><span>💪</span>Körper entspannen, Energie tanken</div><div><span>🌟</span>Gelassener in allen Lebensbereichen</div></div>'
		. '<p style="margin:10px 0 0;font-size:14px;opacity:.95">Mit kleinen Übungen, die in deinen Alltag passen: Atmen, Bewegung, Sätze, Nervensystem und deine Lebensbereiche. Ein paar Minuten am Tag.</p>'
		. '<div class="mxst-schritte"><div><b>📝</b>1. Check<br>3 Minuten</div><div><b>🗓</b>2. Dein Plan<br>persönlich für dich</div><div><b>✅</b>3. Täglich<br>kurz abhaken</div></div>'
		. '<button type="button" class="mxst-btn" data-a="start">Los geht’s: Check starten</button></div>';

	return $h;
}

function mxst_form_html() {
	$B = mxsb_bereiche();
	$h = '<div class="mxst-card mxst-chk" id="mxst-form" hidden><div class="mxst-fh"><button type="button" class="mxst-zu" data-a="zu" style="visibility:hidden" aria-label="Zurück">‹</button><div class="mxst-pb"><i style="width:3%"></i></div><span class="mxst-pl">1</span></div>';
	$h .= '<div class="mxst-q" data-k="bereiche" data-t="r"><h3>Welche Lebensbereiche belasten dich am meisten?</h3><p class="mxst-qh">Tippe 1 bis 5 an, der wichtigste zuerst. Die Zahl zeigt die Reihenfolge.</p><div class="mxst-rk">';
	foreach ( $B as $k => $b ) {
		$h .= '<button type="button" data-a="rk" data-b="' . esc_attr( $k ) . '"><span style="font-size:22px">' . esc_html( $b[1] ) . '</span><span>' . esc_html( $b[0] ) . '</span></button>';
	}
	$h .= '</div></div>';
	foreach ( $B as $k => $b ) {
		$h .= '<div class="mxst-q" data-k="fo_' . esc_attr( $k ) . '" data-t="fo" data-b="' . esc_attr( $k ) . '" hidden><h3>' . esc_html( $b[1] . ' ' . $b[3] ) . '</h3><p class="mxst-qh">Mehrere möglich.</p>';
		foreach ( $b[4] as $v => $o ) {
			$h .= '<label class="mxst-o"><input type="checkbox" class="mxst-f" data-k="fo_' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '"><span>' . esc_html( $o[0] ) . '</span></label>';
		}
		$h .= '</div>';
	}
	$h .= '<div class="mxst-q" data-k="rt" data-t="rt" hidden><h3>Wie stark belastet dich jeder Bereich gerade?</h3><p class="mxst-qh">1 = gar nicht, 10 = sehr stark</p>';
	foreach ( $B as $k => $b ) {
		$h .= '<div data-b="' . esc_attr( $k ) . '" hidden><p style="margin:12px 0 0;display:flex;justify-content:space-between"><b>' . esc_html( $b[1] . ' ' . $b[0] ) . '</b><b id="mxst-r-' . esc_attr( $k ) . '-v" style="color:#5b34d1;font-size:20px">5</b></p><input type="range" class="mxst-sl mxst-r" min="1" max="10" step="1" value="5" data-b="' . esc_attr( $k ) . '" data-o="mxst-r-' . esc_attr( $k ) . '-v"></div>';
	}
	$h .= '</div>';
	foreach ( mxst_fragen_alle() as $k => $q ) {
		$hw = trim( (string) ( $q[3] ?? '' ) . ( 'm' === $q[1] ? ' Mehrere möglich.' : '' ) );
		$h .= '<div class="mxst-q" data-k="' . esc_attr( $k ) . '" data-t="' . esc_attr( $q[1] ) . '" hidden><h3>' . esc_html( $q[0] ) . '</h3>' . ( '' !== $hw ? '<p class="mxst-qh">' . esc_html( $hw ) . '</p>' : '' );
		foreach ( $q[2] as $v => $t ) {
			$h .= '<label class="mxst-o"><input type="' . ( 'm' === $q[1] ? 'checkbox' : 'radio' ) . '" name="mxst-' . esc_attr( $k ) . '" class="mxst-f" data-k="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '"><span>' . esc_html( $t ) . '</span></label>';
		}
		$h .= '</div>';
	}
	$h .= '<div class="mxst-q" data-k="pss" data-t="p" hidden><h3>Wie war die letzte Woche?</h3>';
	foreach ( mxsb_pss() as $i => $q ) {
		$h .= '<p style="margin:12px 0 6px"><b>' . esc_html( $q ) . '</b></p><div class="mxst-lik">';
		foreach ( mxsb_pss_stufen() as $v => $t ) {
			$h .= '<label><input type="radio" name="mxst-p' . $i . '" class="mxst-p" data-i="' . $i . '" value="' . $v . '"><span>' . esc_html( $t ) . '</span></label>';
		}
		$h .= '</div>';
	}
	$h .= '</div><p class="mxst-m2" id="mxst-m"></p><div class="mxst-nav"><button type="button" class="mxst-btn" data-a="weiter">Weiter</button><button type="button" class="mxst-btn" data-a="plan" hidden>✨ Meinen Ruhepol-Wert und Plan zeigen</button></div></div>';
	$h .= '<div class="mxst-card mxst-calc" id="mxst-calc" hidden><div class="mxst-cs">🧘</div><h3>Dein Ruhepol-Wert wird berechnet</h3><ul><li>Körpersignale auswerten</li><li>Muster in deinen Antworten erkennen</li><li>Balance deines Nervensystems einschätzen</li><li>Deinen persönlichen Plan schreiben</li></ul></div>';

	return $h;
}

function mxst_tag_html( $z, $d, $jetzt ) {
	$S = mxsb_saeulen();
	$B = mxsb_bereiche();
	$bi = mxst_bilder();
	$bw = mxst_profil( (array) ( $d['f'] ?? array() ) )['bw'];
	$zeit = array( 'm' => '🌅 Morgens', 't' => '☀️ Tagsüber', 'a' => '🌙 Abends' );
	$grp = array(); $gcol = array();
	$tpl = '';
	foreach ( array( 'm', 't', 'a' ) as $b ) {
		foreach ( (array) ( $z['bl'][ $b ] ?? array() ) as $r ) {
			$x = $r['ex'];
			$typ = $r['typ'];
			$id = (string) ( $r['id'] ?? '' );
			$g = 'atem' === $typ ? 'at' : ( 'gm' === $typ ? 'gm' : $x[0] );
			$s = $S[ $x[0] ] ?? array( 'Übung', '•', '#7c4dff' );
			$ic = 'atem' === $typ ? '🌬' : ( 'pm' === $typ ? '⚡' : ( 'med' === $typ ? '🧘' : ( 'gm' === $typ ? '🎧' : $s[1] ) ) );
			$col = 'atem' === $typ ? '#1f8fb5' : ( 'gm' === $typ ? '#4b2fd0' : $s[2] );
			$gcol[ $g ] = $col;
			$lb = (string) ( $x[10]['b'] ?? '' );
			$bk = 'atem' === $typ ? 'at1' : ( ( 'pm' === $typ ? 'pm' : ( isset( $B[ $lb ] ) ? 'lb' : $x[0] ) ) . ( 1 + ( abs( crc32( $id ) ) % 2 ) ) );
			if ( 'gm' === $typ ) {
				$bk = 'md1';
			}
			if ( '' !== $id && isset( $bi[ 'u_' . $id ] ) ) {
				$bk = 'u_' . $id;
			}
			$ti = 'pm' === $typ ? preg_replace( '/^Powermove( im Sitzen)?: /', '', $x[1] ) : preg_replace( '/^Atemübung: /', '', $x[1] );
			$sub = 'pm' === $typ ? (int) $r['n'] . ' von ' . (int) $r['ziel'] : ( 'atem' === $typ ? 'Atemball' : $x[2] );
			$grp[ $g ][] = '<button type="button" class="mxst-uk bg-' . esc_attr( $bk ) . ( isset( $bi[ $bk ] ) ? ' hat' : '' ) . ( $r['ok'] ? ' ok' : '' ) . ( $b === $jetzt && ! $r['ok'] ? ' jz' : '' ) . '" style="--c:' . esc_attr( $col ) . '" data-a="tx" data-k="' . esc_attr( $r['key'] ) . '"><em>' . $zeit[ $b ] . '</em><span>' . $ic . '</span><b>' . esc_html( $ti ) . '</b><small>' . ( $r['ok'] ? '✓ erledigt' : '🕒 ' . esc_html( $sub ) ) . '</small></button>';
			$tpl .= '<template data-k="' . esc_attr( $r['key'] ) . '">' . mxst_zeile_html( $r, $d + array( 'bw' => $bw ) ) . '</template>';
		}
	}
	if ( ! $grp ) {
		return '';
	}
	$name = array( 'at' => '🌬 Atmen', 'gm' => '🎧 Meditation' );
	foreach ( $S as $k => $sx ) {
		$name[ $k ] = $sx[1] . ' ' . $sx[0];
	}
	$h = '<div class="mxst-card mxst-tg"><h3>Dein Tag</h3>';
	foreach ( array( 'n', 'at', 'gm', 'k', 'm', 'e', 's', 'r', 'h' ) as $g ) {
		if ( ! empty( $grp[ $g ] ) ) {
			$h .= '<div class="mxst-bg" style="--mxc:' . esc_attr( $gcol[ $g ] ?? '#7c4dff' ) . '"><h5>' . esc_html( $name[ $g ] ) . '</h5><div class="mxst-ug">' . implode( '', $grp[ $g ] ) . '</div></div>';
		}
	}

	return $h . '<div hidden>' . $tpl . '</div><div class="mxst-ud mxst-td" data-a="uz" hidden><div class="mxst-us" data-a="no"><div class="mxst-ub"></div><button type="button" class="mxst-btn zw" data-a="uz">Schließen</button></div></div></div>';
}

function mxst_zeile_html( $r, $a ) {
	$S = mxsb_saeulen();
	$x = $r['ex'];
	$s = $S[ $x[0] ] ?? array( '', '•', '#7c4dff', '' );
	$typ = $r['typ'];
	$key = esc_attr( $r['key'] );
	$icon = 'atem' === $typ ? '🌬' : ( 'pm' === $typ ? '⚡' : ( 'med' === $typ ? '🧘' : ( 'gm' === $typ ? '🎧' : $s[1] ) ) );
	$farbe = 'atem' === $typ ? '#3b6fd1' : ( 'pm' === $typ ? '#e8590c' : ( 'gm' === $typ ? '#4b2fd0' : $s[2] ) );
	$meta = 'atem' === $typ ? 'Aus deinem Atem-Wochenplan' : ( 'gm' === $typ ? esc_html( $x[2] ) . ' · Gesprochene Meditation' : ( 'pm' === $typ ? '<b>' . esc_html( mxsb_pm_vorgabe( (string) ( $r['id'] ?? '' ), (int) ( $a['bw'] ?? 2 ) ) ) . '</b> · ' . esc_html( $s[0] ) : esc_html( $x[2] . ' · ' . $s[0] ) ) );
	$h = '<div class="mxst-z' . ( $r['ok'] ? ' ok' : '' ) . ( 'gm' === $typ ? ' gm' : '' ) . '"><div class="mxst-ic" style="background:' . esc_attr( $farbe ) . '22">' . $icon . '</div><div class="mxst-zb"><b>' . esc_html( $x[1] ) . '</b><small>' . $meta . '</small>';
	if ( ! empty( $r['satz'] ) ) {
		$h .= '<span class="mxst-q2">„' . esc_html( $r['satz'] ) . '“</span>';
	}
	if ( 'gm' !== $typ && $x[7] ) {
		$h .= '<details><summary>So geht’s</summary><ol>';
		foreach ( $x[7] as $st ) {
			$h .= '<li>' . esc_html( $st ) . '</li>';
		}
		$h .= '</ol></details>';
	}
	$h .= '<div class="mxst-za">';
	if ( ! empty( $r['link'] ) ) {
		$h .= '<a class="mxst-sb" href="' . esc_url( $r['link'] ) . '">' . ( 'atem' === $typ ? 'Starten ›' : ( 'med' === $typ ? 'Meditation öffnen ›' : 'Logbuch öffnen ›' ) ) . '</a>';
	}
	if ( 'atem' === $typ ) {
		$h .= '<a class="mxst-sb" href="' . esc_url( $r['link'] ) . '">Plan ändern</a>';
	} elseif ( in_array( $typ, array( 'u', 'pm' ), true ) ) {
		$h .= '<button type="button" class="mxst-sb" data-a="swap" data-k="' . $key . '">⟳ Andere</button>';
	}
	$h .= '</div></div>';
	if ( 'pm' === $typ ) {
		$h .= '<div class="mxst-pl2"><button type="button" class="mxst-ck" data-a="pm" data-v="1" aria-label="Einen Powermove eintragen">+1</button><b>' . (int) $r['n'] . ' / ' . (int) $r['ziel'] . '</b>' . ( $r['n'] > 0 ? '<button type="button" class="mxst-sb" style="min-height:32px;padding:2px 10px" data-a="pm" data-v="-1" aria-label="Einen zurücknehmen">−1</button>' : '' ) . '</div>';
	} else {
		$h .= '<button type="button" class="mxst-ck" data-a="done" data-k="' . $key . '" aria-label="Erledigt">✓</button>';
	}
	if ( 'gm' === $typ ) { // Abspielen über die ganze Breite unter der Zeile
		$h .= '<div class="mxst-gz">' . mxst_gm_player( (string) ( $x[10]['gm'] ?? '' ) ) . '</div>';
	}

	return $h . '</div>';
}

// Werkzeugkasten: alles, was zur Auswahl steht, nach Gruppen. Nur Dinge, die zu Bewegungslevel und Einschränkungen passen.
function mxst_wz_ok( $id, $x, $p ) {
	return 'satz' !== $x[8];
}

// Hinweis, wenn eine Übung nicht zu Bewegungslevel oder Einschränkungen passt (sie bleibt sichtbar, du entscheidest)
function mxst_wz_hinweis( $id, $x, $p ) {
	$zu = $x[10] ?? array();
	$o = array();
	$nm = array( 'knie' => 'Knie', 'ruecken' => 'Rücken', 'gelenke' => 'Gelenke', 'kreislauf' => 'Kreislauf', 'schulter' => 'Schulter' );
	if ( (int) ( $zu['bw'] ?? 0 ) > $p['bw'] ) {
		$o[] = 'intensiver als dein Bewegungslevel';
	}
	foreach ( (array) ( $zu['ex'] ?? array() ) as $l ) {
		if ( in_array( $l, $p['lim'], true ) ) {
			$o[] = 'belastet ' . ( $nm[ $l ] ?? $l );
		}
	}
	if ( in_array( 'kreislauf', $p['lim'], true ) && in_array( $id, array( 'kalt', 'wasser', 'n_tauch', 'n_nackentuch' ), true ) ) {
		$o[] = 'kalt: nicht gut für den Kreislauf';
	}

	return $o ? 'Achtung: ' . implode( ', ', array_unique( $o ) ) : '';
}

// Gezeichnete Landschaften als Standardbild je Kachelgruppe: Schlüssel => array( Himmel oben, Himmel unten, Gestirn-Farbe, x, y, Radius, Art, Farbe hinten, Farbe vorn )
function mxst_szenen() {
	return array(
		'n1' => array( '#2a1670', '#e58fb0', '#ffe9a8', 150, 78, 16, 'see', '#3b2a7a', '#1c1447' ), 'n2' => array( '#1c1447', '#b06ab3', '#ffd9a0', 60, 82, 15, 'meer', '#3a2b85', '#150f38' ),
		'k1' => array( '#5b2a86', '#f7a65a', '#fff0b3', 100, 70, 18, 'wald', '#7a3a6a', '#2a1440' ), 'k2' => array( '#3f2b96', '#f9b384', '#fff3c4', 160, 80, 16, 'meer', '#5a3a9a', '#241457' ),
		'm1' => array( '#0f0c29', '#4b2fd0', '#f4f0ff', 150, 40, 11, 'nacht', '#2a1f66', '#120d33' ), 'm2' => array( '#4b3fa0', '#d9c6f5', '#ffffff', 70, 60, 14, 'baum', '#5d4bb5', '#2b1b6e' ),
		'e1' => array( '#7b2d6b', '#ffb199', '#fff0c9', 140, 74, 17, 'wiese', '#b0457f', '#5a1f55' ), 'e2' => array( '#5a1f6e', '#ff9eb5', '#ffe6b0', 100, 80, 16, 'see', '#8a3a7d', '#35103f' ),
		's1' => array( '#3d2a7a', '#f6c445', '#fff7d6', 100, 62, 20, 'berg', '#6a4a8f', '#2b1b55' ), 's2' => array( '#6b3f1d', '#f6c445', '#fff3c0', 150, 66, 18, 'baum', '#9a6a2a', '#3d2410' ),
		'r1' => array( '#0b1033', '#274690', '#f2f5ff', 140, 44, 14, 'nacht', '#1b2a66', '#0a0f2e' ), 'r2' => array( '#1a2a6c', '#7b6bd6', '#ffe9c2', 55, 78, 15, 'see', '#2c3c8a', '#101a4a' ),
		'h1' => array( '#1f4037', '#99f2c8', '#fffbe0', 150, 52, 15, 'berg', '#2f6b58', '#143029' ), 'h2' => array( '#2b5876', '#a8e6cf', '#ffffff', 60, 50, 13, 'huegel', '#3b7a6a', '#1a4038' ),
		'pm1' => array( '#8e2de2', '#ff8a4c', '#fff1b8', 100, 84, 22, 'berg', '#a8456a', '#4a1650' ), 'pm2' => array( '#c2410c', '#fbbf24', '#fff7d1', 150, 76, 20, 'meer', '#b8552a', '#5a1f10' ),
		'lb1' => array( '#3a2a7a', '#f2b880', '#ffe9b0', 55, 72, 15, 'wald', '#5a3f8f', '#221447' ), 'lb2' => array( '#4b2fd0', '#f6c445', '#fff5cc', 100, 78, 17, 'see', '#5d46b8', '#241457' ),
		'at1' => array( '#0e6ba8', '#a8e0f0', '#ffffff', 150, 46, 13, 'meer', '#1f8fb5', '#0b4a70' ), 'md1' => array( '#2a1670', '#8b6cf0', '#f6efc8', 100, 58, 17, 'see', '#4b2fd0', '#1c1447' ),
	);
}
function mxst_szene_svg( $z ) {
	list( $h1, $h2, $oc, $ox, $oy, $or, $art, $f1, $f2 ) = $z;
	$s = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 140" preserveAspectRatio="xMidYMid slice"><defs><linearGradient id="g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' . $h1 . '"/><stop offset="1" stop-color="' . $h2 . '"/></linearGradient></defs><rect width="200" height="140" fill="url(#g)"/>';
	if ( 'nacht' === $art ) {
		foreach ( array( array( 20, 18 ), array( 48, 34 ), array( 75, 12 ), array( 104, 28 ), array( 126, 14 ), array( 178, 22 ), array( 188, 52 ), array( 34, 58 ), array( 88, 50 ), array( 112, 62 ) ) as $p ) { $s .= '<circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="1.1" fill="#fff" opacity=".85"/>'; }
	}
	$s .= '<circle cx="' . $ox . '" cy="' . $oy . '" r="' . ( $or * 2.2 ) . '" fill="' . $oc . '" opacity=".16"/><circle cx="' . $ox . '" cy="' . $oy . '" r="' . $or . '" fill="' . $oc . '"/>';
	$hg = '<path d="M0 104 Q50 74 100 98 T200 88 V140 H0Z" fill="' . $f1 . '"/><path d="M0 122 Q60 96 120 118 T200 110 V140 H0Z" fill="' . $f2 . '"/>';
	if ( 'see' === $art ) {
		$s .= '<path d="M0 96 L28 72 L52 88 L84 58 L116 86 L142 68 L172 90 L200 74 V100 H0Z" fill="' . $f1 . '"/><rect y="99" width="200" height="41" fill="' . $f2 . '"/><ellipse cx="' . $ox . '" cy="112" rx="' . $or . '" ry="2.6" fill="' . $oc . '" opacity=".55"/><ellipse cx="' . $ox . '" cy="121" rx="' . ( $or * .7 ) . '" ry="1.8" fill="' . $oc . '" opacity=".35"/><ellipse cx="' . $ox . '" cy="129" rx="' . ( $or * .45 ) . '" ry="1.4" fill="' . $oc . '" opacity=".22"/>';
	} elseif ( 'meer' === $art ) {
		$s .= '<rect y="92" width="200" height="48" fill="' . $f1 . '"/><ellipse cx="' . $ox . '" cy="98" rx="' . ( $or * 1.2 ) . '" ry="2.4" fill="' . $oc . '" opacity=".5"/><path d="M0 106 Q25 101 50 106 T100 106 T150 106 T200 106" fill="none" stroke="#fff" stroke-opacity=".35" stroke-width="1.4"/><path d="M0 116 Q25 111 50 116 T100 116 T150 116 T200 116" fill="none" stroke="#fff" stroke-opacity=".22" stroke-width="1.4"/><path d="M0 130 Q60 118 120 131 T200 124 V140 H0Z" fill="' . $f2 . '"/>';
	} elseif ( 'berg' === $art ) {
		$s .= '<path d="M0 112 L44 62 L70 88 L110 42 L150 92 L176 72 L200 96 V140 H0Z" fill="' . $f1 . '"/><path d="M110 42 L123 58 L113 54 L105 61 L98 56Z" fill="#fff" opacity=".85"/><path d="M44 62 L53 73 L45 71 L38 75Z" fill="#fff" opacity=".7"/><path d="M0 124 Q60 104 120 122 T200 114 V140 H0Z" fill="' . $f2 . '"/>';
	} elseif ( 'wald' === $art ) {
		$s .= '<path d="M0 108 Q50 86 100 104 T200 96 V140 H0Z" fill="' . $f1 . '"/>';
		foreach ( array( array( 14, 34 ), array( 40, 46 ), array( 66, 30 ), array( 132, 42 ), array( 160, 32 ), array( 186, 48 ) ) as $t ) { $s .= '<path d="M' . ( $t[0] - 11 ) . ' 126 L' . $t[0] . ' ' . ( 126 - $t[1] ) . ' L' . ( $t[0] + 11 ) . ' 126Z" fill="' . $f2 . '"/>'; }
		$s .= '<rect y="124" width="200" height="16" fill="' . $f2 . '"/>';
	} elseif ( 'baum' === $art ) {
		$s .= '<path d="M0 118 Q70 86 140 110 T200 104 V140 H0Z" fill="' . $f2 . '"/><rect x="118" y="78" width="5" height="30" fill="' . $f2 . '"/><circle cx="120" cy="68" r="17" fill="' . $f1 . '"/><circle cx="106" cy="76" r="12" fill="' . $f1 . '"/><circle cx="134" cy="76" r="12" fill="' . $f1 . '"/>';
	} else {
		$s .= $hg;
		if ( 'wiese' === $art ) {
			foreach ( array( array( 22, 126, '#ffd6e8' ), array( 46, 131, '#fff0b3' ), array( 78, 127, '#ffd6e8' ), array( 108, 132, '#ffffff' ), array( 138, 125, '#fff0b3' ), array( 170, 130, '#ffd6e8' ), array( 190, 124, '#ffffff' ) ) as $b ) { $s .= '<circle cx="' . $b[0] . '" cy="' . $b[1] . '" r="2.4" fill="' . $b[2] . '"/>'; }
		}
	}

	return $s . '</svg>';
}
// Bilder der Kacheln: gezeichnete Landschaft als Standard, eigene Bilder (img/ruhepol oder Mediathek) ersetzen sie
function mxst_bild_css() {
	$css = '';
	foreach ( mxst_szenen() as $k => $z ) {
		$css .= '#mxst .bg-' . $k . ' span{background-image:url("data:image/svg+xml,' . rawurlencode( mxst_szene_svg( $z ) ) . '")}';
	}
	foreach ( mxst_bilder() as $k => $u ) {
		$k = preg_replace( '/[^a-z0-9_]/', '', (string) $k );
		$css .= '#mxst .bg-' . $k . ' span{background-image:url("' . esc_url( $u ) . '")}';
	}

	return '<style>' . $css . '</style>';
}

// Eigene Kachelbilder: Dateien in img/ruhepol/<kennung>.jpg oder Bilder der Mediathek mit dem Namen "ruhepol-<kennung>". Ohne Bild: Farbkachel mit Symbol.
function mxst_bilder() {
	static $b = null;
	if ( null !== $b ) {
		return $b;
	}
	$b = array();
	if ( defined( 'MXC_DIR' ) && defined( 'MXC_FILE' ) && function_exists( 'plugins_url' ) ) {
		foreach ( (array) glob( MXC_DIR . 'img/ruhepol/*.jpg' ) as $f ) {
			$b[ basename( $f, '.jpg' ) ] = plugins_url( 'img/ruhepol/' . basename( $f ), MXC_FILE );
		}
	}
	if ( function_exists( 'get_posts' ) && function_exists( 'wp_get_attachment_image_url' ) ) {
		$c = get_transient( 'mxst_bilder' );
		if ( ! is_array( $c ) ) {
			$c = array();
			foreach ( (array) get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => 'image', 's' => 'ruhepol-', 'posts_per_page' => 60 ) ) as $a ) {
				if ( preg_match( '/^ruhepol-(u_[a-z0-9_]+?|[a-z]{1,2}[0-9])(-[0-9]+)?$/', (string) $a->post_name, $m ) ) {
					$u = wp_get_attachment_image_url( $a->ID, 'medium_large' );
					if ( $u ) {
						$c[ $m[1] ] = $u;
					}
				}
			}
			set_transient( 'mxst_bilder', $c, HOUR_IN_SECONDS );
		}
		$b = array_merge( $b, $c );
	}

	return $b;
}

// In welche Reihen der Bibliothek gehört eine Übung?
function mxst_sit( $id, $x ) {
	if ( ! empty( $x[10]['b'] ) || 'satz' === $x[8] ) {
		return array();
	}
	if ( 'gm' === $x[8] ) {
		return (array) ( $x[10]['sit'] ?? array() );
	}
	$t = array_flip( (array) $x[5] );
	$z = (array) $x[4];
	$s = $x[0];
	$g = $x[10]['g'] ?? '';
	$pm = 'pm' === $x[8];
	$m = (float) $x[3];
	$un = ! empty( $x[9] );
	$o = array();
	if ( 'n' === $s && 'r' === $g && $m <= 2 && isset( $t['alarm'] ) ) { $o[] = 'sos'; }
	if ( ! $pm && $m <= 1 ) { $o[] = 'schnell'; }
	if ( ! $pm && preg_match( '/atm|seufz|summ|brumm|gähn/iu', $x[1] ) ) { $o[] = 'atem'; }
	if ( ( isset( $t['gruebeln'] ) || isset( $t['sorgen'] ) ) && in_array( $s, array( 'm', 'n' ), true ) ) { $o[] = 'kopf'; }
	if ( isset( $t['verspannt'] ) && ! $pm ) { $o[] = 'koerper'; }
	if ( isset( $t['schlaf'] ) && in_array( 'a', $z, true ) ) { $o[] = 'schlaf'; }
	if ( in_array( 'm', $z, true ) && ! in_array( 'a', $z, true ) && ! $pm && in_array( $s, array( 'k', 'n', 's', 'm' ), true ) ) { $o[] = 'wach'; }
	if ( isset( $t['erschoepft'] ) && ( $pm || 'k' === $s || 'a' === $g ) ) { $o[] = 'energie'; }
	if ( ! $pm && $m <= 5 && isset( $t['ablenkung'] ) && in_array( $s, array( 'm', 'n' ), true ) ) { $o[] = 'fokus'; }
	if ( $un && $m <= 3 && ( isset( $t['zeitdruck'] ) || isset( $t['viel'] ) || isset( $t['kopf'] ) ) ) { $o[] = 'tisch'; }
	if ( $un && $m <= 2 && in_array( $s, array( 'n', 'm', 's' ), true ) ) { $o[] = 'leute'; }
	if ( 'e' === $s && ( isset( $t['traurig'] ) || isset( $t['wut'] ) || isset( $t['rueckzug'] ) ) ) { $o[] = 'gefuehl'; }
	if ( 'a' === $g || ( ! $pm && ( isset( $t['blockiert'] ) || isset( $t['funktion'] ) ) && in_array( $s, array( 'n', 'k' ), true ) ) ) { $o[] = 'starr'; }
	if ( 'h' === $s ) { $o[] = 'stark'; }

	return $o;
}

// Art einer Übung: a = Atmen, b = Bewegen, m = Meditation
function mxst_art( $x ) {
	$pm = 'pm' === $x[8];
	if ( 'gm' === $x[8] ) {
		return 'm';
	}

	return preg_match( '/atm|seufz|summ|brumm|gähn/iu', $x[1] ) && ! $pm ? 'a' : ( $pm || 'k' === $x[0] || preg_match( '/schütt|dreh|beweg|wieg|klopf|massier|streich|gurgel|beine|augen|blick|schau|gehen|gang|tanz|dehn|streck|pump|druck/iu', $x[1] ) ? 'b' : 'm' );
}

// Gesprochene Meditation: Text, Auswahl kurz oder lang, Abspielen. Am Ende hakt sie sich selbst ab.
function mxst_gm_player( $id ) {
	$M = mxsb_meditationen();
	if ( ! isset( $M[ $id ] ) ) {
		return '';
	}
	$m = $M[ $id ];
	$h = '<p class="mxst-gt">' . esc_html( $m['text'] ) . '</p>';
	if ( empty( $m['frei'] ) && ! mxst_voll() ) {
		return $h . '<p class="mxst-m2">Diese Meditation gehört zum vollen Ruhepol.</p>';
	}
	$u = function ( $v ) use ( $id ) {
		return defined( 'MXC_FILE' ) && function_exists( 'plugins_url' ) ? plugins_url( mxsb_gm_datei( $id, $v ), MXC_FILE ) . '?v=' . ( defined( 'MXC_VERSION' ) ? MXC_VERSION : '1' ) : mxsb_gm_datei( $id, $v );
	};

	return $h . '<div class="mxst-gp" data-gm="' . esc_attr( $id ) . '" data-v="k"><div class="mxst-gv"><button type="button" class="on" data-a="gv" data-v="k">Kurz · ' . (int) $m['k'] . ' Min.</button><button type="button" data-a="gv" data-v="l">Lang · ' . (int) $m['l'] . ' Min.</button></div>'
		. '<audio class="mxst-au" controls preload="none" controlslist="nodownload" data-k="' . esc_url( $u( 'k' ) ) . '" data-l="' . esc_url( $u( 'l' ) ) . '" src="' . esc_url( $u( 'k' ) ) . '">Dein Browser kann die Aufnahme nicht abspielen.</audio>'
		. '<p class="mxst-m2" style="margin:0">Am Ende wird die Meditation von selbst abgehakt.</p></div>';
}

// Gehörte Minuten zur Meditationszeit rechnen (Kennzeichen rp:, damit die stille Meditation im Plan davon nicht abgehakt wird)
function mxst_gm_zaehlen( $uid, $id, $min ) {
	global $wpdb;
	if ( ! function_exists( 'mxz_t' ) || ! is_object( $wpdb ) ) {
		return;
	}
	$t = current_time( 'Y-m-d' );
	$wpdb->insert( mxz_t(), array( 'user_id' => (int) $uid, 'zaehler' => 'meditation', 'tag' => $t, 'zeit' => current_time( 'mysql' ), 'art' => 'a', 'wert' => max( 1, (int) $min ), 'notiz' => 'rp:' . $id ) );
	delete_transient( 'mxz_g_meditation_' . $t );
}

// Eine Übung als Kachel
function mxst_uk( $id, $x, $p ) {
	static $S = null, $B = null, $bi = null;
	if ( null === $S ) {
		$S = mxsb_saeulen();
		$B = mxsb_bereiche();
		$bi = mxst_bilder();
	}
	$pm = 'pm' === $x[8];
	$ti = $pm ? preg_replace( '/^Powermove( im Sitzen)?: /', '', $x[1] ) . ( false !== strpos( $x[1], 'im Sitzen' ) ? ' (sitzend)' : '' ) : $x[1];
	$sub = $pm ? mxsb_pm_vorgabe( $id, $p['bw'] ) : $x[2];
	$s = $S[ $x[0] ] ?? array( 'Übung', '🫀', '#5b34d1' );
	$b = (string) ( $x[10]['b'] ?? '' );
	$lab = $pm ? 'Powermove' : ( isset( $B[ $b ] ) ? $B[ $b ][0] : $s[0] );
	$ic = $pm ? '⚡' : ( isset( $B[ $b ] ) ? $B[ $b ][1] : $s[1] );
	$col = isset( $B[ $b ] ) ? $B[ $b ][2] : $s[2];
	$gm = 'gm' === $x[8];
	if ( $gm ) {
		$lab = 'Geführt';
		$ic = '🎧';
		$col = '#4b2fd0';
	}
	$art = mxst_art( $x );
	$bk = ( $pm ? 'pm' : ( isset( $B[ $b ] ) ? 'lb' : $x[0] ) ) . ( 1 + ( abs( crc32( (string) $id ) ) % 2 ) );
	if ( $gm ) {
		$bk = 'md1';
	}
	if ( isset( $bi[ 'u_' . $id ] ) ) {
		$bk = 'u_' . $id;
	}

	return '<button type="button" class="mxst-uk bg-' . esc_attr( $bk ) . ( isset( $bi[ $bk ] ) ? ' hat' : '' ) . '" style="--c:' . esc_attr( $col ) . '" data-a="ux" data-id="' . esc_attr( $id ) . '" data-t="' . $art . '" data-q="' . esc_attr( function_exists( 'mb_strtolower' ) ? mb_strtolower( $ti . ' ' . $lab ) : strtolower( $ti . ' ' . $lab ) ) . '"><em>' . esc_html( $lab ) . '</em><span>' . esc_html( $ic ) . '</span><b>' . esc_html( $ti ) . '</b><small>' . ( $gm ? '🎧 ' : '🕒 ' ) . esc_html( $sub ) . ( '' !== mxst_wz_hinweis( $id, $x, $p ) ? ' · ⚠' : '' ) . '</small></button>';
}

// Werkzeugkasten als Übungs-Bibliothek: Suche, Filter, Reihen nach Situation, Kacheln. Enthält weiterhin alle Übungen.
function mxst_wz_html( $d ) {
	$p = mxst_profil_d( $d );
	$bib = mxsb_bib();
	$S = mxsb_saeulen();
	$G = mxsb_nerven_gruppen();
	$B = mxsb_bereiche();
	$ug = function ( $k ) { return '' === $k ? '' : '<div class="mxst-ug">' . $k . '</div>'; };
	$grp = array();
	$tpl = '';
	$reihen = array();
	$zahl = 0;
	$gmr = array();
	// Gruppen: jede Übung steht genau einmal in einer Gruppe
	$nv = '';
	foreach ( $G as $g => $gi ) {
		$t = '';
		foreach ( $bib as $id => $x ) {
			if ( 'n' === $x[0] && ( $x[10]['g'] ?? '' ) === $g && mxst_wz_ok( $id, $x, $p ) ) {
				$t .= mxst_uk( $id, $x, $p );
			}
		}
		if ( '' !== $t ) {
			$nv .= '<h5>' . esc_html( $gi[1] . ' ' . $gi[0] ) . '</h5><p class="mxst-m2" style="margin:0 0 8px">' . esc_html( $gi[2] ) . '</p>' . $ug( $t );
		}
	}
	$t = '';
	foreach ( $bib as $id => $x ) {
		if ( 'gm' === $x[8] ) {
			$t .= mxst_uk( $id, $x, $p );
		}
	}
	$gmk = $t; // gesprochene Meditationen: eigene Gruppe (für Suche und Filter Meditation), ohne eigenen Knopf
	$grp['gm'] = array( '🎧 Gesprochene Meditationen', 'Eine ruhige Stimme führt dich. Jede gibt es kurz und lang.', $ug( $t ) );
	$grp['n'] = array( '🫀 Nervensystem', 'Zeigt deinem Nervensystem: Du bist sicher.', $nv );
	$t = '';
	foreach ( $bib as $id => $x ) {
		if ( 'pm' === $x[8] && mxst_wz_ok( $id, $x, $p ) ) {
			$t .= mxst_uk( $id, $x, $p );
		}
	}
	$grp['pm'] = array( '⚡ Powermoves', '30 Sekunden, bis du leicht außer Atem bist. Angepasst an dein Bewegungslevel.', $ug( $t ) );
	foreach ( $S as $k => $sx ) {
		if ( 'n' === $k ) {
			continue;
		}
		$t = '';
		foreach ( $bib as $id => $x ) {
			if ( $x[0] === $k && 'pm' !== $x[8] && 'gm' !== $x[8] && empty( $x[10]['b'] ) && mxst_wz_ok( $id, $x, $p ) ) {
				$t .= mxst_uk( $id, $x, $p );
			}
		}
		$grp[ $k ] = array( $sx[1] . ' ' . $sx[0], $sx[3], $ug( $t ) );
	}
	$mine = array_values( array_filter( (array) ( $d['plan']['areas'] ?? array() ), function ( $b ) use ( $B ) { return isset( $B[ $b ] ); } ) );
	$lb = '';
	foreach ( array_merge( $mine, array_diff( array_keys( $B ), $mine ) ) as $b ) {
		$t = '';
		foreach ( $bib as $id => $x ) {
			if ( ( $x[10]['b'] ?? '' ) === $b && mxst_wz_ok( $id, $x, $p ) ) {
				$t .= mxst_uk( $id, $x, $p );
			}
		}
		if ( '' !== $t ) {
			$lb .= '<h5>' . esc_html( $B[ $b ][1] . ' ' . $B[ $b ][0] . ( in_array( $b, $mine, true ) ? ' · deins' : '' ) ) . '</h5>' . $ug( $t );
		}
	}
	$grp['lb'] = array( '🧭 Lebensbereiche', 'Deine Bereiche stehen zuerst.', $lb );
	// Anleitungen und Reihen
	foreach ( $bib as $id => $x ) {
		if ( ! mxst_wz_ok( $id, $x, $p ) ) {
			continue;
		}
		$zahl++;
		$hw = mxst_wz_hinweis( $id, $x, $p );
		if ( 'gm' === $x[8] ) { // gesprochene Meditation: Abspielen statt Schritte; in den Reihen steht sie vorn mit dabei
			$tpl .= '<template data-id="' . esc_attr( $id ) . '">' . mxst_gm_player( (string) ( $x[10]['gm'] ?? '' ) ) . '</template>';
			foreach ( mxst_sit( $id, $x ) as $r ) {
				$gmr[ $r ][] = mxst_uk( $id, $x, $p );
			}
			continue;
		}
		$tpl .= '<template data-id="' . esc_attr( $id ) . '">' . ( '' !== $hw ? '<p class="mxst-uw">' . esc_html( $hw ) . '</p>' : '' ) . '<ol>';
		foreach ( (array) $x[7] as $st ) {
			$tpl .= '<li>' . esc_html( $st ) . '</li>';
		}
		$tpl .= '</ol></template>';
		foreach ( mxst_sit( $id, $x ) as $r ) {
			if ( count( $reihen[ $r ] ?? array() ) < 20 ) {
				$reihen[ $r ][] = mxst_uk( $id, $x, $p );
			}
		}
	}
	foreach ( $gmr as $r => $l ) { // nach den ersten beiden Übungen einreihen
		$reihen[ $r ] = (array) ( $reihen[ $r ] ?? array() );
		array_splice( $reihen[ $r ], min( 2, count( $reihen[ $r ] ) ), 0, $l );
	}
	// Reihe Atmen: zuerst die geführten Übungen mit dem Atemball (öffnen den Atem-Bereich)
	if ( function_exists( 'mxat_prog' ) ) {
		$at = array();
		$bi = mxst_bilder();
		foreach ( (array) mxat_prog() as $k => $a ) {
			if ( in_array( $k, array( 'sofort', 's46', 's483', 'box', 'herz', 'zwerch', 'wechsel', 'e478', 'summen' ), true ) && ! empty( $a[0] ) ) {
				$at[] = '<a class="mxst-uk bg-at1' . ( isset( $bi['at1'] ) ? ' hat' : '' ) . '" style="--c:#1f8fb5" href="' . esc_url( mxst_atem_url( (string) $k ) ) . '"><em>Atemball</em><span>🌬</span><b>' . esc_html( wp_strip_all_tags( (string) $a[0] ) ) . '</b><small>geführt mit Atemball</small></a>';
			}
		}
		$reihen['atem'] = array_merge( $at, (array) ( $reihen['atem'] ?? array() ) );
	}
	// Reihe Geführte Meditationen: die gesprochenen Meditationen und der Meditations-Timer aus Relax
	$md = array();
	if ( function_exists( 'mxz_gefuehrt_liste' ) ) {
		foreach ( (array) mxz_gefuehrt_liste() as $mk => $mx ) {
			if ( 0 === strpos( (string) $mk, 'rp_' ) ) {
				continue;
			}
			$md[] = '<a class="mxst-uk bg-md1" style="--c:#4b2fd0" href="' . esc_url( mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'gefuehrt' ) ) ) . '"><em>Geführt</em><span>🎧</span><b>' . esc_html( (string) $mx['titel'] ) . '</b><small>🎧 ' . (int) $mx['min'] . ' Min. zum Anhören</small></a>';
		}
	}
	$md[] = '<a class="mxst-uk bg-m1" style="--c:#5b34d1" href="' . esc_url( mxco_url( array( 'ansicht' => 'zaehler', 'z' => 'meditation' ) ) ) . '"><em>Timer</em><span>🧘</span><b>Stille Meditation mit Gong</b><small>🕒 Dauer frei wählbar</small></a>';
	$reihen['medi'] = array_merge( array( $gmk ), $md );
	// Reihen: was zu den Antworten im Check passt, rückt nach vorn (Sofort runterkommen bleibt oben)
	$sit = mxsb_situationen();
	$vorn = array();
	$rest = array();
	foreach ( $sit as $k => $si ) {
		if ( 'sos' === $k || ( '' !== $si[2] && isset( $p['tags'][ $si[2] ] ) ) ) {
			$vorn[] = $k;
		} else {
			$rest[] = $k;
		}
	}
	$bv = '';
	foreach ( array_merge( $vorn, $rest ) as $k ) {
		if ( empty( $reihen[ $k ] ) ) {
			continue;
		}
		$bv .= '<section class="mxst-row" data-r="' . esc_attr( $k ) . '"><div class="mxst-rh"><b>' . esc_html( $sit[ $k ][1] . ' ' . $sit[ $k ][0] ) . '</b><button type="button" data-a="ra">Alle ansehen</button></div><div class="mxst-rs">' . implode( '', $reihen[ $k ] ) . '</div></section>';
	}
	$ch = '<button type="button" class="on" data-a="bf" data-f="">Alle</button><button type="button" data-a="bt" data-t="a">🌬 Atmen</button><button type="button" data-a="bt" data-t="b">🤸 Bewegen</button><button type="button" data-a="bt" data-t="m">🧘 Meditation</button>';
	$gh = '';
	foreach ( $grp as $k => $gx ) {
		if ( '' === $gx[2] ) {
			continue;
		}
		if ( 'gm' === $k ) {
			$gh .= '<section class="mxst-grp" data-g="gm" hidden>' . $gx[2] . '</section>';
			continue;
		}
		$ch .= '<button type="button" data-a="bf" data-f="' . esc_attr( $k ) . '">' . esc_html( $gx[0] ) . '</button>';
		$gh .= '<section class="mxst-grp" data-g="' . esc_attr( $k ) . '" hidden><p class="mxst-m2" style="margin:0 0 10px">' . esc_html( $gx[1] ) . '</p>' . $gx[2] . '</section>';
	}
	$css = '';
	$h = ( '' !== $css ? '<style>' . $css . '</style>' : '' )
		. '<input type="search" class="mxst-su" placeholder="🔍 Übung suchen …" aria-label="Übung suchen">'
		. '<select class="mxst-gs" aria-label="Gruppe wählen">' . preg_replace( array( '~<button type="button"( class="on")? data-a="(bf|bt)" data-(f|t)="([a-z]*)">~', '~</button>~' ), array( '<option value="$2:$4">', '</option>' ), $ch ) . '</select>'
		. '<div class="mxst-ch">' . $ch . '</div>'
		. '<div class="mxst-sr" hidden></div><div class="mxst-bv">' . $bv . '</div>' . $gh
		. '<a class="mxst-sb" style="display:flex;justify-content:center;margin-top:12px" href="' . esc_url( mxst_atem_url() ) . '">🌬 Alle Atemübungen öffnen ›</a>'
		. '<div hidden>' . $tpl . '</div>'
		. '<div class="mxst-ud" data-a="uz" hidden><div class="mxst-us" data-a="no"><div class="mxst-uh"></div><div class="mxst-ub"></div><button type="button" class="mxst-btn" data-a="frei">✓ Gemacht</button><button type="button" class="mxst-btn zw" data-a="uz">Schließen</button></div></div>';

	return '<div class="mxst-card mxst-kp mxst-bib" data-p="nv" hidden><div class="mxst-kh" style="background:linear-gradient(135deg,#5b34d1,#8b6cf0)">🧰 Werkzeugkasten · ' . (int) $zahl . ' Übungen</div><div style="margin-top:12px">' . $h . '</div></div>';
}

function mxst_titel( $id, $bw ) {
	$bib = mxsb_bib();
	if ( 0 === strpos( $id, 'pm:' ) ) {
		$m = substr( $id, 3 );

		return isset( $bib[ $m ] ) ? '⚡ ' . preg_replace( '/^Powermove( im Sitzen)?: /', '', $bib[ $m ][1] ) . ': ' . mxsb_pm_vorgabe( $m, $bw ) : '';
	}

	return isset( $bib[ $id ] ) ? $bib[ $id ][1] : '';
}

function mxst_kurz_titel( $id, $bw ) {
	$bib = mxsb_bib();
	$S = mxsb_saeulen();
	$pm = 0 === strpos( $id, 'pm:' );
	$m = $pm ? substr( $id, 3 ) : $id;
	if ( ! isset( $bib[ $m ] ) ) {
		return array( '', '' );
	}
	$x = $bib[ $m ];
	if ( $pm ) {
		$v = mxsb_pm_vorgabe( $m, $bw );
		$c = strpos( $v, ',' );

		return array( '⚡ ' . ( false !== $c ? substr( $v, 0, $c ) : $v ), $m );
	}
	$t = preg_replace( '/^(Logbuch|Atemübung|Meditation): ?/u', '', $x[1] );

	return array( ( $S[ $x[0] ][1] ?? '•' ) . ' ' . $t, $m );
}

// "Mein Plan": alle 4 Wochen in einer Ansicht, mit Filter nach Bereich (Modul) und Atmung
function mxst_stundenplan_html( $uid, $d, $ak ) {
	$p = $d['plan'];
	$W = mxsb_wochen();
	$bw = mxst_profil( (array) ( $d['f'] ?? array() ) )['bw'];
	$heute = mxst_heute();
	$bib = mxsb_bib();
	$dn = array( 1 => 'Mo', 2 => 'Di', 3 => 'Mi', 4 => 'Do', 5 => 'Fr', 6 => 'Sa', 7 => 'So' );
	$farbe = array( 1 => '#7c4dff', 2 => '#2f7fd6', 3 => '#e8590c', 4 => '#2f9e63' );
	$ben = array();
	$saeulen = array();
	$tabs = '';
	$pan = '';
	for ( $w = 1; $w <= 4; $w++ ) {
		$tabs .= '<button type="button" class="' . ( $w === $ak ? 'on' : '' ) . '" style="background:' . $farbe[ $w ] . '" data-a="sw" data-w="' . $w . '"><b>Woche ' . $w . '</b>' . esc_html( $W[ $w - 1 ][0] ) . '</button>';
		$pan .= '<div class="mxst-spw" data-w="' . $w . '"' . ( $w === $ak ? '' : ' hidden' ) . '><p class="mxst-m2" style="margin:0 0 6px"><b>Aufgabe:</b> ' . esc_html( $W[ $w - 1 ][2] ) . '</p><table class="mxst-sp"><thead><tr><th style="width:15%"></th><th>🌅 Morgens</th><th>☀️ Tagsüber</th><th>🌙 Abends</th></tr></thead><tbody>';
		for ( $i = 0; $i < 7; $i++ ) {
			$dt = gmdate( 'Y-m-d', strtotime( $d['start_d'] . ' 12:00:00 UTC' ) + ( ( $w - 1 ) * 7 + $i ) * DAY_IN_SECONDS );
			$dw = mxst_dow( $dt );
			$tag = (array) ( $p['t'][ $w ][ $dw ] ?? array() );
			$geplant = 0;
			foreach ( $tag as $l ) {
				$geplant += count( (array) $l );
			}
			$getan = count( (array) ( $d['done'][ $dt ] ?? array() ) ) + ( ( (int) ( $d['pm'][ $dt ] ?? 0 ) ) > 0 ? 1 : 0 );
			$k = $dt === $heute ? 'h' : ( $dt < $heute && $geplant && $getan >= 0.7 * $geplant ? 'v' : '' );
			$pan .= '<tr class="' . $k . '"><td class="d">' . esc_html( $dn[ $dw ] ) . '<small>' . esc_html( gmdate( 'j.n.', strtotime( $dt . ' 12:00:00 UTC' ) ) ) . '</small></td>';
			foreach ( array( 'm', 't', 'a' ) as $b ) {
				$pan .= '<td>';
				foreach ( (array) ( $tag[ $b ] ?? array() ) as $id ) {
					list( $t, $m ) = mxst_kurz_titel( $id, $bw );
					if ( '' === $t ) {
						continue;
					}
					$ben[ $m ] = 1;
					$saeulen[ $bib[ $m ][0] ] = 1;
					$pan .= '<button type="button" class="mxst-sc" data-a="sx" data-s="' . esc_attr( $bib[ $m ][0] ) . '" data-id="' . esc_attr( $m ) . '">' . esc_html( $t ) . '</button>';
				}
				$pan .= '</td>';
			}
			$pan .= '</tr>';
		}
		$pan .= '</tbody></table><div class="mxst-atw">' . mxst_atem_raster( $uid, $d, $w ) . '</div><div class="mxst-sdw"></div></div>';
	}
	$chips = '<button type="button" class="on" data-a="sf" data-s="">Alles</button>';
	foreach ( mxst_filter_namen() as $k => $nm ) {
		if ( isset( $saeulen[ $k ] ) ) {
			$chips .= '<button type="button" data-a="sf" data-s="' . esc_attr( $k ) . '">' . $nm[0] . ' ' . $nm[1] . '</button>';
		}
	}
	if ( function_exists( 'mxat_prog' ) ) {
		$chips .= '<button type="button" data-a="sf" data-s="atem">🌬 Atmung</button>';
	}
	$tpl = '';
	foreach ( array_keys( $ben ) as $m ) {
		$x = $bib[ $m ];
		$tpl .= '<template id="mxst-sd-' . esc_attr( $m ) . '"><div class="mxst-sd"><b>' . esc_html( $x[1] ) . '</b>' . ( 'pm' === $x[8] ? '<br><span style="color:#5b34d1;font-weight:700">' . esc_html( mxsb_pm_vorgabe( $m, $bw ) ) . '</span>' : '' ) . '<ol>';
		foreach ( $x[7] as $st ) {
			$tpl .= '<li>' . esc_html( $st ) . '</li>';
		}
		$tpl .= '</ol></div></template>';
	}

	return '<div class="mxst-card mxst-kp" data-p="sp" hidden><div class="mxst-kh" style="background:linear-gradient(135deg,#0e8a8a,#14b8a6)">🗓 Mein Plan: deine 4 Wochen</div><div class="mxst-wt" style="margin-top:12px">' . $tabs . '</div><div class="mxst-fl">' . $chips . '</div><p class="mxst-m2" style="margin:6px 16px 6px">Tippe eine Übung an, dann siehst du die Anleitung. Mit den Filtern siehst du nur einen Bereich oder deinen Atem-Wochenplan.</p><div>' . $pan . '</div>' . $tpl . '</div>';
}

function mxst_nb_html( $d ) {
	$heute = mxst_heute();
	$h = '<div class="mxst-card mxst-kp" data-p="nb" hidden><div>';
	$ns = mxst_satz( $d, 'n', $heute );
	if ( $ns ) {
		$h .= '<p class="mxst-q2" style="margin:0 0 10px">Dein Notfall-Satz: „' . esc_html( $ns ) . '“ <button type="button" class="mxst-sb" data-a="satz_n" style="margin-left:6px">Anderer Satz ›</button></p>';
	}
	foreach ( mxsb_notbremse() as $n ) {
		$h .= '<div class="mxst-nbk"><b>' . esc_html( $n[0] ) . ' · ' . esc_html( $n[1] ) . '</b><ol style="margin:6px 0 6px 20px;padding:0;line-height:1.45">';
		foreach ( $n[2] as $st ) {
			$h .= '<li>' . esc_html( $st ) . '</li>';
		}
		$h .= '</ol><a class="mxst-sb" href="' . esc_url( mxst_atem_url() ) . '">Atemübung öffnen ›</a></div>';
	}

	return $h . '</div></div>';
}

// Filter-Namen für "Mein Plan": je Säule ein Kurzname, dazu die Atmung
function mxst_filter_namen() {
	$kz = array( 'h' => 'Heraus&shy;forderung', 'n' => 'Nerven&shy;system' );
	$o = array();
	foreach ( mxsb_saeulen() as $k => $x ) {
		$o[ $k ] = array( $x[1], $kz[ $k ] ?? $x[0] );
	}

	return $o;
}

function mxst_atem_kurz() {
	return array( 's46' => 'Ruhig 4-6', 's483' => '4-8-3', 'box' => 'Box 4-4-4-4', 's48' => 'Atempause', 'stufen' => 'Stufen 1', 'stufen2' => 'Stufen 2', 'stufen3' => 'Stufen 3', 'co2' => 'CO2-Treppe', 'bolt' => 'BOLT-Test', 'resi' => 'Impuls & Erholung', 'herz' => 'Herzkohärenz', 'aktiv' => 'Wach-Atmung', 'zwerch' => 'Bauchatmung', 'wechsel' => 'Wechselatmung', 'e478' => '4-7-8', 'summen' => 'Summen' );
}

// Atem-Wochenplan als kleine Tabelle (7 Tage x morgens/mittags/abends) für eine Woche
function mxst_atem_raster( $uid, $d, $w ) {
	if ( ! function_exists( 'mxat_prog' ) ) {
		return '';
	}
	$dn = array( 1 => 'Mo', 2 => 'Di', 3 => 'Mi', 4 => 'Do', 5 => 'Fr', 6 => 'Sa', 7 => 'So' );
	$pl = mxst_atem_vorschlag( (array) ( $d['f'] ?? array() ), $w, $uid );
	if ( ! $pl && function_exists( 'mxat_detail_plan' ) ) {
		$pl = mxat_detail_plan( $uid, $w );
	}
	$pr = mxat_prog();
	$kn = mxst_atem_kurz();
	$h = '<div class="mxst-dt"><i></i><em>🌅 Morgens</em><em>☀️ Mittags</em><em>🌙 Abends</em>';
	foreach ( $dn as $dw => $nm ) {
		$h .= '<b>' . $nm . '</b>';
		foreach ( array( 'm', 'mi', 'a' ) as $sl ) {
			$h .= isset( $pl[ $dw ][ $sl ] ) ? '<span class="' . $sl . '">' . esc_html( $kn[ $pl[ $dw ][ $sl ] ] ?? $pr[ $pl[ $dw ][ $sl ] ][0] ) . '</span>' : '<span class="x">–</span>';
		}
	}

	return $h . '</div>';
}

function mxst_menu_html() {
	return '<div class="mxst-menu"><button type="button" class="mxst-nbbtn" data-a="kt" data-t="nb">🆘 Notbremse: wenn es gerade zu viel ist</button><div class="mxst-kach k3 k4"><button type="button" class="hm on" data-a="kt" data-t="hm"><span>🏠</span><b>Heute</b><small>mein Tag</small></button><button type="button" class="nv" data-a="kt" data-t="nv"><span>🧰</span><b>Übungen</b><small>alle Übungen</small></button><button type="button" class="ue" data-a="kt" data-t="sp"><span>📋</span><b>Mein Plan</b><small>4 Wochen</small></button><button type="button" class="wc" data-a="kt" data-t="wc"><span>📈</span><b>Fortschritt</b><small>Wochen-Check</small></button></div></div>';
}

// Große Teile (Werkzeugkasten, Mein Plan) stehen zuerst nur als leerer Platzhalter und werden beim Antippen nachgeladen
function mxst_platzhalter( $k ) {
	return '<div class="mxst-card mxst-kp" data-p="' . esc_attr( $k ) . '" data-lazy="1" hidden></div>';
}

// Ein großes Teil einzeln ausliefern (Aktion "panel")
function mxst_panel_html( $uid, $d, $k ) {
	if ( ! mxst_plan_ok( $d ) ) {
		return '';
	}
	if ( 'nv' === $k ) {
		return mxst_wz_html( $d );
	}
	if ( 'sp' === $k ) {
		return mxst_stundenplan_html( $uid, $d, max( 1, min( 4, mxst_woche_nr( $d ) ) ) );
	}

	return '';
}

function mxst_kacheln_html( $uid, $d, $ak ) {
	return mxst_nb_html( $d ) . mxst_platzhalter( 'nv' ) . mxst_platzhalter( 'sp' ) . '<div class="mxst-kp" data-p="wc" hidden>' . mxst_fort_html( $d ) . mxst_wk_html( $d, min( 4, $ak ) ) . mxst_verlauf_html( $d ) . '</div>';
}

function mxst_hilfe_html( $d ) {
	$zeig = false;
	$w = array();
	foreach ( (array) ( $d['wk'] ?? array() ) as $k => $e ) {
		if ( ! empty( $e['p'] ) ) {
			$w[] = mxst_pss_wert( $e['p'] );
		}
	}
	if ( count( $w ) >= 2 && 'hoch' === mxst_pss_stufe( $w[ count( $w ) - 1 ] ) && 'hoch' === mxst_pss_stufe( $w[ count( $w ) - 2 ] ) ) {
		$zeig = true;
	}
	$hoch = 0;
	foreach ( (array) ( $d['mom'] ?? array() ) as $m ) {
		if ( time() - (int) $m[0] < 7 * DAY_IN_SECONDS && (int) $m[1] >= 9 ) {
			$hoch++;
		}
	}
	if ( $hoch >= 3 ) {
		$zeig = true;
	}

	return $zeig ? '<div class="mxst-card mxst-hilfe"><b>💛 Es ist gerade viel</b><p class="mxst-m2" style="margin:6px 0 0">Du musst da nicht allein durch. Sprich heute mit einem Menschen, dem du vertraust. Und wenn es akut wird, hilft dir die Notbremse oben sofort.</p></div>' : '';
}

// Anpassung nach dem Wochen-Check: Tempo, Gewichte, Bereichsreihenfolge; nur kommende Wochen werden neu gebaut
function mxst_anpassen( $uid, $d, $ak ) {
	$schon = (int) ( $d['adapt_w'] ?? 0 );
	if ( $ak >= 4 || empty( $d['plan']['t'] ) || $schon > $ak || empty( $d['start_d'] ) ) {
		return $d;
	}
	$heute = mxst_heute();
	// Erst ab dem 5. Tag der Woche, vorher sagt die Woche noch nichts aus (egal, wann der Check ausgefüllt wurde)
	$vergangen = 0;
	for ( $i = 0; $i < 7; $i++ ) {
		if ( gmdate( 'Y-m-d', strtotime( $d['start_d'] . ' 12:00:00 UTC' ) + ( ( $ak - 1 ) * 7 + $i ) * DAY_IN_SECONDS ) <= $heute ) {
			$vergangen++;
		}
	}
	if ( $vergangen < 5 ) {
		return $d;
	}
	// Erneutes Anpassen derselben Woche (Check später neu ausgefüllt) startet wieder vom Stand davor, damit sich nichts doppelt aufaddiert
	$d['ad_vor'] = (array) ( $d['ad_vor'] ?? array() );
	if ( $schon === $ak && isset( $d['ad_vor'][ $ak ] ) ) {
		$ad = (array) $d['ad_vor'][ $ak ];
	} else {
		$ad = (array) ( $d['ad'] ?? array() );
		$d['ad_vor'] = array( $ak => $ad );
	}
	$soll = 0;
	$ist = 0;
	for ( $i = 0; $i < 7; $i++ ) {
		$dt = gmdate( 'Y-m-d', strtotime( $d['start_d'] . ' 12:00:00 UTC' ) + ( ( $ak - 1 ) * 7 + $i ) * DAY_IN_SECONDS );
		if ( $dt > $heute ) {
			break;
		}
		$dw = mxst_dow( $dt );
		foreach ( (array) ( $d['plan']['t'][ $ak ][ $dw ] ?? array() ) as $l ) {
			$soll += count( (array) $l );
		}
		$ist += count( (array) ( $d['done'][ $dt ] ?? array() ) ) + ( (int) ( $d['pm'][ $dt ] ?? 0 ) > 0 ? 1 : 0 );
	}
	$q = $soll ? $ist / $soll : 0.6;
	$fk = (float) ( $ad['faktor'] ?? 1.0 );
	$tx = array();
	if ( $q < 0.5 ) {
		$fk = max( 0.6, $fk - 0.2 );
		$tx[] = 'Die Woche war voll, darum ist es ab jetzt etwas leichter.';
	} elseif ( $q > 0.85 && $fk < 1.15 ) {
		$fk = min( 1.15, $fk + 0.1 );
		$tx[] = 'Das lief gut, darum gibt es ab jetzt etwas mehr.';
	}
	$ad['faktor'] = $fk;
	$cur = (array) ( $d['wk'][ $ak ]['p'] ?? array() );
	$vor = (array) ( $d['wk'][ $ak - 1 ]['p'] ?? array() );
	if ( $cur && $vor && mxst_pss_wert( $cur ) >= mxst_pss_wert( $vor ) + 3 ) {
		$ad['n'] = (float) ( $ad['n'] ?? 0 ) + 0.8;
		$tx[] = 'Dein Nervensystem bekommt mehr Raum.';
	}
	$r1 = (array) ( $d['wk'][ $ak ]['r'] ?? array() );
	$r0 = (array) ( $d['wk'][ $ak - 1 ]['r'] ?? array() );
	if ( $r1 && $r0 ) {
		arsort( $r1 );
		$ad['areas'] = array_keys( $r1 );
	}
	$sp = mxst_spitze( $d );
	if ( $sp ) {
		$ad['peak'] = $sp;
	}
	$d['ad'] = $ad;
	$d['adapt_w'] = $ak;
	$d['adapt_txt'] = implode( ' ', $tx );
	$ad['nein'] = array_keys( (array) ( $d['nein'] ?? array() ) );
	$d['plan'] = mxst_plan_bauen( (array) $d['f'], (string) ( $d['plan']['ziel'] ?? '' ), array( 'ab' => $ak + 1, 'alt' => $d['plan'], 'ad' => $ad ) ) + array( 'ziel' => '' );

	return $d;
}

// Holt die Plananpassung nach, sobald der Check da ist und die Woche weit genug fortgeschritten ist
function mxst_nachziehen( $uid, $d ) {
	if ( ! mxst_plan_ok( $d ) ) {
		return $d;
	}
	$geaendert = false;
	if ( empty( $d['plan']['gm'] ) ) { // Pläne von vor 1.475.0: die tägliche gesprochene Meditation ergänzen (nur wer Meditation gewählt hat)
		if ( isset( mxst_profil_d( $d )['pref']['meditation'] ) ) {
			foreach ( (array) $d['plan']['t'] as $w => $tage ) {
				foreach ( (array) $tage as $dk => $bl ) {
					list( $gm, $gb ) = mxsb_gm_tag( ( (int) $w - 1 ) * 7 + (int) $dk );
					$d['plan']['t'][ $w ][ $dk ][ $gb ][] = $gm;
				}
			}
			$GLOBALS['mxst_plan_neu'] = true;
		}
		$d['plan']['gm'] = 1;
		$geaendert = true;
	}
	for ( $w = 1; $w <= 3; $w++ ) {
		if ( empty( $d['wk'][ $w ] ) || (int) ( $d['adapt_w'] ?? 0 ) >= $w ) {
			continue;
		}
		$neu = mxst_anpassen( $uid, $d, $w );
		if ( (int) ( $neu['adapt_w'] ?? 0 ) === $w ) {
			$d = $neu;
			$geaendert = true;
			$GLOBALS['mxst_plan_neu'] = true;
		}
	}
	if ( $geaendert ) {
		mxst_speichern( $uid, $d );
	}

	return $d;
}

// Vorschau für Mitglieder ohne Mentor Portal: Ergebnis, Ziel, erster Tag, Rest gesperrt, Kaufen-Button, Notbremse frei
function mxst_vorschau_html( $uid, $d ) {
	$h = mxst_gast_ergebnis( (array) ( $d['f'] ?? array() ), (array) ( $d['wk'][0]['p'] ?? array() ) );
	$h .= '<div class="mxst-card"><h3>🆘 Notbremse: wenn es gerade zu viel ist</h3>';
	foreach ( mxsb_notbremse() as $n ) {
		$h .= '<div class="mxst-nbk"><b>' . esc_html( $n[0] ) . ' · ' . esc_html( $n[1] ) . '</b><ol style="margin:6px 0 6px 20px;padding:0;line-height:1.45">';
		foreach ( $n[2] as $st ) {
			$h .= '<li>' . esc_html( $st ) . '</li>';
		}
		$h .= '</ol><a class="mxst-sb" href="' . esc_url( mxst_atem_url() ) . '">Atemübung öffnen ›</a></div>';
	}
	$h .= '</div><div class="mxst-card"><button type="button" class="mxst-sb" data-a="neu">Check noch einmal machen</button></div>';

	return $h;
}

function mxst_inner( $uid ) {
	$d = mxst_daten( $uid );
	if ( mxst_voll() && ! empty( $d['vorschau'] ) ) { // frisch gekauft: Plan startet jetzt, der Check bleibt erhalten
		$d['start'] = time();
		$d['start_d'] = mxst_heute();
		unset( $d['vorschau'] );
		mxst_speichern( $uid, $d );
	}
	if ( ! mxst_voll() ) {
		return mxst_plan_ok( $d ) ? mxst_vorschau_html( $uid, $d ) : mxst_intro_html() . mxst_form_html();
	}
	$d = mxst_nachziehen( $uid, $d );
	if ( ! mxst_plan_ok( $d ) ) {
		return mxst_intro_html() . mxst_form_html();
	}

	$p = $d['plan'];
	$heute = mxst_heute();
	$nr = mxst_woche_nr( $d );
	$z = mxst_zeilen( $uid, $d );
	$ak = $z['ak'];
	$W = mxsb_wochen()[ $ak - 1 ];
	$pr = $z['soll'] ? (int) round( 100 * $z['ist'] / $z['soll'] ) : 0;
	$std = (int) wp_date( 'G' );
	$jetzt = $std < 11 ? 'm' : ( $std < 17 ? 't' : 'a' );
	// Kopf
	$sp = mxst_spitze( $d );
	$h = '<div class="mxst-card mxst-kopf"><div class="mxst-kk"><h3>Woche ' . (int) $ak . ' von 4 · ' . esc_html( $W[0] ) . '</h3><b>' . ( ( $sk = mxst_streak( $d ) ) > 0 ? '<span class="mxst-sk">🔥 ' . $sk . ( 1 === $sk ? ' Tag' : ' Tage' ) . '</span> ' : '' ) . (int) $z['ist'] . '/' . (int) $z['soll'] . ' heute</b></div><div class="mxst-pb"><i style="width:' . $pr . '%"></i></div>';
	$ds = array( 1 => 'Mo', 2 => 'Di', 3 => 'Mi', 4 => 'Do', 5 => 'Fr', 6 => 'Sa', 7 => 'So' );
	$h .= '<div class="mxst-woche">';
	for ( $i = 0; $i < 7; $i++ ) {
		$dt = gmdate( 'Y-m-d', strtotime( $d['start_d'] . ' 12:00:00 UTC' ) + ( ( $ak - 1 ) * 7 + $i ) * DAY_IN_SECONDS );
		$dw = mxst_dow( $dt );
		$geplant = 0;
		foreach ( (array) ( $p['t'][ $ak ][ $dw ] ?? array() ) as $l ) {
			$geplant += count( (array) $l );
		}
		$getan = count( (array) ( $d['done'][ $dt ] ?? array() ) ) + ( ( (int) ( $d['pm'][ $dt ] ?? 0 ) ) > 0 ? 1 : 0 );
		$k = $dt > $heute ? '' : ( $geplant && $getan >= 0.7 * $geplant ? 'v' : ( $getan > 0 ? 't' : '' ) );
		$h .= '<span class="' . $k . ( $dt === $heute ? ' h' : '' ) . '"><i></i>' . esc_html( $ds[ $dw ] ) . '</span>';
	}
	$h .= '</div>' . mxst_menu_html() . '</div>';
	if ( ( $d['start_d'] ?? '' ) === $heute ) {
		$h .= mxst_wert_html( $d );
	}
	if ( $nr > 4 ) {
		$h .= '<div class="mxst-card"><b>🎉 Die 4 Wochen sind um.</b><p class="mxst-m2" style="margin:4px 0 0">Du kannst mit dem Plan der Woche 4 weitermachen oder unten einen neuen Check starten.</p></div>';
	}
	if ( ! empty( $d['adapt_txt'] ) ) {
		$h .= '<div class="mxst-card"><b>🔄 Dein Plan wurde angepasst</b><p class="mxst-m2" style="margin:4px 0 0">' . esc_html( $d['adapt_txt'] ) . '</p></div>';
	}
	$h .= mxst_kacheln_html( $uid, $d, $ak ) . '<div class="mxst-rest">' . mxst_mom_html( $d ) . mxst_hilfe_html( $d );
	// Atem-Vorschlag (Stufen-Training, CO2-Toleranz, Stressresistenz)
	$f0 = (array) ( $d['f'] ?? array() );
	$vor = mxst_atem_vorschlag( $f0, $ak, $uid );
	$mein = function_exists( 'mxat_plan_eigen' ) ? mxat_plan_eigen( $uid ) : array();
	$ent = $d['atem_ent'][ $ak ] ?? '';
	if ( $vor && ! $ent ) {
		$hat = false;
		foreach ( $mein as $sl ) {
			foreach ( (array) $sl as $kk ) {
				if ( in_array( $kk, array( 'stufen', 'stufen2', 'stufen3', 'co2', 'resi' ), true ) ) {
					$hat = true;
				}
			}
		}
		$neu = ! $mein || ( in_array( 'co2', (array) ( $f0['q7'] ?? array() ), true ) && ! $hat );
		$aend = $mein && ! empty( $d['atem_von_uns'] ) && (int) $d['atem_von_uns'] < $ak && md5( wp_json_encode( $mein ) ) === ( $d['atem_hash'] ?? '' ) && $vor !== $mein;
		if ( $neu || $aend ) {
			$h .= '<div class="mxst-card"><b>🌬 ' . ( $neu ? 'Atem-Wochenplan vorschlagen' : 'Neuer Atemplan für Woche ' . (int) $ak ) . '</b><p class="mxst-m2" style="margin:6px 0 10px">' . esc_html( mxst_atem_text( $vor ) ) . '</p><div class="mxst-nav" style="grid-template-columns:1fr 1fr"><button type="button" class="mxst-btn" data-a="atem_ok">Übernehmen</button><button type="button" class="mxst-btn zw" data-a="atem_nein">' . ( $neu ? 'Nein danke' : 'Meinen behalten' ) . '</button></div></div>';
		}
	}
	// Dein Tag: Bildkacheln nach Säulen. Antippen öffnet die Übung mit Anleitung und Abhaken.
	$h .= mxst_tag_html( $z, $d, $jetzt );
	// Wochenaufgaben je Bereich
	$B = mxsb_bereiche();
	$wt = '';
	foreach ( (array) ( $p['areas'] ?? array() ) as $bk ) {
		$au = mxsb_aufgabe( $bk, $ak, (array) ( $d['f'][ 'fo_' . $bk ] ?? array() ) );
		if ( ! isset( $B[ $bk ] ) || '' === (string) $au ) {
			continue;
		}
		$on = ! empty( $d['wt'][ $ak ][ $bk ] );
		$wt .= '<div class="mxst-z' . ( $on ? ' ok' : '' ) . '"><div class="mxst-ic" style="background:' . esc_attr( $B[ $bk ][2] ) . '22">' . esc_html( $B[ $bk ][1] ) . '</div><div class="mxst-zb"><b>' . esc_html( $B[ $bk ][0] ) . '</b><small>' . esc_html( $au ) . '</small></div><button type="button" class="mxst-ck" data-a="wt" data-b="' . esc_attr( $bk ) . '" aria-label="Erledigt">✓</button></div>';
	}
	if ( '' !== $wt ) {
		$h .= '<div class="mxst-card"><h3>🎯 Deine Wochenaufgaben</h3><p class="mxst-m2" style="margin:-4px 0 6px"><b>Diese Woche:</b> ' . esc_html( $W[2] ) . '</p>' . $wt . '</div>';
	}
	$h .= '<div class="mxst-card"><label class="mxst-o" style="margin:0 0 12px"><input type="checkbox" data-a="heute"' . ( empty( $d['heute_aus'] ) ? ' checked' : '' ) . ' style="width:22px;height:22px"><span>Meinen Stress-Plan zusätzlich in „Heute für dich“ anzeigen</span></label><button type="button" class="mxst-btn zw" data-a="neu">Neuen Stress-Check starten</button></div>';

	return $h . '</div>';
}

function mxst_js() {
	return <<<'HTML'
<script>(function(){var R=document.getElementById("mxst");if(!R||R.getAttribute("data-js"))return;R.setAttribute("data-js","1");var I=document.getElementById("mxst-in"),sure=0,qi=0,sel=[];
 function msg(t){var m=document.getElementById("mxst-m");if(m)m.textContent=t||""}
 var Q=Promise.resolve();function fok(){var on=false;R.querySelectorAll(".mxst-kp").forEach(function(x){if(!x.hidden)on=true});R.classList.toggle("fokus",on);var hb=R.querySelector(".mxst-kach button[data-t=\"hm\"]");if(hb)hb.classList.toggle("on",!on)}
 function dl(){return Array.prototype.filter.call(R.querySelectorAll("details"),function(x){return !x.closest(".mxst-kp[data-p=\"nv\"],.mxst-kp[data-p=\"sp\"]")})}
 function snap(){var o={p:[],d:[]};R.querySelectorAll(".mxst-kp").forEach(function(x){if(!x.hidden)o.p.push(x.getAttribute("data-p"))});dl().forEach(function(x,i){if(x.open)o.d.push(i)});return o}
 function put(h,inv){inv=inv||[];var o=snap(),y=window.pageYOffset,keep={};["nv","sp"].forEach(function(k){var e=R.querySelector(".mxst-kp[data-p=\""+k+"\"]");if(e&&!e.getAttribute("data-lazy")&&inv.indexOf(k)<0)keep[k]=e});I.innerHTML=h;for(var k in keep){var ph=R.querySelector(".mxst-kp[data-p=\""+k+"\"]");if(ph)ph.replaceWith(keep[k])}o.p.forEach(function(k){var e=R.querySelector(".mxst-kp[data-p=\""+k+"\"]");if(e&&!e.getAttribute("data-lazy")){e.hidden=false;var bt=R.querySelector(".mxst-kach button[data-t=\""+k+"\"]");if(bt)bt.classList.add("on")}});var ds=dl();ds.forEach(function(x){x.open=false});o.d.forEach(function(i){if(ds[i])ds[i].open=true});fok();document.documentElement.style.overflow="";window.scrollTo(0,y);inv.forEach(function(k){if(o.p.indexOf(k)>=0){var bt=R.querySelector(".mxst-kach button[data-t=\""+k+"\"]");if(bt)bt.click()}})}
 function ax(f,cb,bt){Q=Q.then(function(){return ax2(f,cb,bt)})}
 function ax2(f,cb,bt){return new Promise(function(res){ax3(f,function(d){try{cb(d)}finally{res()}},bt,res)})}
 function ax3(f,cb,bt,fail){var x=new FormData();for(var k in f){if(!f.hasOwnProperty(k))continue;if(Array.isArray(f[k])){f[k].forEach(function(v){x.append(k+"[]",v)})}else x.append(k,f[k])}if(R.getAttribute("data-g")){x.append("action","mxst_gast")}else{x.append("action","mxst");x.append("_ajax_nonce",R.getAttribute("data-n"))}if(bt)bt.disabled=true;
fetch(R.getAttribute("data-u"),{method:"POST",body:x,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(bt){bt.disabled=false;if(bt.getAttribute("data-t0"))bt.textContent=bt.getAttribute("data-t0")}if(!j||!j.success){msg((j&&j.data)||"Das hat nicht geklappt. Bitte noch einmal.");if(FF){FF();FF=null}fail();return}FF=null;cb(j.data)}).catch(function(){if(bt){bt.disabled=false;if(bt.getAttribute("data-t0"))bt.textContent=bt.getAttribute("data-t0")}msg("Keine Verbindung. Bitte noch einmal.");if(FF){FF();FF=null}fail()})}
 var FF=null;
 function zaehl(v){if(R.getAttribute("data-g"))return;var x=new FormData();x.append("action","mxst_stat");x.append("v",v);x.append("_ajax_nonce",R.getAttribute("data-n"));try{fetch(R.getAttribute("data-u"),{method:"POST",body:x,credentials:"same-origin",keepalive:true}).catch(function(){})}catch(e){}}
 if(window.IntersectionObserver&&!R.getAttribute("data-g")){var zo=new IntersectionObserver(function(l){if(l.some(function(x){return x.isIntersecting})){zo.disconnect();zaehl("auf")}});zo.observe(R)}
 function act(){var out=[];R.querySelectorAll("#mxst-form .mxst-q").forEach(function(p){var t=p.getAttribute("data-t"),b=p.getAttribute("data-b");if(t==="fo"){var r=sel.indexOf(b);if(r<0)return}out.push(p)});return out}
 function show(i){var q=act();if(!q.length)return;qi=Math.max(0,Math.min(q.length-1,i));R.querySelectorAll("#mxst-form .mxst-q").forEach(function(p){p.hidden=true});q[qi].hidden=false;if(q[qi].getAttribute("data-t")==="rt"){q[qi].querySelectorAll("[data-b]").forEach(function(d){if(d.tagName==="DIV")d.hidden=sel.indexOf(d.getAttribute("data-b"))<0})}var pb=R.querySelector(".mxst-pb i");if(pb)pb.style.width=Math.round(100*(qi+1)/q.length)+"%";var lb=R.querySelector(".mxst-pl");if(lb)lb.textContent=(qi+1)+"/"+q.length;var zu=R.querySelector("[data-a=zu]");if(zu)zu.style.visibility=qi?"visible":"hidden";var w=R.querySelector("[data-a=weiter]");if(w)w.hidden=qi===q.length-1;var pl=R.querySelector("[data-a=plan]");if(pl)pl.hidden=qi!==q.length-1;msg("");try{R.scrollIntoView({block:"start"})}catch(x){}}
 function weiter(){var q=act()[qi];if(!q)return;var t=q.getAttribute("data-t");
  if(t==="r"){if(sel.length<1){msg("Bitte wähle mindestens 1 Bereich.");return}}
  else if(t==="p"){if(q.querySelectorAll(".mxst-p:checked").length<5){msg("Bitte beantworte alle 5 Fragen.");return}}
  else if(t!=="rt"&&!q.querySelector(".mxst-f:checked")){msg("Bitte wähle etwas aus.");return}
  show(qi+1)}
R.addEventListener("input",function(e){var t=e.target;if(t.type==="range"){var o=document.getElementById(t.getAttribute("data-o"));if(o)o.textContent=t.value}
else if(t.classList&&t.classList.contains("mxst-su")){var P=t.closest(".mxst-bib"),q=t.value.trim().toLowerCase(),sr=P.querySelector(".mxst-sr"),on=P.querySelector(".mxst-ch button.on"),f=on?on.getAttribute("data-f"):"";if(!q){if(on&&on.getAttribute("data-a")==="bt"){on.click();return}sr.hidden=true;P.querySelector(".mxst-bv").hidden=f!=="";P.querySelectorAll(".mxst-grp").forEach(function(x){x.hidden=x.getAttribute("data-g")!==f});return}P.querySelector(".mxst-bv").hidden=true;P.querySelectorAll(".mxst-grp").forEach(function(x){x.hidden=true});var h="",n=0;P.querySelectorAll(".mxst-grp .mxst-uk").forEach(function(c){if(n<60&&c.getAttribute("data-q").indexOf(q)>=0){h+=c.outerHTML;n++}});sr.innerHTML=n?"<div class=\"mxst-ug\">"+h+"</div>":"<p class=\"mxst-m2\">Nichts gefunden. Versuch ein anderes Wort.</p>";sr.hidden=false}});
R.addEventListener("change",function(e){var t=e.target;if(t.classList&&t.classList.contains("mxst-gs")){var cv=t.value.split(":"),cb=t.closest(".mxst-bib").querySelector(".mxst-ch button[data-a=\""+cv[0]+"\"][data-"+(cv[0]==="bt"?"t":"f")+"=\""+cv[1]+"\"]");if(cb)cb.click();return}if(t.type==="radio"&&t.classList.contains("mxst-f")){setTimeout(weiter,220)}});
R.addEventListener("click",function(e){var a=e.target.closest?e.target.closest("a[href]"):null;if(!a||!R.contains(a)||e.metaKey||e.ctrlKey)return;var m=/[?&]ue=([a-z0-9]+)/.exec(a.getAttribute("href")||"");if(!m||a.getAttribute("href").indexOf("z=atem")<0)return;e.preventDefault();atemF(m[1],a.href)});
 function atemF(ue,href){if(document.querySelector(".mxst-ao"))return;var ov=document.createElement("div"),byp=false,alt=document.getElementById("mxat"),ap=alt?alt.parentNode:null,an=alt?alt.nextSibling:null;ov.className="mxst-ao";ov.innerHTML="<div class=\"mxst-ai\"><button type=\"button\" class=\"mxst-ax\">✕ Schließen</button><div class=\"mxst-ab\"><p class=\"mxst-al\">Lädt …</p></div></div>";document.body.appendChild(ov);document.documentElement.style.overflow="hidden";var b=ov.querySelector(".mxst-ab");
 var zu=function(){var en=ov.querySelector("#mxat-ende");byp=true;try{if(en&&en.textContent==="Beenden")en.click();if(en)en.click()}catch(x){}byp=false;if(alt&&ap){try{ap.insertBefore(alt,an)}catch(x){ap.appendChild(alt)}}if(ov.parentNode)ov.parentNode.removeChild(ov);document.documentElement.style.overflow="";setTimeout(function(){ax({"do":"stand"},function(d){put(d.html,d.inv)})},900)};
 ov.addEventListener("click",function(e){var t=e.target;if(t.closest(".mxst-ax")){zu();return}var en=t.closest("#mxat-ende");if(en&&!byp&&en.textContent!=="Beenden"){e.stopPropagation();e.preventDefault();zu()}},true);
 var los=function(){var k=b.querySelector("[data-mxat=\""+ue+"\"]"),en=b.querySelector("#mxat-ende"),bu=b.querySelector("#mxat-buehne");if(!k||!en||!bu){zu();location.href=href;return}
 var lab=function(){if(en.textContent==="Zurück zur Auswahl")en.textContent="Zurück zu Ruhepol"};if(window.MutationObserver)new MutationObserver(lab).observe(en,{childList:true,characterData:true,subtree:true});k.click();lab();if(!bu.classList.contains("an")){zu();location.href=href}};
 if(alt){b.innerHTML="";b.appendChild(alt);los();return}
 ax3({"do":"atem"},function(d){b.innerHTML=d.atem||"";b.querySelectorAll("script").forEach(function(sc){var c=document.createElement("script");c.text=sc.text;sc.parentNode.replaceChild(c,sc)});los()},null,function(){location.href=href})}
R.addEventListener("ended",function(e){var t=e.target;if(!t.classList||!t.classList.contains("mxst-au"))return;var gp=t.closest(".mxst-gp"),td=t.closest(".mxst-td"),ck=td?td.querySelector(".mxst-ck[data-a=done]"):null,M=t.closest(".mxst-ud");ax({"do":"gm",id:gp.getAttribute("data-gm"),v:gp.getAttribute("data-v")||"k",k:ck?ck.getAttribute("data-k"):""},function(d){if(M)M.hidden=true;document.documentElement.style.overflow="";put(d.html,d.inv)})},true);
R.addEventListener("click",function(e){var b=e.target.closest?e.target.closest("[data-a]"):null;if(!b||!R.contains(b))return;var a=b.getAttribute("data-a");
if(a==="start"){zaehl("beg");var it=R.querySelector(".mxst-hero"),fm=document.getElementById("mxst-form");if(it)it.hidden=true;if(fm)fm.hidden=false;show(0)}
else if(a==="kt"){var tt=b.getAttribute("data-t"),pn2=R.querySelector(".mxst-kp[data-p=\""+tt+"\"]");if(pn2&&pn2.getAttribute("data-lazy")){ax({"do":"panel",p:tt},function(d){var t=document.createElement("div");t.innerHTML=d.html;if(t.firstChild)pn2.replaceWith(t.firstChild);b.click()},b);return}var was=pn2&&!pn2.hidden;R.querySelectorAll(".mxst-kp").forEach(function(x){x.hidden=true});R.querySelectorAll(".mxst-kach button").forEach(function(x){x.classList.remove("on")});if(pn2&&!was){pn2.hidden=false;b.classList.add("on");try{pn2.scrollIntoView({block:"nearest"})}catch(x){}}fok()}
else if(a==="sf"){var pnf=b.closest(".mxst-kp"),fs=b.getAttribute("data-s");pnf.querySelectorAll(".mxst-fl button").forEach(function(x){x.classList.toggle("on",x===b)});pnf.setAttribute("data-f",fs);pnf.querySelectorAll(".mxst-sc").forEach(function(x){x.hidden=fs!==""&&fs!=="atem"&&x.getAttribute("data-s")!==fs})}
else if(a==="sw"){var w2=b.getAttribute("data-w");R.querySelectorAll(".mxst-wt button").forEach(function(x){x.classList.toggle("on",x===b)});R.querySelectorAll(".mxst-spw").forEach(function(x){x.hidden=x.getAttribute("data-w")!==w2})}
else if(a==="sx"){var pn=b.closest(".mxst-spw"),dw2=pn?pn.querySelector(".mxst-sdw"):null,tp=document.getElementById("mxst-sd-"+b.getAttribute("data-id"));if(dw2&&tp){var same=dw2.getAttribute("data-id")===b.getAttribute("data-id");dw2.innerHTML=same?"":tp.innerHTML;dw2.setAttribute("data-id",same?"":b.getAttribute("data-id"))}}
else if(a==="heute"){ax({"do":"heute",v:b.checked?"1":"0"},function(d){put(d.html,d.inv)},b)}
else if(a==="rk"){var k=b.getAttribute("data-b"),i=sel.indexOf(k);if(i>=0){sel.splice(i,1)}else{if(sel.length>=5){msg("Höchstens 5 Bereiche.");return}sel.push(k);msg("")}R.querySelectorAll("[data-a=rk]").forEach(function(x){var j=sel.indexOf(x.getAttribute("data-b")),em=x.querySelector("em");x.classList.toggle("on",j>=0);if(j>=0){if(!em){em=document.createElement("em");x.appendChild(em)}em.textContent=j+1}else if(em){x.removeChild(em)}})}
else if(a==="weiter"){weiter()}
else if(a==="bf"){var P=b.closest(".mxst-bib"),bf=b.getAttribute("data-f");P.querySelectorAll(".mxst-ch button").forEach(function(x){x.classList.toggle("on",x===b)});var su=P.querySelector(".mxst-su");if(su)su.value="";P.querySelector(".mxst-sr").hidden=true;P.querySelector(".mxst-bv").hidden=bf!=="";P.querySelectorAll(".mxst-grp").forEach(function(x){x.hidden=x.getAttribute("data-g")!==bf})}
else if(a==="tx"){var tt2=R.querySelector("template[data-k=\""+b.getAttribute("data-k")+"\"]"),Mt=R.querySelector(".mxst-td");if(!tt2||!Mt)return;Mt.querySelector(".mxst-ub").innerHTML=tt2.innerHTML;Mt.querySelectorAll("details").forEach(function(x){x.open=true});Mt.hidden=false;Mt.querySelector(".mxst-us").scrollTop=0;document.documentElement.style.overflow="hidden"}
else if(a==="frei"){var Mf=b.closest(".mxst-ud"),fid=Mf.getAttribute("data-id");if(!fid)return;ax({"do":"frei",id:fid},function(d){Mf.hidden=true;document.documentElement.style.overflow="";put(d.html,d.inv)},b)}
else if(a==="fr"){b.hidden=true;if(b.nextElementSibling)b.nextElementSibling.hidden=false}
else if(a==="bt"){var P3=b.closest(".mxst-bib"),ty=b.getAttribute("data-t"),sr3=P3.querySelector(".mxst-sr"),h3="";P3.querySelectorAll(".mxst-ch button").forEach(function(x){x.classList.toggle("on",x===b)});var su3=P3.querySelector(".mxst-su");if(su3)su3.value="";P3.querySelector(".mxst-bv").hidden=true;P3.querySelectorAll(".mxst-grp").forEach(function(x){x.hidden=true});P3.querySelectorAll(".mxst-grp .mxst-uk[data-t=\""+ty+"\"]").forEach(function(c){h3+=c.outerHTML});if(ty==="a"||ty==="m"){var ar=P3.querySelector(".mxst-row[data-r=\""+(ty==="a"?"atem":"medi")+"\"] .mxst-rs");if(ar){var al="";ar.querySelectorAll("a.mxst-uk").forEach(function(c){al+=c.outerHTML});h3=al+h3}}sr3.innerHTML="<div class=\"mxst-ug\">"+h3+"</div>";sr3.hidden=false}
else if(a==="ra"){var rw=b.closest(".mxst-row"),auf=rw.classList.toggle("auf");b.textContent=auf?"Weniger":"Alle ansehen"}
else if(a==="ux"){var P2=b.closest(".mxst-bib"),tp2=P2.querySelector("template[data-id=\""+b.getAttribute("data-id")+"\"]"),M=P2.querySelector(".mxst-ud");if(!tp2||!M)return;var hd=M.querySelector(".mxst-uh");hd.className=b.className.replace("mxst-uk","mxst-uh");hd.style.cssText=b.style.cssText;hd.innerHTML=b.innerHTML;M.querySelector(".mxst-ub").innerHTML=tp2.innerHTML;M.setAttribute("data-id",b.getAttribute("data-id"));M.hidden=false;M.querySelector(".mxst-us").scrollTop=0;document.documentElement.style.overflow="hidden"}
else if(a==="gv"){var gp=b.closest(".mxst-gp"),ga=gp.querySelector("audio"),gv=b.getAttribute("data-v");gp.querySelectorAll(".mxst-gv button").forEach(function(x){x.classList.toggle("on",x===b)});gp.setAttribute("data-v",gv);ga.pause();ga.src=ga.getAttribute("data-"+gv);ga.load()}
else if(a==="uz"){if(e.target.closest("[data-a]")!==b)return;b.closest(".mxst-ud").querySelectorAll("audio").forEach(function(x){x.pause()});b.closest(".mxst-ud").hidden=true;document.documentElement.style.overflow=""}
else if(a==="zu"){show(qi-1)}
else if(a==="plan"){var f={"do":"plan",bereiche:sel.slice()};R.querySelectorAll(".mxst-f:checked").forEach(function(c){var k=c.getAttribute("data-k");if(k.indexOf("fo_")===0&&sel.indexOf(k.slice(3))<0)return;(f[k]=f[k]||[]).push(c.value)});sel.forEach(function(k){var r=R.querySelector(".mxst-r[data-b="+k+"]");f["r_"+k]=r?r.value:5});f.p=[];R.querySelectorAll(".mxst-p:checked").forEach(function(c){f.p[parseInt(c.getAttribute("data-i"),10)]=c.value});var fm2=document.getElementById("mxst-form"),ca=document.getElementById("mxst-calc"),t0=Date.now(),li=ca?ca.querySelectorAll("li"):[],n0=0,iv=setInterval(function(){if(n0<li.length-1){li[n0].classList.add("ok");n0++}},750);if(ca){fm2.hidden=true;ca.hidden=false;try{R.scrollIntoView({block:"start"})}catch(x){}}FF=function(){clearInterval(iv);if(ca){ca.hidden=true;fm2.hidden=false;for(var i=0;i<li.length;i++)li[i].classList.remove("ok")}};ax(f,function(d){return new Promise(function(res){setTimeout(function(){clearInterval(iv);I.innerHTML=d.html;try{R.scrollIntoView({block:"start"})}catch(x){}res()},Math.max(0,3200-(Date.now()-t0)))})},b)}
else if(a==="done"){ax({"do":"done",k:b.getAttribute("data-k")},function(d){put(d.html,d.inv)},b)}
else if(a==="wt"){ax({"do":"wt",b:b.getAttribute("data-b")},function(d){put(d.html,d.inv)},b)}
else if(a==="pm"){ax({"do":"pm",v:b.getAttribute("data-v")},function(d){put(d.html,d.inv)},b)}
else if(a==="satz_n"){ax({"do":"satz_n"},function(d){put(d.html,d.inv)},b)}
else if(a==="swap"){ax({"do":"swap",k:b.getAttribute("data-k")},function(d){put(d.html,d.inv)},b)}
else if(a==="mom_s"){var ms=R.querySelector(".mxst-mstress");if(ms&&ms.value){var mt=R.querySelector(".mxst-mthema");ax({"do":"mom",v:ms.value,b:mt?mt.value:""},function(d){put(d.html,d.inv)},b)}else if(ms){ms.style.borderColor="#d6336c";ms.focus()}}
else if(a==="mom"){ax({"do":"mom",v:b.getAttribute("data-v")},function(d){put(d.html,d.inv)},b)}
else if(a==="mom_b"){ax({"do":"mom_b",b:b.getAttribute("data-b")},function(d){put(d.html,d.inv)},b)}
else if(a==="wk"){var f2={"do":"wk",p:[]};R.querySelectorAll(".mxst-wp:checked").forEach(function(c){f2.p[parseInt(c.getAttribute("data-i"),10)]=c.value});if(f2.p.filter(function(x){return x!==undefined}).length<5){msg("Bitte beantworte alle 5 Fragen.");return}R.querySelectorAll(".mxst-wr").forEach(function(r){f2["r_"+r.getAttribute("data-b")]=r.value});ax(f2,function(d){put(d.html,d.inv)},b)}
else if(a==="atem_ok"||a==="atem_nein"){ax({"do":a},function(d){put(d.html,d.inv)},b)}
else if(a==="neu"){if(!sure){sure=1;b.textContent="Wirklich neu starten? Der alte Plan wird ersetzt. Nochmal tippen zum Bestätigen.";return}ax({"do":"neu"},function(d){I.innerHTML=d.html;sure=0},b)}
})})();</script>
HTML;
}

function mxst_f_lesen() { // Check-Antworten aus $_POST: array( $f, $pp ) oder WP_Error
	$f = array();
	$B = mxsb_bereiche();
	$f['bereiche'] = array();
	foreach ( (array) ( $_POST['bereiche'] ?? array() ) as $v ) {
		$v = sanitize_key( wp_unslash( $v ) );
		if ( isset( $B[ $v ] ) && ! in_array( $v, $f['bereiche'], true ) && count( $f['bereiche'] ) < 5 ) {
			$f['bereiche'][] = $v;
		}
	}
	if ( count( $f['bereiche'] ) < 1 ) {
		return new WP_Error( 'mxst', 'Bitte wähle mindestens 1 Bereich.' );
	}
	foreach ( $f['bereiche'] as $b ) {
		$f[ 'r_' . $b ] = max( 1, min( 10, (int) ( $_POST[ 'r_' . $b ] ?? 5 ) ) );
		$f[ 'fo_' . $b ] = array();
		foreach ( (array) ( $_POST[ 'fo_' . $b ] ?? array() ) as $v ) {
			$v = sanitize_text_field( wp_unslash( $v ) );
			if ( isset( $B[ $b ][4][ $v ] ) ) {
				$f[ 'fo_' . $b ][] = $v;
			}
		}
	}
	foreach ( mxst_fragen_alle() as $k => $q ) {
		$f[ $k ] = array();
		foreach ( (array) ( $_POST[ $k ] ?? array() ) as $v ) {
			$v = sanitize_text_field( wp_unslash( $v ) );
			if ( isset( $q[2][ $v ] ) && ( 'm' === $q[1] || ! $f[ $k ] ) ) {
				$f[ $k ][] = $v;
			}
		}
	}
	$pp = mxst_pss_lesen();
	if ( count( $pp ) < 5 ) {
		return new WP_Error( 'mxst', 'Bitte beantworte alle 5 Fragen.' );
	}

	return array( $f, $pp );
}

// Gast-Check für die Produktseite: ohne Anmeldung, nichts wird gespeichert, am Ende geht es zum Kauf (Digistore)
// Belastung je Gruppe (0 bis 100, hoch = mehr Belastung) aus den Körper-Fragen und dem Stress-Fragebogen
function mxst_gruppen( $f, $pp ) {
	$gr = array(
		'k' => array( '🫀 Körper', array( 'ku_unruhe', 'ku_atem', 'ku_nacken', 'ku_reiz', 'ku_haltung', 'ku_zucken', 'ku_kitzel', 'ku_herz', 'ku_bauch', 'ku_schmerz', 'ku_wo' ) ),
		'g' => array( '🧠 Kopf und Gefühle', array( 'ku_kopf', 'ku_gefuehl', 'ku_angst', 'ku_ueber' ) ),
		'e' => array( '🌙 Erholung und Energie', array( 'ku_muede', 'ku_schlaf', 'ku_krank' ) ),
	);
	$mx = mxsb_koerper_max();
	$Q = mxsb_koerper_fragen();
	$o = array();
	foreach ( $gr as $g => $x ) {
		$ist = 0;
		$soll = 0;
		foreach ( $x[1] as $k ) {
			$a = (array) ( $f[ $k ] ?? array() );
			if ( ! $a || ! isset( $Q[ $k ] ) ) {
				continue;
			}
			$pk = 0;
			foreach ( $a as $v ) {
				$pk += (int) ( $Q[ $k ][4][ $v ] ?? 0 );
			}
			$ist += min( $mx[ $k ] ?? 3, $pk );
			$soll += $mx[ $k ] ?? 3;
		}
		$v = $soll ? $ist / $soll : null;
		if ( 'g' === $g && $pp ) {
			$ps = mxst_pss_wert( $pp ) / 20;
			$v = null === $v ? $ps : ( $v + $ps ) / 2;
		}
		if ( null !== $v ) {
			$o[ $g ] = array( $x[0], (int) round( 100 * max( 0, min( 1, $v ) ) ) );
		}
	}

	return $o;
}

function mxst_balken_html( $name, $v, $rechts = '' ) {
	$c = $v >= 60 ? '#c2255c' : ( $v >= 35 ? '#b8891c' : '#1a7a3d' );
	$t = $v >= 60 ? 'hoch' : ( $v >= 35 ? 'mittel' : 'niedrig' );

	return '<div style="margin:0 0 12px"><div style="display:flex;justify-content:space-between;gap:8px;margin:0 0 4px"><b>' . esc_html( $name ) . '</b><span style="color:' . $c . ';font-weight:700">' . esc_html( '' !== $rechts ? $rechts : $t ) . '</span></div><div style="height:10px;border-radius:999px;background:rgba(124,77,255,.14);overflow:hidden"><div style="height:100%;width:' . max( 4, (int) $v ) . '%;background:' . $c . ';border-radius:999px"></div></div></div>';
}

// Gast-Check: ausführliche Auswertung und Plan-Vorschau, nichts wird gespeichert; am Ende geht es zum Kauf (Digistore)
function mxst_gast_ergebnis( $f, $pp ) {
	$B = mxsb_bereiche();
	$plan = mxst_plan_bauen( $f, '' );
	$kauf = esc_url( mxst_kauf_url() );
	$w = mxst_wert( $f, $pp );
	$h = '';
	if ( null !== $w ) {
		$h .= mxst_wert_html( array( 'wert' => $w ) );
		$deut = $w >= 70 ? 'Dein Nervensystem findet schon gut in die Ruhe. Mit Ruhepol festigst du das und bleibst auch unter Druck gelassen.' : ( $w >= 40 ? 'Dein Nervensystem steht öfter unter Strom, als dir guttut. Das ist bei Dauerstress normal und lässt sich mit kleinen Übungen jeden Tag verändern.' : 'Dein Nervensystem läuft gerade im Daueralarm. Dein Körper braucht jetzt vor allem Regeneration und Erholung, in kleinen Schritten, die zu deinem Alltag passen.' );
		$h .= '<div class="mxst-card"><p style="margin:0">' . esc_html( $deut ) . '</p><p class="mxst-m2" style="margin:8px 0 0">Eine Orientierung aus deinen Antworten, keine medizinische Messung.</p></div>';
	}
	$gr = mxst_gruppen( $f, $pp );
	if ( $gr ) {
		$h .= '<div class="mxst-card"><h3>Woher dein Stress kommt</h3>';
		foreach ( $gr as $x ) {
			$h .= mxst_balken_html( $x[0], $x[1] );
		}
		$h .= '</div>';
	}
	$bl = '';
	foreach ( (array) ( $plan['areas'] ?? array() ) as $bk ) {
		if ( isset( $B[ $bk ] ) ) {
			$bl .= mxst_balken_html( $B[ $bk ][1] . ' ' . $B[ $bk ][0], (int) round( 10 * (int) ( $f[ 'r_' . $bk ] ?? 5 ) ), (int) ( $f[ 'r_' . $bk ] ?? 5 ) . ' von 10' );
		}
	}
	if ( '' !== $bl ) {
		$h .= '<div class="mxst-card"><h3>Was dich im Alltag belastet</h3>' . $bl . '</div>';
	}
	// Landkarte: der Plan bleibt ein Versprechen. Keine einzelnen Übungen, sondern Module mit Zahlen, nach deiner größten Belastung sortiert
	$bib = mxsb_bib();
	$S = mxsb_saeulen();
	$pf = mxst_profil( $f, $pp );
	$last = (array) ( $pf['w'] ?? array() );
	arsort( $last );
	$anz = array();
	$pm = 0;
	foreach ( $bib as $x ) {
		if ( 'pm' === $x[8] ) {
			$pm++;
		} elseif ( 'u' === $x[8] && empty( $x[10]['b'] ) ) {
			$anz[ $x[0] ] = ( $anz[ $x[0] ] ?? 0 ) + 1;
		}
	}
	$gut = null !== $w && $w >= 70;
	$hilfe = array(
		'n' => $gut ? 'Ruhe halten, auch wenn es laut wird' : 'Den Alarm runterfahren',
		'k' => $gut ? 'Anspannung lösen, Energie halten' : 'Anspannung abbauen',
		'm' => $gut ? 'Klar bleiben unter Druck' : 'Das Gedankenkarussell stoppen',
		'e' => $gut ? 'Gefühle gelassen halten' : 'Gefühle aushalten statt kämpfen',
		's' => $gut ? 'Innen Halt festigen' : 'Innen Halt finden',
		'r' => $gut ? 'Reserven auffüllen' : 'Wirklich abschalten und auftanken',
		'h' => $gut ? 'Belastbarkeit gezielt ausbauen' : 'Schritt für Schritt belastbarer werden',
	);
	$h .= '<div class="mxst-card"><h3>' . ( $gut ? 'So hältst du deine Ruhe auch unter Druck' : ( $w !== null && $w >= 40 ? 'So holst du dir die Ruhe zurück' : 'So kommst du aus dem Daueralarm' ) ) . '</h3><p class="mxst-m2" style="margin:-4px 0 10px">Dein Ruhepol-Plan besteht aus ' . count( $S ) . ' Bereichen. Jeden Tag bekommst du aus jedem Bereich eine kurze Übung, zusammen nur etwa 10 Minuten. Die Reihenfolge richtet sich nach deiner größten Belastung.</p>';
	foreach ( array_keys( $last ) as $sk ) {
		if ( ! isset( $S[ $sk ] ) ) {
			continue;
		}
		$h .= '<div style="display:flex;gap:10px;align-items:flex-start;border:1px solid rgba(124,77,255,.35);border-radius:14px;padding:10px 12px;margin:0 0 8px"><span style="font-size:24px;line-height:1.2">' . $S[ $sk ][1] . '</span><span><b>' . esc_html( $S[ $sk ][0] ) . ' · ' . (int) ( $anz[ $sk ] ?? 0 ) . ' Übungen</b><br><span class="mxst-m2">' . esc_html( $hilfe[ $sk ] ) . '</span></span></div>';
	}
	foreach ( (array) ( $pf['areas'] ?? array() ) as $lbk ) {
		if ( ! isset( $B[ $lbk ] ) ) {
			continue;
		}
		$ln = 0;
		foreach ( $bib as $x ) {
			if ( 'u' === $x[8] && ( $x[10]['b'] ?? '' ) === $lbk ) {
				$ln++;
			}
		}
		$h .= '<div style="display:flex;gap:10px;align-items:flex-start;border:1px solid rgba(124,77,255,.35);border-radius:14px;padding:10px 12px;margin:0 0 8px"><span style="font-size:24px;line-height:1.2">' . $B[ $lbk ][1] . '</span><span><b>' . esc_html( $B[ $lbk ][0] ) . ' · ' . $ln . ' Übungen</b><br><span class="mxst-m2">Nur für dein Thema, jeden Tag eine davon</span></span></div>';
	}
	$h .= '<div style="display:flex;gap:10px;align-items:flex-start;border:1px solid rgba(124,77,255,.35);border-radius:14px;padding:10px 12px;margin:0 0 8px"><span style="font-size:24px;line-height:1.2">🌬</span><span><b>Atmen · ' . ( function_exists( 'mxat_prog' ) ? max( 29, count( mxat_prog() ) ) : 29 ) . ' Programme</b><br><span class="mxst-m2">Vom schnellen Runterfahren bis zum langen Atemtraining</span></span></div>';
	$h .= '<div style="display:flex;gap:10px;align-items:flex-start;border:1px solid rgba(124,77,255,.35);border-radius:14px;padding:10px 12px;margin:0"><span style="font-size:24px;line-height:1.2">⚡</span><span><b>Powermoves · ' . (int) $pm . ' Übungen</b><br><span class="mxst-m2">30 Sekunden, die dich sofort wach und stark machen</span></span></div></div>';
	$W = mxsb_wochen();
	$h .= '<div class="mxst-card"><h3>Dein Weg in 4 Wochen</h3><p class="mxst-m2" style="margin:-4px 0 10px">Nur wenige Minuten am Tag, jede Woche mit einem klaren Ziel. Jeden Tag sind andere Übungen dran, es wird nie langweilig.</p>';
	foreach ( $W as $i => $wk ) {
		$h .= '<div style="border:' . ( 0 === $i ? '2px solid #7c4dff' : '1px solid rgba(124,77,255,.35)' ) . ';border-radius:14px;padding:12px;margin:0 0 10px"><b>Woche ' . ( $i + 1 ) . ' · ' . esc_html( $wk[0] ) . '</b><br><span>Nach Woche ' . ( $i + 1 ) . ' spürst du: ' . esc_html( lcfirst( rtrim( $wk[1], '.' ) ) ) . '.</span><p style="margin:8px 0 0;font-size:14px"><b>🎯 Wochenaufgabe:</b> ' . esc_html( $wk[2] ) . '</p></div>';
	}
	$h .= '</div>';
	$h .= '<div class="mxst-card"><h3>Das steckt im ganzen Ruhepol</h3><ul style="margin:0 0 12px 18px;padding:0;line-height:1.6"><li>Jeden Tag deine Übungen zum Abhaken, 4 Wochen lang</li><li>Rund 400 Übungen, Atemtraining und Notbremse</li><li>Wochen-Check, Verlauf und jeden Monat ein neuer Plan</li></ul><a class="mxst-btn" style="text-decoration:none" href="' . $kauf . '">Ruhepol kaufen</a><p class="mxst-m2" style="margin:8px 0 0;text-align:center">6,90 € pro Monat oder 59,90 € pro Jahr. Die ersten 3 Tage kostenlos.</p></div>';

	return $h;
}

function mxst_gast_html() {
	return '<div id="ruhepol-check" style="scroll-margin-top:100px"></div>' . '<script>(function(){var id="ruhepol-check";function go(){var e=document.getElementById(id);if(e)window.scrollTo(0,e.getBoundingClientRect().top+window.pageYOffset-100)}function run(){var n=0,stop=false;[].forEach.call(document.querySelectorAll("img[loading=lazy]"),function(i){i.loading="eager"});["wheel","touchstart","keydown"].forEach(function(ev){addEventListener(ev,function(){stop=true},{once:true,passive:true})});(function t(){if(stop||n++>12)return;go();setTimeout(t,200)})()}document.addEventListener("click",function(e){var a=e.target.closest&&e.target.closest("a[href$=\"#ruhepol-check\"]");if(!a)return;e.preventDefault();run()});if(location.hash==="#"+id){if(document.readyState==="complete")run();else addEventListener("load",run)}})();</script>' . mxst_css() . mxst_bild_css() . '<div id="mxst" data-g="1" data-u="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '"><div id="mxst-in">' . mxst_intro_html() . mxst_form_html() . '</div></div>' . mxst_js();
}
add_shortcode( 'mx_ruhepol_check', function () {
	if ( is_user_logged_in() && mxst_voll() ) {
		return '<p style="text-align:center"><a class="mxh-btn" href="' . esc_url( home_url( '/community/' ) ) . '">Zu deinem Ruhepol in der Community</a></p>';
	}

	return mxst_gast_html();
} );
add_action( 'wp_ajax_nopriv_mxst_gast', 'mxst_gast_ajax' );
add_action( 'wp_ajax_mxst_gast', 'mxst_gast_ajax' );
function mxst_gast_ajax() {
	$k = 'mxst_g_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$n = (int) get_transient( $k );
	if ( $n >= 30 ) {
		wp_send_json_error( 'Bitte versuche es in einer Stunde noch einmal.' );
	}
	set_transient( $k, $n + 1, HOUR_IN_SECONDS );
	if ( 'plan' !== sanitize_key( wp_unslash( $_POST['do'] ?? '' ) ) ) {
		wp_send_json_error( 'Das gehört zum vollen Ruhepol.' );
	}
	$r = mxst_f_lesen();
	if ( is_wp_error( $r ) ) {
		wp_send_json_error( $r->get_error_message() );
	}
	wp_send_json_success( array( 'html' => mxst_gast_ergebnis( $r[0], $r[1] ), 'inv' => array() ) );
}

function mxst_html( $uid ) {
	if ( ! mxst_sichtbar() ) {
		return '';
	}

	return mxst_css() . mxst_bild_css() . '<div id="mxst" data-n="' . esc_attr( wp_create_nonce( 'mxst' ) ) . '" data-u="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '"><div id="mxst-in">' . mxst_inner( $uid ) . '</div></div>' . mxst_js();
}

// Nur zum Zählen (Statistik, Kunden): Ruhepol wirklich geöffnet (auf) und Check begonnen (beg), höchstens einmal pro Stunde, keine Inhalte
add_action( 'wp_ajax_mxst_stat', function () {
	check_ajax_referer( 'mxst' );
	$v = sanitize_key( wp_unslash( $_POST['v'] ?? '' ) );
	if ( in_array( $v, array( 'auf', 'beg' ), true ) && function_exists( 'mxcs_ans_log' ) ) {
		mxcs_ans_log( get_current_user_id(), 'rp:' . $v );
	}
	wp_send_json_success();
} );
add_action( 'wp_ajax_mxst', function () {
	check_ajax_referer( 'mxst' );
	if ( ! mxst_sichtbar() ) {
		wp_send_json_error( 'Kein Zugriff.' );
	}
	$uid = get_current_user_id();
	$lk = mxst_sperre( $uid );
	if ( '' === $lk ) {
		wp_send_json_error( 'Einen Moment, es läuft noch eine Aktion. Bitte noch einmal.' );
	} register_shutdown_function( 'mxst_entsperren', $lk );
	$GLOBALS['mxst_plan_neu'] = false;
	$d = mxst_daten( $uid );
	$do = sanitize_key( wp_unslash( $_POST['do'] ?? '' ) );
	$heute = mxst_heute();
	if ( ! mxst_voll() && ! in_array( $do, array( 'plan', 'neu' ), true ) ) {
		wp_send_json_error( 'Das gehört zum vollen Ruhepol.' );
	}
	if ( 'atem' === $do ) { // Atemübung als Fenster über Ruhepol: die Atem-Ansicht wird nachgeladen, man bleibt auf der Seite
		if ( ! function_exists( 'mxat_html' ) ) { wp_send_json_error( 'Die Atemübungen sind gerade nicht erreichbar.' ); }
		wp_send_json_success( array( 'atem' => mxat_html( $uid ) ) );
	}
	if ( 'panel' === $do ) { // ein großes Teil nachladen (Werkzeugkasten, Mein Plan)
		wp_send_json_success( array( 'html' => mxst_panel_html( $uid, mxst_nachziehen( $uid, $d ), sanitize_key( wp_unslash( $_POST['p'] ?? '' ) ) ) ) );
	}
	if ( 'plan' === $do ) {
		$l = (int) get_user_meta( $uid, 'mxst_laeuft', true );
		if ( $l && time() - $l < 2 * MINUTE_IN_SECONDS ) {
			wp_send_json_error( 'Der Plan wird schon geschrieben. Bitte kurz warten.' );
		}
		$r = mxst_f_lesen();
		if ( is_wp_error( $r ) ) {
			wp_send_json_error( $r->get_error_message() );
		}
		list( $f, $pp ) = $r;
		update_user_meta( $uid, 'mxst_laeuft', time() );
		$ziel = mxst_voll() ? mxst_ziel_ki( $f ) : ''; // Vorschau ohne KI: fester Zieltext, keine Kosten
		$plan = mxst_plan_bauen( $f, $ziel );
		delete_user_meta( $uid, 'mxst_laeuft' );
		$alt = $d;
		$d = array( 'f' => $f, 'plan' => $plan, 'start' => time(), 'start_d' => $heute, 'wk' => array( 0 => array( 'p' => $pp, 'r' => mxst_r_lesen( $f['bereiche'], $f ) ) ), 'mom' => array(), 'wt' => array(), 'done' => array(), 'pm' => array(), 'ers' => array(), 'atem_ent' => array() );
		$fr = mxst_frueher_mit( $alt ); // lief noch ein Plan, wird er hier abgelegt
		if ( $fr ) {
			$d['frueher'] = $fr;
		}
		$d = mxst_behalten( $d, $alt );
		$wert = mxst_wert( $f, $pp );
		if ( null !== $wert ) {
			$d['wert'] = $wert;
		}
		if ( ! mxst_voll() ) {
			$d['vorschau'] = 1;
		}
		mxst_speichern( $uid, $d );
	} elseif ( ! mxst_plan_ok( $d ) ) {
		wp_send_json_success( array( 'html' => mxst_inner( $uid ) ) );
	} elseif ( 'done' === $do ) {
		$k = (string) wp_unslash( $_POST['k'] ?? '' );
		if ( preg_match( '/^[mta]:[a-z0-9_:]{1,40}$/', $k ) ) {
			$l = (array) ( $d['done'][ $heute ] ?? array() );
			if ( isset( $l[ $k ] ) ) {
				unset( $l[ $k ] );
			} else {
				$l[ $k ] = 1;
			}
			$d['done'][ $heute ] = $l;
			$d['done'] = array_slice( (array) $d['done'], -200, null, true );
			mxst_speichern( $uid, $d );
		}
	} elseif ( 'pm' === $do ) {
		$v = (int) ( $_POST['v'] ?? 1 ) < 0 ? -1 : 1;
		$d['pm'][ $heute ] = max( 0, min( 20, (int) ( $d['pm'][ $heute ] ?? 0 ) + $v ) );
		$d['pm'] = array_slice( (array) $d['pm'], -200, null, true );
		mxst_speichern( $uid, $d );
	} elseif ( 'swap' === $do ) {
		$k = (string) wp_unslash( $_POST['k'] ?? '' );
		if ( preg_match( '/^([mta]):([a-z0-9_:]{1,40})$/', $k, $mm ) ) {
			$z = mxst_zeilen( $uid, $d );
			$blk = $mm[1];
			$p = mxst_profil_d( $d );
			$bib = mxsb_bib();
			$nicht = array();
			$akt = '';
			foreach ( $z['bl'][ $blk ] as $r ) {
				if ( ! empty( $r['id'] ) ) {
					$nicht[] = $r['id'];
					if ( $r['key'] === $k ) {
						$akt = $r['id'];
					}
				}
			}
			if ( '' !== $akt ) {
				$art = 'pm' === $bib[ $akt ][8] ? 'pm' : null;
				$maxmin = max( 3, (int) ceil( $bib[ $akt ][3] ) + 2 );
				$be = array();
				$neu = mxst_waehle( $p, $z['ak'], (int) gmdate( 'z' ) + (int) wp_date( 'G' ), $blk, 'pm' === $art ? 1 : $maxmin, $be, $nicht, $art );
				if ( '' !== $akt ) {
					$d['nein_z'][ $akt ] = (int) ( $d['nein_z'][ $akt ] ?? 0 ) + 1;
					if ( $d['nein_z'][ $akt ] >= 2 ) {
						$d['nein'][ $akt ] = 1;
						$d['nein'] = array_slice( (array) $d['nein'], -40, null, true );
					}
				}
				if ( '' !== $neu ) {
					$d['ers'][ $heute ][ $k ] = $neu;
					$d['ers'] = array_slice( (array) $d['ers'], -10, null, true );
					unset( $d['done'][ $heute ][ $k ] );
					mxst_speichern( $uid, $d );
				}
			}
		}
	} elseif ( 'wk' === $do ) {
		$pp = mxst_pss_lesen();
		if ( count( $pp ) < 5 ) {
			wp_send_json_error( 'Bitte beantworte alle 5 Fragen.' );
		}
		$ak = max( 1, min( 4, mxst_woche_nr( $d ) ) );
		$ar = (array) ( $d['plan']['areas'] ?? array() );
		$r = array();
		foreach ( $ar as $b ) {
			$r[ $b ] = max( 1, min( 10, (int) ( $_POST[ 'r_' . $b ] ?? 5 ) ) );
		}
		$d['wk'][ $ak ] = array( 'p' => $pp, 'r' => $r, 't' => time() );
		ksort( $d['wk'] );
		$d = mxst_anpassen( $uid, $d, $ak );
		mxst_speichern( $uid, $d );
	} elseif ( 'mom' === $do ) {
		$mb = sanitize_key( wp_unslash( $_POST['b'] ?? '' ) );
		if ( 'sonst' !== $mb && ! in_array( $mb, (array) ( $d['plan']['areas'] ?? array() ), true ) ) {
			$mb = '';
		}
		$d['mom'][] = array( time(), max( 1, min( 10, (int) ( $_POST['v'] ?? 5 ) ) ), $mb );
		$d['mom'] = array_slice( array_values( (array) $d['mom'] ), -200 );
		mxst_speichern( $uid, $d );
	} elseif ( 'mom_b' === $do ) {
		$b = sanitize_key( wp_unslash( $_POST['b'] ?? '' ) );
		$n = count( (array) ( $d['mom'] ?? array() ) );
		if ( $n && ( 'sonst' === $b || in_array( $b, (array) ( $d['plan']['areas'] ?? array() ), true ) ) && empty( $d['mom'][ $n - 1 ][2] ) && time() - (int) $d['mom'][ $n - 1 ][0] < 20 * MINUTE_IN_SECONDS ) {
			$d['mom'][ $n - 1 ][2] = $b;
			mxst_speichern( $uid, $d );
		}
	} elseif ( 'satz_n' === $do ) {
		$d['satz_n'] = ( (int) ( $d['satz_n'] ?? 0 ) + 1 ) % 50;
		mxst_speichern( $uid, $d );
	} elseif ( 'frei' === $do ) {
		$id = sanitize_key( wp_unslash( $_POST['id'] ?? '' ) );
		if ( isset( mxsb_bib()[ $id ] ) ) {
			$l = (array) ( $d['frei'][ $heute ] ?? array() );
			if ( ! in_array( $id, $l, true ) && count( $l ) < 60 ) {
				$l[] = $id;
			}
			$d['frei'] = array_slice( (array) ( $d['frei'] ?? array() ), -120, null, true );
			$d['frei'][ $heute ] = $l;
			mxst_speichern( $uid, $d );
		}
	} elseif ( 'gm' === $do ) { // gesprochene Meditation zu Ende gehört: im Plan abhaken (oder als freie Übung zählen) und zur Meditationszeit rechnen
		$gid = sanitize_key( wp_unslash( $_POST['id'] ?? '' ) );
		$gmm = mxsb_meditationen();
		if ( isset( $gmm[ $gid ] ) ) {
			$wk = (string) wp_unslash( $_POST['k'] ?? '' );
			$hit = '';
			if ( mxst_plan_ok( $d ) ) {
				$zz = mxst_zeilen( $uid, $d );
				foreach ( $zz['bl'] as $zl ) {
					foreach ( $zl as $zr ) {
						if ( 'gm_' . $gid === (string) ( $zr['id'] ?? '' ) && ( '' === $hit || $zr['key'] === $wk ) ) {
							$hit = $zr['key'];
						}
					}
				}
			}
			if ( '' !== $hit ) {
				$d['done'][ $heute ][ $hit ] = 1;
				$d['done'] = array_slice( (array) $d['done'], -200, null, true );
			} else {
				$l = (array) ( $d['frei'][ $heute ] ?? array() );
				if ( ! in_array( 'gm_' . $gid, $l, true ) && count( $l ) < 60 ) {
					$l[] = 'gm_' . $gid;
				}
				$d['frei'] = array_slice( (array) ( $d['frei'] ?? array() ), -120, null, true );
				$d['frei'][ $heute ] = $l;
			}
			mxst_speichern( $uid, $d );
			mxst_gm_zaehlen( $uid, $gid, 'l' === ( $_POST['v'] ?? '' ) ? (int) $gmm[ $gid ]['l'] : (int) $gmm[ $gid ]['k'] );
		}
	} elseif ( 'heute' === $do ) {
		if ( '0' === (string) ( $_POST['v'] ?? '1' ) ) {
			$d['heute_aus'] = 1;
		} else {
			unset( $d['heute_aus'] );
		} mxst_speichern( $uid, $d );
	} elseif ( 'wt' === $do ) {
		$b = sanitize_key( wp_unslash( $_POST['b'] ?? '' ) );
		$ak = max( 1, min( 4, mxst_woche_nr( $d ) ) );
		if ( in_array( $b, (array) ( $d['plan']['areas'] ?? array() ), true ) ) {
			if ( ! empty( $d['wt'][ $ak ][ $b ] ) ) {
				unset( $d['wt'][ $ak ][ $b ] );
			} else {
				$d['wt'][ $ak ][ $b ] = 1;
			} mxst_speichern( $uid, $d );
		}
	} elseif ( 'atem_ok' === $do || 'atem_nein' === $do ) {
		$ak = max( 1, min( 4, mxst_woche_nr( $d ) ) );
		if ( 'atem_ok' === $do ) {
			$vor = mxst_atem_vorschlag( (array) ( $d['f'] ?? array() ), $ak, $uid );
			if ( $vor ) {
				update_user_meta( $uid, 'mxat_plan', $vor );
				$d['atem_von_uns'] = $ak;
				$d['atem_hash'] = md5( wp_json_encode( mxat_plan_eigen( $uid ) ) );
			}
		}
		$d['atem_ent'][ $ak ] = 'atem_ok' === $do ? 'ok' : 'nein';
		mxst_speichern( $uid, $d );
	} elseif ( 'neu' === $do ) {
		$alt = $d;
		$d = mxst_behalten( array( 'frueher' => mxst_frueher_mit( $alt ) ), $alt );
		mxst_speichern( $uid, $d );
	}
	$html = mxst_inner( $uid );
	// Welche bereits geladenen großen Teile veraltet sind und neu geholt werden müssen
	$inv = array();
	if ( in_array( $do, array( 'done', 'pm', 'gm' ), true ) ) {
		$inv = array( 'sp' );
	}
	if ( 'wk' === $do || ! empty( $GLOBALS['mxst_plan_neu'] ) ) {
		$inv = array( 'sp', 'nv' );
	}
	wp_send_json_success( array( 'html' => $html, 'inv' => $inv ) );
} );
