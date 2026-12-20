<x-action-btn
    :edit-url="$canManage && ($kind === 'shares' || $sale->record_id) ? route('admin.ownership.edit',[$kind,$sale->id]) : null"
    edit-dialog="ownership-drawer"
    :edit-label="$sale->record_id ? 'Edit record' : 'Allocate shares'"
/>
