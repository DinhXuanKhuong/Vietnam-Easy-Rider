<?php

use App\Support\PublicCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $updated = DB::transaction(function (): bool {
            $record = DB::table('site_settings')->where('key', 'hero')->lockForUpdate()->first();
            if ($record === null) {
                return false;
            }

            $hero = json_decode($record->value, true, flags: JSON_THROW_ON_ERROR);
            $defaults = [
                'eyebrow_en' => 'Est. 2000 in Da Lat · Buon Ma Thuot Branch',
                'eyebrow_vi' => 'Từ Đà Lạt năm 2000 · Chi nhánh Buôn Ma Thuột',
                'headline_en' => 'Original Vietnam Easy Rider — now riding from Buon Ma Thuot.',
                'headline_vi' => 'Vietnam Easy Rider nguyên bản — nay đã có mặt tại Buôn Ma Thuột.',
                'subheadline_en' => 'Expanded from our original Da Lat home (vietnameasyrider.net), our Buon Ma Thuot branch opens a closer gateway to Dak Lak coffee highlands, waterfalls, Lak Lake, Da Lat, Nha Trang, and Hoi An.',
                'subheadline_vi' => 'Mở rộng từ đội ngũ nguyên bản tại Đà Lạt (vietnameasyrider.net), chi nhánh Buôn Ma Thuột giúp du khách tiếp cận gần hơn với thủ phủ cà phê, thác Dray Nur, Hồ Lắk, Đà Lạt, Nha Trang và Hội An.',
            ];
            $original = $hero;
            foreach ($defaults as $field => $value) {
                if (($hero[$field] ?? null) === $value) {
                    unset($hero[$field]);
                }
            }

            $usesArchive = isset($hero['image_media_id'])
                && DB::table('media_translations')->where('media_id', $hero['image_media_id'])
                    ->where('locale', 'en')
                    ->where('alt_text', 'Archival photograph of original Vietnam Easy Rider guides cruising side-by-side with travellers on classic motorbikes')
                    ->exists();

            if ($usesArchive) {
                unset($hero['image_media_id']);
            }
            if ($hero === $original) {
                return false;
            }

            DB::table('site_settings')->where('id', $record->id)->update([
                'value' => json_encode((object) $hero, JSON_THROW_ON_ERROR),
                'updated_at' => now(),
            ]);

            return true;
        });

        if ($updated) {
            app(PublicCache::class)->bump('settings');
        }
    }

    public function down(): void
    {
        // Keep current owner settings and the archival photo remains available in media storage.
    }
};
