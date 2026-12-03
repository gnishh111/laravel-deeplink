<?php

use Illuminate\Support\Facades\Route;
use Prognostic\LaravelDeepLink\Http\Controllers\LinkController;

Route::middleware('api')
    ->prefix(trim((string) config('deeplink.api_prefix', 'api/v1/deep-links'), '/'))
    ->group(function () {
        Route::get('resolve/{code}', [LinkController::class, 'resolve'])
            ->name('deeplink.api.resolve');

        Route::middleware(config('deeplink.auth_middleware', ['auth:sanctum']))
            ->group(function () {
                Route::post('create', [LinkController::class, 'create'])
                    ->name('deeplink.api.create');
            });
    });
