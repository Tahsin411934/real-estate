<x-admin.drawer id="project-drawer">
    <x-slot:heading>
        <span data-project-title>{{ $projectDrawerTitle ?? 'Add Project' }}</span>
    </x-slot:heading>

    <p hidden data-project-loading role="status" class="flex items-center gap-2 text-sm text-slate-600">
        <span aria-hidden="true" class="size-4 rounded-full border-2 border-slate-200 border-t-amber-500 motion-safe:animate-spin"></span>
        Loading project…
    </p>
    <p hidden data-project-message role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"></p>

    <form id="project-form" hidden class="space-y-4">
        <fieldset class="grid gap-4 sm:grid-cols-2">
            @foreach ([
                ['key' => 'name', 'label' => 'Project name', 'max' => 160, 'required' => true, 'full' => true],
                ['key' => 'code', 'label' => 'Project code', 'max' => 32, 'required' => true, 'full' => false],
                ['key' => 'slug', 'label' => 'URL slug', 'max' => 180, 'required' => true, 'full' => false],
                ['key' => 'district', 'label' => 'District', 'max' => 100, 'required' => false, 'full' => false],
            ] as $field)
                <div @class(['grid gap-1.5', 'sm:col-span-2' => $field['full']])>
                    <label for="project-{{ $field['key'] }}" class="text-sm font-semibold">{{ $field['label'] }}</label>
                    <input id="project-{{ $field['key'] }}" name="{{ $field['key'] }}"
                            aria-describedby="project-{{ $field['key'] }}-error"
                           type="text" maxlength="{{ $field['max'] }}" @if ($field['required']) required @endif
                           class="admin-form-input">
                    <p id="project-{{ $field['key'] }}-error" hidden data-project-error="{{ $field['key'] }}" class="text-sm text-red-700"></p>
                </div>
            @endforeach
            <div class="grid gap-1.5">
                <label for="project-status" class="text-sm font-semibold">Status</label>
                <select id="project-status" name="status"
                        aria-describedby="project-status-error" class="admin-form-input" required>
                    <option value="draft">Draft</option><option value="active">Ongoing</option><option value="upcoming">Upcoming</option>
                    <option value="completed">Completed</option><option value="archived">Archived</option>
                </select>
                <p id="project-status-error" hidden data-project-error="status" class="text-sm text-red-700"></p>
            </div>
            <div class="grid gap-1.5 sm:col-span-2">
                <label for="project-address" class="text-sm font-semibold">Address</label>
                <input id="project-address" name="address" type="text" maxlength="255"
                       aria-describedby="project-address-error" class="admin-form-input">
                <p id="project-address-error" hidden data-project-error="address" class="text-sm text-red-700"></p>
            </div>
            <div class="grid gap-1.5 sm:col-span-2">
                <label for="project-description" class="text-sm font-semibold">Description</label>
                <textarea id="project-description" name="description" rows="4" maxlength="10000"
                          aria-describedby="project-description-error" class="admin-form-input"></textarea>
                <p id="project-description-error" hidden data-project-error="description" class="text-sm text-red-700"></p>
            </div>
            <div class="grid gap-2 border-t border-slate-200 pt-4 sm:col-span-2">
                <label for="project-images" class="text-sm font-semibold">Project gallery</label>
                <input id="project-images" name="images[]" type="file" multiple accept="image/jpeg,image/png,image/webp"
                       aria-describedby="project-images-help project-images-error" class="admin-form-input">
                <p id="project-images-help" class="text-xs text-slate-600">Up to 6 photos per upload, 5 MB each. Select one main image for the website.</p>
                <p id="project-images-error" hidden data-project-error="images" class="text-sm text-red-700"></p>
                <ul data-gallery-preview aria-label="Project gallery and main image selection" class="grid grid-cols-2 gap-3"></ul>
                <p hidden data-project-error="cover" class="text-sm text-red-700"></p>
            </div>
            <div class="grid content-start gap-2">
                <label class="flex items-center gap-2 text-sm font-semibold">
                    <input type="checkbox" name="publish" value="1" class="rounded border-slate-300 text-[#102b50]">
                    Publish on website
                </label>
                <p hidden data-project-error="publish" class="text-sm text-red-700"></p>
            </div>
            <div class="grid gap-1.5">
                <label for="project-featured-rank" class="text-sm font-semibold">Featured order</label>
                <input id="project-featured-rank" name="featured_rank" type="number" min="1" max="1000"
                       placeholder="Optional" class="admin-form-input">
                <p class="text-xs text-slate-600">1 appears first. Leave blank to skip the featured section.</p>
                <p hidden data-project-error="featured_rank" class="text-sm text-red-700"></p>
            </div>
        </fieldset>
    </form>

    <x-slot:footer>
        <button type="button" data-dialog-close
                class="min-h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold hover:bg-slate-100 disabled:opacity-50">Cancel</button>
        <x-primary-button form="project-form" disabled data-project-submit>Save Project</x-primary-button>
    </x-slot:footer>
</x-admin.drawer>
