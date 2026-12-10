<?php

use App\Enums\PublishStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_categories', function (Blueprint $table) {
            $table->id();
            $table->string('status', 16)->default(PublishStatus::Draft->value)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('article_category_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_category_id')->constrained()->restrictOnDelete();
            $table->string('locale', 2);
            $table->string('slug', 160);
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();
            $table->timestamps();
            $table->unique(['article_category_id', 'locale']);
            $table->unique(['locale', 'slug']);
        });

        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_category_id')->constrained()->restrictOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_display_name', 120)->nullable();
            $table->foreignId('cover_media_id')->nullable()->constrained('media')->restrictOnDelete();
            $table->boolean('is_featured')->default(false);
            $table->string('status', 16)->default(PublishStatus::Draft->value);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'published_at']);
            $table->index(['status', 'is_featured', 'published_at']);
            $table->index(['article_category_id', 'status']);
        });

        Schema::create('article_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->restrictOnDelete();
            $table->string('locale', 2);
            $table->string('slug', 160);
            $table->string('title');
            $table->text('excerpt')->nullable();
            $table->longText('body')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();
            $table->timestamps();
            $table->unique(['article_id', 'locale']);
            $table->unique(['locale', 'slug']);
        });

        Schema::create('article_public_slugs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->restrictOnDelete();
            $table->string('locale', 2);
            $table->string('slug', 160);
            $table->unique(['locale', 'slug']);
        });

        Schema::create('article_tour', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained()->restrictOnDelete();
            $table->foreignId('tour_id')->constrained()->restrictOnDelete();
            $table->primary(['article_id', 'tour_id']);
        });

        Schema::create('article_rental', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained()->restrictOnDelete();
            $table->foreignId('rental_id')->constrained()->restrictOnDelete();
            $table->primary(['article_id', 'rental_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_rental');
        Schema::dropIfExists('article_tour');
        Schema::dropIfExists('article_public_slugs');
        Schema::dropIfExists('article_translations');
        Schema::dropIfExists('articles');
        Schema::dropIfExists('article_category_translations');
        Schema::dropIfExists('article_categories');
    }
};
