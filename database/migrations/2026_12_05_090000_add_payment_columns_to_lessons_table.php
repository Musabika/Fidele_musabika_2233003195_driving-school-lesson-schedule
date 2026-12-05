<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Payment tracking per booked lesson (recorded by the instructor or the office). */
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->timestamp('paid_at')->nullable()->after('price');
            $table->string('payment_method', 20)->nullable()->after('paid_at'); // App\Enums\PaymentMethod
            $table->string('payment_reference', 100)->nullable()->after('payment_method');
            $table->foreignId('payment_recorded_by')->nullable()->after('payment_reference')->constrained('users')->nullOnDelete();

            $table->index('paid_at');
        });
    }

    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_recorded_by');
            $table->dropIndex(['paid_at']);
            $table->dropColumn(['paid_at', 'payment_method', 'payment_reference']);
        });
    }
};
