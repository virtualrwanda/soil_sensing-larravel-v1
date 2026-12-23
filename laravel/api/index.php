<?php
// Vercel provides a read-only deployment and a temporary writable /tmp directory.
$storage='/tmp/soilscan-storage';
foreach(['framework/views','framework/cache/data','framework/sessions','logs'] as $path){if(!is_dir($storage.'/'.$path))mkdir($storage.'/'.$path,0775,true);}
putenv('LARAVEL_STORAGE_PATH='.$storage);
putenv('VIEW_COMPILED_PATH='.$storage.'/framework/views');
// The public app is mounted at /, although the Vercel handler lives in /api.
// Prevent Symfony from treating /api as a base directory and stripping it.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__.'/../public/index.php';
require __DIR__.'/../public/index.php';

