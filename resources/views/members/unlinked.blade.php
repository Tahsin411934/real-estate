@extends('website::layouts.app')
@section('title', 'Member Access | BuildSelf')
@section('content')
    <main class="mx-auto w-[90%] max-w-xl py-16">
        <h1 class="text-3xl font-bold">Member portal access</h1>
        <p class="my-5 text-slate-600">Contact the BuildSelf office to link your account to your member record.</p>
        <form method="POST" action="{{ route('logout') }}">@csrf<x-primary-button>Sign Out</x-primary-button></form>
    </main>
@endsection
