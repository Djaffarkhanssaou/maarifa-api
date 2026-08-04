<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();      // slug stable utilisé par Question.category (ex: 'art')
            $table->string('name');                // nom affiché (ex: 'Art comorien')
            $table->string('icon')->default('book'); // clé d'icône résolue côté Flutter
            $table->string('color')->nullable();   // couleur hex optionnelle (ex: '#0D47A1')
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Migre les catégories historiques codées en dur vers de vraies lignes,
        // pour que les questions existantes restent cohérentes.
        $defaults = [
            ['key' => 'histoire',     'name' => 'Histoire des Comores',  'icon' => 'book',        'sort_order' => 1],
            ['key' => 'geographie',   'name' => 'Géographie',            'icon' => 'map',         'sort_order' => 2],
            ['key' => 'culture',      'name' => 'Culture comorienne',    'icon' => 'culture',     'sort_order' => 3],
            ['key' => 'institutions', 'name' => 'Institutions',          'icon' => 'institution', 'sort_order' => 4],
            ['key' => 'economie',     'name' => 'Économie & Société',    'icon' => 'economy',     'sort_order' => 5],
            ['key' => 'personnages',  'name' => 'Personnages célèbres',  'icon' => 'person',      'sort_order' => 6],
            ['key' => 'art',          'name' => 'Art comorien',          'icon' => 'art',         'sort_order' => 7],
            ['key' => 'langue',       'name' => 'Mots comoriens',        'icon' => 'language',    'sort_order' => 8],
        ];
        foreach ($defaults as $d) {
            \DB::table('categories')->insert(array_merge($d, [
                'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]));
        }
    }

    public function down(): void { Schema::dropIfExists('categories'); }
};
