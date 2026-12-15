<?php

namespace App\Providers\Filament;

use App\Http\Controllers\ArticlePageController;
use App\Http\Controllers\LessonPageController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\RentalPageController;
use App\Http\Controllers\TourPageController;
use App\Http\Middleware\AddNoIndexHeader;
use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\RequireOwnerMultiFactorAuthentication;
use App\Http\Middleware\SetPublicLocale;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->passwordReset()
            ->multiFactorAuthentication(AppAuthentication::make()->recoverable(), isRequired: true)
            ->multiFactorAuthenticationRequiredMiddlewareName(RequireOwnerMultiFactorAuthentication::class)
            ->authenticatedRoutes(function (): void {
                Route::get('/media-preview/{image}/{size}', [MediaController::class, 'preview'])
                    ->middleware(RequireOwnerMultiFactorAuthentication::class)
                    ->whereUuid('image')->where('size', '[1-9][0-9]{0,3}')->name('media.preview');
                Route::get('/tour-preview/{tour}/{locale}', [TourPageController::class, 'preview'])
                    ->middleware(['signed', RequireOwnerMultiFactorAuthentication::class, SetPublicLocale::class])
                    ->whereNumber('tour')->name('tours.preview');
                Route::get('/rental-preview/{rental}/{locale}', [RentalPageController::class, 'preview'])
                    ->middleware(['signed', RequireOwnerMultiFactorAuthentication::class, SetPublicLocale::class])
                    ->whereNumber('rental')->name('rentals.preview');
                Route::get('/lesson-preview/{lessonService}/{locale}', [LessonPageController::class, 'preview'])
                    ->middleware(['signed', RequireOwnerMultiFactorAuthentication::class, SetPublicLocale::class])
                    ->whereNumber('lessonService')->name('lessons.preview');
                Route::get('/article-preview/{article}/{locale}', [ArticlePageController::class, 'preview'])
                    ->middleware(['signed', RequireOwnerMultiFactorAuthentication::class, SetPublicLocale::class])
                    ->whereNumber('article')->name('articles.preview');
            })
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
                AddNoIndexHeader::class,
                AddSecurityHeaders::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
