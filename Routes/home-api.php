<?php

use App\Apps\CmsproMaps\Controllers\HomeApi\GeoController;
use Illuminate\Support\Facades\Route;

// 挂载前缀：/api/cmspro/maps；中间件：web + throttle:60,1

Route::get('/markers', [GeoController::class, 'markers'])->name('markers');
Route::get('/geocode', [GeoController::class, 'geocode'])->name('geocode');
Route::get('/regeocode', [GeoController::class, 'regeocode'])->name('regeocode');
