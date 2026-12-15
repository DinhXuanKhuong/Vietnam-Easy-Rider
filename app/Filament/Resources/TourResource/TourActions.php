<?php

namespace App\Filament\Resources\TourResource;

use App\Actions\TourPublication;
use App\Enums\Locale;
use App\Filament\Resources\TourResource;
use App\Models\Tour;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class TourActions
{
    public static function preview(): ActionGroup
    {
        $actions = array_map(fn (Locale $locale): Action => Action::make('preview_'.$locale->value)
            ->label($locale === Locale::English ? 'Preview in English' : 'Xem trước tiếng Việt')
            ->authorize(fn (Tour $record): bool => Gate::allows('view', $record))
            ->url(fn (Tour $record): string => URL::temporarySignedRoute(
                'filament.admin.tours.preview', now()->addMinutes(30), ['tour' => $record, 'locale' => $locale->value],
            ))
            ->openUrlInNewTab(), Locale::cases());

        return ActionGroup::make($actions)->label('Private preview')->button();
    }

    public static function lifecycle(string $ability, string $label): Action
    {
        return Action::make($ability)
            ->label($label)
            ->authorize(fn (Tour $record): bool => Gate::allows($ability, $record))
            ->requiresConfirmation()
            ->action(function (Tour $record, Action $action) use ($ability): void {
                try {
                    app(TourPublication::class)->{$ability}(Filament::auth()->user(), $record);
                } catch (ValidationException $error) {
                    self::showBlocked($error);

                    return;
                }

                $action->redirect(TourResource::getUrl('view', ['record' => $record]));
            });
    }

    public static function showBlocked(ValidationException $error): void
    {
        Notification::make()->danger()->title('Tour is not ready')
            ->body(implode(' ', $error->validator->errors()->all()))->persistent()->send();
    }
}
