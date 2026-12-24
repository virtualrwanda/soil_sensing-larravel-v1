<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class FarmReadingHistory
{
    public static function query(array $farmIds): Builder
    {
        return DB::table('readings as r')
            ->join('devices as d', 'd.id', '=', 'r.device_id')
            ->whereIn('r.farm_id', $farmIds)
            ->whereColumn('d.farm_id', '!=', 'r.farm_id')
            ->whereRaw('r.id = (SELECT h.id FROM readings h WHERE h.device_id = r.device_id AND h.farm_id = r.farm_id ORDER BY h.recorded_at DESC, h.id DESC LIMIT 1)')
            ->select('r.*', 'd.id as selected_device_id', 'r.farm_id as selected_farm_id', 'd.serial')
            ->selectRaw('1 as is_archived');
    }

    public static function device(object $row): object
    {
        if ($row->id !== null) {
            $row->derived = SoilChemistry::calculate($row);
        }

        return (object) [
            'id' => $row->selected_device_id,
            'serial' => $row->serial,
            'is_archived' => (bool) $row->is_archived,
            'reading' => $row->id === null ? null : $row,
        ];
    }
}
