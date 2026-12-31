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
        Schema::create('instructor_holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instructor_id')->constrained('users')->cascadeOnDelete();
            $table->date('holiday_date');
            $table->string('reason', 255)->nullable();
            $table->timestamps();

            $table->unique(['instructor_id', 'holiday_date'], 'uq_instructor_holidays_instructor_date');
            $table->index('holiday_date', 'idx_instructor_holidays_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('instructor_holidays');
    }
};
