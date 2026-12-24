<?php

use App\Models\Question;
use Illuminate\Database\Migrations\Migration;

/**
 * Le jeu est classé « tout public » : les questions qui citent des guerres ou des violences sont remplacées.
 * Une question déjà modifiée dans l'administration est laissée telle quelle.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach ($this->replacements() as $code => [$text, $explanation, $new]) {
            $question = Question::where(['code' => $code, 'text' => $text, 'explanation' => $explanation])->first();
            if (! $question) {
                continue;
            }
            if (isset($new['options'])) {
                $new['correct_index'] = 0;
            }
            $question->forceFill($new);
            // Une autre question ou une autre énigme repart avec des statistiques vides.
            if (isset($new['text'])) {
                $question->forceFill(['times_answered' => 0, 'times_correct' => 0]);
            }
            $question->save();
        }
    }

    public function down(): void {}

    /** Code => [ancien texte, ancienne explication, nouvelles valeurs]. */
    private function replacements(): array
    {
        return [
            'junior-quiz-026' => ['En quelle année a commencé la Première Guerre mondiale ?', "Elle s'est terminée en 1918.", [
                'text' => "En quelle année un être humain est-il allé dans l'espace pour la première fois ?",
                'options' => ['1961', '1957', '1969', '1975'],
                'explanation' => 'Youri Gagarine a fait le tour de la Terre en avril 1961.',
            ]],
            'junior-quiz-059' => ["En quelle année la Seconde Guerre mondiale s'est-elle terminée ?", "Elle s'achève en mai en Europe et en septembre en Asie.", [
                'text' => 'Quelle route commerciale reliait autrefois la Chine à la Méditerranée ?',
                'options' => ['La route de la soie', "La route de l'ambre", 'La route du sel', 'La route du thé'],
                'explanation' => 'Les marchands y échangeaient de la soie, des épices et des idées.',
            ]],
            'junior-quiz-061' => ['Quelle civilisation a construit le Colisée ?', 'On y organisait des combats de gladiateurs.', [
                'explanation' => 'Il pouvait accueillir environ 50 000 spectateurs.',
            ]],
            'junior-quiz-074' => ["En quelle année l'esclavage a-t-il été définitivement aboli dans les colonies françaises ?", 'Le décret est porté par Victor Schœlcher.', [
                'text' => 'En quelle année Athènes a-t-elle accueilli les premiers Jeux olympiques modernes ?',
                'options' => ['1896', '1889', '1900', '1912'],
                'explanation' => 'Ils ont été relancés grâce à Pierre de Coubertin.',
            ]],
            'expert-quiz-013' => ['Quel événement déclenche la Révolution française le 14 juillet 1789 ?', 'La Bastille était une forteresse et une prison royale.', [
                'text' => 'Qui a été le premier président des États-Unis ?',
                'options' => ['George Washington', 'Thomas Jefferson', 'Abraham Lincoln', 'John Adams'],
                'explanation' => 'Il a été président de 1789 à 1797.',
            ]],
            'expert-quiz-025' => ['Quel traité a mis fin à la guerre de Trente Ans en 1648 ?', 'Ils ont aussi marqué le droit international moderne.', [
                'text' => "Quelle ville d'Égypte abritait la plus célèbre bibliothèque de l'Antiquité ?",
                'options' => ['Alexandrie', 'Louxor', 'Memphis', 'Assouan'],
                'explanation' => 'Elle a été créée sous les Ptolémées.',
            ]],
            'expert-quiz-036' => ["Quelle bataille de 1896 a vu l'Éthiopie vaincre l'armée italienne ?", "La victoire de Ménélik II a préservé l'indépendance éthiopienne.", [
                'text' => 'Dans quel pays se trouvent les églises taillées dans la roche de Lalibela ?',
                'options' => ["L'Éthiopie", "L'Égypte", 'Le Soudan', "L'Érythrée"],
                'explanation' => "Elles sont inscrites au patrimoine mondial de l'UNESCO depuis 1978.",
            ]],
            'expert-quiz-071' => ['En quelle année Haïti proclame-t-elle son indépendance ?', "Elle suit une révolte d'esclaves victorieuse.", [
                'text' => 'En quelle année les femmes votent-elles pour la première fois en France ?',
                'options' => ['1945', '1936', '1958', '1968'],
                'explanation' => 'Elles ont obtenu ce droit en 1944.',
            ]],
            'expert-truefalse-010' => ['La Seconde Guerre mondiale a commencé en 1941 en Europe.', "Elle a commencé en septembre 1939, avec l'invasion de la Pologne.", [
                'text' => "Le canal de Suez, ouvert en 1869, relie la mer Rouge à l'océan Atlantique.",
                'explanation' => 'Il relie la mer Rouge à la mer Méditerranée.',
            ]],
            'expert-truefalse-016' => ['La Révolution russe a eu lieu en 1917.', 'Elle met fin au pouvoir du tsar Nicolas II.', [
                'text' => 'Alexander Graham Bell a obtenu un brevet pour le téléphone en 1876.',
                'explanation' => 'Il a ensuite participé à la création de la société Bell.',
            ]],
            'expert-truefalse-022' => ['La guerre de Cent Ans a duré exactement cent ans.', "Elle s'étend de 1337 à 1453.", [
                'text' => 'La tour de Pise a été construite en dix ans.',
                'explanation' => 'Sa construction a duré près de deux siècles, de 1173 à 1372.',
            ]],
            'junior-riddle-002' => ["Je grandis sans être vivant et j'ai besoin d'air, mais l'eau me tue. Qui suis-je ?", "Le feu a besoin d'oxygène pour brûler.", [
                'text' => "Je grandis sans être vivant et j'ai besoin d'air, mais l'eau me fait disparaître. Qui suis-je ?",
            ]],
            'expert-quiz-061' => ['Qui a découvert la pénicilline en 1928 ?', 'Il remarque une moisissure qui tue des bactéries.', [
                'explanation' => "Il remarque qu'une moisissure empêche des bactéries de se développer.",
            ]],
            'junior-whoami-010' => ['Qui suis-je ?', "On l'appelait le Mahatma, la « grande âme ».", [
                'hints' => ["J'ai défendu la paix toute ma vie.", "J'ai organisé la marche du sel en 1930.", "J'ai voulu l'indépendance de l'Inde."],
            ]],
        ];
    }
};
