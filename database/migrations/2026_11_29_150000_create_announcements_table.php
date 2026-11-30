<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mededelingen van beheerders, getoond bovenaan Home (bijv. "Deze week: trap-challenge week!").
     * Zichtbaar zolang is_active aan staat en ends_at (optioneel) nog niet voorbij is.
     */
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title', 80)->nullable();
            $table->string('message', 300);
            $table->boolean('is_active')->default(true);
            $table->timestamp('ends_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['is_active', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
