<x-admin.layout title="Create project">
    <x-slot:actions><a class="site-button" href="{{ route('platform.projects.index') }}">All projects</a></x-slot:actions>
    @if($errors->any())<div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">Project was not created. Please correct the highlighted fields.</div>@endif
    <section class="onboarding-intro"><div><p>NEW PROJECT WORKSPACE</p><h2>One project. A clear beginning.</h2><span>Choose a subscription, add the project details and appoint its administrator.</span></div><span class="onboarding-intro-badge"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Super Admin setup</span></section>
    @include('projects::subscriptions.form')
</x-admin.layout>
