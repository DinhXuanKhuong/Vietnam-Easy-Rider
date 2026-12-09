<?php

namespace App\Filament\Widgets;

use App\Enums\InquiryStatus;
use App\Enums\OutboxState;
use App\Models\Inquiry;
use App\Models\NotificationOutbox;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Gate;

class InquiryOverview extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        return Gate::allows('viewAny', Inquiry::class);
    }

    protected function getStats(): array
    {
        Gate::authorize('viewAny', Inquiry::class);

        $failedCount = NotificationOutbox::query()->where('state', OutboxState::Failed->value)->count();

        return [
            Stat::make('Inquiries in the last 7 days', Inquiry::query()->where('created_at', '>=', now()->subDays(7))->count()),
            Stat::make('New inquiries', Inquiry::query()->where('status', InquiryStatus::New->value)->count()),
            Stat::make('Failed notifications', $failedCount)->color($failedCount > 0 ? 'danger' : 'success'),
        ];
    }
}
