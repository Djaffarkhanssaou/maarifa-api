<?php

namespace Tests;

use App\Models\User;
use Database\Seeders\QuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Sanctum\PersonalAccessToken;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(QuestionSeeder::class);
    }

    protected function player(string $username = 'madi', string $space = 'junior'): User
    {
        return User::create(['name' => $username, 'username' => $username, 'password' => 'secret123', 'space' => $space])->refresh();
    }

    protected function as(User $user): static
    {
        $user->withAccessToken((new PersonalAccessToken)->forceFill(['name' => User::ADMIN_SESSION]));
        $this->actingAs($user, 'sanctum');

        return $this;
    }
}
