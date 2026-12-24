<x-action-btn :view-url="route('platform.projects.show',$project->id)" view-label="View project subscription" :edit-url="route('platform.projects.edit',$project->id)" edit-label="Edit project">
    @if($project->email)
        <a class="row-action-btn text-[#102b50] hover:bg-slate-100" href="{{ route('platform.projects.password',$project->id) }}" title="Reset Project Admin password" aria-label="Reset Project Admin password"><i class="fa-solid fa-key" aria-hidden="true"></i></a>
    @endif
    @if($project->due_minor > 0)
        <a class="row-action-btn text-[#102b50] hover:bg-slate-100" href="{{ route('platform.projects.show',$project->id) }}#subscription-reminder" title="Send due reminder SMS" aria-label="Send due reminder SMS"><i class="fa-solid fa-comment-sms" aria-hidden="true"></i></a>
        <a class="row-action-btn text-[#102b50] hover:bg-slate-100" href="{{ route('platform.projects.show',$project->id) }}#subscription-payments" title="Record payment / clear due" aria-label="Record payment / clear due"><i class="fa-solid fa-money-bill-transfer" aria-hidden="true"></i></a>
    @endif
</x-action-btn>
