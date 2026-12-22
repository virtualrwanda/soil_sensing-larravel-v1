<?php
// Opt-in per deployment only; never enable this in permanent project variables.
if (getenv('SOIL_RUN_MIGRATIONS') !== '1') { exit(0); }
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$kernel=$app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
if(config('database.default')!=='pgsql'){fwrite(STDERR,"Migration aborted: expected PostgreSQL.\n");exit(1);}
$status=$kernel->call('migrate',['--force'=>true]);
echo $kernel->output();exit($status);
