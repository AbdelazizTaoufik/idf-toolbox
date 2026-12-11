# Kummerkasten-Zusammenarbeit (Markieren & Kommentare) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add "ich kümmere mich drum"-Markierungen und einen Kommentarbereich pro Kummerkasten-Eintrag auf `/admin/submissions`, und stelle die Liste auf ein einheitliches Karten-Layout (Desktop+Mobil) um.

**Architecture:** Zwei neue Datenbank-Tabellen (`submission_marks` als Append-only-History mit `unmarked_at`, `submission_comments`) plus eine kleine Bookkeeping-Tabelle (`submission_comment_views`) für den Ungelesen-Hinweis. Zwei neue schlanke Controller (`SubmissionMarkController`, `SubmissionCommentController`) neben dem bestehenden `SubmissionController`, alle unter der bestehenden `admin.module:submissions`-Middleware. Kein JS-Framework, kein Websocket/Broadcasting — klassische Blade-Views mit Formular-POST/Redirect-back, wie der Rest der App es schon macht.

**Tech Stack:** Laravel (Blade, Eloquent, PHPUnit/`RefreshDatabase`), Alpine.js nur für den Avatar-Stapel-Morph, Tailwind.

**Spec:** `docs/superpowers/specs/2026-12-11-submissions-collaboration-design.md`

## Global Constraints

- Kein Live-Update-/Websocket-Unterbau — andere Nutzer sehen neue Markierungen/Kommentare erst nach Reload/erneutem Öffnen, nicht live.
- Markieren ist sofort wirksam, ohne Bestätigungsdialog.
- Markierungen laufen nicht automatisch ab — nur manuelles Entfernen durch die markierende Person selbst.
- Kommentare: nur der Verfasser darf seinen eigenen Kommentar löschen; kein Bearbeiten; kein Löschen fremder Kommentare durch irgendjemanden.
- Kommentare zeigen Datum **und** Uhrzeit an.
- Ein Kommentarverlauf gilt als "gelesen", sobald die Person den Kommentar-Screen öffnet (nicht erst nach Scrollen/Schließen).
- Jede Person mit Zugriff auf das `submissions`-Admin-Modul darf markieren und kommentieren — keine zusätzliche Berechtigungsstufe.
- Wird eine Submission gelöscht, kaskadiert das auf ihre Marks und Kommentare. Wird ein Nutzerkonto gelöscht, bleiben dessen Marks/Kommentare inhaltlich erhalten (`user_id` wird `null`, kein Kaskadieren).
- Die Liste nutzt ein einheitliches Karten-Layout für alle Bildschirmgrößen (keine separate Desktop-Tabelle).
- Alle Icons sind inline SVGs im bestehenden Stroke-Icon-Stil der App (kein Emoji).

## Review Focus

- Erneutes Markieren nach vorherigem Entmarkieren (gleiche Person, gleiche Submission) muss einen **neuen** Mark-Datensatz anlegen statt den alten wiederzuverwenden, sonst geht die Mark/Unmark-Historie kaputt.
- Markieren/Kommentieren durch jemanden ohne `submissions`-Modulzugriff (oder Nicht-Admin) muss mit 403 abgewiesen werden, nicht nur in der UI versteckt sein.
- Löschen einer Submission mit vorhandenen Marks/Kommentaren darf keine verwaisten Zeilen in `submission_marks`/`submission_comments` zurücklassen.
- Eine Person ohne jede bisherige Markierung/Kommentar-Historie (erster Besuch, `viewed_at` ist `null`, Mark-Liste leer) darf die Ungelesen-Berechnung und den Avatar-Stapel nicht zum Absturz bringen.
- Der Versuch, einen fremden Kommentar zu löschen (auch per direkt konstruiertem Request), muss mit 403/404 abgelehnt werden, nicht stillschweigend funktionieren.

---

### Task 1: Datenmodell für Markierungen, Kommentare und Lesestatus

**Files:**
- Create: `database/migrations/2026_12_11_120000_create_submission_marks_table.php`
- Create: `database/migrations/2026_12_11_120100_create_submission_comments_table.php`
- Create: `database/migrations/2026_12_11_120200_create_submission_comment_views_table.php`
- Create: `app/Models/SubmissionMark.php`
- Create: `app/Models/SubmissionComment.php`
- Create: `app/Models/SubmissionCommentView.php`
- Modify: `app/Models/Submission.php`
- Test: `tests/Unit/SubmissionCollaborationModelTest.php`

**Interfaces:**
- Produces: `SubmissionMark::toggleFor(Submission $submission, User $user): bool` (true = jetzt markiert, false = jetzt entmarkiert; legt bei erneutem Markieren eine **neue** Zeile an statt die alte wiederzuverwenden).
- Produces: `SubmissionCommentView::markViewed(Submission $submission, User $user): ?\Carbon\Carbon` (gibt den *vorherigen* `viewed_at`-Wert zurück, bevor er auf `now()` aktualisiert/angelegt wird; `null` beim allerersten Besuch).
- Produces: `Submission::marks(): HasMany`, `Submission::activeMarks(): HasMany` (nur Zeilen mit `unmarked_at IS NULL`, sortiert nach `created_at`), `Submission::comments(): HasMany` (sortiert nach `created_at` aufsteigend), `Submission::isMarkedBy(User $user): bool`.
- Consumes: nichts (Fundament für Task 2–6).

- [ ] **Step 1: Migration `submission_marks` schreiben**

`id` (bigIncrement), `foreignUuid('submission_id')->constrained('submissions')->cascadeOnDelete()`, `foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()`, `timestamp('unmarked_at')->nullable()`, `timestamps()`.

- [ ] **Step 2: Migration `submission_comments` schreiben**

`id` (bigIncrement), `foreignUuid('submission_id')->constrained('submissions')->cascadeOnDelete()`, `foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()`, `text('body')`, `timestamps()`.

- [ ] **Step 3: Migration `submission_comment_views` schreiben**

`id` (bigIncrement), `foreignUuid('submission_id')->constrained('submissions')->cascadeOnDelete()`, `foreignId('user_id')->constrained('users')->cascadeOnDelete()`, `timestamp('viewed_at')`, `unique(['submission_id', 'user_id'])`.

- [ ] **Step 4: Migrationen laufen lassen**

Run: `php artisan migrate`
Expected: alle drei Tabellen werden ohne Fehler angelegt.

- [ ] **Step 5: Fehlschlagenden Modell-Test schreiben**

```php
public function test_toggle_for_creates_new_row_on_each_mark_cycle(): void
{
    $submission = Submission::create(['title' => 't', 'text' => 'x']);
    $user = User::factory()->create();

    $this->assertTrue(SubmissionMark::toggleFor($submission, $user));
    $this->assertTrue($submission->isMarkedBy($user));

    $this->assertFalse(SubmissionMark::toggleFor($submission, $user));
    $this->assertFalse($submission->fresh()->isMarkedBy($user));

    $this->assertTrue(SubmissionMark::toggleFor($submission, $user));
    $this->assertSame(2, SubmissionMark::where('submission_id', $submission->id)->count());
}

public function test_mark_viewed_returns_previous_timestamp_and_updates_it(): void
{
    $submission = Submission::create(['title' => 't', 'text' => 'x']);
    $user = User::factory()->create();

    $first = SubmissionCommentView::markViewed($submission, $user);
    $this->assertNull($first);

    $second = SubmissionCommentView::markViewed($submission, $user);
    $this->assertNotNull($second);
}

public function test_deleting_submission_cascades_marks_and_comments(): void
{
    $submission = Submission::create(['title' => 't', 'text' => 'x']);
    $user = User::factory()->create();
    SubmissionMark::toggleFor($submission, $user);
    $submission->comments()->create(['user_id' => $user->id, 'body' => 'hi']);

    $submission->delete();

    $this->assertSame(0, SubmissionMark::count());
    $this->assertSame(0, SubmissionComment::count());
}

public function test_deleting_user_nulls_mark_and_comment_attribution_without_cascading(): void
{
    $submission = Submission::create(['title' => 't', 'text' => 'x']);
    $user = User::factory()->create();
    SubmissionMark::toggleFor($submission, $user);
    $comment = $submission->comments()->create(['user_id' => $user->id, 'body' => 'hi']);

    $user->delete();

    $this->assertSame(1, SubmissionMark::count());
    $this->assertNull(SubmissionMark::first()->user_id);
    $this->assertNull($comment->fresh()->user_id);
}
```

Place in `tests/Unit/SubmissionCollaborationModelTest.php` (use `RefreshDatabase`, `use Tests\TestCase`).

- [ ] **Step 6: Tests laufen lassen, Fehlschlag bestätigen**

Run: `php artisan test tests/Unit/SubmissionCollaborationModelTest.php`
Expected: FAIL (Klassen `SubmissionMark`/`SubmissionComment`/`SubmissionCommentView` existieren nicht).

- [ ] **Step 7: Models implementieren**

`SubmissionMark` (fillable: `submission_id`, `user_id`, `unmarked_at`; cast `unmarked_at` als `datetime`; `belongsTo(Submission::class)`, `belongsTo(User::class)`): `toggleFor()` sucht die aktive Zeile (`submission_id`, `user_id`, `unmarked_at IS NULL`) — existiert sie, `unmarked_at = now()` setzen und `false` zurückgeben; sonst eine neue Zeile anlegen und `true` zurückgeben.

`SubmissionComment` (fillable: `submission_id`, `user_id`, `body`; `belongsTo(Submission::class)`, `belongsTo(User::class)`).

`SubmissionCommentView` (fillable: `submission_id`, `user_id`, `viewed_at`; cast `viewed_at` als `datetime`): `markViewed()` liest die bestehende Zeile für `submission_id`+`user_id`, merkt sich deren `viewed_at` (oder `null`), und schreibt per `updateOrCreate` den neuen `viewed_at = now()`.

In `Submission`: `marks()`/`activeMarks()`/`comments()` wie oben, `isMarkedBy(User $user)` prüft `activeMarks()->where('user_id', $user->id)->exists()`.

- [ ] **Step 8: Tests laufen lassen, Erfolg bestätigen**

Run: `php artisan test tests/Unit/SubmissionCollaborationModelTest.php`
Expected: PASS

- [ ] **Step 9: Commit**

```bash
git add database/migrations app/Models/SubmissionMark.php app/Models/SubmissionComment.php app/Models/SubmissionCommentView.php app/Models/Submission.php tests/Unit/SubmissionCollaborationModelTest.php
git commit -m "feat: add data model for submission marks, comments and read-tracking"
```

---

### Task 2: Markieren-Route & Controller

**Files:**
- Create: `app/Http/Controllers/SubmissionMarkController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/SubmissionMarkTest.php`

**Interfaces:**
- Consumes: `SubmissionMark::toggleFor()`, `Submission::isMarkedBy()` (Task 1).
- Produces: Route `admin.submission.mark` (`POST /admin/submissions/{submission}/mark`) → `SubmissionMarkController@toggle`, geschützt durch die bestehende `admin.module:submissions`-Gruppe.

- [ ] **Step 1: Fehlschlagenden Feature-Test schreiben**

```php
private function adminWithSubmissionsAccess(): User
{
    $admin = User::factory()->create(['is_admin' => true]);
    $admin->adminModules()->attach(AdminModule::where('key', AdminModule::SUBMISSIONS)->firstOrFail());
    return $admin;
}

public function test_toggling_mark_sets_and_unsets_it(): void
{
    $admin = $this->adminWithSubmissionsAccess();
    $submission = Submission::create(['title' => 't', 'text' => 'x']);

    $this->actingAs($admin)->post(route('admin.submission.mark', $submission))->assertRedirect();
    $this->assertTrue($submission->fresh()->isMarkedBy($admin));

    $this->actingAs($admin)->post(route('admin.submission.mark', $submission))->assertRedirect();
    $this->assertFalse($submission->fresh()->isMarkedBy($admin));
}

public function test_mark_toggle_requires_submissions_module_access(): void
{
    $admin = User::factory()->create(['is_admin' => true]);
    $submission = Submission::create(['title' => 't', 'text' => 'x']);

    $this->actingAs($admin)->post(route('admin.submission.mark', $submission))->assertForbidden();
}

public function test_mark_toggle_requires_admin(): void
{
    $user = User::factory()->create(['is_admin' => false]);
    $submission = Submission::create(['title' => 't', 'text' => 'x']);

    $this->actingAs($user)->post(route('admin.submission.mark', $submission))->assertRedirect();
    // non-admins are redirected by the `admin` middleware, never reach the toggle
    $this->assertFalse($submission->fresh()->isMarkedBy($user));
}
```

- [ ] **Step 2: Test laufen lassen, Fehlschlag bestätigen**

Run: `php artisan test tests/Feature/SubmissionMarkTest.php`
Expected: FAIL (Route `admin.submission.mark` existiert nicht).

- [ ] **Step 3: `SubmissionMarkController::toggle(Submission $submission)` implementieren**

Ruft `SubmissionMark::toggleFor($submission, auth()->user())` auf und gibt `back()` zurück.

- [ ] **Step 4: Route eintragen**

In `routes/web.php`, innerhalb der bestehenden `Route::middleware('admin.module:submissions')->group(...)`-Gruppe (neben `admin.submission.view`):
`Route::post('/admin/submissions/{submission}/mark', [SubmissionMarkController::class, 'toggle'])->name('admin.submission.mark');`

- [ ] **Step 5: Test laufen lassen, Erfolg bestätigen**

Run: `php artisan test tests/Feature/SubmissionMarkTest.php`
Expected: PASS

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/SubmissionMarkController.php routes/web.php tests/Feature/SubmissionMarkTest.php
git commit -m "feat: add submission mark toggle endpoint"
```

---

### Task 3: Markiert-Filter in der Übersicht

**Files:**
- Modify: `app/Http/Controllers/SubmissionController.php` (`getAdminSubmissionView`)
- Test: `tests/Feature/SubmissionFilterTest.php`

**Interfaces:**
- Consumes: `Submission::activeMarks()` (Task 1).
- Produces: Query-Parameter `marked` mit Werten `any` (von irgendjemandem markiert) und `mine` (nur eigene Markierungen); fehlt der Parameter, keine Filterung nach Markierung.

- [ ] **Step 1: Fehlschlagenden Feature-Test schreiben**

```php
public function test_marked_any_filter_shows_only_submissions_with_active_mark(): void
{
    $admin = $this->adminWithSubmissionsAccess();
    $other = User::factory()->create();
    $marked = Submission::create(['title' => 'Markiert', 'text' => 'x']);
    $unmarked = Submission::create(['title' => 'Unmarkiert', 'text' => 'x']);
    SubmissionMark::toggleFor($marked, $other);

    $response = $this->actingAs($admin)->get('/admin/submissions?marked=any');

    $response->assertOk()->assertSee('Markiert')->assertDontSee('Unmarkiert');
}

public function test_marked_mine_filter_shows_only_own_marks(): void
{
    $admin = $this->adminWithSubmissionsAccess();
    $other = User::factory()->create();
    $mine = Submission::create(['title' => 'Meine', 'text' => 'x']);
    $theirs = Submission::create(['title' => 'Fremde', 'text' => 'x']);
    SubmissionMark::toggleFor($mine, $admin);
    SubmissionMark::toggleFor($theirs, $other);

    $response = $this->actingAs($admin)->get('/admin/submissions?marked=mine');

    $response->assertOk()->assertSee('Meine')->assertDontSee('Fremde');
}
```

(`adminWithSubmissionsAccess()` wie in Task 2 — in eine gemeinsame Testdatei oder per Trait teilen, falls bereits vorhanden; ansonsten lokal duplizieren, wie es die bestehenden Admin-Tests bereits tun.)

- [ ] **Step 2: Test laufen lassen, Fehlschlag bestätigen**

Run: `php artisan test tests/Feature/SubmissionFilterTest.php`
Expected: FAIL (Filter wird noch ignoriert, beide Submissions werden angezeigt).

- [ ] **Step 3: Filter in `getAdminSubmissionView` ergänzen**

Nach dem bestehenden `meeting_group_id`-Filter-Block: wenn `$request->input('marked') === 'any'`, `$query->whereHas('activeMarks')`; wenn `=== 'mine'`, `$query->whereHas('activeMarks', fn ($q) => $q->where('user_id', auth()->id()))`.

- [ ] **Step 4: Test laufen lassen, Erfolg bestätigen**

Run: `php artisan test tests/Feature/SubmissionFilterTest.php`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers/SubmissionController.php tests/Feature/SubmissionFilterTest.php
git commit -m "feat: add marked/mine filter to submissions overview"
```

---

### Task 4: Kommentar-Screen (vollflächige Seite)

**Files:**
- Create: `app/Http/Controllers/SubmissionCommentController.php`
- Create: `resources/views/admin/submission-comments.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/SubmissionCommentTest.php`

**Interfaces:**
- Consumes: `Submission::comments()`, `SubmissionCommentView::markViewed()` (Task 1).
- Produces: Routes `admin.submission.comments.index` (`GET /admin/submissions/{submission}/comments`), `admin.submission.comments.store` (`POST` gleiche URL), `admin.submission.comments.destroy` (`DELETE /admin/submissions/{submission}/comments/{comment}`).
- Produces: View erhält `$submission`, `$comments` (chronologisch alt→neu, mit `user`), `$previousViewedAt` (`?Carbon`, für die "Neue Kommentare"-Trennlinie: jeder Kommentar mit `created_at > $previousViewedAt` gilt als neu; ist `$previousViewedAt` `null`, gilt kein Kommentar als "neu" beim allerersten Besuch).

- [ ] **Step 1: Fehlschlagenden Feature-Test schreiben**

```php
public function test_index_shows_comments_chronologically_with_date_and_time(): void
{
    $admin = $this->adminWithSubmissionsAccess();
    $submission = Submission::create(['title' => 't', 'text' => 'x']);
    $submission->comments()->create(['user_id' => $admin->id, 'body' => 'Erster Kommentar', 'created_at' => '2026-12-01 09:00:00']);
    $submission->comments()->create(['user_id' => $admin->id, 'body' => 'Zweiter Kommentar', 'created_at' => '2026-12-02 10:30:00']);

    $response = $this->actingAs($admin)->get(route('admin.submission.comments.index', $submission));

    $response->assertOk();
    $response->assertSeeInOrder(['Erster Kommentar', 'Zweiter Kommentar']);
    $response->assertSee('02.12.2026');
    $response->assertSee('10:30');
}

public function test_store_creates_comment_as_current_user(): void
{
    $admin = $this->adminWithSubmissionsAccess();
    $submission = Submission::create(['title' => 't', 'text' => 'x']);

    $this->actingAs($admin)
        ->post(route('admin.submission.comments.store', $submission), ['body' => 'Neuer Kommentar'])
        ->assertRedirect(route('admin.submission.comments.index', $submission));

    $this->assertDatabaseHas('submission_comments', [
        'submission_id' => $submission->id,
        'user_id' => $admin->id,
        'body' => 'Neuer Kommentar',
    ]);
}

public function test_only_author_can_delete_own_comment(): void
{
    $admin = $this->adminWithSubmissionsAccess();
    $otherAdmin = $this->adminWithSubmissionsAccess();
    $submission = Submission::create(['title' => 't', 'text' => 'x']);
    $comment = $submission->comments()->create(['user_id' => $admin->id, 'body' => 'x']);

    $this->actingAs($otherAdmin)
        ->delete(route('admin.submission.comments.destroy', [$submission, $comment]))
        ->assertForbidden();
    $this->assertNotNull($comment->fresh());

    $this->actingAs($admin)
        ->delete(route('admin.submission.comments.destroy', [$submission, $comment]))
        ->assertRedirect();
    $this->assertNull($comment->fresh());
}

public function test_comment_routes_require_submissions_module_access(): void
{
    $admin = User::factory()->create(['is_admin' => true]); // admin, but no 'submissions' module
    $submission = Submission::create(['title' => 't', 'text' => 'x']);

    $this->actingAs($admin)->get(route('admin.submission.comments.index', $submission))->assertForbidden();
    $this->actingAs($admin)->post(route('admin.submission.comments.store', $submission), ['body' => 'x'])->assertForbidden();
}

public function test_unread_divider_marks_comments_created_after_previous_visit(): void
{
    $admin = $this->adminWithSubmissionsAccess();
    $submission = Submission::create(['title' => 't', 'text' => 'x']);
    $submission->comments()->create(['user_id' => $admin->id, 'body' => 'Alt', 'created_at' => now()->subDay()]);

    // first visit: nothing is "new" yet, but it records a viewed_at
    $this->actingAs($admin)->get(route('admin.submission.comments.index', $submission))->assertOk();

    $submission->comments()->create(['user_id' => $admin->id, 'body' => 'Neu seit letztem Besuch']);

    $response = $this->actingAs($admin)->get(route('admin.submission.comments.index', $submission));
    $response->assertOk();
    $response->assertSeeInOrder(['Alt', 'Neue Kommentare', 'Neu seit letztem Besuch']);
}
```

(`adminWithSubmissionsAccess()` wie in Task 2 — lokal in dieser Testdatei duplizieren, analog zum bestehenden Muster in `AdminBookLoanTest`.)

- [ ] **Step 2: Test laufen lassen, Fehlschlag bestätigen**

Run: `php artisan test tests/Feature/SubmissionCommentTest.php`
Expected: FAIL (Routen existieren nicht).

- [ ] **Step 3: `SubmissionCommentController` implementieren**

`index(Submission $submission)`: `$previousViewedAt = SubmissionCommentView::markViewed($submission, auth()->user());`, `$comments = $submission->comments()->with('user')->get();`, View `admin.submission-comments` mit `compact('submission', 'comments', 'previousViewedAt')`.

`store(Request $request, Submission $submission)`: validiert `body` als `required|string|max:2000`, legt `$submission->comments()->create(['user_id' => auth()->id(), 'body' => $request->body])` an, redirect zu `admin.submission.comments.index`.

`destroy(Submission $submission, SubmissionComment $comment)`: `abort_if($comment->submission_id !== $submission->id, 404)`, `abort_unless($comment->user_id === auth()->id(), 403)`, `$comment->delete()`, redirect zu `admin.submission.comments.index`.

- [ ] **Step 4: Routen eintragen**

In derselben `admin.module:submissions`-Gruppe:
```
Route::get('/admin/submissions/{submission}/comments', [SubmissionCommentController::class, 'index'])->name('admin.submission.comments.index');
Route::post('/admin/submissions/{submission}/comments', [SubmissionCommentController::class, 'store'])->name('admin.submission.comments.store');
Route::delete('/admin/submissions/{submission}/comments/{comment}', [SubmissionCommentController::class, 'destroy'])->name('admin.submission.comments.destroy');
```

- [ ] **Step 5: View `resources/views/admin/submission-comments.blade.php` schreiben**

Vollflächige Seite (kein Modal): Zurück-Link zu `admin.submission.view` (gleiches Muster wie die anderen Admin-Unterseiten), Titel der Submission, Kommentarliste (`<x-avatar :user="$comment->user" />`, Name oder "Ehemaliger Nutzer" falls `user` `null`, `{{ $comment->created_at->format('d.m.Y H:i') }} Uhr`, Text), vor dem ersten Kommentar mit `created_at > $previousViewedAt` (nur wenn `$previousViewedAt` nicht `null` ist) eine Trennzeile mit dem Text "Neue Kommentare", darunter Lösch-Button (`DELETE admin.submission.comments.destroy`) nur wenn `$comment->user_id === auth()->id()`, am Ende ein Formular (`POST admin.submission.comments.store`) mit Textfeld + "Senden"-Button.

- [ ] **Step 6: Test laufen lassen, Erfolg bestätigen**

Run: `php artisan test tests/Feature/SubmissionCommentTest.php`
Expected: PASS

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/SubmissionCommentController.php resources/views/admin/submission-comments.blade.php routes/web.php tests/Feature/SubmissionCommentTest.php
git commit -m "feat: add full-page comment thread per submission"
```

---

### Task 5: Avatar-Stapel-Komponente (Markierer anzeigen)

**Files:**
- Create: `resources/views/components/marker-stack.blade.php`
- Test: `tests/Feature/MarkerStackComponentTest.php`

**Interfaces:**
- Consumes: eine Collection von `SubmissionMark`-Instanzen mit geladenem `user` (z. B. `$submission->activeMarks` aus Task 1/6).
- Produces: `<x-marker-stack :marks="$marks" />` — rendert nichts, wenn `$marks` leer ist; bis 3 Einträge als morphender Avatar-Stapel (Alpine `x-data="{ expanded: false }"`, Klick togglet), ab 4 Einträge als "ersten 3 + '+N'"-Stapel mit aufklappbarer Liste (Name + "seit <Datum>").

- [ ] **Step 1: Fehlschlagenden Test schreiben**

```php
public function test_marker_stack_renders_nothing_for_empty_marks(): void
{
    $html = \Illuminate\Support\Facades\Blade::render('<x-marker-stack :marks="$marks" />', ['marks' => collect()]);
    $this->assertSame('', trim($html));
}

public function test_marker_stack_lists_all_names_up_to_three(): void
{
    $users = User::factory()->count(2)->create();
    $marks = $users->map(fn ($u) => new SubmissionMark(['user_id' => $u->id]))->each(function ($m, $i) use ($users) {
        $m->created_at = now()->subHours($i); // set directly: not mass-assignable, and the overflow list needs a real timestamp to format
        $m->setRelation('user', $users[$i]);
    });

    $html = \Illuminate\Support\Facades\Blade::render('<x-marker-stack :marks="$marks" />', ['marks' => $marks]);

    foreach ($users as $user) {
        $this->assertStringContainsString($user->name, $html);
    }
}

public function test_marker_stack_shows_overflow_badge_above_three(): void
{
    $users = User::factory()->count(5)->create();
    $marks = $users->map(fn ($u) => new SubmissionMark(['user_id' => $u->id]))->each(function ($m, $i) use ($users) {
        $m->created_at = now()->subHours($i); // set directly: not mass-assignable, and the overflow list needs a real timestamp to format
        $m->setRelation('user', $users[$i]);
    });

    $html = \Illuminate\Support\Facades\Blade::render('<x-marker-stack :marks="$marks" />', ['marks' => $marks]);

    $this->assertStringContainsString('+2', $html);
}
```

Place in `tests/Feature/MarkerStackComponentTest.php` (benötigt `RefreshDatabase` wegen `User::factory()`).

- [ ] **Step 2: Test laufen lassen, Fehlschlag bestätigen**

Run: `php artisan test tests/Feature/MarkerStackComponentTest.php`
Expected: FAIL (Komponente existiert nicht).

- [ ] **Step 3: Komponente implementieren**

`@props(['marks'])`. Wenn `$marks->isEmpty()`, leeren String zurückgeben (`@if($marks->isNotEmpty()) ... @endif` um den gesamten Inhalt). Bis 3 Marks: `<div x-data="{ expanded: false }">`-Stapel mit `<x-avatar>` pro Mark, Klick auf den Stapel togglet `expanded`; bei `expanded` erscheint der Name (`$mark->user->name ?? 'Ehemaliger Nutzer'`) rechts neben jedem Avatar (CSS-Transition wie im abgestimmten Mockup: `max-width`/`opacity`/`margin-left`). Ab 4 Marks: erste 3 Avatare + `"+".($marks->count()-3)`-Kreis; Klick togglet eine untenstehende Liste mit Avatar + Name + `"seit ".$mark->created_at->format('d.m.Y')` pro Zeile.

- [ ] **Step 4: Test laufen lassen, Erfolg bestätigen**

Run: `php artisan test tests/Feature/MarkerStackComponentTest.php`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add resources/views/components/marker-stack.blade.php tests/Feature/MarkerStackComponentTest.php
git commit -m "feat: add marker-stack component for who-is-handling-this display"
```

---

### Task 6: Karten-Layout, Filter-Pillen & Aktionen-Leiste

**Files:**
- Create: `resources/views/components/submission-card.blade.php`
- Modify: `resources/views/admin/submission.blade.php`
- Modify: `app/Http/Controllers/SubmissionController.php` (`getAdminSubmissionView`: Eager-Loading + Unread-Daten)
- Test: `tests/Feature/SubmissionCardLayoutTest.php`

**Interfaces:**
- Consumes: `<x-marker-stack>` (Task 5), Routen aus Task 2/4, Filter aus Task 3.
- Produces: `<x-submission-card :submission="$submission" :last-viewed="$lastViewedMap[$submission->id] ?? null" />` — eine Karte mit Titel, Gruppen-Chip, Datum, Marker-Stapel, und den vier Aktionen Lesen/Markieren/Kommentare/Löschen.

- [ ] **Step 1: Fehlschlagenden Feature-Test schreiben**

```php
public function test_submissions_index_renders_cards_not_a_table(): void
{
    $admin = $this->adminWithSubmissionsAccess();
    Submission::create(['title' => 'Kartentest', 'text' => 'x']);

    $response = $this->actingAs($admin)->get('/admin/submissions');

    $response->assertOk();
    $response->assertDontSee('<table', false);
    $response->assertSee('Kartentest');
}

public function test_card_shows_mark_toggle_comment_count_and_unread_indicator(): void
{
    $admin = $this->adminWithSubmissionsAccess();
    $other = $this->adminWithSubmissionsAccess();
    $submission = Submission::create(['title' => 'Mit Kommentar', 'text' => 'x']);
    $submission->comments()->create(['user_id' => $other->id, 'body' => 'hi']);

    $response = $this->actingAs($admin)->get('/admin/submissions');

    $response->assertOk();
    $response->assertSee(route('admin.submission.mark', $submission), false);
    $response->assertSee(route('admin.submission.comments.index', $submission), false);
    $response->assertSee('1'); // comment count badge
}

public function test_filter_pills_for_marked_and_mine_are_present(): void
{
    $admin = $this->adminWithSubmissionsAccess();
    Submission::create(['title' => 'x', 'text' => 'x']);

    $response = $this->actingAs($admin)->get('/admin/submissions');

    $response->assertOk();
    $response->assertSee('marked=any', false);
    $response->assertSee('marked=mine', false);
}
```

(`adminWithSubmissionsAccess()` wie in Task 2 — lokal duplizieren.)

- [ ] **Step 2: Test laufen lassen, Fehlschlag bestätigen**

Run: `php artisan test tests/Feature/SubmissionCardLayoutTest.php`
Expected: FAIL (Seite zeigt noch die alte Tabelle).

- [ ] **Step 3: `getAdminSubmissionView` um Eager-Loading erweitern**

`$query->with('activeMarks.user')->withCount('comments')->withMax('comments', 'created_at')`. Nach dem Paginieren: `$lastViewedMap = SubmissionCommentView::where('user_id', auth()->id())->whereIn('submission_id', $submissions->pluck('id'))->pluck('viewed_at', 'submission_id');` an die View übergeben.

- [ ] **Step 4: `<x-submission-card>` implementieren**

`@props(['submission', 'lastViewed' => null])`. Zeigt Titel, Gruppen-Chip (wie bisher), Erstellungsdatum, `<x-marker-stack :marks="$submission->activeMarks" />`, und vier Aktionen:
- Lesen: bestehendes `<x-modals.information>` (unverändert, siehe Task 7 für die optionale Marker-Ergänzung darin).
- Markieren: `<form method="POST" action="{{ route('admin.submission.mark', $submission) }}">` mit Flaggen-SVG-Button, farblich hervorgehoben (`text-brand-600`/`dark:text-wine-400` o.ä.) wenn `$submission->isMarkedBy(auth()->user())`.
- Kommentare: `<a href="{{ route('admin.submission.comments.index', $submission) }}">` mit Sprechblasen-SVG + `{{ $submission->comments_count }}`; zusätzlicher kleiner Punkt/Indikator, wenn `$submission->comments_max_created_at` neuer ist als `$lastViewed` (oder `$lastViewed` `null` ist und mindestens ein Kommentar existiert).
- Löschen: bestehendes `<x-modals.delete-item>` (unverändert).

- [ ] **Step 5: `resources/views/admin/submission.blade.php` umbauen**

`<table>` durch ein responsives Grid von `<x-submission-card>` ersetzen (ein `@foreach($submissions as $submission)` über eine Karten-Liste, kein `<table>`-Tag mehr). Über der Liste drei Filter-Pillen/Links, die den bestehenden GET-Filtern `search`/`meeting_group_id` das zusätzliche Query-Argument `marked=any` bzw. `marked=mine` hinzufügen (dritte Pille "Alle" ohne `marked`-Parameter), unter Beibehaltung der aktuell gesetzten anderen Filter.

- [ ] **Step 6: Test laufen lassen, Erfolg bestätigen**

Run: `php artisan test tests/Feature/SubmissionCardLayoutTest.php`
Expected: PASS

- [ ] **Step 7: Vollen Testlauf der Submission-Suite ausführen**

Run: `php artisan test --filter=Submission`
Expected: alle Tests aus Task 1–6 PASS.

- [ ] **Step 8: Commit**

```bash
git add resources/views/components/submission-card.blade.php resources/views/admin/submission.blade.php app/Http/Controllers/SubmissionController.php tests/Feature/SubmissionCardLayoutTest.php
git commit -m "feat: replace submissions table with card layout, mark/comment actions and filter pills"
```

---

### Task 7: Marker-Anzeige auch im "Lesen"-Detail

**Files:**
- Modify: `resources/views/components/modals/information.blade.php`
- Modify: `resources/views/components/submission-card.blade.php`
- Test: `tests/Feature/InformationModalMarkerSlotTest.php`

**Interfaces:**
- Consumes: `<x-marker-stack>` (Task 5).
- Produces: `<x-modals.information>` akzeptiert weiterhin `id`/`title`/`text` und rendert zusätzlich optionalen Default-Slot-Inhalt unterhalb des Texts; ohne übergebenen Slot bleibt die Ausgabe unverändert (Rückwärtskompatibilität für andere künftige Nutzungen).

- [ ] **Step 1: Fehlschlagenden Test schreiben**

```php
public function test_information_modal_renders_slot_content_when_given(): void
{
    $html = \Illuminate\Support\Facades\Blade::render(
        '<x-modals.information id="1" title="t" text="x"><span>MARKER_SLOT</span></x-modals.information>'
    );

    $this->assertStringContainsString('MARKER_SLOT', $html);
}

public function test_information_modal_without_slot_renders_as_before(): void
{
    $html = view('components.modals.information', ['id' => 1, 'title' => 'x', 'text' => 'x'])->render();

    $this->assertStringContainsString('modal-fade', $html);
}

public function test_submission_card_passes_marker_stack_into_information_modal(): void
{
    $admin = $this->adminWithSubmissionsAccess();
    $submission = Submission::create(['title' => 'Mit Marker', 'text' => 'x']);
    SubmissionMark::toggleFor($submission, $admin);

    $response = $this->actingAs($admin)->get('/admin/submissions');

    $response->assertOk();
    // the marker-stack for this submission's active mark appears inside the page once,
    // and the information-modal id ties it to the right submission
    $response->assertSee("id=\"{$submission->id}\"", false);
    $response->assertSee($admin->name);
}
```

(`adminWithSubmissionsAccess()` wie in Task 2 — lokal duplizieren.)

- [ ] **Step 2: Test laufen lassen, Fehlschlag bestätigen**

Run: `php artisan test tests/Feature/InformationModalMarkerSlotTest.php`
Expected: FAIL (Slot wird noch nicht gerendert / Karte übergibt noch keinen Marker-Stapel).

- [ ] **Step 3: `information.blade.php` um optionalen Slot ergänzen**

Im Modal-Body, nach dem bestehenden `<p>{{ $text }}</p>`: `@if(trim((string) $slot) !== '')<div class="mt-4">{{ $slot }}</div>@endif`.

- [ ] **Step 4: `submission-card.blade.php` den Marker-Stapel als Slot übergeben**

```blade
<x-modals.information :id="$submission->id" :title="$submission->title" :text="$submission->text">
    <x-marker-stack :marks="$submission->activeMarks" />
</x-modals.information>
```

- [ ] **Step 5: Test laufen lassen, Erfolg bestätigen**

Run: `php artisan test tests/Feature/InformationModalMarkerSlotTest.php`
Expected: PASS

- [ ] **Step 6: Gesamte Submission-Testsuite + vollen Testlauf ausführen**

Run: `php artisan test`
Expected: alle Tests PASS (keine Regression in anderen Suiten, insbesondere `AnimationMarkupTest::test_flowbite_modals_have_fade_treatment`, das `components.modals.information` ohne Slot rendert).

- [ ] **Step 7: Commit**

```bash
git add resources/views/components/modals/information.blade.php resources/views/components/submission-card.blade.php tests/Feature/InformationModalMarkerSlotTest.php
git commit -m "feat: show marker-stack inside the submission read-detail modal"
```
