<footer class="buildself-footer" aria-labelledby="footer-brand">
    <div class="footer-container">
        <div class="footer-invitation">
            <div>
                <p class="footer-eyebrow">YOUR NEXT CHAPTER STARTS HERE</p>
                <h2>A shared vision. A place to call home.</h2>
            </div>
            <a class="footer-project-button" href="{{ route('website.projects.index') }}">Explore projects <span aria-hidden="true">&rarr;</span></a>
        </div>
        <div class="footer-columns">
            <div class="footer-brand-column">
                <a class="footer-brand" id="footer-brand" href="{{ route('website.home') }}" aria-label="BuildSelf home">
                    <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>
                    <span>Build<span class="footer-gold">Self</span></span>
                </a>
                <p>Bringing people, projects, and possibilities together. Discover a cooperative approach to building your future with BuildSelf.</p>
                <span class="footer-brand-note">Together, from vision to home.</span>
            </div>
            <nav aria-label="Footer explore links">
                <h3>Explore</h3>
                <a href="{{ route('website.home') }}">Home</a>
                <a href="{{ route('website.about') }}">About us</a>
                <a href="{{ route('website.home') }}#contact">Contact us</a>
                <a href="{{ route('website.projects.index') }}">Our projects</a>
                <a href="{{ route('website.home') }}#faq">Frequently asked questions</a>
                <a href="{{ route('website.terms') }}">Terms &amp; Conditions</a>
            </nav>
            <nav aria-label="Footer member links">
                <h3>For members</h3>
                <a href="{{ route('members.join') }}">Become a Member</a>
                @auth
                    <a href="{{ route('dashboard') }}">My dashboard</a>
                @else
                    <a href="{{ route('login') }}">Customer Portal</a>
                    <a href="{{ route('login') }}">Member sign in</a>
                @endauth
                <a href="mailto:buildselfbd@gmail.com">Get support</a>
            </nav>
            <div class="footer-contact-column">
                <h3>Let's talk</h3>
                <p>Have a question? We'd love to help.</p>
                <address class="footer-address">Khulshi Baganbari, Road No# 01, Garden View Housing Society, West Khulshi, Khulshi, Chattogram.</address>
                <a href="tel:+8801711796046">01711-796046</a>
                <a href="mailto:buildselfbd@gmail.com">buildselfbd@gmail.com</a>
                <a class="footer-page-name" href="https://www.facebook.com/share/1CcK6GtU9f/" target="_blank" rel="noopener noreferrer">Facebook page &middot; BuildSelf <span class="sr-only">(opens in a new tab)</span></a>
                <span class="footer-office-note">Contact our team during office hours.</span>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; {{ now()->year }} BuildSelf. All rights reserved.</p>
            <a href="#home">Back to top <span aria-hidden="true">&uarr;</span></a>
        </div>
    </div>
</footer>
