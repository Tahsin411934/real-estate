@extends('website::layouts.app')

@section('content')
    <main>
        <div class="site-masthead relative isolate min-h-[480px] overflow-hidden text-white sm:min-h-[580px]">
            @include('website::partials.hero')
            <button class="hero-video-trigger" type="button" data-dialog-open="hero-video-dialog" aria-label="Watch the BuildSelf video" aria-haspopup="dialog" aria-controls="hero-video-dialog">
                <svg aria-hidden="true" width="28" height="28" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.75a.75.75 0 0 1 1.14-.64l10 6.25a.75.75 0 0 1 0 1.28l-10 6.25A.75.75 0 0 1 8 18.25z"/></svg>
            </button>
            <div class="masthead-edge" aria-hidden="true"></div>
        </div>
        <dialog id="hero-video-dialog" class="hero-video-dialog" data-dialog aria-label="BuildSelf promotional video">
            <div class="hero-video-panel">
                <button class="hero-video-close" type="button" data-dialog-close aria-label="Close video"><svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m6 6 12 12M6 18 18 6"/></svg></button>
                <div data-hero-video-frame></div>
            </div>
        </dialog>

        @include('website::projects.section')
        @include('website::partials.promo')
        @include('website::partials.faq')
        @include('website::partials.contact')
    </main>
@endsection
