<?php
namespace App\Http\Controllers;

use App\Support\{FieldBoundary,FarmReadingHistory,ReadingWeather,SoilChemistry};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MapFarmController extends Controller
{
    public static function boundaryVersion(object $farm): string
    {
        return hash('sha256', json_encode([$farm->parcel_boundary,$farm->parcel_area_m2,$farm->parcel_source,$farm->size_ha,$farm->updated_at]));
    }

    public function show(Request $request, int $farm)
    {
        $field=DB::table('farms')->where('id',$farm)->where('user_id',$request->user()->id)->firstOrFail();
        $current=DB::table('devices as d')->where('d.farm_id',$farm)
            ->leftJoin('readings as r',function($join){$join->on('r.device_id','=','d.id')->whereRaw('r.id = (SELECT latest.id FROM readings latest WHERE latest.device_id = d.id AND latest.id > d.reading_floor_id AND (latest.farm_id = d.farm_id OR latest.farm_id IS NULL) ORDER BY latest.recorded_at DESC, latest.id DESC LIMIT 1)');})
            ->select('r.*','d.id as selected_device_id','d.farm_id as selected_farm_id','d.serial','d.enabled','d.upload_enabled','d.last_seen_at','d.report_interval_seconds')
            ->orderBy('d.serial')->get();
        $archived=FarmReadingHistory::query([$farm])->get();
        $base=DB::table('readings as r')->join('devices as d','d.id','=','r.device_id')
            ->where(fn($q)=>$q->where('r.farm_id',$farm)->orWhere(fn($q)=>$q->whereNull('r.farm_id')->where('d.farm_id',$farm)));
        $recent=(clone $base)->select('r.*','d.serial')->orderByDesc('r.recorded_at')->orderByDesc('r.id')->limit(12)->get();
        $times=$current->concat($archived)->concat($recent)->filter(fn($row)=>$row->id!==null)
            ->map(fn($row)=>\Carbon\CarbonImmutable::parse($row->recorded_at,'Africa/Kigali')->utc());
        $history=$times->isEmpty()?collect():DB::table('weather_readings')->where('farm_id',$farm)
            ->whereBetween('recorded_at',[$times->min()->startOfHour()->format('Y-m-d H:i:s'),$times->max()->format('Y-m-d H:i:s')])->get();
        $reading=function($row)use($field,$history){
            if($row->id===null)return null;
            $raw=[];foreach(['id','recorded_at','n','p','k','ph','moisture','temperature','ec','latitude','longitude','altitude','farm_size_ha'] as $key)$raw[$key]=$row->$key??null;
            $weather=ReadingWeather::fromHistory($row,$field,$history);
            return $raw+['derived'=>SoilChemistry::calculate($row),'weather'=>$weather?array_intersect_key((array)$weather,array_flip(array_merge(ReadingWeather::KEYS,['latitude','longitude']))):null,'weather_location'=>ReadingWeather::location($row)];
        };
        $devices=$current->map(fn($row)=>['id'=>$row->selected_device_id,'serial'=>$row->serial,'historical'=>false,'enabled'=>(bool)$row->enabled,'upload_enabled'=>(bool)$row->upload_enabled,'last_seen_at'=>$row->last_seen_at,'report_interval_seconds'=>$row->report_interval_seconds,'reading'=>$reading($row)])
            ->concat($archived->map(fn($row)=>['id'=>$row->selected_device_id,'serial'=>$row->serial,'historical'=>true,'reading'=>$reading($row)]))->values();
        $logs=DB::table('farm_logs')->where('farm_id',$farm)->select('id','kind','item','quantity_kg','event_date')->orderByDesc('event_date')->orderByDesc('id')->limit(10)->get();
        $summary=DB::table('farm_logs')->where('farm_id',$farm)->selectRaw("COUNT(*) as records, SUM(CASE WHEN kind='harvest' THEN quantity_kg ELSE 0 END) as harvest_kg, SUM(CASE WHEN kind='nutrient' THEN quantity_kg ELSE 0 END) as fertilizer_kg")->first();
        $weather=DB::table('weather_readings')->where('farm_id',$farm)
            ->whereBetween('latitude',[$field->latitude-0.00001,$field->latitude+0.00001])->whereBetween('longitude',[$field->longitude-0.00001,$field->longitude+0.00001])
            ->select('recorded_at','fetched_at','source','temperature_2m','relative_humidity_2m','precipitation','wind_speed_10m')->orderByDesc('recorded_at')->first();
        $info=array_intersect_key((array)$field,array_flip(['id','name','crop_code','size_ha','latitude','longitude','altitude','upi','district','sector','cell','village','parcel_area_m2','parcel_source','updated_at']));
        $info['boundary']=$field->parcel_boundary?json_decode($field->parcel_boundary):null;$info['boundary_version']=self::boundaryVersion($field);
        return response()->json(['farm'=>$info,'devices'=>$devices,'recent_readings'=>$recent->map(fn($row)=>['serial'=>$row->serial]+$reading($row)),
            'reading_count'=>(clone $base)->count(),'activity'=>$logs,'activity_totals'=>$summary,'weather'=>$weather,
            'checked_at'=>now()->toIso8601String(),'sensor_timezone'=>'Africa/Kigali','weather_timezone'=>'UTC','refresh_seconds'=>10])->header('Cache-Control','private, no-store');
    }

    public function boundary(Request $request, int $farm)
    {
        DB::table('farms')->where('id',$farm)->where('user_id',$request->user()->id)->firstOrFail();
        $values=$request->validate(['boundary'=>'required|array','version'=>'required|string|size:64','update_size'=>'sometimes|boolean']);
        $json=json_encode($values['boundary'],JSON_THROW_ON_ERROR);
        abort_if(strlen($json)>30000,422,'Boundary is too large. Use at most 100 corners.');
        $measured=FieldBoundary::measure($json);
        $field=DB::transaction(function()use($request,$farm,$values,$measured){
            $field=DB::table('farms')->where('id',$farm)->where('user_id',$request->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless(hash_equals(self::boundaryVersion($field),$values['version']),409,'This farm changed while you were drawing. Reload its boundary before saving.');
            $updates=['parcel_boundary'=>$measured['parcel_boundary'],'parcel_area_m2'=>$measured['size_ha']*10000,
                'parcel_source'=>'Drawn on farm map; area estimate, not registry verified','updated_at'=>now()];
            if($values['update_size']??false)$updates['size_ha']=$measured['size_ha'];
            DB::table('farms')->where('id',$farm)->update($updates);
            return DB::table('farms')->where('id',$farm)->first();
        });
        return response()->json(['boundary'=>json_decode($field->parcel_boundary),'area_m2'=>(float)$field->parcel_area_m2,'size_ha'=>(float)$field->size_ha,
            'source'=>$field->parcel_source,'version'=>self::boundaryVersion($field),'updated_at'=>$field->updated_at])->header('Cache-Control','private, no-store');
    }
}
