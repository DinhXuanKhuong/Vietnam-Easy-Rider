<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table): void {
            $table->unsignedInteger('price_usd')->nullable()->after('price_vnd');
        });

        Schema::table('rentals', function (Blueprint $table): void {
            $table->unsignedInteger('price_usd')->nullable()->after('price_vnd');
        });

        Schema::table('lesson_services', function (Blueprint $table): void {
            $table->unsignedInteger('price_usd')->nullable()->after('price_vnd');
        });
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table): void {
            $table->dropColumn('price_usd');
        });

        Schema::table('rentals', function (Blueprint $table): void {
            $table->dropColumn('price_usd');
        });

        Schema::table('lesson_services', function (Blueprint $table): void {
            $table->dropColumn('price_usd');
        });
    }
};
