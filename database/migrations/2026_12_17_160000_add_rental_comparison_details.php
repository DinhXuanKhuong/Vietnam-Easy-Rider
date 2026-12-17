<?php

use App\Support\PublicCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rentals', function (Blueprint $table): void {
            $table->string('transmission', 20)->nullable();
            $table->string('bike_type', 20)->nullable();
            $table->unsignedSmallInteger('engine_cc')->nullable();
            $table->boolean('price_vnd_estimated')->default(false);
        });
        Schema::table('rental_translations', function (Blueprint $table): void {
            foreach (['experience', 'luggage', 'terrain', 'accessories'] as $field) {
                $table->string($field, 255)->nullable();
            }
        });

        // Existing fleet: the original catalogue supplied USD rates and model names.
        // Only mark VND amounts that match the original importer.
        $fleet = [
            'motor-cub' => [50, 'semi_automatic', 'underbone', 4],
            'honda-lead' => [125, 'automatic', 'scooter', 4.50],
            'yamaha-scooter' => [125, 'automatic', 'scooter', 5],
            'honda-air-blade' => [125, 'automatic', 'scooter', 5],
            'honda-pcx' => [150, 'automatic', 'scooter', 7],
            'honda-ace' => [125, 'manual', 'street', 7],
            'suzuki-en' => [150, 'manual', 'street', 8],
            'honda-crf300l' => [286, 'manual', 'dual_sport', null],
        ];

        foreach ($fleet as $slug => [$engine, $transmission, $type, $usd]) {
            $id = DB::table('rental_public_slugs')->where('locale', 'en')->where('slug', $slug)->value('rental_id')
                ?? DB::table('rental_translations')->where('locale', 'en')->where('slug', $slug)->value('rental_id');

            if ($id === null) {
                continue;
            }

            DB::table('rentals')->where('id', $id)->update([
                'engine_cc' => $engine,
                'transmission' => $transmission,
                'bike_type' => $type,
            ]);
            if ($usd !== null) {
                DB::table('rentals')->where('id', $id)->where('price_usd', $usd)
                    ->whereIn('price_vnd', [(int) round($usd * 26667), (int) round($usd * 26000)])
                    ->update(['price_vnd_estimated' => true]);
            }
        }
        app(PublicCache::class)->bump('rentals');
    }

    public function down(): void
    {
        Schema::table('rental_translations', fn (Blueprint $table) => $table->dropColumn(['experience', 'luggage', 'terrain', 'accessories']));
        Schema::table('rentals', fn (Blueprint $table) => $table->dropColumn(['transmission', 'bike_type', 'engine_cc', 'price_vnd_estimated']));
        app(PublicCache::class)->bump('rentals');
    }
};
