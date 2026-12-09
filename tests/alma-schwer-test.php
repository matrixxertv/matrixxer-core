<?php
define('ABSPATH','/x/'); function wp_date($f,$t){return date($f,$t);} function get_current_user_id(){return 0;}
require __DIR__ . '/../modules/72d-alma-schwer.php';
$ok=0;$bad=0; function c($b,$m){global $ok,$bad; if($b){$ok++;}else{$bad++;echo "FEHLER: $m\n";}}
foreach(array_merge(array_keys(mxsw_themen()),array('panik-erstarrung')) as $id){
  $s=array('id'=>$id,'titel'=>mxsw_thema($id)['titel'],'typ'=>'sitzung','schwer'=>1);
  $st=mxsw_schritte($s); c(count($st)>=10,"$id Schritte"); $keys=array_column($st,0); c(count($keys)===count(array_unique($keys)),"$id doppelte Schlüssel");
  c(in_array('pl',$keys,true)&&in_array('ix',$keys,true),"$id pl/ix"); c(in_array('tun',array_column($st,3),true),"$id tun");
  $st2=mxsw_form($st,$s); c($st2===$st,"$id form unverändert");
}
$ll=mxsw_lebenslinie_schritte(); c(count($ll)===7,'lebenslinie');
// Standardfluss mit Variation
$base=array(array('s0','Ankommen','Nimm drei langsame Atemzüge, lang ausatmen. Wie geht es dir?',''),array('s1','Worum','x','sit'),array('s2','Situation','x','gef'),array('s3','Satz','x','gedanke'),array('s4','Herkunft','x','herkunft'),array('s5','Wahr','x','wahr'),array('l1','Körper','x',''),array('l2','Teil','x',''),array('l4','Test: Ist es wirklich weg?','x',''),array('s6','Neu','x','neu'),array('s7','Übung','x','tun'),array('s8','Abschluss','Fühlt sich das Thema gelöst an, oder braucht es noch eine Runde?',''));
$seen=array();
foreach(array('mutter','vater','schule','ausgrenzung','wut','trauer','geld-verhaeltnis','hochstapler','kritik','konflikt') as $id){
  $s=array('id'=>$id,'titel'=>$id,'typ'=>'sitzung'); $r=mxsw_form($base,$s);
  $k=array_column($r,0); c(count($k)===count(array_unique($k)),"$id Schlüssel"); $seen[implode(',',$k)]=1;
  $l4=null; foreach($r as $x){if($x[0]==='l4')$l4=$x;} c($l4&&false!==strpos($l4[1],'Kann es da sein')&&'erholung'===$l4[3],"$id l4");
  c(false===strpos(json_encode($r),'Ist es wirklich weg')&&false===strpos(json_encode($r),'gelöst an'),"$id Löschwort");
  if(mxsw_ist_schwer($id)) c(in_array('pl',$k,true),"$id Platz"); else c(!in_array('pl',$k,true),"$id kein Platz");
}
c(count($seen)>=4,'Varianten: '.count($seen));
echo $bad ? "FEHLER ($bad)\n" : "ALLES OK (Alma schwere Themen, $ok Prüfungen)\n"; exit( $bad ? 1 : 0 );
