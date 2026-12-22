<?php

namespace Tests\Feature;

use App\Models\MeetingGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MeetingGroupScheduleStylingTest extends TestCase
{
    use RefreshDatabase;

    public function test_groups_without_a_fixed_weekday_use_the_same_card_styling_as_weekday_entries(): void
    {
        // Issue #39: "Ohne festen Wochentag" cards used the neutral glass
        // container styling instead of the brand-colored card styling used
        // for every weekday entry, making the same kind of data look like
        // two different types.
        MeetingGroup::create([
            'name' => 'Lesekreis',
            'description' => 'Monatlicher Lesekreis',
            'weekday' => null,
            'time' => '18:00',
            'is_public' => true,
        ]);

        $response = $this->get(route('schedule.index'));

        $response->assertOk();
        $response->assertSee('rounded-2xl bg-brand-50 dark:bg-wine-900/30 border border-brand-100 dark:border-wine-900 p-4', false);
    }
}
