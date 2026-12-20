<x-admin.layout title="Create project">
    <x-slot:actions><a class="site-button" href="{{ route('platform.projects.index') }}">All projects</a></x-slot:actions>
    @if($errors->any())<div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">Project was not created. Please correct the highlighted fields.</div>@endif
    <section class="max-w-4xl rounded-xl border border-slate-200 bg-white p-5 sm:p-8">
        <h2 class="mb-2 text-lg font-bold">Project, subscription &amp; administrator</h2>
        <p class="mb-6 text-sm text-slate-500">Set up a new project workspace and its dedicated administrator account.</p>
        @include('projects::subscriptions.form')
        <div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-slate-200 pt-5"><a class="site-button" href="{{ route('platform.projects.index') }}">Cancel</a><button form="tenant-project-form" type="submit" class="btn-primary disabled:cursor-not-allowed disabled:opacity-50" @disabled($plans->isEmpty())>Create project &amp; admin</button></div>
    </section>
</x-admin.layout>
