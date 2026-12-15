<?php

use App\Enums\Locale;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SiteController;
use App\Http\Middleware\SetPublicLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/en', 302);
Route::get('/vi/cau-hoi-thuong-gap', static function (Request $request) {
    $query = $request->getQueryString();

    return redirect('/vi/faq'.($query === null ? '' : '?'.$query), 301);
});
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/credits.html', [SiteController::class, 'credits']);
Route::get('/media/tours/{image}/{size}', [MediaController::class, 'published'])
    ->whereUuid('image')->where('size', '[1-9][0-9]{0,3}')->name('media.tours.show');
Route::get('/media/rentals/{image}/{size}', [MediaController::class, 'published'])
    ->whereUuid('image')->where('size', '[1-9][0-9]{0,3}')->name('media.rentals.show');
Route::get('/media/lessons/{image}/{size}', [MediaController::class, 'published'])
    ->whereUuid('image')->where('size', '[1-9][0-9]{0,3}')->name('media.lessons.show');
Route::get('/media/articles/{image}/{size}', [MediaController::class, 'published'])
    ->whereUuid('image')->where('size', '[1-9][0-9]{0,3}')->name('media.articles.show');
Route::get('/media/site/{image}/{size}', [MediaController::class, 'published'])
    ->whereUuid('image')->where('size', '[1-9][0-9]{0,3}')->name('media.site.show');
Route::post('/{locale}/inquiries', InquiryController::class)
    ->whereIn('locale', Locale::values())
    ->middleware([SetPublicLocale::class, 'throttle:8,1'])
    ->name('inquiries.store');
Route::get('/{locale}/{page?}', SiteController::class)
    ->whereIn('locale', Locale::values())
    ->where('page', '[a-z0-9-]+(?:/[a-z0-9-]+)*')
    ->middleware(SetPublicLocale::class)
    ->name('site.page');
