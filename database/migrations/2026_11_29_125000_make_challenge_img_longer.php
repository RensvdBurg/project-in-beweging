<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Afbeeldingen van challenges kunnen een (lange) URL zijn, bijvoorbeeld van Wikimedia Commons.
     * Het admin-dashboard staat al 2048 tekens toe; de kolom was maar 255.
     */
    public function up(): void
    {
        Schema::table('challenges', function (Blueprint $table) {
            $table->string('img', 2048)->change();
        });
    }

    public function down(): void
    {
        Schema::table('challenges', function (Blueprint $table) {
            $table->string('img', 255)->change();
        });
    }
};
