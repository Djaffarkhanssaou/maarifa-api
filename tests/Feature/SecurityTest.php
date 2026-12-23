<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Tests\TestCase;

/** Sessions, mots de passe et consignes de sécurité. */
class SecurityTest extends TestCase
{
    private function login(string $password = 'secret123', array $more = [], string $login = 'madi')
    {
        $this->app['auth']->forgetGuards();

        return $this->postJson('/api/auth/login', ['login' => $login, 'password' => $password, ...$more]);
    }

    private function use(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    public function test_guessing_a_password_is_blocked(): void
    {
        $this->player();
        $this->player('ali');
        for ($i = 0; $i < 5; $i++) {
            $this->login('faux')->assertUnauthorized();
        }
        $this->login()->assertTooManyRequests()->assertJsonPath('message', "Trop d'erreurs de mot de passe. Réessaie dans 15 minutes.");
        $this->login(login: 'ali')->assertOk();
        $this->travel(16)->minutes();
        $this->login()->assertOk();
    }

    public function test_weak_passwords_are_refused(): void
    {
        foreach (['abc12', '12345678', 'aaaaaaaa', 'fatima12', 'Motdepasse1'] as $password) {
            $this->postJson('/api/auth/register', ['username' => 'fatima', 'password' => $password, 'space' => 'kids'])
                ->assertUnprocessable()->assertJsonValidationErrors('password');
            $this->travel(2)->minutes();
        }
        $this->postJson('/api/auth/register', ['username' => 'fatima', 'password' => 'baobab-bleu', 'space' => 'kids'])->assertCreated();
    }

    public function test_new_password_closes_the_other_devices(): void
    {
        $this->player();
        [$phone, $tablet] = [$this->login()->json('token'), $this->login()->json('token')];
        $this->use($phone)->postJson('/api/me/password', ['current' => 'faux', 'password' => 'baobab-bleu'])->assertUnprocessable();
        $this->use($phone)->postJson('/api/me/password', ['current' => 'secret123', 'password' => 'secret123'])->assertUnprocessable();
        $this->use($phone)->postJson('/api/me/password', ['current' => 'secret123', 'password' => 'baobab-bleu'])->assertOk();
        $this->use($phone)->getJson('/api/me')->assertOk();
        $this->use($tablet)->getJson('/api/me')->assertUnauthorized();
        $this->login()->assertUnauthorized();
        $this->login('baobab-bleu')->assertOk();
    }

    public function test_sessions_end_when_the_game_is_no_longer_used(): void
    {
        $this->player();
        $token = $this->login()->json('token');
        $this->travel(100)->days();
        $this->use($token)->getJson('/api/me')->assertOk();
        $this->travel(100)->days();
        $this->use($token)->getJson('/api/me')->assertOk(); // prolongée par la visite précédente
        $this->travel(181)->days();
        $this->use($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_a_phone_session_cannot_administer(): void
    {
        $this->player()->forceFill(['role' => 'admin'])->save();
        $this->use($this->login()->json('token'))->getJson('/api/admin/me')->assertForbidden();
        $token = $this->login(more: ['admin' => true])->json('token');
        $this->use($token)->getJson('/api/admin/me')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame(['account.login'], AuditLog::pluck('action')->all());
        $this->use($token)->postJson('/api/me/password', ['current' => 'secret123', 'password' => 'baobab-bleu'])->assertUnprocessable();
        $this->use($token)->postJson('/api/me/password', ['current' => 'secret123', 'password' => 'baobab-bleu-du-lac'])->assertOk();
        $this->travel(13)->hours();
        $this->use($token)->getJson('/api/admin/me')->assertUnauthorized();
    }

    public function test_a_player_gets_no_admin_session(): void
    {
        $this->player();
        $this->use($this->login(more: ['admin' => true])->json('token'))->getJson('/api/admin/me')->assertForbidden();
        $this->assertSame('maarifa-app', User::firstWhere('username', 'madi')->tokens()->first()->name);
    }

    public function test_pages_tell_the_browser_how_to_protect_them(): void
    {
        $page = $this->get('/supprimer-mon-compte')->assertOk()->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
        preg_match('/<script nonce="(\w+)">/', $page->getContent(), $nonce);
        $this->assertStringContainsString("'nonce-$nonce[1]'", $page->headers->get('Content-Security-Policy'));
        $this->get('/admin')->assertOk()->assertSee('MAARIFA Administration')->assertHeader('X-Frame-Options', 'DENY');
        $this->get('https://localhost/confidentialite')->assertHeader('Strict-Transport-Security');
        $this->getJson('/api/content', ['Origin' => 'https://autre-site.example'])->assertOk()->assertHeaderMissing('Access-Control-Allow-Origin');
    }
}
