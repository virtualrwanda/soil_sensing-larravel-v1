<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReadingController;
Route::post('/readings',[ReadingController::class,'store'])->middleware('throttle:120,1');

Route::get('/device/config',[\App\Http\Controllers\DeviceController::class,'configuration'])->middleware('throttle:120,1');
Route::post('/device/heartbeat',[\App\Http\Controllers\DeviceController::class,'heartbeat'])->middleware('throttle:120,1');
