<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A lesson starts life as an "available" slot published by an instructor.
     * A student books it (pending), the instructor confirms it, and after
     * the lesson takes place the instructor marks it completed with feedback.
     */
    public function up(): void
    {
        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instructor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('type', 30);                // App\Enums\LessonType
            $table->string('status', 20)->default('available'); // App\Enums\LessonStatus
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('location');
            $table->string('vehicle')->nullable();     // e.g. "Toyota Corolla RAB 123A (manual)"
            $table->decimal('price', 10, 2)->default(0);

            $table->text('student_notes')->nullable();       // written when booking
            $table->text('instructor_feedback')->nullable(); // written on completion
            $table->unsignedTinyInteger('rating')->nullable(); // 1-5 skill score given by instructor

            $table->timestamp('booked_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason')->nullable();

            $table->timestamps();

            $table->index(['instructor_id', 'starts_at']);
            $table->index(['student_id', 'starts_at']);
            $table->index(['status', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lessons');
    }
};
