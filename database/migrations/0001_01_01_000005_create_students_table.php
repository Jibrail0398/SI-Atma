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
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('phone', 25);
            $table->text('address');
            $table->enum('branch', ['Wirasaba', 'Margasari', 'GaluhMas'])->index();
            $table->foreignId('packet_id')->constrained('packets')->restrictOnDelete();
            $table->unsignedInteger('remaining_quota')->default(0);
            $table->enum('status', ['active', 'complete', 'expired'])->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
