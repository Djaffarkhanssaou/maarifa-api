<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('user'); // user | admin
            $table->string('avatar_url')->nullable();
            $table->string('frame')->nullable();
            $table->string('title')->nullable();
            $table->string('country', 5)->default('KM');
            $table->unsignedInteger('level')->default(1);
            $table->unsignedInteger('xp')->default(0);
            $table->unsignedInteger('xp_max')->default(1000);
            $table->unsignedInteger('coins')->default(100);
            $table->unsignedInteger('victories')->default(0);
            $table->unsignedInteger('duels_played')->default(0);
            $table->unsignedInteger('duels_won')->default(0);
            $table->unsignedInteger('max_serie')->default(0);
            $table->unsignedInteger('current_serie')->default(0);
            $table->unsignedInteger('questions_answered')->default(0);
            $table->unsignedInteger('correct_answers')->default(0);
            $table->unsignedInteger('current_streak')->default(0);
            $table->unsignedInteger('max_streak')->default(0);
            $table->date('last_streak_date')->nullable();
            $table->json('badges')->nullable();
            $table->boolean('suspended')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
