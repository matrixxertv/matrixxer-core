<?php
/**
 * Matrixxer Core: Rezensionen mit Gesundheitsbezug finden und auf "Ausstehend" (Entwurf) setzen. Funktionen: mxrf_*
 * Werkzeuge → Rezensionen prüfen. Nichts passiert automatisch: erst Liste ansehen, dann bestätigen. Rückgängig möglich.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mxrf_meta_ids( $key ) {
	global $wpdb; return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT comment_id FROM {$wpdb->commentmeta} WHERE meta_key = %s", $key ) ) );
}
function mxrf_woerter_standard() {
	return "husten\nasthma\nallergi\nschmerz\nmigräne\nkrebs\ntumor\nheilung\ngeheilt\nheilt\nkrankheit\ndiagnose\nmedikament\ntablette\nentzünd\ninfekt\nfieber\ngrippe\nerkältung\nhexenschuss\nbandscheibe\narthrose\nrheuma\nekzem\nneurodermitis\neisprung\nkinderwunsch\nunfruchtbar\ntinnitus\nblutdruck\ndiabet\nzahnstein\nlinderung\nlindert\nchronisch";
}
function mxrf_woerter() {
	$t = (string) get_option( 'mxrf_woerter', '' ); if ( '' === trim( $t ) ) { $t = mxrf_woerter_standard(); }
	$w = array_filter( array_map( 'trim', preg_split( '/\r?\n/', mb_strtolower( $t ) ) ) );
	return array_values( array_unique( $w ) );
}
function mxrf_treffer( $text, $woerter ) {
	$t = mb_strtolower( wp_strip_all_tags( $text ) ); $x = array();
	foreach ( $woerter as $w ) { if ( '' !== $w && false !== mb_strpos( $t, $w ) ) { $x[] = $w; } }
	return $x;
}
function mxrf_markiere( $text, $woerter ) {
	$h = esc_html( wp_strip_all_tags( $text ) );
	foreach ( $woerter as $w ) { $h = preg_replace( '/(' . preg_quote( esc_html( $w ), '/' ) . ')/iu', '<mark>$1</mark>', $h ); }
	return $h;
}

function mxrf_hinweis() {
	$t = trim( (string) get_option( 'mxrf_hinweis', '' ) );
	return '' !== $t ? $t : 'Dieser Text wurde gekürzt, weil wir gesundheitsbezogene Aussagen zu unseren Produkten nicht veröffentlichen dürfen.';
}
function mxrf_hinweis2() {
	$t = trim( (string) get_option( 'mxrf_hinweis2', '' ) );
	return '' !== $t ? $t : 'Der Text dieser Bewertung wurde ausgeblendet, weil wir gesundheitsbezogene Aussagen zu unseren Produkten nicht veröffentlichen dürfen. Die Sternebewertung bleibt bestehen.';
}
function mxrf_hinweis3() {
	$t = trim( (string) get_option( 'mxrf_hinweis3', '' ) );
	return '' !== $t ? $t : 'Den Text dieser Bewertung können nur angemeldete Nutzer lesen. Bitte logge dich ein. Die Sternebewertung bleibt bestehen.';
}
function mxrf_ist_privat( $c ) { if ( get_option( 'mxrf_alle' ) && ( is_object( $c ) ? 'product' === get_post_type( $c->comment_post_ID ) : true ) ) { return true; } $id = is_object( $c ) ? (int) $c->comment_ID : (int) $c; return $id && '' !== (string) get_comment_meta( $id, 'mxrf_privat', true ); }
foreach ( array( 'comment_text', 'get_comment_text', 'comment_excerpt', 'get_comment_excerpt' ) as $mxrf_f ) {
	add_filter( $mxrf_f, function ( $t, $c = null ) {
		if ( ! is_user_logged_in() && $c && mxrf_ist_privat( $c ) ) { return '<em>' . esc_html( mxrf_hinweis3() ) . '</em>'; }
		return $t;
	}, 99, 2 );
}
function mxrf_text( $c ) {
	if ( ! is_user_logged_in() && mxrf_ist_privat( $c ) ) { return mxrf_hinweis3(); }
	return (string) $c->comment_content;
}
function mxrf_nur_sterne() { return '[' . mxrf_hinweis2() . ']'; }
function mxrf_kuerzen_text( $text, $woerter ) {
	$teile = preg_split( '/(?<=[.!?…])\s+|\r?\n+/u', trim( wp_strip_all_tags( $text ) ) ); $keep = array();
	foreach ( (array) $teile as $t ) { $t = trim( $t ); if ( '' !== $t && ! mxrf_treffer( $t, $woerter ) ) { $keep[] = $t; } }
	return trim( implode( ' ', $keep ) );
}
function mxrf_geht( $orig, $kurz ) { $o = mb_strlen( trim( wp_strip_all_tags( $orig ) ) ); return mb_strlen( $kurz ) >= 25 && $o > 0 && mb_strlen( $kurz ) / $o >= 0.6; }
function mxrf_mit_hinweis( $kurz ) { return $kurz . "\n\n[Gekürzt: " . mxrf_hinweis() . ']'; }
add_action( 'admin_menu', function () {
	add_management_page( 'Rezensionen prüfen', 'Rezensionen prüfen', 'manage_options', 'mxrf', 'mxrf_seite' );
} );
function mxrf_seite() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$msg = '';
	if ( isset( $_POST['mxrf_aktion'] ) && check_admin_referer( 'mxrf' ) ) {
		$a = sanitize_key( $_POST['mxrf_aktion'] );
		if ( 'woerter' === $a ) { update_option( 'mxrf_woerter', sanitize_textarea_field( wp_unslash( $_POST['woerter'] ?? '' ) ), false ); $msg = 'Wörter gespeichert.'; }
		if ( 'ausblenden' === $a ) {
			$ids = array_map( 'intval', (array) ( $_POST['ids'] ?? array() ) ); $n = 0; $log = (array) get_option( 'mxrf_log', array() );
			foreach ( $ids as $id ) { if ( $id && wp_set_comment_status( $id, 'hold' ) ) { $log[] = $id; $n++; } }
			update_option( 'mxrf_log', array_values( array_unique( $log ) ), false ); $msg = $n . ' Rezensionen auf „Ausstehend“ gesetzt. Sie sind jetzt nicht mehr öffentlich sichtbar.';
		}
		if ( 'privat' === $a ) {
			$ids = array_map( 'intval', (array) ( $_POST['ids'] ?? array() ) ); $n = 0; $log = (array) get_option( 'mxrf_log', array() );
			foreach ( $ids as $id ) { if ( $id ) { update_comment_meta( $id, 'mxrf_privat', 1 ); wp_set_comment_status( $id, 'approve' ); $log = array_diff( $log, array( $id ) ); $n++; } }
			update_option( 'mxrf_log', array_values( $log ), false ); $msg = $n . ' Rezensionen sind jetzt öffentlich mit Sternen, der Text nur für eingeloggte Nutzer.';
		}
		if ( 'orig_privat' === $a ) {
			$n = 0; foreach ( (function(){ $r=array(); foreach ( mxrf_meta_ids( 'mxrf_orig' ) as $i ) { $c=get_comment( $i ); if ( $c ) { $r[]=$c; } } return $r; })() as $k ) {
				$o = (string) get_comment_meta( $k->comment_ID, 'mxrf_orig', true );
				if ( '' !== $o ) { wp_update_comment( wp_slash( array( 'comment_ID' => $k->comment_ID, 'comment_content' => $o ) ) ); update_comment_meta( $k->comment_ID, 'mxrf_privat', 1 ); wp_set_comment_status( $k->comment_ID, 'approve' ); delete_comment_meta( $k->comment_ID, 'mxrf_orig' ); $n++; }
			}
			$msg = $n . ' gekürzte Rezensionen auf das Original zurückgesetzt. Der Text ist nur für eingeloggte Nutzer sichtbar.';
		}
		if ( 'alle_oeffentlich' === $a ) {
			$n = 0; foreach ( get_comments( array( 'meta_key' => 'mxrf_privat', 'status' => 'all', 'number' => 0 ) ) as $k ) { delete_comment_meta( $k->comment_ID, 'mxrf_privat' ); $n++; }
			$msg = $n . ' Rezensionen sind wieder für alle komplett sichtbar.';
		}
		if ( 'alle_an' === $a ) { update_option( 'mxrf_alle', 1, false ); $msg = 'Aktiv: Auf der ganzen Website sehen Besucher ohne Login bei allen Produktbewertungen nur die Sterne.'; }
		if ( 'alle_aus' === $a ) { delete_option( 'mxrf_alle' ); $msg = 'Aus: Die Bewertungstexte sind wieder normal sichtbar (außer bei einzeln markierten).'; }
		if ( 'hinweis3' === $a ) { update_option( 'mxrf_hinweis3', sanitize_text_field( wp_unslash( $_POST['hinweis3'] ?? '' ) ), false ); $msg = 'Hinweistext gespeichert.'; }
		if ( 'hinweis' === $a ) { update_option( 'mxrf_hinweis2', sanitize_text_field( wp_unslash( $_POST['hinweis2'] ?? '' ) ), false ); update_option( 'mxrf_hinweis', sanitize_text_field( wp_unslash( $_POST['hinweis'] ?? '' ) ), false ); $msg = 'Hinweistext gespeichert (gilt für künftig gekürzte Rezensionen).'; }
		if ( 'kuerzen' === $a ) {
			$ids = array_map( 'intval', (array) ( $_POST['kids'] ?? array() ) ); $n = 0; $log = (array) get_option( 'mxrf_log', array() ); $wl = mxrf_woerter();
			foreach ( $ids as $id ) {
				$k = get_comment( $id ); if ( ! $k ) { continue; }
				$kurz = mxrf_kuerzen_text( $k->comment_content, $wl ); $neu = mxrf_geht( $k->comment_content, $kurz ) ? mxrf_mit_hinweis( $kurz ) : mxrf_nur_sterne();
				if ( '' === (string) get_comment_meta( $id, 'mxrf_orig', true ) ) { update_comment_meta( $id, 'mxrf_orig', $k->comment_content ); }
				wp_update_comment( wp_slash( array( 'comment_ID' => $id, 'comment_content' => $neu ) ) );
				wp_set_comment_status( $id, 'approve' ); $log = array_diff( $log, array( $id ) ); $n++;
			}
			update_option( 'mxrf_log', array_values( $log ), false ); $msg = $n . ' Rezensionen gekürzt und wieder öffentlich gemacht.';
		}
		if ( 'orig' === $a ) {
			$n = 0; foreach ( (function(){ $r=array(); foreach ( mxrf_meta_ids( 'mxrf_orig' ) as $i ) { $c=get_comment( $i ); if ( $c ) { $r[]=$c; } } return $r; })() as $k ) {
				$o = (string) get_comment_meta( $k->comment_ID, 'mxrf_orig', true );
				if ( '' !== $o ) { wp_update_comment( wp_slash( array( 'comment_ID' => $k->comment_ID, 'comment_content' => $o ) ) ); wp_set_comment_status( $k->comment_ID, 'hold' ); delete_comment_meta( $k->comment_ID, 'mxrf_orig' ); $n++; }
			}
			$msg = $n . ' Rezensionen auf den Originaltext zurückgesetzt und ausgeblendet.';
		}
		if ( 'zurueck' === $a ) {
			$log = (array) get_option( 'mxrf_log', array() ); $n = 0;
			foreach ( $log as $id ) { if ( wp_set_comment_status( (int) $id, 'approve' ) ) { $n++; } }
			update_option( 'mxrf_log', array(), false ); $msg = $n . ' Rezensionen wieder freigegeben.';
		}
	}
	$w = mxrf_woerter();
	$c = get_comments( array( 'post_type' => 'product', 'status' => 'approve', 'number' => 0, 'orderby' => 'comment_date_gmt', 'order' => 'DESC' ) );
	$liste = array();
	foreach ( $c as $k ) { $tr = mxrf_treffer( $k->comment_content, $w ); if ( $tr ) { $liste[] = array( $k, $tr ); } }
	echo '<div class="wrap"><h1>Rezensionen prüfen</h1>';
	if ( $msg ) { echo '<div class="notice notice-success"><p>' . esc_html( $msg ) . '</p></div>'; }
	echo '<p>Hier siehst du Rezensionen, in denen Wörter zu Krankheit, Schmerzen oder Heilung vorkommen. Du entscheidest selbst: Rezensionen mit mehreren Treffern sind schon angehakt, die mit nur einem Treffer nicht. Hake an, was ausgeblendet werden soll, und klicke unten auf den Knopf. Die Rezensionen werden nicht gelöscht, sondern nur auf „Ausstehend“ gesetzt. Das kannst du jederzeit rückgängig machen.</p>';
	usort( $liste, function ( $a, $b ) { return count( $b[1] ) <=> count( $a[1] ); } );
	echo '<p><b>' . count( $c ) . '</b> öffentliche Rezensionen geprüft, <b>' . count( $liste ) . '</b> mit Treffern.</p>';
	if ( $liste ) {
		echo '<form method="post">'; wp_nonce_field( 'mxrf' ); echo '<p><label><input type="checkbox" onclick="document.querySelectorAll(\'.mxrf-c\').forEach(function(x){x.checked=this.checked}.bind(this))"> Alle an- oder abwählen</label></p>';
		echo '<table class="widefat striped"><thead><tr><th style="width:30px"></th><th style="width:150px">Produkt / Autor</th><th style="width:60px">Treffer</th><th>Text (Treffer markiert)</th></tr></thead><tbody>';
		foreach ( $liste as $r ) {
			$k = $r[0]; echo '<tr><td><input class="mxrf-c" type="checkbox" name="ids[]" value="' . (int) $k->comment_ID . '"' . ( count( $r[1] ) >= 2 ? ' checked' : '' ) . '></td><td>' . esc_html( get_the_title( $k->comment_post_ID ) ) . '<br><small>' . esc_html( $k->comment_author ) . '</small></td><td>' . count( $r[1] ) . '</td><td>' . mxrf_markiere( $k->comment_content, $r[1] ) . '</td></tr>';
		}
		echo '</tbody></table><p><button class="button button-primary button-large" name="mxrf_aktion" value="privat">Angehakte: Sterne öffentlich, Text nur für eingeloggte Nutzer</button> <button class="button" name="mxrf_aktion" value="ausblenden">Angehakte ganz ausblenden (Ausstehend)</button></p></form>';
	}
	$log = (array) get_option( 'mxrf_log', array() );
	if ( $log ) { echo '<hr><form method="post">'; wp_nonce_field( 'mxrf' ); echo '<input type="hidden" name="mxrf_aktion" value="zurueck"><p>Zuletzt ausgeblendet: ' . count( $log ) . ' Rezensionen.</p><p><button class="button">Alle wieder freigeben</button></p></form>'; }
	$np = count( mxrf_meta_ids( 'mxrf_privat' ) );
	global $wpdb;
	$ngek = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_content LIKE '%[Gekürzt:%'" );
	$nsterne = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_content LIKE %s", '%' . $wpdb->esc_like( mxrf_nur_sterne() ) . '%' ) );
	echo '<div class="notice notice-warning inline"><p>Diagnose: <b>' . $ngek . '</b> Rezensionen mit „[Gekürzt:“ im Text, <b>' . $nsterne . '</b> mit Nur-Sterne-Hinweis, <b>' . count( mxrf_meta_ids( 'mxrf_orig' ) ) . '</b> mit gespeichertem Original.</p></div>';
	echo '<div class="notice notice-success inline"><p><b>Alle Bewertungstexte für Besucher ohne Login verbergen:</b> ' . ( get_option( 'mxrf_alle' ) ? 'AKTIV' : 'aus' ) . '. Besucher sehen dann überall nur Sterne und Anzahl, eingeloggte Nutzer lesen den Text.</p><form method="post">'; wp_nonce_field( 'mxrf' ); echo '<input type="hidden" name="mxrf_aktion" value="' . ( get_option( 'mxrf_alle' ) ? 'alle_aus' : 'alle_an' ) . '"><button class="button button-primary">' . ( get_option( 'mxrf_alle' ) ? 'Ausschalten' : 'Einschalten' ) . '</button></form></div>';
	echo '<div class="notice notice-info inline"><p><b>' . (int) $np . '</b> Rezensionen sind „nur für eingeloggte Nutzer“ markiert. Besucher ohne Login sehen dort die Sterne und einen Hinweis, eingeloggte Nutzer den ganzen Text.</p>';
	echo '<form method="post" style="display:inline-block;margin-right:12px">'; wp_nonce_field( 'mxrf' ); echo '<input type="hidden" name="mxrf_aktion" value="orig_privat"><button class="button">Alle gekürzten auf das Original zurücksetzen und „nur für Eingeloggte“ markieren</button></form>';
	if ( $np ) { echo '<form method="post" style="display:inline-block">'; wp_nonce_field( 'mxrf' ); echo '<input type="hidden" name="mxrf_aktion" value="alle_oeffentlich"><button class="button">Markierung bei allen entfernen (wieder für alle sichtbar)</button></form>'; }
	echo '<form method="post" style="margin-top:10px">'; wp_nonce_field( 'mxrf' ); echo '<input type="hidden" name="mxrf_aktion" value="hinweis3"><label>Hinweistext für Besucher ohne Login:<br><input type="text" name="hinweis3" value="' . esc_attr( mxrf_hinweis3() ) . '" style="width:100%;max-width:760px"></label> <button class="button">Speichern</button></form></div>';
	// Kürzen
	$log2 = (array) get_option( 'mxrf_log', array() ); $kand = array();
	foreach ( get_comments( array( 'post_type' => 'product', 'status' => 'all', 'number' => 0, 'orderby' => 'comment_date_gmt', 'order' => 'DESC' ) ) as $k ) {
		if ( '' !== (string) get_comment_meta( $k->comment_ID, 'mxrf_orig', true ) ) { continue; }
		$ok = ( 'approved' === wp_get_comment_status( $k ) ) || in_array( (int) $k->comment_ID, array_map( 'intval', $log2 ), true );
		if ( ! $ok ) { continue; }
		$tr = mxrf_treffer( $k->comment_content, $w ); if ( $tr ) { $kand[] = array( $k, $tr ); }
	}
	echo '<hr><h2>Kürzen statt ausblenden</h2><p>Hier werden nur die Sätze entfernt, in denen ein Suchwort vorkommt. Der Rest der Rezension bleibt, dazu kommt ein Hinweis. Die Anzahl der Rezensionen und die Sterne bleiben erhalten. Das Original wird gespeichert und lässt sich zurückholen. <b>Zum Testen: hake zuerst nur 1 bis 10 an.</b> Rezensionen, bei denen weniger als 60 % des Textes übrig bleiben würden, werden nicht gekürzt: Dort bleiben nur die Sterne öffentlich, der Text wird durch einen Hinweis ersetzt. So bleibt die Anzahl der Rezensionen gleich.</p>';
	echo '<form method="post">'; wp_nonce_field( 'mxrf' ); echo '<input type="hidden" name="mxrf_aktion" value="hinweis"><p><label>Hinweistext unter gekürzten Rezensionen:<br><input type="text" name="hinweis" value="' . esc_attr( mxrf_hinweis() ) . '" style="width:100%;max-width:760px"></label></p><p><label>Hinweistext, wenn nur die Sterne bleiben:<br><input type="text" name="hinweis2" value="' . esc_attr( mxrf_hinweis2() ) . '" style="width:100%;max-width:760px"></label></p><p><button class="button">Speichern</button></p></form>';
	if ( $kand ) {
		echo '<form method="post">'; wp_nonce_field( 'mxrf' ); echo '<input type="hidden" name="mxrf_aktion" value="kuerzen"><p><label><input type="checkbox" onclick="var c=this.checked;document.querySelectorAll(\'.mxrf-k\').forEach(function(x){x.checked=c})"> Alle auswählen</label></p><table class="widefat striped"><thead><tr><th style="width:30px"></th><th style="width:140px">Produkt / Status</th><th style="width:38%">Vorher</th><th>Nachher</th></tr></thead><tbody>';
		foreach ( $kand as $r ) {
			$k = $r[0]; $kurz = mxrf_kuerzen_text( $k->comment_content, $w ); $geht = mxrf_geht( $k->comment_content, $kurz );
			echo '<tr><td><input class="mxrf-k" type="checkbox" name="kids[]" value="' . (int) $k->comment_ID . '"></td><td>' . esc_html( get_the_title( $k->comment_post_ID ) ) . '<br><small>' . esc_html( $k->comment_author ) . '<br>' . ( 'approved' === wp_get_comment_status( $k ) ? 'öffentlich' : 'ausgeblendet' ) . '</small></td><td>' . mxrf_markiere( $k->comment_content, $r[1] ) . '</td><td>' . ( $geht ? esc_html( $kurz ) . '<br><em style="color:#777">[Gekürzt: ' . esc_html( mxrf_hinweis() ) . ']</em>' : '<em style="color:#555">Zu viel müsste gekürzt werden. Es bleiben nur die Sterne, der Text wird ersetzt durch:</em><br><em style="color:#777">' . esc_html( mxrf_nur_sterne() ) . '</em>' ) . '</td></tr>';
		}
		echo '</tbody></table><p><button class="button button-primary">Angehakte veröffentlichen (gekürzt oder nur Sterne)</button></p></form>';
	} else { echo '<p>Keine Rezensionen zum Kürzen gefunden.</p>'; }
	if ( get_comments( array( 'meta_key' => 'mxrf_orig', 'status' => 'all', 'number' => 1 ) ) ) {
		echo '<form method="post">'; wp_nonce_field( 'mxrf' ); echo '<input type="hidden" name="mxrf_aktion" value="orig"><p><button class="button">Alle gekürzten Rezensionen auf das Original zurücksetzen und ausblenden</button></p></form>';
	}
	echo '<hr><h2>Suchwörter</h2><form method="post">'; wp_nonce_field( 'mxrf' ); echo '<input type="hidden" name="mxrf_aktion" value="woerter"><p>Ein Wort pro Zeile. Wortteile reichen („heil“ findet auch „Heilung“ und „geheilt“).</p><textarea name="woerter" rows="10" style="width:100%;max-width:520px">' . esc_textarea( implode( "\n", $w ) ) . '</textarea><p><button class="button">Wörter speichern</button></p></form></div>';
}
