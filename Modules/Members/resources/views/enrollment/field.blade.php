<div class="join-field {{ $wide ?? false ? 'join-field-wide' : '' }}">
    <label for="join-{{ $name }}">{{ $label }} @if($required ?? false)<span aria-hidden="true">*</span>@else<small>Optional</small>@endif</label>
    <input id="join-{{ $name }}" name="{{ $name }}" type="{{ $type ?? 'text' }}" value="{{ old($name) }}"
           maxlength="{{ $max ?? 160 }}" autocomplete="{{ $autocomplete ?? 'off' }}" @if($required ?? false) required @endif
           @if(isset($placeholder)) placeholder="{{ $placeholder }}" @endif
           @if($errors->has($name)) aria-invalid="true" aria-describedby="join-{{ $name }}-error" @endif>
    @error($name)<p class="join-field-error" id="join-{{ $name }}-error" data-enrollment-field-error>{{ $message }}</p>@enderror
</div>
