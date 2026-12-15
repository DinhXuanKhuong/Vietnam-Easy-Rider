<?php

use App\Support\PublicCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $rentalId = $this->findId('rental', 'honda-crf300l');
            if ($rentalId !== null) {
                DB::table('rentals')->where('id', $rentalId)
                    ->update(['price_usd' => 30, 'price_vnd' => 800000, 'updated_at' => now()]);
            }

            $tourId = $this->findId('tour', 'buon-ma-thuot-to-da-lat-2-days');
            if ($tourId === null) {
                return;
            }

            DB::table('tours')->where('id', $tourId)->update([
                'price_usd' => 80,
                'price_vnd' => 2000000,
                'price_unit' => 'person',
                'quote_only' => false,
                'updated_at' => now(),
            ]);

            $translations = DB::table('tour_translations')->where('tour_id', $tourId)
                ->whereIn('locale', ['en', 'vi'])->lockForUpdate()->get();
            foreach ($translations as $translation) {
                $english = $translation->locale === 'en';
                $included = json_decode($translation->included ?? '[]', true, flags: JSON_THROW_ON_ERROR) ?? [];
                $fuel = $english ? 'Fuel for the tour' : 'Xăng xe trong suốt hành trình';
                if (! preg_grep($english ? '/\b(?:fuel|petrol|gasoline)\b/i' : '/xăng|nhiên liệu/iu', $included)) {
                    $included[] = $fuel;
                }

                $description = $translation->meta_description;
                if ($english && $description !== null) {
                    $description = str_replace('$75 USD', '$80 USD', $description);
                }

                DB::table('tour_translations')->where('id', $translation->id)->update([
                    'included' => json_encode($included, JSON_THROW_ON_ERROR),
                    'meta_description' => $description,
                    'updated_at' => now(),
                ]);
            }
        });

        app(PublicCache::class)->bumpAfterCommit('tours', 'rentals');
    }

    public function down(): void
    {
        // Keep approved prices and inclusions when rolling back application code.
    }

    private function findId(string $type, string $slug): ?int
    {
        $column = $type.'_id';
        $id = DB::table($type.'_public_slugs')->where('locale', 'en')->where('slug', $slug)->value($column)
            ?? DB::table($type.'_translations')->where('locale', 'en')->where('slug', $slug)->value($column);

        return $id === null ? null : (int) $id;
    }
};
