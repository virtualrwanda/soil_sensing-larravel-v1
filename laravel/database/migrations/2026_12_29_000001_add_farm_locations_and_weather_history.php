<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('weather_readings',function(Blueprint $table){
   $table->id();$table->foreignId('farm_id')->constrained()->cascadeOnDelete();
   $table->double('latitude');$table->double('longitude');
   $table->string('source')->default('open-meteo');$table->dateTime('recorded_at');$table->dateTime('fetched_at');
   foreach(['temperature_2m','relative_humidity_2m','precipitation','wind_speed_10m'] as $name)$table->double($name)->nullable();
   $table->json('payload');$table->unique(['farm_id','latitude','longitude','recorded_at'],'weather_farm_location_time_unique');
  });
 }
 public function down(): void {Schema::dropIfExists('weather_readings');}
};
