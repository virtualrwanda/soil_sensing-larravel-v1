<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::table('readings',function(Blueprint $table){$table->double('weather_latitude')->nullable();$table->double('weather_longitude')->nullable();$table->string('weather_location_source',80)->nullable();});}
 public function down(): void {Schema::table('readings',fn(Blueprint $table)=>$table->dropColumn(['weather_latitude','weather_longitude','weather_location_source']));}
};
