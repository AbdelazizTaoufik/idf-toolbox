<?php

namespace Tests\Feature;

use App\Models\AdminModule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCrossLinkTabsTest extends TestCase
{
    use RefreshDatabase;

    private function adminWithAllModules(): User
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $admin->adminModules()->attach(AdminModule::whereIn('key', [
            AdminModule::USERS,
            AdminModule::SUBMISSIONS,
            AdminModule::MEETING_GROUPS,
            AdminModule::BOOK_LOANS,
        ])->get());

        return $admin;
    }

    public function test_every_admin_subpage_links_to_every_other_unlocked_module(): void
    {
        // Issue #48: the only way to move between e.g. Benutzerverwaltung
        // and Bücherverleih was to go back to the admin hub first.
        $admin = $this->adminWithAllModules();

        $pages = [
            '/admin/users',
            '/admin/submissions',
            '/admin/meeting-groups',
            '/admin/book-loans',
            '/admin/book-loans/history',
        ];

        foreach ($pages as $page) {
            $response = $this->actingAs($admin)->get($page);

            $response->assertOk();
            $response->assertSee(route('admin.users.index'), false);
            $response->assertSee(route('admin.submission.view'), false);
            $response->assertSee(route('meeting-groups.index'), false);
            $response->assertSee(route('admin.book-loans.index'), false);
        }
    }

    public function test_admin_tabs_only_show_modules_the_admin_has_access_to(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $admin->adminModules()->attach(AdminModule::where('key', AdminModule::SUBMISSIONS)->firstOrFail());

        $response = $this->actingAs($admin)->get('/admin/submissions');

        $response->assertOk();
        $response->assertSee(route('admin.submission.view'), false);
        $response->assertDontSee(route('admin.users.index'), false);
        $response->assertDontSee(route('meeting-groups.index'), false);
        $response->assertDontSee(route('admin.book-loans.index'), false);
    }

    public function test_admin_tabs_highlight_the_active_module(): void
    {
        $admin = $this->adminWithAllModules();

        $response = $this->actingAs($admin)->get('/admin/users');

        $response->assertOk();
        $this->assertMatchesRegularExpression(
            '/href="'.preg_quote(route('admin.users.index'), '/').'"\s+class="[^"]*bg-red-500[^"]*"/',
            $response->getContent()
        );
    }
}
