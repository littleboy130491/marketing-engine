<?php

use App\Http\Controllers\MarketingController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('sunrice.admin.marketing', ['page' => 'overview']));
Route::get('/unsubscribe/{token}', [MarketingController::class, 'unsubscribe'])->name('unsubscribe');
Route::post('/unsubscribe/{token}', [MarketingController::class, 'unsubscribe'])->middleware('throttle:30,1');

Route::redirect('/cms', '/admin');
Route::redirect('/cms/login', '/admin/login');
Route::get('/cms/marketing/{page}', fn (string $page) => redirect()->route('sunrice.admin.marketing', ['page' => $page] + request()->query()));
