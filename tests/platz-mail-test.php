<?php
// Prüft die E-Mail, sobald alle Einführungsplätze vergeben sind (1.741.0)
$O = array( 'mxp_fr_max' => 10 ); $B = 0; $mails = 0; $f = 0;
function get_option( $k, $d = false ) { global $O; return $O[ $k ] ?? $d; }
function update_option( $k, $v, $a = null ) { global $O; $O[ $k ] = $v; }
function delete_option( $k ) { global $O; unset( $O[ $k ] ); }
function wp_mail( $a, $s, $m ) { global $mails; $mails++; return true; }
function home_url( $p = '' ) { return 'https://x' . $p; }
function mxp_fr_belegt() { global $B; return $B; }
$src = file_get_contents( __DIR__ . '/../modules/78-portal.php' );
preg_match( '/function mxp_fr_max\(\).*?\n/', $src, $m1 ); preg_match( '/function mxp_fr_frei\(\).*?\n/', $src, $m2 ); preg_match( '/function mxp_fr_voll_mail\(\) \{.*?\n\}\n/s', $src, $m3 );
eval( $m1[0] . $m2[0] . $m3[0] );
function t( $ok, $n ) { global $f; if ( ! $ok ) { $f++; echo "FEHLER: $n\n"; } }
$B = 9; mxp_fr_voll_mail(); t( 0 === $mails, 'bei 9 von 10 keine Mail' );
$B = 10; mxp_fr_voll_mail(); t( 1 === $mails, 'bei 10 von 10 genau eine Mail' );
mxp_fr_voll_mail(); t( 1 === $mails, 'keine zweite Mail' );
$B = 9; mxp_fr_voll_mail(); $B = 10; mxp_fr_voll_mail(); t( 2 === $mails, 'wieder scharf, wenn ein Platz frei wurde' );
$O['mxp_fr_max'] = 0; delete_option( 'mxp_fr_mail' ); mxp_fr_voll_mail(); t( 2 === $mails, 'ohne Platzgrenze keine Mail' );
echo $f ? "FEHLER ($f)\n" : "ALLES OK (Platz-Mail, 5 Prüfungen)\n";
