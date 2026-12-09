<?php

use App\Enums\FaqGroup;
use App\Enums\PublishStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('group', 32)->default(FaqGroup::General->value);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(false);
            $table->timestamps();
            $table->index(['group', 'is_visible', 'sort_order']);
        });

        Schema::create('faq_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faq_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 2);
            $table->string('question', 255);
            $table->text('answer');
            $table->timestamps();
            $table->unique(['faq_id', 'locale']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->string('display_name', 120);
            $table->unsignedTinyInteger('rating')->nullable();
            $table->string('source_label', 80)->nullable();
            $table->string('source_url', 500)->nullable();
            $table->string('consent_reference', 255)->nullable();
            $table->date('reviewed_on')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_visible')->default(false);
            $table->timestamps();
            $table->index(['is_visible', 'is_featured', 'sort_order']);
        });

        Schema::create('review_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 2);
            $table->text('quote');
            $table->timestamps();
            $table->unique(['review_id', 'locale']);
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('page_key', 32)->unique();
            $table->string('status', 16)->default(PublishStatus::Draft->value);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'published_at']);
        });

        Schema::create('page_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained()->restrictOnDelete();
            $table->string('locale', 2);
            $table->string('title', 255);
            $table->text('summary')->nullable();
            $table->longText('body')->nullable();
            $table->string('meta_title', 255)->nullable();
            $table->string('meta_description', 255)->nullable();
            $table->timestamps();
            $table->unique(['page_id', 'locale']);
        });

        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->json('value');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
        Schema::dropIfExists('page_translations');
        Schema::dropIfExists('pages');
        Schema::dropIfExists('review_translations');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('faq_translations');
        Schema::dropIfExists('faqs');
    }
};
