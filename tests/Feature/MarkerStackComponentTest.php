<?php

namespace Tests\Feature;

use App\Models\SubmissionMark;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class MarkerStackComponentTest extends TestCase
{
    use RefreshDatabase;

    public function test_marker_stack_renders_nothing_for_empty_marks(): void
    {
        $html = Blade::render('<x-marker-stack :marks="$marks" />', ['marks' => collect()]);
        $this->assertSame('', trim($html));
    }

    public function test_marker_stack_lists_all_names_up_to_three(): void
    {
        $users = User::factory()->count(2)->create();
        $marks = $users->map(fn ($u) => new SubmissionMark(['user_id' => $u->id]))->each(function ($m, $i) use ($users) {
            $m->created_at = now()->subHours($i); // set directly: not mass-assignable, and the overflow list needs a real timestamp to format
            $m->setRelation('user', $users[$i]);
        });

        $html = Blade::render('<x-marker-stack :marks="$marks" />', ['marks' => $marks]);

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

        $html = Blade::render('<x-marker-stack :marks="$marks" />', ['marks' => $marks]);

        $this->assertStringContainsString('+2', $html);
    }
}
