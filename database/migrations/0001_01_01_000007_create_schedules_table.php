<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->enum('branch', ['Wirasaba', 'Margasari', 'GaluhMas']);
            $table->date('session_date');
            $table->string('time_slot', 11);
            $table->foreignId('instructor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('car_id')->constrained('cars')->restrictOnDelete();
            $table->unsignedInteger('night_fee')->default(0);
            $table->enum('status', ['on_going', 'complete', 'cancelled'])->default('on_going');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['session_date', 'time_slot', 'status'], 'idx_schedules_date_slot_status');
            $table->index(['branch', 'session_date'], 'idx_schedules_branch_date');
            $table->index(['instructor_id', 'session_date'], 'idx_schedules_instructor_date');
            $table->index(['car_id', 'session_date'], 'idx_schedules_car_date');
            $table->index(['student_id', 'status'], 'idx_schedules_student_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
