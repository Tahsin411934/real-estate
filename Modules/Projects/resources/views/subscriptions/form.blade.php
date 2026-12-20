<form id="tenant-project-form" method="POST" action="{{ route('platform.projects.store') }}" class="onboarding-form" autocomplete="off">
    @csrf
    <fieldset class="onboarding-section">
        <legend class="sr-only">Choose your subscription</legend>
        <header class="onboarding-section-header"><span class="onboarding-step" aria-hidden="true">01</span><div><h2>Choose a subscription</h2><p>Compare monthly plans and select the right fit for this project.</p></div><a href="{{ route('platform.plans.index') }}" class="onboarding-manage-link">Manage plans &rarr;</a></header>
        @error('plan_id')<p role="alert" class="mb-4 text-sm text-red-700">{{ $message }}</p>@enderror
        <div class="onboarding-plans" data-plan-cards>
            @forelse($plans as $plan)
                @php($free=(int)$plan->duration_months===1 && (int)$plan->monthly_amount_minor===0)
                <label class="onboarding-plan">
                    <input type="radio" name="plan_id" value="{{ $plan->id }}" class="onboarding-plan-radio" data-plan-option data-plan-free="{{ $free ? '1' : '0' }}" data-plan-name="{{ $plan->name }}" data-plan-price="{{ $free ? 'Free for 1 month' : 'BDT '.number_format($plan->monthly_amount_minor/100,2).' / month' }}" aria-labelledby="plan-name-{{ $plan->id }}" aria-describedby="plan-price-{{ $plan->id }}" required @checked((string)old('plan_id')===(string)$plan->id)>
                    <span class="onboarding-plan-body">
                        <span class="onboarding-plan-top"><span class="onboarding-plan-name" id="plan-name-{{ $plan->id }}">{{ $plan->name }}</span><span class="onboarding-plan-check" aria-hidden="true"><i class="fa-solid fa-check"></i></span></span>
                        <span class="onboarding-plan-price" id="plan-price-{{ $plan->id }}">@if($free)Free<small>for 1 month</small>@else<span>BDT</span> {{ number_format($plan->monthly_amount_minor/100,2) }}<small>/ month</small>@endif</span>
                        <span class="onboarding-plan-divider"></span>
                        <span class="onboarding-feature-list" role="list">
                            @forelse(json_decode($plan->features ?? '[]',true,512,JSON_THROW_ON_ERROR) as $feature)
                                <span role="listitem"><i class="fa-solid fa-check" aria-hidden="true"></i><span>{{ $feature }}</span></span>
                            @empty
                                <span class="onboarding-no-features">No features specified for this plan.</span>
                            @endforelse
                        </span>
                        <span class="onboarding-plan-select"><span data-plan-unselected>Select plan</span><span data-plan-selected>Selected plan</span><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
                    </span>
                </label>
            @empty
                <div class="onboarding-empty"><i class="fa-solid fa-layer-group" aria-hidden="true"></i><h3>No active subscription plans</h3><p>Add a plan to start onboarding your first project.</p><a class="btn-primary" href="{{ route('platform.plans.create') }}">Add subscription plan</a></div>
            @endforelse
        </div>
        <div class="onboarding-billing-fields">
            @foreach(['starts_on'=>['Subscription w.e.f.','date'],'first_due_on'=>['First payment due','date'],'phone'=>['Due reminder mobile (optional)','tel']] as $key=>[$label,$type])
                <div @if($key==='first_due_on') data-first-payment-due @endif><label class="onboarding-label" for="tenant-{{ $key }}">{{ $label }}</label><input class="admin-form-input" id="tenant-{{ $key }}" type="{{ $type }}" name="{{ $key }}" value="{{ old($key) }}" @required($key !== 'phone')>@error($key)<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
            @endforeach
        </div>
    </fieldset>
    <div class="onboarding-details-grid">
        <fieldset class="onboarding-section">
            <legend class="sr-only">Project details</legend>
            <header class="onboarding-section-header"><span class="onboarding-step" aria-hidden="true">02</span><div><h2>Project details</h2><p>A dedicated workspace for the owner's project.</p></div></header>
            <div class="onboarding-fields">
                @foreach(['name'=>'Project name','code'=>'Project code','slug'=>'URL slug','district'=>'District (optional)'] as $key=>$label)
                    <div @class(['sm:col-span-2'=>$key==='name'])><label class="onboarding-label" for="tenant-{{ $key }}">{{ $label }}</label><input class="admin-form-input" id="tenant-{{ $key }}" name="{{ $key }}" value="{{ old($key) }}" maxlength="{{ $key === 'code' ? 32 : ($key === 'name' ? 160 : ($key === 'slug' ? 180 : 100)) }}" @required($key !== 'district')>@error($key)<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                @endforeach
            </div>
            <p class="onboarding-help"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>Projects start as drafts. The Project Admin can complete the setup after signing in.</p>
        </fieldset>
        <fieldset class="onboarding-section">
            <legend class="sr-only">Project Admin</legend>
            <header class="onboarding-section-header"><span class="onboarding-step" aria-hidden="true">03</span><div><h2>Project administrator</h2><p>Access to this project, with a separate sign-in.</p></div></header>
            <div class="onboarding-fields">
                @foreach(['first_name'=>['First name','text'],'last_name'=>['Last name','text'],'email'=>['User ID / email','email'],'password'=>['Default password','password'],'password_confirmation'=>['Confirm password','password']] as $key=>[$label,$type])
                    <div @class(['sm:col-span-2'=>$key==='email'])><label class="onboarding-label" for="tenant-{{ $key }}">{{ $label }}</label><input class="admin-form-input" id="tenant-{{ $key }}" name="{{ $key }}" type="{{ $type }}" value="{{ $type === 'password' ? '' : old($key) }}" autocomplete="{{ $type === 'password' ? 'new-password' : 'off' }}" required @if($type==='password') minlength="12" @endif>@error($key)<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                @endforeach
            </div>
            <p class="onboarding-help"><i class="fa-solid fa-lock" aria-hidden="true"></i>Use at least 12 characters with letters and numbers. Share the initial password securely.</p>
        </fieldset>
    </div>
    <footer class="onboarding-submit">
        <div aria-live="polite"><p class="onboarding-summary-label">Selected subscription</p><p class="onboarding-summary-name" data-plan-selection-name>Choose a plan above</p><p class="onboarding-summary-price" data-plan-selection-price>Monthly billing &middot; BDT</p></div>
        <div class="onboarding-submit-actions"><a href="{{ route('platform.projects.index') }}" class="onboarding-cancel">Cancel</a><button type="submit" class="btn-primary disabled:cursor-not-allowed disabled:opacity-50" @disabled($plans->isEmpty())>Create project &amp; admin <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button></div>
    </footer>
</form>
