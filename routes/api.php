<?php

use App\Http\Controllers\GatewaWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/gatewa', GatewaWebhookController::class)->name('gatewa.webhook');
