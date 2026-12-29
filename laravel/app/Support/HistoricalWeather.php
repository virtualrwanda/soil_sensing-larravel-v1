<?php
namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\{DB,Http};

class HistoricalWeather
{
    const FIELDS = ['temperature_2m','relative_humidity_2m','precipitation','wind_speed_10m'];

    public static function repair(object $reading): int
    {
        $reading=clone $reading;
        [$reading->latitude,$reading->longitude,$locationSource]=ReadingWeather::location($reading);
        if (!$reading->farm_id || $reading->latitude === null || $reading->longitude === null) {
            throw new \InvalidArgumentException('A saved farm and complete reading GPS pair are required.');
        }
        if (!is_numeric($reading->latitude) || !is_numeric($reading->longitude)
            || abs((float)$reading->latitude)>90 || abs((float)$reading->longitude)>180) {
            throw new \InvalidArgumentException('Invalid reading coordinates.');
        }
        $time = CarbonImmutable::parse($reading->recorded_at, 'Africa/Kigali')->utc();
        if ($time->isFuture() || $time->year < 1940) {
            throw new \InvalidArgumentException('Reading timestamp is outside historical coverage.');
        }
        $archive = $time->startOfDay()->lt(CarbonImmutable::now('UTC')->startOfDay()->subDays(5));
        $query = [
            'latitude'=>$reading->latitude, 'longitude'=>$reading->longitude,
            'hourly'=>implode(',',self::FIELDS), 'timezone'=>'GMT',
            'temperature_unit'=>'celsius','wind_speed_unit'=>'kmh','precipitation_unit'=>'mm',
        ];
        if ($archive) {
            $query += ['start_date'=>$time->toDateString(),'end_date'=>$time->toDateString()];
            $url='https://archive-api.open-meteo.com/v1/archive';
            $source='open-meteo-reanalysis';
        } else {
            $query += ['past_days'=>(int)$time->startOfDay()->diffInDays(CarbonImmutable::now('UTC')->startOfDay()),'forecast_days'=>1];
            $url='https://api.open-meteo.com/v1/forecast';
            $source='open-meteo-recent-model';
        }
        $data=Http::connectTimeout(5)->timeout(20)->get($url,$query)->throw()->json();
        if (!is_array($data) || ($data['utc_offset_seconds']??null)!==0 || !is_array($data['hourly']['time']??null)) {
            throw new \RuntimeException('Invalid historical weather response or timezone.');
        }
        $expected=['temperature_2m'=>'°C','relative_humidity_2m'=>'%','precipitation'=>'mm','wind_speed_10m'=>'km/h'];
        foreach ($expected as $key=>$unit) {
            if (($data['hourly_units'][$key]??null)!==$unit || !is_array($data['hourly'][$key]??null)
                || count($data['hourly'][$key])!==count($data['hourly']['time'])) {
                throw new \RuntimeException('Invalid historical weather units or series.');
            }
        }
        $rows=[];
        foreach ($data['hourly']['time'] as $i=>$stamp) {
            $hour=CarbonImmutable::createFromFormat('!Y-m-d\TH:i',$stamp,'UTC');
            if (!$hour || $hour->format('Y-m-d\TH:i')!==$stamp) throw new \RuntimeException('Invalid historical hour.');
            if ($hour->toDateString()!==$time->toDateString() || $hour->isFuture()) continue;
            $row=['farm_id'=>$reading->farm_id,'latitude'=>$reading->latitude,'longitude'=>$reading->longitude,
                'recorded_at'=>$hour->format('Y-m-d H:i:s'),'fetched_at'=>now()->utc()->format('Y-m-d H:i:s'),'source'=>$source];
            $any=false;
            foreach (self::FIELDS as $key) {
                $value=$data['hourly'][$key][$i];
                if ($value!==null && (!is_numeric($value)||!is_finite((float)$value))) throw new \RuntimeException('Invalid historical measurement.');
                if ($value!==null && (($key==='relative_humidity_2m'&&($value<0||$value>100)) || (in_array($key,['precipitation','wind_speed_10m'])&&$value<0))) throw new \RuntimeException('Out of range historical measurement.');
                $row[$key]=$value;$any=$any||$value!==null;
            }
            if (!$any) continue;
            $row['payload']=json_encode(['kind'=>'historical_model_estimate','location_source'=>$locationSource,'requested_latitude'=>(float)$reading->latitude,
                'requested_longitude'=>(float)$reading->longitude,'provider_latitude'=>$data['latitude']??null,
                'provider_longitude'=>$data['longitude']??null,'hourly_units'=>$data['hourly_units'],
                'time'=>$stamp,'values'=>array_intersect_key($row,array_flip(self::FIELDS))],JSON_THROW_ON_ERROR);
            $rows[]=$row;
        }
        return DB::transaction(function()use($rows){
            if (!$rows) return 0;
            $location=array_intersect_key($rows[0],array_flip(['farm_id','latitude','longitude']));
            $existingRows=DB::table('weather_readings')->where($location)
                ->whereIn('recorded_at',array_column($rows,'recorded_at'))->lockForUpdate()->get()->keyBy('recorded_at');
            $changed=DB::table('weather_readings')->insertOrIgnore($rows);
            foreach ($rows as $row) {
                $existing=$existingRows->get($row['recorded_at']);
                if (!$existing) continue;
                // Preserve existing measurements; fill only missing values and retain their provenance.
                $updates=[];
                foreach(self::FIELDS as $field)if($existing->$field===null&&$row[$field]!==null)$updates[$field]=$row[$field];
                if($updates){
                    $payload=json_decode($existing->payload,true)??[];
                    $payload['backfill']=['source'=>$row['source'],'fetched_at'=>$row['fetched_at'],'fields'=>array_keys($updates),'payload'=>json_decode($row['payload'],true)];
                    $updates['payload']=json_encode($payload,JSON_THROW_ON_ERROR);
                    $updates['source']=$existing->source===$row['source']?$existing->source:'open-meteo-mixed';
                    DB::table('weather_readings')->where('id',$existing->id)->update($updates);$changed++;
                }
            }
            return $changed;
        });
    }
}

