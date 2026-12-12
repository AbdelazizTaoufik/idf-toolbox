<?php

namespace Database\Seeders;

use App\Models\AdminModule;
use App\Models\MeetingGroup;
use App\Models\Submission;
use App\Models\SubmissionMark;
use App\Models\User;
use Illuminate\Database\Seeder;

class SubmissionCollaborationSeeder extends Seeder
{
    /**
     * Fills /admin/submissions with enough data to see the card layout,
     * marker avatars (1/2/3 and the 4+ overflow list) and comment threads
     * properly - the base SubmissionSeeder alone is too sparse for that.
     *
     * @return void
     */
    public function run()
    {
        $admins = $this->seedAdmins();
        $submissions = $this->seedSubmissions() + $this->existingBaseSubmissions();
        $this->seedMarks($submissions, $admins);
        $this->seedComments($submissions, $admins);
    }

    /**
     * The eight titles SubmissionSeeder already created - fetched here so
     * they can get marks/comments too, not just the ten new ones above.
     * Idempotency for those is handled per-item in seedMarks()/seedComments().
     *
     * @return array<string, Submission>
     */
    private function existingBaseSubmissions(): array
    {
        $titles = [
            'Mehr Sitzkissen für den Gebetsraum',
            'Feedback zum Koranunterricht',
            'Uhrzeit der Mädchengruppe',
            'Vorschlag: Ausflug der Kindergruppe',
            'Lob für den Lese- und Gesprächszirkel',
            'Parkplatzsituation samstags',
            'Anregung: Newsletter für Veranstaltungen',
            'Beschwerde über Lautstärke im Flur',
        ];

        return Submission::whereIn('title', $titles)->get()->keyBy('title')->all();
    }

    /**
     * @return array<string, User>
     */
    private function seedAdmins(): array
    {
        $names = [
            'Fatima Celik' => ['email' => 'fatima@test.com', 'avatar_preset' => 2], // Kopftuch
            'Malik Hassan' => ['email' => 'malik@test.com', 'avatar_preset' => 7], // Sonnenbrille
            'Noor Ibrahim' => ['email' => 'noor@test.com', 'avatar_preset' => 6], // Brille
            'Bilal Sarac' => ['email' => 'bilal@test.com', 'avatar_preset' => 3], // Vollbart
        ];

        $submissionsModule = AdminModule::where('key', AdminModule::SUBMISSIONS)->firstOrFail();

        $admins = [];
        foreach ($names as $name => $details) {
            $admin = User::firstOrCreate(
                ['email' => $details['email']],
                [
                    'name' => $name,
                    'password' => bcrypt('test'),
                    'is_admin' => true,
                    'email_verified_at' => now(),
                    'avatar_preset' => $details['avatar_preset'],
                ]
            );

            $admin->adminModules()->syncWithoutDetaching($submissionsModule);
            $admins[$name] = $admin;
        }

        // "Test Admin" (from UserSeeder) already has every module, including
        // submissions - reuse it as a fifth marker so the overflow (4+) list
        // has something to show.
        $admins['Test Admin'] = User::where('email', 'admin@test.com')->firstOrFail();

        return $admins;
    }

    /**
     * @return array<string, Submission>
     */
    private function seedSubmissions(): array
    {
        $meetingGroups = MeetingGroup::pluck('id', 'name');

        $submissions = [
            [
                'title' => 'Mehr Steckdosen im Seminarraum',
                'text' => 'Für Laptops und Beamer reicht eine Steckdosenleiste oft nicht aus, besonders wenn mehrere Gruppen hintereinander den Raum nutzen.',
                'created_at' => now()->subDays(1),
            ],
            [
                'title' => 'Zeitplan auf der Website veraltet',
                'text' => 'Der Wochenplan online zeigt noch die alten Uhrzeiten der Koranunterricht-Gruppe. Könnte das mal aktualisiert werden?',
                'meeting_group' => 'Koranunterricht für Beginner/Kinder',
                'created_at' => now()->subDays(2),
            ],
            [
                'title' => 'Vorschlag: gemeinsames Iftar-Essen',
                'text' => 'Wäre es möglich, dieses Jahr wieder ein gemeinsames Fastenbrechen für alle Gruppen zu organisieren? Letztes Jahr kam das sehr gut an.',
                'meeting_group' => 'Allgemeine Gruppe',
                'created_at' => now()->subDays(3),
            ],
            [
                'title' => 'Heizung im Gebetsraum zu kalt',
                'text' => 'Besonders samstags morgens ist es im Gebetsraum noch sehr kalt. Könnte die Heizung früher angestellt werden?',
                'meeting_group' => 'Arabisch für Kinder',
                'created_at' => now()->subDays(4),
            ],
            [
                'title' => 'Dank an das Küchenteam',
                'text' => 'Das Essen bei der letzten Allgemeinsitzung war wirklich lecker, bitte ein großes Lob an alle, die dafür gesorgt haben!',
                'meeting_group' => 'Allgemeinsitzung',
                'created_at' => now()->subDays(5),
            ],
            [
                'title' => 'Mehr Plätze für die Jungsgruppe',
                'text' => 'Die 8-10 Klasse Jungsgruppe wächst stetig, der aktuelle Raum wird langsam zu klein für alle Teilnehmer.',
                'meeting_group' => 'Gruppe 8-10 Klasse Jungs',
                'created_at' => now()->subDays(6),
            ],
            [
                'title' => 'Fahrradständer vor dem Eingang',
                'text' => 'Viele kommen mit dem Fahrrad, aber es gibt keinen richtigen Abstellplatz dafür. Ein paar Fahrradständer wären hilfreich.',
                'created_at' => now()->subDays(7),
            ],
            [
                'title' => 'Material für Gruppe Aischa fehlt',
                'text' => 'Für die Bastelarbeiten in der Gruppe Aischa gehen öfter die Materialien aus. Vielleicht könnte da regelmäßiger nachbestellt werden.',
                'meeting_group' => 'Gruppe Aischa',
                'created_at' => now()->subDays(8),
            ],
            [
                'title' => 'Idee: Bücherflohmarkt',
                'text' => 'Einmal im Jahr könnte man einen kleinen Flohmarkt für gebrauchte islamische Bücher und Kinderbücher veranstalten.',
                'created_at' => now()->subDays(9),
            ],
            [
                'title' => 'Lautsprecher im großen Saal knistert',
                'text' => 'Bei der letzten Sitzung hat der Lautsprecher immer wieder geknistert, das war ziemlich störend beim Zuhören.',
                'meeting_group' => 'Gruppe ʿAlī ibn Abī Tālib',
                'created_at' => now()->subDays(10),
            ],
        ];

        $created = [];
        foreach ($submissions as $submission) {
            $model = Submission::firstOrCreate(
                ['title' => $submission['title']],
                [
                    'text' => $submission['text'],
                    'meeting_group_id' => isset($submission['meeting_group'])
                        ? $meetingGroups->get($submission['meeting_group'])
                        : null,
                ]
            );

            // created_at isn't mass-assignable on Submission - backdate it
            // directly so the list shows a realistic, varied timeline.
            if ($model->wasRecentlyCreated) {
                $model->forceFill([
                    'created_at' => $submission['created_at'],
                    'updated_at' => $submission['created_at'],
                ])->save();
            }

            $created[$submission['title']] = $model;
        }

        return $created;
    }

    /**
     * @param  array<string, Submission>  $submissions
     * @param  array<string, User>  $admins
     */
    private function seedMarks(array $submissions, array $admins): void
    {
        $plans = [
            'Mehr Steckdosen im Seminarraum' => ['Fatima Celik'],
            'Zeitplan auf der Website veraltet' => ['Fatima Celik', 'Malik Hassan'],
            'Heizung im Gebetsraum zu kalt' => ['Fatima Celik', 'Malik Hassan', 'Noor Ibrahim'],
            'Mehr Plätze für die Jungsgruppe' => ['Fatima Celik', 'Malik Hassan', 'Noor Ibrahim', 'Bilal Sarac', 'Test Admin'],

            // Die ursprünglichen Einträge aus SubmissionSeeder.
            'Mehr Sitzkissen für den Gebetsraum' => ['Noor Ibrahim', 'Bilal Sarac'],
            'Feedback zum Koranunterricht' => ['Malik Hassan'],
            'Parkplatzsituation samstags' => ['Fatima Celik', 'Malik Hassan', 'Test Admin'],
            'Anregung: Newsletter für Veranstaltungen' => ['Noor Ibrahim'],
        ];

        foreach ($plans as $title => $markerNames) {
            if (!isset($submissions[$title])) {
                continue;
            }

            foreach ($markerNames as $name) {
                if (!$submissions[$title]->isMarkedBy($admins[$name])) {
                    SubmissionMark::toggleFor($submissions[$title], $admins[$name]);
                }
            }
        }
    }

    /**
     * @param  array<string, Submission>  $submissions
     * @param  array<string, User>  $admins
     */
    private function seedComments(array $submissions, array $admins): void
    {
        $threads = [
            'Mehr Steckdosen im Seminarraum' => [
                ['Fatima Celik', 'Ich kümmere mich drum, frage mal beim Hausmeister nach.', now()->subHours(20)],
                ['Malik Hassan', 'Gute Idee, eventuell reichen auch ein paar Mehrfachsteckdosen erstmal aus.', now()->subHours(10)],
            ],
            'Zeitplan auf der Website veraltet' => [
                ['Fatima Celik', 'Ist korrigiert, danke für den Hinweis!', now()->subDays(1)],
            ],
            'Vorschlag: gemeinsames Iftar-Essen' => [
                ['Malik Hassan', 'Super Idee, nehme das mal für die nächste Teambesprechung mit.', now()->subDays(2)->addHours(3)],
                ['Noor Ibrahim', 'Ich kann beim Organisieren helfen, habe letztes Jahr schon mitgeholfen.', now()->subDays(2)->addHours(5)],
                ['Test Admin', 'Lasst uns das in der nächsten Sitzung besprechen.', now()->subDays(1)->addHours(2)],
            ],
            'Heizung im Gebetsraum zu kalt' => [
                ['Noor Ibrahim', 'Hausmeister ist informiert, Heizung läuft jetzt eine Stunde früher an.', now()->subDays(3)],
            ],
            'Mehr Plätze für die Jungsgruppe' => [
                ['Bilal Sarac', 'Wir schauen gerade nach einem größeren Raum.', now()->subDays(4)],
                ['Test Admin', 'Update: ab nächster Woche nutzen wir testweise den großen Saal.', now()->subHours(6)],
            ],

            // Die ursprünglichen Einträge aus SubmissionSeeder.
            'Mehr Sitzkissen für den Gebetsraum' => [
                ['Noor Ibrahim', 'Ich kümmere mich drum und frage mal nach, was noch im Lager ist.', now()->subDays(6)],
                ['Bilal Sarac', 'Hab schon ein paar zusätzliche Kissen bestellt, kommen nächste Woche.', now()->subDays(5)],
            ],
            'Feedback zum Koranunterricht' => [
                ['Malik Hassan', 'Gute Idee, ich spreche mit den Lehrern wegen der digitalen Übungsblätter.', now()->subDays(7)],
            ],
            'Uhrzeit der Mädchengruppe' => [
                ['Test Admin', 'Lasst uns das in der nächsten Leitungsrunde besprechen.', now()->subDays(8)],
            ],
            'Lob für den Lese- und Gesprächszirkel' => [
                ['Fatima Celik', 'Freut mich zu lesen, geben wir gerne an Ibrahim weiter!', now()->subDays(9)],
            ],
            'Parkplatzsituation samstags' => [
                ['Fatima Celik', 'Ich frage mal bei den Nachbarn wegen zusätzlicher Parkplätze nach.', now()->subDays(10)],
                ['Malik Hassan', 'Könnte man eventuell auch zum Carpooling aufrufen?', now()->subDays(9)],
            ],
            'Anregung: Newsletter für Veranstaltungen' => [
                ['Noor Ibrahim', 'Guter Vorschlag, ich kümmere mich um einen ersten Entwurf.', now()->subDays(11)],
            ],
            'Beschwerde über Lautstärke im Flur' => [
                ['Bilal Sarac', 'Danke für den Hinweis, wir hängen einen Hinweis zur Ruhe im Flur auf.', now()->subDays(12)],
            ],
        ];

        foreach ($threads as $title => $comments) {
            if (!isset($submissions[$title])) {
                continue;
            }

            if ($submissions[$title]->comments()->exists()) {
                continue;
            }

            foreach ($comments as [$name, $body, $createdAt]) {
                $submissions[$title]->comments()->create([
                    'user_id' => $admins[$name]->id,
                    'body' => $body,
                    'created_at' => $createdAt,
                ]);
            }
        }
    }
}
