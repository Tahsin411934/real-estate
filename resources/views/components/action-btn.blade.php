@props(['editUrl' => null, 'editDialog' => null, 'deleteUrl' => null, 'editLabel' => 'Edit', 'viewUrl' => null, 'viewLabel' => 'View details'])

@if ($editUrl || $deleteUrl || $viewUrl || (isset($slot) && $slot->isNotEmpty()))
    <div {{ $attributes->class('inline-flex items-center gap-2') }}>
        {{ $slot ?? '' }}
        @if ($viewUrl)
            <a href="{{ $viewUrl }}" class="row-action-btn text-[#102b50] hover:bg-slate-100" aria-label="{{ $viewLabel }}" title="{{ $viewLabel }}">
                <i class="fa-solid fa-eye" aria-hidden="true"></i>
            </a>
        @endif
        @if ($editUrl)
            @if ($editDialog)
                <button type="button" data-action-edit="{{ $editUrl }}" aria-haspopup="dialog" aria-controls="{{ $editDialog }}"
                        class="row-action-btn text-[#102b50] hover:bg-slate-100" aria-label="{{ $editLabel }}" title="{{ $editLabel }}">
                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                </button>
            @else
                <a href="{{ $editUrl }}" class="row-action-btn text-[#102b50] hover:bg-slate-100" aria-label="{{ $editLabel }}" title="{{ $editLabel }}">
                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                </a>
            @endif
        @endif
        @if ($deleteUrl)
            <form method="POST" action="{{ $deleteUrl }}" data-confirm-delete>
                @csrf
                @method('DELETE')
                <button type="submit" class="row-action-btn text-red-700 hover:bg-red-50" aria-label="Delete" title="Delete">
                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                </button>
            </form>
        @endif
    </div>
@endif
