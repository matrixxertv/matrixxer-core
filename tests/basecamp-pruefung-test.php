<?php
// Prüfung BaseCamp (1.1014.0): Fehler, die schon einmal da waren, dürfen nicht zurückkommen
$R = dirname( __DIR__ ); $f = 0; $n = 0;
function pb( $ok, $t ) { global $f, $n; $n++; if ( ! $ok ) { $f++; echo "FEHLER: $t\n"; } }
$alles = array_merge( glob( $R . '/modules/*.php' ), glob( $R . '/includes/*.php' ) ); $kurz = array();
foreach ( $alles as $d ) { if ( preg_match( '/[;{"]font:[^;}"\']*\d(?:px|rem|em)(?:\/[\d.]+)? inherit[;}"]/', file_get_contents( $d ) ) ) { $kurz[] = basename( $d ); } }
pb( ! $kurz, 'Ungültige Kurzschreibweise font: … inherit (Browser ignoriert sie): ' . implode( ', ', $kurz ) );
$ds = file_get_contents( $R . '/includes/design-system.php' );
foreach ( array( 'mxbn-wtb', 'mxbn-rab', 'mxln-zyib' ) as $k ) { pb( preg_match( '/-sh (?:\.[\w-]+ )?button\.' . $k . '\{/', $ds ), "Knopf $k hat in aufgehenden Karten keine Gestaltung" ); }
$nb = file_get_contents( $R . '/modules/106-beobachter-neu.php' ); pb( false !== strpos( $nb, "'trweg'" ) && false !== strpos( $nb, "'gsweg'" ), 'Trigger und Glaubenssätze lassen sich in der Selbsterkenntnis nicht löschen' );
foreach ( array( '49-tag', '86-heute', '108-logbuch-neu' ) as $m ) { pb( ! preg_match( "/'ansicht' => 'beobachter'/", file_get_contents( "$R/modules/$m.php" ) ), "$m verlinkt noch auf die alte Beobachter-Seite" ); }
pb( false === strpos( file_get_contents( $R . '/modules/104-besucher.php' ), 'Nachtjournal' ), 'Besucherseite: Der Bereich heißt Nachtlabor' );
// Entfernte Seiten (1.1014.0): keine Links mehr dorthin, alte Adressen leiten weiter
$t = ''; foreach ( $alles as $d ) { $t .= file_get_contents( $d ); }
foreach ( array( 'mxcb_reise_html', 'mxz_eigen_html', 'mxnl_form_html', 'mxcx_stufen', 'mxcx_banner_html', 'mxcx_geschenke_tab' ) as $fn ) { pb( false === strpos( $t, $fn ), "$fn sollte entfernt sein" ); }
pb( ! preg_match( "/'ansicht' => '(reise|eigen|geschenke)'/", $t ), 'Es gibt noch Links auf Meine Reise, den eigenen Zähler oder Geschenke' );
$nl = file_get_contents( $R . '/modules/80-nachtlabor.php' );
pb( false !== strpos( $nl, "array( 'reise' => 'woche', 'eigen' => 'zaehler', 'geschenke' => 'bereich' )" ) && false !== strpos( $nl, "array( 'qt' => $"."sid )" ), 'Alte Adressen leiten nicht weiter' );
echo $f ? "$f FEHLER von $n\n" : "ALLES OK (BaseCamp-Prüfung, $n Prüfungen)\n"; exit( $f ? 1 : 0 );
