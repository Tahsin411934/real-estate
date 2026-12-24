<?php

namespace Modules\Sales\Tests\Feature;

use Modules\AccessControl\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ContactMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_ajax_submission_returns_json_without_redirecting(): void
    {
        $payload = ['name' => 'AJAX Visitor', 'phone' => '01711796046', 'message' => 'Project enquiry'];
        $this->postJson(route('website.contact.store'), $payload)
            ->assertCreated()->assertJsonStructure(['message'])->assertHeaderMissing('Location');
        $this->assertDatabaseHas('contact_messages', $payload);
    }

    public function test_ajax_validation_returns_field_errors_without_saving(): void
    {
        $this->postJson(route('website.contact.store'), ['name' => '', 'phone' => 'invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'phone']);
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_public_enquiry_is_validated_stored_and_acknowledged(): void
    {
        $payload = ['name' => 'Example Visitor', 'phone' => '01711796046', 'email' => 'visitor@example.com', 'message' => 'Please share project details.'];
        $this->post(route('website.contact.store'), $payload)
            ->assertRedirect(route('website.home').'#contact')->assertSessionHas('contact_success');
        $this->assertDatabaseHas('contact_messages', $payload);
    }

    public function test_invalid_enquiry_is_not_saved(): void
    {
        $this->post(route('website.contact.store'), ['name' => '', 'phone' => 'invalid', 'email' => 'bad'])
            ->assertSessionHasErrorsIn('contact', ['name', 'phone', 'email']);
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_optional_fields_can_be_omitted(): void
    {
        $this->post(route('website.contact.store'), ['name' => 'Visitor', 'phone' => '+8801711796046'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('contact_messages', ['name' => 'Visitor', 'email' => null, 'message' => null]);
    }

    public function test_guests_and_members_cannot_read_private_messages(): void
    {
        $this->get(route('admin.contact-messages.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('admin.contact-messages.index'))->assertForbidden();
    }

    public function test_authorized_admin_can_view_escaped_messages(): void
    {
        $this->post(route('website.contact.store'), ['name' => 'Visitor', 'phone' => '01711796046', 'message' => '<script>alert(1)</script>']);
        $admin = User::factory()->create();
        $role=DB::table('roles')->insertGetId(['code'=>'inquiry_root','name'=>'Inquiry root','scope'=>'global']);
        foreach(['admin.access','access.manage'] as $code)DB::table('role_permissions')->insert(['role_id'=>$role,'permission_id'=>DB::table('permissions')->where('code',$code)->value('id')]);
        DB::table('user_global_roles')->insert(['user_id'=>$admin->id,'role_id'=>$role,'role_scope'=>'global']);
        Gate::before(fn ($user) => $user->id === $admin->id ? true : null);
        $this->actingAs($admin)->get(route('admin.property-inquiries.index'))
            ->assertOk()->assertSee('Property Inquiries')->assertSee('property-inquiries-table');
        $response = $this->getJson(route('admin.property-inquiries.data', ['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertOk()->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.name', 'Visitor')
            ->assertJsonPath('data.0.message', '&lt;script&gt;alert(1)&lt;/script&gt;');
    }

    public function test_inquiry_table_data_is_private_and_searchable(): void
    {
        $this->getJson(route('admin.property-inquiries.data'))->assertUnauthorized();
        $member = User::factory()->create();
        $this->actingAs($member)->getJson(route('admin.property-inquiries.data'))->assertForbidden();
        $this->post(route('website.contact.store'), ['name' => 'Searchable Buyer', 'phone' => '01711796046']);
        Gate::before(fn ($user) => $user->id === $member->id ? true : null);
        $this->getJson(route('admin.property-inquiries.data', ['draw' => 2, 'start' => 0, 'length' => 10, 'search' => ['value' => 'missing-buyer'], 'columns' => [['data' => 'name', 'name' => 'contact_messages.name', 'searchable' => 'true', 'orderable' => 'true']]]))
            ->assertOk()->assertJsonPath('recordsFiltered', 0);
    }

    public function test_submissions_are_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('website.contact.store'), ['name' => 'Visitor', 'phone' => '01711796046'])->assertRedirect();
        }
        $this->post(route('website.contact.store'), ['name' => 'Visitor', 'phone' => '01711796046'])->assertStatus(429);
        $this->assertDatabaseCount('contact_messages', 5);
    }
}
