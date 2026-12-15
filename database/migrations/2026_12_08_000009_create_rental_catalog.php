<?php

use App\Enums\PublishStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rentals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('price_vnd')->nullable();
            $table->foreignId('cover_media_id')->nullable()->constrained('media')->restrictOnDelete();
            $table->string('status', 16)->default(PublishStatus::Draft->value);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'published_at']);
        });

        Schema::create('rental_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_id')->constrained()->restrictOnDelete();
            $table->string('locale', 2);
            $table->string('slug', 160);
            $table->string('title');
            $table->text('excerpt')->nullable();
            $table->longText('body')->nullable();
            $table->text('specifications')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();
            $table->timestamps();
            $table->unique(['rental_id', 'locale']);
            $table->unique(['locale', 'slug']);
        });

        Schema::create('rental_media', function (Blueprint $table) {
            $table->foreignId('rental_id')->constrained()->restrictOnDelete();
            $table->foreignId('media_id')->constrained('media')->restrictOnDelete();
            $table->unsignedSmallInteger('sort_order');
            $table->primary(['rental_id', 'media_id']);
            $table->index(['rental_id', 'sort_order']);
        });

        Schema::create('rental_public_slugs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_id')->constrained()->restrictOnDelete();
            $table->string('locale', 2);
            $table->string('slug', 160);
            $table->unique(['locale', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_public_slugs');
        Schema::dropIfExists('rental_media');
        Schema::dropIfExists('rental_translations');
        Schema::dropIfExists('rentals');
    }
};
