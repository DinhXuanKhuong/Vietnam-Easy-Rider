<?php

use App\Http\Controllers\InquiryController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/en/', 302);
Route::get('/credits.html', [SiteController::class, 'credits']);
Route::post('/{locale}/inquiries', InquiryController::class)
    ->whereIn('locale', ['en', 'vi'])
    ->middleware('throttle:8,1')
    ->name('inquiries.store');
Route::get('/{locale}/{page?}', SiteController::class)
    ->whereIn('locale', ['en', 'vi'])
    ->where('page', '[a-z0-9-]+(?:/[a-z0-9-]+)*')
    ->name('site.page');
