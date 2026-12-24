<?php
/** Festlicher Kopf (seit 1.1003.0): gibt eine Seite zum Prüfen im Browser aus. Aufruf: php tests/festlicher-kopf-test.php [app|web|en] */
if ( PHP_SAPI !== 'cli' ) { exit; }
require __DIR__ . '/bootstrap.php';
require dirname( __DIR__ ) . '/modules/151-festlicher-kopf.php';
$a = $argv[1] ?? '';
if ( '' === $a ) {
	$ok = mxfe_laeuft( gmmktime( 12, 0, 0, 12, 24, 2026 ) ) && mxfe_laeuft( gmmktime( 12, 0, 0, 1, 6, 2027 ) ) && ! mxfe_laeuft( gmmktime( 12, 0, 0, 1, 9, 2027 ) ) && ! mxfe_laeuft( gmmktime( 12, 0, 0, 12, 20, 2026 ) );
	echo $ok ? "ALLES OK (Festlicher Kopf)\n" : "FEHLER: Zeitraum\n"; exit( $ok ? 0 : 1 );
}
$app = 'app' === $a; ob_start(); require dirname( __DIR__ ) . '/modules/143-header-ruhig.php'; foreach ( $GLOBALS['MXT_HOOKS']['wp_head'] ?? array() as $cb ) { $cb(); } $kopfcss = ob_get_clean();
echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>' . file_get_contents( dirname( __DIR__ ) . '/css/css-header-footer.css' ) . '*{box-sizing:border-box}body{margin:0;background:#07040f;color:#fff;font-family:sans-serif}.r{display:flex;justify-content:space-between;align-items:center;padding:16px 24px!important}.mxn-kopf{margin:8px;padding:8px 12px 12px;text-align:center;border:1px solid #dec892;border-radius:18px;background:#08090c}</style>' . $kopfcss . '<body class="' . ( $app ? 'mxapp' : '' ) . '">' . mxfe_html( 'en' === $a );
echo $app ? '<div class="mxn-kopf"><b style="font-size:21px">Guten Morgen, Name.</b><p>Spruch des Tages</p><button id="k">BaseCamp</button></div>' : '<header id="masthead"><div id="ast-desktop-header"><div class="ast-above-header-bar r"><b>Matrixxer Academy</b><button id="k">APP</button></div><div class="ast-primary-header-bar r"><span>Start</span><span>Kurse</span><span>Shop</span></div></div></header>';
echo '<main style="height:1500px"></main></body>';
