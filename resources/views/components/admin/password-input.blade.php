@props(['id', 'name' => 'password', 'label' => 'Password'])
<div>
    <label class="onboarding-label" for="{{ $id }}">{{ $label }}</label>
    <div class="relative">
        <input {{ $attributes->class('admin-form-input !pr-14') }} id="{{ $id }}" name="{{ $name }}" type="password" autocomplete="new-password" minlength="12" required>
        <x-admin.password-toggle :controls="$id" :label="$label" class="absolute top-1/2 right-1 -translate-y-1/2" />
    </div>
    @error($name)<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
</div>
