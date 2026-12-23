<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Question;
use App\Models\User;
use Database\Seeders\LessonSeeder;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminToolsTest extends TestCase
{
    private function staff(string $role = 'admin'): User
    {
        $user = $this->player("{$role}_1");
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    private function import(string $csv, bool $check = false)
    {
        return $this->post('/api/admin/questions/import', ['file' => UploadedFile::fake()->createWithContent('q.csv', $csv), 'check' => $check ? 1 : 0], ['Accept' => 'application/json']);
    }

    public function test_settings_change_the_game(): void
    {
        $this->as($this->staff());
        $shop = ['flower' => 5] + config('maarifa.shop');
        $this->putJson('/api/admin/settings', ['xp_per_correct' => 25, 'disabled_games' => ['duel', 'daily'], 'shop' => $shop, 'seconds' => ['kids' => 60, 'junior' => 30, 'expert' => 25]])->assertOk();
        $this->putJson('/api/admin/settings', ['xp_per_correct' => 0])->assertUnprocessable();
        $this->putJson('/api/admin/settings', ['disabled_games' => ['inconnu']])->assertUnprocessable();

        $content = $this->getJson('/api/content')->assertOk()->assertJsonPath('settings.seconds.kids', 60)->assertJsonPath('settings.shop.flower', 5);
        $this->assertArrayNotHasKey('banned_words', $content->json('settings'));
        $this->as($this->player());
        $this->postJson('/api/results', ['game' => 'math', 'space' => 'junior', 'score' => 2, 'total' => 10])->assertJsonPath('xp_gained', 50);
        $this->postJson('/api/duels', ['space' => 'junior', 'variant' => 'classic'])->assertForbidden();
        $this->postJson('/api/duels', ['space' => 'junior', 'variant' => 'brains'])->assertCreated();
        $this->getJson('/api/daily?space=junior')->assertForbidden();
        $this->postJson('/api/me/avatars', ['avatar' => 'flower'])->assertOk()->assertJsonPath('user.coins', 99);
    }

    public function test_a_longer_answer_time_does_not_end_duels(): void
    {
        $this->as($this->staff())->putJson('/api/admin/settings', ['seconds_per_question' => 60])->assertOk();
        [$a, $b] = [$this->player('fatima'), $this->player('madi')];
        $code = $this->as($a)->postJson('/api/duels', ['space' => 'junior', 'variant' => 'classic'])->json('duel.code');
        $this->as($b)->postJson('/api/duels/join', ['code' => $code])->assertJsonPath('duel.status', 'playing');
        $this->getJson("/api/duels/$code/questions")->assertJsonPath('seconds', 60);
        $this->travel(60)->seconds(); // plus que les 45 s d'absence habituelles
        $this->getJson("/api/duels/$code")->assertJsonPath('duel.status', 'playing');
        $this->travel(20)->seconds();
        $this->getJson("/api/duels/$code")->assertJsonPath('duel.status', 'finished');
    }

    public function test_announcements_reach_the_app_until_their_end(): void
    {
        $this->as($this->staff('moderator'));
        $data = ['title' => 'Grand tournoi', 'body' => 'Samedi à 15 h.', 'space' => 'kids', 'ends_on' => today()->addDay()->toDateString(), 'is_active' => true];
        $id = $this->postJson('/api/admin/announcements', $data)->assertCreated()->json('announcement.id');
        $this->getJson('/api/content')->assertJsonPath('announcements.0.title', 'Grand tournoi')->assertJsonPath('announcements.0.space', 'kids');
        $this->travel(1)->days();
        $this->getJson('/api/content')->assertJsonCount(1, 'announcements');
        $this->travel(1)->days();
        $this->getJson('/api/content')->assertJsonCount(0, 'announcements');
        $this->getJson('/api/admin/announcements')->assertJsonPath('announcements.0.visible', false);
        $this->deleteJson("/api/admin/announcements/$id")->assertOk();
    }

    public function test_lessons_are_managed(): void
    {
        $this->getJson('/api/content')->assertJsonPath('lessons', null);
        $this->seed(LessonSeeder::class);
        $this->as($this->staff('editor'));
        $lesson = ['theme' => 'sciences', 'title' => 'La Lune', 'body' => 'Elle tourne autour de la Terre.', 'points' => ['Un satellite'], 'space' => null, 'is_active' => true];
        $id = $this->postJson('/api/admin/lessons', $lesson)->assertCreated()->json('lesson.id');
        $this->postJson('/api/admin/lessons', ['points' => []] + $lesson)->assertUnprocessable();
        $this->getJson('/api/content')->assertJsonCount(13, 'lessons')->assertJsonPath('lessons.12.id', "api-$id");
        $first = $this->getJson('/api/admin/lessons?theme=comores')->assertOk()->json('lessons.0.id');
        $this->deleteJson("/api/admin/lessons/$first")->assertConflict();
        $this->putJson("/api/admin/lessons/$first", ['is_active' => false] + $lesson)->assertOk();
        $this->getJson('/api/content')->assertJsonCount(12, 'lessons');
    }

    public function test_reports_are_grouped_then_resolved(): void
    {
        $q = Question::first();
        $this->postJson('/api/reports', ['question' => $q->code, 'reason' => 'typo'])->assertCreated();
        $token = $this->player()->createToken('t')->plainTextToken;
        foreach ([1, 2] as $ignored) { // un joueur connecté ne compte qu'une fois
            $this->withToken($token)->postJson('/api/reports', ['question' => (string) $q->id, 'reason' => 'wrong_answer'])->assertCreated();
        }
        $this->postJson('/api/reports', ['question' => 'inconnue', 'reason' => 'typo'])->assertNotFound();
        $this->postJson('/api/reports', ['question' => $q->code, 'reason' => 'autre'])->assertUnprocessable();
        $this->as($this->staff('editor'))->getJson('/api/admin/reports')->assertJsonPath('total', 1)
            ->assertJsonPath('reports.0.count', 2)->assertJsonPath('reports.0.reasons', ['wrong_answer' => 1, 'typo' => 1]);
        $this->postJson("/api/admin/reports/$q->id/resolve")->assertJsonPath('resolved', 2);
        $this->getJson('/api/admin/reports')->assertJsonPath('total', 0);
    }

    public function test_difficulty_is_measured_from_ranked_answers(): void
    {
        $this->as($this->player())->getJson('/api/daily?space=junior');
        $code = 'daily-'.today()->format('Ymd').'-junior';
        $ids = array_column($this->postJson("/api/challenges/$code/start")->json('questions'), 'id');
        $this->postJson("/api/challenges/$code/answer", ['question_id' => $ids[0], 'answer' => Question::find($ids[0])->correctAnswer()])->assertJsonPath('correct', true);
        $this->postJson("/api/challenges/$code/answer", ['question_id' => $ids[1], 'answer' => 'faux'])->assertJsonPath('correct', false);
        $this->assertSame([1, 1, 1, 0], [Question::find($ids[0])->times_answered, Question::find($ids[0])->times_correct, Question::find($ids[1])->times_answered, Question::find($ids[1])->times_correct]);

        Question::whereKey($ids[0])->toBase()->update(['times_answered' => 10, 'times_correct' => 9]);
        Question::whereKey($ids[1])->toBase()->update(['times_answered' => 10, 'times_correct' => 1]);
        $this->as($this->staff())->getJson('/api/admin/questions?sort=hardest')->assertJsonPath('total', 2)->assertJsonPath('questions.0.id', $ids[1]);
    }

    public function test_export_then_import_changes_nothing(): void
    {
        $this->as($this->staff());
        Question::first()->update(['text' => '=SOMME(1;2) ; "guillemets" ?']);
        $csv = $this->get('/api/admin/questions/export')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=SOMME", $csv);
        $this->import($csv)->assertOk()->assertJsonPath('rows', 444)->assertJsonPath('error_count', 0)->assertJsonPath('created', 0)->assertJsonPath('updated', 0);
    }

    public function test_import_checks_everything_before_saving(): void
    {
        $this->as($this->staff('editor'));
        $head = "type;espace;theme;niveau;question;bonne_reponse;reponse_2;reponse_3;reponse_4;indice_1;explication\n";
        $good = $head."Quiz;Kids;Géographie;Facile;Où est Moroni ?;Aux Comores;En France;Au Kenya;En Inde;;Capitale\n"
            ."Vrai ou faux;Junior;Sciences;Moyen;L'eau est sèche.;Faux;;;;;\n"
            ."Mot mystère;Expert;Nature;Difficile;Grand ensemble d'arbres.;Forêt;;;;Des arbres;\n";
        $bad = $good."Quiz;Kids;Sciences;Facile;Incomplète ?;A;B;;;;\nQuiz;Lune;Sciences;Facile;Espace ?;A;B;C;D;;\n";
        $count = Question::count();

        $this->import($bad)->assertOk()->assertJsonPath('saved', false)->assertJsonPath('error_count', 2)->assertJsonPath('errors.0.line', 5)
            ->assertJsonPath('errors.1.message', 'Espace inconnu : Kids, Junior ou Expert.');
        $this->import($good, check: true)->assertJsonPath('created', 3)->assertJsonPath('saved', false);
        $this->assertSame([$count, 0], [Question::count(), AuditLog::count()]);

        // Ancien format d'Excel : accents Windows et virgules.
        $this->import(mb_convert_encoding(str_replace(';', ',', $good), 'Windows-1252', 'UTF-8'))->assertJsonPath('created', 3)->assertJsonPath('saved', true);
        $this->assertSame(['Vrai', 'Faux', 1], [...Question::firstWhere('text', "L'eau est sèche.")->options, Question::firstWhere('text', "L'eau est sèche.")->correct_index]);
        $this->assertSame(['FORET'], Question::firstWhere('text', "Grand ensemble d'arbres.")->options);
        $this->import($good)->assertJsonPath('error_count', 3)->assertJsonPath('errors.0.message', 'Cette question existe déjà.');
        $this->import("nom;age\na;b\n")->assertUnprocessable();
        $this->assertSame([$count + 3, 'question.import'], [Question::count(), AuditLog::sole()->action]);
    }

    public function test_import_cannot_empty_a_game(): void
    {
        $this->as($this->staff());
        $csv = $this->get('/api/admin/questions/export?space=kids&kind=whoami')->streamedContent();
        $this->import(str_replace(';oui', ';non', $csv))->assertConflict();
        $this->assertSame(14, Question::where(['space' => 'kids', 'kind' => 'whoami', 'is_active' => true])->count());
    }

    public function test_offensive_names_are_refused_and_flagged(): void
    {
        foreach (['merde', 'M3rde_1', 'm.e.r.d.e', 'Admin2'] as $name) {
            $this->postJson('/api/auth/register', ['username' => $name, 'password' => 'secret123', 'space' => 'kids'])->assertUnprocessable();
        }
        $this->postJson('/api/auth/register', ['username' => 'Monique', 'password' => 'secret123', 'space' => 'kids'])->assertCreated();
        $bad = $this->player('merdeux', 'kids');
        $this->as($bad)->postJson('/api/tournaments', ['name' => 'Coupe de merde', 'space' => 'kids', 'days' => 1])->assertUnprocessable();
        $this->as($this->staff('moderator'))->getJson('/api/admin/users?status=flagged')->assertJsonPath('total', 1)->assertJsonPath('users.0.flagged', true);
        $this->putJson("/api/admin/users/$bad->id/username", ['username' => 'Monique'])->assertUnprocessable();
        $this->putJson("/api/admin/users/$bad->id/username", ['username' => 'Karim'])->assertOk()->assertJsonPath('user.username', 'Karim');
    }

    public function test_each_role_only_does_its_job(): void
    {
        $admin = $this->staff();
        $kid = $this->player('kid_1', 'kids');
        $can = fn (string $role, array $paths) => array_map(fn ($p) => $this->as(User::firstWhere('role', $role))->getJson("/api/admin/$p")->status(), $paths);
        $this->staff('editor');
        $moderator = $this->staff('moderator');
        $paths = ['stats', 'questions', 'reports', 'lessons', 'users', 'challenges', 'announcements', 'settings', 'logs'];
        $this->assertSame([200, 200, 200, 200, 403, 403, 403, 403, 403], $can('editor', $paths));
        $this->assertSame([200, 403, 403, 403, 200, 200, 200, 403, 403], $can('moderator', $paths));
        $this->assertSame(array_fill(0, 9, 200), $can('admin', $paths));

        $this->as($moderator)->postJson("/api/admin/users/$kid->id/suspend")->assertOk();
        $this->postJson("/api/admin/users/$admin->id/password")->assertForbidden();
        $this->putJson("/api/admin/users/$kid->id/role", ['role' => 'admin'])->assertForbidden();
        $this->as($admin)->putJson("/api/admin/users/$kid->id/role", ['role' => 'chef'])->assertUnprocessable();
        $this->getJson('/api/admin/me')->assertJsonPath('permissions', ['*']);
    }

    public function test_every_change_is_logged_without_secrets(): void
    {
        $this->as($this->staff());
        $q = Question::first();
        $old = $q->text;
        $this->putJson("/api/admin/questions/$q->id", ['text' => 'Nouveau ?'])->assertOk();
        $this->putJson("/api/admin/questions/$q->id", ['text' => ''])->assertUnprocessable();
        $kid = $this->player('kid_1', 'kids');
        $this->postJson("/api/admin/users/$kid->id/password")->assertOk();
        $this->putJson('/api/admin/settings', ['xp_per_correct' => 20])->assertOk();

        $logs = $this->getJson('/api/admin/logs')->assertOk()->assertJsonPath('total', 3)->json('logs');
        $this->assertSame(['settings.update', 'user.password', 'question.update'], array_column($logs, 'action'));
        $this->assertSame(['xp_per_correct' => [10, 20]], $logs[0]['changes']);
        $this->assertSame(['kid_1', null], [$logs[1]['target'], $logs[1]['changes']]);
        $this->assertSame([$old, ['text' => [$old, 'Nouveau ?']]], [$logs[2]['target'], $logs[2]['changes']]);
        $this->getJson('/api/admin/logs?type=user')->assertJsonPath('total', 1);
    }
}
