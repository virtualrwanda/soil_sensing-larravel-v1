<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FarmController;
Route::get('/',[FarmController::class,'dashboard']);
Route::get('/login',fn()=>auth()->check()?redirect('/dashboard'):view('auth',['signup'=>false]))->name('login');
Route::get('/register',fn()=>auth()->check()?redirect('/dashboard'):view('auth',['signup'=>true]))->name('register');
Route::get('/signup',fn()=>redirect('/register'));
Route::post('/login',[FarmController::class,'login'])->middleware('throttle:6,1');
Route::post('/register',[FarmController::class,'register'])->middleware('throttle:6,1');
Route::middleware('auth')->group(function(){foreach(['logout','farm','device','log'] as $a)Route::post('/'.$a,[FarmController::class,$a]);});

Route::get('/dashboard',[FarmController::class,'dashboard'])->middleware('auth');


Route::get('/dashboard/{page}',[FarmController::class,'dashboard'])->where('page','sensors|crops|fertilizer|insights|farms|weather|map|reports|datasets|devices|account|users')->middleware('auth');

Route::get('/farms/{farm}/weather',[\App\Http\Controllers\WeatherController::class,'show'])->whereNumber('farm')->middleware(['auth','throttle:60,1']);



Route::post('/farms/{farm}/parcel',[\App\Http\Controllers\ParcelController::class,'update'])->whereNumber('farm')->middleware('auth');

Route::get('/reports/export',[\App\Http\Controllers\ReportController::class,'export'])->middleware('auth');


Route::middleware('auth')->group(function(){Route::get('/datasets/template',[\App\Http\Controllers\DatasetController::class,'template']);Route::get('/datasets/export',[\App\Http\Controllers\DatasetController::class,'export']);Route::post('/datasets/import',[\App\Http\Controllers\DatasetController::class,'import'])->middleware('throttle:10,1');});

Route::get('/datasets/table',[\App\Http\Controllers\DatasetTableController::class,'index'])->middleware('auth');

Route::post('/devices/{device}/settings',[\App\Http\Controllers\DeviceController::class,'update'])->whereNumber('device')->middleware('auth');
Route::post('/devices/{device}/rotate-key',[\App\Http\Controllers\DeviceController::class,'rotate'])->whereNumber('device')->middleware(['auth','throttle:10,1']);


Route::post('/devices/{device}/transfer',[\App\Http\Controllers\DeviceController::class,'transfer'])->whereNumber('device')->middleware('auth');

Route::middleware('auth')->group(function(){
 Route::post('/account',[\App\Http\Controllers\AccountController::class,'profile'])->middleware('throttle:10,1');
 Route::post('/admin/users',[\App\Http\Controllers\AccountController::class,'create'])->middleware('throttle:10,1');
 Route::post('/admin/users/{user}',[\App\Http\Controllers\AccountController::class,'update'])->middleware('throttle:10,1');
 Route::post('/farms/{farm}/edit',[FarmController::class,'updateFarm'])->whereNumber('farm');
});

Route::get('/overview/live',[\App\Http\Controllers\LiveReadingController::class,'index'])->middleware(['auth','throttle:30,1']);


Route::post('/devices/{device}/reassign',[\App\Http\Controllers\DeviceController::class,'reassign'])->whereNumber('device')->middleware('auth');

Route::get('/weather/export',[\App\Http\Controllers\WeatherController::class,'export'])->middleware('auth');

Route::get('/farms/{farm}/map-data',[\App\Http\Controllers\MapFarmController::class,'show'])->whereNumber('farm')->middleware(['auth','throttle:30,1']);
Route::post('/farms/{farm}/boundary',[\App\Http\Controllers\MapFarmController::class,'boundary'])->whereNumber('farm')->middleware(['auth','throttle:20,1']);

Route::get('/datasets/field-records/table',[\App\Http\Controllers\FieldDatasetController::class,'table'])->middleware('auth');
Route::get('/datasets/field-records/export',[\App\Http\Controllers\FieldDatasetController::class,'export'])->middleware('auth');
