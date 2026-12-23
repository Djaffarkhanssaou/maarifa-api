<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\User;
use Tests\TestCase;

class CompetitionTest extends TestCase
{
    private function right(array $question): string
    {
        return Question::find($question['id'])->correctAnswer();
    }

    private function playAll(User $user, string $base, array $questions, int $goodAnswers): array
    {
        $last = [];
        foreach ($questions as $i => $q) {
            $last = $this->as($user)->postJson("$base/answer", ['question_id' => $q['id'], 'answer' => $i < $goodAnswers ? $this->right($q) : 'faux'])
                ->assertOk()->json();
        }

        return $last;
    }

    public function test_daily_is_identical_for_everyone_and_played_once(): void
    {
        [$a, $b] = [$this->player('a_1', 'kids'), $this->player('b_1', 'kids')];
        $code = $this->as($a)->getJson('/api/daily?space=kids')->assertOk()->json('challenge.code');
        $qa = $this->postJson("/api/challenges/$code/start")->assertOk()->json('questions');
        $this->assertCount(10, $qa);
        $this->assertArrayNotHasKey('correct_index', $qa[0]);
        $end = $this->playAll($a, "/api/challenges/$code", $qa, 7);
        $this->assertTrue($end['done']);
        $this->assertSame(70, $end['xp_gained']);
        $this->postJson("/api/challenges/$code/start")->assertConflict();

        $this->as($b)->getJson('/api/daily?space=kids')->assertJsonPath('entry', null);
        $qb = $this->postJson("/api/challenges/$code/start")->json('questions');
        $this->assertSame(array_column($qa, 'id'), array_column($qb, 'id'));
        $this->playAll($b, "/api/challenges/$code", $qb, 9);
        $this->getJson("/api/challenges/$code")->assertJsonPath('leaderboard.0.username', 'b_1')->assertJsonPath('leaderboard.1.points', 7);

        $this->travel(1)->days();
        $this->assertNotSame($code, $this->getJson('/api/daily?space=kids')->json('challenge.code'));
    }

    public function test_tournament_requires_joining(): void
    {
        [$a, $b] = [$this->player('a_1'), $this->player('b_1')];
        $code = $this->as($a)->postJson('/api/tournaments', ['name' => 'Coupe', 'space' => 'junior', 'days' => 2])->assertCreated()->json('challenge.code');
        $this->as($b)->getJson("/api/challenges/$code")->assertForbidden();
        $this->postJson('/api/tournaments/join', ['code' => strtolower($code)])->assertOk()->assertJsonPath('challenge.players', 2);
        $this->getJson('/api/tournaments')->assertJsonCount(1, 'tournaments');
        $this->assertCount(15, $this->postJson("/api/challenges/$code/start")->json('questions'));
        $this->travel(3)->days();
        $this->postJson("/api/challenges/$code/start")->assertConflict();
    }

    private function startDuel(User $a, User $b, string $variant = 'classic'): array
    {
        $code = $this->as($a)->postJson('/api/duels', ['space' => 'junior', 'variant' => $variant])->assertCreated()->assertJsonPath('duel.status', 'waiting')->json('duel.code');
        $this->getJson("/api/duels/$code/questions")->assertConflict();
        $this->as($b)->postJson('/api/duels/join', ['code' => $code])->assertOk()->assertJsonPath('duel.status', 'playing');

        return [$code, $this->getJson("/api/duels/$code/questions")->assertOk()->json('questions')];
    }

    public function test_duel_best_score_wins(): void
    {
        [$a, $b, $c] = [$this->player('a_1'), $this->player('b_1'), $this->player('c_1')];
        [$code, $questions] = $this->startDuel($a, $b);
        $this->as($c)->postJson('/api/duels/join', ['code' => $code])->assertConflict();
        $this->getJson("/api/duels/$code")->assertForbidden();

        $this->playAll($a, "/api/duels/$code", $questions, 8);
        $this->getJson("/api/duels/$code")->assertJsonPath('duel.status', 'playing');
        $this->playAll($b, "/api/duels/$code", $questions, 5);
        $this->getJson("/api/duels/$code")->assertJsonPath('duel.result', 'lost');
        $this->as($a)->getJson("/api/duels/$code")->assertJsonPath('duel.result', 'won');
        $this->assertSame([1, 1, 110], [$a->refresh()->victories, $a->duels_played, $a->xp]);
        $this->assertSame([0, 1, 50], [$b->refresh()->victories, $b->duels_played, $b->xp]);
    }

    public function test_brain_duel_rewards_speed_and_blocks_replays(): void
    {
        [$a, $b] = [$this->player('a_1'), $this->player('b_1')];
        $this->freezeTime();
        [$code, $q] = $this->startDuel($a, $b, 'brains');
        $this->travel(4)->seconds(); // compte à rebours de 3 s + 1 s de réflexion
        $body = ['question_id' => $q[0]['id'], 'answer' => $this->right($q[0])];
        $this->as($a)->postJson("/api/duels/$code/answer", $body)->assertJsonPath('points', 195);
        $this->postJson("/api/duels/$code/answer", $body)->assertConflict();
        $this->travel(10)->seconds();
        $this->as($b)->postJson("/api/duels/$code/answer", $body)->assertJsonPath('points', 145);
        $this->travel(60)->seconds();
        $this->postJson("/api/duels/$code/answer", ['question_id' => $q[1]['id'], 'answer' => $this->right($q[1])])->assertJsonPath('late', true)->assertJsonPath('correct', false);
    }

    public function test_leaving_and_timeouts_close_the_duel(): void
    {
        [$a, $b] = [$this->player('a_1'), $this->player('b_1')];
        [$code] = $this->startDuel($a, $b);
        $this->as($b)->postJson("/api/duels/$code/leave")->assertOk();
        $this->as($a)->getJson("/api/duels/$code")->assertJsonPath('duel.result', 'won');
        [$code] = $this->startDuel($a, $b);
        $this->travel(10)->minutes();
        $this->getJson("/api/duels/$code")->assertJsonPath('duel.result', 'draw');
    }

    public function test_slow_player_keeps_playing_but_absent_player_does_not_block(): void
    {
        [$a, $b] = [$this->player('a_1'), $this->player('b_1')];
        [$code, $questions] = $this->startDuel($a, $b);
        foreach ($questions as $q) {
            $this->travel(28)->seconds();
            $this->as($b)->getJson("/api/duels/$code")->assertJsonPath('duel.status', 'playing');
            $this->as($a)->postJson("/api/duels/$code/answer", ['question_id' => $q['id'], 'answer' => null])->assertOk();
        }
        $this->as($b)->getJson("/api/duels/$code")->assertJsonPath('duel.status', 'finished');

        [$code, $questions] = $this->startDuel($a, $b);
        $this->travel(4)->seconds();
        $this->playAll($a, "/api/duels/$code", $questions, 3);
        $this->getJson("/api/duels/$code")->assertJsonPath('duel.status', 'playing');
        $this->travel(50)->seconds();
        $this->getJson("/api/duels/$code")->assertJsonPath('duel.result', 'won');
    }

    public function test_matchmaking_pairs_players_of_the_same_space(): void
    {
        [$a, $b, $c] = [$this->player('a_1', 'kids'), $this->player('b_1', 'expert'), $this->player('c_1', 'kids')];
        $kids = ['space' => 'kids', 'variant' => 'classic'];
        $code = $this->as($a)->postJson('/api/duels/find', $kids)->assertJsonPath('duel.status', 'waiting')->json('duel.code');
        $this->as($b)->postJson('/api/duels/find', ['space' => 'expert', 'variant' => 'classic'])->assertJsonPath('duel.status', 'waiting');
        $this->as($c)->postJson('/api/duels/find', $kids)->assertJsonPath('duel.code', $code)->assertJsonPath('duel.status', 'playing');
        $this->postJson('/api/duels/find', ['space' => 'kids', 'variant' => 'brains'])->assertUnprocessable();
    }
}
