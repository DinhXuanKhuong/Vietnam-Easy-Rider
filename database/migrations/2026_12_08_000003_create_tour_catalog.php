<?php

use App\Enums\PriceUnit;
use App\Enums\PublishStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tour_categories', function (Blueprint $table) {
            $table->id();
            $table->string('status', 16)->default(PublishStatus::Draft->value)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('tour_category_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_category_id')->constrained()->restrictOnDelete();
            $table->string('locale', 2);
            $table->string('slug', 160);
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();
            $table->timestamps();
            $table->unique(['tour_category_id', 'locale']);
            $table->unique(['locale', 'slug']);
        });

        Schema::create('tours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('region_id')->constrained()->restrictOnDelete();
            $table->foreignId('tour_category_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('duration_days');
            $table->unsignedSmallInteger('duration_nights')->default(0);
            $table->unsignedSmallInteger('distance_km')->nullable();
            $table->unsignedBigInteger('price_vnd')->nullable();
            $table->string('price_unit', 8)->default(PriceUnit::Person->value);
            $table->boolean('is_featured')->default(false);
            $table->string('status', 16)->default(PublishStatus::Draft->value);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'published_at']);
            $table->index(['status', 'is_featured', 'published_at']);
            $table->index(['region_id', 'status']);
            $table->index(['tour_category_id', 'status']);
        });

        Schema::create('tour_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained()->restrictOnDelete();
            $table->string('locale', 2);
            $table->string('slug', 160);
            $table->string('title');
            $table->text('excerpt')->nullable();
            $table->longText('body')->nullable();
            $table->string('start_location')->nullable();
            $table->string('end_location')->nullable();
            $table->json('included')->nullable();
            $table->json('excluded')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();
            $table->timestamps();
            $table->unique(['tour_id', 'locale']);
            $table->unique(['locale', 'slug']);
        });

        Schema::create('tour_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('day_number');
            $table->timestamps();
            $table->unique(['tour_id', 'day_number']);
        });

        Schema::create('tour_day_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_day_id')->constrained()->restrictOnDelete();
            $table->string('locale', 2);
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('destination')->nullable();
            $table->timestamps();
            $table->unique(['tour_day_id', 'locale']);
        });

        Schema::create('tour_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('position');
            $table->decimal('latitude', 9, 6);
            $table->decimal('longitude', 9, 6);
            $table->timestamps();
            $table->unique(['tour_id', 'position']);
        });

        Schema::create('tour_stop_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_stop_id')->constrained()->restrictOnDelete();
            $table->string('locale', 2);
            $table->string('name');
            $table->timestamps();
            $table->unique(['tour_stop_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_stop_translations');
        Schema::dropIfExists('tour_stops');
        Schema::dropIfExists('tour_day_translations');
        Schema::dropIfExists('tour_days');
        Schema::dropIfExists('tour_translations');
        Schema::dropIfExists('tours');
        Schema::dropIfExists('tour_category_translations');
        Schema::dropIfExists('tour_categories');
    }
};
