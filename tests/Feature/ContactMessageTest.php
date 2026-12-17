<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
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
        Gate::before(fn ($user) => $user->id === $admin->id ? true : null);
        $this->actingAs($admin)->get(route('admin.contact-messages.index'))
            ->assertOk()->assertSee('Visitor')->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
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
