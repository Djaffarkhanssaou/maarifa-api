<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('daily_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('day'); // 1 à 7 (cycle hebdomadaire)
            $table->timestamp('claimed_at');
            $table->timestamps();
            $table->index(['user_id', 'claimed_at']);
        });
    }

    public function down(): void { Schema::dropIfExists('daily_rewards'); }
};
