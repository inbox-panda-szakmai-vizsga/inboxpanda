<?php

use App\Http\Controllers\InternalController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\InternalAPIAuth;
use App\Http\Middleware\ResolveWorkspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::controller(InternalController::class)->prefix('internal')->middleware(InternalAPIAuth::class)->group(function () {
    Route::get('/orders/{id}', 'show');
    Route::post('/orders', 'store');
});

Route::domain('{tenant}.inboxpanda.site')->middleware(['auth:sanctum', ResolveWorkspace::class])->apiResource('workspaces', WorkspaceController::class);
