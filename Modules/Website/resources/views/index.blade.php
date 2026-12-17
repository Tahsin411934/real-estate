@extends('website::layouts.app')

@section('content')
    <main>
        <div class="site-masthead relative isolate min-h-[480px] overflow-hidden text-white sm:min-h-[580px]">
            @include('website::partials.hero')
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
