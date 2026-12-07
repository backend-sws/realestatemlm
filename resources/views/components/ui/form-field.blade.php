@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'required' => false,
    'hint' => null,
    'autocomplete' => null,
    'inputmode' => null,
])

@php
    $fieldId = $attributes->get('id', 'field-' . str_replace(['.', '[', ']'], '-', $name));
    $hasError = $errors->has($name);
    $describedBy = collect([
        $hint ? $fieldId . '-hint' : null,
        $hasError ? $fieldId . '-error' : null,
    ])->filter()->implode(' ');
@endphp

<div class="form-field">
    <label for="{{ $fieldId }}">
        {{ $label }}
        @if ($required)
            <span class="text-red-700" aria-hidden="true">*</span>
        @endif
    </label>

    <input
        id="{{ $fieldId }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name, $value) }}"
        @if ($required) required @endif
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @if ($inputmode) inputmode="{{ $inputmode }}" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        @if ($hasError) aria-invalid="true" @endif
        {{ $attributes->merge(['class' => 'form-control']) }}
    >

    @if ($hint)
        <span id="{{ $fieldId }}-hint" class="text-xs text-slate-600">{{ $hint }}</span>
    @endif

    @if ($hasError)
        <span id="{{ $fieldId }}-error" class="text-xs font-medium text-red-700" role="alert">
            {{ $errors->first($name) }}
        </span>
    @endif
</div>
