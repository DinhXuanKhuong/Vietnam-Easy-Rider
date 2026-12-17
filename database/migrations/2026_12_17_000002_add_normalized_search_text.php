<?php

use App\Support\SearchText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = [
        'tour_translations',
        'rental_translations',
        'lesson_service_translations',
        'article_translations',
        'page_translations',
        'faq_translations',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $columns): void {
                $columns->text('search_primary')->nullable();
                $columns->longText('search_text')->nullable();
            });

            DB::table($table)->chunkById(100, function ($translations) use ($table): void {
                foreach ($translations as $translation) {
                    DB::table($table)->where('id', $translation->id)
                        ->update(SearchText::document($table, (array) $translation));
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $columns): void {
                $columns->dropColumn(['search_primary', 'search_text']);
            });
        }
    }
};
