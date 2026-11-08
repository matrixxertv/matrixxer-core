<?php
define('ABSPATH','/x/');
function esc_html($s){return htmlspecialchars((string)$s,ENT_QUOTES);} function esc_attr($s){return htmlspecialchars((string)$s,ENT_QUOTES);}
function wp_date($f,$ts=null){return date($f,$ts??time());}
require __DIR__ . '/../modules/102-verlauf-liste.php';
$it=[];$t=['Détail anders','Zeitlücke','Déjà-vu','Mikro-Filmriss','Unmöglicher Zufall'];
for($i=0;$i<45;$i++){$ts=strtotime('2026-11-03 21:20')-$i*86400*3;$k=$i%4==3?'t':'s';
$it[]=['ts'=>$ts,'k'=>$k,'g'=>($i%3)+1,'ic'=>$k=='s'?'🔀':'✨','titel'=>$t[$i%5],'unter'=>date('j.n. · H:i',$ts).' Uhr','text'=>"Eintrag $i: ".str_repeat('Ich habe etwas bemerkt und es kam ein Filmriss. ',$i%4+1),
'detail'=>'<h3>'.$t[$i%5].'</h3><p class="mxvl-meta">Meta</p><p class="mxvl-tx">Volltext '.$i.'</p><span class="mxer-bt"><button class="mxer-ed" data-id="'.$i.'">✎</button></span><div class="mxer-f mxer-fe" hidden data-id="'.$i.'">Form '.$i.'</div>'];}
echo '<!doctype html><meta charset=utf-8><meta name=viewport content="width=device-width,initial-scale=1"><body style="font-family:sans-serif;margin:0;padding:12px;background:#fdf3d6"><div id=w>'.mxvl_html($it,['pills'=>['s'=>'🔀 Reality Switch','t'=>'✨ Traumzeichen im Alltag'],'auswahl'=>['alle'=>'Alle Wochen','opts'=>[3=>'Woche 3',2=>'Woche 2',1=>'Woche 1']],'sichtbar'=>30]).'</div>';
