<?php

use App\Apps\CmsproMaps\Controllers\Admin\CategoryController;
use App\Apps\CmsproMaps\Controllers\Admin\MarkerController;
use App\Apps\CmsproMaps\Controllers\Admin\SettingController;
use App\Apps\CmsproMaps\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;

// 挂载前缀：/admin/cmspro/maps；中间件：web + auth:admin + permission:admin

// ── 页面路由（后台菜单 / 弹窗 iframe 加载）──
Route::get('/markers', [MarkerController::class, 'index'])->name('markers.index');
Route::get('/markers/preview', [MarkerController::class, 'preview'])->name('markers.preview');
Route::get('/markers/create', [MarkerController::class, 'create'])->name('markers.create');
Route::get('/markers/{id}/edit', [MarkerController::class, 'edit'])->whereNumber('id')->name('markers.edit');
Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');

// ── 数据接口路由 ──
Route::prefix('api')->middleware(ForceJsonResponse::class)->name('api.')->group(function () {
    Route::get('/markers', [MarkerController::class, 'list'])->name('markers.list');
    Route::get('/markers/{id}', [MarkerController::class, 'show'])->whereNumber('id')->name('markers.show');
    Route::post('/markers', [MarkerController::class, 'store'])->name('markers.store');
    Route::put('/markers/{id}', [MarkerController::class, 'update'])->whereNumber('id')->name('markers.update');
    Route::delete('/markers/{id}', [MarkerController::class, 'destroy'])->whereNumber('id')->name('markers.destroy');
    Route::post('/markers/batch-delete', [MarkerController::class, 'batchDelete'])->name('markers.batchDelete');

    Route::get('/categories/options', [CategoryController::class, 'options'])->name('categories.options');
    Route::get('/categories', [CategoryController::class, 'list'])->name('categories.list');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{id}', [CategoryController::class, 'update'])->whereNumber('id')->name('categories.update');
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->whereNumber('id')->name('categories.destroy');

    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
});
