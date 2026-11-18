<?php
/**
 * Ruhepol: gesprochene Meditationen (kurz und lang).
 * Die Aufnahmen liegen in data/meditation/rp, gebaut aus tools/audio (Texte in tools/audio/texte.json).
 * Drei sind frei (auch in Relax > Geführt), die übrigen gehören zum vollen Ruhepol.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Kennung => Titel, Text, Minuten kurz, Minuten lang, frei, Tageszeiten, Stichworte, Reihen im Werkzeugkasten
function mxsb_meditationen() {
	$tz = array( 'm', 't', 'a' );

	return array(
		'hier' => array( 'titel' => 'Ich bin hier', 'text' => 'Mit zwei kurzen Sätzen im Atemrhythmus kommst du zurück in diesen Moment.', 'k' => 1, 'l' => 3, 'frei' => true, 'zeit' => $tz, 'tags' => array( 'sorgen', 'gruebeln', 'unruhe' ), 'sit' => array( 'schnell', 'leute', 'fokus' ) ),
		'praesenz' => array( 'titel' => '1 Minute Präsenz', 'text' => 'Atem, Geräusche, Körper: eine Minute lang nur wahrnehmen, was gerade da ist.', 'k' => 1, 'l' => 2, 'frei' => true, 'zeit' => $tz, 'tags' => array( 'ablenkung', 'viel', 'zeitdruck' ), 'sit' => array( 'schnell', 'fokus', 'leute', 'tisch' ) ),
		'sinne' => array( 'titel' => '5-4-3-2-1: mit allen Sinnen im Jetzt', 'text' => 'Sehen, spüren, hören, riechen, schmecken: deine Sinne holen dich aus dem Kopf zurück.', 'k' => 3, 'l' => 5, 'frei' => true, 'zeit' => $tz, 'tags' => array( 'sorgen', 'alarm', 'gruebeln', 'herz' ), 'sit' => array( 'kopf', 'sos' ) ),
		'mantra' => array( 'titel' => 'Mantra: Ich bin hier, jetzt', 'text' => 'Ein stilles Mantra im Rhythmus deines Atems, das den Kopf ruhig werden lässt.', 'k' => 1, 'l' => 3, 'frei' => false, 'zeit' => $tz, 'tags' => array( 'gruebeln', 'unruhe', 'ablenkung' ), 'sit' => array( 'schnell', 'fokus', 'kopf' ) ),
		'seufzen' => array( 'titel' => 'Anspannung ausseufzen', 'text' => 'Dreimal tief einatmen und alles mit einem langen Seufzer loslassen.', 'k' => 1, 'l' => 2, 'frei' => false, 'zeit' => $tz, 'tags' => array( 'verspannt', 'alarm', 'zeitdruck' ), 'sit' => array( 'schnell', 'koerper' ) ),
		'wahl' => array( 'titel' => 'Meine Wahl', 'text' => 'Kleine Entscheidungen bringen dich zurück zu dir, wenn alles zu viel wird.', 'k' => 1, 'l' => 2, 'frei' => false, 'zeit' => $tz, 'tags' => array( 'blockiert', 'funktion', 'viel' ), 'sit' => array( 'starr', 'stark', 'gefuehl' ) ),
		'anker' => array( 'titel' => 'Anker-Ritual', 'text' => 'Du verbindest eine kleine Geste mit einem Moment der Ruhe. Danach ruft die Geste die Ruhe zurück.', 'k' => 2, 'l' => 4, 'frei' => false, 'zeit' => array( 't', 'a', 'm' ), 'tags' => array( 'unruhe', 'sorgen', 'schlaf', 'viel' ), 'sit' => array( 'schlaf', 'tisch', 'gefuehl' ) ),
		'sicherort' => array( 'titel' => 'Dein sicherer Ort', 'text' => 'Eine Reise an einen inneren Ort, an dem du vollkommen geborgen bist.', 'k' => 4, 'l' => 7, 'frei' => false, 'zeit' => array( 'a', 't' ), 'tags' => array( 'alarm', 'sorgen', 'traurig', 'schlaf' ), 'sit' => array( 'schlaf', 'gefuehl', 'sos' ) ),
		'abschluss' => array( 'titel' => 'Abendkreis: den Tag abschließen', 'text' => 'Was gut war, was geschafft ist, was du loslässt. Dann darf die Nacht kommen.', 'k' => 2, 'l' => 4, 'frei' => false, 'zeit' => array( 'a' ), 'tags' => array( 'schlaf', 'gruebeln', 'viel' ), 'sit' => array( 'schlaf', 'gefuehl', 'stark' ) ),
		'voo' => array( 'titel' => 'VOO-Atmen: der tiefe Ton', 'text' => 'Ein langer, tiefer Ton beim Ausatmen bringt den Brustraum zum Schwingen und beruhigt von innen.', 'k' => 3, 'l' => 5, 'frei' => false, 'zeit' => array( 't', 'a', 'm' ), 'tags' => array( 'alarm', 'gruebeln', 'blockiert' ), 'sit' => array( 'kopf', 'starr' ) ),
		'erden' => array( 'titel' => '4 Minuten Erden', 'text' => 'Von den Füßen bis zum Scheitel: du kommst ganz im Körper an und spürst, dass du getragen bist.', 'k' => 4, 'l' => 7, 'frei' => false, 'zeit' => $tz, 'tags' => array( 'alarm', 'unruhe', 'herz', 'verspannt' ), 'sit' => array( 'sos', 'koerper' ) ),
		'beobachter' => array( 'titel' => 'Der stille Beobachter', 'text' => 'Gedanken und Gefühle ziehen vorbei wie Blätter auf einem Fluss. Du schaust vom Ufer aus zu.', 'k' => 3, 'l' => 5, 'frei' => false, 'zeit' => $tz, 'tags' => array( 'gruebeln', 'sorgen', 'reizbar' ), 'sit' => array( 'kopf', 'fokus', 'stark' ) ),
		'weite' => array( 'titel' => 'Weiter Himmel', 'text' => 'Wenn der Kopf eng wird: Gedanken sind Wolken, du bist der Himmel.', 'k' => 2, 'l' => 4, 'frei' => false, 'zeit' => array( 'm', 't' ), 'tags' => array( 'gruebeln', 'zeitdruck', 'kopf' ), 'sit' => array( 'kopf', 'tisch' ) ),
		'herz' => array( 'titel' => 'Wärme im Herzraum', 'text' => 'Du atmest durch dein Herz und lässt ein warmes Gefühl größer werden, auch für dich selbst.', 'k' => 2, 'l' => 4, 'frei' => false, 'zeit' => array( 'm', 't', 'a' ), 'tags' => array( 'traurig', 'anspruch', 'rueckzug' ), 'sit' => array( 'gefuehl', 'wach' ) ),
		'schlaf' => array( 'titel' => 'Schwer werden und loslassen', 'text' => 'Zum Einschlafen: dein Körper wird Stück für Stück schwer und warm.', 'k' => 3, 'l' => 6, 'frei' => false, 'zeit' => array( 'a' ), 'tags' => array( 'schlaf', 'verspannt', 'gruebeln' ), 'sit' => array( 'schlaf', 'koerper' ) ),
	);
}

// Pfad einer Aufnahme im Plugin ($v: k = kurz, l = lang)
function mxsb_gm_datei( $id, $v = 'k' ) {
	return 'data/meditation/rp/' . $id . '-' . ( 'l' === $v ? 'l' : 'k' ) . '-' . substr( sha1( 'mxrp:' . $id ), 0, 8 ) . '.mp3';
}

// Als Einträge der Übungs-Bibliothek (Art "gm"), Kennung gm_<id>
function mxsb_bib_meditation() {
	$o = array();
	foreach ( mxsb_meditationen() as $id => $m ) {
		$o[ 'gm_' . $id ] = array( 'r', $m['titel'], $m['k'] . ' oder ' . $m['l'] . ' Min.', (float) $m['k'], $m['zeit'], $m['tags'], 1, array( $m['text'] ), 'gm', false, array( 'gm' => $id, 'sit' => $m['sit'], 'bw' => 0 ) );
	}

	return $o;
}

// Welche Meditation an welchem Plantag (1 bis 28) dran ist, und wann: array( Kennung, Tageszeit )
function mxsb_gm_tag( $idx ) {
	$r = array(
		array( 'hier', 'm' ), array( 'seufzen', 't' ), array( 'anker', 'a' ), array( 'praesenz', 'm' ), array( 'sinne', 't' ), array( 'abschluss', 'a' ), array( 'weite', 'm' ),
		array( 'mantra', 'm' ), array( 'wahl', 't' ), array( 'schlaf', 'a' ), array( 'herz', 'm' ), array( 'voo', 't' ), array( 'sicherort', 'a' ), array( 'beobachter', 't' ), array( 'erden', 't' ),
	);
	$x = $r[ ( max( 1, (int) $idx ) - 1 ) % count( $r ) ];

	return array( 'gm_' . $x[0], $x[1] );
}
