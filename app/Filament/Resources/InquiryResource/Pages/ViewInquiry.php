<?php

namespace App\Filament\Resources\InquiryResource\Pages;

use App\Actions\ManageInquiry;
use App\Enums\AdminRole;
use App\Enums\InquiryStatus;
use App\Filament\Resources\InquiryResource;
use App\Models\Inquiry;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ViewInquiry extends ViewRecord
{
    protected static string $resource = InquiryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('assign')
                ->label('Assign owner')
                ->authorize(fn (Inquiry $record): bool => Gate::allows('assign', $record))
                ->fillForm(fn (Inquiry $record): array => ['assigned_to' => $record->assigned_to])
                ->form([
                    Select::make('assigned_to')
                        ->label('Assigned owner')
                        ->placeholder('Unassigned')
                        ->options(fn (): array => User::query()
                            ->where('is_active', true)
                            ->where('admin_role', AdminRole::Owner->value)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all()),
                ])
                ->action(function (Inquiry $record, array $data): void {
                    $assigneeId = filled($data['assigned_to'] ?? null) ? (int) $data['assigned_to'] : null;
                    app(ManageInquiry::class)->assign(Filament::auth()->user(), $record, $assigneeId);
                    $this->refreshRecordState();
                    Notification::make()->success()->title('Owner assignment updated.')->send();
                }),

            $this->transitionAction('markContacted', 'Mark contacted', InquiryStatus::Contacted),
            $this->transitionAction(
                'confirm',
                'Confirm manually',
                InquiryStatus::Confirmed,
                'Manual confirmation records that you confirmed arrangements with the guest. It does not lock inventory automatically.',
            ),
            $this->transitionAction('decline', 'Decline', InquiryStatus::Declined),
            $this->transitionAction('cancel', 'Cancel', InquiryStatus::Cancelled),

            Action::make('reopen')
                ->label('Reopen inquiry')
                ->authorize(fn (Inquiry $record): bool => Gate::allows('transition', $record) && $record->status->isTerminal())
                ->form([
                    Textarea::make('reason')
                        ->label('Reason for reopening')
                        ->required()
                        ->minLength(3)
                        ->maxLength(500),
                ])
                ->action(function (Inquiry $record, array $data): void {
                    try {
                        app(ManageInquiry::class)->transition(
                            Filament::auth()->user(),
                            $record,
                            InquiryStatus::Contacted,
                            $data['reason'] ?? null,
                        );
                    } catch (ValidationException $error) {
                        Notification::make()->danger()->title('Cannot reopen inquiry')
                            ->body(implode(' ', $error->validator->errors()->all()))->send();

                        return;
                    }

                    $this->refreshRecordState();
                    Notification::make()->success()->title('Inquiry reopened.')->send();
                }),

            Action::make('addNote')
                ->label('Add internal note')
                ->authorize(fn (Inquiry $record): bool => Gate::allows('addNote', $record))
                ->form([
                    Textarea::make('note')
                        ->label('Internal note')
                        ->required()
                        ->maxLength(2000),
                ])
                ->action(function (Inquiry $record, array $data): void {
                    app(ManageInquiry::class)->addNote(Filament::auth()->user(), $record, (string) ($data['note'] ?? ''));
                    $this->refreshRecordState();
                    Notification::make()->success()->title('Internal note saved.')->send();
                }),

            Action::make('retryNotifications')
                ->label('Retry failed notifications')
                ->authorize(fn (Inquiry $record): bool => Gate::allows('update', $record) && $record->hasDeliveryFailure())
                ->requiresConfirmation()
                ->action(function (Inquiry $record): void {
                    $requeued = app(ManageInquiry::class)->retryFailedNotifications(Filament::auth()->user(), $record);
                    $this->refreshRecordState();
                    Notification::make()
                        ->success()
                        ->title($requeued > 0 ? 'Failed notifications queued for retry.' : 'No failed notifications to retry.')
                        ->send();
                }),
        ];
    }

    private function transitionAction(string $name, string $label, InquiryStatus $target, ?string $description = null): Action
    {
        $action = Action::make($name)
            ->label($label)
            ->authorize(fn (Inquiry $record): bool => Gate::allows('transition', $record)
                && ! $record->status->isTerminal()
                && $record->status->canTransitionTo($target))
            ->requiresConfirmation()
            ->action(function (Inquiry $record) use ($target): void {
                try {
                    app(ManageInquiry::class)->transition(Filament::auth()->user(), $record, $target);
                } catch (ValidationException $error) {
                    Notification::make()->danger()->title('Invalid status transition')
                        ->body(implode(' ', $error->validator->errors()->all()))->send();

                    return;
                }

                $this->refreshRecordState();
                Notification::make()->success()->title('Inquiry marked as '.$target->label().'.')->send();
            });

        if ($description !== null) {
            $action->modalDescription($description);
        }

        return $action;
    }

    private function refreshRecordState(): void
    {
        $this->record = $this->getRecord()->fresh(['assignee', 'outboxEntries', 'notes.author']);
    }
}
