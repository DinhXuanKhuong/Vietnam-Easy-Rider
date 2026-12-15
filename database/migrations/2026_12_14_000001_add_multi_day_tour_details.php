<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table): void {
            $table->unsignedSmallInteger('max_duration_days')->nullable();
            $table->boolean('easy_rider')->default(true);
            $table->boolean('self_riding')->default(false);
            $table->boolean('quote_only')->default(false);
        });
        Schema::table('tour_translations', function (Blueprint $table): void {
            $table->json('highlights')->nullable();
            $table->text('extension')->nullable();
        });
        Schema::table('tour_days', function (Blueprint $table): void {
            $table->unsignedSmallInteger('distance_km')->nullable();
            $table->unsignedSmallInteger('riding_minutes')->nullable();
        });
        Schema::table('tour_day_translations', function (Blueprint $table): void {
            $table->string('origin')->nullable();
            $table->string('meals')->nullable();
            $table->string('accommodation')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tour_day_translations', fn (Blueprint $table) => $table->dropColumn(['origin', 'meals', 'accommodation']));
        Schema::table('tour_days', fn (Blueprint $table) => $table->dropColumn(['distance_km', 'riding_minutes']));
        Schema::table('tour_translations', fn (Blueprint $table) => $table->dropColumn(['highlights', 'extension']));
        Schema::table('tours', fn (Blueprint $table) => $table->dropColumn(['max_duration_days', 'easy_rider', 'self_riding', 'quote_only']));
    }
};
