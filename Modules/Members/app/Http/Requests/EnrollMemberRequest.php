<?php

namespace Modules\Members\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Members\Services\MemberEnrollment;

class EnrollMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $changes = [];
        if (is_string($this->phone)) {
            $phone = preg_replace('/[\s()-]/', '', $this->phone);
            if (str_starts_with($phone, '+880')) $phone = '0'.substr($phone, 4);
            elseif (str_starts_with($phone, '880')) $phone = '0'.substr($phone, 3);
            $changes['phone'] = $phone;
        }
        if (is_string($this->contact_email)) $changes['contact_email'] = Str::lower(trim($this->contact_email));
        $this->merge($changes);
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'min:2', 'max:160'],
            'phone' => ['required', 'string', 'regex:/^01[3-9][0-9]{8}$/D'],
            'contact_email' => ['required', 'email', 'max:254'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'preferred_project_id' => ['nullable', 'integer', Rule::exists('projects', 'id')->where(fn ($q) => $q
                ->where('published_at', '<=', now()->utc())->whereIn('status', ['active', 'upcoming', 'completed']))],
            'property_interest' => ['required', Rule::in(array_keys(MemberEnrollment::INTERESTS))],
            'budget_range' => ['nullable', Rule::in(array_keys(MemberEnrollment::BUDGETS))],
            'message' => ['nullable', 'string', 'max:1500'],
            'consent' => ['required', 'accepted'],
            'company_website' => ['nullable', 'string', 'max:0'],
        ];
    }

    public function messages(): array
    {
        return ['phone.regex' => 'Enter a valid Bangladesh mobile number, for example 01711 796046.',
            'consent.accepted' => 'Please agree to be contacted about your membership application.'];
    }
}
