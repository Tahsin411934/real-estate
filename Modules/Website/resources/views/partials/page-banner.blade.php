<section class="about-banner" aria-labelledby="page-banner-title">
    <div class="site-container">
        <nav class="about-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('website.home') }}">Home</a><span aria-hidden="true">&rsaquo;</span><span aria-current="page">{{ $title }}</span></nav>
        <h1 id="page-banner-title">{{ $title }}</h1>
        @isset($description)<p>{{ $description }}</p>@endisset
    </div>
    <div class="masthead-edge" aria-hidden="true"></div>
</section>
