<x-admin.drawer id="project-drawer">
    <x-slot:heading>
        <span data-project-title>{{ $projectDrawerTitle ?? 'Add Project' }}</span>
    </x-slot:heading>

    <p hidden data-project-loading role="status" class="flex items-center gap-2 text-sm text-slate-600">
        <span aria-hidden="true" class="size-4 rounded-full border-2 border-slate-200 border-t-amber-500 motion-safe:animate-spin"></span>
        Loading project…
    </p>
    <p hidden data-project-message role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"></p>

    <form id="project-form" hidden class="space-y-4">
        <fieldset class="grid gap-4 sm:grid-cols-2">
            @include('projects::admin.project-fields')
        </fieldset>
    </form>

    <x-slot:footer>
        <button type="button" data-dialog-close
                class="min-h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold hover:bg-slate-100 disabled:opacity-50">Cancel</button>
        <x-primary-button form="project-form" disabled data-project-submit>Save Project</x-primary-button>
    </x-slot:footer>
</x-admin.drawer>
