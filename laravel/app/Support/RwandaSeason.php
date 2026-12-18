<?php
namespace App\Support;
class RwandaSeason {public static function forDate($date=null):string {$d=\Carbon\CarbonImmutable::parse($date??'now','Africa/Kigali');$m=$d->month;$y=$d->year;return $m>=9?'A '.($y+1):($m<=2?'A '.$y:($m<=6?'B '.$y:'C '.$y));}}
