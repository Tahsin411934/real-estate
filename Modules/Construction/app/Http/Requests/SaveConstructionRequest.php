<?php

namespace Modules\Construction\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Construction\Services\ConstructionProgress;

class SaveConstructionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'project_id' => ['required', 'integer', 'min:1'], 'title' => ['required', 'string', 'max:180'],
            'is_published' => ['required', 'boolean'], 'lock_version' => [$this->route('record') ? 'required' : 'prohibited', 'integer', 'min:1'],
        ];
        if ($this->route('kind') === 'milestones') return $rules + [
            'stage' => ['required', Rule::in(array_keys(ConstructionProgress::STAGES))], 'description' => ['nullable', 'string', 'max:3000'],
            'starts_on' => ['nullable', 'date_format:Y-m-d'], 'target_on' => ['required', 'date_format:Y-m-d', ...($this->filled('starts_on') ? ['after_or_equal:starts_on'] : [])],
            'status' => ['required', Rule::in(array_keys(ConstructionProgress::STATUSES))], 'progress' => ['required', 'integer', 'between:0,100'],
            'completed_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Dhaka')->toDateString()],
        ];
        return $rules + [
            'milestone_id' => ['nullable', 'integer', 'min:1'], 'body' => ['required', 'string', 'max:4000'],
            'observed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Dhaka')->toDateString()],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072', 'dimensions:min_width=100,min_height=100,max_width=6000,max_height=6000'],
            'remove_images' => ['nullable', 'array', 'max:8'], 'remove_images.*' => ['required', 'integer', 'distinct', 'min:1'],
        ];
    }
}
