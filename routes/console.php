<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Affiche une citation inspirante');

Artisan::command('admin:password {username=admin}', function (string $username) {
    $user = User::where(['username' => $username, 'role' => 'admin'])->first();
    if (! $user) {
        $this->error("Aucun administrateur ne s'appelle « $username ». Lance d'abord : php artisan db:seed");

        return 1;
    }
    $password = Str::password(12, symbols: false);
    $user->update(['password' => $password]);
    $user->tokens()->delete();
    $this->info("Pseudo : $username");
    $this->info("Nouveau mot de passe : $password");
})->purpose('Donne un nouveau mot de passe à un administrateur');

/*
 * Copie la base locale (SQLite) vers la base en ligne (PostgreSQL). Les sessions et le cache restent ici.
 * L'adresse vient de NEON_URL, pour ne jamais l'écrire dans une commande.
 */
Artisan::command('db:publish {--force : Remplace le contenu de la base en ligne}', function () {
    if (! env('NEON_URL')) {
        $this->error("Ajoute d'abord NEON_URL=postgresql://... dans le fichier .env");

        return 1;
    }
    config(['database.connections.online' => ['url' => env('NEON_URL')] + config('database.connections.pgsql')]);
    $from = DB::connection('sqlite');
    $to = DB::connection('online');
    $this->call('migrate', ['--database' => 'online', '--force' => true]);

    // Les parents avant les enfants, à cause des clés étrangères.
    $tables = ['users', 'questions', 'lessons', 'announcements', 'settings', 'challenges', 'duels', 'entries', 'game_results', 'daily_rewards', 'question_reports', 'audit_logs'];
    if ($to->table('users')->exists() && ! $this->option('force')) {
        $this->error('La base en ligne contient déjà des comptes. Rien n\'a été copié. Pour tout remplacer : php artisan db:publish --force');

        return 1;
    }

    $to->transaction(function () use ($from, $to, $tables) {
        $to->statement('truncate '.implode(', ', $tables).', personal_access_tokens restart identity cascade');
        foreach ($tables as $table) {
            $booleans = collect(Schema::connection('online')->getColumns($table))->where('type_name', 'bool')->pluck('name')->all();
            $rows = $from->table($table)->get()->map(fn ($row) => collect((array) $row)
                ->map(fn ($value, $name) => $value !== null && in_array($name, $booleans, true) ? ($value ? 'true' : 'false') : $value)->all());
            $rows->chunk(200)->each(fn ($chunk) => $to->table($table)->insert($chunk->values()->all()));
            if ($rows->isNotEmpty() && array_key_exists('id', $rows->first())) {
                $to->statement("select setval(pg_get_serial_sequence('$table', 'id'), (select max(id) from $table))");
            }
            $this->line("$table : {$rows->count()}");
        }
    });
    $this->info('La base en ligne est à jour.');
})->purpose('Copie la base locale vers Neon');
