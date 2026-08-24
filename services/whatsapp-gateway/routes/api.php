<?php

use App\Http\Controllers\Api\V1\MessageController;
use App\Http\Controllers\Api\V1\AtlasApiController;
use App\Http\Controllers\Api\V1\AtlasNumberController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['gateway.auth', 'throttle:gateway'])->group(function (): void {
    Route::get('messages', [MessageController::class, 'index']);
    Route::post('messages', [MessageController::class, 'store']);
    Route::post('messages/template', [MessageController::class, 'template']);
    Route::get('messages/{id}', [MessageController::class, 'show']);
    Route::match(['GET', 'POST', 'DELETE'], 'atlas-api/{method}/{path?}', AtlasApiController::class)
        ->where(['method' => '[A-Za-z]+', 'path' => '[^/]+']);
    Route::get('atlas-number', [AtlasNumberController::class, 'show']);
    Route::put('atlas-number', [AtlasNumberController::class, 'update']);
});
