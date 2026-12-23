<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change(); // un enfant peut jouer sans adresse e-mail
            $table->string('space', 10)->default('junior');
            $table->json('inventory')->nullable();
            $table->unsignedInteger('millions')->default(0);
        });

        // L'XP repartait à zéro à chaque niveau, ce qui faussait le classement : on la rend cumulative.
        DB::table('users')->update(['xp' => DB::raw('150 * level * (level - 1) + xp')]);
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('xp_max'));

        Schema::table('questions', function (Blueprint $table) {
            $table->string('code', 40)->nullable()->unique();
            $table->string('kind', 15)->default('quiz');
            $table->string('space', 10)->default('expert');
            $table->json('hints')->nullable();
            $table->index(['space', 'kind', 'is_active']);
        });

        Schema::table('game_results', function (Blueprint $table) {
            $table->string('space', 10)->default('junior');
            $table->index(['created_at', 'space']);
        });

        // Les premières questions n'ont ni espace ni code et doublonnent la nouvelle banque : gardées, mais désactivées.
        DB::table('questions')->whereNull('code')->update(['is_active' => false]);

        // La première version enregistrait l'heure de la récompense ; on ne garde que le jour, une fois par joueur.
        $rewards = [];
        if (Schema::hasTable('daily_rewards')) {
            $rewards = DB::table('daily_rewards')->orderBy('id')->get()->map(fn ($r) => [
                'user_id' => $r->user_id, 'day' => $r->day, 'claimed_on' => substr($r->claimed_at, 0, 10),
                'created_at' => $r->created_at, 'updated_at' => $r->updated_at,
            ])->all();
            Schema::drop('daily_rewards');
        }
        Schema::create('daily_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day');
            $table->date('claimed_on');
            $table->timestamps();
            $table->unique(['user_id', 'claimed_on']);
        });
        foreach (array_chunk($rewards, 200) as $chunk) {
            DB::table('daily_rewards')->insertOrIgnore($chunk);
        }

        // Défi quotidien et tournois : même série de questions pour tous.
        Schema::create('challenges', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('type', 12);
            $table->string('name', 60);
            $table->string('space', 10);
            $table->json('question_ids');
            $table->foreignId('creator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('duels', function (Blueprint $table) {
            $table->id();
            $table->string('code', 6)->unique();
            $table->string('variant', 12);
            $table->string('space', 10);
            $table->boolean('is_public')->default(false);
            $table->string('status', 10)->default('waiting');
            $table->json('question_ids');
            $table->unsignedBigInteger('started_ms')->nullable();
            $table->foreignId('winner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'is_public', 'space', 'variant']);
        });

        // Une ligne par joueur et par épreuve ; sert aux duels comme aux défis.
        Schema::create('entries', function (Blueprint $table) {
            $table->id();
            $table->morphs('playable');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('points')->default(0);
            $table->unsignedInteger('correct')->default(0);
            $table->unsignedInteger('answered')->default(0);
            $table->unsignedInteger('time_ms')->default(0);
            $table->unsignedBigInteger('last_ms')->nullable();
            $table->boolean('done')->default(false);
            $table->timestamps();
            $table->unique(['playable_type', 'playable_id', 'user_id']);
        });
    }

    public function down(): void
    {
        foreach (['entries', 'duels', 'challenges', 'daily_rewards'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('game_results', function (Blueprint $table) {
            $table->dropIndex(['created_at', 'space']);
            $table->dropColumn('space');
        });
        Schema::table('questions', function (Blueprint $table) {
            $table->dropIndex(['space', 'kind', 'is_active']);
            $table->dropUnique(['code']);
            $table->dropColumn(['code', 'kind', 'space', 'hints']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('xp_max')->default(1000);
            $table->dropColumn(['space', 'inventory', 'millions']);
        });
    }
};
