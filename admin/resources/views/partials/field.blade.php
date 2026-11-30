{{--
    Invoerveld met label en foutmelding.
    Verwacht $name, $label; optioneel $type (text), $value, $hint, $extraAttributes (string met extra attributen),
    $textarea (bool), $rows en $list (id van een datalist).
--}}
@php
    $fieldId = 'field-'.$name;
    $fieldError = $errors->first($name);
    $fieldValue = old($name, $value ?? '');
@endphp
<label class="block p-5" for="{{ $fieldId }}">
    <span class="admin-label mb-2 block">{{ $label }}</span>
    @if ($textarea ?? false)
        <textarea id="{{ $fieldId }}" name="{{ $name }}" rows="{{ $rows ?? 5 }}" {!! $extraAttributes ?? '' !!} @if ($fieldError) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @endif class="admin-input resize-y leading-relaxed">{{ $fieldValue }}</textarea>
    @else
        <input id="{{ $fieldId }}" type="{{ $type ?? 'text' }}" name="{{ $name }}" value="{{ $fieldValue }}" @isset($list) list="{{ $list }}" @endisset {!! $extraAttributes ?? '' !!} @if ($fieldError) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @endif class="admin-input">
    @endif
    @if ($fieldError)
        <span id="{{ $fieldId }}-error" class="mt-1.5 block text-[11px] font-semibold text-red-600">{{ $fieldError }}</span>
    @elseif (isset($hint))
        <span class="admin-muted mt-1.5 block text-[11px]">{{ $hint }}</span>
    @endif
</label>
