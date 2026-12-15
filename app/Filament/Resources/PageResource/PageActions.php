<?php

namespace App\Filament\Resources\PageResource;

use App\Actions\PagePublication;
use App\Filament\Resources\PageResource;
use App\Models\Page;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PageActions
{
    public static function lifecycle(string $ability, string $label): Action
    {
        return Action::make($ability)
            ->label($label)
            ->authorize(fn (Page $record): bool => Gate::allows($ability, $record))
            ->requiresConfirmation()
            ->action(function (Page $record, Action $action) use ($ability): void {
                try {
                    app(PagePublication::class)->{$ability}(Filament::auth()->user(), $record);
                } catch (ValidationException $error) {
                    self::showBlocked($error);

                    return;
                }

                $action->redirect(PageResource::getUrl('view', ['record' => $record]));
            });
    }

    public static function showBlocked(ValidationException $error): void
    {
        Notification::make()->danger()->title('Page is not ready')
            ->body(implode(' ', $error->validator->errors()->all()))->persistent()->send();
    }
}
