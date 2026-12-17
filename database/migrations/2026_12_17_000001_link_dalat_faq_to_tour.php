<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('faqs', function (Blueprint $table) {
            $table->foreignId('tour_id')->nullable()->constrained()->nullOnDelete();
        });

        $tourId = DB::table('tour_public_slugs')
            ->where('locale', 'en')
            ->where('slug', 'buon-ma-thuot-to-da-lat-2-days')
            ->value('tour_id');

        if ($tourId === null) {
            return;
        }

        $questions = [
            'en' => 'What is included in the Buon Ma Thuot to Da Lat 2-day tour?',
            'vi' => 'Tour Buôn Ma Thuột – Đà Lạt 2 ngày 1 đêm bao gồm những gì?',
        ];

        DB::transaction(function () use ($tourId, $questions): void {
            $faqIds = DB::table('faq_translations')->whereIn('question', array_values($questions))->pluck('faq_id');

            DB::table('faqs')->whereIn('id', $faqIds)->update(['tour_id' => $tourId]);

            // Search excerpts and older releases can still read the stored answer.
            $fallbacks = [
                'en' => 'See the tour for the current rate and what is included.',
                'vi' => 'Xem trang tour để biết giá hiện tại và các dịch vụ bao gồm.',
            ];

            foreach ($questions as $locale => $question) {
                DB::table('faq_translations')
                    ->whereIn('faq_id', $faqIds)
                    ->where('locale', $locale)
                    ->where('question', $question)
                    ->update(['answer' => $fallbacks[$locale]]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('faqs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tour_id');
        });
    }
};
