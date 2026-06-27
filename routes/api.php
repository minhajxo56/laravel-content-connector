<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use SaasHub\ContentConnector\Controllers\WebhookController;
use SaasHub\ContentConnector\Http\Middleware\VerifyWebhookSignature;

Route::prefix('cf-connector/api')->name('cf-connector.api.')->group(function () {
    
    // The incoming webhook must pass the signature verification
    Route::post('/webhook', [WebhookController::class, 'handle'])
        ->middleware(VerifyWebhookSignature::class)
        ->name('webhook.handle');
        
});