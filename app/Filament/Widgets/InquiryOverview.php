<?php

namespace App\Filament\Widgets;

use App\Models\Inquiry;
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

        return [
            Stat::make('Inquiries in the last 7 days', Inquiry::query()->where('created_at', '>=', now()->subDays(7))->count()),
        ];
    }
}
