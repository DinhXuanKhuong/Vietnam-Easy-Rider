<?php

namespace Database\Seeders;

use App\Enums\Locale;
use App\Models\Region;
use App\Models\RegionTranslation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoRegionSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        DB::transaction(function (): void {
            $slug = 'fixture-central-highlands';

            if (RegionTranslation::query()->where('locale', Locale::English->value)->where('slug', $slug)->exists()) {
                return;
            }

            Region::query()->create()->translations()->createMany([
                ['locale' => Locale::English, 'slug' => $slug, 'name' => 'Central Highlands (demo)'],
                ['locale' => Locale::Vietnamese, 'slug' => $slug, 'name' => 'Tây Nguyên (dữ liệu mẫu)'],
            ]);
        });
    }
}
