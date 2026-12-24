<section class="home-contact" id="contact" aria-labelledby="contact-heading">
    <div class="site-container">
        <header class="about-section-heading">
            <p class="about-eyebrow">GET IN TOUCH</p>
            <h2 id="contact-heading">Let's talk about <span>your next step</span></h2>
            <p>Reach out to BuildSelf for project enquiries, member assistance and support.</p>
        </header>
        <div class="contact-layout">
            <div class="contact-information">
                <div class="contact-information-item"><i class="fa-solid fa-location-dot" aria-hidden="true"></i><div><h3>Office address</h3><address>Khulshi Baganbari, Road No# 01, Garden View Housing Society, West Khulshi, Khulshi, Chattogram.</address></div></div>
                <div class="contact-information-item"><i class="fa-solid fa-phone" aria-hidden="true"></i><div><h3>Phone</h3><a href="tel:+8801711796046">01711-796046</a></div></div>
                <div class="contact-information-item"><i class="fa-solid fa-envelope" aria-hidden="true"></i><div><h3>Email</h3><a href="mailto:buildselfbd@gmail.com">buildselfbd@gmail.com</a></div></div>
                <div class="contact-information-item"><i class="fa-solid fa-users" aria-hidden="true"></i><div><h3>Find us on Facebook</h3><a href="https://www.facebook.com/share/1CcK6GtU9f/" target="_blank" rel="noopener noreferrer">BuildSelf <span class="sr-only">(opens in a new tab)</span></a></div></div>
                <div class="contact-brand"><strong>Build<span>Self</span></strong><p>Bringing people, projects and possibilities together through cooperative real estate.</p></div>
            </div>
            <div class="contact-form-card">
                <h3>Send us a message</h3><p>Tell us how we can help. Our team will get back to you during office hours.</p>
                @if (session('contact_success'))
                    <div class="contact-success" role="status">{{ session('contact_success') }}</div>
                @endif
                @if ($errors->contact->any())
                    <div class="contact-error-summary" role="alert">Please check the highlighted fields and submit again.</div>
                @endif
                <div class="contact-toast" data-contact-toast role="status" aria-live="polite" aria-atomic="true" hidden>
                    <span data-contact-toast-message></span>
                    <button type="button" data-contact-toast-close aria-label="Dismiss notification">&times;</button>
                </div>
                <form action="{{ route('website.contact.store') }}" method="POST" data-contact-form>
                    @csrf
            @if(request()->integer('project')>0)<input type="hidden" name="project_id" value="{{ request()->integer('project') }}">@endif
                    <div class="contact-field">
                        <label for="contact-name">Name <span aria-hidden="true">*</span></label>
                        <input id="contact-name" name="name" type="text" autocomplete="name" placeholder="Your full name" maxlength="120" required value="{{ old('name') }}" @error('name', 'contact') aria-invalid="true" aria-describedby="contact-name-error" @enderror>
                        @error('name', 'contact')<p class="contact-field-error" id="contact-name-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="contact-field">
                        <label for="contact-phone">Phone number <span aria-hidden="true">*</span></label>
                        <input id="contact-phone" name="phone" type="tel" autocomplete="tel" placeholder="01XXXXXXXXX" maxlength="30" required value="{{ old('phone') }}" @error('phone', 'contact') aria-invalid="true" aria-describedby="contact-phone-error" @enderror>
                        @error('phone', 'contact')<p class="contact-field-error" id="contact-phone-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="contact-field">
                        <label for="contact-email">Email address <span class="contact-optional">(optional)</span></label>
                        <input id="contact-email" name="email" type="email" autocomplete="email" placeholder="you@example.com" maxlength="255" value="{{ old('email') }}" @error('email', 'contact') aria-invalid="true" aria-describedby="contact-email-error" @enderror>
                        @error('email', 'contact')<p class="contact-field-error" id="contact-email-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="contact-field">
                        <label for="contact-message">Additional information <span class="contact-optional">(optional)</span></label>
                        <textarea id="contact-message" name="message" rows="4" maxlength="5000" placeholder="Tell us how we can help you..." @error('message', 'contact') aria-invalid="true" aria-describedby="contact-message-error" @enderror>{{ old('message', is_string(request('enquiry')) ? 'I am interested in '.Str::limit(request('enquiry'), 200).'. Please share more details.' : '') }}</textarea>
                        @error('message', 'contact')<p class="contact-field-error" id="contact-message-error">{{ $message }}</p>@enderror
                    </div>
                    <p class="contact-form-note">By submitting, you agree that BuildSelf may contact you about this enquiry.</p>
                    <button type="submit" class="btn-primary">Send message <span aria-hidden="true">&rarr;</span></button>
                </form>
            </div>
        </div>
    </div>
</section>
