<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('locale', 5)->nullable();
            $table->string('old_path', 255)->unique();
            $table->string('target_path', 255);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['active', 'old_path']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redirects');
    }
};
