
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
                           type="text" maxlength="{{ $field['max'] }}" value="{{ $formProject->{$field['key']} ?? '' }}" @if ($field['required']) required @endif
                           class="admin-form-input">
                    <p id="project-{{ $field['key'] }}-error" hidden data-project-error="{{ $field['key'] }}" class="text-sm text-red-700"></p>
                </div>
            @endforeach
            <div class="grid gap-1.5">
                <label for="project-status" class="text-sm font-semibold">Status</label>
                <select id="project-status" name="status"
                        aria-describedby="project-status-error" class="admin-form-input" required>
                    @foreach(['draft'=>'Draft','active'=>'Ongoing','upcoming'=>'Upcoming','completed'=>'Completed','archived'=>'Archived'] as $value=>$label)<option value="{{ $value }}" @selected(($formProject->status ?? 'draft')===$value)>{{ $label }}</option>@endforeach
                </select>
                <p id="project-status-error" hidden data-project-error="status" class="text-sm text-red-700"></p>
            </div>
            <div class="grid gap-1.5 sm:col-span-2">
                <label for="project-address" class="text-sm font-semibold">Address</label>
                <input id="project-address" name="address" type="text" maxlength="255" value="{{ $formProject->address ?? '' }}"
                       aria-describedby="project-address-error" class="admin-form-input">
                <p id="project-address-error" hidden data-project-error="address" class="text-sm text-red-700"></p>
            </div>
            <div class="grid gap-1.5 sm:col-span-2">
                <label for="project-description" class="text-sm font-semibold">Description</label>
                <textarea id="project-description" name="description" rows="4" maxlength="10000"
                          aria-describedby="project-description-error" class="admin-form-input">{{ $formProject->description ?? '' }}</textarea>
                <p id="project-description-error" hidden data-project-error="description" class="text-sm text-red-700"></p>
            </div>
            <div class="grid gap-2 border-t border-slate-200 pt-4 sm:col-span-2">
                <label for="project-images" class="text-sm font-semibold">Project gallery</label>
                <input id="project-images" name="images[]" type="file" multiple accept="image/jpeg,image/png,image/webp"
                       aria-describedby="project-images-help project-images-error" class="admin-form-input">
                <p id="project-images-help" class="text-xs text-slate-600">Up to 6 photos per upload, 5 MB each. Select one main image for the website.</p>
                <p id="project-images-error" hidden data-project-error="images" class="text-sm text-red-700"></p>
                <ul data-gallery-preview aria-label="Project gallery and main image selection" class="grid grid-cols-2 gap-3">
                    @foreach($profileImages ?? [] as $image)<li class="overflow-hidden rounded-lg border border-slate-200"><label class="block"><img class="aspect-video w-full bg-slate-100 object-cover" src="{{ route('admin.projects.image',[$formProject->id,$image->id]) }}" alt="{{ $image->alt_text ?: $formProject->name }}" loading="lazy"><span class="flex items-center gap-2 px-2 py-2 text-xs font-semibold"><input type="radio" name="cover" value="existing:{{ $image->id }}" @checked($image->is_cover)>Main image</span></label></li>@endforeach
                </ul>
                <p hidden data-project-error="cover" class="text-sm text-red-700"></p>
            </div>
            <div class="grid content-start gap-2">
                <label class="flex items-center gap-2 text-sm font-semibold">
                    <input type="checkbox" name="publish" value="1" class="rounded border-slate-300 text-[#102b50]" @checked($formProject->published_at ?? false)>
                    Publish on website
                </label>
                <p hidden data-project-error="publish" class="text-sm text-red-700"></p>
            </div>
            <div class="grid gap-1.5">
                <label for="project-featured-rank" class="text-sm font-semibold">Featured order</label>
                <input id="project-featured-rank" name="featured_rank" type="number" min="1" max="1000" value="{{ $formProject->featured_rank ?? '' }}"
                       placeholder="Optional" class="admin-form-input">
                <p class="text-xs text-slate-600">1 appears first. Leave blank to skip the featured section.</p>
                <p hidden data-project-error="featured_rank" class="text-sm text-red-700"></p>
            </div>
