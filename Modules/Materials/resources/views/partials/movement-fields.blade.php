<label class="block text-sm font-medium text-slate-700">Movement reference
    <input class="admin-form-input mt-2" name="movement_number" maxlength="48" value="{{ $reference }}" required>
</label>
<label class="block text-sm font-medium text-slate-700">Quantity <span class="text-slate-400">(base unit)</span>
    <input class="admin-form-input mt-2" type="number" name="quantity" step="0.001" min="0.001" max="9999999999999.999" required placeholder="0.000">
</label>
<label class="block text-sm font-medium text-slate-700 sm:col-span-2">Reference / note
    <input class="admin-form-input mt-2" name="note" maxlength="255" placeholder="Supplier challan, delivery note or work location">
</label>
