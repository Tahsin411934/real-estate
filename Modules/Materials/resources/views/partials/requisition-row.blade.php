<div data-material-item class="grid items-end gap-3 rounded-lg bg-slate-50 p-3 sm:grid-cols-[1fr_160px_auto]">
    <label class="text-sm font-medium text-slate-700">Material<select class="admin-form-input mt-2" name="items[{{ $index }}][material_id]" required><option value="">Choose material</option>@foreach ($materials as $material)<option value="{{ $material->id }}" data-material-project="{{ $material->project_id }}" @selected((string)$item['material_id'] === (string)$material->id)>{{ $material->name }} ({{ $material->unit_code }})</option>@endforeach</select></label>
    <label class="text-sm font-medium text-slate-700">Quantity<input type="number" class="admin-form-input mt-2" name="items[{{ $index }}][quantity]" min="0.001" max="9999999999999.999" step="0.001" value="{{ $item['quantity'] }}" required></label>
    <x-secondary-button type="button" data-remove-material-item>Remove</x-secondary-button>
</div>
