<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([QuestionSeeder::class, LessonSeeder::class]);

        if (! User::where('username', 'admin')->exists()) {
            $password = env('ADMIN_PASSWORD') ?: Str::password(16);
            $admin = new User(['name' => 'Admin Maarifa', 'username' => 'admin', 'email' => 'admin@maarifa-quiz.com', 'password' => $password]);
            $admin->forceFill(['role' => 'admin'])->save();
            if (! env('ADMIN_PASSWORD')) {
                $this->command?->warn("Compte admin créé. Mot de passe (affiché une seule fois) : $password");
            }
        }
    }
}
