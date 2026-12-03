<?php

use Illuminate\Support\Facades\Route;
use Prognostic\LaravelDeepLink\Http\Controllers\LinkController;

$prefix = trim((string) config('deeplink.route_prefix', 'l'), '/');
$redirectPath = $prefix !== '' ? "{$prefix}/{code}" : '{code}';

Route::get($redirectPath, [LinkController::class, 'redirect'])->name('deeplink.redirect');
Route::get('.well-known/assetlinks.json', [LinkController::class, 'assetLinks'])->name('deeplink.assetlinks');
Route::get('.well-known/apple-app-site-association', [LinkController::class, 'appleAppSiteAssociation'])->name('deeplink.aasa');
