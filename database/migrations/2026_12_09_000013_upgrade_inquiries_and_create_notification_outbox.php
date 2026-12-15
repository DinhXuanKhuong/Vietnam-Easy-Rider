<?php

use App\Enums\InquiryStatus;
use App\Enums\OutboxState;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->string('email', 254)->nullable()->change();
            $table->string('public_reference', 24)->nullable()->unique()->after('request_id');
            $table->foreignId('tour_id')->nullable()->after('service')->constrained('tours')->nullOnDelete();
            $table->foreignId('rental_id')->nullable()->after('tour_id')->constrained('rentals')->nullOnDelete();
            $table->string('phone', 32)->nullable()->after('email');
            $table->date('start_date')->nullable()->after('phone');
            $table->date('end_date')->nullable()->after('start_date');
            $table->unsignedSmallInteger('party_size')->nullable()->after('end_date');
            $table->json('snapshot')->nullable()->after('message');
            $table->string('status', 20)->default(InquiryStatus::New->value)->after('consented_at');
            $table->foreignId('assigned_to')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->index(['status', 'created_at']);
            $table->index(['service', 'created_at']);
        });

        Schema::create('notification_outbox', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquiry_id')->constrained('inquiries')->cascadeOnDelete();
            $table->string('kind', 40);
            $table->string('state', 20)->default(OutboxState::Pending->value);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->string('last_error_code', 80)->nullable();
            $table->timestamps();
            $table->unique(['inquiry_id', 'kind']);
            $table->index(['state', 'next_attempt_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_outbox');

        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropIndex(['service', 'created_at']);
            $table->dropUnique(['public_reference']);
            $table->dropConstrainedForeignId('assigned_to');
            $table->dropConstrainedForeignId('rental_id');
            $table->dropConstrainedForeignId('tour_id');
            $table->dropColumn([
                'public_reference',
                'phone',
                'start_date',
                'end_date',
                'party_size',
                'snapshot',
                'status',
            ]);
            $table->string('email', 254)->nullable(false)->change();
        });
    }
};
