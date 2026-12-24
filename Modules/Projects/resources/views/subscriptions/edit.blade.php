<x-admin.layout title="Edit project">
    <x-slot:actions><a class="site-button" href="{{ route('platform.projects.show',$project->id) }}">Back to project</a></x-slot:actions>
    @if($errors->any())<div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>@endif
    <section class="onboarding-intro"><div><p>PROJECT SETTINGS</p><h2>{{ $project->name }}</h2><span>Update project details and its administrator's contact information.</span></div></section>
    <form method="POST" action="{{ route('platform.projects.update',$project->id) }}" class="onboarding-form">
        @csrf @method('PUT')
        <div class="onboarding-details-grid">
            <fieldset class="onboarding-section">
                <legend class="sr-only">Project details</legend>
                <header class="onboarding-section-header"><div><h2>Project details</h2><p>Project code must be unique.</p></div></header>
                <div class="onboarding-fields">
                    @foreach(['name'=>['Project name',160],'location'=>['Location',255],'code'=>['Project code',32],'share_number'=>['Share number',10],'district'=>['District (optional)',100]] as $key=>[$label,$max])
                        @php($value=match($key){'location'=>$project->address,'share_number'=>$project->total_land_shares ?? '',default=>$project->$key})
                        <div @class(['sm:col-span-2'=>in_array($key,['name','location'])])>
                            <label class="onboarding-label" for="edit-{{ $key }}">{{ $label }}</label>
                            @if($key==='location')
                                <textarea class="admin-form-input resize-y" id="edit-location" name="location" rows="3" maxlength="255" required>{{ old('location',$value) }}</textarea>
                            @else
                                <input class="admin-form-input" id="edit-{{ $key }}" name="{{ $key }}" maxlength="{{ $max }}" value="{{ old($key,$value) }}" @required($key!=='district') @if($key==='share_number') type="number" min="0.0001" max="9999999999.9999" step="0.0001" @endif>
                            @endif
                            @error($key)<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
            </fieldset>
            @if($subscription)
                <fieldset class="onboarding-section">
                    <legend class="sr-only">Project administrator</legend>
                    <header class="onboarding-section-header"><div><h2>Project administrator</h2><p>The email address is used to sign in.</p></div></header>
                    <div class="onboarding-fields">
                        @foreach(['first_name'=>['First name','text',$subscription->admin_first_name,80],'last_name'=>['Last name','text',$subscription->admin_last_name,80],'email'=>['Login email','email',$subscription->email,255],'phone'=>['Mobile number','tel',$subscription->phone,16]] as $key=>[$label,$type,$value,$max])
                            <div><label class="onboarding-label" for="edit-{{ $key }}">{{ $label }}</label><input class="admin-form-input" id="edit-{{ $key }}" type="{{ $type }}" name="{{ $key }}" maxlength="{{ $max }}" value="{{ old($key,$value) }}" required>@error($key)<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                        @endforeach
                    </div>
                    <a href="{{ route('platform.projects.password',$project->id) }}" class="site-button mt-5">Reset Project Admin password</a>
                </fieldset>
            @endif
        </div>
        <div class="flex flex-wrap items-center justify-end gap-3"><a class="site-button" href="{{ route('platform.projects.show',$project->id) }}">Cancel</a><button class="btn-primary" type="submit">Save changes</button></div>
    </form>
    @if($subscription)<section class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-5"><div><h2 class="font-semibold">{{ $subscription->plan_name }}</h2><p class="mt-1 text-sm text-slate-600">BDT {{ number_format($subscription->monthly_amount_minor/100,2) }} / month</p></div><a href="{{ route('platform.projects.change',$project->id) }}" class="btn-primary">Edit plan / amount</a></section>@endif
</x-admin.layout>
