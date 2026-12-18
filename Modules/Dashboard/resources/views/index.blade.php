<x-admin.layout title="Dashboard">
    <x-slot:actions><span class="text-sm text-slate-500">{{ now()->timezone('Asia/Dhaka')->format('l, d M Y') }}</span></x-slot:actions>
    <section class="mb-6 flex flex-wrap items-center justify-between gap-5 rounded-xl bg-[#102b50] px-6 py-7 text-white" aria-labelledby="dashboard-welcome">
        <div class="max-w-2xl">
            <p class="mb-2 text-xs font-semibold tracking-widest text-amber-300 uppercase">BuildSelf overview</p>
            <h2 id="dashboard-welcome" class="text-xl font-bold sm:text-2xl">Welcome back, {{ auth()->user()->name }}.</h2>
            <p class="mt-2 text-sm leading-relaxed text-blue-100">Your projects, members and property enquiries, together in one place.</p>
        </div>
        @can('view-admin-projects')<a href="{{ route('admin.projects.index') }}" class="btn-primary">View projects <span aria-hidden="true">&rarr;</span></a>@endcan
    </section>
    <section class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Business overview">
        @php
            $statistics = [
                ['Accessible projects', $projectCount, 'admin.projects.index', 'view-admin-projects', 'fa-building', 'Projects you can access'],
                ['Members', $memberCount, 'admin.members.index', 'view-members', 'fa-users', 'Registered member profiles'],
                ['Bookings', $bookingCount, 'admin.bookings.index', 'view-bookings', 'fa-bookmark', 'Across your permitted projects'],
                ['Property inquiries', $inquiryCount, 'admin.property-inquiries.index', 'view-contact-messages', 'fa-envelope', 'Received through the website'],
            ];
        @endphp
        @foreach ($statistics as [$label, $value, $route, $ability, $icon, $description])
            @can($ability)
                <a href="{{ route($route) }}" class="dashboard-stat rounded-xl border border-slate-200 bg-white p-5 transition-colors hover:border-amber-400">
                    <div class="flex items-center justify-between gap-3"><h2 class="text-sm font-medium text-slate-600">{{ $label }}</h2><span class="grid size-10 shrink-0 place-items-center rounded-lg bg-amber-50 text-amber-700"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i></span></div>
                    <p class="mt-3 text-3xl font-bold tracking-tight text-[#102b50]">{{ number_format($value ?? 0) }}</p>
                    <p class="mt-2 text-xs leading-relaxed text-slate-500">{{ $description }}</p>
                </a>
            @endcan
        @endforeach
    </section>
    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div class="min-w-0 space-y-6">
            @can('view-admin-projects')
                <section class="overflow-hidden rounded-xl border border-slate-200 bg-white" aria-labelledby="dashboard-projects">
                    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4"><div><h2 id="dashboard-projects" class="font-bold text-[#102b50]">Project portfolio</h2><p class="mt-1 text-xs text-slate-500">Your most recently added projects</p></div><a href="{{ route('admin.projects.index') }}" class="text-sm font-semibold text-[#102b50] hover:underline">All projects &rarr;</a></header>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <caption class="sr-only">Recently added accessible projects</caption>
                            <thead class="bg-slate-50 text-xs text-slate-500"><tr><th scope="col" class="px-5 py-3 font-medium">Project</th><th scope="col" class="px-5 py-3 font-medium">Location</th><th scope="col" class="px-5 py-3 font-medium">Status</th></tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($recentProjects as $project)
                                    <tr><td class="px-5 py-4 font-semibold text-[#102b50]">{{ $project->name }}</td><td class="px-5 py-4 text-slate-500">{{ $project->district ?: 'Not specified' }}</td><td class="px-5 py-4"><span @class(['inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium', 'bg-emerald-50 text-emerald-800' => $project->status === 'active', 'bg-amber-50 text-amber-800' => $project->status === 'upcoming', 'bg-slate-100 text-slate-700' => !in_array($project->status, ['active', 'upcoming'])])>{{ ucfirst($project->status) }}</span></td></tr>
                                @empty
                                    <tr><td colspan="3" class="px-5 py-10 text-center text-slate-500">No accessible projects yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            @endcan
            <section class="rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="dashboard-workspace">
                <h2 id="dashboard-workspace" class="font-bold text-[#102b50]">Your workspace</h2><p class="mt-1 text-xs text-slate-500">Go straight to the work that matters.</p>
                <div class="mt-5 grid gap-3 sm:grid-cols-2">
                    @foreach ([
                        ['Members', 'Member profiles and account details', 'admin.members.index', 'view-members', 'fa-users'],
                        ['Property bookings', 'Review bookings and reservations', 'admin.bookings.index', 'view-bookings', 'fa-bookmark'],
                        ['Payments & receipts', 'Collections and payment records', 'admin.payments.index', 'view-payments', 'fa-receipt'],
                        ['Installments', 'Schedules and upcoming payments', 'admin.installments.index', 'view-installments', 'fa-calendar-days'],
                        ['Agreements', 'Property agreements and sales', 'admin.agreements.index', 'view-agreements', 'fa-file-signature'],
                        ['Property inquiries', 'Website enquiries and contact details', 'admin.property-inquiries.index', 'view-contact-messages', 'fa-envelope'],
                    ] as [$label, $description, $route, $ability, $icon])
                        @can($ability)<a href="{{ route($route) }}" class="flex min-w-0 items-center gap-3 rounded-lg border border-slate-100 p-4 hover:bg-slate-50"><i class="fa-solid {{ $icon }} w-5 shrink-0 text-amber-700" aria-hidden="true"></i><span class="min-w-0"><strong class="block text-sm font-semibold text-[#102b50]">{{ $label }}</strong><span class="mt-1 block text-xs leading-relaxed text-slate-500">{{ $description }}</span></span><span class="ml-auto text-slate-400" aria-hidden="true">&rarr;</span></a>@endcan
                    @endforeach
                </div>
            </section>
        </div>
        <aside class="min-w-0 space-y-6" aria-label="Portfolio summary and recent enquiries">
            @can('view-admin-projects')
                <section class="rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="dashboard-status">
                    <h2 id="dashboard-status" class="font-bold text-[#102b50]">Portfolio status</h2><p class="mt-1 text-xs text-slate-500">Distribution of your accessible projects</p>
                    <div class="mt-6 space-y-5">
                        @forelse ($projectStatuses as $status => $total)
                            <div><div class="mb-2 flex justify-between gap-3 text-sm"><span class="text-slate-600">{{ ucfirst($status) }}</span><strong class="font-semibold text-[#102b50]">{{ $total }}</strong></div><meter class="dashboard-meter block h-2 w-full" min="0" max="{{ max(1, $projectCount) }}" value="{{ $total }}" aria-label="{{ ucfirst($status) }} projects">{{ $total }} of {{ $projectCount }}</meter></div>
                        @empty
                            <p class="text-sm text-slate-500">Project status will appear here.</p>
                        @endforelse
                    </div>
                </section>
            @endcan
            @can('view-contact-messages')
                <section class="rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="dashboard-inquiries">
                    <h2 id="dashboard-inquiries" class="font-bold text-[#102b50]">Latest inquiries</h2>
                    <div class="mt-4 divide-y divide-slate-100">
                        @forelse ($recentInquiries as $inquiry)
                            <div class="py-4"><p class="break-words text-sm font-semibold text-[#102b50]">{{ $inquiry->name }}</p><p class="mt-1 text-xs text-slate-500">{{ $inquiry->phone }}</p><p class="mt-1 text-xs text-slate-400">{{ $inquiry->created_at }}</p></div>
                        @empty
                            <p class="py-4 text-sm text-slate-500">No inquiries received yet.</p>
                        @endforelse
                    </div>
                    <a href="{{ route('admin.property-inquiries.index') }}" class="mt-3 inline-flex min-h-11 items-center text-sm font-semibold text-[#102b50] hover:underline">View all inquiries &rarr;</a>
                </section>
            @endcan
            <a href="{{ route('website.home') }}" class="flex items-center justify-between gap-4 rounded-xl border border-slate-200 bg-slate-50 p-5 text-sm font-semibold text-[#102b50]"><span><i class="fa-solid fa-globe mr-2 text-amber-700" aria-hidden="true"></i>View public website</span><span aria-hidden="true">&rarr;</span></a>
        </aside>
    </div>
</x-admin.layout>
