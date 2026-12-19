<section class="mb-6 overflow-hidden rounded-xl border border-slate-200 bg-white" aria-labelledby="application-review-title">
    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50 px-5 py-4 sm:px-6">
        <div><p class="mb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">Website membership application</p><h2 id="application-review-title" class="text-base font-bold text-[#102b50]">Application details &amp; review</h2></div>
        <span class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $application->status === 'pending' ? 'bg-amber-100 text-amber-900' : ($application->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-50 text-red-800') }}">{{ ucfirst($application->status) }}</span>
    </header>
    <div class="p-5 sm:p-6">
        <dl class="grid gap-5 text-sm sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                'Submitted'=>$application->submitted_at, 'Occupation'=>$application->occupation, 'City / district'=>$application->city,
                'Preferred project'=>$application->project_name ?: 'Would like guidance',
                'Property interest'=>\Modules\Members\Services\MemberEnrollment::INTERESTS[$application->property_interest] ?? $application->property_interest,
                'Budget range'=>\Modules\Members\Services\MemberEnrollment::BUDGETS[$application->budget_range] ?? 'Not specified',
            ] as $label=>$value)<div><dt class="text-xs text-slate-500">{{ $label }}</dt><dd class="mt-1.5 break-words font-semibold text-slate-700">{{ $value ?: 'Not specified' }}</dd></div>@endforeach
        </dl>
        @if($application->message)<div class="mt-5 rounded-lg bg-slate-50 p-4"><h3 class="text-xs font-semibold text-slate-500">Applicant's message</h3><p class="mt-2 whitespace-pre-wrap text-sm leading-7 text-slate-700">{{ $application->message }}</p></div>@endif
        <p class="mt-4 text-xs text-slate-400">Contact consent recorded {{ $application->consented_at }}.</p>
        @if($application->reviewed_at)<p class="mt-4 border-t border-slate-100 pt-4 text-sm text-slate-600">Reviewed by {{ $application->reviewer_name ?: 'Office team' }} · {{ $application->reviewed_at }}</p>@endif
        @if($application->review_note)<p class="mt-2 text-sm text-slate-600">{{ $application->review_note }}</p>@endif
        @can('manage-members')
            @if($application->status === 'pending')
                <form method="post" action="{{ route('admin.members.review', $member->id) }}" class="mt-5 border-t border-slate-100 pt-5" data-membership-review>
                    @csrf
                    <label for="membership-review-note" class="block text-sm font-semibold text-slate-700">Review note <span class="font-normal text-slate-400">(required when rejecting)</span></label>
                    <textarea name="review_note" id="membership-review-note" maxlength="500" rows="2" class="admin-form-input mt-2" placeholder="Verification notes or reason for your decision">{{ old('review_note') }}</textarea>
                    <div class="mt-4 flex flex-wrap gap-3"><button class="btn-primary" type="submit" name="decision" value="approved">Approve membership</button><x-secondary-button type="submit" name="decision" value="rejected">Reject application</x-secondary-button></div>
                    <p class="mt-3 text-xs text-slate-500">Approval activates the member profile. Create the portal login separately after confirming their identity and contact information.</p>
                </form>
            @endif
        @endcan
    </div>
</section>
