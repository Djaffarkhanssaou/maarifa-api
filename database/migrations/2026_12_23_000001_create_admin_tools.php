<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Seuls les réglages différents de config/maarifa.php sont enregistrés.
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 40)->primary();
            $table->json('value');
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title', 60);
            $table->string('body', 300);
            $table->string('space', 10)->nullable(); // vide : tous les espaces
            $table->date('ends_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->nullable()->unique();
            $table->string('space', 10)->nullable();
            $table->string('theme', 50);
            $table->string('title', 80);
            $table->text('body');
            $table->json('points');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('question_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reason', 20);
            $table->boolean('resolved')->default(false);
            $table->timestamps();
            $table->index(['resolved', 'question_id']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('username'); // gardé même si le compte disparaît
            $table->string('action', 40)->index();
            $table->string('target', 200)->nullable();
            $table->json('changes')->nullable();
            $table->timestamp('created_at')->index();
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->unsignedInteger('times_answered')->default(0);
            $table->unsignedInteger('times_correct')->default(0);
        });
    }

    public function down(): void
    {
        foreach (['settings', 'announcements', 'lessons', 'question_reports', 'audit_logs'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('questions', fn (Blueprint $table) => $table->dropColumn(['times_answered', 'times_correct']));
    }
};
