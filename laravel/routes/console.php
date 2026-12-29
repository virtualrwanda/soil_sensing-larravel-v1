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
