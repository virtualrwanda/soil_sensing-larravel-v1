<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
 Schema::create('farms',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->string('name');$t->string('crop_code');foreach(['size_ha','latitude','longitude'] as $c)$t->double($c);$t->double('altitude')->nullable();$t->timestamps();});
 Schema::create('devices',function(Blueprint $t){$t->id();$t->foreignId('farm_id')->constrained()->cascadeOnDelete();$t->string('serial')->unique();$t->string('token_hash',64);$t->timestamps();});
 Schema::create('readings',function(Blueprint $t){$t->id();$t->foreignId('device_id')->constrained()->cascadeOnDelete();foreach(['n','p','k','ph','moisture','temperature','ec','latitude','longitude','altitude','farm_size_ha'] as $c)$t->double($c)->nullable();$t->dateTime('recorded_at');$t->timestamps();$t->index(['device_id','recorded_at']);});
 Schema::create('farm_logs',function(Blueprint $t){$t->id();$t->foreignId('farm_id')->constrained()->cascadeOnDelete();$t->string('kind');$t->string('item');$t->double('quantity_kg');$t->date('event_date');$t->timestamps();});
 }
 public function down():void {foreach(['farm_logs','readings','devices','farms'] as $t)Schema::dropIfExists($t);}
};
