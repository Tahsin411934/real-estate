<?php

namespace Modules\DemoData\Tests\Feature;

use Modules\AccessControl\Models\User;
use Modules\DemoData\Database\Seeders\ProfessionalDemoSeeder;
use Modules\Projects\Services\PropertyPricing;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProfessionalDemoResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_decimal_pricing_is_exact_and_rejects_overflow(): void
    {
        $this->assertSame('9425000.00',PropertyPricing::total('1450','6500'));
        $this->assertSame('3.13',PropertyPricing::total('1.25','2.50'));
        $this->assertSame('0.00',PropertyPricing::total('1250','0'));
        $this->expectException(ValidationException::class);
        PropertyPricing::total('9999999999.99','9999999999.99');
    }

    public function test_rebuild_preserves_projects_images_and_balances_demo_ledgers(): void
    {
        Schema::create('activity_logs',function(Blueprint $t){
            $t->id();$t->unsignedBigInteger('actor_user_id')->nullable();$t->unsignedBigInteger('project_id')->nullable();
            $t->string('action');$t->string('subject_type');$t->unsignedBigInteger('subject_id')->nullable();$t->json('metadata')->nullable();$t->timestamp('occurred_at')->useCurrent();
        });
        $project=DB::table('projects')->insertGetId(['code'=>'KEEP-1','name'=>'Preserved Project','slug'=>'preserved-project','status'=>'active']);
        DB::table('project_images')->insert(['project_id'=>$project,'path'=>'keep-original.webp','is_cover'=>true]);
        $before=DB::table('projects')->where('id',$project)->first();
        User::factory()->create(['email'=>'old@example.test']);
        DB::table('contact_messages')->insert(['name'=>'Old enquiry','phone'=>'01000000000','created_at'=>now(),'updated_at'=>now()]);
        $result=app(ProfessionalDemoSeeder::class)->run('DemoAdminPassword123');
        $this->assertEquals($before,DB::table('projects')->where('id',$project)->first());
        $this->assertDatabaseHas('project_images',['path'=>'keep-original.webp']);
        $this->assertDatabaseMissing('users',['email'=>'old@example.test']);
        $this->assertDatabaseMissing('contact_messages',['name'=>'Old enquiry']);
        $this->assertDatabaseCount('contact_messages',1);
        $this->assertTrue(Hash::check('DemoAdminPassword123',User::where('email','superadmin@gmail.com')->first()->password));
        $this->assertSame(12,$result['flats']);$this->assertSame(4,$result['members']);$this->assertSame(2,$result['agreements']);
        foreach(DB::table('properties')->where('type','flat')->get() as $flat) $this->assertSame(PropertyPricing::total((string)$flat->area_sqft,(string)$flat->price_per_sqft),number_format((float)$flat->asking_price,2,'.',''));
        foreach(DB::table('property_sales')->get() as $sale){
            $this->assertEquals($sale->sale_price,DB::table('sale_installments')->where('sale_id',$sale->id)->sum('amount'));
            $net=DB::table('sale_payments as p')->where('p.sale_id',$sale->id)->whereNotExists(fn($q)=>$q->selectRaw('1')->from('sale_payment_reversals as r')->whereColumn('r.payment_id','p.id'))->sum('p.amount');
            $this->assertEquals($net,DB::table('sale_installments')->where('sale_id',$sale->id)->sum('paid_amount'));
        }
        $this->assertDatabaseCount('unit_allotments',2);
        $this->assertDatabaseCount('sale_payment_reversals',1);
        $this->assertDatabaseHas('property_bookings',['status'=>'cancelled']);
    }
}
