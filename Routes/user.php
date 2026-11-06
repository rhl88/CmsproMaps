<?php

use App\Apps\CmsproMaps\Controllers\User\MarkerController;
use Illuminate\Support\Facades\Route;

// 挂载前缀：/user/cmspro/maps；中间件：web + auth:web；数据按 user_id 归属隔离

Route::get('/markers', [MarkerController::class, 'index'])->name('markers.index');

Route::prefix('api')->name('api.')->group(function () {
    Route::get('/markers', [MarkerController::class, 'list'])->name('markers.list');
    Route::post('/markers', [MarkerController::class, 'store'])->name('markers.store');
    Route::put('/markers/{id}', [MarkerController::class, 'update'])->whereNumber('id')->name('markers.update');
    Route::delete('/markers/{id}', [MarkerController::class, 'destroy'])->whereNumber('id')->name('markers.destroy');
});
