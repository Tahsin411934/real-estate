@props(['id', 'name' => 'password', 'label' => 'Password'])
<div>
    <label class="onboarding-label" for="{{ $id }}">{{ $label }}</label>
    <div class="relative">
        <input {{ $attributes->class('admin-form-input !pr-20') }} id="{{ $id }}" name="{{ $name }}" type="password" autocomplete="new-password" minlength="12" required>
        <button type="button" class="absolute inset-y-0 right-0 min-w-16 px-3 text-sm font-semibold text-[#102b50]" data-password-toggle="{{ $id }}" aria-controls="{{ $id }}" aria-label="Show {{ strtolower($label) }}" aria-pressed="false">Show</button>
    </div>
    @error($name)<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
</div>
