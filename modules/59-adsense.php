<?php
/**
 * Matrixxer Core: Google-AdSense-Code im Kopf jeder Seite (zur Bestätigung der Website).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
add_action( 'wp_head', function () {
	echo "\n" . '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-7862238194301254" crossorigin="anonymous"></script>' . "\n";
}, 1 );
