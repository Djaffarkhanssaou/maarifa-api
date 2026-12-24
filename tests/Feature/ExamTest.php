<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Exam;
use App\Models\ExamPaper;
use App\Models\User;
use App\Services\ExamService;
use App\Services\GameSettings;
use Tests\TestCase;

class ExamTest extends TestCase
{
    private function admin(): User
    {
        return tap($this->player('chef', 'expert'), fn (User $u) => $u->forceFill(['role' => 'admin'])->save());
    }

    private function send(User $user, array $paper): array
    {
        $answers = collect($paper['questions'])->mapWithKeys(fn ($q) => [$q['id'] => "Ma réponse\n<p>é</p>"])->all();

        return $this->as($user)->postJson("/api/exam/papers/{$paper['id']}/submit", ['answers' => $answers + ['autre' => 'x']])->assertOk()->json('paper');
    }

    private function grade(User $admin, array $paper, float $lost = 0)
    {
        $marks = collect($paper['questions'])->mapWithKeys(fn ($q, $i) => [$q['id'] => $q['points'] - ($i ? 0 : $lost)])->all();

        return $this->as($admin)->postJson("/api/admin/papers/{$paper['id']}/grade", ['marks' => $marks, 'comment' => 'Beau travail']);
    }

    public function test_subjects_are_complete(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $questions = ExamService::questions($ids = ExamService::draw());
            $this->assertSame(ExamService::PARTS, array_column($questions, 'part'));
            $this->assertSame($ids, array_column($questions, 'id'));
            $this->assertSame(20, array_sum(array_column($questions, 'points')));
        }
        $first = ExamService::draw();
        $this->assertEmpty(array_intersect($first, ExamService::draw($first)));
    }

    public function test_final_exam_is_sent_graded_and_seen(): void
    {
        [$user, $admin] = [$this->player('amina', 'expert'), $this->admin()];
        $paper = $this->as($user)->postJson('/api/exam/start')->assertOk()->json('paper');
        $this->assertArrayNotHasKey('guide', $paper['questions'][0]);
        $this->postJson('/api/exam/start')->assertJsonPath('paper.id', $paper['id']);
        $this->postJson("/api/exam/papers/{$paper['id']}/submit", ['answers' => [$paper['questions'][0]['id'] => '   ']])->assertUnprocessable();
        $this->as($admin)->getJson("/api/admin/papers/{$paper['id']}")->assertConflict();

        $sent = $this->send($user, $paper);
        $this->assertSame('submitted', $sent['status']);
        $this->assertSame("Ma réponse\n<p>é</p>", $sent['questions'][0]['answer']);
        $this->assertCount(5, ExamPaper::find($paper['id'])->answers);
        $this->assertArrayNotHasKey('guide', $sent['questions'][0]);
        $this->postJson('/api/exam/start')->assertConflict();
        $this->postJson("/api/exam/papers/{$paper['id']}/submit", ['answers' => [$paper['questions'][0]['id'] => 'encore']])->assertConflict();

        $this->as($admin)->getJson('/api/admin/stats')->assertJsonPath('todo.papers', 1);
        $this->getJson('/api/admin/papers')->assertJsonPath('papers.0.username', 'amina');
        $this->assertNotEmpty($this->getJson("/api/admin/papers/{$paper['id']}")->json('paper.questions.0.guide'));
        $this->grade($admin, $paper, 0.3)->assertUnprocessable();
        $this->grade($admin, $paper, -1)->assertUnprocessable();
        $this->postJson("/api/admin/papers/{$paper['id']}/grade", ['marks' => []])->assertUnprocessable();
        $this->grade($admin, $paper, 2.5)->assertOk()->assertJsonPath('paper.score', 17.5);
        $this->assertSame([175, 135], [$user->refresh()->xp, $user->coins]);
        $this->grade($admin, $paper, 1)->assertOk()->assertJsonPath('paper.score', 19);
        $this->assertSame(175, $user->refresh()->xp);
        $log = AuditLog::where('action', 'paper.grade')->latest('id')->first();
        $this->assertSame('amina', $log->target);
        $this->assertStringNotContainsString('réponse', json_encode($log->changes, JSON_UNESCAPED_UNICODE));

        $this->as($user)->getJson('/api/me')->assertJsonPath('graded.id', $paper['id']);
        $seen = $this->getJson("/api/exam/papers/{$paper['id']}")->assertJsonPath('paper.comment', 'Beau travail')->json('paper');
        $this->assertNotEmpty($seen['questions'][0]['guide']);
        $this->getJson('/api/me')->assertJsonPath('graded', null);
        $again = $this->postJson('/api/exam/start')->assertOk()->json('paper');
        $this->assertEmpty(array_intersect(array_column($again['questions'], 'id'), array_column($paper['questions'], 'id')));
        $this->getJson('/api/exam')->assertJsonCount(2, 'papers');
    }

    public function test_only_experts_and_owners_have_access(): void
    {
        $this->getJson('/api/exam')->assertUnauthorized();
        foreach (['kids', 'junior'] as $space) {
            $this->as($this->player("p_$space", $space))->postJson('/api/exam/start')->assertForbidden();
            $this->getJson('/api/exam')->assertForbidden();
        }
        [$a, $b] = [$this->player('a_1', 'expert'), $this->player('b_1', 'expert')];
        $id = $this->as($a)->postJson('/api/exam/start')->json('paper.id');
        $this->as($b)->getJson("/api/exam/papers/$id")->assertNotFound();
        $this->postJson("/api/exam/papers/$id/submit", ['answers' => ['html-1' => 'x']])->assertNotFound();
        foreach (['editor', 'moderator'] as $role) {
            $staff = tap($this->player($role, 'expert'), fn (User $u) => $u->forceFill(['role' => $role])->save());
            $this->as($staff)->getJson('/api/admin/papers')->assertForbidden();
            $this->postJson("/api/admin/papers/$id/grade")->assertForbidden();
        }
    }

    public function test_group_exam_ranks_the_same_subject(): void
    {
        [$a, $b, $c, $admin] = [$this->player('a_1', 'expert'), $this->player('b_1', 'expert'), $this->player('c_1', 'expert'), $this->admin()];
        $this->as($a)->postJson('/api/exam/groups', ['name' => 'merde', 'hours' => 24])->assertUnprocessable();
        $this->postJson('/api/exam/groups', ['name' => 'Coupe du web', 'hours' => 5])->assertUnprocessable();
        $group = $this->postJson('/api/exam/groups', ['name' => 'Coupe du web', 'hours' => 24])->assertCreated()->json();
        $code = $group['exam']['code'];
        $this->as($b)->getJson("/api/exam/groups/$code")->assertForbidden();
        $this->postJson('/api/exam/groups/join', ['code' => strtolower($code)])->assertOk()->assertJsonPath('exam.players', 2)->assertJsonPath('exam.creator', 'a_1');
        $this->postJson('/api/exam/groups/join', ['code' => $code])->assertJsonPath('exam.players', 2);
        $this->as($c)->postJson('/api/exam/groups/join', ['code' => $code])->assertOk();

        $paper = fn (User $u) => $this->as($u)->getJson('/api/exam/papers/'.ExamPaper::where('user_id', $u->id)->value('id'))->json('paper');
        [$pa, $pb] = [$paper($a), $paper($b)];
        $this->assertSame(array_column($pa['questions'], 'id'), array_column($pb['questions'], 'id'));
        $this->send($a, $pa);
        $this->send($b, $pb);
        $this->grade($admin, $pa, 3);
        $this->grade($admin, $pb, 1);
        $ranking = $this->as($a)->getJson("/api/exam/groups/$code")->json('ranking');
        $this->assertSame([['b_1', 19], ['a_1', 17]], array_map(fn ($r) => [$r['username'], $r['score']], $ranking));
        $this->assertArrayNotHasKey('guide', $paper($a)['questions'][0]);
        $this->getJson('/api/exam')->assertJsonCount(0, 'papers')->assertJsonPath('groups.0.status', 'graded');

        $this->travel(25)->hours();
        $this->assertNotEmpty($paper($a)['questions'][0]['guide']);
        $pc = $paper($c);
        $this->postJson("/api/exam/papers/{$pc['id']}/submit", ['answers' => [$pc['questions'][0]['id'] => 'trop tard']])->assertConflict();
        $this->as($this->player('d_1', 'expert'))->postJson('/api/exam/groups/join', ['code' => $code])->assertConflict();
        $c->update(['online_play' => false]);
        $this->as($c)->getJson("/api/exam/groups/$code")->assertForbidden();
        $this->getJson('/api/exam')->assertJsonCount(0, 'groups');
    }

    public function test_limits_official_exam_and_account_deletion(): void
    {
        [$a, $admin] = [$this->player('a_1', 'expert'), $this->admin()];
        for ($i = 0; $i < 5; $i++) {
            $this->as($a)->postJson('/api/exam/groups', ['name' => "Examen $i", 'hours' => 1])->assertCreated();
        }
        $this->postJson('/api/exam/groups', ['name' => 'Un de trop', 'hours' => 1])->assertConflict();
        $this->as($admin)->postJson('/api/admin/exams', ['name' => 'Officiel', 'hours' => 72])->assertCreated()->assertJsonPath('exam.players', 0);
        $this->getJson('/api/admin/exams')->assertJsonPath('total', 6)->assertJsonPath('exams.0.name', 'Officiel')->assertJsonPath('exams.1.creator', 'a_1');
        $this->patchJson('/api/admin/exams/'.Exam::min('id'), ['name' => 'Joli nom'])->assertOk()->assertJsonPath('exam.name', 'Joli nom');
        $this->assertSame(['name' => ['Examen 0', 'Joli nom']], AuditLog::where('action', 'exam.rename')->first()->changes);
        $this->as($a)->postJson('/api/exam/start')->assertOk();
        $a->delete();
        $this->assertSame([0, 6], [ExamPaper::count(), Exam::count()]);

        GameSettings::save(['disabled_games' => ['web_course']]);
        $this->as($this->player('b_1', 'expert'))->postJson('/api/exam/start')->assertForbidden();
    }
}
