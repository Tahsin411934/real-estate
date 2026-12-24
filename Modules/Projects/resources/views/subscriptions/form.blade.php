<form id="tenant-project-form" method="POST" action="{{ route('platform.projects.store') }}" class="onboarding-form" autocomplete="off">
    @csrf
    <fieldset class="onboarding-section">
        <legend class="sr-only">Project details</legend>
        <header class="onboarding-section-header"><span class="onboarding-step" aria-hidden="true">01</span><div><h2>Project details</h2><p>Create the project workspace and define its shares.</p></div></header>
        <div class="onboarding-fields">
            @foreach(['name'=>['Project name','text',160],'location'=>['Location','text',255],'code'=>['Project code','text',32],'share_number'=>['Share number','number',10],'slug'=>['URL slug','text',180],'district'=>['District (optional)','text',100]] as $key=>[$label,$type,$max])
                <div @class(['sm:col-span-2'=>in_array($key,['name','location'])])>
                    <label class="onboarding-label" for="tenant-{{ $key }}">{{ $label }}</label>
                    @if($key==='location')
                        <textarea class="admin-form-input resize-y" id="tenant-location" name="location" rows="3" maxlength="255" required>{{ old('location') }}</textarea>
                    @else
                        <input class="admin-form-input" id="tenant-{{ $key }}" type="{{ $type }}" name="{{ $key }}" value="{{ old($key) }}" maxlength="{{ $max }}" @required($key!=='district') @if($key==='share_number') min="0.0001" max="9999999999.9999" step="0.0001" @endif>
                    @endif
                    @error($key)<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
        <p class="onboarding-help"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>Projects start as drafts. The Project Admin can complete the setup after signing in.</p>
    </fieldset>
    <fieldset class="onboarding-section">
        <legend class="sr-only">Project administrator</legend>
        <header class="onboarding-section-header"><span class="onboarding-step" aria-hidden="true">02</span><div><h2>Project administrator</h2><p>A separate sign-in for this project.</p></div></header>
        <div class="onboarding-fields">
            @foreach(['first_name'=>['First name','text',80],'last_name'=>['Last name','text',80],'email'=>['User ID / email','email',255],'phone'=>['Mobile number','tel',16]] as $key=>[$label,$type,$max])
                <div><label class="onboarding-label" for="tenant-{{ $key }}">{{ $label }}</label><input class="admin-form-input" id="tenant-{{ $key }}" name="{{ $key }}" type="{{ $type }}" value="{{ old($key) }}" maxlength="{{ $max }}" required @if($key==='phone') pattern="\+?[0-9]{10,15}" @endif>@error($key)<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
            @endforeach
            <x-admin.password-input id="tenant-password" label="Default password" />
            <x-admin.password-input id="tenant-password_confirmation" name="password_confirmation" label="Confirm password" />
        </div>
        <p class="onboarding-help"><i class="fa-solid fa-lock" aria-hidden="true"></i>Use at least 12 characters with letters and numbers. The mobile number is used for subscription reminders.</p>
    </fieldset>
    <fieldset class="onboarding-section">
        <legend class="sr-only">Demo and billing dates</legend>
        <header class="onboarding-section-header"><span class="onboarding-step" aria-hidden="true">03</span><div><h2>Demo &amp; billing dates</h2><p>The demo end date is inclusive. Monthly billing starts on the subscription effective date.</p></div></header>
        <div class="onboarding-fields">
            <div><label class="onboarding-label" for="tenant-free_demo_until">Free demo up to date</label><input class="admin-form-input" id="tenant-free_demo_until" type="date" name="free_demo_until" value="{{ old('free_demo_until') }}" data-demo-until>@error('free_demo_until')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
            <div><label class="onboarding-label" for="tenant-starts_on">Subscription with effect from</label><input class="admin-form-input" id="tenant-starts_on" type="date" name="starts_on" value="{{ old('starts_on') }}" min="2026-01-01" data-billing-start required>@error('starts_on')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
        </div>
        <p class="mt-3 text-sm text-slate-600">Leave the demo date empty for a paid subscription without a demo. The first payment is due on the billing start date. A free-only plan requires an upgrade before paid billing can begin.</p>
    </fieldset>
    <fieldset class="onboarding-section">
        <legend class="sr-only">Choose your subscription</legend>
        <header class="onboarding-section-header"><span class="onboarding-step" aria-hidden="true">04</span><div><h2>Choose a subscription</h2><p>Select a plan and adjust this project's agreed monthly rate if needed.</p></div><a href="{{ route('platform.plans.index') }}" class="onboarding-manage-link">Manage plans &rarr;</a></header>
        @error('plan_id')<p role="alert" class="mb-4 text-sm text-red-700">{{ $message }}</p>@enderror
        @include('projects::subscription-plans.cards')
        @include('projects::subscriptions.rate')
    </fieldset>
    <footer class="onboarding-submit">
        <div aria-live="polite"><p class="onboarding-summary-label">Selected subscription</p><p class="onboarding-summary-name" data-plan-selection-name>Choose a plan above</p><p class="onboarding-summary-price" data-plan-selection-price>Monthly billing &middot; BDT</p></div>
        <div class="onboarding-submit-actions"><a href="{{ route('platform.projects.index') }}" class="onboarding-cancel">Cancel</a><button type="submit" class="btn-primary disabled:cursor-not-allowed disabled:opacity-50" @disabled($plans->isEmpty())>Create project &amp; admin <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button></div>
    </footer>
</form>
