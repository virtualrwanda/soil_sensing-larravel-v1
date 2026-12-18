<?php
namespace App\Support;
class SoilChemistry {
 public static function calculate(object $r,bool $solutionEc25=false):array {
 $get=function($key,$min,$max)use($r){$v=$r->$key??null;return is_numeric($v)&&is_finite((float)$v)&&$v>=$min&&$v<=$max?(float)$v:null;};
 $ph=$get('ph',0,14);$ec=$get('ec',0,100000);$p=$get('p',0,100000);$k=$get('k',0,100000);
 return ['hydrogen_activity'=>$ph===null?null:10**(-$ph),'ec_ds_m'=>$ec===null?null:$ec/1000,'p2o5_equivalent'=>$p===null?null:$p*2.2914,'k2o_equivalent'=>$k===null?null:$k*1.2046,'tds_estimate'=>$solutionEc25&&$ec!==null?$ec/1000*640:null];
 }
}
