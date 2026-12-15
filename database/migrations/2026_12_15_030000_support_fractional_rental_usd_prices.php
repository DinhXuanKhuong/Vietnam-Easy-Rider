<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rentals', function (Blueprint $table): void {
            $table->decimal('price_usd', total: 11, places: 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('rentals')->whereRaw('price_usd <> ROUND(price_usd, 0)')->exists()) {
            throw new RuntimeException('Cannot revert rental prices while fractional USD amounts exist.');
        }

        Schema::table('rentals', function (Blueprint $table): void {
            $table->unsignedInteger('price_usd')->nullable()->change();
        });
    }
};
