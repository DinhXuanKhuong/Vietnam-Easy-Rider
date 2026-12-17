<?php

use App\Support\PublicCache;
use App\Support\SearchText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $legacyAddresses = [
            'en' => '218 Hung Vuong St, Buon Ma Thuot Ward, Vietnam',
            'vi' => '218 đường Hùng Vương, phường Buôn Ma Thuột, Việt Nam',
        ];

        $updated = DB::transaction(function () use ($legacyAddresses): bool {
            $translations = DB::table('page_translations')
                ->join('pages', 'pages.id', '=', 'page_translations.page_id')
                ->whereIn('pages.page_key', ['terms', 'privacy'])
                ->select('page_translations.*', 'pages.page_key')
                ->lockForUpdate()
                ->get();

            $updated = false;
            foreach ($translations as $translation) {
                $address = $legacyAddresses[$translation->locale] ?? null;
                if ($address === null || $translation->body === null) {
                    continue;
                }

                $fragment = match ([$translation->page_key, $translation->locale]) {
                    ['terms', 'en'], ['terms', 'vi'] => 'Buon Ma Thuot Easy Rider, '.$address,
                    ['privacy', 'en'] => 'Buon Ma Thuot Easy Rider operates this website from '.$address,
                    ['privacy', 'vi'] => 'Buon Ma Thuot Easy Rider vận hành website tại '.$address,
                };
                $replacement = match ([$translation->page_key, $translation->locale]) {
                    ['terms', 'en'], ['terms', 'vi'] => 'Buon Ma Thuot Easy Rider',
                    ['privacy', 'en'] => 'Buon Ma Thuot Easy Rider operates this website',
                    ['privacy', 'vi'] => 'Buon Ma Thuot Easy Rider vận hành website',
                };

                $body = str_replace($fragment.'.', $replacement.'.', $translation->body);
                if ($body === $translation->body) {
                    continue;
                }

                DB::table('page_translations')->where('id', $translation->id)->update([
                    'body' => $body,
                    ...SearchText::document('page_translations', [...(array) $translation, 'body' => $body]),
                    'updated_at' => now(),
                ]);
                $updated = true;
            }

            return $updated;
        });

        if ($updated) {
            app(PublicCache::class)->bump('pages');
        }
    }

    public function down(): void
    {
        // The previous release still displays the approved address in its shared footer.
    }
};
