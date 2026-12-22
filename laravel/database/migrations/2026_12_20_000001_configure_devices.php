<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {public function up():void {Schema::table('devices',function(Blueprint $t){$t->unsignedInteger('report_interval_seconds')->default(300);$t->boolean('enabled')->default(true);$t->dateTime('last_seen_at')->nullable();});}public function down():void {Schema::table('devices',fn(Blueprint $t)=>$t->dropColumn(['report_interval_seconds','enabled','last_seen_at']));}};
