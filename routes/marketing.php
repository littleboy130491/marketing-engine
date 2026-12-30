<?php

use App\Http\Controllers\CampaignController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\MarketingController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('{page}', [MarketingController::class, 'index'])->whereIn('page', ['overview', 'business', 'prospects', 'competitors', 'campaigns', 'discover', 'reviews', 'insights', 'content-ideas', 'performance'])->name('marketing');
Route::middleware('can:marketing.connect')->prefix('google')->group(function () {
    Route::get('callback', [GoogleController::class, 'callback'])->name('marketing.google.callback');
    Route::post('connect', [GoogleController::class, 'connect']);
    Route::post('service-account', [GoogleController::class, 'serviceAccount']);
    Route::post('choose', [GoogleController::class, 'choose']);
    Route::post('sync', [GoogleController::class, 'sync'])->middleware('throttle:6,1');
    Route::post('disconnect', [GoogleController::class, 'disconnect']);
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
