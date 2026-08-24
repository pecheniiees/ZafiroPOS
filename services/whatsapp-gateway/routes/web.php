<?php

use App\Http\Controllers\AtlasApiWebhookController;
use App\Http\Controllers\WhatsappWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json(['service' => 'AtlasPOS WhatsApp Gateway', 'status' => 'ok']));
Route::get('webhooks/whatsapp', [WhatsappWebhookController::class, 'verify']);
Route::post('webhooks/whatsapp', [WhatsappWebhookController::class, 'receive']);
Route::post('webhooks/atlas-api/{whatsappNumber}', AtlasApiWebhookController::class)
    ->whereNumber('whatsappNumber')->name('webhooks.atlas-api');
