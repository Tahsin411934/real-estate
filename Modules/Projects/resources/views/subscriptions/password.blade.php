<x-admin.layout title="Reset Project Admin password">
    <x-slot:actions><a class="site-button" href="{{ route('platform.projects.show',$project->id) }}">Back to project</a></x-slot:actions>
    @if($errors->any())<p role="alert" class="mb-5 rounded-xl bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</p>@endif
    <form method="POST" action="{{ route('platform.projects.password.reset',$project->id) }}" class="onboarding-section max-w-2xl">
        @csrf
        <input type="hidden" name="version" value="{{ old('version',$version) }}">
        <h2 class="text-xl font-bold">{{ $project->name }}</h2>
        <p class="mt-2 break-all text-sm text-slate-600">Project Admin: {{ $admin->email }}</p>
        <p class="my-5 text-sm text-slate-600">Set a new password with at least 12 characters, including letters and numbers. Resetting signs out the administrator's existing sessions.</p>
        <div class="grid gap-5">
            <x-admin.password-input id="platform-reset-password" label="New password" />
            <x-admin.password-input id="platform-reset-confirmation" name="password_confirmation" label="Confirm new password" />
        </div>
        <button type="submit" class="btn-primary mt-6">Reset password</button>
    </form>
</x-admin.layout>
