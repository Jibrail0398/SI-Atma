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
        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('packet_id')->constrained('packets')->restrictOnDelete();
            $table->enum('branch', ['Wirasaba', 'Margasari', 'GaluhMas'])->index();
            $table->unsignedBigInteger('amount');
            $table->enum('payment_method', ['transfer', 'cash'])->default('transfer');
            $table->string('payment_evidence')->nullable();
            $table->enum('status', ['approved', 'rejected'])->default('approved')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
