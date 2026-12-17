@extends('website::layouts.app')

@section('content')
    <main>
        <div class="site-masthead relative isolate min-h-[480px] overflow-hidden text-white sm:min-h-[580px]">
            @include('website::partials.hero')
            <div class="masthead-edge" aria-hidden="true"></div>
        </div>

        @include('website::projects.section')
        @include('website::partials.promo')
        @include('website::partials.faq')
        @include('website::partials.contact')
    </main>
@endsection
