<?php
/**
 * Matrixxer Core: Ideen für die Community (Präfix mxid_).
 * Eigenes kleines Formular unten auf der Community-Startseite. Die Ideen erscheinen im Admin als eigene Kachel „Ideen“ (nur Anzeige).
 * Unabhängig vom Support-Formular, das bleibt wie es ist.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'init', function () {
	register_post_type( 'mx_idee', array( 'labels' => array( 'name' => 'Ideen', 'singular_name' => 'Idee', 'menu_name' => 'Ideen', 'all_items' => 'Alle Ideen', 'edit_item' => 'Idee ansehen', 'not_found' => 'Noch keine Ideen eingereicht.' ),
		'public' => false, 'show_ui' => true, 'show_in_menu' => true, 'menu_icon' => 'dashicons-lightbulb', 'menu_position' => 59, 'supports' => array( 'title', 'editor' ), 'capability_type' => 'post', 'capabilities' => array( 'create_posts' => 'do_not_allow' ), 'map_meta_cap' => true ) );
} );

// Liste: nur Anzeige (voller Text, Absender, Datum), kein Bearbeiten
add_filter( 'manage_mx_idee_posts_columns', function ( $c ) { return array( 'cb' => $c['cb'] ?? '', 'mxid_text' => 'Idee', 'mxid_von' => 'Von', 'date' => 'Datum' ); } );
add_action( 'manage_mx_idee_posts_custom_column', function ( $col, $id ) {
	if ( 'mxid_text' === $col ) { echo '<div style="max-width:720px;white-space:pre-wrap">' . esc_html( get_post_field( 'post_content', $id ) ) . '</div>'; }
	if ( 'mxid_von' === $col ) {
		$u = (int) get_post_meta( $id, 'mxid_uid', true ); $n = (string) get_post_meta( $id, 'mxid_name', true ); $m = (string) get_post_meta( $id, 'mxid_mail', true );
		echo esc_html( $n ) . ( $m ? '<br><a href="mailto:' . esc_attr( $m ) . '">' . esc_html( $m ) . '</a>' : '' ) . ( $u ? '<br><span class="description">Mitglied</span>' : '' );
	}
}, 10, 2 );
add_filter( 'post_row_actions', function ( $a, $p ) { if ( 'mx_idee' === $p->post_type ) { unset( $a['edit'], $a['inline hide-if-no-js'], $a['view'] ); } return $a; }, 10, 2 );
add_filter( 'bulk_actions-edit-mx_idee', function ( $a ) { unset( $a['edit'] ); return $a; } );

// Einreichen
add_action( 'admin_post_mxid_senden', 'mxid_senden' );
function mxid_senden() {
	$ziel = wp_get_referer() ?: home_url( '/community/' ); $ziel = remove_query_arg( 'idee', $ziel ); $ajax = ! empty( $_POST['ajax'] );
	$ende = function ( $ok, $code ) use ( $ziel, $ajax ) { if ( $ajax ) { wp_send_json( array( 'ok' => $ok, 'code' => $code ) ); } wp_safe_redirect( add_query_arg( 'idee', $code, $ziel ) . '#mxid' ); exit; };
	$uid = get_current_user_id(); if ( ! $uid ) { $ende( false, 'login' ); }
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_mxid'] ?? '' ) ), 'mxid' ) ) { $ende( false, 'fehler' ); }
	if ( ! empty( $_POST['mxid_website'] ) ) { $ende( true, 'ok' ); } // Honigtopf
	$t = trim( sanitize_textarea_field( wp_unslash( $_POST['mxid_text'] ?? '' ) ) );
	if ( mb_strlen( $t ) < 5 ) { $ende( false, 'leer' ); }
	$t = mb_substr( $t, 0, 1500 );
	$heute = (int) get_user_meta( $uid, 'mxid_n_' . wp_date( 'Ymd' ), true );
	if ( $heute >= 5 ) { $ende( false, 'zuviel' ); }
	update_user_meta( $uid, 'mxid_n_' . wp_date( 'Ymd' ), $heute + 1 );
	$u = get_userdata( $uid );
	$id = wp_insert_post( array( 'post_type' => 'mx_idee', 'post_status' => 'publish', 'post_title' => mb_substr( preg_replace( '/\s+/', ' ', $t ), 0, 70 ), 'post_content' => $t ) );
	if ( ! $id || is_wp_error( $id ) ) { $ende( false, 'fehler' ); }
	update_post_meta( $id, 'mxid_uid', $uid ); update_post_meta( $id, 'mxid_name', $u ? ( $u->first_name ?: $u->display_name ) : '' ); update_post_meta( $id, 'mxid_mail', $u ? $u->user_email : '' );
	$ende( true, 'ok' );
}

// Der Kasten unten auf der Community-Startseite
function mxid_box_html() {
	$m = isset( $_GET['idee'] ) ? sanitize_key( wp_unslash( $_GET['idee'] ) ) : '';
	$t = array( 'ok' => 'Danke! Deine Idee ist bei uns angekommen.', 'leer' => 'Bitte schreib ein paar Worte zu deiner Idee.', 'zuviel' => 'Für heute hast du schon mehrere Ideen geschickt. Danke, morgen gerne wieder.', 'fehler' => 'Das hat leider nicht geklappt. Bitte versuche es noch einmal.' );
	$msg = isset( $t[ $m ] ) ? '<p class="mxid-m" style="margin:8px 0 0;font-weight:600;color:' . ( 'ok' === $m ? '#1a7f37' : '#b8302f' ) . '">' . esc_html( $t[ $m ] ) . '</p>' : '<p class="mxid-m" style="margin:8px 0 0;font-weight:600"></p>';
	return '<div id="mxid" style="max-width:1040px;margin:26px auto 10px;padding:16px 20px;border-radius:18px;background:#f7f4ff;border:1px solid #cdbfff;color:#14112b">'
		. '<b style="font-size:18px;color:#14112b">&#128161; Deine Ideen für die Community</b><br><span style="color:#14112b">Hast du eine Idee für ein neues Feature oder eine Verbesserung? Schreib sie uns, wir lesen alles.</span>'
		. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:10px 0 0;display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap"><input type="hidden" name="action" value="mxid_senden"><input type="hidden" name="_mxid" value="' . esc_attr( wp_create_nonce( 'mxid' ) ) . '">'
		. '<textarea name="mxid_text" rows="3" maxlength="1500" required placeholder="Meine Idee …" aria-label="Deine Idee" style="flex:1 1 300px;min-height:72px;max-height:160px;padding:10px 12px;border:1px solid #cdbfff;border-radius:12px;background:#fff;color:#14112b;font:inherit;box-sizing:border-box;resize:vertical"></textarea>'
		. '<input type="text" name="mxid_website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px">'
		. '<button type="submit" style="padding:12px 22px;border:0;border-radius:12px;background:#6d4aff;color:#fff;font-weight:700;font-size:16px;cursor:pointer">Idee einreichen</button></form>' . $msg
		. '<script>(function(){var w=document.getElementById("mxid");if(!w||!window.fetch||!window.FormData)return;var f=w.querySelector("form"),m=w.querySelector(".mxid-m");f.addEventListener("submit",function(e){e.preventDefault();var d=new FormData(f);d.append("ajax","1");var b=f.querySelector("button");b.disabled=true;fetch(f.action,{method:"POST",body:d,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){var t={ok:"Danke! Deine Idee ist bei uns angekommen.",leer:"Bitte schreib ein paar Worte zu deiner Idee.",zuviel:"Für heute hast du schon mehrere Ideen geschickt. Danke, morgen gerne wieder."};m.style.color=j.ok?"#1a7f37":"#b8302f";m.textContent=t[j.code]||"Das hat leider nicht geklappt. Bitte versuche es noch einmal.";if(j.ok)f.querySelector("textarea").value="";b.disabled=false}).catch(function(){b.disabled=false;f.submit()})})})();</script></div>'
		. '<div id="mxnd-full"></div><script>(function(){if(!window.matchMedia||!matchMedia("(min-width:1000px)").matches)return;var t=document.getElementById("mxnd-full"),r=document.getElementById("mxnd");if(!t||!r)return;r.querySelectorAll(".mxnd-p").forEach(function(p){t.appendChild(p)})})();</script>';
}

function mxid_anzahl() { return post_type_exists( 'mx_idee' ) ? (int) ( wp_count_posts( 'mx_idee' )->publish ?? 0 ) : 0; }
