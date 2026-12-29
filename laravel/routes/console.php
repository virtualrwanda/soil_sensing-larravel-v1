<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

\Illuminate\Support\Facades\Artisan::command('soil:calculate-existing',function(){
 $count=0;\Illuminate\Support\Facades\DB::table('readings')->whereNull('calculation_version')->orderBy('id')->chunkById(500,function($rows)use(&$count){foreach($rows as $row){\Illuminate\Support\Facades\DB::table('readings')->where('id',$row->id)->whereNull('calculation_version')->update(['derived_parameters'=>json_encode(\App\Support\SoilChemistry::calculate($row)),'calculation_version'=>'1.0']);$count++;}});$this->info("Calculated parameters for $count existing readings.");
})->purpose('Apply versioned soil conversions to existing sensor readings without changing raw data');

\Illuminate\Support\Facades\Artisan::command('soil:demo {user : Account ID that owns the demo farms}',function(){ $result=\App\Support\DemoFarmData::insert((int)$this->argument('user'));$this->info(json_encode($result));})->purpose('Insert 200 synthetic readings across three labelled demo farms');

Artisan::command('soil:check-config',function(){
 $failed=false;$this->line('APP_KEY: '.(config('app.key')?'configured':'MISSING'));$this->line('APP_URL: '.config('app.url'));$this->line('Database driver: '.config('database.default'));$this->line('Sessions: '.config('session.driver'));$this->line('Cache: '.config('cache.default'));
 if(!config('app.key'))$failed=true;
 try{\Illuminate\Support\Facades\DB::connection()->getPdo();$this->info('Database connection: OK');foreach(['users','farms','devices','readings','farm_logs','cache','cache_locks'] as $table){if(\Illuminate\Support\Facades\Schema::hasTable($table))$this->line($table.': OK');else{$this->error($table.': missing — run migrations');$failed=true;}}if(\Illuminate\Support\Facades\Schema::hasTable('devices')&&!\Illuminate\Support\Facades\Schema::hasColumn('devices','enabled')){$this->error('Device migration is missing');$failed=true;}}
 catch(\Throwable $e){$this->error('Database unavailable. Check host, database, username, password, port, network and TLS. Credentials are not printed.');$failed=true;}
 return $failed?1:0;
})->purpose('Verify deployment configuration without exposing secrets');

Artisan::command('soil:make-admin {user : Existing user ID}',function(){ $user=\App\Models\User::find($this->argument('user'));if(!$user){$this->error('User not found');return 1;}$user->is_admin=true;$user->save();$this->info('Administrator access granted to user ID '.$user->id);return 0;})->purpose('Explicitly grant administrator access to an existing account');

Artisan::command('soil:collect-weather',function(){
 $failed=0;$count=0;
 \Illuminate\Support\Facades\DB::table('farms')->orderBy('id')->chunkById(100,function($farms)use(&$failed,&$count){foreach($farms as $farm){try{\App\Support\FarmWeather::collect($farm);$count++;}catch(\Throwable $e){report($e);$failed++;$this->error('Weather collection failed for farm '.$farm->id);}}});
 $this->info("Weather collected for $count farms; $failed failed.");return $failed?1:0;
})->purpose('Save current geolocated farm weather to the database');
\Illuminate\Support\Facades\Schedule::command('soil:collect-weather')->hourly()->withoutOverlapping();

Artisan::command('soil:backfill-weather {--farm= : Restrict to this farm ID} {--limit=100 : Maximum unique location-days per run} {--dry-run : Report gaps without external calls or writes}',function(){
 if(!\Illuminate\Support\Facades\Schema::hasTable('weather_readings')){$this->error('Weather history table missing. Run php artisan migrate --force on the target database.');return 1;}
 $limit=filter_var($this->option('limit'),FILTER_VALIDATE_INT);$farm=$this->option('farm');
 if(!$limit||$limit<1||$limit>1000||($farm!==null&&(!ctype_digit($farm)||(int)$farm<1))){$this->error('Use a positive farm ID and a limit from 1 to 1000.');return 1;}
 $groups=[];$missing=0;$skipped=0;$failed=0;$changed=0;
 \Illuminate\Support\Facades\DB::table('readings')->when($farm,fn($q)=>$q->where('farm_id',$farm))->orderBy('id')->chunkById(500,function($rows)use(&$groups,&$missing,&$skipped,$limit){
  $times=$rows->map(fn($row)=>\Carbon\CarbonImmutable::parse($row->recorded_at,'Africa/Kigali')->utc());
  $history=\Illuminate\Support\Facades\DB::table('weather_readings')->whereIn('farm_id',$rows->pluck('farm_id')->filter()->unique())
   ->whereBetween('recorded_at',[$times->min()->startOfHour()->format('Y-m-d H:i:s'),$times->max()->format('Y-m-d H:i:s')])->get()->groupBy('farm_id');
  foreach($rows as $row){
   [$lat,$lon]=\App\Support\ReadingWeather::location($row);
   if(!$row->farm_id||$lat===null||$lon===null){$skipped++;continue;}
   $weather=\App\Support\ReadingWeather::fromHistory($row,(object)['id'=>$row->farm_id],$history->get($row->farm_id,collect()));
   if($weather && collect(\App\Support\HistoricalWeather::FIELDS)->every(fn($key)=>$weather->$key!==null))continue;
   $missing++;$day=\Carbon\CarbonImmutable::parse($row->recorded_at,'Africa/Kigali')->utc()->toDateString();
   $key=$row->farm_id.'|'.$lat.'|'.$lon.'|'.$day;
   if(count($groups)<$limit||isset($groups[$key]))$groups[$key]=$row;
  }
 });
 $this->info("Missing/incomplete matches: $missing; missing saved farm/GPS: $skipped; selected location-days: ".count($groups));
 if($this->option('dry-run'))return 0;
 foreach($groups as $row){try{$changed+=\App\Support\HistoricalWeather::repair($row);}catch(\Throwable $e){report($e);$failed++;$this->error('Historical weather unavailable for reading '.$row->id.'; left unchanged.');}}
 $this->info("Weather hours inserted/repaired: $changed; failed location-days: $failed. Historical values are model estimates, not on-site measurements.");return $failed?1:0;
})->purpose('Fill missing weather from the saved reading coordinates and historical hour');

Artisan::command('soil:weather-use-farm-locations {--farm= : Restrict to this farm ID}',function(){
 $farm=$this->option('farm');if($farm!==null&&(!ctype_digit($farm)||(int)$farm<1)){$this->error('Use a positive farm ID.');return 1;}
 $count=\App\Support\WeatherLocations::snapshotRegisteredFarms($farm?(int)$farm:null);
 $this->info("Weather-only location snapshots saved for $count readings. Original sensor GPS remains unchanged; historical farm locations are unverified.");return 0;
})->purpose('Use explicitly labelled registered farm coordinates for weather when sensor GPS is missing');
