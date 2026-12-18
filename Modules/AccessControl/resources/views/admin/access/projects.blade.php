<x-admin.layout title="Project Access">
    @include('accesscontrol::admin.access.feedback')
    <form method="GET" class="access-form mb-6 max-w-3xl rounded-xl border border-slate-200 bg-white p-5">
        <label>Select user <select name="user" required><option value="">Choose an account</option>@foreach ($users as $user)<option value="{{ $user->id }}" @selected($selected?->id===$user->id)>{{ $user->name }} — {{ $user->email }}</option>@endforeach</select></label>
        <x-primary-button class="mt-4">Load project access</x-primary-button>
    </form>
    @if ($selected)
        <p class="mb-4 text-sm text-slate-600">Project roles for {{ $selected->name }}. Global roles may also grant access to projects beyond this list.</p>
        <x-admin.data-table id="project-access-table" title="Assigned project roles" :source="route('admin.access.projects.data', ['user'=>$selected->id])" :columns="[
            ['label'=>'Project','data'=>'project'], ['label'=>'Role','data'=>'role'], ['label'=>'Assigned at','data'=>'assigned_at'],
        ]" />
        <form method="POST" action="{{ route('admin.access.projects.grant') }}" class="access-form mt-6 rounded-xl border border-slate-200 bg-white p-5">
            @csrf<input type="hidden" name="user_id" value="{{ $selected->id }}">
            <h2 class="mb-4 font-bold">Assign or remove a project role</h2>
            <div class="grid gap-5 md:grid-cols-2">
                <label>Project <select name="project_id" required><option value="">Choose project</option>@foreach ($projects as $project)<option value="{{ $project->id }}" @selected(old('project_id')==$project->id)>{{ $project->name }}</option>@endforeach</select></label>
                <label>Project role <select name="role_id" required><option value="">Choose role</option>@foreach ($roles as $role)<option value="{{ $role->id }}" @selected(old('role_id')==$role->id)>{{ $role->name }}</option>@endforeach</select></label>
            </div>
            <div class="mt-5 flex flex-wrap gap-3"><x-primary-button>Assign role</x-primary-button><button class="min-h-11 rounded-lg border border-red-200 px-4 text-sm font-semibold text-red-700" type="submit" name="_method" value="DELETE" formaction="{{ route('admin.access.projects.revoke') }}">Remove selected role</button></div>
        </form>
    @endif
</x-admin.layout>
