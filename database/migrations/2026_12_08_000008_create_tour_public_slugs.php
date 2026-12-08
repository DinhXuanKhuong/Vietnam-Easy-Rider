<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tour_public_slugs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained()->restrictOnDelete();
            $table->string('locale', 2);
            $table->string('slug', 160);
            $table->unique(['locale', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_public_slugs');
    }
};
