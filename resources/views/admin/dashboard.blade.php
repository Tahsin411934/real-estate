<x-admin.layout title="Dashboard">
    @can('view-admin-projects')
        <section aria-labelledby="overview-projects" class="max-w-sm rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 id="overview-projects" class="text-sm font-semibold text-slate-600">Accessible projects</h2>
            <p class="mt-2 text-4xl font-bold text-[#102b50]">{{ $projectCount }}</p>
            <a href="{{ route('admin.projects.index') }}" class="mt-4 inline-block text-sm font-semibold text-[#102b50] underline-offset-4 hover:underline">View projects</a>
        </section>
    @else
        <p class="text-sm text-slate-600">Use the sidebar to open the areas you can access.</p>
    @endcan
</x-admin.layout>
