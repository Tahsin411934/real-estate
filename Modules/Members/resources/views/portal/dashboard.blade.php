@extends('website::layouts.app')
@section('title', 'Member Portal | BuildSelf')
@section('content')
    <main class="mx-auto w-[90%] max-w-[1460px] py-8">
        <header class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div><h1 class="text-3xl font-bold">Member Portal</h1><p class="mt-2 text-slate-600">{{ $member->full_name }} · {{ $member->member_code }}</p></div>
            <div class="flex items-center gap-4">
                <a href="{{ route('member.construction.index') }}" class="btn-primary">Project progress <span aria-hidden="true">→</span></a>
                <a href="{{ route('profile.edit') }}" class="text-sm font-semibold underline">My Profile</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<x-secondary-button type="submit">Sign Out</x-secondary-button></form>
            </div>
        </header>
        @include('finance::statements.member', ['portalReceipt' => true])
    </main>
@endsection
