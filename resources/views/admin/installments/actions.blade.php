<x-action-btn>
    <a href="{{ route('admin.installments.edit', $sale->id) }}" class="row-action-btn text-[#102b50] hover:bg-slate-100"
       aria-label="View schedule {{ $sale->sale_number }}" title="View schedule">
        <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
    </a>
</x-action-btn>
