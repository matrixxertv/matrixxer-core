<?php
define('ABSPATH','/x/'); define('HOUR_IN_SECONDS',3600); function add_action(){} function get_current_user_id(){return 0;}
require __DIR__ . '/../modules/72e-alma-alltag.php';
$ok=0;$bad=0; function c($b,$m){global $ok,$bad; if($b){$ok++;}else{$bad++;echo "FEHLER: $m\n";}}
c(mxfa_dauer()===18000,'Fenster fünf Stunden');
c(count(mxfa_arten())===3,'drei Arten'); c(count(mxfa_aktionen())>=10,'Handlungen');
foreach(mxfa_aktionen() as $a){ c(mb_strlen($a)<140,'Handlung kurz: '.$a); c(false===stripos($a,'arzt'),'kein Arzt-Hinweis'); }
// Kurve: steigender Verlauf
$t=1790000000; $log=array();
foreach(array('danach','danach','beim','danach','beim','bewusst','bewusst','beim') as $i=>$a){ $log[]=array('t'=>$t+$i*86400*3,'o'=>60,'a'=>$a,'x'=>'','e'=>''); }
$w=mxfa_wochen($log); c(count($w)>=2,'mehrere Wochen'); c(end($w)['mittel']>$w[0]['mittel'],'Kurve steigt');
c(false!==strpos(mxfa_trend_text($log),'früher'),'Trend früher');
$rev=array_reverse($log); foreach($rev as $i=>&$e){$e['t']=$t+$i*86400*3;} unset($e);
c(false!==strpos(mxfa_trend_text($rev),'später'),'Trend später ruhig formuliert');
c(false!==strpos(mxfa_trend_text(array()),'ersten Einträgen'),'leer');
c(''===mxfa_erh_text($log),'Erholung ohne Angabe leer');
$l2=array(array('t'=>1,'o'=>0,'a'=>'beim','e'=>'360'),array('t'=>2,'o'=>0,'a'=>'beim','e'=>'360'),array('t'=>3,'o'=>0,'a'=>'beim','e'=>'30'),array('t'=>4,'o'=>0,'a'=>'beim','e'=>'5'));
c(false!==strpos(mxfa_erh_text($l2),'kürzer'),'Erholung kürzer');
c(''!==mxfa_kurve_svg($w)&&''===mxfa_kurve_svg(array()),'SVG');
// Muster-Radar
$t=86400*20700; $lg=array(); foreach(array('abends','abends','abends','morgens','abends') as $i=>$z){ $lg[]=array('t'=>$t+$i*86400*7+ ($z==='abends'?19*3600:8*3600),'o'=>0,'a'=>$z==='abends'?'danach':'beim','x'=>'','e'=>''); }
$r=mxfa_radar_aus($lg,array('Streit mit Chef im Meeting','Kritik vom Chef','Meeting verschoben'));
c(count($r)>=2,'Radar findet Muster'); c(false!==strpos(implode(' ',$r),'abends'),'Radar Tageszeit'); c(false!==strpos(implode(' ',$r),'Chef'),'Radar Wort'); c(false!==strpos(implode(' ',$r),'Meeting'),'Radar Wort 2');
c(array()===mxfa_radar_aus(array(),array('einmal nur')),'Radar leer bei wenig Daten');
// Nachtschicht
c(0===mxfa_nacht_serie(array(),'2026-12-09'),'Serie leer');
c(3===mxfa_nacht_serie(array(array('d'=>'2026-12-07'),array('d'=>'2026-12-08'),array('d'=>'2026-12-09')),'2026-12-09'),'Serie drei');
c(2===mxfa_nacht_serie(array(array('d'=>'2026-12-07'),array('d'=>'2026-12-08')),'2026-12-09'),'Serie bis gestern');
c(1===mxfa_nacht_serie(array(array('d'=>'2026-12-05'),array('d'=>'2026-12-09')),'2026-12-09'),'Serie unterbrochen');
// Audio
$pr=mxfa_audio_prompt('Anna','Hand auf dem Herzen','Anna ist sicher','Wenn ich wütend werde, dann atme ich dreimal aus');
c(false!==strpos($pr,'Hand auf dem Herzen')&&false!==strpos($pr,'Anna ist sicher')&&false!==strpos($pr,'dreimal aus'),'Audio-Prompt enthält Eingaben');
c(false!==strpos($pr,'dritten Person')&&false===stripos($pr,'Arzt ')&&false!==strpos($pr,'Nichts soll sich auflösen'),'Audio-Prompt integrierend');
$pr2=mxfa_audio_prompt('Anna','','',''); c(false===strpos($pr2,'" . $vn'),'Prompt ohne Eingaben sauber'); c(false!==strpos($pr2,'in dem Anna bewusst wechselt'),'Name eingesetzt');
echo $bad ? "FEHLER ($bad)\n" : "ALLES OK (Alma im Alltag, $ok Prüfungen)\n"; exit($bad?1:0);
