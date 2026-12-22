<?php
// Vercel provides a read-only deployment and a temporary writable /tmp directory.
$storage='/tmp/soilscan-storage';
foreach(['framework/views','framework/cache/data','framework/sessions','logs'] as $path){if(!is_dir($storage.'/'.$path))mkdir($storage.'/'.$path,0775,true);}
putenv('LARAVEL_STORAGE_PATH='.$storage);
putenv('VIEW_COMPILED_PATH='.$storage.'/framework/views');
require __DIR__.'/../public/index.php';
