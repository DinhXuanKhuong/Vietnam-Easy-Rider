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
        Schema::table('reviews', function (Blueprint $table): void {
            $table->string('branch', 24)->nullable()->index();
            $table->foreignId('tour_id')->nullable()->constrained()->nullOnDelete();
        });
        Schema::table('review_translations', fn (Blueprint $table) => $table->string('route_context', 160)->nullable());
        DB::table('reviews')->where('source_url', 'https://maps.app.goo.gl/vRnAvnJg5rNQ6oYc7')->update(['branch' => 'da_lat']);
        app(PublicCache::class)->bump('reviews');
    }

    public function down(): void
    {
        Schema::table('review_translations', fn (Blueprint $table) => $table->dropColumn('route_context'));
        Schema::table('reviews', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('tour_id');
            $table->dropIndex(['branch']);
            $table->dropColumn('branch');
        });
        app(PublicCache::class)->bump('reviews');
    }
};
