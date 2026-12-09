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
echo $bad ? "FEHLER ($bad)\n" : "ALLES OK (Alma im Alltag, $ok Prüfungen)\n"; exit($bad?1:0);
