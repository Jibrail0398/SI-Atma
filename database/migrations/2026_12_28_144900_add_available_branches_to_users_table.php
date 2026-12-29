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
        Schema::table('users', function (Blueprint $table) {
            $table->json('available_branches')->nullable()->after('branch');
        });

        DB::table('users')
            ->where('role', 'instructor')
            ->whereNull('available_branches')
            ->orderBy('id')
            ->chunkById(100, static function ($instructors): void {
                foreach ($instructors as $instructor) {
                    $branches = match ($instructor->branch) {
                        'Wirasaba' => ['Wirasaba'],
                        'Margasari' => ['Margasari'],
                        'GaluhMas' => ['GaluhMas'],
                        default => ['Wirasaba', 'Margasari', 'GaluhMas'],
                    };

                    DB::table('users')
                        ->where('id', $instructor->id)
                        ->update(['available_branches' => json_encode($branches)]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('available_branches');
        });
    }
};
