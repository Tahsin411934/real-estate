<?php

namespace Modules\Members\Services;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MemberEnrollment
{
    public const SUCCESS = 'Thank you for your interest in BuildSelf. Our team will review your details and contact you about membership and portal access.';
    public const INTERESTS = ['apartment' => 'Apartment / flat', 'land' => 'Land / plot', 'undecided' => 'I would like guidance'];
    public const BUDGETS = ['under-50' => 'Below ৳50 lakh', '50-100' => '৳50 lakh – ৳1 crore', '100-200' => '৳1 crore – ৳2 crore', 'over-200' => 'Above ৳2 crore', 'discuss' => 'Prefer to discuss'];

    public function submit(array $data): void
    {
        try {
            DB::transaction(function () use ($data) {
                // Never overwrite an existing member or disclose whether an email/phone is registered.
                $variants = [$data['phone'], '+88'.$data['phone'], '88'.$data['phone']];
                if (DB::table('member_profiles')->where('contact_email', $data['contact_email'])->orWhereIn('phone', $variants)->exists()
                    || DB::table('users')->where('email', $data['contact_email'])->exists()) return;

                $member = DB::table('member_profiles')->insertGetId([
                    'project_id' => !empty($data['preferred_project_id']) && DB::table('project_subscriptions')->where('project_id',$data['preferred_project_id'])->exists() ? $data['preferred_project_id'] : null,
                    'member_code' => 'MB-'.Str::upper((string) Str::ulid()), 'full_name' => $data['full_name'],
                    'phone' => $data['phone'], 'contact_email' => $data['contact_email'], 'address' => $data['address'],
                    'status' => 'inactive', 'user_id' => null, 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('member_applications')->insert([
                    'member_profile_id' => $member, 'phone' => $data['phone'], 'contact_email' => $data['contact_email'],
                    'occupation' => $data['occupation'] ?? null, 'city' => $data['city'],
                    'preferred_project_id' => $data['preferred_project_id'] ?? null,
                    'property_interest' => $data['property_interest'], 'budget_range' => $data['budget_range'] ?? null,
                    'message' => $data['message'] ?? null, 'status' => 'pending', 'consented_at' => now(), 'submitted_at' => now(),
                ]);
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            // A concurrent duplicate application rolls back both inserts.
            if (!DB::table('member_applications')->where('phone', $data['phone'])->orWhere('contact_email', $data['contact_email'])->exists()) throw $exception;
        }
    }
}
