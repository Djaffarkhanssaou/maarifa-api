<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Un parent peut couper le jeu avec les autres : duels, tournois et classements.
        Schema::table('users', fn (Blueprint $table) => $table->boolean('online_play')->default(true));

        // Un joueur signalé est aussi masqué pour la personne qui le signale.
        Schema::create('player_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('player_id')->constrained('users')->cascadeOnDelete();
            $table->string('reason', 20);
            $table->boolean('resolved')->default(false);
            $table->timestamps();
            $table->unique(['reporter_id', 'player_id']);
            $table->index(['resolved', 'player_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('player_reports');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('online_play'));
    }
};
