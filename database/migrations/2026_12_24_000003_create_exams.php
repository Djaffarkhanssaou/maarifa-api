<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Examen en duel : un sujet commun à plusieurs personnes, jusqu'à une date limite.
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->string('name', 40);
            $table->json('question_ids');
            $table->foreignId('creator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ends_at');
            $table->timestamps();
        });

        // Une copie, rendue par le joueur puis notée sur 20 par un administrateur.
        Schema::create('exam_papers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->nullable()->constrained()->cascadeOnDelete(); // vide : examen final
            $table->string('status', 10)->default('draft');
            $table->json('question_ids');
            $table->json('answers')->nullable();
            $table->json('marks')->nullable();
            $table->decimal('score', 4, 1)->nullable();
            $table->text('comment')->nullable();
            $table->boolean('seen')->default(false);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();
            $table->unique(['exam_id', 'user_id']);
            $table->index(['status', 'submitted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_papers');
        Schema::dropIfExists('exams');
    }
};
