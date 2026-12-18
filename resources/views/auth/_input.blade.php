{{-- One labelled sign-in field. Needs: id, name, label. Optional: type, autocomplete, value, icon (mail|lock|user), autofocus, eye (show/hide password), placeholder, showError (print this field's own error under it; the sign-in pages print one message at the top instead). --}}
@php
    $type = $type ?? 'text'; $icon = $icon ?? null;
    $icons = [
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    ];
@endphp
<div class="xf za-fl">
    <label for="{{ $id }}">{{ $label }}</label>
    <div class="za-in">
        @if ($icon)<svg class="li" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$icon] !!}</svg>@endif
        <input class="xin" id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" @isset($value) value="{{ $value }}" @endisset
               @isset($autocomplete) autocomplete="{{ $autocomplete }}" @endisset @isset($placeholder) placeholder="{{ $placeholder }}" @endisset
               @if (! empty($autofocus)) autofocus @endif required @if (! $icon) style="padding-left:14px" @endif>
        @if (! empty($eye))
            <button type="button" class="za-eye" data-au-eye aria-label="Show password" aria-pressed="false"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button>
        @endif
    </div>
    @if (! empty($showError))
        @error($name)
            <span class="au-err inl">{{ $message }}</span>
        @enderror
    @endif
</div>
