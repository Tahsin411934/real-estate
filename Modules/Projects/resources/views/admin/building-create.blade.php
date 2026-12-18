<x-admin.layout :title="isset($initial) ? 'Edit Building' : 'Add Building'">
    <form data-building-create data-store-url="{{ isset($initial) ? route('admin.inventory.building-update', ['buildings', $initial['building']->id]) : route('admin.inventory.create-store', 'buildings') }}" class="space-y-6">
        @isset($initial)
            <script type="application/json" data-building-initial>@json($initial)</script>
        @endisset
        <p hidden data-building-error role="alert" tabindex="-1" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800"></p>
        <fieldset data-building-fields class="flex flex-col gap-6">
            <section aria-labelledby="building-info-title" class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                <h2 id="building-info-title" class="mb-4 text-lg font-bold text-[#102b50]">Building information</h2>
                <div class="grid gap-4 md:grid-cols-3">
                    <div class="grid gap-1.5">
                        <label for="create-project" class="text-sm font-semibold">Project</label>
                        <select id="create-project" name="project_id" class="project-form-input" required @isset($initial) disabled @endisset>
                            <option value="">Choose project</option>
                            @foreach ($projects as $project)<option value="{{ $project->id }}" @selected(isset($initial) && $initial['building']->project_id === $project->id)>{{ $project->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="grid gap-1.5">
                        <label for="create-building-code" class="text-sm font-semibold">Building code</label>
                        <input id="create-building-code" name="code" @empty($initial) data-generation-field @endempty value="{{ $initial['building']->code ?? '' }}" required maxlength="32" class="project-form-input" placeholder="A">
                    </div>
                    <div class="grid gap-1.5">
                        <label for="create-building-name" class="text-sm font-semibold">Building name</label>
                        <input id="create-building-name" name="name" value="{{ $initial['building']->name ?? '' }}" required maxlength="160" class="project-form-input" placeholder="Building A">
                    </div>
                </div>
            </section>
            <section aria-labelledby="floor-setup-title" @class(['rounded-xl border border-slate-200 bg-white p-5 sm:p-6', 'order-2' => isset($initial)])>
                <details @empty($initial) open @endempty>
                <summary id="floor-setup-title" class="cursor-pointer text-lg font-bold text-[#102b50]">{{ isset($initial) ? 'Add new floors and units' : 'Floors and unit templates' }}</summary>
                <div class="mt-4">
                <div class="mb-5 grid gap-4 sm:grid-cols-2">
                    <div class="grid content-start gap-1.5">
                        <label for="create-start-level" class="text-sm font-semibold">{{ isset($initial) ? 'Start new floors at level' : 'First floor level' }}</label>
                        <input id="create-start-level" data-generation-field type="number" required min="-20" max="200" value="1" class="project-form-input">
                        <p class="text-xs text-slate-600">Ground = 0, basement = -1.</p>
                    </div>
                    <div class="grid content-start gap-1.5">
                        <label for="create-floor-count" class="text-sm font-semibold">{{ isset($initial) ? 'Number of floors to add' : 'Number of floors' }}</label>
                        <input id="create-floor-count" data-generation-field type="number" required min="1" max="30" value="3" class="project-form-input">
                    </div>
                </div>
                <p class="mb-3 text-sm text-slate-600">{{ isset($initial) ? 'Generate additional floors from templates or add flats to an existing floor below.' : 'Each template creates one flat on every floor. Edit individual flats in the preview before saving.' }}</p>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <caption class="sr-only">Unit templates for each floor</caption>
                        <thead class="bg-slate-50 text-slate-600"><tr>
                            @foreach (['Suffix', 'Area (sq ft)', 'Bedrooms', 'Bathrooms', 'Rate / sq ft (BDT)', 'Base price (BDT)', 'Land shares', ''] as $label)<th class="px-2 py-3 font-semibold">{{ $label }}</th>@endforeach
                        </tr></thead>
                        <tbody data-unit-templates></tbody>
                    </table>
                </div>
                <p class="mt-3 text-xs text-slate-600">Land shares are optional share quantities per flat, not square feet or a percentage. Set the project total in Land Share Registry. Member allocation is recorded after the agreement.</p>
                <p class="mt-2 text-xs text-slate-600">For flats with a rate, base price is calculated as area × rate per sq ft. The server verifies the total. Parking, registration and other charges are not included.</p>
                <div class="mt-4 flex flex-wrap gap-3">
                    <x-secondary-button data-add-template>Add unit template</x-secondary-button>
                    <x-primary-button type="button" data-generate-building>{{ isset($initial) ? 'Add generated floors' : 'Generate preview' }}</x-primary-button>
                </div>
                </div>
                </details>
            </section>
            <section hidden data-building-preview-section aria-labelledby="building-preview-title" class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                <h2 id="building-preview-title" class="mb-2 text-lg font-bold text-[#102b50]">{{ isset($initial) ? 'Building floors and units' : 'Review floors and units' }}</h2>
                <p class="mb-3 text-sm text-slate-600">Each floor can have a different number of flats. Add flats to individual floors or remove an unsaved flat using its trash button.</p>
                <p data-building-summary role="status" class="mb-5 text-sm font-semibold text-slate-700"></p>
                <div data-building-preview class="space-y-5"></div>
            </section>
        </fieldset>
        <div class="sticky bottom-0 flex flex-wrap items-center justify-end gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <a href="{{ route('admin.inventory.index', 'buildings') }}" data-building-cancel class="inline-flex min-h-11 items-center px-4 text-sm font-semibold text-slate-600 hover:underline">Cancel</a>
            <x-primary-button disabled data-create-building-submit>{{ isset($initial) ? 'Save Changes' : 'Create Building' }}</x-primary-button>
        </div>
    </form>
</x-admin.layout>
