@extends('website::layouts.app')
@section('title', 'Become a Member | BuildSelf')

@section('content')
<main class="join-page" id="membership">
    @include('website::partials.page-banner', ['title' => 'Become a Member'])
    <div class="site-container">
        <nav class="join-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('website.home') }}">Home</a><span aria-hidden="true">/</span><span aria-current="page">Become a Member</span></nav>
        <header class="join-heading">
            <p class="join-eyebrow">A SHARED VISION. YOUR NEXT CHAPTER.</p>
            <h1>A place to belong.<br class="sm:hidden"> A future to <span>build together.</span></h1>
            <p>Tell us a little about yourself and what you have in mind. Our team will help you take the next step with BuildSelf.</p>
        </header>

        <div class="join-layout">
            <aside class="join-sidebar" aria-label="About becoming a member">
                <div class="join-visual">
                    <img src="{{ asset('website/apartments-at-dusk-800.webp') }}" alt="Modern residential building surrounded by greenery" width="800" height="450" decoding="async">
                    <span class="join-visual-tag"><i class="fa-solid fa-users" aria-hidden="true"></i> THE BUILDSELF COMMUNITY</span>
                    <div><h2>More than a property.<br>A shared possibility.</h2><p>Start a conversation about your plans, your preferred project and the community you want to be part of.</p></div>
                </div>
                <section class="join-next">
                    <h2>What happens next?</h2>
                    <ol>
                        <li><span>01</span><div><h3>Share your details</h3><p>Submit your contact information and property preferences.</p></div></li>
                        <li><span>02</span><div><h3>We review &amp; connect</h3><p>Our team reviews your application and contacts you to discuss membership.</p></div></li>
                        <li><span>03</span><div><h3>Your portal, when approved</h3><p>Once approved, our office will arrange your member login and guide you through access.</p></div></li>
                    </ol>
                    <a class="join-help" href="tel:+8801711796046"><i class="fa-solid fa-phone" aria-hidden="true"></i><span><small>Need help with your application?</small><strong>01711-796046</strong></span><span aria-hidden="true">↗</span></a>
                </section>
            </aside>

            <section class="join-card" aria-labelledby="join-form-heading" data-member-enrollment>
                <div class="join-card-heading"><span class="join-card-icon"><i class="fa-solid fa-user-plus" aria-hidden="true"></i></span><div><h2 id="join-form-heading">Your membership application</h2><p>Fields marked <span aria-hidden="true">*</span> are required.</p></div></div>

                <div class="join-success" data-enrollment-success @if(!session('enrollment_success')) hidden @endif>
                    <span class="join-success-icon"><i class="fa-solid fa-check" aria-hidden="true"></i></span>
                    <p class="join-eyebrow">YOUR NEXT CHAPTER STARTS HERE</p>
                    <h3 tabindex="-1" data-enrollment-success-heading>Thank you for reaching out.</h3>
                    <p data-enrollment-success-message>{{ session('enrollment_success', \Modules\Members\Services\MemberEnrollment::SUCCESS) }}</p>
                    <div class="join-review-note"><i class="fa-solid fa-clock" aria-hidden="true"></i><span>Our office will arrange portal access after reviewing your membership. You do not need to create a password here.</span></div>
                    <a class="btn-primary" href="{{ route('website.projects.index') }}">Explore our projects <span aria-hidden="true">→</span></a>
                </div>

                <form action="{{ route('members.join.store') }}" method="post" data-enrollment-form @if(session('enrollment_success')) hidden @endif>
                    @csrf
                    <div class="join-trap" aria-hidden="true"><label for="join-company">Leave this field empty</label><input id="join-company" name="company_website" tabindex="-1" autocomplete="off"></div>
                    <div class="join-error-summary" data-enrollment-errors role="alert" tabindex="-1" @if(!$errors->any()) hidden @endif>
                        @if($errors->any())<strong>Please check your application.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
                    </div>
                    <fieldset class="join-group"><legend><span>01</span> Personal &amp; contact details</legend><div class="join-fields">
                        @include('members::enrollment.field', ['name'=>'full_name', 'label'=>'Full name', 'required'=>true, 'autocomplete'=>'name', 'placeholder'=>'As you would like us to address you'])
                        @include('members::enrollment.field', ['name'=>'occupation', 'label'=>'Occupation', 'max'=>120, 'autocomplete'=>'organization-title', 'placeholder'=>'Your profession'])
                        @include('members::enrollment.field', ['name'=>'phone', 'label'=>'Mobile number', 'type'=>'tel', 'required'=>true, 'max'=>32, 'autocomplete'=>'tel', 'placeholder'=>'01XXXXXXXXX'])
                        @include('members::enrollment.field', ['name'=>'contact_email', 'label'=>'Email address', 'type'=>'email', 'required'=>true, 'max'=>254, 'autocomplete'=>'email', 'placeholder'=>'you@example.com'])
                    </div></fieldset>
                    <fieldset class="join-group"><legend><span>02</span> Where you live</legend><div class="join-fields">
                        @include('members::enrollment.field', ['name'=>'address', 'label'=>'Present address', 'required'=>true, 'wide'=>true, 'max'=>255, 'autocomplete'=>'street-address', 'placeholder'=>'House, road and area'])
                        @include('members::enrollment.field', ['name'=>'city', 'label'=>'City / district', 'required'=>true, 'max'=>100, 'autocomplete'=>'address-level2', 'placeholder'=>'e.g. Chattogram'])
                        <div class="join-field-note"><i class="fa-solid fa-circle-info" aria-hidden="true"></i><p>Use the mobile number and email where our team can reach you about your application.</p></div>
                    </div></fieldset>
                    <fieldset class="join-group"><legend><span>03</span> Your property interests</legend><div class="join-fields">
                        <div class="join-field"><label for="join-preferred_project_id">Preferred project <small>Optional</small></label><select name="preferred_project_id" id="join-preferred_project_id"><option value="">Help me choose a project</option>@foreach($projects as $project)<option value="{{ $project->id }}" @selected((string)old('preferred_project_id') === (string)$project->id)>{{ $project->name }}</option>@endforeach</select></div>
                        <div class="join-field"><label for="join-property_interest">Interested in <span aria-hidden="true">*</span></label><select name="property_interest" id="join-property_interest" required>@foreach(\Modules\Members\Services\MemberEnrollment::INTERESTS as $value=>$label)<option value="{{ $value }}" @selected(old('property_interest', 'undecided') === $value)>{{ $label }}</option>@endforeach</select></div>
                        <div class="join-field join-field-wide"><label for="join-budget_range">Budget range <small>Optional</small></label><select name="budget_range" id="join-budget_range"><option value="">Select a range, if you have one in mind</option>@foreach(\Modules\Members\Services\MemberEnrollment::BUDGETS as $value=>$label)<option value="{{ $value }}" @selected(old('budget_range') === $value)>{{ $label }}</option>@endforeach</select></div>
                        <div class="join-field join-field-wide"><label for="join-message">Anything you would like us to know? <small>Optional</small></label><textarea name="message" id="join-message" rows="3" maxlength="1500" placeholder="Preferred location, apartment size or any questions for our team…">{{ old('message') }}</textarea></div>
                    </div></fieldset>
                    <div class="join-submit-area">
                        <div class="join-field"><label class="join-consent" for="join-consent"><input id="join-consent" type="checkbox" name="consent" value="1" required @checked(old('consent'))><span>I confirm that these details are accurate and agree that BuildSelf may contact me about my membership application.</span></label></div>
                        <div class="join-submit-row"><button class="btn-primary" type="submit" data-enrollment-submit>Submit application <span aria-hidden="true">→</span></button><p><i class="fa-solid fa-lock" aria-hidden="true"></i> Reviewed by our team.<br>Portal access is arranged after approval.</p></div>
                        <p class="join-existing">Already a member? <a href="{{ route('login') }}">Sign in to your portal <span aria-hidden="true">↗</span></a></p>
                    </div>
                </form>
            </section>
        </div>
    </div>
</main>
@endsection
