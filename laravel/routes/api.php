<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{ReadingController,DeviceController};
$registerDeviceRoutes=function(){
 Route::post('/readings',[ReadingController::class,'store'])->middleware('throttle:120,1');
 Route::get('/device/config',[DeviceController::class,'configuration'])->middleware('throttle:120,1');
 Route::post('/device/heartbeat',[DeviceController::class,'heartbeat'])->middleware('throttle:120,1');
};
$registerDeviceRoutes();
// Compatibility with devices configured before the Vercel base-path fix.
Route::prefix('api')->group($registerDeviceRoutes);
