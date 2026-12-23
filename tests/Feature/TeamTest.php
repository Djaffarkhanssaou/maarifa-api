<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Tests\TestCase;

/** L'administrateur ajoute des rédacteurs et des modérateurs, et voit qui est connecté. */
class TeamTest extends TestCase
{
    public function test_an_administrator_adds_and_follows_the_team(): void
    {
        $admin = tap($this->player('chef'), fn (User $u) => $u->forceFill(['role' => 'admin'])->save());
        $this->player('joueur');
        $new = $this->as($admin)->postJson('/api/admin/team', ['username' => 'moderateur_ali', 'role' => 'moderator'])
            ->assertCreated()->assertJsonPath('role', 'moderator')->json();
        $this->assertGreaterThanOrEqual(12, strlen($new['password']));
        $this->assertStringNotContainsString($new['password'], AuditLog::firstWhere('action', 'user.create')->toJson());
        $row = fn () => collect($this->as($admin)->getJson('/api/admin/team')->assertOk()->json('team'))->keyBy('username');
        $this->assertEqualsCanonicalizing(['moderateur_ali', 'chef'], $row()->keys()->diff(['admin'])->all());
        $this->assertSame([false, null], [$row()['moderateur_ali']['connected'], $row()['moderateur_ali']['last_login']]);

        $this->app['auth']->forgetGuards();
        $token = $this->postJson('/api/auth/login', ['login' => 'moderateur_ali', 'password' => $new['password'], 'admin' => true])->assertOk()->json('token');
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/admin/users')->assertOk();
        $this->getJson('/api/admin/questions')->assertForbidden();
        $this->getJson('/api/admin/team')->assertForbidden();
        $this->postJson('/api/admin/team', ['username' => 'autre', 'role' => 'admin'])->assertForbidden();
        $this->withoutToken();
        $this->assertTrue($row()['moderateur_ali']['connected']);
        $this->assertNotNull($row()['moderateur_ali']['last_login']);
        $this->travel(20)->minutes();
        $this->assertFalse($row()['moderateur_ali']['connected']);
    }

    public function test_a_wrong_account_is_refused(): void
    {
        $admin = tap($this->player('chef'), fn (User $u) => $u->forceFill(['role' => 'admin'])->save());
        $this->as($admin)->postJson('/api/admin/team', ['username' => 'chef', 'role' => 'editor'])->assertUnprocessable();
        $this->postJson('/api/admin/team', ['username' => 'nouveau', 'role' => 'user'])->assertUnprocessable();
        $this->postJson('/api/admin/team', ['username' => 'nouveau', 'role' => 'editor', 'email' => 'pas une adresse'])->assertUnprocessable();
    }

    public function test_the_administrator_chooses_the_passwords(): void
    {
        $admin = tap($this->player('chef'), fn (User $u) => $u->forceFill(['role' => 'admin'])->save());
        $kid = $this->player('fatima', 'kids');
        $member = ['username' => 'zara', 'role' => 'editor'];
        $this->as($admin)->postJson('/api/admin/team', $member + ['password' => 'trop-court'])->assertUnprocessable();
        $this->postJson('/api/admin/team', $member + ['password' => 'baobab-bleu-du-lac'])->assertCreated()->assertJsonPath('password', 'baobab-bleu-du-lac');
        $this->postJson("/api/admin/users/$kid->id/password", ['password' => '12345678'])->assertUnprocessable();
        $this->postJson("/api/admin/users/$kid->id/password", ['password' => 'baobab-bleu'])->assertOk();
        $this->postJson('/api/auth/login', ['login' => 'zara', 'password' => 'baobab-bleu-du-lac', 'admin' => true])->assertOk();
        $this->postJson('/api/auth/login', ['login' => 'fatima', 'password' => 'baobab-bleu'])->assertOk();
    }

    public function test_a_player_account_is_corrected_or_deleted(): void
    {
        $admin = tap($this->player('chef'), fn (User $u) => $u->forceFill(['role' => 'admin'])->save());
        $moderator = tap($this->player('ali'), fn (User $u) => $u->forceFill(['role' => 'moderator'])->save());
        $user = $this->player('madi', 'expert');
        $this->as($moderator)->patchJson("/api/admin/users/$user->id", ['email' => 'madi@exemple.org'])->assertOk()->assertJsonPath('user.email', 'madi@exemple.org');
        $this->patchJson("/api/admin/users/$user->id", ['space' => 'kids', 'online_play' => false])->assertOk()
            ->assertJsonPath('user.space', 'kids')->assertJsonPath('user.email', null)->assertJsonPath('user.online_play', false);
        $this->assertStringNotContainsString('exemple.org', AuditLog::where('action', 'user.update')->get()->toJson());
        $this->patchJson("/api/admin/users/$admin->id", ['username' => 'pirate'])->assertForbidden();
        $this->deleteJson("/api/admin/users/$user->id")->assertForbidden();
        $this->as($admin)->deleteJson("/api/admin/users/$user->id")->assertOk();
        $this->assertNull($user->fresh());
        $this->assertSame('madi', AuditLog::firstWhere('action', 'user.delete')->target);
        $this->deleteJson("/api/admin/users/$admin->id")->assertConflict();
    }
}
