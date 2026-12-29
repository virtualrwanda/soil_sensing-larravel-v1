<?php
namespace App\Support;

use Carbon\CarbonImmutable;

class RwandaSeason
{
 public static function forDate($date=null): string {
  $d=CarbonImmutable::parse($date??'now','Africa/Kigali');$month=$d->month;$year=$d->year;
  return $month>=9?'A '.($year+1):($month<=2?'A '.$year:($month<=6?'B '.$year:'C '.$year));
 }
 public static function dateRange(string $label): ?array {
  if(!preg_match('/^([ABC])\s+([0-9]{4})$/',strtoupper(trim($label)),$matches))return null;
  $year=(int)$matches[2];if($year<2)return null;
  [$month,$months]=match($matches[1]){'A'=>[9,6],'B'=>[3,4],'C'=>[7,2]};
  $start=CarbonImmutable::create($matches[1]==='A'?$year-1:$year,$month,1,0,0,0,'Africa/Kigali');
  return [$start->toDateString(),$start->addMonths($months)->subDay()->toDateString()];
 }
}
