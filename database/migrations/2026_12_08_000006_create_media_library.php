<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('disk', 32);
            $table->string('path', 191);
            $table->string('mime_type', 32);
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->unsignedInteger('size_bytes');
            $table->json('variants');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['disk', 'path']);
        });

        Schema::create('media_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_id')->constrained('media')->restrictOnDelete();
            $table->string('locale', 2);
            $table->string('alt_text');
            $table->string('caption')->nullable();
            $table->timestamps();
            $table->unique(['media_id', 'locale']);
        });

        Schema::table('tours', function (Blueprint $table) {
            $table->foreignId('cover_media_id')->nullable()->constrained('media')->restrictOnDelete();
        });

        Schema::create('tour_media', function (Blueprint $table) {
            $table->foreignId('tour_id')->constrained()->restrictOnDelete();
            $table->foreignId('media_id')->constrained('media')->restrictOnDelete();
            $table->unsignedSmallInteger('sort_order');
            $table->primary(['tour_id', 'media_id']);
            $table->index(['tour_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_media');
        Schema::table('tours', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cover_media_id');
        });
        Schema::dropIfExists('media_translations');
        Schema::dropIfExists('media');
    }
};
