<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\Question;
use App\Models\User;
use Database\Seeders\QuestionSeeder;
use Tests\TestCase;

class AdminTest extends TestCase
{
    private function admin(): User
    {
        $admin = $this->player('chef');
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }

    private function question(array $changes = []): array
    {
        return [...['text' => 'Q ?', 'kind' => 'quiz', 'space' => 'kids', 'options' => ['a', 'b', 'c', 'd'], 'correct_index' => 2,
            'category' => 'sciences', 'difficulty' => 'debutant'], ...$changes];
    }

    public function test_every_admin_route_refuses_players_and_guests(): void
    {
        $routes = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with($r->uri(), 'api/admin'));
        $this->assertGreaterThanOrEqual(33, $routes->count());
        $player = $this->player();
        foreach ([401, 403] as $status) {
            foreach ($routes as $route) {
                $uri = preg_replace('/\{\w+\}/', '1', $route->uri());
                $this->json($route->methods()[0], $uri)->assertStatus($status);
            }
            $this->as($player);
        }
    }

    public function test_question_rules_follow_the_kind(): void
    {
        $this->as($this->admin());
        $this->postJson('/api/admin/questions', $this->question(['options' => ['a', 'b']]))->assertUnprocessable();
        $this->postJson('/api/admin/questions', $this->question(['options' => ['a', 'a', 'b', 'c']]))->assertUnprocessable();
        $this->postJson('/api/admin/questions', $this->question(['category' => 'inconnue']))->assertUnprocessable();
        $this->postJson('/api/admin/questions', $this->question(['kind' => 'truefalse', 'options' => ['Vrai', 'Faux'], 'correct_index' => 1]))->assertCreated();
        $this->postJson('/api/admin/questions', $this->question(['kind' => 'whoami', 'hints' => []]))->assertUnprocessable();
        $this->postJson('/api/admin/questions', $this->question(['kind' => 'whoami', 'hints' => ['x', 'y', 'z']]))->assertCreated();
        $word = $this->question(['kind' => 'word', 'options' => ['Forêt'], 'correct_index' => 0, 'hints' => ['Des arbres.']]);
        $this->postJson('/api/admin/questions', $word)->assertCreated()->assertJsonPath('question.options', ['FORET']);
        $this->postJson('/api/admin/questions', [...$word, 'options' => ['deux mots']])->assertUnprocessable();
    }

    public function test_filters_and_deactivation_reach_the_app(): void
    {
        $this->as($this->admin());
        $list = $this->getJson('/api/admin/questions?space=kids&kind=word&search=étoile')->assertOk();
        $this->assertGreaterThan(0, $list->json('total'));
        $this->assertSame(['kids'], collect($list->json('questions'))->pluck('space')->unique()->values()->all());

        $q = Question::where('kind', 'quiz')->first();
        $this->putJson("/api/admin/questions/$q->id", ['is_active' => false])->assertOk();
        $bank = $this->getJson('/api/questions/bank')->json();
        $this->assertSame([$q->code], $bank['inactive']);
        $this->assertNotContains($q->code, array_column($bank['questions'], 'id'));
        $this->deleteJson("/api/admin/questions/$q->id")->assertConflict(); // livrée avec l'application
    }

    public function test_a_game_cannot_be_emptied(): void
    {
        $this->as($this->admin());
        $ids = Question::where(['space' => 'kids', 'kind' => 'quiz', 'difficulty' => 'debutant'])->pluck('id');
        Question::whereIn('id', $ids->slice(5))->update(['is_active' => false]);
        $this->putJson("/api/admin/questions/{$ids[0]}", ['is_active' => false])->assertConflict();
        $this->putJson("/api/admin/questions/{$ids[0]}", ['space' => 'expert'])->assertConflict();
        $this->assertSame([true, 'kids'], [Question::find($ids[0])->is_active, Question::find($ids[0])->space]);
        $this->putJson("/api/admin/questions/{$ids[0]}", ['text' => 'Corrigé ?'])->assertOk();
    }

    public function test_question_in_a_running_tournament_cannot_be_deleted(): void
    {
        $this->as($this->admin());
        $cup = $this->postJson('/api/admin/challenges', ['name' => 'Coupe', 'space' => 'kids', 'days' => 3])->assertCreated()->json('challenge.id');
        $used = Question::find(Challenge::find($cup)->question_ids[0]);
        $used->update(['code' => null]);
        $this->deleteJson("/api/admin/questions/$used->id")->assertConflict();
        $this->postJson("/api/admin/challenges/$cup/close")->assertOk()->assertJsonPath('challenge.open', false);
        $this->deleteJson("/api/admin/questions/$used->id")->assertOk();
    }

    public function test_reseeding_keeps_admin_changes(): void
    {
        $q = Question::first();
        $q->update(['text' => 'Texte corrigé']);
        $count = Question::count();
        $this->seed(QuestionSeeder::class);
        $this->assertSame(['Texte corrigé', $count], [$q->refresh()->text, Question::count()]);
    }

    public function test_official_tournament_is_joined_by_players(): void
    {
        $admin = $this->admin();
        $cup = $this->as($admin)->postJson('/api/admin/challenges', ['name' => 'Coupe', 'space' => 'junior', 'days' => 3])->json('challenge');
        $this->patchJson("/api/admin/challenges/{$cup['id']}", ['name' => 'Grande Coupe'])->assertOk();
        $this->as($this->player())->postJson('/api/tournaments/join', ['code' => $cup['code']])->assertOk()->assertJsonPath('challenge.name', 'Grande Coupe');
        $this->as($admin)->getJson('/api/admin/challenges')->assertJsonPath('challenges.0.players', 1)->assertJsonPath('challenges.0.creator', 'chef');
        $this->getJson("/api/admin/challenges/{$cup['id']}")->assertOk()->assertJsonPath('entries.0.username', 'madi');
    }

    public function test_player_management(): void
    {
        $admin = $this->admin();
        $kid = $this->player('fatima', 'kids');
        $this->as($admin)->getJson('/api/admin/users?search=fat&space=kids')->assertJsonPath('total', 1)->assertJsonMissingPath('users.0.password');
        $password = $this->postJson("/api/admin/users/$kid->id/password")->assertOk()->json('password');
        $this->postJson('/api/auth/login', ['login' => 'fatima', 'password' => 'secret123'])->assertUnauthorized();
        $this->postJson('/api/auth/login', ['login' => 'fatima', 'password' => $password])->assertOk();
        $this->assertSame(1, $kid->tokens()->count());
        $this->postJson("/api/admin/users/$kid->id/suspend")->assertOk()->assertJsonPath('user.suspended', true);
        $this->assertSame(0, $kid->tokens()->count());
        $this->putJson("/api/admin/users/$kid->id/role", ['role' => 'admin'])->assertOk()->assertJsonPath('user.role', 'admin');
        foreach (['suspend', 'password'] as $action) {
            $this->postJson("/api/admin/users/$admin->id/$action")->assertConflict();
        }
        $this->putJson("/api/admin/users/$admin->id/role", ['role' => 'user'])->assertConflict();
    }

    public function test_dashboard_numbers(): void
    {
        $old = $this->player('ancien', 'kids');
        $this->as($old)->postJson('/api/results', ['game' => 'math', 'space' => 'kids', 'score' => 10, 'total' => 10])->assertOk();
        $this->travel(10)->days();
        $madi = $this->player();
        $this->as($madi)->postJson('/api/results', ['game' => 'math', 'space' => 'junior', 'score' => 4, 'total' => 10])->assertOk();
        $this->travel(1)->days();
        $this->postJson('/api/results', ['game' => 'music', 'space' => 'junior', 'score' => 6, 'total' => 10])->assertOk();
        $this->postJson('/api/duels', ['space' => 'junior', 'variant' => 'classic'])->assertCreated();

        $stats = $this->as($this->admin())->getJson('/api/admin/stats?days=7')->assertOk()
            ->assertJsonPath('now', ['games' => 2, 'players' => 1, 'success' => 50, 'signups' => 2, 'returning' => 1])
            ->assertJsonPath('before.games', 1)->assertJsonPath('before.success', 100)->assertJsonPath('players_total', 3)
            ->assertJsonPath('top_players.0.username', 'madi')->assertJsonPath('recent.0.mode', 'music')->json();
        $this->assertCount(7, $stats['activity']);
        $this->assertSame(['games' => 1, 'players' => 1, 'signups' => 1], array_diff_key(end($stats['activity']), ['day' => 0]));
        $this->getJson('/api/admin/stats?days=30&space=kids')->assertJsonPath('now.games', 1)->assertJsonPath('players_total', 1);
        $this->getJson('/api/admin/duels')->assertOk()->assertJsonPath('duels.0.players.0.username', 'madi');
    }
}
