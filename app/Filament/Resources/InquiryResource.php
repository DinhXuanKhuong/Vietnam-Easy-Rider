<?php

namespace App\Filament\Resources;

use App\Enums\InquiryService;
use App\Enums\InquiryStatus;
use App\Enums\OutboxState;
use App\Filament\Resources\InquiryResource\Pages\ListInquiries;
use App\Filament\Resources\InquiryResource\Pages\ViewInquiry;
use App\Models\Inquiry;
use App\Models\NotificationOutbox;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InquiryResource extends Resource
{
    protected static ?string $model = Inquiry::class;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Inquiry overview')->columns(3)->schema([
                TextEntry::make('public_reference')->label('Reference')->placeholder('—'),
                TextEntry::make('status')
                    ->badge()
                    ->formatStateUsing(fn (InquiryStatus $state): string => $state->label())
                    ->color(fn (InquiryStatus $state): string => $state->color()),
                TextEntry::make('service')
                    ->badge()
                    ->formatStateUsing(fn (InquiryService $state): string => ucfirst($state->value)),
                TextEntry::make('locale')->label('Language')->formatStateUsing(fn ($state): string => strtoupper($state->value)),
                TextEntry::make('assignee.name')->label('Assigned owner')->placeholder('Unassigned'),
                TextEntry::make('created_at')->label('Submitted at')->dateTime(),
            ]),
            Section::make('Guest details')->columns(2)->schema([
                TextEntry::make('name')->label('Guest name'),
                TextEntry::make('email')->placeholder('—'),
                TextEntry::make('phone')->placeholder('—'),
                TextEntry::make('party_size')->label(fn (Inquiry $record): string => $record->partySizeLabel())->placeholder('—'),
                TextEntry::make('start_date')->label('Start date')->date()->placeholder('—'),
                TextEntry::make('end_date')->label('End date')->date()->placeholder('—'),
                TextEntry::make('service_details')->label('Service details')
                    ->state(fn (Inquiry $record): array => collect($record->serviceDetails())
                        ->map(fn (string $value, string $label): string => $label.': '.$value)->values()->all())
                    ->listWithLineBreaks()->placeholder('—')->columnSpanFull(),
                TextEntry::make('message')->columnSpanFull(),
            ]),
            Section::make('Service snapshot (captured at submission)')->columns(3)->schema([
                TextEntry::make('snapshot.entity')->label('Type')->placeholder('—'),
                TextEntry::make('snapshot.title')->label('Title')->placeholder('—'),
                TextEntry::make('snapshot.price_vnd')
                    ->label('Reference price (VND)')
                    ->formatStateUsing(fn ($state): string => is_numeric($state) ? number_format((int) $state).' VND' : '—')
                    ->placeholder('—'),
            ]),
            Section::make('Notification delivery')->schema([
                RepeatableEntry::make('outboxEntries')->label('Outbox entries')->columns(4)->schema([
                    TextEntry::make('kind')->formatStateUsing(fn ($state): string => $state->value),
                    TextEntry::make('state')
                        ->badge()
                        ->formatStateUsing(fn (OutboxState $state): string => ucfirst($state->value))
                        ->color(fn (OutboxState $state): string => match ($state) {
                            OutboxState::Sent => 'success',
                            OutboxState::Failed => 'danger',
                            default => 'warning',
                        }),
                    TextEntry::make('attempts')->label('Attempts'),
                    TextEntry::make('last_error_code')->label('Error code')->placeholder('—'),
                ]),
            ]),
            Section::make('Internal notes')->schema([
                RepeatableEntry::make('notes')->label('Notes')->columns(3)->schema([
                    TextEntry::make('author.name')->label('By')->placeholder('System'),
                    TextEntry::make('created_at')->label('At')->dateTime(),
                    TextEntry::make('note')->label('Note')->columnSpanFull(),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['assignee', 'outboxEntries']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('public_reference')->label('Ref')->searchable()->placeholder('—'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (InquiryStatus $state): string => $state->label())
                    ->color(fn (InquiryStatus $state): string => $state->color())
                    ->sortable(),
                TextColumn::make('service')->badge(),
                TextColumn::make('locale')->label('Language'),
                TextColumn::make('name')->searchable(),
                TextColumn::make('email')->searchable()->placeholder('—'),
                TextColumn::make('phone')->searchable()->placeholder('—'),
                TextColumn::make('assignee.name')->label('Owner')->placeholder('Unassigned'),
                TextColumn::make('delivery_status')
                    ->label('Delivery')
                    ->badge()
                    ->state(function (Inquiry $record): string {
                        $entries = $record->outboxEntries;
                        if ($entries->isEmpty()) {
                            return 'None';
                        }
                        if ($entries->contains(fn (NotificationOutbox $e): bool => $e->state === OutboxState::Failed)) {
                            return 'Failed';
                        }
                        if ($entries->every(fn (NotificationOutbox $e): bool => $e->state === OutboxState::Sent)) {
                            return 'Sent';
                        }

                        return 'Pending';
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Failed' => 'danger',
                        'Sent' => 'success',
                        'Pending' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('service')->options(
                    collect(InquiryService::cases())->mapWithKeys(fn (InquiryService $s): array => [$s->value => ucfirst($s->value)])->all(),
                ),
                SelectFilter::make('status')->options(
                    collect(InquiryStatus::cases())->mapWithKeys(fn (InquiryStatus $s): array => [$s->value => $s->label()])->all(),
                ),
                Filter::make('created_at')
                    ->form([
                        DatePicker::make('from')->label('From date'),
                        DatePicker::make('until')->label('Until date'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, string $date): Builder => $q->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, string $date): Builder => $q->whereDate('created_at', '<=', $date))),
                Filter::make('delivery_failed')
                    ->label('Delivery failed')
                    ->query(fn (Builder $query): Builder => $query->whereHas(
                        'outboxEntries',
                        fn (Builder $outbox): Builder => $outbox->where('state', OutboxState::Failed->value),
                    )),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInquiries::route('/'),
            'view' => ViewInquiry::route('/{record}'),
        ];
    }
}
