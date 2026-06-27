<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use SaasHub\ContentConnector\Controllers\SchemaMapperController;

Route::middleware(['web'])->prefix('cf-connector')->name('cf-connector.')->group(function () {
    Route::get('/mapper', [SchemaMapperController::class, 'index'])->name('mapper.index');
    Route::post('/api/mappings', [SchemaMapperController::class, 'store'])->name('mapper.store');
});