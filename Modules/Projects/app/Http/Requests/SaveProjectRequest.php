<?php

namespace Modules\Projects\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project === null
            ? Gate::allows('create-admin-project')
            : Gate::allows('update-admin-project', (int) $project);
    }

    protected function prepareForValidation(): void
    {
        foreach (['code' => 'upper', 'slug' => 'lower'] as $field => $case) {
            $value = $this->input($field);
            if (is_string($value)) {
                $this->merge([$field => Str::{$case}($value)]);
            }
        }
    }

    public function rules(): array
    {
        $project = $this->route('project');
        $unique = fn (string $field) => $project === null
            ? Rule::unique('projects', $field)
            : Rule::unique('projects', $field)->ignore((int) $project);

        return [
            'code' => ['required', 'string', 'max:32', 'alpha_dash:ascii', $unique('code')],
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'not_in:create', $unique('slug')],
            'address' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:10000'],
            'status' => ['required', Rule::in(['draft', 'active', 'upcoming', 'completed', 'archived'])],
            'publish' => ['sometimes', 'boolean'],
            'featured_rank' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'images' => ['sometimes', 'array', 'list', 'max:6'],
            'images.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=8000,max_height=8000'],
            'cover' => ['nullable', 'string', 'max:24', 'regex:/^(existing|new):[0-9]+$/D'],
            'version' => [$project === null ? 'prohibited' : 'required', 'string', 'size:64'],
        ];
    }

    public function withValidator(\Illuminate\Validation\Validator $validator): void
    {
        $validator->after(function (\Illuminate\Validation\Validator $validator) {
            if ($this->boolean('publish') && ! in_array($this->input('status'), ['active', 'upcoming', 'completed'], true)) {
                $validator->errors()->add('publish', 'Choose ongoing, upcoming or completed status before publishing.');
            }
        });
    }
}
