<?php

use App\Apps\CmsproMaps\Controllers\User\MarkerController;
use App\Apps\CmsproMaps\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;

// 挂载前缀：/user/cmspro/maps；中间件：web + auth:web；数据按 user_id 归属隔离

Route::get('/markers', [MarkerController::class, 'index'])->name('markers.index');
Route::get('/markers/create', [MarkerController::class, 'create'])->name('markers.create');
Route::get('/markers/{id}/edit', [MarkerController::class, 'edit'])->whereNumber('id')->name('markers.edit');

Route::prefix('api')->middleware(ForceJsonResponse::class)->name('api.')->group(function () {
    Route::get('/markers', [MarkerController::class, 'list'])->name('markers.list');
    Route::get('/markers/{id}', [MarkerController::class, 'show'])->whereNumber('id')->name('markers.show');
    Route::post('/markers', [MarkerController::class, 'store'])->name('markers.store');
    Route::put('/markers/{id}', [MarkerController::class, 'update'])->whereNumber('id')->name('markers.update');
    Route::delete('/markers/{id}', [MarkerController::class, 'destroy'])->whereNumber('id')->name('markers.destroy');
});
