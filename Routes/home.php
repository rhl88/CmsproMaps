<?php

use App\Apps\CmsproMaps\Controllers\Home\MapController;
use Illuminate\Support\Facades\Route;

// 挂载前缀由配置的 access_path 决定（默认 /cmspro-maps）；中间件：web，游客可访问

Route::get('/', [MapController::class, 'index'])->name('index');
Route::get('/embed', [MapController::class, 'embed'])->name('embed');
Route::get('/{id}', [MapController::class, 'show'])->whereNumber('id')->name('show');
