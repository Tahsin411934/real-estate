<?php

namespace Modules\Members\Tests\Feature;

use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MemberPortalTest extends TestCase
{
    use RefreshDatabase;

    private function office(): User
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_user_id');
            $table->string('action');
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
        });
        $admin = User::factory()->create();
        Gate::before(fn ($user) => $user->id === $admin->id ? true : null);
        $access = $this->mock(AdminAccess::class);
        $access->shouldReceive('canEnter')->andReturn(false);
        $access->shouldReceive('hasGlobal')->andReturn(false);
        $access->shouldReceive('projectIds')->andReturn(null);
        $access->shouldReceive('visibleProjects')->andReturnUsing(fn () => DB::table('projects'));
        $this->actingAs($admin);
        return $admin;
    }

    private function member(array $overrides = []): int
    {
        return DB::table('member_profiles')->insertGetId($overrides + [
            'member_code' => 'MB-'.uniqid(), 'full_name' => 'Example Member',
            'phone' => '01700000000', 'contact_email' => 'member@example.test', 'status' => 'active',
        ]);
    }

    public function test_admin_sets_portal_password_from_the_member_form_without_sending_mail(): void
    {
        $this->office();
        Notification::fake();
        $this->get('/admin/members')->assertOk();
        $this->get('/admin/members/create')->assertRedirect(route('admin.members.index', ['create' => 1]));
        $response = $this->post('/admin/members', [
            'full_name' => 'New Member', 'phone' => '01700000001',
            'contact_email' => 'new@example.test', 'status' => 'active',
            'password' => 'Member-password-123', 'password_confirmation' => 'Member-password-123',
        ])->assertSessionHasNoErrors();
        $member = DB::table('member_profiles')->where('contact_email', 'new@example.test')->first();
        $response->assertRedirect(route('admin.members.show', $member->id));
        $this->get('/admin/members/'.$member->id)->assertOk()->assertSee('Property bookings')->assertSee('Installments');
        $edit = $this->getJson('/admin/members/'.$member->id.'/edit')->assertOk()->json();
        $this->patchJson('/admin/members/'.$member->id, [
            'full_name' => 'Edited Member', 'phone' => '01700000001',
            'contact_email' => 'new@example.test', 'status' => 'active', 'version' => $edit['version'],
        ])->assertOk()->assertJsonPath('message', 'Member saved.');
        $this->assertDatabaseHas('member_profiles', ['id' => $member->id, 'full_name' => 'Edited Member']);
        $user = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertSame('active', $user->member_portal_status);
        $this->assertTrue(Hash::check('Member-password-123', $user->password));
        $this->assertDatabaseHas('member_profiles', ['id' => $member->id, 'user_id' => $user->id]);
        Notification::assertNothingSent();
    }

    public function test_existing_accounts_require_an_explicit_reviewed_link(): void
    {
        $this->office();
        Notification::fake();
        $user = User::factory()->create(['email' => 'member@example.test']);
        $member = $this->member();
        $credentials = ['password' => 'Member-password-123', 'password_confirmation' => 'Member-password-123'];
        $this->post('/admin/members/'.$member.'/credentials', $credentials)->assertSessionHasErrors('contact_email');
        $this->assertDatabaseHas('member_profiles', ['id' => $member, 'user_id' => null]);
        $this->post('/admin/members/'.$member.'/credentials', $credentials + [
            'existing_user_email' => $user->email, 'confirm_link' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('member_profiles', ['id' => $member, 'user_id' => $user->id]);
    }

    public function test_admin_password_allows_login_and_suspension_blocks_existing_sessions(): void
    {
        $this->office();
        Notification::fake();
        $member = $this->member();
        $this->post('/admin/members/'.$member.'/credentials', [
            'password' => 'Example-password-123', 'password_confirmation' => 'Example-password-123',
        ])->assertSessionHasNoErrors();
        $user = User::where('email', 'member@example.test')->firstOrFail();
        $this->post('/logout');
        $this->assertSame('active', $user->fresh()->member_portal_status);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->post('/login', ['email' => $user->email, 'password' => 'Example-password-123'])->assertSessionHasNoErrors();
        $this->get('/dashboard')->assertOk()->assertSee('Member Portal');
        $user->forceFill(['member_portal_status' => 'suspended'])->save();
        $this->actingAs($user->fresh());
        $this->get('/dashboard')->assertForbidden();
        Notification::assertNothingSent();
    }

    public function test_portal_scopes_financial_records_and_excludes_reversed_payments(): void
    {
        $this->office();
        foreach ([
            'property_bookings' => ['customer_profile_id', 'property_id', 'project_id', 'booking_number', 'agreed_price', 'status', 'booked_at'],
            'property_sales' => ['booking_id', 'customer_profile_id', 'property_id', 'project_id', 'sale_number', 'sale_price'],
            'sale_installments' => ['sale_id', 'installment_number', 'due_date', 'amount', 'paid_amount'],
            'sale_payments' => ['sale_id', 'payment_number', 'amount', 'method', 'received_on'],
            'sale_payment_reversals' => ['payment_id'],
            'money_receipts' => ['payment_id', 'receipt_number', 'issued_at'],
        ] as $name => $columns) {
            if (Schema::hasTable($name)) continue;
            Schema::create($name, function (Blueprint $table) use ($columns) {
                $table->id();
                foreach ($columns as $column) $table->string($column)->nullable();
            });
        }
        $project = DB::table('projects')->insertGetId(['name' => 'Member project', 'code' => 'MEMBER-TEST', 'slug' => 'member-test']);
        $property = DB::table('properties')->insertGetId(['project_id' => $project, 'type' => 'land', 'code' => 'PLOT-MEMBER', 'area_sqft' => 2000]);
        $user = User::factory()->create();
        $user->forceFill(['member_portal_status' => 'active'])->save();
        $member = $this->member(['user_id' => $user->id, 'contact_email' => $user->email]);
        $other = $this->member(['contact_email' => 'other@example.test']);
        foreach ([$member => 'OWN', $other => 'OTHER-SECRET'] as $owner => $reference) {
            if ($owner === $other) {
                $property = DB::table('properties')->insertGetId(['project_id' => $project, 'type' => 'land', 'code' => 'PLOT-OTHER', 'area_sqft' => 2000]);
            }
            $bookingId = DB::table('property_bookings')->insertGetId([
                'customer_profile_id' => $owner, 'property_id' => $property, 'project_id' => $project,
                'booking_number' => $reference, 'agreed_price' => 1000, 'status' => 'sold', 'booked_at' => now(),
            ]);
            $sale = DB::table('property_sales')->insertGetId([
                'booking_id' => $bookingId,
                'customer_profile_id' => $owner, 'property_id' => $property, 'project_id' => $project,
                'sale_number' => $reference, 'sale_price' => 1000,
            ]);
            DB::table('sale_installments')->insert([
                'sale_id' => $sale, 'installment_number' => 1, 'due_date' => now()->subDay()->toDateString(), 'amount' => 500, 'paid_amount' => 300,
            ]);
            $payment = DB::table('sale_payments')->insertGetId([
                'sale_id' => $sale, 'payment_number' => $reference, 'amount' => 300, 'method' => 'cash', 'received_on' => now()->toDateString(),
            ]);
            $receipt = DB::table('money_receipts')->insertGetId(['payment_id' => $payment, 'receipt_number' => $reference, 'issued_at' => now()]);
            if ($owner === $other) $otherReceipt = $receipt;
            $reversed = DB::table('sale_payments')->insertGetId([
                'sale_id' => $sale, 'payment_number' => $reference.'-VOID', 'amount' => 100, 'method' => 'cash', 'received_on' => now()->toDateString(),
            ]);
            DB::table('sale_payment_reversals')->insert(['payment_id' => $reversed, 'reason' => 'Test reversal']);
        }
        $this->actingAs($user);
        $this->get('/dashboard')->assertOk()->assertSee('PLOT-MEMBER')->assertSee('700.00')->assertSee('300.00')->assertSee('200.00')->assertDontSee('OTHER-SECRET');
        $this->get('/member/receipts/'.$otherReceipt)->assertNotFound();
    }
}
