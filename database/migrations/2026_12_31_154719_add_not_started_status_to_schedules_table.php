<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->enum('status', ['not_started', 'on_going', 'complete', 'cancelled'])
                ->default('not_started')
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('schedules')
            ->where('status', 'not_started')
            ->update(['status' => 'on_going']);

        Schema::table('schedules', function (Blueprint $table) {
            $table->enum('status', ['on_going', 'complete', 'cancelled'])
                ->default('on_going')
                ->change();
        });
    }
};
