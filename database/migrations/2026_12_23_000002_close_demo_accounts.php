<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * La première version créait des comptes de démonstration dont le mot de passe est public (historique du dépôt).
 * On ne touche qu'aux comptes qui l'utilisent encore.
 */
return new class extends Migration
{
    private const PUBLIC_PASSWORDS = ['Admin@maarifa2025', 'password123'];

    public function up(): void
    {
        $emails = ['admin@maarifa-quiz.com', 'madi@maarifa.com', 'ahmed@maarifa.com', 'fatima@maarifa.com'];
        foreach (User::whereIn('email', $emails)->get() as $user) {
            if (! array_filter(self::PUBLIC_PASSWORDS, fn (string $p) => Hash::check($p, $user->password))) {
                continue;
            }
            $admin = $user->role === 'admin';
            $password = $admin && env('ADMIN_PASSWORD') ? env('ADMIN_PASSWORD') : Str::password(16, symbols: false);
            // Les faux joueurs faussent le classement : suspendus, pas supprimés.
            $user->forceFill(['password' => $password, 'suspended' => ! $admin])->save();
            $user->tokens()->delete();
            if ($admin && ! env('ADMIN_PASSWORD')) {
                fwrite(STDERR, "MAARIFA : nouveau mot de passe du compte {$user->username} (affiché une seule fois) : $password\n");
            }
        }
    }

    public function down(): void {}
};
