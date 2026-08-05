<?php
namespace Database\Seeders;
use App\Models\User;
use App\Models\Tournament;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
                User::firstOrCreate(
                ['email' => 'admin@maarifa-quiz.com'],
                [
                    'name' => 'Admin Maarifa',
                    'username' => 'admin',
                    'password' => Hash::make('Admin@maarifa2025'),
                    'role' => 'admin',
                    'level' => 20,
                    'xp' => 5000,
                    'xp_max' => 6000,
                    'coins' => 9999
                ]
            );

        foreach ([['Madi Assani','madi','madi@maarifa.com',14,3250,48,32,289,210],
                  ['Ahmed Soilihi','ahmed','ahmed@maarifa.com',12,2450,35,20,180,130],
                  ['Fatima Ali','fatima','fatima@maarifa.com',10,2150,22,15,120,90]] as [$n,$u,$e,$lv,$xp,$v,$dw,$qa,$ca]) {
            User::firstOrCreate(
                ['email' => $e],
                [
                    'name' => $n,
                    'username' => $u,
                    'password' => Hash::make('password123'),
                    'level' => $lv,
                    'xp' => $xp,
                    'coins' => 500,
                    'victories' => $v,
                    'duels_won' => $dw,
                    'duels_played' => $dw + rand(5, 20),
                    'questions_answered' => $qa,
                    'correct_answers' => $ca
                ]
            );
        }

        Tournament::create(['name'=>'Tournoi Hebdomadaire','type'=>'weekly','description'=>'Participe et gagne des prix !','ends_at'=>now()->addDays(7),'is_active'=>true]);
        Tournament::create(['name'=>'Tournoi Mensuel','type'=>'monthly','description'=>'Gros lots à gagner !','ends_at'=>now()->addDays(30),'is_active'=>true]);
        Tournament::create(['name'=>'Tournoi National','type'=>'national','description'=>'Réservé aux meilleurs !','ends_at'=>now()->addDays(60),'is_active'=>true]);

        $this->call(QuestionSeeder::class);
    }
}
