<?php

namespace Modules\Members\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\AccessControl\Models\User;
use Modules\Members\Services\MemberEnrollment;
use Tests\TestCase;

class MemberEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private function details(array $changes = []): array
    {
        return array_replace([
            'full_name' => 'Nadia Rahman', 'phone' => '+880 1712-345678', 'contact_email' => 'Nadia@Example.test',
            'occupation' => 'Architect', 'address' => 'Road 4, Khulshi', 'city' => 'Chattogram',
            'property_interest' => 'apartment', 'budget_range' => '50-100', 'message' => 'Looking for a family apartment.', 'consent' => 1,
        ], $changes);
    }

    private function office(array $permissions = ['admin.access', 'members.view', 'members.manage']): User
    {
        if (!Schema::hasTable('activity_logs')) Schema::create('activity_logs', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('actor_user_id'); $t->string('action'); $t->string('subject_type'); $t->unsignedBigInteger('subject_id');
        });
        $admin = User::factory()->create();
        $role = DB::table('roles')->insertGetId(['code' => 'enrollment-'.$admin->id, 'name' => 'Membership office', 'scope' => 'global']);
        foreach (array_unique([...$permissions,'access.manage']) as $permission) DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => DB::table('permissions')->where('code', $permission)->value('id')]);
        DB::table('user_global_roles')->insert(['user_id' => $admin->id, 'role_id' => $role, 'role_scope' => 'global']);
        $this->actingAs($admin);
        return $admin;
    }

    public function test_guest_can_open_detailed_membership_page_from_public_navigation(): void
    {
        $this->get('/join')->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Your membership application')->assertSee('What happens next?')->assertSee('name="consent"', false)
            ->assertDontSee('name="password"', false);
        $this->get('/about')->assertOk()->assertSee('Become a Member')->assertSee(route('members.join'));
    }

    public function test_application_creates_an_inactive_member_without_login_or_roles_and_normalizes_contact_details(): void
    {
        $this->postJson('/join', $this->details() + ['status' => 'active', 'user_id' => 99, 'password' => 'Unwanted-password123', 'roles' => [1]])
            ->assertCreated()->assertJsonPath('message', MemberEnrollment::SUCCESS);
        $this->assertGuest();
        $this->assertDatabaseHas('member_profiles', ['full_name' => 'Nadia Rahman', 'contact_email' => 'nadia@example.test',
            'phone' => '01712345678', 'status' => 'inactive', 'user_id' => null]);
        $this->assertDatabaseHas('member_applications', ['status' => 'pending', 'city' => 'Chattogram', 'occupation' => 'Architect']);
        $application = DB::table('member_applications')->first();
        $this->assertNotNull($application->consented_at);
        $this->assertNull($application->reviewed_at);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('user_global_roles', 0);
        $this->assertDatabaseCount('user_project_roles', 0);
    }

    public function test_duplicate_contact_details_get_the_same_acknowledgement_without_overwriting_a_member(): void
    {
        $first = $this->postJson('/join', $this->details())->assertCreated()->json();
        $second = $this->postJson('/join', $this->details(['full_name' => 'Altered Name', 'phone' => '01799999999']))->assertCreated()->json();
        $third = $this->postJson('/join', $this->details(['contact_email' => 'different@example.test', 'phone' => '8801712345678']))->assertCreated()->json();
        $this->assertSame($first, $second); $this->assertSame($first, $third);
        $this->assertDatabaseCount('member_profiles', 1); $this->assertDatabaseCount('member_applications', 1);
        $this->assertDatabaseHas('member_profiles', ['full_name' => 'Nadia Rahman', 'phone' => '01712345678']);
    }

    public function test_existing_office_members_and_login_accounts_are_not_replaced_or_linked(): void
    {
        User::factory()->create(['email' => 'nadia@example.test']);
        $this->postJson('/join', $this->details())->assertCreated();
        $this->assertDatabaseCount('member_profiles', 0);
        DB::table('member_profiles')->insert(['member_code' => 'OFFICE-1', 'full_name' => 'Existing member', 'phone' => '+8801712345678', 'status' => 'active']);
        $this->postJson('/join', $this->details(['contact_email' => 'another@example.test']))->assertCreated();
        $this->assertDatabaseCount('member_profiles', 1); $this->assertDatabaseCount('member_applications', 0);
        $this->assertDatabaseHas('member_profiles', ['full_name' => 'Existing member', 'status' => 'active', 'user_id' => null]);
    }

    public function test_validation_consent_honeypot_project_visibility_and_rate_limit(): void
    {
        $this->postJson('/join', $this->details(['phone' => '123', 'contact_email' => 'bad', 'consent' => 0]))->assertUnprocessable()->assertJsonValidationErrors(['phone', 'contact_email', 'consent']);
        $this->postJson('/join', $this->details(['company_website' => 'spam.test']))->assertUnprocessable();
        $project = DB::table('projects')->insertGetId(['code' => 'PRIVATE', 'name' => 'Private project', 'slug' => 'private']);
        $this->postJson('/join', $this->details(['preferred_project_id' => $project]))->assertUnprocessable()->assertJsonValidationErrors('preferred_project_id');
        $this->get('/join')->assertDontSee('Private project');
        $this->assertDatabaseCount('member_profiles', 0);
        $this->postJson('/join', $this->details(['property_interest' => 'invalid']))->assertUnprocessable();
        $this->postJson('/join', $this->details(['message' => str_repeat('x', 1501)]))->assertUnprocessable();
        $this->postJson('/join', $this->details())->assertStatus(429);
    }

    public function test_normal_post_has_a_success_fallback_without_redirecting_to_login(): void
    {
        $this->post('/join', $this->details())->assertRedirect(route('members.join'))->assertSessionHas('enrollment_success', MemberEnrollment::SUCCESS);
        $this->get('/join')->assertOk()->assertSee('Thank you for reaching out.');
        $this->assertGuest();
    }

    public function test_admin_can_review_approve_then_assign_portal_access_as_a_separate_action(): void
    {
        $this->postJson('/join', $this->details())->assertCreated();
        $member = DB::table('member_profiles')->first(); $admin = $this->office();
        $this->get('/admin/members?applications=pending')->assertOk()->assertSee('Pending (1)');
        $this->getJson('/admin/members/data?applications=pending&draw=1')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.application_status', 'pending');
        $this->get('/admin/members/'.$member->id)->assertOk()->assertSee('Approve membership')->assertDontSee('Create Portal Login');
        $credentials = ['password' => 'Member-password-123', 'password_confirmation' => 'Member-password-123'];
        $this->post('/admin/members/'.$member->id.'/credentials', $credentials)->assertSessionHasErrors('portal');
        $this->assertDatabaseCount('users', 1);
        $this->post('/admin/members/'.$member->id.'/review', ['decision' => 'approved', 'review_note' => 'Contact verified'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('member_applications', ['status' => 'approved', 'reviewed_by_user_id' => $admin->id]);
        $this->assertDatabaseHas('member_profiles', ['id' => $member->id, 'status' => 'active', 'user_id' => null]);
        $this->get('/admin/members/'.$member->id)->assertOk()->assertSee('Create Portal Login')->assertSee('Contact verified');
        $this->post('/admin/members/'.$member->id.'/credentials', $credentials)->assertSessionHasNoErrors();
        $user = User::where('email', 'nadia@example.test')->firstOrFail();
        $this->assertSame('active', $user->member_portal_status);
        $this->assertDatabaseHas('member_profiles', ['id' => $member->id, 'user_id' => $user->id]);
        $this->assertDatabaseCount('user_global_roles', 1);
        $this->assertDatabaseHas('activity_logs', ['subject_id' => $member->id, 'action' => 'member.application.approved']);
        $this->getJson('/admin/members/data?applications=pending&draw=1')->assertJsonCount(0, 'data');
        $this->postJson('/admin/members/'.$member->id.'/review', ['decision' => 'rejected', 'review_note' => 'Stale decision'])->assertConflict();
    }

    public function test_rejection_requires_a_note_and_blocks_activation_or_credentials(): void
    {
        $this->postJson('/join', $this->details())->assertCreated();
        $member = DB::table('member_profiles')->first(); $this->office();
        $this->postJson('/admin/members/'.$member->id.'/review', ['decision' => 'rejected'])->assertUnprocessable()->assertJsonValidationErrors('review_note');
        $this->post('/admin/members/'.$member->id.'/review', ['decision' => 'rejected', 'review_note' => 'Unable to verify details'])->assertSessionHasNoErrors();
        $this->get('/admin/members/'.$member->id)->assertOk()->assertSee('Unable to verify details')->assertDontSee('Create Portal Login');
        $edit = $this->getJson('/admin/members/'.$member->id.'/edit')->json();
        $this->patchJson('/admin/members/'.$member->id, ['full_name' => $member->full_name, 'phone' => $member->phone,
            'contact_email' => $member->contact_email, 'status' => 'active', 'version' => $edit['version']])->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->post('/admin/members/'.$member->id.'/credentials', ['password' => 'Member-password-123', 'password_confirmation' => 'Member-password-123'])->assertSessionHasErrors('portal');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_guest_and_read_only_staff_cannot_review_and_public_pages_do_not_disclose_private_applications(): void
    {
        $this->postJson('/join', $this->details())->assertCreated(); $member = DB::table('member_profiles')->first();
        $this->get('/admin/members/'.$member->id)->assertRedirect(route('login'));
        $this->post('/admin/members/'.$member->id.'/review', ['decision' => 'approved'])->assertRedirect(route('login'));
        $this->get('/join')->assertDontSee('nadia@example.test')->assertDontSee('Nadia Rahman');
        $this->office(['admin.access', 'members.view']);
        $this->get('/admin/members/'.$member->id)->assertOk()->assertDontSee('Approve membership');
        $this->postJson('/admin/members/'.$member->id.'/review', ['decision' => 'approved'])->assertForbidden();
    }
}
