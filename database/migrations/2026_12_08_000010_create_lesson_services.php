<?php

use App\Enums\LessonPriceUnit;
use App\Enums\PublishStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_services', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('singleton_key')->default(1)->unique();
            $table->unsignedBigInteger('price_vnd')->nullable();
            $table->string('price_unit', 16)->default(LessonPriceUnit::Session->value);
            $table->foreignId('cover_media_id')->nullable()->constrained('media')->restrictOnDelete();
            $table->string('status', 16)->default(PublishStatus::Draft->value);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'published_at']);
        });

        Schema::create('lesson_service_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_service_id')->constrained()->restrictOnDelete();
            $table->string('locale', 2);
            $table->string('title');
            $table->longText('body')->nullable();
            $table->string('price_unit_label', 120)->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();
            $table->timestamps();
            $table->unique(['lesson_service_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_service_translations');
        Schema::dropIfExists('lesson_services');
    }
};
