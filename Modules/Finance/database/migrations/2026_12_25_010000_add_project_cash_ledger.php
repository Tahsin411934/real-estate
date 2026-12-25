<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $t) {
            $t->unsignedBigInteger('budget_minor')->nullable();
            $t->string('site_store_location',180)->nullable();
        });
        Schema::create('project_cash_entries', function (Blueprint $t) {
            $t->id();$t->foreignId('project_id')->constrained()->restrictOnDelete();
            $t->uuid('request_key')->unique();$t->string('type',12);$t->string('category',40);
            $t->date('entry_on');$t->unsignedBigInteger('amount_minor');
            $t->string('party',160);$t->string('description',500);$t->string('reference',80);
            $t->foreignId('recorded_by_user_id')->constrained('users')->restrictOnDelete();
            $t->timestamps();$t->unique(['project_id','reference']);$t->index(['project_id','entry_on','type']);
        });
        foreach(['finance.view'=>'View project cash dashboard and transactions','finance.manage'=>'Record project cash transactions and budget'] as $code=>$name) {
            DB::table('permissions')->insertOrIgnore(compact('code','name'));
            $permission=DB::table('permissions')->where('code',$code)->value('id');
            $roles=DB::table('roles')->where(fn($q)=>$q->where('is_protected',true)->orWhereExists(fn($r)=>$r->selectRaw('1')->from('role_permissions as rp')->join('permissions as p','p.id','=','rp.permission_id')->whereColumn('rp.role_id','roles.id')->where('p.code','access.manage')))->pluck('id');
            foreach($roles as $role)DB::table('role_permissions')->insertOrIgnore(['role_id'=>$role,'permission_id'=>$permission]);
        }
    }
    public function down(): void { /* Financial history is retained. */ }
};
