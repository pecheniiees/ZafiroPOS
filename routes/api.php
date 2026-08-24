<?php

use App\Http\Controllers\WhatsappGatewayWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('webhooks/whatsapp/{organization}', WhatsappGatewayWebhookController::class)
    ->whereNumber('organization')->name('webhooks.whatsapp.gateway');
