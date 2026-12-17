<section class="home-promo" aria-labelledby="promo-heading">
    <div class="home-promo-grid">
        <div class="home-promo-media">
            @if (file_exists(public_path('website/promo.mp4')))
                <video controls playsinline preload="metadata" poster="{{ asset('website/apartments-at-dusk.png') }}" aria-label="BuildSelf promotional video">
                    <source src="{{ asset('website/promo.mp4') }}" type="video/mp4">
                    Your browser does not support video playback.
                </video>
            @else
                <img src="{{ asset('website/apartments-at-dusk.png') }}" alt="Apartment buildings at dusk" loading="lazy" width="960" height="540">
                <span class="home-promo-caption">Our story · Video coming soon</span>
            @endif
        </div>
        <div class="home-promo-copy">
            <p class="home-promo-eyebrow">INTRODUCING BUILDSELF</p>
            <h2 id="promo-heading">Build a better future.<br>Build it together.</h2>
            <p>Discover a cooperative approach to real estate. Bring your community together, explore shared opportunities, and follow your project from the first plan to the final milestone.</p>
            <ul>
                <li>Explore projects that fit your vision</li>
                <li>Stay connected with your community</li>
                <li>Keep every step of the journey in view</li>
            </ul>
            <a class="site-button site-button-primary" href="{{ route('website.projects.index') }}">Explore our projects <span aria-hidden="true">→</span></a>
        </div>
    </div>
</section>
