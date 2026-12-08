<?php

namespace App\Filament\Resources\LessonServiceResource;

use App\Actions\LessonServicePublication;
use App\Enums\Locale;
use App\Filament\Resources\LessonServiceResource;
use App\Models\LessonService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class LessonServiceActions
{
    public static function preview(): ActionGroup
    {
        $actions = array_map(fn (Locale $locale): Action => Action::make('preview_'.$locale->value)
            ->label($locale === Locale::English ? 'Preview in English' : 'Xem trước tiếng Việt')
            ->authorize(fn (LessonService $record): bool => Gate::allows('view', $record))
            ->url(fn (LessonService $record): string => URL::temporarySignedRoute(
                'filament.admin.lessons.preview', now()->addMinutes(30), ['lessonService' => $record, 'locale' => $locale->value],
            ))
            ->openUrlInNewTab(), Locale::cases());

        return ActionGroup::make($actions)->label('Private preview')->button();
    }

    public static function lifecycle(string $ability, string $label): Action
    {
        return Action::make($ability)
            ->label($label)
            ->authorize(fn (LessonService $record): bool => Gate::allows($ability, $record))
            ->requiresConfirmation()
            ->action(function (LessonService $record, Action $action) use ($ability): void {
                try {
                    app(LessonServicePublication::class)->{$ability}(Filament::auth()->user(), $record);
                } catch (ValidationException $error) {
                    self::showBlocked($error);

                    return;
                }

                $action->redirect(LessonServiceResource::getUrl('view', ['record' => $record]));
            });
    }

    public static function showBlocked(ValidationException $error): void
    {
        Notification::make()->danger()->title('Riding lessons service is not ready')
            ->body(implode(' ', $error->validator->errors()->all()))->persistent()->send();
    }
}
