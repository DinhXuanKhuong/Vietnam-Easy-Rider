<?php

use App\Services\SiteSettings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $updated = DB::transaction(function (): bool {
            $contact = DB::table('site_settings')->where('key', 'contact');
            $record = $contact->lockForUpdate()->first();

            if ($record === null) {
                return false;
            }

            $settings = json_decode($record->value, true, flags: JSON_THROW_ON_ERROR);
            $previous = $settings;

            if (blank($settings['address_en'] ?? null) || $settings['address_en'] === 'Buon Ma Thuot, Dak Lak, Vietnam') {
                $settings['address_en'] = '218 Hung Vuong St, Buon Ma Thuot, Dak Lak, Vietnam';
            }
            if (blank($settings['address_vi'] ?? null) || $settings['address_vi'] === 'Buôn Ma Thuột, Đắk Lắk, Việt Nam') {
                $settings['address_vi'] = '218 Hùng Vương, Buôn Ma Thuột, Đắk Lắk, Việt Nam';
            }

            if ($settings === $previous) {
                return false;
            }

            $contact->update(['value' => json_encode($settings, JSON_THROW_ON_ERROR), 'updated_at' => now()]);

            return true;
        });

        if ($updated) {
            app(SiteSettings::class)->invalidate();
        }
    }

    public function down(): void
    {
        // Retain the owner-approved contact address across code rollbacks.
    }
};
