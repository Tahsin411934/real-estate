<x-action-btn>
    <a href="{{ route('admin.agreements.show', $agreement->id) }}" class="row-action-btn text-[#102b50] hover:bg-slate-100"
       aria-label="View agreement {{ $agreement->sale_number }}" title="View agreement">
        <i class="fa-solid fa-eye" aria-hidden="true"></i>
    </a>
</x-action-btn>
