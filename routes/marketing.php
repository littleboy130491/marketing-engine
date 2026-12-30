<?php

use App\Http\Controllers\CampaignController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\MarketingController;
use App\Http\Controllers\MetaController;
use App\Http\Controllers\PerformanceController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('{page}', [MarketingController::class, 'index'])->whereIn('page', ['overview', 'business', 'prospects', 'competitors', 'campaigns', 'discover', 'reviews', 'insights', 'content-ideas', 'performance'])->name('marketing');
Route::middleware('can:marketing.connect')->group(function () {
    Route::get('google/callback', [GoogleController::class, 'callback'])->name('marketing.google.callback');
    Route::post('google/connect', [GoogleController::class, 'connect']);
    Route::post('google/service-account', [GoogleController::class, 'serviceAccount']);
    Route::post('meta/connect', [MetaController::class, 'connect'])->middleware('throttle:10,1');
    Route::post('performance/sync', [PerformanceController::class, 'sync'])->middleware('throttle:6,1');
    Route::post('performance/{provider}/choose', [PerformanceController::class, 'choose'])->whereIn('provider', ['google', 'meta']);
    Route::post('performance/{provider}/disconnect', [PerformanceController::class, 'disconnect'])->whereIn('provider', ['google', 'meta']);
});
Route::post('{page}/{id?}', [MarketingController::class, 'saveEditorial'])->whereIn('page', ['insights', 'content-ideas'])->whereNumber('id');
Route::post('insights/{insight}/confirm', [MarketingController::class, 'confirmInsight']);
Route::post('business', [MarketingController::class, 'business']);
Route::post('discover', [MarketingController::class, 'discover'])->middleware('throttle:10,1');
Route::post('accounts/{account?}', [MarketingController::class, 'account']);
Route::post('campaigns/{campaign?}', [CampaignController::class, 'save']);
Route::post('campaigns/{campaign}/outcomes', [CampaignController::class, 'outcomes']);
Route::post('campaigns/{campaign}/launch', [CampaignController::class, 'launch'])->middleware(['can:marketing.send', 'throttle:5,1']);
Route::post('campaigns/{campaign}/decline-launch', [CampaignController::class, 'declineLaunch'])->middleware('can:marketing.send');
Route::post('reviews/{review}/reopen', [ReviewController::class, 'reopen']);
Route::post('reviews/{review}', [ReviewController::class, 'decide']);
