<?php

namespace Modules\Dashboard\Tests\Feature;

use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_requires_admin_access(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_dashboard_only_shows_permitted_project_and_inquiry_information(): void
    {
        $admin = User::factory()->create();
        Gate::define('access-admin', fn () => true);
        Gate::define('view-admin-projects', fn () => true);
        Gate::define('view-members', fn () => false);
        Gate::define('view-bookings', fn () => false);
        Gate::define('view-contact-messages', fn () => false);
        $access = $this->mock(AdminAccess::class);
        $access->shouldReceive('visibleProjects')->andReturnUsing(fn () => DB::table('projects')->whereRaw('1 = 0'));
        $access->shouldReceive('projectIds')->andReturn([]);
        $access->shouldReceive('hasGlobal')->andReturn(false);
        DB::table('contact_messages')->insert(['name' => 'Private Visitor', 'phone' => '01711796046', 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Project portfolio')->assertSee('No accessible projects yet.')
            ->assertDontSee('Private Visitor')->assertDontSee('Latest inquiries');
    }
}
