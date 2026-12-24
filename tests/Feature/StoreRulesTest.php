<?php

namespace Tests\Feature;

use App\Models\PlayerReport;
use App\Models\Question;
use App\Models\User;
use Database\Seeders\QuestionSeeder;
use Tests\TestCase;

/** Ce que Google Play exige : confidentialité, suppression, protection des enfants, signalement. */
class StoreRulesTest extends TestCase
{
    public function test_public_pages_show_the_policy_and_the_contact(): void
    {
        $this->get('/confidentialite')->assertOk()->assertSee('Politique de confidentialité')->assertSee('fiche de MAARIFA dans Google Play');
        $this->as($this->admin())->putJson('/api/admin/settings', ['contact_email' => 'aide@exemple.org'])->assertOk();
        $this->get('/confidentialite')->assertSee('mailto:aide@exemple.org', false);
        $this->get('/supprimer-mon-compte')->assertOk()->assertSee('aide@exemple.org')->assertSee('Mot de passe');
        $this->getJson('/api/content')->assertJsonPath('settings.contact_email', 'aide@exemple.org');
        $this->putJson('/api/admin/settings', ['contact_email' => 'pas une adresse'])->assertUnprocessable();
        $this->putJson('/api/admin/settings', ['contact_email' => ''])->assertOk()->assertJsonPath('settings.contact_email', '');
    }

    public function test_account_is_erased_from_the_web_page(): void
    {
        $user = $this->player();
        PlayerReport::create(['reporter_id' => $this->player('ali')->id, 'player_id' => $user->id, 'reason' => 'cheating']);
        $user->forceFill(['suspended' => true])->save();
        $this->postJson('/api/account/delete', ['login' => 'madi', 'password' => 'faux'])->assertUnauthorized();
        $this->postJson('/api/account/delete', ['login' => 'madi', 'password' => 'secret123'])->assertOk();
        $this->assertNull($user->fresh());
        $this->assertSame(0, PlayerReport::count());
    }

    public function test_the_only_administrator_cannot_vanish(): void
    {
        User::where('role', 'admin')->delete();
        $this->admin();
        $this->postJson('/api/account/delete', ['login' => 'chef', 'password' => 'secret123'])->assertConflict();
    }

    public function test_no_email_is_kept_for_the_young(): void
    {
        foreach (['kids' => null, 'junior' => null, 'expert' => 'expert@exemple.org'] as $space => $kept) {
            $this->postJson('/api/auth/register', ['username' => "moi_$space", 'password' => 'secret123', 'space' => $space, 'email' => "$space@exemple.org"])->assertCreated();
            $this->assertSame($kept, User::firstWhere('username', "moi_$space")->email);
        }
    }

    public function test_a_parent_can_turn_off_online_play(): void
    {
        [$child, $other] = [$this->player(), $this->player('ali')];
        $result = ['game' => 'math', 'space' => 'junior', 'score' => 5, 'total' => 10];
        $this->as($child)->postJson('/api/results', $result)->assertOk()->assertJsonPath('user.online_play', true);
        $this->patchJson('/api/me', ['online_play' => false])->assertOk()->assertJsonPath('user.online_play', false);
        $this->getJson('/api/leaderboard')->assertForbidden();
        $this->getJson('/api/tournaments')->assertForbidden();
        $this->postJson('/api/duels/find', ['space' => 'junior', 'variant' => 'classic'])->assertForbidden();
        $this->getJson('/api/daily?space=junior')->assertOk();
        $this->postJson('/api/results', $result)->assertOk();

        $this->as($other)->postJson('/api/results', $result)->assertOk();
        foreach (['', '?period=week', '?space=junior'] as $query) {
            $this->assertNotContains('madi', $this->getJson("/api/leaderboard$query")->assertOk()->json('leaderboard.*.username'));
        }
    }

    public function test_daily_ranking_respects_the_parent_choice(): void
    {
        [$child, $other] = [$this->player(), $this->player('ali')];
        foreach ([$child, $other] as $user) {
            $code = $this->as($user)->getJson('/api/daily?space=junior')->json('challenge.code');
            foreach ($this->postJson("/api/challenges/$code/start")->json('questions') as $q) {
                $this->postJson("/api/challenges/$code/answer", ['question_id' => $q['id'], 'answer' => null])->assertOk();
            }
        }
        $names = fn (User $u) => $this->as($u->fresh())->getJson('/api/daily?space=junior')->json('leaderboard.*.username');
        $this->assertCount(2, $names($other));
        $child->update(['online_play' => false]);
        $this->assertSame(['madi'], $names($child));
        $this->assertSame(['ali'], $names($other));
    }

    public function test_reported_player_is_hidden_and_reviewed(): void
    {
        [$me, $rival] = [$this->player(), $this->player('ali')];
        $duel = $this->as($rival)->postJson('/api/duels/find', ['space' => 'junior', 'variant' => 'classic'])->json('duel.code');
        $this->as($me)->postJson('/api/players/report', ['username' => 'ali', 'reason' => 'bad_name'])->assertCreated();
        $this->postJson('/api/players/report', ['username' => 'ali', 'reason' => 'cheating'])->assertCreated();
        $this->postJson('/api/players/report', ['username' => 'madi', 'reason' => 'cheating'])->assertUnprocessable();
        $this->postJson('/api/players/report', ['username' => 'personne', 'reason' => 'cheating'])->assertNotFound();
        $this->assertSame(1, PlayerReport::count());
        $this->assertNotContains('ali', $this->getJson('/api/leaderboard')->json('leaderboard.*.username'));
        $this->assertNotSame($duel, $this->postJson('/api/duels/find', ['space' => 'junior', 'variant' => 'classic'])->json('duel.code'));

        $this->as($this->admin())->getJson('/api/admin/users?status=reported')->assertJsonPath('total', 1)->assertJsonPath('users.0.username', 'ali');
        $this->getJson('/api/admin/stats')->assertJsonPath('todo.reported_players', 1);
        $this->getJson("/api/admin/users/$rival->id")->assertJsonPath('user.reports.cheating', 1);
        $this->postJson("/api/admin/users/$rival->id/reports/resolve")->assertJsonPath('resolved', 1);
        $this->getJson('/api/admin/users?status=reported')->assertJsonPath('total', 0);
    }

    public function test_tournament_shows_who_to_report(): void
    {
        [$me, $rival] = [$this->player(), $this->player('ali')];
        $code = $this->as($rival)->postJson('/api/tournaments', ['name' => 'Coupe', 'space' => 'junior', 'days' => 1])->assertCreated()
            ->assertJsonPath('challenge.creator', null)->json('challenge.code');
        $this->as($me)->postJson('/api/tournaments/join', ['code' => $code])->assertJsonPath('challenge.creator', 'ali');
    }

    private function admin(): User
    {
        return tap($this->player('chef'), fn (User $u) => $u->forceFill(['role' => 'admin'])->save());
    }

    /** La note « tout public » dépend de l'absence de violence, même citée, dans les questions livrées. */
    public function test_shipped_questions_stay_family_friendly(): void
    {
        $bank = file_get_contents(database_path('data/questions.json'));
        $this->assertDoesNotMatchRegularExpression('/\b(guerres?|batailles?|gladiateurs?|esclav\w+|exécution|armées?)\b/iu', $bank);
    }

    public function test_old_questions_are_replaced_but_admin_changes_are_kept(): void
    {
        $this->seed(QuestionSeeder::class);
        $expected = Question::firstWhere('code', 'junior-quiz-026')->only(['text', 'options', 'explanation', 'correct_index']);
        $old = ['text' => 'En quelle année a commencé la Première Guerre mondiale ?', 'options' => ['1905', '1914', '1918', '1939'], 'correct_index' => 1];
        Question::where('code', 'junior-quiz-026')->first()->forceFill([...$old, 'explanation' => "Elle s'est terminée en 1918.", 'times_answered' => 9])->save();
        Question::where('code', 'junior-quiz-059')->first()->update(['text' => 'Ma question ?']);

        (require database_path('migrations/2026_12_24_000002_make_questions_family_friendly.php'))->up();

        $question = Question::firstWhere('code', 'junior-quiz-026');
        $this->assertSame($expected, $question->only(array_keys($expected)));
        $this->assertSame(0, (int) $question->times_answered);
        $this->assertSame('Ma question ?', Question::firstWhere('code', 'junior-quiz-059')->text);
    }
}
