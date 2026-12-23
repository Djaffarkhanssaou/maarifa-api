<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AccountTest extends TestCase
{
    public function test_child_can_register_without_email_then_log_in(): void
    {
        $this->postJson('/api/auth/register', ['username' => 'fatima', 'password' => 'secret123', 'space' => 'kids'])
            ->assertCreated()->assertJsonPath('user.space', 'kids')->assertJsonPath('user.level', 1)->assertJsonStructure(['token']);
        $token = $this->postJson('/api/auth/login', ['login' => 'fatima', 'password' => 'secret123'])->assertOk()->json('token');
        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('user.username', 'fatima');
    }

    public function test_bad_credentials_suspension_and_guests_are_refused(): void
    {
        $user = $this->player();
        $this->postJson('/api/auth/login', ['login' => 'madi', 'password' => 'nope'])->assertUnauthorized();
        $user->forceFill(['suspended' => true])->save();
        $this->postJson('/api/auth/login', ['login' => 'madi', 'password' => 'secret123'])->assertForbidden();
        $this->get('/api/me')->assertUnauthorized()->assertJsonStructure(['message']);
    }

    public function test_result_updates_progress_and_streak(): void
    {
        $user = $this->player();
        $this->as($user)->postJson('/api/results', ['game' => 'millionaire', 'space' => 'junior', 'score' => 15, 'total' => 15, 'serie' => 15])
            ->assertOk()->assertJsonPath('xp_gained', 170)->assertJsonPath('user.xp', 170)
            ->assertJsonPath('user.streak', 1)->assertJsonPath('user.badges', ['first_steps', 'millionaire']);
        $this->travel(1)->days();
        $this->as($user->fresh())->postJson('/api/results', ['game' => 'math', 'space' => 'junior', 'score' => 4, 'total' => 10])
            ->assertJsonPath('user.streak', 2);
        $this->getJson('/api/me/history')->assertJsonCount(2, 'history')->assertJsonPath('history.0.game', 'math');
    }

    public function test_impossible_or_ranked_results_are_rejected(): void
    {
        $this->as($this->player());
        $this->postJson('/api/results', ['game' => 'math', 'space' => 'junior', 'score' => 11, 'total' => 10])->assertUnprocessable();
        $this->postJson('/api/results', ['game' => 'duel', 'space' => 'junior', 'score' => 5, 'total' => 10])->assertUnprocessable();
    }

    public function test_reward_can_only_be_claimed_once_a_day(): void
    {
        $user = $this->player();
        $this->as($user)->postJson('/api/me/reward')->assertOk()->assertJsonPath('day', 1)->assertJsonPath('coins', 10);
        $this->postJson('/api/me/reward')->assertConflict();
        $this->travel(1)->days();
        $this->postJson('/api/me/reward')->assertOk()->assertJsonPath('day', 2);
        $this->travel(3)->days();
        $this->postJson('/api/me/reward')->assertOk()->assertJsonPath('day', 1);
    }

    public function test_avatar_shop(): void
    {
        $user = $this->player();
        $this->as($user)->patchJson('/api/me', ['avatar' => 'flower'])->assertUnprocessable();
        $this->postJson('/api/me/avatars', ['avatar' => 'medal'])->assertUnprocessable();
        $this->postJson('/api/me/avatars', ['avatar' => 'flower'])->assertOk()->assertJsonPath('user.coins', 0)->assertJsonPath('user.avatar', 'flower');
        $this->postJson('/api/me/avatars', ['avatar' => 'flower'])->assertConflict();
    }

    public function test_profile_update_cannot_grant_admin_or_coins(): void
    {
        $user = $this->player();
        $this->as($user)->patchJson('/api/me', ['role' => 'admin', 'coins' => 9999, 'space' => 'kids'])->assertOk();
        $user->refresh();
        $this->assertSame(['user', 100, 'junior'], [$user->role, $user->coins, $user->space]);
        $this->getJson('/api/admin/stats')->assertForbidden();
    }

    public function test_account_deletion_requires_password(): void
    {
        $user = $this->player();
        $this->as($user)->deleteJson('/api/me', ['password' => 'x'])->assertUnprocessable();
        $this->deleteJson('/api/me', ['password' => 'secret123'])->assertOk();
        $this->assertNull(User::find($user->id));
    }

    public function test_leaderboard_general_and_weekly(): void
    {
        [$a, $b] = [$this->player('a_1'), $this->player('b_1')];
        $this->as($a)->postJson('/api/results', ['game' => 'math', 'space' => 'junior', 'score' => 9, 'total' => 10]);
        $this->travel(8)->days();
        $this->as($b)->postJson('/api/results', ['game' => 'math', 'space' => 'junior', 'score' => 3, 'total' => 10]);
        $this->getJson('/api/leaderboard')->assertJsonPath('leaderboard.0.username', 'a_1')->assertJsonPath('leaderboard.1.me', true);
        $this->getJson('/api/leaderboard?period=week&space=junior')->assertJsonCount(1, 'leaderboard')->assertJsonPath('leaderboard.0.username', 'b_1');
    }

    public function test_admin_manages_questions(): void
    {
        $admin = $this->player();
        $admin->forceFill(['role' => 'admin'])->save();
        $data = ['text' => 'Q ?', 'space' => 'kids', 'options' => ['a', 'b', 'c', 'd'], 'correct_index' => 2, 'category' => 'sciences', 'difficulty' => 'debutant'];
        $id = $this->as($admin)->postJson('/api/admin/questions', $data)->assertCreated()->json('question.id');
        $this->putJson("/api/admin/questions/$id", ['correct_index' => 7])->assertUnprocessable();
        $this->putJson("/api/admin/questions/$id", ['text' => 'R ?'])->assertOk()->assertJsonPath('question.text', 'R ?');
        $bank = collect($this->getJson('/api/questions/bank')->assertOk()->json('questions'));
        $this->assertSame('c', $bank->firstWhere('id', "api-$id")['options'][0]);
        $this->deleteJson("/api/admin/questions/$id")->assertOk();
    }

    public function test_account_cannot_reach_another_space(): void
    {
        $expert = $this->player('ex_1', 'expert');
        $duel = $this->as($expert)->postJson('/api/duels', ['space' => 'expert', 'variant' => 'classic'])->assertCreated()->json('duel.code');
        $cup = $this->postJson('/api/tournaments', ['name' => 'Coupe', 'space' => 'expert', 'days' => 1])->assertCreated()->json('challenge.code');
        $daily = $this->getJson('/api/daily?space=expert')->assertOk()->json('challenge.code');

        $kid = $this->player('kid_1', 'kids');
        $this->as($kid)->getJson('/api/daily?space=expert')->assertForbidden()->assertJsonPath('message', "Ton compte est réservé à l'espace Kids.");
        $this->postJson('/api/results', ['game' => 'math', 'space' => 'expert', 'score' => 5, 'total' => 10])->assertForbidden();
        $this->postJson('/api/duels', ['space' => 'junior', 'variant' => 'classic'])->assertForbidden();
        $this->postJson('/api/duels/find', ['space' => 'expert', 'variant' => 'classic'])->assertForbidden();
        $this->postJson('/api/duels/join', ['code' => $duel])->assertForbidden();
        $this->postJson('/api/tournaments', ['name' => 'Coupe', 'space' => 'expert', 'days' => 1])->assertForbidden();
        $this->postJson('/api/tournaments/join', ['code' => $cup])->assertForbidden();
        $this->getJson("/api/challenges/$daily")->assertForbidden();
        $this->postJson("/api/challenges/$daily/start")->assertForbidden();
        $this->getJson('/api/leaderboard?space=expert')->assertForbidden();
        $this->getJson('/api/daily?space=kids')->assertOk();

        $this->patchJson('/api/me', ['space' => 'expert'])->assertOk();
        $this->assertSame('kids', $kid->refresh()->space);
    }

    public function test_error_messages_are_written_in_french(): void
    {
        $account = ['username' => 'Zainab', 'password' => 'secret12', 'space' => 'kids'];
        $this->postJson('/api/auth/register', $account)->assertSuccessful();
        $this->postJson('/api/auth/register', $account)->assertStatus(422)
            ->assertJsonPath('message', 'Ce pseudo est déjà pris. Choisis-en un autre.');

        // Chaque règle utilisée dans l'API a sa traduction.
        $code = implode('', array_map('file_get_contents', [...glob(app_path('Http/Controllers/Api/*.php')), ...glob(app_path('Services/*.php'))]));
        foreach (['array', 'boolean', 'date', 'date_format', 'distinct', 'email', 'extensions', 'file', 'in', 'integer', 'list', 'lte', 'max', 'min', 'numeric', 'regex', 'required', 'size', 'string', 'unique', 'gt', 'gte', 'same', 'different', 'confirmed', 'exists', 'digits', 'between', 'url'] as $rule) {
            if (preg_match("/['|]{$rule}['|:]/", $code)) {
                $this->assertTrue(trans()->has("validation.$rule"), "Traduction manquante : $rule");
            }
        }
    }
}
