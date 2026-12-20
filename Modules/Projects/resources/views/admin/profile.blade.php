<x-admin.layout title="My Project">
    <div data-project-editor data-project-profile data-store-url="{{ route('admin.projects.store') }}">
        <p hidden data-project-notice role="status" class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800"></p>
        <section class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="relative h-32 bg-gradient-to-r from-[#102b50] to-[#28547b] sm:h-40"><div class="absolute inset-0 flex items-center justify-end overflow-hidden px-6 text-white/10" aria-hidden="true"><i class="fa-solid fa-city text-8xl sm:text-9xl"></i></div><p class="absolute start-6 top-5 text-[10px] font-bold tracking-[.2em] text-amber-200 uppercase">Your project workspace</p></div>
            <div class="relative px-5 pb-6 sm:px-7">
                <div class="-mt-10 mb-4 flex flex-wrap items-end justify-between gap-4"><span class="relative grid size-20 place-items-center rounded-2xl border-4 border-white bg-amber-50 text-3xl text-amber-700 shadow-sm"><i class="fa-solid fa-building" aria-hidden="true"></i></span><div class="flex flex-wrap items-center gap-3">@can('update-admin-project',$project->id)<x-action-btn><button type="button" class="row-action-btn text-[#102b50] hover:bg-slate-100" data-profile-edit aria-label="Edit my project" title="Edit my project" aria-controls="project-form" aria-expanded="false"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button></x-action-btn>@endcan</div></div>
                <div class="flex flex-wrap items-start justify-between gap-4"><div class="min-w-0"><h2 class="break-words text-xl font-bold text-[#102b50] sm:text-2xl" data-profile-project-name>{{ $project->name }}</h2><p class="mt-2 text-sm text-slate-500">{{ $project->code }} @if($project->district)&middot; {{ $project->district }}@endif</p></div><x-admin.status-badge :active="$project->status==='active'" active-label="Ongoing" :inactive-label="ucfirst($project->status)" /></div>
            </div>
        </section>
        <section class="mb-6 grid grid-cols-2 gap-3 xl:grid-cols-4" aria-label="My project overview">
            @foreach($counts as $label=>$count)<article class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5"><p class="text-xs font-medium text-slate-500">{{ $label }}</p><p class="mt-2 text-2xl font-bold text-[#102b50]">{{ number_format($count) }}</p></article>@endforeach
        </section>
        <div class="grid min-w-0 gap-5 xl:grid-cols-3">
            <div class="min-w-0 space-y-5 xl:col-span-2">
                <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                    <h2 class="mb-5 text-base font-bold text-[#102b50]">Project information</h2>
                    <p hidden data-profile-error role="alert" tabindex="-1" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800"></p>
                    <form id="project-form" data-profile-form data-edit-url="{{ route('admin.projects.edit',$project->id) }}" data-save-url="{{ route('admin.projects.update',$project->id) }}">
                        <fieldset disabled class="grid min-w-0 gap-4 sm:grid-cols-2" data-profile-fields>
                            @include('projects::admin.project-fields',['formProject'=>$project,'profileImages'=>$images])
                        </fieldset>
                        @can('update-admin-project',$project->id)<div hidden data-profile-actions><div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5"><button type="button" class="site-button" data-profile-cancel>Cancel</button><button type="submit" class="btn-primary" data-profile-save>Save changes</button></div></div>@endcan
                    </form>
                </section>
            </div>
            <aside class="min-w-0 space-y-5">
                @if($subscription)
                    <section class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Subscription</p><h2 class="mt-3 text-lg font-bold text-[#102b50]">{{ $subscription->plan_name ?: 'Project subscription' }}</h2><p class="mt-2 text-xl font-bold">{{ (int)$subscription->monthly_amount_minor===0 ? 'Free trial' : 'BDT '.number_format($subscription->monthly_amount_minor/100,2) }}@if($subscription->monthly_amount_minor>0)<span class="text-xs font-normal text-slate-500"> / month</span>@endif</p><p class="mt-3 text-xs leading-6 text-slate-500">@if($subscription->ends_on)Trial ends {{ $subscription->ends_on }}.@elseCurrent plan since {{ $subscription->billing_starts_on ?? $subscription->starts_on }}.@endif Plan changes are managed by the platform administrator.</p><div class="mt-4 border-t border-slate-100 pt-4"><p class="text-xs text-slate-500">Subscription due</p><p class="mt-1 text-sm font-semibold">BDT {{ number_format($dueMinor/100,2) }}</p></div><div class="mt-4">@include('projects::subscription-plans.features',['features'=>json_decode($subscription->plan_features ?? '[]',true,512,JSON_THROW_ON_ERROR)])</div></section>
                    <section class="rounded-xl border border-slate-200 bg-white p-5"><h2 class="text-sm font-bold text-[#102b50]">Project administrator</h2><p class="mt-3 text-sm">{{ $subscription->admin_name }}</p><p class="mt-1 break-all text-xs text-slate-500">{{ $subscription->admin_email }}</p>@if($subscription->phone)<p class="mt-2 text-sm text-slate-600">{{ $subscription->phone }}</p>@endif</section>
                @endif
                <section class="rounded-xl border border-slate-200 bg-white p-5"><h2 class="text-sm font-bold text-[#102b50]">Manage your project</h2><div class="mt-4 grid gap-3">@can('view-admin-inventory')<a href="{{ route('admin.inventory.index',['kind'=>'buildings']) }}" class="site-button justify-between">Buildings &amp; flats <span aria-hidden="true">&rarr;</span></a>@endcan @can('view-members')<a href="{{ route('admin.members.index') }}" class="site-button justify-between">Project members <span aria-hidden="true">&rarr;</span></a>@endcan</div></section>
            </aside>
        </div>

    </div>
</x-admin.layout>
