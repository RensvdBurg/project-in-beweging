<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Welke rondleidingen (driver.js) een gebruiker al heeft gezien; zie App\Support\Tours.
 * De rondleidingen zijn voor nieuwe gebruikers: wie al een account had, krijgt ze niet meer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->json('seen_tours')->nullable();
        });

        DB::table('users')->update(['seen_tours' => json_encode([
            'home', 'ranglijst', 'leren', 'challenge', 'activiteiten', 'alle-activiteiten',
            'community', 'statistieken', 'profiel', 'vrienden', 'instellingen', 'account',
        ])]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('seen_tours');
        });
    }
};
