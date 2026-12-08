<?php

namespace Tests\Feature;

use App\Models\AdminModule;
use App\Models\MeetingGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminMeetingGroupSortingTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Clean slate for deterministic ordering assertions - rolled back after
        // the test by DatabaseTransactions, so seeded data is unaffected.
        MeetingGroup::query()->delete();
    }

    private function adminWithMeetingGroupsAccess(): User
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $admin->adminModules()->attach(AdminModule::where('key', AdminModule::MEETING_GROUPS)->firstOrFail());

        return $admin;
    }

    public function test_index_defaults_to_sorting_by_name_ascending()
    {
        $admin = $this->adminWithMeetingGroupsAccess();

        MeetingGroup::create(['name' => 'Zebra Gruppe']);
        MeetingGroup::create(['name' => 'Anfangs Gruppe']);

        $response = $this->actingAs($admin)->get('/admin/meeting-groups');

        $response->assertOk();
        $names = $response->viewData('meetingGroups')->pluck('name')->all();
        $this->assertSame(['Anfangs Gruppe', 'Zebra Gruppe'], $names);
    }

    public function test_sorting_by_name_descending()
    {
        $admin = $this->adminWithMeetingGroupsAccess();

        MeetingGroup::create(['name' => 'Anfangs Gruppe']);
        MeetingGroup::create(['name' => 'Zebra Gruppe']);

        $response = $this->actingAs($admin)->get('/admin/meeting-groups?sort=name&direction=desc');

        $response->assertOk();
        $names = $response->viewData('meetingGroups')->pluck('name')->all();
        $this->assertSame(['Zebra Gruppe', 'Anfangs Gruppe'], $names);
    }

    public function test_sorting_by_weekday_respects_calendar_order_not_alphabetical()
    {
        $admin = $this->adminWithMeetingGroupsAccess();

        MeetingGroup::create(['name' => 'A', 'weekday' => 'friday']);
        MeetingGroup::create(['name' => 'B', 'weekday' => 'monday']);
        MeetingGroup::create(['name' => 'C', 'weekday' => 'wednesday']);

        $response = $this->actingAs($admin)->get('/admin/meeting-groups?sort=weekday&direction=asc');

        $response->assertOk();
        $weekdays = $response->viewData('meetingGroups')->pluck('weekday')->all();
        $this->assertSame(['monday', 'wednesday', 'friday'], $weekdays);
    }

    public function test_sorting_by_time()
    {
        $admin = $this->adminWithMeetingGroupsAccess();

        MeetingGroup::create(['name' => 'Spät', 'time' => '20:00']);
        MeetingGroup::create(['name' => 'Früh', 'time' => '08:00']);

        $response = $this->actingAs($admin)->get('/admin/meeting-groups?sort=time&direction=asc');

        $response->assertOk();
        $names = $response->viewData('meetingGroups')->pluck('name')->all();
        $this->assertSame(['Früh', 'Spät'], $names);
    }

    public function test_sorting_by_is_public()
    {
        $admin = $this->adminWithMeetingGroupsAccess();

        MeetingGroup::create(['name' => 'Öffentlich', 'is_public' => true]);
        MeetingGroup::create(['name' => 'Privat', 'is_public' => false]);

        $response = $this->actingAs($admin)->get('/admin/meeting-groups?sort=is_public&direction=asc');

        $response->assertOk();
        $names = $response->viewData('meetingGroups')->pluck('name')->all();
        $this->assertSame(['Privat', 'Öffentlich'], $names);
    }

    public function test_invalid_sort_column_is_ignored_and_falls_back_to_name()
    {
        $admin = $this->adminWithMeetingGroupsAccess();

        MeetingGroup::create(['name' => 'Zebra Gruppe']);
        MeetingGroup::create(['name' => 'Anfangs Gruppe']);

        $response = $this->actingAs($admin)->get('/admin/meeting-groups?sort=description&direction=asc');

        $response->assertOk();
        $names = $response->viewData('meetingGroups')->pluck('name')->all();
        $this->assertSame(['Anfangs Gruppe', 'Zebra Gruppe'], $names);
    }

    public function test_sort_links_are_rendered_for_every_sortable_column()
    {
        $admin = $this->adminWithMeetingGroupsAccess();

        $response = $this->actingAs($admin)->get('/admin/meeting-groups');

        $response->assertOk();
        $response->assertSee('sort=name', false);
        $response->assertSee('sort=weekday', false);
        $response->assertSee('sort=time', false);
        $response->assertSee('sort=is_public', false);
    }
}
