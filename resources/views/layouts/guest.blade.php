@extends('website::layouts.app')

@push('styles')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
    <main class="flex flex-1 flex-col items-center justify-center bg-gray-100 px-4 py-8 font-sans text-gray-900 antialiased">
        <div class="w-full overflow-hidden bg-white px-6 py-4 shadow-md sm:max-w-md sm:rounded-lg">
            {{ $slot }}
        </div>
    </main>
@endsection
