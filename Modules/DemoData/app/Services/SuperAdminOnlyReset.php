<?php

namespace Modules\DemoData\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Modules\AccessControl\Models\User;
use RuntimeException;

class SuperAdminOnlyReset
{
    public function run(string $email,string $password): User
    {
        $email=strtolower(trim($email));
        Validator::make(compact('email','password'),['email'=>'required|email|max:255','password'=>'required|string|min:12'])->validate();
        if(DB::table('permissions')->whereIn('code',['admin.access','access.manage'])->count()!==2)throw new RuntimeException('Required administrator permissions are missing. Reset stopped before deleting data.');
        $tables=collect(Schema::getTables());
        if(DB::getDriverName()==='mysql' && $tables->contains(fn($table)=>strtolower($table['engine'] ?? '')!=='innodb'))throw new RuntimeException('Reset requires transactional InnoDB tables.');
        $remaining=$tables->pluck('name')->reject(fn($name)=>in_array($name,['migrations','permissions'],true))->values()->all();
        $references=[];
        foreach($remaining as $table)$references[$table]=array_column(Schema::getForeignKeys($table),'foreign_table');
        $order=[];
        // Delete children before parents with foreign-key enforcement left enabled.
        while($remaining) {
            $leaves=array_values(array_filter($remaining,function ($candidate) use ($remaining,$references) {
                foreach($remaining as $child)if(in_array($candidate,$references[$child],true))return false;
                return true;
            }));
            if(!$leaves)throw new RuntimeException('A foreign-key cycle requires review before reset. No rows were deleted.');
            $order=[...$order,...$leaves];$remaining=array_values(array_diff($remaining,$leaves));
        }
        return DB::transaction(function () use ($email,$password,$order) {
            foreach($order as $table)DB::table($table)->delete();
            $user=new User(['name'=>'Main Super Admin','email'=>$email,'password'=>Hash::make($password)]);
            $user->forceFill(['email_verified_at'=>now(),'account_active'=>true,'member_portal_status'=>'active'])->save();
            $role=DB::table('roles')->insertGetId(['code'=>'administrator','name'=>'Main Super Admin','scope'=>'global','project_id'=>null,'is_protected'=>true]);
            foreach(DB::table('permissions')->pluck('id') as $permission)DB::table('role_permissions')->insert(['role_id'=>$role,'permission_id'=>$permission]);
            DB::table('user_global_roles')->insert(['user_id'=>$user->id,'role_id'=>$role,'role_scope'=>'global','assigned_at'=>now()]);
            foreach($order as $table) {
                if(in_array($table,['users','roles','role_permissions','user_global_roles'],true))continue;
                if(DB::table($table)->exists())throw new RuntimeException('Reset verification failed for '.$table);
            }
            if(DB::table('users')->count()!==1 || DB::table('roles')->count()!==1)throw new RuntimeException('Reset did not leave exactly one administrator.');
            return $user;
        },3);
    }
}
