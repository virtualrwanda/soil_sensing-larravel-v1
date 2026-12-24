<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class FieldBoundary
{
    public static function measure(string $json): array
    {
        $invalid = fn () => throw ValidationException::withMessages(['field_boundary' => 'Capture at least 3 distinct boundary points in order without crossing the boundary.']);
        try {
            $geometry = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            $invalid();
        }
        if (!is_array($geometry) || !is_array($geometry['coordinates'] ?? null) || !array_is_list($geometry['coordinates'])) $invalid();
        $ring = $geometry['coordinates'][0] ?? [];
        if (($geometry['type'] ?? null) !== 'Polygon' || count($geometry['coordinates'] ?? []) !== 1 || !is_array($ring) || !array_is_list($ring) || count($ring) < 4 || count($ring) > 101 || $ring[0] !== end($ring)) $invalid();
        $points = array_slice($ring, 0, -1);
        $seen = [];
        foreach ($points as $point) {
            if (!is_array($point) || !array_is_list($point) || count($point) !== 2 || !is_numeric($point[0]) || !is_numeric($point[1]) || !is_finite((float)$point[0]) || !is_finite((float)$point[1]) || abs($point[0]) > 180 || abs($point[1]) > 90) $invalid();
            $key = ((float)$point[0]).','.((float)$point[1]);
            if (isset($seen[$key])) $invalid();
            $seen[$key] = true;
        }
        $cross = fn ($a, $b, $c) => ($b[0]-$a[0])*($c[1]-$a[1])-($b[1]-$a[1])*($c[0]-$a[0]);
        $on = fn ($a, $b, $c) => $c[0] >= min($a[0],$b[0]) && $c[0] <= max($a[0],$b[0]) && $c[1] >= min($a[1],$b[1]) && $c[1] <= max($a[1],$b[1]);
        $n = count($points);
        for ($i=0; $i<$n; $i++) {
            for ($j=$i+1; $j<$n; $j++) {
                if ($j === $i+1 || ($i === 0 && $j === $n-1)) continue;
                [$a,$b,$c,$d] = [$ring[$i],$ring[$i+1],$ring[$j],$ring[$j+1]];
                [$x,$y,$z,$w] = [$cross($a,$b,$c),$cross($a,$b,$d),$cross($c,$d,$a),$cross($c,$d,$b)];
                if (($x*$y < 0 && $z*$w < 0) || ($x == 0 && $on($a,$b,$c)) || ($y == 0 && $on($a,$b,$d)) || ($z == 0 && $on($c,$d,$a)) || ($w == 0 && $on($c,$d,$b))) $invalid();
            }
        }
        $sum = 0;
        for ($i=0; $i<$n; $i++) {
            $delta = deg2rad($ring[$i+1][0]-$ring[$i][0]);
            if (abs($delta) > M_PI) $invalid();
            $sum += $delta*(2+sin(deg2rad($ring[$i][1]))+sin(deg2rad($ring[$i+1][1])));
        }
        $hectares = abs($sum)*6371008.8**2/20000;
        if (!is_finite($hectares) || $hectares < 0.000001 || $hectares > 1000000) $invalid();

        return ['size_ha' => $hectares, 'parcel_boundary' => json_encode($geometry), 'parcel_source' => 'Phone GPS field boundary estimate; not registry verified'];
    }
}
