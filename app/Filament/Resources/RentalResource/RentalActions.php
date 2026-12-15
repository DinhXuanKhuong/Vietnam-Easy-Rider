<?php

namespace App\Filament\Resources\RentalResource;

use App\Actions\RentalPublication;
use App\Enums\Locale;
use App\Filament\Resources\RentalResource;
use App\Models\Rental;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class RentalActions
{
    public static function preview(): ActionGroup
    {
        $actions = array_map(fn (Locale $locale): Action => Action::make('preview_'.$locale->value)
            ->label($locale === Locale::English ? 'Preview in English' : 'Xem trước tiếng Việt')
            ->authorize(fn (Rental $record): bool => Gate::allows('view', $record))
            ->url(fn (Rental $record): string => URL::temporarySignedRoute(
                'filament.admin.rentals.preview', now()->addMinutes(30), ['rental' => $record, 'locale' => $locale->value],
            ))
            ->openUrlInNewTab(), Locale::cases());

        return ActionGroup::make($actions)->label('Private preview')->button();
    }

    public static function lifecycle(string $ability, string $label): Action
    {
        return Action::make($ability)
            ->label($label)
            ->authorize(fn (Rental $record): bool => Gate::allows($ability, $record))
            ->requiresConfirmation()
            ->action(function (Rental $record, Action $action) use ($ability): void {
                try {
                    app(RentalPublication::class)->{$ability}(Filament::auth()->user(), $record);
                } catch (ValidationException $error) {
                    self::showBlocked($error);

                    return;
                }

                $action->redirect(RentalResource::getUrl('view', ['record' => $record]));
            });
    }

    public static function showBlocked(ValidationException $error): void
    {
        Notification::make()->danger()->title('Rental is not ready')
            ->body(implode(' ', $error->validator->errors()->all()))->persistent()->send();
    }
}
